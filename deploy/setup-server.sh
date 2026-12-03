#!/bin/sh
# Sets up a fresh Ubuntu or Debian server to run the shop, start to finish. From your own
# machine, in the project folder:
#
#     ssh root@SERVER sh -s coisascomgosto.pt coisascomgosto.com < deploy/setup-server.sh
#
# or, on a provider whose images log you in as a sudo user instead of root
# (OVH's Ubuntu images: `ubuntu`):
#
#     ssh ubuntu@SERVER sudo sh -s coisascomgosto.pt coisascomgosto.com < deploy/setup-server.sh
#
# Installs Docker, makes a `deploy` user for the site and for the deploy job,
# clones main under /srv, writes a .env with freshly generated secrets, starts
# the stack, and prints the one key to put in GitHub. Safe to run again: every
# step checks before it acts.
set -eu

DOMAIN="${1:?usage: setup-server.sh DOMAIN [MORE_DOMAINS...]}"
# Every domain given answers, with and without www.
NAMES=$(for d in "$@"; do printf '%s, www.%s, ' "$d" "$d"; done)
NAMES=${NAMES%, }
REPO=https://github.com/hvieira512/coisascomgosto.git
DIR=/srv/coisascomgosto

export DEBIAN_FRONTEND=noninteractive
# Minimal images (netcup's Debian) come without git or curl.
for tool in git curl; do
    command -v $tool >/dev/null || { apt-get update -q && apt-get install -y -q $tool; }
done
# Security updates install themselves, and the clock is the shop's, so the
# nightly backup runs at 03:30 in Portugal.
apt-get update -q >/dev/null && apt-get install -y -q unattended-upgrades >/dev/null
# Not every image switches the daily run on (netcup's Debian 13 did not).
printf 'APT::Periodic::Update-Package-Lists "1";\nAPT::Periodic::Unattended-Upgrade "1";\n' \
    > /etc/apt/apt.conf.d/20auto-upgrades
timedatectl set-timezone Europe/Lisbon
# Docker from Docker's own script: Ubuntu's package lags behind.
command -v docker >/dev/null || curl -fsSL https://get.docker.com | sh

# The site runs as `deploy`, which may use Docker but has no password and no
# sudo. It gets the SSH keys of whoever is running this, so the key that
# opened the server opens it too.
KEYS=$(getent passwd "${SUDO_USER:-root}" | cut -d: -f6)/.ssh/authorized_keys
id deploy >/dev/null 2>&1 || useradd --create-home --shell /bin/bash --groups docker deploy
# The containers log to the system journal, which this group may read.
usermod -aG systemd-journal deploy
install -d -m 700 -o deploy -g deploy /home/deploy/.ssh
[ -f /home/deploy/.ssh/authorized_keys ] \
    || install -m 600 -o deploy -g deploy "$KEYS" /home/deploy/.ssh/authorized_keys

# Keys only from here on, once there is a key to get in with: the provider's
# root password usually sits in an inbox.
if [ -s "$KEYS" ]; then
    printf 'PasswordAuthentication no\nKbdInteractiveAuthentication no\nPermitRootLogin prohibit-password\n' \
        > /etc/ssh/sshd_config.d/00-keys-only.conf
    sshd -t && systemctl reload ssh
fi

[ -d "$DIR" ] || { install -d -o deploy -g deploy "$DIR" && su deploy -c "git clone -q $REPO $DIR"; }

# .env from the documented template, with secrets of its own. Written once:
# the database password in it is the database's.
if [ ! -f "$DIR/.env" ]; then
    secret() { openssl rand -base64 48 | tr -d '/+=' | cut -c1-40; }
    cp "$DIR/.env.example" "$DIR/.env"
    sed -i \
        -e "s|^APP_ENV=.*|APP_ENV=production|" \
        -e "s|^APP_DEBUG=.*|APP_DEBUG=false|" \
        -e "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" \
        -e "s|^JWT_SECRET_KEY=.*|JWT_SECRET_KEY=$(secret)|" \
        -e "s|^MYSQL_PASSWORD=.*|MYSQL_PASSWORD=$(secret)|" \
        -e "s|^MYSQL_ROOT_PASSWORD=.*|MYSQL_ROOT_PASSWORD=$(secret)|" \
        -e "s|^# SERVER_NAME=.*|SERVER_NAME=$NAMES|" \
        "$DIR/.env"
    chown deploy:deploy "$DIR/.env"
    chmod 600 "$DIR/.env"
