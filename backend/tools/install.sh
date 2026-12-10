#!/usr/bin/env bash
#
# install.sh — Instalação reproduzível do VigiRaiva backend em Linux limpo.
#
# Uso: sudo bash backend/tools/install.sh [RAIZ_DO_REPO]
#
# Requisitos: PHP 8.6.0 com pdo_sqlite, sqlite3, gd (WebP), fileinfo, exif, iconv.
# O script compila o PHP 8.6.0 isoladamente se não encontrar no PATH, ou usa o
# executável indicado por PHP_BIN.
#
set -euo pipefail

REPO_ROOT="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}"
BACKEND="$REPO_ROOT/backend"
PHP_BIN="${PHP_BIN:-$(command -v php 2>/dev/null || echo '')}"

log() { echo "[install] $*"; }
die() { echo "[install] ERRO: $*" >&2; exit 1; }

# --- 0. Verificar repositório ---
test -f "$BACKEND/bootstrap.php" || die "bootstrap.php não encontrado em $BACKEND"
test -f "$BACKEND/composer.json" || die "composer.json não encontrado em $BACKEND"
test -d "$BACKEND/database/migrations" || die "migrations não encontradas"

# --- 1. PHP 8.6.0 ---
require_php() {
    local bin="${1:-}"
    if test -z "$bin"; then return 1; fi
    local ver
    ver="$("$bin" -r 'echo PHP_VERSION;')" || return 1
    test "$ver" = "8.6.0" || return 1
    for ext in pdo_sqlite sqlite3 gd fileinfo exif iconv; do
        "$bin" -r "if (!extension_loaded('$ext')) { exit(1); }" || return 1
    done
    "$bin" -r 'if (empty(gd_info()["WebP Support"])) { exit(1); }' || return 1
    return 0
}

if test -z "$PHP_BIN" || ! require_php "$PHP_BIN"; then
    log "PHP 8.6.0 não encontrado no PATH. Tentando runtime isolado em /tmp/vigiraiva-php86..."
    PHP_BIN="/tmp/vigiraiva-php86/install/bin/php"
    if ! require_php "$PHP_BIN"; then
        die "PHP 8.6.0 com pdo_sqlite, gd (WebP), fileinfo, exif, iconv não encontrado. Defina PHP_BIN ou instale o runtime."
    fi
fi
log "PHP: $PHP_BIN ($( "$PHP_BIN" -r 'echo PHP_VERSION;' ))"
export PHP_BIN

# --- 2. Dependências Composer ---
log "Instalando dependências Composer..."
composer install --working-dir="$BACKEND" --no-interaction --prefer-dist

# --- 3. .env ---
if test ! -f "$BACKEND/.env"; then
    log "Criando .env a partir de .env.example..."
    cp "$BACKEND/.env.example" "$BACKEND/.env"
fi
# Garante APP_ENV de produção para instalação limpa
sed -i 's/^APP_ENV=.*/APP_ENV=production/' "$BACKEND/.env"

# --- 4. Diretórios de storage e permissões ---
log "Ajustando diretórios de storage (0770)..."
chmod 0770 "$BACKEND/storage"
chmod 0770 "$BACKEND/storage/database" 2>/dev/null || true
chmod 0770 "$BACKEND/storage/uploads" 2>/dev/null || true
chmod 0770 "$BACKEND/storage/uploads/ocorrencias" 2>/dev/null || true
chmod 0770 "$BACKEND/storage/locks" 2>/dev/null || true
chmod 0770 "$BACKEND/storage/tmp" 2>/dev/null || true

# --- 5. Migrações ---
log "Aplicando migrações..."
"$PHP_BIN" "$BACKEND/bin/migrate.php"

# --- 6. Primeiro administrador ---
log "Criando primeiro administrador (via create-user.php)..."
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-}"
if test -z "$ADMIN_PASS"; then
    echo -n "Senha para o administrador '$ADMIN_USER' (12-72 bytes): "
    read -rs ADMIN_PASS
    echo
fi
printf '%s\n%s\n' "$ADMIN_USER" "$ADMIN_PASS" | "$PHP_BIN" "$BACKEND/bin/create-user.php" --perfil=administrador --password-stdin
log "Administrador '$ADMIN_USER' criado."

# --- 7. Verificação de saúde ---
log "Verificando health check..."
HEALTH_OUTPUT="$("$PHP_BIN" -r '
require "'"$BACKEND"'/bootstrap.php";
\$db = new PDO("sqlite:'"$BACKEND"'/storage/database/vigiraiva.sqlite");
\$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ATTR_ERRMODE_EXCEPTION);
\$ctrl = new VigiRaiva\Controllers\ApiController(\$db, "'"$BACKEND"'");
\$ref = new ReflectionMethod(\$ctrl, "health");
\$ref->setAccessible(true);
echo json_encode(\$ref->invoke(\$ctrl), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
')" || die "Health check falhou"
log "Health: $HEALTH_OUTPUT"

log ""
log "=== Instalação concluída ==="
log "Repositório: $REPO_ROOT"
log "Backend: $BACKEND"
log "PHP: $PHP_BIN"
log "Próximos passos: iniciar servidor web (nginx/Apache com HTTPS) e rodar php backend/tests/run.php"
