#!/bin/sh
# Puts a night from deploy/backup.sh back: the database as it was, and the
# photographs over the ones there now. Nothing is deleted, so a photograph
# uploaded since the backup stays.
#
#     deploy/restore.sh ~/backups/2026-11-27
#
# A night that is only on the remote comes back first with
# `rclone copy BACKUP_REMOTE/2026-11-27 ~/backups/2026-11-27`.
set -eu
cd "$(dirname "$0")/.."
FROM=${1:?usage: restore.sh BACKUP_FOLDER}

docker compose -f compose.prod.yml exec -T db sh -c \
    'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysql -uroot "$MYSQL_DATABASE"' < "$FROM/db.sql"
docker compose -f compose.prod.yml exec -T web tar -C /app/public/static/img -xz < "$FROM/photos.tar.gz"
echo "restored $FROM"
