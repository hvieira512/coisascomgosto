#!/bin/sh
# A night's copy of what is not in git: the database and the photographs. Lands
# in ~/backups/DATE, kept fourteen nights here, and copied to the rclone remote
# BACKUP_REMOTE names when there is one: b2crypt:, which encrypts on the way to
# B2 (README, "Backups"). Each run pings BACKUP_PING_URL, a
# dead-man's switch that emails when a night's ping is missing or says /fail.
# Both are read from the environment, else .env. deploy/setup-server.sh runs it
# nightly as the deploy user; deploy/restore.sh puts a night back.
set -eu
cd "$(dirname "$0")/.."

PING=${BACKUP_PING_URL:-$(sed -n 's/^BACKUP_PING_URL=//p' .env)}
BACKUP_DIR=${BACKUP_DIR:-$HOME/backups}
DIR=$BACKUP_DIR/$(date +%F)

# Built aside and moved into place whole, so a failed night leaves no folder
# for the remote copy to carry off as if it were a backup.
finish() {
    status=$?
    rm -rf "$DIR.part"
    if [ -n "$PING" ]; then
        [ $status = 0 ] || PING=$PING/fail
        curl -fsS -m 10 --retry 3 -o /dev/null "$PING" || echo "could not ping $PING"
    else
        echo "BACKUP_PING_URL is not set in .env: nobody hears about a failed night"
    fi
}
trap finish EXIT
rm -rf "$DIR.part"
mkdir -p "$DIR.part"

# One consistent snapshot, without locking the site out of its tables.
docker compose -f compose.prod.yml exec -T db sh -c \
    'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysqldump --single-transaction -uroot "$MYSQL_DATABASE"' > "$DIR.part/db.sql"
tail -1 "$DIR.part/db.sql" | grep -q 'Dump completed' \
    || { echo "the database dump is incomplete" >&2; exit 1; }
docker compose -f compose.prod.yml exec -T web tar -C /app/public/static/img -cz products collections events > "$DIR.part/photos.tar.gz"
rm -rf "$DIR"
mv "$DIR.part" "$DIR"

find "$BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -mtime +13 -exec rm -r {} +

REMOTE=${BACKUP_REMOTE:-$(sed -n 's/^BACKUP_REMOTE=//p' .env)}
if [ -n "$REMOTE" ]; then
    rclone copy "$BACKUP_DIR" "$REMOTE"
else
    echo "BACKUP_REMOTE is not set in .env: tonight's copy stays on this server only"
fi
echo "backed up $(du -sh "$DIR" | cut -f1) into $DIR"

# A full disk fails uploads and MySQL long before anyone looks, so it fails
# the night's ping too.
USED=$(df -P "$BACKUP_DIR" | awk 'NR == 2 { print $5 + 0 }')
[ "$USED" -lt 90 ] || { echo "the disk is $USED% full" >&2; exit 1; }
