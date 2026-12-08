#!/bin/sh
set -eu

# Garante que os diretórios de banco, fotos e logs existam e tenham permissão
# para o usuário www-data (inclusive quando apontados para um volume em /dados).
BANCO_DIR="$(dirname "${VIGIRAIVA_BANCO:-/var/www/html/backend/database/vigiraiva.sqlite}")"
FOTOS_DIR="${VIGIRAIVA_FOTOS:-/var/www/html/backend/storage/fotos}"
LOGS_DIR="/var/www/html/backend/storage/logs"

mkdir -p "$BANCO_DIR" "$FOTOS_DIR" "$LOGS_DIR"
chown -R www-data:www-data "$BANCO_DIR" "$FOTOS_DIR" "$LOGS_DIR"

# Executa migrations e importação de bairros de forma idempotente
su -s /bin/sh www-data -c "php /var/www/html/backend/bin/migrar.php"
su -s /bin/sh www-data -c "php /var/www/html/backend/bin/importar-bairros.php"

# Inicia PHP-FPM em segundo plano e Nginx em primeiro plano
php-fpm -D
exec nginx -g 'daemon off;'
