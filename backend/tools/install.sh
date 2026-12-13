#!/usr/bin/env bash
#
# install.sh — Instalação reproduzível do VigiRaiva backend em Linux limpo.
#
# Uso: sudo PHP_BIN=/caminho/confiavel/php PHP_FPM_GROUP=www-data bash backend/tools/install.sh [RAIZ_DO_REPO]
#
# Requisitos: PHP 8.6.0 com pdo_sqlite, sqlite3, gd (WebP), fileinfo, exif, iconv.
# PHP_BIN deve apontar para um executável em diretórios controlados por root.
#
set -euo pipefail

REPO_ROOT="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}"
REPO_ROOT="$(realpath -e -- "$REPO_ROOT")"
BACKEND="$REPO_ROOT/backend"
PHP_BIN="${PHP_BIN:-$(command -v php 2>/dev/null || echo '')}"
PHP_FPM_USER="${PHP_FPM_USER:-www-data}"
PHP_FPM_GROUP="${PHP_FPM_GROUP:-$(id -gn "$PHP_FPM_USER" 2>/dev/null || echo '')}"

log() { echo "[install] $*"; }
die() { echo "[install] ERRO: $*" >&2; exit 1; }

# --- 0. Verificar repositório ---
test -f "$BACKEND/bootstrap.php" || die "bootstrap.php não encontrado em $BACKEND"
test -f "$BACKEND/composer.json" || die "composer.json não encontrado em $BACKEND"
test -d "$BACKEND/database/migrations" || die "migrations não encontradas"
test "$(id -u)" -eq 0 || die "Execute como root (sudo)."
id "$PHP_FPM_USER" >/dev/null 2>&1 || die "Usuário PHP-FPM inexistente: $PHP_FPM_USER"
getent group "$PHP_FPM_GROUP" >/dev/null || die "Grupo PHP-FPM inexistente: $PHP_FPM_GROUP"
id -nG "$PHP_FPM_USER" | tr ' ' '\n' | grep -Fxq "$PHP_FPM_GROUP" || die "Usuário PHP-FPM não pertence ao grupo $PHP_FPM_GROUP"
test "$(id -u "$PHP_FPM_USER")" -ne 0 || die "Conta PHP-FPM não pode ser root (UID 0): $PHP_FPM_USER"

