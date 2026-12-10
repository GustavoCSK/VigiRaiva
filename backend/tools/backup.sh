#!/usr/bin/env bash
#
# backup.sh — Backup consistente do VigiRaiva (banco SQLite + storage de fotos).
#
# Uso: bash backend/tools/backup.sh [DESTINO] [DB_PATH]
#
#   DESTINO   diretório do backup. Padrão: backup-vigiraiva-YYYYmmdd-HHMMSS
#             no diretório de execução. Escolha um diretório privado (0700).
#   DB_PATH   caminho do banco. Padrão: valor de DB_PATH em backend/.env ou
#             storage/database/vigiraiva.sqlite.
#
# Consistência:
#   - O snapshot do SQLite usa a API de backup online (source.backup), que
#     produz uma cópia transacionalmente consistente mesmo com leituras em
#     curso no banco de origem.
#   - O SQLite sozinho não coordena gravações de arquivos WebP. Antes de
#     rodar, suspenda o tráfego que escreve no banco ou nas fotos (submissões,
#     migrações, reconcile-images) e aguarde as requisições em curso.
#   - Um flock em backend/storage/locks/backup.lock impede backups concorrentes.
#
set -euo pipefail

log() { echo "[backup] $*"; }
die() { echo "[backup] ERRO: $*" >&2; exit 1; }

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
BACKEND="$REPO_ROOT/backend"
DEST="${1:-}"
DB_ARG="${2:-}"

# --- 0. Ambiente ------------------------------------------------------------
command -v python3 >/dev/null 2>&1 || die "python3 é necessário para o snapshot do SQLite."
test -f "$BACKEND/bootstrap.php" || die "bootstrap.php não encontrado em $BACKEND"
test -d "$BACKEND/storage" || die "storage não encontrado em $BACKEND"

# Caminho do banco: argumento > .env > padrão
DB_PATH="$DB_ARG"
if test -z "$DB_PATH"; then
    if test -f "$BACKEND/.env"; then
        ENV_DB="$(grep -E '^DB_PATH=' "$BACKEND/.env" | head -1 | cut -d= -f2- | tr -d '"' || true)"
        test -n "$ENV_DB" && DB_PATH="$ENV_DB"
    fi
fi
DB_PATH="${DB_PATH:-storage/database/vigiraiva.sqlite}"
case "$DB_PATH" in
    /*) ;;
    *) DB_PATH="$BACKEND/$DB_PATH" ;;
esac
test -f "$DB_PATH" || die "banco não encontrado: $DB_PATH"

# Diretório de fotos (fixo, conforme operations.md)
PHOTOS="$BACKEND/storage/uploads/ocorrencias"

# Destino: novo diretório por backup
if test -z "$DEST"; then
    DEST="backup-vigiraiva-$(date +%Y%m%d-%H%M%S)"
fi
case "$DEST" in
    /*) ;;
    *) DEST="$PWD/$DEST" ;;
esac
if test -e "$DEST"; then
    die "destino já existe (escolha um diretório novo): $DEST"
fi

mkdir -p "$DEST"
chmod 0700 "$DEST"

# --- 1. Coordenação (impedir backups concorrentes) -------------------------
LOCK="$BACKEND/storage/locks/backup.lock"
mkdir -p "$BACKEND/storage/locks"
exec 9>"$LOCK"
if ! flock -n 9; then
    die "outro backup está em execução ($LOCK bloqueado)."
fi
log "bloqueio de backup adquirido"

inicio=$(date +%s)

# --- 2. Snapshot consistente do SQLite -------------------------------------
log "fazendo snapshot consistente de $DB_PATH"
python3 - "$DB_PATH" "$DEST/vigiraiva.sqlite" <<'PY'
from contextlib import closing
from pathlib import Path
import sqlite3
import sys

source = Path(sys.argv[1]).resolve(strict=True)
target = Path(sys.argv[2])

# Leitura somente: garante consistência transacional mesmo com gravações
# concorrentes no arquivo de origem (modo journal de rollback).
with closing(sqlite3.connect(f"file:{source}?mode=ro", uri=True)) as src:
    with closing(sqlite3.connect(target)) as dst:
        src.backup(dst)  # snapshot consistente página a página
    with closing(sqlite3.connect(f"file:{target}?mode=ro", uri=True)) as ver:
        if ver.execute("PRAGMA integrity_check").fetchall() != [("ok",)]:
            raise SystemExit("integridade do snapshot do SQLite falhou.")
        if ver.execute("PRAGMA foreign_key_check").fetchone() is not None:
            raise SystemExit("chaves estrangeiras inválidas no snapshot do SQLite.")
PY

db_size=$(stat -c %s "$DEST/vigiraiva.sqlite")
db_sha=$(sha256sum "$DEST/vigiraiva.sqlite" | cut -d' ' -f1)
log "banco copiado: $db_size bytes, sha256=$db_sha"

# --- 3. Cópia das fotos ----------------------------------------------------
if test -d "$PHOTOS"; then
    log "copiando fotos de $PHOTOS"
    cp -a "$PHOTOS" "$DEST/ocorrencias"
    photo_count=$(find "$DEST/ocorrencias" -type f 2>/dev/null | wc -l)
    photo_size=$(du -sb "$DEST/ocorrencias" 2>/dev/null | cut -f1 || echo 0)
    log "fotos copiadas: $photo_count arquivos, $photo_size bytes"
else
    mkdir -p "$DEST/ocorrencias"
    photo_count=0
    photo_size=0
    log "nenhuma foto cadastrada no storage; diretório vazio criado"
fi

# --- 4. Metadados do backup ------------------------------------------------
fim=$(date +%s)
duracao=$((fim - inicio))
commit=""
if git -C "$REPO_ROOT" rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    commit="$(git -C "$REPO_ROOT" rev-parse --short HEAD 2>/dev/null || true)"
fi
cat > "$DEST/backup.meta" <<EOF
projeto=VigiRaiva
componente=backup
versao_script=1.0
criado_em=$(date -Iseconds)
duracao_segundos=$duracao
repositorio=$REPO_ROOT
commit=$commit
banco=$DB_PATH
tamanho_banco_bytes=$db_size
sha256_banco=$db_sha
fotos_dir=ocorrencias
contagem_fotos=$photo_count
tamanho_fotos_bytes=$photo_size
rpo_horas=24
rto_horas=4
consistencia=snapshot_sqlite_online+copiar_fotos
EOF

log "metadados gravados em $DEST/backup.meta"
log ""
log "=== Backup concluído ==="
log "Destino: $DEST"
log "Banco: vigiraiva.sqlite ($db_size bytes)"
log "Fotos: ocorrencias/ ($photo_count arquivos)"
log "Duração: ${duracao}s"
log "Próximo passo (restauração): bash backend/tools/restore.sh $DEST"