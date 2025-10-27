# Waterproof API

A modern Laravel application with Vue.js frontend, built for production deployment with Docker.

## Tech Stack

- **Backend**: Laravel 12 (latest)
- **Frontend**: Vue.js 3 with Vite
- **Styling**: Tailwind CSS
- **Database**: MySQL 8.0
- **Caching**: Redis
- **Web Server**: Nginx
- **PHP**: 8.3 with FPM

## Table of Contents

- [Quick Start](#quick-start)
- [Development Setup](#development-setup)
- [Docker Production Deployment](#docker-production-deployment)
- [Environment Configuration](#environment-configuration)
- [Available Commands](#available-commands)
- [About Laravel](#about-laravel)

## Quick Start

### Prerequisites

- PHP 8.3 or higher
- Composer
- Node.js 20 or higher
- npm

### Development Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd waterproof-api
   ```

2. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Database setup**
   ```bash
   php artisan migrate
   ```

5. **Start development servers**
   ```bash
   # Terminal 1 - Laravel
   php artisan serve

   # Terminal 2 - Vite
   npm run dev
   ```

6. **Access the application**
   ```
   http://localhost:8000
   ```

## Development Setup

### Database Configuration

Update your `.env` file:

```env
DB_CONNECTION=sqlite
# or for MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=waterproof_api
DB_USERNAME=root
DB_PASSWORD=
```

### Frontend Development

The project uses Vue.js 3 with the Composition API. All Vue components are located in `resources/js/components/`.

Build for production:
```bash
npm run build
```

## Docker Production Deployment

This project includes a complete Docker setup optimized for production deployment.

### Prerequisites

- Docker Engine 20.10+
- Docker Compose 2.0+
- 2GB+ RAM
- 5GB+ disk space

### Quick Deploy

**Option 1: Automated Deployment (Recommended)**

```bash
# Make deploy script executable
chmod +x deploy.sh

# Run deployment
./deploy.sh
```

The script will:
- Create `.env` from template if needed
- Generate application key
- Build Docker images
- Start all services
- Run database migrations
- Cache configurations

**Option 2: Using Makefile**

```bash
make deploy
```

**Option 3: Manual Deployment**

```bash
# 1. Setup environment
cp .env.example.docker .env
# Edit .env with your configuration

# 2. Build and start containers
docker-compose build
docker-compose up -d

# 3. Generate application key
docker-compose exec app php artisan key:generate

# 4. Run migrations
docker-compose exec app php artisan migrate --force

# 5. Cache configuration
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache
```

### Docker Services

The deployment includes:

| Service | Port | Description |
|---------|------|-------------|
| **app** | 8000 | Laravel + Nginx + PHP-FPM |
| **db** | 3306 | MySQL 8.0 |
| **redis** | 6379 | Redis cache/sessions/queues |

### Production Environment Setup

1. **Copy and configure environment**
   ```bash
   cp .env.example.docker .env
   ```

2. **Update critical variables in `.env`**
   ```env
   APP_NAME="Waterproof API"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com

   # Database (use strong passwords!)
   DB_PASSWORD=your_strong_password
   DB_ROOT_PASSWORD=your_root_password

   # Redis (optional password)
   REDIS_PASSWORD=your_redis_password
   ```

3. **Deploy with production settings**
   ```bash
   docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
   ```

### Docker Management Commands

Using the included Makefile:

```bash
# View all available commands
make help

# Container management
make up              # Start all containers
make down            # Stop all containers
make restart         # Restart all containers
make status          # Show container status
make logs            # View container logs

# Application commands
make shell           # Access application shell
make migrate         # Run database migrations
make fresh           # Fresh database with seeds
make cache           # Cache config and routes
make clear           # Clear all caches

# Database operations
make db-shell        # Access MySQL shell
make backup-db       # Backup database

# Maintenance
make artisan cmd="queue:work"    # Run artisan commands
make composer cmd="update"       # Run composer commands
make npm cmd="install package"   # Run npm commands
```

Or use docker-compose directly:

```bash
# View logs
docker-compose logs -f
docker-compose logs -f app

# Access container shell
docker-compose exec app sh
docker-compose exec app bash

# Run artisan commands
docker-compose exec app php artisan migrate
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan queue:work

# Access database
docker-compose exec db mysql -u laravel -p

# Restart specific service
docker-compose restart app
```

### Health Check

The application includes a health check endpoint:

```bash
curl http://localhost:8000/health
```

### Monitoring

View real-time container stats:
```bash
docker stats
```

View logs:
```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f app
docker-compose logs -f db
docker-compose logs -f redis
```

### Scaling

Run multiple app instances:
```bash
docker-compose up -d --scale app=3
```

### Backup & Restore

**Backup database:**
```bash
make backup-db
# or
docker-compose exec db mysqldump -u laravel -p laravel > backup.sql
```

**Restore database:**
```bash
docker-compose exec -T db mysql -u laravel -p laravel < backup.sql
```

### Stopping and Cleanup

```bash
# Stop containers
docker-compose down

# Stop and remove volumes
docker-compose down -v

# Remove everything including images
docker-compose down -v --rmi all
make clean
```

### Production Checklist

Before deploying to production:

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Use strong passwords for database
- [ ] Configure proper `APP_URL`
- [ ] Set up SSL/TLS (use reverse proxy)
- [ ] Configure Redis password
- [ ] Set up regular database backups
- [ ] Configure monitoring and alerts
- [ ] Review and set proper resource limits
- [ ] Configure firewall rules
- [ ] Review security headers in Nginx config

### Troubleshooting

**Container won't start:**
```bash
docker-compose logs
docker-compose ps
```

**Permission issues:**
```bash
docker-compose exec app chown -R www-data:www-data /var/www/html/storage
docker-compose exec app chmod -R 775 /var/www/html/storage
```

**Database connection issues:**
```bash
docker-compose exec app php artisan wait-for-db
docker-compose logs db
```

**Complete reset:**
```bash
docker-compose down -v
docker-compose build --no-cache
docker-compose up -d
```

For detailed Docker documentation, see [DOCKER.md](DOCKER.md).

## Environment Configuration

### Development
```env
APP_ENV=local
APP_DEBUG=true
```

### Production (Docker)
```env
APP_ENV=production
APP_DEBUG=false
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

## Available Commands

### Artisan Commands
```bash
php artisan migrate              # Run migrations
php artisan db:seed             # Seed database
php artisan queue:work          # Process queue jobs
php artisan schedule:work       # Run scheduler
php artisan cache:clear         # Clear cache
php artisan config:cache        # Cache config
php artisan route:cache         # Cache routes
php artisan view:cache          # Cache views
```

### NPM Commands
```bash
npm run dev                     # Start Vite dev server
npm run build                   # Build for production
npm run preview                 # Preview production build
```

## Project Structure

```
waterproof-api/
├── app/                        # Laravel application code
├── bootstrap/                  # Framework bootstrap
├── config/                     # Configuration files
├── database/                   # Migrations and seeders
├── docker/                     # Docker configuration files
│   ├── nginx/                  # Nginx configs
│   ├── php/                    # PHP configs
│   ├── entrypoint.sh          # Container startup script
│   └── supervisord.conf       # Process manager config
├── public/                     # Public web root
├── resources/                  # Frontend resources
│   ├── css/                    # Styles
│   ├── js/                     # JavaScript/Vue.js
│   │   └── components/         # Vue components
│   └── views/                  # Blade templates
├── routes/                     # Route definitions
├── storage/                    # Generated files
├── tests/                      # Tests
├── .env.example.docker        # Docker environment template
├── docker-compose.yml         # Docker Compose config
├── docker-compose.prod.yml    # Production overrides
├── Dockerfile                 # Docker image definition
├── Makefile                   # Convenience commands
└── vite.config.js             # Vite configuration
```

## Contributing

We welcome contributions! Please follow these steps:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Run tests
5. Submit a pull request

## Security

If you discover any security-related issues, please email security@example.com instead of using the issue tracker.

## License

This project is open-sourced software licensed under the MIT license.

---

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
