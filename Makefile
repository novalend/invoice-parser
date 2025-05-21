PHP_CONTAINER = app
COMPOSE = docker compose
DOCKER = docker

build:
	$(COMPOSE) up --build -d

install:
	$(COMPOSE) exec $(PHP_CONTAINER) composer install
stop:
	$(COMPOSE) down

show:
	$(DOCKER) ps

novalend:
	$(COMPOSE) exec $(PHP_CONTAINER) bash

migrate:
	$(COMPOSE) exec $(PHP_CONTAINER) php bin/console doctrine:migrations:migrate

parse-json:
	$(COMPOSE) run --rm $(PHP_CONTAINER) php bin/console app:parse data/invoices.json

invoice:
	$(COMPOSE) run --rm $(PHP_CONTAINER) php bin/console doctrine:query:sql "SELECT * FROM invoice"

parse-csv:
	$(COMPOSE) run --rm $(PHP_CONTAINER) php bin/console app:parse data/invoices.csv

unit:
	$(COMPOSE) run --rm $(PHP_CONTAINER) vendor/bin/phpunit --testsuite Unit

functional:
	$(COMPOSE) run --rm $(PHP_CONTAINER) vendor/bin/phpunit --testsuite Functional

lint:
	$(COMPOSE) run --rm $(PHP_CONTAINER) vendor/bin/php-cs-fixer fix

start: build install migrate
tests: unit functional
cookie: start tests lint