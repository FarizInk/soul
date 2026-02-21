#!/bin/bash

# Production deploy script for Laravel with Docker Compose

echo "Starting production deployment..."

# Pull latest code
git pull origin main

# Build and start containers
docker compose -f docker-compose.prod.yml up -d --build

# Run migrations
docker compose -f docker-compose.prod.yml exec app php artisan migrate --force

# Clear and cache configs
docker compose -f docker-compose.prod.yml exec app php artisan config:cache
docker compose -f docker-compose.prod.yml exec app php artisan route:cache
docker compose -f docker-compose.prod.yml exec app php artisan view:cache

# Optimize composer
docker compose -f docker-compose.prod.yml exec app composer install --no-dev --optimize-autoloader

echo "Deployment complete!"