# --- 1. PHP 8.6.0 ---
trusted_root_path() {
    local candidate="${1:-}" path mode
    test -n "$candidate" || return 1
    path="$(realpath -e -- "$candidate")" || return 1
    while :; do
        test "$(stat -c %u -- "$path")" -eq 0 || return 1
        mode="$(stat -c %a -- "$path")" || return 1
        (( (8#$mode & 0022) == 0 )) || return 1
        test "$path" = / && break
        path="$(dirname -- "$path")"
    done
}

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

trusted_root_path "$REPO_ROOT" || die "Instale a partir de uma árvore da aplicação controlada por root."
offending="$(find "$BACKEND" -path "$BACKEND/storage" -prune -o \( ! -user root -o -perm /022 \) -print -quit 2>/dev/null)" || die "Falha ao escanear a árvore do backend."
test -z "$offending" || die "Backend contém arquivos não controlados por root: $offending"
# Resolve PHP_BIN uma única vez ao caminho canônico, valida esse mesmo caminho
# e executa somente ele (evita alias/symlink sob diretório gravável ser checado
# em um alvo e executado em outro).
PHP_BIN="$(realpath -e -- "${PHP_BIN}" 2>/dev/null || echo '')"
test -n "$PHP_BIN" || die "PHP_BIN inválido ou não resolúvel."
trusted_root_path "$PHP_BIN" || die "PHP_BIN deve estar em caminho controlado por root, sem escrita por grupo/outros."
test -f "$PHP_BIN" && test -x "$PHP_BIN" || die "PHP_BIN inválido"
require_php "$PHP_BIN" || die "PHP 8.6.0 com pdo_sqlite, sqlite3, gd (WebP), fileinfo, exif e iconv é obrigatório."
log "PHP: $PHP_BIN ($( "$PHP_BIN" -r 'echo PHP_VERSION;' ))"
export PHP_BIN
export PATH="$(dirname -- "$PHP_BIN"):$PATH"
# Mesmo princípio para o Composer: resolve uma vez, valida, executa somente o canônico.
COMPOSER_BIN="$(command -v composer 2>/dev/null || echo '')"
COMPOSER_BIN="$(realpath -e -- "${COMPOSER_BIN}" 2>/dev/null || echo '')"
test -n "$COMPOSER_BIN" || die "Composer inválido ou não resolúvel."
trusted_root_path "$COMPOSER_BIN" || die "Composer deve estar em caminho controlado por root."
test -f "$COMPOSER_BIN" && test -x "$COMPOSER_BIN" || die "Composer inválido"

# Pré-validar o banco antes de qualquer alteração no repositório.
DB_FILE="$("$PHP_BIN" -r '
require $argv[1];
$configured = config("DB_PATH", "storage/database/vigiraiva.sqlite");
echo str_starts_with($configured, "/") ? $configured : dirname($argv[1]) . "/" . $configured;
' "$BACKEND/bootstrap.php")"
test -n "$DB_FILE" || die "DB_PATH vazio"
test ! -L "$DB_FILE" || die "DB_PATH não pode ser link simbólico"
DB_FILE="$(realpath -m -- "$DB_FILE")"
DB_DIR="$(dirname -- "$DB_FILE")"
# DB_PATH externo (fora de backend/storage): o instalador apenas verifica o acesso
# esperado e NUNCA altera dono/grupo/modo de um diretório existente fora da app.
# Em caso de não conformidade, falha com erro claro exigindo um diretório dedicado
# próprio da aplicação (ou o uso de backend/storage).
case "$DB_DIR" in
    "$BACKEND/storage"|"$BACKEND/storage/"*) ;;
    *)
        test -d "$DB_DIR" && test ! -L "$DB_DIR" || die "DB_PATH externo exige diretório dedicado já existente: $DB_DIR"
        trusted_root_path "$(dirname -- "$DB_DIR")" || die "Pai de DB_PATH externo não é controlado por root"
        test "$(stat -c %u -- "$DB_DIR")" -eq 0 || die "DB_PATH externo deve pertencer a root"
        test "$(stat -c %G -- "$DB_DIR")" = "$PHP_FPM_GROUP" || die "DB_PATH externo deve pertencer ao grupo $PHP_FPM_GROUP"
        db_mode="$(stat -c %a -- "$DB_DIR")"
        (( (8#$db_mode & 0070) == 0070 && (8#$db_mode & 0007) == 0 )) || die "DB_PATH externo exige acesso privado rwx para o grupo PHP-FPM"
        ;;
esac

# --- 2. Dependências Composer ---
log "Instalando dependências Composer..."
"$COMPOSER_BIN" install --working-dir="$BACKEND" --no-interaction --prefer-dist

# --- 3. .env ---
if test ! -f "$BACKEND/.env"; then
    log "Criando .env a partir de .env.example..."
    cp "$BACKEND/.env.example" "$BACKEND/.env"
fi
# Garante APP_ENV de produção para instalação limpa
sed -i 's/^APP_ENV=.*/APP_ENV=production/' "$BACKEND/.env"
chown "root:$PHP_FPM_GROUP" "$BACKEND/.env"
chmod 0640 "$BACKEND/.env"

# --- 4. Diretórios de storage e permissões ---
# O top-level storage e seus ancestrais até root são controlados por root,
# impedindo que a conta PHP-FPM substitua um diretório pai entre validação e uso.
log "Criando storage privado para o grupo PHP-FPM ($PHP_FPM_GROUP)..."
test ! -L "$BACKEND/storage" || die "Link simbólico recusado: $BACKEND/storage"
install -d -o root -g "$PHP_FPM_GROUP" -m 0770 "$BACKEND/storage"

# Descendentes sob storage são criados pela conta PHP-FPM não-root; root nunca
# provisiona diretórios aninhados sob storage gravável pelo serviço.
for dir in storage/database storage/uploads storage/uploads/ocorrencias storage/locks storage/tmp; do
    test ! -L "$BACKEND/$dir" || die "Link simbólico recusado: $BACKEND/$dir"
    runuser -u "$PHP_FPM_USER" -- install -d -g "$PHP_FPM_GROUP" -m 0770 "$BACKEND/$dir"
done
case "$DB_DIR" in
    "$BACKEND/storage"|"$BACKEND/storage/"*)
        # Diretório interno do app (storage/database): propriedade do app, criado
        # com permissões privadas. Nunca se aplica a DB_PATH externo.
        test ! -L "$DB_DIR" || die "Diretório do banco não pode ser link simbólico"
        runuser -u "$PHP_FPM_USER" -- install -d -g "$PHP_FPM_GROUP" -m 0770 "$DB_DIR"
        ;;
esac

# Valide os sidecars do SQLite (WAL/SHM) ANTES de abrir o banco: um link
# simbólico desviaria gravações para fora do storage após a primeira conexão.
for file in "$DB_FILE" "$DB_FILE-wal" "$DB_FILE-shm"; do
    test ! -L "$file" || die "Recusando link simbólico em caminho do banco: $file"
done

# --- 5. Migrações (executadas como a conta PHP-FPM; root não toca o banco) ---
log "Aplicando migrações..."
runuser -u "$PHP_FPM_USER" -- bash -c 'umask 007; exec "$1" "$2"' _ "$PHP_BIN" "$BACKEND/bin/migrate.php"

# --- 6. Primeiro administrador (executado como a conta PHP-FPM) ---
log "Criando primeiro administrador (via create-user.php)..."
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-}"
if test -z "$ADMIN_PASS"; then
    echo -n "Senha para o administrador '$ADMIN_USER' (12-72 bytes): "
    read -rs ADMIN_PASS
    echo
fi
printf '%s\n%s\n' "$ADMIN_USER" "$ADMIN_PASS" | runuser -u "$PHP_FPM_USER" -- bash -c 'umask 007; exec "$1" "$2" "$3" --perfil=administrador --password-stdin' _ "$PHP_BIN" "$BACKEND/bin/create-user.php"
log "Administrador '$ADMIN_USER' criado."

# --- 7. Verificação de saúde ---
log "Verificando health check..."
HEALTH_OUTPUT="$(runuser -u "$PHP_FPM_USER" -- "$PHP_BIN" -r '
require $argv[1];
$ctrl = new VigiRaiva\Controllers\ApiController(database(), $argv[2]);
$ref = new ReflectionMethod($ctrl, "health");
$result = $ref->invoke($ctrl);
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
exit($result["status"] === "ok" ? 0 : 1);
' "$BACKEND/bootstrap.php" "$BACKEND")" || die "Health check falhou: $HEALTH_OUTPUT"
log "Health: $HEALTH_OUTPUT"

log ""
log "=== Instalação concluída ==="
log "Repositório: $REPO_ROOT"
log "Backend: $BACKEND"
log "PHP: $PHP_BIN"
log "Próximos passos: iniciar PHP-FPM/HTTPS e verificar /api/health pelo servidor web."
