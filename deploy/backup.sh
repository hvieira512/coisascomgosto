#!/bin/sh
# A night's copy of what is not in git: the database and the photographs. Lands
# in ~/backups/DATE, kept fourteen nights here, and copied to the rclone remote
# BACKUP_REMOTE names (in the environment, else .env) when there is one.
# deploy/setup-server.sh runs it nightly as the deploy user; deploy/restore.sh
# puts a night back.
set -eu
cd "$(dirname "$0")/.."

BACKUP_DIR=${BACKUP_DIR:-$HOME/backups}
DIR=$BACKUP_DIR/$(date +%F)
mkdir -p "$DIR"

# One consistent snapshot, without locking the site out of its tables.
docker compose -f compose.prod.yml exec -T db sh -c \
    'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysqldump --single-transaction -uroot "$MYSQL_DATABASE"' > "$DIR/db.sql"
docker compose -f compose.prod.yml exec -T web tar -C /app/public/static/img -cz products collections > "$DIR/photos.tar.gz"

find "$BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -mtime +13 -exec rm -r {} +

REMOTE=${BACKUP_REMOTE:-$(sed -n 's/^BACKUP_REMOTE=//p' .env)}
if [ -n "$REMOTE" ]; then
    rclone copy "$BACKUP_DIR" "$REMOTE"
else
    echo "BACKUP_REMOTE is not set in .env: tonight's copy stays on this server only"
fi
echo "backed up $(du -sh "$DIR" | cut -f1) into $DIR"
