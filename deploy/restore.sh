#!/bin/sh
# Puts a backup back: a night from deploy/backup.sh, or the dump deploy/deploy.sh
# takes before it migrates. The database is recreated from the dump and brought
# up to the running code's migrations; the photographs, when the folder has
# them, go over the ones there now. Nothing is deleted, so a photograph uploaded
# since the backup stays.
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
echo "restored $FROM"
