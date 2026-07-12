DC  := docker compose
APP := $(DC) exec -T app
COUNT ?= 10000

.PHONY: help up down build reset-db install migrate test \
        bench bench-heavy db-log pghero \
        lint phpstan cs cs-fix rector rector-fix

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| awk 'BEGIN{FS=":.*?## "}{printf "  \033[36m%-13s\033[0m %s\n",$$1,$$2}'

## ── Stack ───────────────────────────────────────────────────────────────────
up: ## Start dev stack (app, db, pghero)
	$(DC) up -d --build

down: ## Stop the stack
	$(DC) down

reset-db: ## Wipe the DB volume (re-runs pg_stat_statements init)
	$(DC) down -v

build: ## Build images
	$(DC) build

install: ## composer install (dev deps)
	$(APP) composer install

migrate: ## Run Doctrine migrations
	$(APP) php bin/console doctrine:migrations:migrate --no-interaction

test: ## Run PHPUnit
	$(APP) php vendor/bin/phpunit

## ── Code quality ─────────────────────────────────────────────────────────────
lint: cs phpstan ## Run all read-only checks (style + static analysis)

phpstan: ## Static analysis (PHPStan level 8)
	$(APP) php vendor/bin/phpstan analyse --memory-limit=512M

cs: ## Report code-style violations (PHP-CS-Fixer, no changes)
	$(APP) php vendor/bin/php-cs-fixer check --diff

cs-fix: ## Apply code-style fixes (PHP-CS-Fixer)
	$(APP) php vendor/bin/php-cs-fixer fix

rector: ## Preview automated refactorings (Rector, no changes)
	$(APP) php vendor/bin/rector process --dry-run

rector-fix: ## Apply automated refactorings (Rector)
	$(APP) php vendor/bin/rector process

## ── Observability ────────────────────────────────────────────────────────────
pghero: ## PgHero — SQL performance dashboard
	@echo "PgHero  → http://localhost:8080"

db-log: ## Tail every SQL statement + its duration (log_min_duration_statement=0)
	$(DC) logs -f db

## ── Performance / stress testing ─────────────────────────────────────────────
bench: ## Benchmark app:parse against the current fixtures (hyperfine)
	$(APP) hyperfine --warmup 2 --runs 10 'php bin/console app:parse'

bench-heavy: ## Generate COUNT records, seed DB, benchmark, restore fixtures
	$(APP) php bin/generate-invoices.php --count=$(COUNT) --out=data/bench
	$(DC) exec -T db psql -U app -d app < data/bench/seed.sql
	@echo ">> swapping in large datasets (originals backed up)"
	@cp data/invoices.json data/invoices.json.bak
	@cp data/invoices.csv  data/invoices.csv.bak
	@cp data/bench/invoices.json data/invoices.json
	@cp data/bench/invoices.csv  data/invoices.csv
	-$(APP) hyperfine --warmup 1 --runs 5 'php bin/console app:parse'
	@echo ">> restoring original fixtures"
	@mv data/invoices.json.bak data/invoices.json
	@mv data/invoices.csv.bak  data/invoices.csv
