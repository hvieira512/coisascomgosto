#!/bin/sh
# Takes the checked-out code live: builds the image, dumps the database,
# migrates with the new image, and only then swaps the container, so a
# migration that fails leaves the old one serving. The deploy job runs it after
# pulling main, deploy/setup-server.sh on the first boot, and it is the
# rollback, after checking out the release to go back to (README, "Rolling
# back").
set -eu
cd "$(dirname "$0")/.."
COMPOSE="docker compose -f compose.prod.yml"

$COMPOSE build
$COMPOSE up -d --wait db

# There is no `down`, so a migration that rewrites data wrongly is undone by
# putting this back: deploy/restore.sh ~/backups/predeploy-SHA
DUMP=${BACKUP_DIR:-$HOME/backups}/predeploy-$(git rev-parse --short HEAD)
mkdir -p "$DUMP"
$COMPOSE exec -T db sh -c \
    'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysqldump --single-transaction -uroot "$MYSQL_DATABASE"' > "$DUMP/db.sql"
tail -1 "$DUMP/db.sql" | grep -q 'Dump completed' \
    || { echo "the database dump in $DUMP is incomplete: not migrating" >&2; exit 1; }

$COMPOSE run --rm web php artisan migrate --force
$COMPOSE up -d --wait --wait-timeout 120 --remove-orphans
docker image prune -f
