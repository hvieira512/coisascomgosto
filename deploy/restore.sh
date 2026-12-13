#!/bin/sh
# Puts a backup back: a night from deploy/backup.sh, or the dump deploy/deploy.sh
# takes before it migrates. The database as it is now is dumped first, into
# ~/backups/prerestore-TIME, so restoring the wrong folder is itself undone by
# restoring that one. The site shows the maintenance page meanwhile. The
# database is recreated from the dump and brought up to the running code's
# migrations; the photographs, when the folder has them, go over the ones there
# now.
#
#     deploy/restore.sh ~/backups/2026-11-27
#
# A night that is only on the remote comes back first, decrypted, with
# `rclone copy b2crypt:2026-11-27 ~/backups/2026-11-27`.
set -eu
cd "$(dirname "$0")/.."
FROM=${1:?usage: restore.sh BACKUP_FOLDER}
COMPOSE="docker compose -f compose.prod.yml"

# mysqldump ends a dump it finished with this line; an empty or cut-off file
# would otherwise "restore" by wiping the database.
tail -1 "$FROM/db.sql" | grep -q 'Dump completed' \
    || { echo "$FROM/db.sql is empty or incomplete: nothing restored" >&2; exit 1; }

$COMPOSE exec -T web php artisan down
trap 'echo "restore failed: the site is still on its maintenance page; fix what failed, rerun, or bring it back with: $COMPOSE exec web php artisan up" >&2' EXIT
SAFETY=${BACKUP_DIR:-$HOME/backups}/prerestore-$(date +%Y%m%d-%H%M%S)
mkdir -p "$SAFETY"
$COMPOSE exec -T db sh -c \
    'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysqldump --single-transaction -uroot "$MYSQL_DATABASE"' > "$SAFETY/db.sql"
tail -1 "$SAFETY/db.sql" | grep -q 'Dump completed' \
    || { echo "could not dump the current database to $SAFETY: nothing restored, the site stays down" >&2; exit 1; }

# A clean database, so a table a later migration made does not survive to
# block that migration. The app user's grants are on the name and stay.
$COMPOSE exec -T db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysql -uroot \
    -e "DROP DATABASE \`$MYSQL_DATABASE\`; CREATE DATABASE \`$MYSQL_DATABASE\`"'
$COMPOSE exec -T db sh -c \
    'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysql -uroot "$MYSQL_DATABASE"' < "$FROM/db.sql"
$COMPOSE exec -T web php artisan migrate --force

if [ -f "$FROM/photos.tar.gz" ]; then
    $COMPOSE exec -T web tar -C /app/public/static/img -xz < "$FROM/photos.tar.gz"
fi
$COMPOSE exec -T web php artisan up
trap - EXIT
echo "restored $FROM; the database as it was is in $SAFETY"

# The restored rows do not know these files, so app:sweep deletes them 30 days
# after its next run unless a piece takes them back.
NEWER=$($COMPOSE exec -T web find /app/public/static/img/products /app/public/static/img/collections \
        /app/public/static/img/events -type f -newermt "@$(stat -c %Y "$FROM/db.sql")")
if [ -n "$NEWER" ]; then
    echo "Photographs uploaded after this backup, which no piece uses now (app:sweep removes them in about 30 days):"
    echo "$NEWER"
fi
