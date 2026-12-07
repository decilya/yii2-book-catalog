COMPOSE ?= docker compose
APP = $(COMPOSE) exec -T app

.PHONY: build up down restart install update migrate migrate-fresh seed test test-db lint shell logs ci fresh help

help: ## показать список целей
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  %-16s %s\n", $$1, $$2}'

build: ## собрать образы
	$(COMPOSE) build

up: ## поднять окружение
	$(COMPOSE) up -d

down: ## остановить окружение
	$(COMPOSE) down

restart: down up ## перезапустить окружение

install: ## composer install внутри контейнера
	$(APP) composer install

update: ## пересобрать composer.lock после правок composer.json
	$(APP) composer update

migrate: ## применить миграции
	$(APP) php yii migrate --interactive=0

migrate-fresh: ## ВНИМАНИЕ: пересоздать БД с нуля (уничтожает данные)
	$(APP) php yii migrate/fresh --interactive=0

seed: ## добавить тестовых авторов
	$(APP) php yii seed/authors

test-db: ## создать отдельную тестовую БД (не трогает рабочую)
	$(COMPOSE) exec -T db sh -c 'mariadb -uroot -proot -e "CREATE DATABASE IF NOT EXISTS book_catalog_test; GRANT ALL ON book_catalog_test.* TO '"'"'app_user'"'"'@'"'"'%'"'"';"'

test: test-db ## PHPUnit на отдельной тестовой БД
	$(COMPOSE) exec -T -e DB_NAME=book_catalog_test app php yii migrate --interactive=0
	$(COMPOSE) exec -T -e DB_NAME=book_catalog_test app vendor/bin/phpunit --colors=always

lint: ## синтаксическая проверка всех PHP-файлов
	$(APP) sh -c "find . -path ./vendor -prune -o -name '*.php' -print0 | xargs -0 -n1 php -l"

shell: ## bash внутри app-контейнера
	$(COMPOSE) exec app bash

logs: ## логи app-контейнера
	$(COMPOSE) logs -f app

ci: lint test ## локальный прогон как в CI

fresh: build up install migrate ## первичный запуск с нуля
