#!/usr/bin/env bash
# One-time setup for hosting the full CeLOE LMS web stack on NixOS (aselabhead@nixos)
# behind the centralized Cloudflare Zero Trust Tunnel (`tunnel_net`).
# Safe to re-run (idempotent).
set -euo pipefail
cd "$(dirname "$0")"

rand_pw() { head -c 48 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24; }
rand_key() { echo "base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"; }

command -v docker >/dev/null || { echo "Docker not found. Enable virtualisation.docker in NixOS first."; exit 1; }
docker info >/dev/null 2>&1 || { echo "Docker daemon not reachable (check docker group / service)."; exit 1; }

# 1. Ensure shared Cloudflare tunnel network exists
if ! docker network inspect tunnel_net >/dev/null 2>&1; then
  echo "Creating shared Docker network: tunnel_net"
  docker network create tunnel_net
fi

# 2. Create .env with persistent APP_KEY, strong DB secrets, and Cloudflare prod overlay
if [ ! -f .env ]; then
  echo "Creating .env with generated APP_KEY and MariaDB credentials..."
  cp .env.example .env
  sed -i "s|^# APP_KEY=.*|APP_KEY=$(rand_key)|" .env
  sed -i "s|^# DB_PASSWORD=.*|DB_PASSWORD=$(rand_pw)|" .env
  sed -i "s|^# DB_ROOT_PASSWORD=.*|DB_ROOT_PASSWORD=$(rand_pw)|" .env
  sed -i "s|^AUTO_MIGRATE=.*|AUTO_MIGRATE=true|" .env
  sed -i "s|^# COMPOSE_FILE=.*|COMPOSE_FILE=docker-compose.yml:docker-compose.prod.yml|" .env
  if [ -n "${LMS_DATA_ROOT:-}" ]; then
    sed -i "s|^# DB_DATA_PATH=.*|DB_DATA_PATH=${LMS_DATA_ROOT}/mariadb|" .env
    sed -i "s|^# STORAGE_PATH=.*|STORAGE_PATH=${LMS_DATA_ROOT}/storage|" .env
    for d in mariadb storage backups; do
      mkdir -p "${LMS_DATA_ROOT}/${d}" 2>/dev/null || sudo mkdir -p "${LMS_DATA_ROOT}/${d}"
    done
  fi
  chmod 600 .env
else
  echo ".env already exists, keeping existing secrets and configuration."
fi

# 3. Build and start the full stack (web + app + db)
echo "Building and starting CeLOE LMS (lms-web, lms-app, lms-db)..."
docker compose up -d --build

# 4. Wait for app container to become healthy (migrations run automatically via entrypoint.sh)
echo "Waiting for lms-app to finish migrations and start..."
for _ in $(seq 1 45); do
  status="$(docker inspect --format='{{.State.Health.Status}}' lms-app 2>/dev/null || true)"
  if [ "$status" = "healthy" ]; then
    break
  fi
  sleep 2
done

# 5. Seed initial demo data (idempotent: uses updateOrCreate)
echo "Seeding demo users and courses..."
docker compose exec -T app php artisan db:seed --force

# 6. Verify reachability from inside tunnel_net (per Cloudflare Shared Tunnel Guide)
echo "Verifying lms-web reachability on tunnel_net..."
if docker run --rm --network tunnel_net curlimages/curl:latest -fsS -o /dev/null http://lms-web:80/up; then
  echo "OK: http://lms-web:80/up is reachable inside tunnel_net!"
else
  echo "WARNING: lms-web did not respond on /up yet. Check: docker compose logs -f web app"
fi

echo ""
echo "=== Deployment Complete ==="
echo "Configure Cloudflare Zero Trust Dashboard -> Networks -> Tunnels -> Public Hostname:"
echo "  1) Web App:"
echo "     Subdomain : lms (matches APP_URL in .env)"
echo "     Domain    : aselaboratory.com"
echo "     Type      : HTTP"
echo "     URL       : lms-web:80"
echo ""
echo "  2) (Optional) Remote MariaDB TCP Access:"
echo "     Subdomain : lms-db"
echo "     Domain    : aselaboratory.com"
echo "     Type      : TCP"
echo "     URL       : lms-db:3306"
echo ""
echo "Future updates / branch switching: ./deploy.sh [branch] [--seed]"