fi

# A key of its own for the deploy job. The private half goes into the GitHub
# secret DEPLOY_SSH_KEY; it is printed below on the run that makes it, and
# otherwise never leaves the server. It may run one thing, `deploy SHA`, for a
# commit on main: no shell, no forwarding. The command lives outside the
# checkout, so a rollback to an older commit cannot take it away.
NEW_KEY=
if [ ! -f /home/deploy/.ssh/github-deploy ]; then
    su deploy -c "ssh-keygen -q -t ed25519 -N '' -C github-deploy -f /home/deploy/.ssh/github-deploy"
    NEW_KEY=1
fi
cat > /usr/local/bin/coisascomgosto-deploy <<EOF
#!/bin/sh
set -euf
set -- \${SSH_ORIGINAL_COMMAND:-}
[ \$# = 2 ] && [ "\$1" = deploy ] && printf %s "\$2" | grep -Eqx '[0-9a-f]{40}' \\
    || { echo "usage: deploy SHA" >&2; exit 2; }
cd $DIR
git fetch -q origin main
git merge-base --is-ancestor "\$2" origin/main || { echo "\$2 is not on main" >&2; exit 1; }
git checkout -q --detach "\$2"
exec deploy/deploy.sh
EOF
chmod 755 /usr/local/bin/coisascomgosto-deploy
AUTH=/home/deploy/.ssh/authorized_keys
{ grep -v ' github-deploy$' $AUTH || true
  printf 'restrict,command="/usr/local/bin/coisascomgosto-deploy" %s\n' "$(cat /home/deploy/.ssh/github-deploy.pub)"
} > $AUTH.new
install -m 600 -o deploy -g deploy $AUTH.new $AUTH && rm $AUTH.new

su deploy -c "cd $DIR && deploy/deploy.sh"

# The nightly backup (deploy/backup.sh) as the deploy user, into ~/backups, and
# rclone for its off-site copy once BACKUP_REMOTE in .env names a remote. The
# remotes (b2, and the b2crypt that encrypts over it) are made by hand with
# `rclone config` as deploy: the crypt password is typed by a person, never
# generated here (README, "Backups").
command -v rclone >/dev/null || { apt-get update -q && apt-get install -y -q rclone; }
command -v crontab >/dev/null || { apt-get update -q && apt-get install -y -q cron; }
# Each line goes in once, recognised by what it runs. After the backup, the
# events older than 400 days and photograph rows removed 30 days ago go nightly
# (model:prune), and app:sweep runs weekly, so files unused for 30 days (counted
# from the sweep that first saw them unused) go.
cron() {
    su deploy -c "crontab -l 2>/dev/null | grep -qF '$1' \
        || (crontab -l 2>/dev/null; echo '$2 $1') | crontab -"
}
ARTISAN="cd $DIR && docker compose -f compose.prod.yml exec -T web php artisan"
cron "$DIR/deploy/backup.sh >> /home/deploy/backups.log 2>&1" '30 3 * * *'
cron "$ARTISAN model:prune >> /home/deploy/prune.log 2>&1" '45 3 * * *'
cron "$ARTISAN app:sweep >> /home/deploy/sweep.log 2>&1" '15 4 * * 0'

ADDRESS=$(curl -fsS https://api.ipify.org || hostname -I | cut -d' ' -f1)
# The known_hosts line the deploy job pins this server by: what ssh-keyscan
# would print from outside.
HOST_KEY="$ADDRESS $(cut -d' ' -f1,2 /etc/ssh/ssh_host_ed25519_key.pub)"
cat <<EOF

Done. The site is up and answers at https://$DOMAIN as soon as the DNS points
at $ADDRESS.

In GitHub, Settings > Secrets and variables > Actions, add:

  Variables   DEPLOY_HOST = $ADDRESS
              DEPLOY_USER = deploy
              DEPLOY_HOST_KEY = $HOST_KEY
EOF
if [ -n "$NEW_KEY" ]; then
    echo '  Secret      DEPLOY_SSH_KEY = everything between the lines below, BEGIN and END included'
    echo
    cat /home/deploy/.ssh/github-deploy
else
    echo '  The secret DEPLOY_SSH_KEY is unchanged: the key was made on an earlier run.'
fi
