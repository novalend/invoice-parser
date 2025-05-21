PHP_CONTAINER = app
COMPOSE = docker-compose
DOCKER = docker

build:
	$(COMPOSE) up --build -d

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
	$(COMPOSE) run --rm $(PHP_CONTAINER) php bin/console app:parse data/invoices.json

unit-test:
	$(COMPOSE) run --rm $(PHP_CONTAINER) vendor/bin/phpunit --testsuite Unit

functional-test:
	$(COMPOSE) run --rm $(PHP_CONTAINER) vendor/bin/phpunit --testsuite Functional

tests:
	unit-test functional-test