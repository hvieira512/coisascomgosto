# FrankenPHP: Caddy and PHP in one process, so one container serves the app,
# with no separate nginx or PHP-FPM to configure.
FROM dunglas/frankenphp:1-php8.4

# gd re-encodes uploaded photographs (which is what strips the EXIF a phone
# writes into them); pdo_mysql is the database; zip is how Composer unpacks.
RUN install-php-extensions gd pdo_mysql opcache zip

# The image ships no php.ini at all, so PHP runs on its compiled-in defaults.
# PHP's own production file, then this project's few settings over it.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Dependencies first: this layer is cached until composer.lock changes.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chmod +x docker/entrypoint.sh

# Runs as a non-root user. Only storage/, bootstrap/cache and the photograph
# folders are written at runtime. The capability is what lets that user bind
# 80 and 443 in production. events/ has nothing in the repository; made here,
# its volume starts out owned by app rather than root.
RUN useradd --create-home --shell /bin/bash app \
    && mkdir -p /app/public/static/img/events \
    && chown -R app:app /app/storage /app/bootstrap/cache /app/public/static/img /data /config \
    && setcap cap_net_bind_service=+ep /usr/local/bin/frankenphp
USER app

# Plain HTTP on 8000 in development. Production sets SERVER_NAME to the domain
# (compose.prod.yml), and Caddy then serves it on 80 and 443 with a certificate
# it fetches and renews itself.
ENV SERVER_NAME=:8000

# Cache-Control and the Content-Security-Policy, from the source in both
# stacks (development bind-mounts it over /app).
ENV CADDY_SERVER_EXTRA_DIRECTIVES='import /app/docker/headers.caddy'
EXPOSE 8000

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
