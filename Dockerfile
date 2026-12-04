FROM dunglas/frankenphp:1-php8.4-alpine AS php-base

WORKDIR /app

RUN install-php-extensions gd pdo_mysql zip

FROM node:24-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm ci && npm run build

FROM php-base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY . .

RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader

FROM php-base AS runtime

COPY --from=dependencies /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
COPY Caddyfile /etc/caddy/Caddyfile

ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=cookie \
    CACHE_STORE=array \
    VIEW_COMPILED_PATH=/tmp

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
