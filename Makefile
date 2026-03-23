.PHONY: help up down build restart logs \
       install setup migrate seed fresh \
       test test-unit test-feature test-filter test-coverage \
       shell tinker queue \
       lint format cache cache-clear \
       stripe-listen db-cli redis-cli

# Colors
GREEN  := \033[0;32m
YELLOW := \033[0;33m
RESET  := \033[0m

# Containers
APP     = docker-compose exec app
ARTISAN = $(APP) php artisan

help: ## Show this help
	@echo ""
	@echo "$(GREEN)SaaS Billing API$(RESET) — available commands:"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "  $(YELLOW)%-20s$(RESET) %s\n", $$1, $$2}'
	@echo ""

# ─── Docker ───────────────────────────────────────────────

up: ## Start all containers
	docker-compose up -d

down: ## Stop all containers
	docker-compose down

build: ## Build/rebuild containers
	docker-compose build --no-cache

restart: ## Restart all containers
	docker-compose restart

logs: ## Tail container logs (all services)
	docker-compose logs -f

logs-app: ## Tail app container logs
	docker-compose logs -f app

logs-queue: ## Tail queue worker logs
	docker-compose logs -f queue

# ─── Setup ────────────────────────────────────────────────

install: ## Install composer dependencies
	$(APP) composer install

setup: ## Full project setup (first time)
	cp -n .env.example .env || true
	docker-compose up -d
	$(APP) composer install
	$(ARTISAN) key:generate
	@echo "$(YELLOW)Waiting for MySQL to be ready...$(RESET)"
	@sleep 5
	$(ARTISAN) migrate --seed
	@echo ""
	@echo "$(GREEN)Setup complete!$(RESET) API is running at http://localhost:8000/api"

migrate: ## Run migrations
	$(ARTISAN) migrate

seed: ## Run seeders
	$(ARTISAN) db:seed

fresh: ## Drop all tables, re-migrate and seed
	$(ARTISAN) migrate:fresh --seed

# ─── Testing ─────────────────────────────────────────────

test: ## Run all tests
	$(ARTISAN) test

test-unit: ## Run unit tests only
	$(ARTISAN) test --testsuite=Unit

test-feature: ## Run feature tests only
	$(ARTISAN) test --testsuite=Feature

test-filter: ## Run specific test (usage: make test-filter F=test_name)
	$(ARTISAN) test --filter=$(F)

test-coverage: ## Run tests with coverage report (requires Xdebug)
	$(APP) php -dpcov.enabled=1 vendor/bin/phpunit --coverage-text

# ─── Development ─────────────────────────────────────────

shell: ## Open bash shell in app container
	$(APP) bash

tinker: ## Open Laravel Tinker
	$(ARTISAN) tinker

queue: ## Restart queue worker
	docker-compose restart queue

queue-retry: ## Retry all failed jobs
	$(ARTISAN) queue:retry all

queue-failed: ## List failed jobs
	$(ARTISAN) queue:failed

# ─── Code Quality ────────────────────────────────────────

lint: ## Run PHP linter (syntax check)
	$(APP) find app tests -name "*.php" -exec php -l {} \;

format: ## Run Pint code formatter
	$(APP) vendor/bin/pint

cache: ## Cache config, routes, and views
	$(ARTISAN) config:cache
	$(ARTISAN) route:cache
	$(ARTISAN) view:cache

cache-clear: ## Clear all caches
	$(ARTISAN) config:clear
	$(ARTISAN) route:clear
	$(ARTISAN) view:clear
	$(ARTISAN) cache:clear

# ─── Stripe ──────────────────────────────────────────────

stripe-listen: ## Forward Stripe webhooks to local (requires Stripe CLI)
	stripe listen --forward-to localhost:8000/api/webhooks/stripe

# ─── Database & Redis ────────────────────────────────────

db-cli: ## Open MySQL CLI
	docker-compose exec mysql mysql -ubilling -psecret billing

redis-cli: ## Open Redis CLI
	docker-compose exec redis redis-cli
