#!/usr/bin/env bash
set -e

echo "==> Checking Docker..."
if ! docker info >/dev/null 2>&1; then
    echo "Error: Docker is not running or your user lacks permission to access /var/run/docker.sock."
    echo "Make sure Docker Desktop is open (with WSL Integration enabled) or run: sudo usermod -aG docker \$USER && newgrp docker"
    exit 1
fi

case "$(pwd)" in
    /mnt/*)
        echo "Warning: You are running inside /mnt/c. For faster Docker builds and fewer permission issues, clone into your WSL home directory (~/) instead."
        ;;
esac

if [[ "$(pwd)" == *" "* ]]; then
    echo "Error: Current directory path contains spaces ($(pwd)). Move the project to a path without spaces (e.g. ~/KimAppleTechWeb)."
    exit 1
fi

echo "==> Preparing .env file..."
if [ ! -f .env ]; then
    cp .env.example .env
    echo "Created .env from .env.example"
else
    echo ".env already exists, keeping existing configuration"
fi

echo "==> Installing Composer dependencies (no local PHP required)..."
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    composer:latest \
    composer install --ignore-platform-reqs --no-interaction

echo "==> Building and starting Docker containers..."
docker compose up -d --build

SERVICES=$(docker compose config --services)
if echo "$SERVICES" | grep -qx "app"; then
    APP_SERVICE="app"
elif echo "$SERVICES" | grep -qx "laravel.test"; then
    APP_SERVICE="laravel.test"
else
    APP_SERVICE=$(echo "$SERVICES" | head -n 1)
fi
echo "Using Laravel container service: $APP_SERVICE"

echo "==> Ensuring .env and dev/test packages exist inside container..."
docker compose exec -T "$APP_SERVICE" sh -c '[ -f .env ] || cp .env.example .env'
docker compose exec -T "$APP_SERVICE" composer install --no-interaction

echo "==> Checking application key..."
CONTAINER_APP_KEY=$(docker compose exec -T "$APP_SERVICE" printenv APP_KEY 2>/dev/null || true)
if ! grep -q "^APP_KEY=base64:" .env && [ -z "$CONTAINER_APP_KEY" ]; then
    docker compose exec -T "$APP_SERVICE" php artisan key:generate --force
else
    echo "APP_KEY already configured"
fi

echo "==> Running database migrations and seeders..."
MAX_TRIES=15
COUNT=1
until docker compose exec -T "$APP_SERVICE" php artisan migrate --seed --force; do
    if [ "$COUNT" -ge "$MAX_TRIES" ]; then
        echo "Error: Database did not become ready in time. Check 'docker compose logs' and re-run ./setup.sh."
        exit 1
    fi
    echo "Database still initializing (attempt $COUNT/$MAX_TRIES) — retrying in 3s..."
    COUNT=$((COUNT + 1))
    sleep 3
done

echo "==> Installing Node dependencies and building frontend assets..."
if docker compose exec -T "$APP_SERVICE" sh -c "command -v npm >/dev/null 2>&1"; then
    docker compose exec -T "$APP_SERVICE" sh -c "npm install && npm run build"
else
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "$(pwd):/var/www/html" \
        -w /var/www/html \
        node:20-alpine \
        sh -c "npm install && npm run build"
fi

echo "==> Clearing caches..."
docker compose exec -T "$APP_SERVICE" php artisan optimize:clear

HOST_PORT=$(docker compose port "$APP_SERVICE" 80 2>/dev/null | awk -F: '{print $2}')
if [ -z "$HOST_PORT" ]; then
    HOST_PORT=$(docker compose port "$APP_SERVICE" 8000 2>/dev/null | awk -F: '{print $2}')
fi

echo ""
echo "Setup complete!"
if [ -n "$HOST_PORT" ]; then
    echo "Open the app at: http://localhost:${HOST_PORT}"
else
    echo "Run 'docker compose ps' to check your mapped localhost port."
fi
