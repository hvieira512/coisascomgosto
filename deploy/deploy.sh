#!/bin/sh
# Takes the checked-out code live: builds the image, migrates with it, and only
# then swaps the container, so a migration that fails leaves the old one
# serving. The deploy job runs it after pulling main, deploy/setup-server.sh on
# the first boot, and it is the rollback, after checking out the release to go
# back to (README, "Rolling back").
set -eu
cd "$(dirname "$0")/.."

docker compose -f compose.prod.yml build
docker compose -f compose.prod.yml run --rm web php artisan migrate --force
docker compose -f compose.prod.yml up -d --wait --wait-timeout 120 --remove-orphans
docker image prune -f
