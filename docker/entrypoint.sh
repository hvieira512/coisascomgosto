#!/bin/sh
# Development brings the schema up to date on start, so `docker compose up` on a
# fresh database is enough. Production migrates before the container is swapped
# (deploy/deploy.sh), so a migration that fails leaves the old one serving; here
# it only compiles config, routes and views, which the bind mount in development
# would serve stale.
set -e

if [ "$APP_ENV" = "production" ]; then
    php artisan optimize
else
    php artisan migrate --force
fi

exec "$@"
