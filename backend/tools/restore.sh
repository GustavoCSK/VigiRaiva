#!/usr/bin/env bash
#
# restore.sh — Restauração do VigiRaiva a partir de um backup (banco + fotos).
#
# Uso: bash backend/tools/restore.sh BACKUP_DIR [RESTORE_ROOT] [--force]
#
#   BACKUP_DIR   diretório criado por backup.sh (contém vigiraiva.sqlite,
#                ocorrencias/ e backup.meta).
#   RESTORE_ROOT raiz da instalação de destino. Padrão: diretório de execução.
#   --force      permite sobrescrever banco/fotos existentes (perigoso).
#
# Requisitos de operação:
#   - Servidor web e PHP-FPM parados antes de restaurar.
#   - Banco e fotos do destino ainda vazios (primeira restauração) ou --force.
#
# Validações antes da cópia:
#   - PRAGMA integrity_check e foreign_key_check no SQLite restaurado.
#   - Conferência de vínculos: cada caminho em fotos tem arquivo correspondente
#    em storage/uploads/ocorrencias (e vice-versa, órfãos reportados).
set -euo pipefail

log() { echo "[restore] $*"; }
die() { echo "[restore] ERRO: $*" >&2; exit 1; }

BACKUP_DIR="${1:-}"
RESTORE_ROOT="${2:-}"
FORCE="no"
if test "${3:-}" = "--force"; then FORCE="yes"; fi

command -v python3 >/dev/null 2>&1 || die "python3 é necessário para verificar o backup."
test -n "$BACKUP_DIR" || die "informe BACKUP_DIR (diretório do backup)."

