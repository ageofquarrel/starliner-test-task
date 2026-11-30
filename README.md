# Маршрут поезда

Веб-приложение на PHP 8.3 + Vanilla JS: форма ввода номера поезда, станций
отправления/прибытия и даты, которая без перезагрузки страницы запрашивает
маршрут следования поезда через SOAP веб-сервис Nexta
(`https://test.nexta.systems/Api/connect/Soap/Train/1.1.7?wsdl`, метод `trainRoute`).

Построено поверх мини-фреймворка [vanilla-php-smarty](https://github.com/ageofquarrel/vanilla-php-smarty)
(чистый PHP + Smarty, без БД — она этому приложению не нужна).

## Требования

- Docker и Docker Compose

(Без Docker: PHP 8.3 с расширениями `soap`, `mbstring`, `json` и Composer.)

## Запуск (Docker)

```bash
cp .env.example .env
docker compose up -d --build
```

Поднимутся два контейнера: `train_route_app` (PHP-FPM) и `train_route_nginx`
(порт `8000`). Исходники монтируются в контейнеры, так что изменения в коде
подхватываются без пересборки.

Зайдите в shell контейнера приложения и установите зависимости:

```bash
docker exec -it train_route_app bash
composer install
```

Откройте `http://localhost:8000`.

Остановить контейнеры: `docker compose down`.

<details>
<summary>Запуск без Docker</summary>

```bash
cp .env.example .env
composer install
php -S localhost:8000 -t public public/router.php
```

</details>

## Переменные окружения

См. `.env.example`:

- `NEXTA_WSDL`, `NEXTA_LOGIN`, `NEXTA_PASSWORD`, `NEXTA_TERMINAL`, `NEXTA_REPRESENT_ID`,
  `NEXTA_LANGUAGE`, `NEXTA_CURRENCY`, `NEXTA_TIMEOUT` — доступ к SOAP-сервису Nexta.
  `NEXTA_WSDL`, `NEXTA_LOGIN`, `NEXTA_PASSWORD`, `NEXTA_TERMINAL`, `NEXTA_REPRESENT_ID`
  обязательны и значений по умолчанию в коде не имеют (тестовые креды из ТЗ уже прописаны
  в `.env.example`, достаточно `cp .env.example .env`): если что-то не задано,
  приложение вернёт 500, а в лог попадёт список недостающих переменных.
- `NEXTA_CACHE_TTL` — время жизни файлового кеша маршрутов в секундах (по умолчанию 300,
  `0` — выключить). Кеш лежит в `storage/cache/routes`.

API `POST /api/train-route` принимает только `Content-Type: application/json`
(иначе 415), а nginx ограничивает частоту запросов с одного IP (см. `default.conf`).

## Тесты

Запускаются внутри контейнера приложения (контейнеры должны быть запущены):

```bash
docker exec -it train_route_app bash
composer install   # если зависимости ещё не установлены
php vendor/bin/phpunit
```

Или одной командой, без входа в shell:

```bash
docker exec train_route_app php vendor/bin/phpunit
```

Юнит-тесты (PHPUnit) покрывают:

- валидацию входных данных (`TrainRouteRequestValidatorTest`);
- разбор JSON-тела запроса (`RequestTest`);
- разбор ответа SOAP-сервиса, включая схлопывание единичных `route_list`/`stop_list`
  в объект вместо массива (`TrainRouteTest`);
- оркестрацию сервиса: успешный сценарий, ошибки валидации, недоступность
  провайдера, общие ошибки SOAP (`TrainRouteServiceTest`), на моках `TrainClientInterface`.

## Логи

Запросы к SOAP-сервису и ошибки логируются через Monolog в `storage/logs/app.log`.

## Структура

- `src/Core` — `App`, `Router`, `View` (бутстрап, роутинг, Smarty)
- `src/Http` — `Request`, `Response` (в т.ч. `Response::json()`)
- `src/Controllers` — `Controller` (базовый), `HomeController`, `TrainController`
- `src/Validation` — валидация входных данных формы
- `src/Services` — `TrainRouteService` и SOAP-клиент (`src/Services/Soap`)
- `src/Models` — `Model` (базовая), `TrainRoute` (разбор ответа SOAP)
- `templates/` — Smarty-шаблоны
- `public/js`, `public/css` — Vanilla JS и стили
- `tests/Unit` — PHPUnit-тесты
