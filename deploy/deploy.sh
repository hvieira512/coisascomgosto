#!/bin/sh
# Takes the checked-out code live: builds the image, dumps the database,
# migrates with the new image, and only then swaps the container, so a
# migration that fails leaves the old one serving, and a new container that
# never turns healthy gives way to the previous image. The deploy job runs it
# after checking out the commit its checks passed on (the deploy key's forced
# command, from deploy/setup-server.sh), setup-server.sh on the first boot, and it is the
# manual rollback, after checking out the release to go back to (README,
# "Rolling back").
set -eu
cd "$(dirname "$0")/.."
COMPOSE="docker compose -f compose.prod.yml"
IMAGE=coisascomgosto-web

# compose.prod.yml joins this network, shared with the portfolio's stack.
docker network inspect edge >/dev/null 2>&1 || docker network create edge >/dev/null

# The base images float on their minor line (PHP 8.4, MySQL 8.4), and only a
# pull brings their patch releases in.
$COMPOSE build --pull
$COMPOSE pull -q db
$COMPOSE up -d --wait db

# There is no `down`, so a migration that rewrites data wrongly is undone by
# putting this back: deploy/restore.sh ~/backups/predeploy-SHA-TIME. The time
# keeps a retried deploy of the same commit from dumping over the clean copy.
DUMP=${BACKUP_DIR:-$HOME/backups}/predeploy-$(git rev-parse --short HEAD)-$(date +%Y%m%d-%H%M%S)
mkdir -p "$DUMP"
$COMPOSE exec -T db sh -c \
    'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysqldump --single-transaction -uroot "$MYSQL_DATABASE"' > "$DUMP/db.sql"
tail -1 "$DUMP/db.sql" | grep -q 'Dump completed' \
    || { echo "the database dump in $DUMP is incomplete: not migrating" >&2; exit 1; }

$COMPOSE run --rm web php artisan migrate --force
# Compose removes the old container before the new one has to prove itself,
# so one that never turns healthy is replaced by the last release that did.
# Migrations add first and remove later, so that image runs on the new schema.
if ! $COMPOSE up -d --wait --wait-timeout 120 --remove-orphans; then
    echo "the new release never turned healthy: back to the previous image" >&2
    docker tag $IMAGE:previous $IMAGE
    $COMPOSE up -d --wait --wait-timeout 120
    exit 1
fi
docker tag $IMAGE $IMAGE:previous
docker image prune -f
docker builder prune -f --filter until=168h