case "$BACKUP_DIR" in
    /*) ;;
    *) BACKUP_DIR="$PWD/$BACKUP_DIR" ;;
esac
test -d "$BACKUP_DIR" || die "backup não encontrado: $BACKUP_DIR"
test -f "$BACKUP_DIR/vigiraiva.sqlite" || die "vigiraiva.sqlite não encontrado no backup"
test -d "$BACKUP_DIR/ocorrencias" || die "ocorrencias/ não encontrado no backup"

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
BACKEND="$REPO_ROOT/backend"
if test -z "$RESTORE_ROOT"; then
    RESTORE_ROOT="$PWD"
fi
case "$RESTORE_ROOT" in
    /*) ;;
    *) RESTORE_ROOT="$PWD/$RESTORE_ROOT" ;;
esac
RESTORE_BACKEND="$RESTORE_ROOT/backend"

test -d "$RESTORE_BACKEND" || die "backend não encontrado em $RESTORE_ROOT (informe RESTORE_ROOT corretamente)"

DB_DEST="$RESTORE_BACKEND/storage/database/vigiraiva.sqlite"
PHOTOS_DEST="$RESTORE_BACKEND/storage/uploads/ocorrencias"

# --- 1. Avisos de segurança -------------------------------------------------
if test -e "$DB_DEST" && test "$FORCE" = "no"; then
    die "banco já existe em $DB_DEST. Use --force para sobrescrever (restauração destrutiva)."
fi
if test -e "$PHOTOS_DEST" && test "$FORCE" = "no"; then
    die "fotos já existem em $PHOTOS_DEST. Use --force para sobrescrever."
fi

log "Restaurando backup de $BACKUP_DIR"
log "Destino: $RESTORE_BACKEND"
log "Atenção: confirme que o servidor web e o PHP-FPM estão parados."

inicio=$(date +%s)

# --- 2. Verificação de integridade do backup antes de copiar ----------------
log "verificando integridade do backup..."
python3 - "$BACKUP_DIR/vigiraiva.sqlite" <<'PY'
from contextlib import closing
from pathlib import Path
import sqlite3, sys

db = Path(sys.argv[1]).resolve(strict=True)
with closing(sqlite3.connect(f"file:{db}?mode=ro", uri=True)) as con:
    if con.execute("PRAGMA integrity_check").fetchall() != [("ok",)]:
        raise SystemExit("falha na integridade do backup do SQLite.")
    if con.execute("PRAGMA foreign_key_check").fetchone() is not None:
        raise SystemExit("chaves estrangeiras inválidas no backup do SQLite.")
PY

# Nenhum arquivo do destino é alterado quando o backup contém fotos ausentes.
log "verificando vínculos foto <-> arquivo no backup..."
python3 - "$BACKUP_DIR/vigiraiva.sqlite" "$BACKUP_DIR/ocorrencias" <<'PY'
from contextlib import closing
from pathlib import Path, PurePosixPath
import sqlite3, sys

db = Path(sys.argv[1]).resolve(strict=True)
photos_dir = Path(sys.argv[2]).resolve(strict=True)
with closing(sqlite3.connect(f"file:{db}?mode=ro", uri=True)) as con:
    paths = [row[0] for row in con.execute("SELECT caminho FROM fotos")]
prefix = PurePosixPath("storage/uploads/ocorrencias")
for value in paths:
    path = PurePosixPath(value)
    if path.is_absolute() or ".." in path.parts or path.parent != prefix:
        raise SystemExit(f"caminho de foto inválido no backup: {value}")
    if not (photos_dir / path.name).is_file():
        raise SystemExit(f"foto cadastrada ausente no backup: {value}")
print(f"fotos cadastradas e presentes: {len(paths)}")
PY

# --- 3. Cópia do banco ------------------------------------------------------
mkdir -p "$RESTORE_BACKEND/storage/database"
cp "$BACKUP_DIR/vigiraiva.sqlite" "$DB_DEST"
chmod 0600 "$DB_DEST"

# Remove arquivos de journal/WAL residuais, se houver (modo delete neste projeto)
rm -f "$DB_DEST-wal" "$DB_DEST-shm" "$DB_DEST-journal"

# --- 4. Cópia das fotos -----------------------------------------------------
mkdir -p "$RESTORE_BACKEND/storage/uploads"
if test "$FORCE" = yes && test -e "$PHOTOS_DEST"; then
    rm -rf -- "$PHOTOS_DEST"
fi
cp -a "$BACKUP_DIR/ocorrencias" "$PHOTOS_DEST"
chmod -R u+rwX,go-rwx "$PHOTOS_DEST" 2>/dev/null || true
photo_count=$(find "$PHOTOS_DEST" -type f 2>/dev/null | wc -l)

fim=$(date +%s)
duracao=$((fim - inicio))

# --- 5. Verificação pós-restauração -----------------------------------------
log "verificando banco restaurado..."
python3 - "$DB_DEST" <<'PY'
from contextlib import closing
from pathlib import Path
import sqlite3, sys

db = Path(sys.argv[1]).resolve(strict=True)
with closing(sqlite3.connect(f"file:{db}?mode=ro", uri=True)) as con:
    if con.execute("PRAGMA integrity_check").fetchall() != [("ok",)]:
        raise SystemExit("falha na integridade do SQLite restaurado.")
    fk = con.execute("PRAGMA foreign_key_check").fetchall()
    if fk:
        raise SystemExit(f"{len(fk)} vínculos de chave estrangeira inválidos após restore.")
    fotos = con.execute("SELECT caminho FROM fotos").fetchall()
    print(f"registros em fotos: {len(fotos)}")
PY

# Conferência de vínculos foto/arquivo.
# Os caminhos em fotos.caminho são relativos à raiz do backend (ex:
# storage/uploads/ocorrencias/003-1.webp), não à pasta de fotos.
log "conferindo vínculos foto <-> arquivo..."
python3 - "$DB_DEST" "$RESTORE_BACKEND" "$PHOTOS_DEST" <<'PY'
from pathlib import Path
import sqlite3, sys

db = Path(sys.argv[1]).resolve(strict=True)
backend_root = Path(sys.argv[2]).resolve(strict=True)
photos_dir = Path(sys.argv[3])
con = sqlite3.connect(f"file:{db}?mode=ro", uri=True)
cadastradas = [r[0] for r in con.execute("SELECT caminho FROM fotos")]
con.close()
faltando = []
for rel in cadastradas:
    rel_p = Path(rel)
    p = rel_p if rel_p.is_absolute() else (backend_root / rel_p)
    if not p.is_file():
        faltando.append(rel)
arquivos = {p.relative_to(photos_dir).as_posix() for p in photos_dir.rglob("*") if p.is_file()}
cadastradas_rel = {Path(c).as_posix() for c in cadastradas}
orfandos = sorted(a for a in arquivos if f"storage/uploads/ocorrencias/{a}" not in cadastradas_rel)
print(f"arquivos em storage: {len(arquivos)}")
if faltando:
    print("FOTOS CADASTRADAS MAS AUSENTES:")
    for f in faltando:
        print(f"  - {f}")
    raise SystemExit(1)
if orfandos:
    print("ARQUIVOS ÓRFÃOS (não cadastrados no banco):")
    for f in orfandos:
        print(f"  - {f}")
PY

# --- 6. Resumo --------------------------------------------------------------
cat > "$RESTORE_BACKEND/storage/restore.meta" <<EOF
projeto=VigiRaiva
componente=restore
criado_em=$(date -Iseconds)
duracao_segundos=$duracao
backup_origem=$BACKUP_DIR
repositorio=$REPO_ROOT
banco=$DB_DEST
fotos_dir=$PHOTOS_DEST
contagem_fotos_restauradas=$photo_count
EOF

log ""
log "=== Restauração concluída ==="
log "Origem: $BACKUP_DIR"
log "Destino: $RESTORE_BACKEND"
log "Banco restaurado: $DB_DEST"
log "Fotos restauradas: $photo_count arquivos em $PHOTOS_DEST"
log "Duração: ${duracao}s"
log "Próximos passos: iniciar PHP-FPM + servidor web, verificar GET /api/health e login do administrador."
