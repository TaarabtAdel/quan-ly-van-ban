FROM php:8.1-cli
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN docker-php-ext-install pdo_mysql && echo "upload_max_filesize=15M\npost_max_size=80M" > /usr/local/etc/php/conf.d/uploads.ini
