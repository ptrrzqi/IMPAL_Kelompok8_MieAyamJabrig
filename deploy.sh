#!/usr/bin/env bash
# Redeploy CeLOE LMS on NixOS, optionally switching to another git branch.
# Preserves .env, MariaDB data volume, and uploaded storage files.
#
# Usage:
#   ./deploy.sh                  # pull current branch & redeploy
#   ./deploy.sh main             # switch to 'main', pull & redeploy
#   ./deploy.sh feat/notifikasi  # switch to 'feat/notifikasi', pull & redeploy
#   ./deploy.sh main --seed      # switch/pull, redeploy, and run db:seed
set -euo pipefail
cd "$(dirname "$0")"

BRANCH=""
RUN_SEED="false"

for arg in "$@"; do
  case "$arg" in
    --seed) RUN_SEED="true" ;;
    -h|--help)
      echo "Usage: ./deploy.sh [branch] [--seed]"
      exit 0
      ;;
    *)
      if [ -z "$BRANCH" ]; then
        BRANCH="$arg"
      else
        echo "Unexpected argument: $arg"
        exit 1
      fi
      ;;
  esac
done

if [ ! -f .env ]; then
  echo ".env not found. Running ./setup.sh first..."
  exec ./setup.sh
fi

echo "[1/4] Fetching latest commits from origin..."
git fetch origin --prune

if [ -n "$BRANCH" ]; then
  echo "[2/4] Switching to branch '${BRANCH}'..."
  if git show-ref --verify --quiet "refs/heads/${BRANCH}"; then
    git checkout "$BRANCH"
  else
    git checkout -b "$BRANCH" "origin/${BRANCH}"
  fi
  git pull --ff-only origin "$BRANCH"
else
  CURRENT_BRANCH="$(git rev-parse --abbrev-ref HEAD)"
  echo "[2/4] Pulling latest changes on '${CURRENT_BRANCH}'..."
  git pull --ff-only origin "$CURRENT_BRANCH"
fi

echo "[3/4] Rebuilding and restarting containers (DB & storage preserved)..."
docker compose up -d --build

echo "Waiting for lms-app to finish booting..."
for _ in $(seq 1 45); do
  status="$(docker inspect --format='{{.State.Health.Status}}' lms-app 2>/dev/null || true)"
  if [ "$status" = "healthy" ]; then
    break
  fi
  sleep 2
done

echo "[4/4] Running migrations and refreshing Laravel caches..."
docker compose exec -T app php artisan migrate --force --no-interaction
if [ "$RUN_SEED" = "true" ]; then
  docker compose exec -T app php artisan db:seed --force --no-interaction
fi
docker compose exec -T app php artisan optimize:clear --no-interaction
docker compose exec -T app php artisan config:cache --no-interaction
docker compose exec -T app php artisan route:cache --no-interaction
docker compose exec -T app php artisan view:cache --no-interaction

echo ""
echo "Deployed commit: $(git log -1 --oneline)"
docker run --rm --network tunnel_net curlimages/curl:latest -fsS -I http://lms-web:80/up | head -n 1

