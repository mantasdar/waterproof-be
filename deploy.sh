#!/bin/bash

# Deployment script for Waterproof API
set -e

echo "=========================================="
echo "Waterproof API - Docker Deployment"
echo "=========================================="

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check if .env file exists
if [ ! -f .env ]; then
    echo -e "${YELLOW}Warning: .env file not found!${NC}"
    echo "Creating .env from .env.example.docker..."
    cp .env.example.docker .env
    echo -e "${GREEN}Please update the .env file with your configuration${NC}"
    read -p "Press enter to continue after updating .env..."
fi

# Generate application key if not set
if ! grep -q "APP_KEY=base64:" .env; then
    echo "Generating application key..."
    docker-compose run --rm app php artisan key:generate --force
fi

echo ""
echo "Building Docker images..."
docker-compose build --no-cache

echo ""
echo "Starting containers..."
docker-compose up -d

echo ""
echo "Waiting for services to be ready..."
sleep 10

echo ""
echo "Running database migrations..."
docker-compose exec app php artisan migrate --force

echo ""
echo "Clearing and caching configuration..."
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache

echo ""
echo -e "${GREEN}=========================================="
echo "Deployment completed successfully!"
echo "==========================================${NC}"
echo ""
echo "Application URL: http://localhost:8000"
echo ""
echo "Useful commands:"
echo "  - View logs: docker-compose logs -f"
echo "  - Stop containers: docker-compose down"
echo "  - Restart: docker-compose restart"
echo "  - Run artisan: docker-compose exec app php artisan [command]"
echo ""
