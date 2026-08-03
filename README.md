# Сервис отчётов по ценам товаров

Формирует CSV-отчёт с минимальной и максимальной ценой товаров категории за последние 7 дней,
ведёт журнал выполнения процессов и отдаёт готовые файлы на странице контроля.

PHP 8.3 · Laravel 10 · PostgreSQL 16 · PHPUnit 10 · Laravel Pint (PSR-12) · PHPStan (larastan, level 6)

## Запуск

```bash
cp .env.example .env          # порты и учётные данные БД для docker compose
make init                     # сборка образов, зависимости, ключи, миграции, сиды (для демонстрации)
```

После этого страница контроля доступна на `http://localhost:8080/processes`
(порт меняется через `APP_HOST_PORT` в .env).

## Формирование отчёта

```bash
make report CATEGORY=1                 # по файлу на каждого производителя категории, на выходе множество csv отчетов
make report CATEGORY=1 MANUFACTURER=2  # только для указанного производителя
```

Напрямую:

```bash
docker compose exec -u www-data report-php-service php artisan report:generate 1 [2]
```

Файлы пишутся в `storage/app/reports` под именем
`report_{manufacturer_id}_{category_id}_{ГГГГ-ММ-ДД_ЧЧ-ММ-СС}.csv`
с колонками `manufacturer_name`, `product_name`, `price`, `price_date`.
На каждый товар выводится две строки — с минимальной и с максимальной ценой окна.

Если в категории нет товаров, команда печатает ошибку и завершается с кодом `1`,
запись в журнал при этом не создаётся.

## Команды Makefile

| Команда | Действие |
|---|---|
| `make init` | Полная инициализация проекта |
| `make up` / `make down` | Запуск / остановка контейнеров |
| `make logs` | Логи контейнеров |
| `make migrate` | Миграции |
| `make seed` | Сиды |
| `make reset` | Пересоздание схемы вместе с сидами |
| `make report` | Формирование отчёта |
| `make test` | Весь набор тестов |
| `make pint` | Автоформатирование под PSR-12 (бывает что при ревью очень нужно)|
| `make phpstan` | Статический анализ (ловим недочеты у себя)|
| `make shell` / `make db` | Шелл в PHP-контейнере / psql |

## Архитектура

```
Console Command  →  Action  →  Repository (SQL)
                       ├──→  CsvReportService      (генерация файла)
                       └──→  ReportProcessService  (журнал процессов)
Controller       →  Repository  →  Blade
```

- `app/Console/Commands/GenerateReportCommand.php` — только разбор аргументов и вывод.
- `app/Actions/GenerateReportAction.php` — вся бизнес-логика прогона.
- `app/Repositories/` — единственное место с SQL и обращениями к моделям.
- `app/Services/Report/` — генерация CSV и журнал процессов.
- `app/DataTransferObjects/` — DTO между слоями.

Все зависимости объявлены через интерфейсы (`app/Repositories/Contracts`,
`app/Services/Report/Contracts`) и связываются в `RepositoryServiceProvider`
и `ReportServiceProvider`.

## Настройки отчёта

`config/report.php`: размер окна в днях (`REPORT_PERIOD_DAYS`), диск и каталог хранения
(`REPORT_DISK`, `REPORT_DIRECTORY`), разделитель и BOM в CSV
(`REPORT_CSV_DELIMITER`, `REPORT_CSV_BOM`), размер страницы журнала (`REPORT_PAGE_SIZE`).

## Тесты

```bash
make test
```

Тесты идут на отдельной базе `report_test` (создаётся при первом старте контейнера
PostgreSQL) с конфигурацией из `src/.env.testing`.
