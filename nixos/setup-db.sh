#!/usr/bin/env bash
# One-time setup for hosting CeLOE LMS MariaDB 11 on NixOS (aselabhead@nixos)
# connected to the centralized Cloudflare Tunnel network (`tunnel_net`).
set -euo pipefail
cd "$(dirname "$0")/.."

rand() { head -c 48 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24; }

command -v docker >/dev/null || { echo "Docker not found. Enable virtualisation.docker in NixOS first."; exit 1; }
docker info >/dev/null 2>&1 || { echo "Docker daemon not reachable."; exit 1; }

# 1. Ensure shared Cloudflare tunnel network exists
if ! docker network inspect tunnel_net >/dev/null 2>&1; then
  echo "Creating shared Docker network: tunnel_net"
  docker network create tunnel_net
fi

# 2. Create .env with strong random DB passwords if missing
if [ ! -f .env ]; then
  echo "Creating .env with generated MariaDB credentials..."
  cp .env.example .env
  sed -i "s|^# DB_PASSWORD=.*|DB_PASSWORD=$(rand)|" .env
  sed -i "s|^# DB_ROOT_PASSWORD=.*|DB_ROOT_PASSWORD=$(rand)|" .env
  if [ -n "${LMS_DATA_ROOT:-}" ]; then
    sed -i "s|^# DB_DATA_PATH=.*|DB_DATA_PATH=${LMS_DATA_ROOT}/mariadb|" .env
  fi
  chmod 600 .env
else
  echo ".env already exists, keeping current credentials."
fi

# 3. Ensure persistent host directory exists (only when LMS_DATA_ROOT is explicitly set)
if [ -n "${LMS_DATA_ROOT:-}" ] && [ ! -d "${LMS_DATA_ROOT}/mariadb" ]; then
  mkdir -p "${LMS_DATA_ROOT}/mariadb" 2>/dev/null || sudo mkdir -p "${LMS_DATA_ROOT}/mariadb"
fi

# 4. Start MariaDB 11 attached to tunnel_net
echo "Starting MariaDB 11 container (lms-db)..."
docker compose -f docker-compose.db.yml up -d

echo "Waiting for lms-db healthcheck..."
for _ in $(seq 1 30); do
  status="$(docker inspect --format='{{.State.Health.Status}}' lms-db 2>/dev/null || true)"
  if [ "$status" = "healthy" ]; then
    break
  fi
  sleep 2
done

echo ""
echo "=== MariaDB Status ==="
docker inspect lms-db --format 'Status: {{.State.Health.Status}} | Networks: {{range $k,$v := .NetworkSettings.Networks}}{{$k}} {{end}}'
echo ""
echo "Next step: In Cloudflare Zero Trust Dashboard -> Tunnels -> Public Hostname:"
echo "  Subdomain : lms-db"
echo "  Domain    : aselaboratory.com"
echo "  Type      : TCP"
echo "  URL       : lms-db:3306"
echo ""
echo "Copy these values into your local Windows .env:"
grep -E '^(DB_DATABASE|DB_USERNAME|DB_PASSWORD)=' .env

