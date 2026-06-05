FROM oven/bun:latest AS assets
WORKDIR /app
COPY package.json bun.lock ./
RUN bun install --frozen-lockfile
COPY . .
RUN bun run build

FROM dunglas/frankenphp:latest as app

RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    bcmath \
    zip \
    intl \
    opcache \
    gd

COPY production.ini /usr/local/etc/php/conf.d/99-custom.ini

WORKDIR /app

COPY . .
COPY --from=assets /app/public/build ./public/build

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN composer install --no-dev --optimize-autoloader

RUN chown -R www-data:www-data storage bootstrap/cache public

COPY Caddyfile /etc/caddy/Caddyfile

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
