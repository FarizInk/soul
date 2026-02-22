# Deployment Guide

## Docker Production Setup for VPS

This guide explains how to deploy the Laravel Octane application using Docker on a VPS.

## Prerequisites

- Docker and Docker Compose installed on VPS
- GitHub account with appropriate permissions
- GitHub Container Registry (GHCR) access

---

## Quick Start

### 1. GitHub Action (Automatic Build)

The GitHub Action workflow automatically builds and pushes the Docker image to GHCR when you push to `main` branch.

**Image URL:** `ghcr.io/tungau/soul:latest`

### 2. Prepare VPS

```bash
# SSH into your VPS
ssh user@your-vps-ip

# Navigate to your project directory
cd /var/www

# Clone or create the project
git clone your-repo-url soul
cd soul

# Copy the production docker-compose file
cp docker-compose.prod.yml docker-compose.override.yml
```

### 3. Create `.env` file on VPS

```bash
cp .env.example .env
nano .env
```

**Important environment variables:**

```bash
APP_NAME=Soul
APP_ENV=production
APP_KEY=base64:YOUR_GENERATED_KEY_HERE
APP_DEBUG=false
APP_URL=https://your-domain.com

# Database
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=fariz
DB_USERNAME=fariz
DB_PASSWORD=your_secure_password

# Redis
REDIS_HOST=redis
REDIS_PORT=6379

# Octane
OCTANE_SERVER=roadrunner
OCTANE_HTTPS=true  # Set to true if using HTTPS behind reverse proxy

# Backup (ensure backup directory exists and is writable)
# Backup files will be stored in ./backup directory
```

Generate `APP_KEY`:
```bash
docker run --rm -v $(pwd):/app -w /app composer:2 php artisan key:generate
```

### 4. Create required directories

```bash
# Create backup directory (mounted to container)
mkdir -p backup storage/app/backup-temp

# Set proper permissions
chmod -R 775 storage bootstrap/cache backup
chown -R $USER:$USER storage backup
```

### 5. Start the application

```bash
# Pull the latest image from GHCR
docker-compose -f docker-compose.prod.yml pull

# Start all services
docker-compose -f docker-compose.prod.yml up -d

# Check logs
docker-compose -f docker-compose.prod.yml logs -f app
```

### 6. Run migrations

```bash
# Run database migrations
docker-compose -f docker-compose.prod.yml exec app php artisan migrate --force

# Clear and cache config
docker-compose -f docker-compose.prod.yml exec app php artisan config:cache
docker-compose -f docker-compose.prod.yml exec app php artisan route:cache
```

---

## Services

The production docker-compose includes:

| Service | Description |
|---------|-------------|
| `app` | Laravel Octane with RoadRunner |
| `mysql` | MySQL 8.0 database |
| `redis` | Redis 7 for cache/sessions/queue |
| `queue-worker` | Laravel queue worker |
| `scheduler` | Laravel task scheduler |

---

## Volumes & Mounts

| Path | Description |
|------|-------------|
| `./storage` | Laravel storage (persistent) |
| `./backup` | Backup files (shared host/container) |
| `mysql-data` | MySQL data volume |
| `redis-data` | Redis data volume |

---

## Updating the Application

```bash
# Pull latest image
docker-compose -f docker-compose.prod.yml pull

# Restart services
docker-compose -f docker-compose.prod.yml up -d

# Run any pending migrations
docker-compose -f docker-compose.prod.yml exec app php artisan migrate --force
```

---

## Backup & Restore

### Creating Backups

```bash
# Run backup command
docker-compose -f docker-compose.prod.yml exec app php artisan backup:run

# Backup files will be stored in ./backup directory
# Both inside container and on host (due to mount)
```

### Importing Backups

```bash
# Copy backup file to ./backup directory on host
cp /path/to/backup.zip backup/

# Inside container, restore using Laravel backup
docker-compose -f docker-compose.prod.yml exec app php artisan backup:restore --backup=your-backup-file.zip
```

### Manual Database Backup

```bash
# Export database
docker-compose -f docker-compose.prod.yml exec mysql mysqldump -u fariz -p fariz > backup/db-$(date +%Y%m%d).sql

# Import database
docker-compose -f docker-compose.prod.yml exec -T mysql mysql -u fariz -p fariz < backup/db-20240101.sql
```

---

## Useful Commands

```bash
# View logs
docker-compose -f docker-compose.prod.yml logs -f app

# Restart specific service
docker-compose -f docker-compose.prod.yml restart app

# Enter container shell
docker-compose -f docker-compose.prod.yml exec app bash

# Run artisan command
docker-compose -f docker-compose.prod.yml exec app php artisan about

# Clear cache
docker-compose -f docker-compose.prod.yml exec app php artisan cache:clear

# View running containers
docker-compose -f docker-compose.prod.yml ps

# Stop all services
docker-compose -f docker-compose.prod.yml down

# Stop and remove volumes (WARNING: deletes data)
docker-compose -f docker-compose.prod.yml down -v
```

---

## Monitoring

### Health Check

```bash
# Check application health
curl http://localhost/health
```

### Container Status

```bash
# Check all containers
docker-compose -f docker-compose.prod.yml ps

# Check container health
docker inspect soul-app | grep -A 10 Health
```

---

## Troubleshooting

### Application not starting

```bash
# Check logs
docker-compose -f docker-compose.prod.yml logs app

# Verify .env file exists and has correct values
cat .env

# Verify volumes are mounted
docker inspect soul-app | grep -A 10 Mounts
```

### Database connection issues

```bash
# Check MySQL is running
docker-compose -f docker-compose.prod.yml logs mysql

# Test MySQL connection
docker-compose -f docker-compose.prod.yml exec app php artisan db:show
```

### Queue worker issues

```bash
# Check queue worker logs
docker-compose -f docker-compose.prod.yml logs queue-worker

# Restart queue worker
docker-compose -f docker-compose.prod.yml restart queue-worker
```

---

## Security Notes

1. **Change default passwords** in `.env` before deployment
2. **Use HTTPS** - Set up reverse proxy (nginx/caddy) with SSL
3. **Firewall** - Only expose necessary ports (80/443)
4. **Regular updates** - Keep Docker images updated
5. **Backups** - Set up automated backups using Laravel scheduler

---

## GitHub Action Tags

Images are tagged as follows:
- `latest` - Latest build from main branch
- `v1.0.0` - Version tags
- `main` - Branch name
- `sha-abc123` - Commit SHA

Use specific tag for production:
```yaml
image: ghcr.io/tungau/soul:v1.0.0
```
