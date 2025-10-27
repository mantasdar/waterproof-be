# Docker Deployment Guide

This guide explains how to deploy the Waterproof API using Docker.

## Prerequisites

- Docker Engine 20.10 or higher
- Docker Compose 2.0 or higher
- At least 2GB of available RAM
- At least 5GB of available disk space

## Quick Start

### 1. Initial Setup

```bash
# Copy environment file
cp .env.example.docker .env

# Edit the .env file with your configuration
nano .env
```

**Important:** Update these values in `.env`:
- `APP_KEY` (will be generated automatically)
- `DB_PASSWORD` (use a strong password)
- `DB_ROOT_PASSWORD` (use a strong password)
- `APP_URL` (your production domain)

### 2. Deploy

#### Option A: Using the deploy script (Recommended)

```bash
chmod +x deploy.sh
./deploy.sh
```

#### Option B: Using Make commands

```bash
make deploy
```

#### Option C: Manual deployment

```bash
# Build images
docker-compose build

# Start containers
docker-compose up -d

# Generate application key
docker-compose exec app php artisan key:generate

# Run migrations
docker-compose exec app php artisan migrate --force

# Cache configuration
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache
```

## Services

The deployment includes:

- **App** (Port 8000): Laravel application with Nginx and PHP-FPM
- **Database** (Port 3306): MySQL 8.0
- **Redis** (Port 6379): Redis for caching and queues

## Makefile Commands

```bash
make help          # Show all available commands
make build         # Build Docker images
make up            # Start containers
make down          # Stop containers
make restart       # Restart containers
make logs          # View logs
make shell         # Access application shell
make migrate       # Run migrations
make fresh         # Fresh database with seeds
make test          # Run tests
make clear         # Clear all caches
make cache         # Cache config and routes
make status        # Show container status
make backup-db     # Backup database
```

## Production Deployment

For production, use the production override file:

```bash
# Build and start with production settings
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

### Production Checklist

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Use strong passwords for database
- [ ] Configure proper `APP_URL`
- [ ] Set up SSL/TLS certificate (use a reverse proxy like Traefik or Nginx Proxy Manager)
- [ ] Configure backup strategy
- [ ] Set up monitoring and logging
- [ ] Configure firewall rules
- [ ] Enable Redis password protection

## Environment Variables

Key environment variables:

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_ENV` | Application environment | `production` |
| `APP_DEBUG` | Debug mode | `false` |
| `APP_PORT` | External port | `8000` |
| `DB_DATABASE` | Database name | `laravel` |
| `DB_USERNAME` | Database user | `laravel` |
| `DB_PASSWORD` | Database password | - |
| `REDIS_PASSWORD` | Redis password | `null` |

## Maintenance

### View Logs

```bash
# All containers
docker-compose logs -f

# Specific service
docker-compose logs -f app
docker-compose logs -f db
```

### Access Container Shell

```bash
# Application
docker-compose exec app sh

# Database
docker-compose exec db mysql -u laravel -p
```

### Run Artisan Commands

```bash
docker-compose exec app php artisan [command]

# Examples:
docker-compose exec app php artisan migrate
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan queue:work
```

### Database Backup

```bash
# Using Makefile
make backup-db

# Manual
docker-compose exec db mysqldump -u laravel -p laravel > backup.sql
```

### Database Restore

```bash
docker-compose exec -T db mysql -u laravel -p laravel < backup.sql
```

## Troubleshooting

### Container won't start

```bash
# Check logs
docker-compose logs

# Check container status
docker-compose ps

# Rebuild containers
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

### Permission Issues

```bash
docker-compose exec app chown -R www-data:www-data /var/www/html/storage
docker-compose exec app chmod -R 775 /var/www/html/storage
```

### Database Connection Issues

```bash
# Check database is running
docker-compose ps db

# Check database logs
docker-compose logs db

# Test connection
docker-compose exec app php artisan wait-for-db
```

### Clear Everything and Start Fresh

```bash
# Stop and remove everything
docker-compose down -v

# Remove images
docker-compose down --rmi all

# Start fresh
docker-compose up -d --build
```

## Performance Tuning

### PHP-FPM

Edit `docker/php/php-fpm.conf`:
- Adjust `pm.max_children` based on available memory
- Tune `pm.start_servers`, `pm.min_spare_servers`, `pm.max_spare_servers`

### Nginx

Edit `docker/nginx/default.conf`:
- Adjust buffer sizes for your workload
- Modify cache settings

### MySQL

Add to docker-compose.yml under `db.command`:
```yaml
command: --max-connections=200 --innodb-buffer-pool-size=1G
```

## Security Recommendations

1. **Use environment-specific .env files**
2. **Enable Redis password** (`REDIS_PASSWORD` in .env)
3. **Use strong database passwords**
4. **Disable debug mode in production** (`APP_DEBUG=false`)
5. **Use HTTPS** (configure reverse proxy)
6. **Regular security updates** (rebuild images regularly)
7. **Implement rate limiting**
8. **Configure firewall rules**
9. **Regular backups**
10. **Monitor logs and set up alerts**

## Monitoring

### Health Check

The application includes a health check endpoint:

```bash
curl http://localhost:8000/health
```

### Container Stats

```bash
docker stats
```

## Scaling

### Horizontal Scaling

To run multiple app instances behind a load balancer:

```bash
docker-compose up -d --scale app=3
```

Note: You'll need to configure a load balancer (like Nginx or HAProxy) separately.

## Support

For issues or questions, please check:
- Application logs: `docker-compose logs app`
- Database logs: `docker-compose logs db`
- Redis logs: `docker-compose logs redis`

## License

This deployment configuration is part of the Waterproof API project.
