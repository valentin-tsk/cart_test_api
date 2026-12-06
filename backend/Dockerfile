FROM php:8.3-cli-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    git \
    unzip \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json ./
RUN composer install --no-interaction --prefer-dist

COPY . .

EXPOSE 8080

CMD ["sh", "-c", "[ -d vendor ] || composer install --no-interaction --prefer-dist && mkdir -p runtime && php yii migrate --interactive=0 && ./vendor/bin/openapi controllers forms -o web/openapi.yaml && php -S 0.0.0.0:8080 -t web"]