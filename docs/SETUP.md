# Setup Guide

## Tech Stack

- **Backend**: Laravel 13 (PHP 8.4)
- **Frontend**: Vue 3 + Inertia.js + Tailwind CSS 4
- **Admin Panel**: Filament v5
- **Server**: Laravel Octane (Swoole)
- **Database**: MySQL 8.0
- **Container**: Docker
- **API Docs**: Scribe (OpenAPI)

---

## Development Setup

### Prerequisites

- [Docker](https://docs.docker.com/get-docker/) & Docker Compose
- Git

### Steps

```bash
# 1. Clone repository
git clone <repo-url> soul
cd soul

# 2. Copy environment file
cp .env.example .env

# 3. Edit .env — set these values:
#    APP_KEY=          (leave empty, will be generated)
#    DB_ROOT_PASSWORD=  (set a password for MySQL root)
#    DB_PASSWORD=secret (must match MySQL user password)
#
# Other defaults should work as-is for local dev.

# 4. Build and start containers
./mayo build
./mayo up

# 5. Wait for MySQL to be healthy (~10 seconds)
./mayo ps

# 6. Install PHP dependencies & setup
./mayo composer install
./mayo artisan key:generate

# 7. Run database migrations
./mayo artisan migrate

# 8. Install frontend dependencies & build
./mayo npm install
./mayo npm run build

# 9. Publish Filament assets (required after install/update)
./mayo artisan filament:assets

# 10. Create admin user (for Filament admin panel)
./mayo tinker
# In tinker:
# User::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => bcrypt('password'), 'is_admin' => true])
```

### Access

| Service | URL |
|---------|-----|
| App | http://localhost:8001 |
| Filament Admin | http://localhost:8001/filament |
| API Docs | http://localhost:8001/docs |

### Useful Commands

```bash
./mayo artisan <command>   # Run any artisan command
./mayo tinker              # Interactive REPL
./mayo shell               # Bash shell in container
./mayo mysql               # MySQL CLI
./mayo logs                # App container logs
./mayo logs-all            # All container logs
./mayo restart             # Restart containers
./mayo down                # Stop containers
./mayo help                # Show all commands
```

### Frontend Development (Hot Reload)

If you want HMR/hot reload for frontend changes:

```bash
# Install Node.js on host (or use simple dev dockerfile)
# Then run vite dev server separately:
npm install
npm run dev
```

Vite dev server runs on `localhost:5172` and proxies to the Docker app.

### API Documentation

```bash
# Regenerate API docs
./mayo artisan scribe:generate
```

Output files in `public/docs/`:
- `openapi.yaml` — OpenAPI spec (feed this to AI tools like OpenClaw)
- `collection.json` — Postman collection
- `index.html` — Browseable HTML docs

---

## Production Setup

### Prerequisites

- VPS with Docker & Docker Compose
- Domain name pointing to server IP
- (Optional) S3-compatible storage for backups

### Steps

```bash
# 1. Clone repository
git clone <repo-url> soul
cd soul

# 2. Copy production environment file
cp .env.production.example .env

# 3. Edit .env — set these critical values:
#    APP_KEY=             # Generate with: php artisan key:generate
#    APP_ENV=production
#    APP_DEBUG=false
#    APP_URL=https://your-domain.com
#    APP_PORT=80          # or 8080 behind reverse proxy
#
#    DB_DATABASE=soul
#    DB_USERNAME=soul
#    DB_PASSWORD=<strong-password>
#    DB_ROOT_PASSWORD=<strong-root-password>
#
#    DOCKER_REGISTRY_OWNER=your-ghcr-owner
#    DOCKER_REGISTRY_IMAGE=soul

# 4. Generate app key (run on host with PHP, or inside a temp container)
php artisan key:generate

# 5. Build production image
docker compose -f docker-compose.prod.yml build

# 6. Start containers
docker compose -f docker-compose.prod.yml up -d

# 7. Wait for MySQL (30 seconds)
docker compose -f docker-compose.prod.yml exec mysql mysqladmin ping -h localhost

# 8. Run migrations
./mayo artisan migrate --force

# 9. Publish Filament assets
./mayo artisan filament:assets

# 10. Create admin user
./mayo tinker
# User::create(['name' => 'Admin', 'email' => 'admin@domain.com', 'password' => bcrypt('strong-password'), 'is_admin' => true])
```

### Production Architecture

```
Internet → Reverse Proxy (nginx/caddy) → :80 soul-app (Octane/Swoole)
                                           ↕
                                      soul-mysql (:3306 internal)
```

The `docker-compose.prod.yml` runs:
- **app** — Laravel Octane (Swoole) + Queue worker + Scheduler (via supervisord)
- **mysql** — MySQL 8.0 with persistent volume

### Useful Production Commands

```bash
./mayo artisan down              # Enable maintenance mode
./mayo artisan up                # Disable maintenance mode
./mayo artisan migrate --force   # Run migrations
./mayo db:export                 # Backup database
./mayo db:restore <file>         # Restore database
./mayo db:list                   # List available backups
./mayo logs                      # View app logs
./mayo update                    # Pull latest & rebuild
```

### Database Backups

Configure `BACKUP_DISK` in `.env`:

```bash
# Local backups
BACKUP_DISK=local

# S3 backups (recommended for production)
BACKUP_DISK=s3
AWS_BACKUP_ACCESS_KEY_ID=your-key
AWS_BACKUP_SECRET_ACCESS_KEY=your-secret
AWS_BACKUP_REGION=us-east-1
AWS_BACKUP_BUCKET=your-backup-bucket
AWS_BACKUP_ENDPOINT=https://s3.amazonaws.com
```

```bash
./mayo db:export                  # Create backup
./mayo db:list                    # List backups
./mayo db:restore --latest        # Restore latest backup
```

### Updating Production

```bash
./mayo update
# This pulls latest code, rebuilds containers, and runs migrations
```

Or manually:

```bash
git pull origin main
docker compose -f docker-compose.prod.yml build
docker compose -f docker-compose.prod.yml up -d
./mayo artisan migrate --force
./mayo artisan filament:assets
./mayo artisan config:cache
./mayo artisan route:cache
```

---

## Troubleshooting

### MySQL connection refused inside container

The `.env` file has `DB_HOST=127.0.0.1` for host access. Docker compose overrides this with `DB_HOST: mysql` for the container. If connection fails:

```bash
# Verify container env
./mayo shell
env | grep DB_HOST
# Should show: DB_HOST=mysql
```

### Filament CSS/JS not loading

```bash
./mayo artisan filament:assets
./mayo restart
```

### Blank page / 500 error after update

```bash
./mayo artisan config:clear
./mayo artisan view:clear
./mayo artisan route:clear
./mayo artisan filament:assets
./mayo restart
```

### Port already in use

Edit `.env` and change `APP_PORT` or `FORWARD_DB_PORT`:

```bash
APP_PORT=8080
FORWARD_DB_PORT=3307
```

### Reset everything (deletes all data)

```bash
./mayo reset
```

This removes containers, volumes, and does a fresh install.
