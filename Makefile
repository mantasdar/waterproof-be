.PHONY: help build up down restart logs shell migrate fresh seed test clear deploy

help: ## Show this help message
	@echo 'Usage: make [target]'
	@echo ''
	@echo 'Available targets:'
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "  %-15s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

build: ## Build Docker images
	docker-compose build --no-cache

up: ## Start containers
	docker-compose up -d

down: ## Stop containers
	docker-compose down

restart: ## Restart containers
	docker-compose restart

logs: ## Show container logs
	docker-compose logs -f

shell: ## Access application shell
	docker-compose exec app sh

php: ## Access PHP CLI
	docker-compose exec app php -a

artisan: ## Run artisan command (usage: make artisan cmd="migrate")
	docker-compose exec app php artisan $(cmd)

migrate: ## Run database migrations
	docker-compose exec app php artisan migrate

fresh: ## Fresh database with seeds
	docker-compose exec app php artisan migrate:fresh --seed

seed: ## Run database seeders
	docker-compose exec app php artisan db:seed

test: ## Run tests
	docker-compose exec app php artisan test

clear: ## Clear all caches
	docker-compose exec app php artisan config:clear
	docker-compose exec app php artisan cache:clear
	docker-compose exec app php artisan route:clear
	docker-compose exec app php artisan view:clear

cache: ## Cache config and routes
	docker-compose exec app php artisan config:cache
	docker-compose exec app php artisan route:cache
	docker-compose exec app php artisan view:cache

deploy: ## Deploy application
	@chmod +x deploy.sh
	@./deploy.sh

status: ## Show container status
	docker-compose ps

clean: ## Remove containers, volumes, and images
	docker-compose down -v --rmi all

npm: ## Run npm command (usage: make npm cmd="install")
	docker-compose exec app npm $(cmd)

composer: ## Run composer command (usage: make composer cmd="require package")
	docker-compose exec app composer $(cmd)

db-shell: ## Access database shell
	docker-compose exec db mysql -u$(shell grep DB_USERNAME .env | cut -d '=' -f2) -p$(shell grep DB_PASSWORD .env | cut -d '=' -f2) $(shell grep DB_DATABASE .env | cut -d '=' -f2)

redis-shell: ## Access Redis CLI
	docker-compose exec redis redis-cli

backup-db: ## Backup database
	@mkdir -p backups
	docker-compose exec db mysqldump -u$(shell grep DB_USERNAME .env | cut -d '=' -f2) -p$(shell grep DB_PASSWORD .env | cut -d '=' -f2) $(shell grep DB_DATABASE .env | cut -d '=' -f2) > backups/db_backup_$(shell date +%Y%m%d_%H%M%S).sql
	@echo "Database backup created in backups/ directory"
