DC   := docker compose
SVC  := report-php-service
PHP  := $(DC) exec -u www-data $(SVC)
PHPT := $(DC) exec -u www-data -e APP_ENV=testing $(SVC)

CATEGORY     ?= 1
MANUFACTURER ?=

.DEFAULT_GOAL := help
.PHONY: help init up down restart build logs shell migrate migrate-fresh seed reset test pint pint-test phpstan report db

help: ## Показать доступные команды
	@grep -hE '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

init: build up ## Собрать образы, установить зависимости, выполнить миграции и сиды
	$(PHP) composer install --no-interaction --prefer-dist
	$(PHP) sh -c '[ -f .env ] || cp .env.example .env'
	$(PHP) php artisan key:generate --force
	$(PHPT) php artisan key:generate --force --env=testing
	$(MAKE) migrate
	$(MAKE) seed
	@echo "Ready: http://localhost:$${APP_HOST_PORT:-8080}/processes"

build: ## Собрать docker-образы
	$(DC) build --build-arg UID=$(shell id -u) --build-arg GID=$(shell id -g)

up: ## Запустить контейнеры
	$(DC) up -d

down: ## Остановить контейнеры
	$(DC) down

restart: down up ## Перезапустить контейнеры

logs: ## Показать логи контейнеров
	$(DC) logs -f --tail=100

shell: ## Открыть шелл в php-контейнере
	$(PHP) sh

db: ## Открыть psql на базе приложения
	$(DC) exec report-postgres-service psql -U $${DB_USERNAME:-report} -d $${DB_DATABASE:-report}

migrate: ## Выполнить миграции
	$(PHP) php artisan migrate --force

migrate-fresh: ## Удалить все таблицы и выполнить миграции заново
	$(PHP) php artisan migrate:fresh --force

seed: ## Выполнить сидеры
	$(PHP) php artisan db:seed --force

reset: ## Пересоздать схему с нуля и заполнить данными
	$(PHP) php artisan migrate:fresh --seed --force

test: ## Запустить весь набор тестов
	$(PHPT) php artisan test

pint: ## Исправить стиль кода (Laravel Pint, PSR-12)
	$(PHP) ./vendor/bin/pint

pint-test: ## Проверить стиль кода без изменения файлов
	$(PHP) ./vendor/bin/pint --test

phpstan: ## Запустить статический анализ
	$(PHP) ./vendor/bin/phpstan analyse --memory-limit=1G

report: ## Сгенерировать отчёт: make report CATEGORY=1 [MANUFACTURER=2]
	$(PHP) php artisan report:generate $(CATEGORY) $(MANUFACTURER)
