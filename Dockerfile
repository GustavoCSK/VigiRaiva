FROM php:8.3-fpm-alpine

# Dependências de sistema para Nginx e extensões PHP (gd, exif, mbstring, pdo_sqlite)
RUN apk add --no-cache \
    nginx \
    sqlite-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd exif mbstring pdo_sqlite \
    && rm -rf /var/cache/apk/*

# Configurações de PHP exigidas pelo Vigiraiva (upload de fotos e segurança)
RUN { \
    echo "upload_max_filesize = 8M"; \
    echo "post_max_size = 48M"; \
    echo "max_file_uploads = 20"; \
    echo "expose_php = Off"; \
} > /usr/local/etc/php/conf.d/vigiraiva.ini

# Garante que o Nginx rode com o mesmo usuário do PHP-FPM
RUN sed -i 's/^user .*;/user www-data;/' /etc/nginx/nginx.conf

WORKDIR /var/www/html

COPY backend ./backend
COPY frontend ./frontend
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /var/www/html/backend/database \
                /var/www/html/backend/storage/fotos \
                /var/www/html/backend/storage/logs \
    && chown -R www-data:www-data /var/www/html/backend/database /var/www/html/backend/storage

ENV VIGIRAIVA_AMBIENTE=producao

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
