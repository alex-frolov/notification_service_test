# Микросервис уведомлений (Notification Service)

Проект микросервиса уведомлений на базе Laravel с использованием Docker-контейнеров.

## Технологический стек

- **PHP 8.5** и **Laravel 13**
- **PostgreSQL** 13+ (база данных)
- **RabbitMQ** 3+ (брокер сообщений с поддержкой приоритетов)
- **Redis** 6+ (кэширование и дедупликация)
- **Nginx** (веб-сервер)
- **Docker** и **Docker Compose** (оркестрация)

## Быстрый старт

### 1. Сборка образа

```bash
docker build -t notification-service .
```

### 2. Запуск всех контейнеров

```bash
docker-compose up --build -d
```

Приложение будет доступно по адресу: http://localhost
Админка RabbitMQ: http://localhost:15672 (`notification_user` / `notification_password`)

### 3. Установка зависимостей Composer

```bash
docker-compose run --rm app composer install
```

### 4. Выполнение миграций

```bash
docker-compose run --rm app php artisan migrate --force
```

### 5. Инициализация RabbitMQ (объявление exchange, очередей, DLX)

```bash
docker-compose run --rm app php artisan rabbitmq:setup-queue
```

### 6. Запуск воркеров

```bash
docker-compose exec -d app php artisan queue:work --queue=notifications --tries=5 --timeout=120
```

### 7. Генерация Swagger-документации

```bash
docker-compose exec app php artisan app:swagger-generate
```

Swagger UI будет доступен по адресу: http://localhost/api-docs
JSON-схема: http://localhost/swagger.json
Локальный файл спецификации: `./html/public/swagger.json`

### 8. Запуск тестов

```bash
docker-compose run --rm app php artisan test
```

## Структура проекта

```
.
├── docker/               # Конфигурация Docker-сервисов
│   ├── nginx.conf        # Конфигурация Nginx
│   └── supervisord.conf  # Конфигурация Supervisor
├── html/                 # Код Laravel-приложения
│   └── .env              # Переменные окружения
├── docker-compose.yml    # Оркестрация контейнеров
├── Dockerfile            # Сборка PHP-образа
├── init.sh               # Скрипт полной инициализации
└── README.md             # Этот файл
```

## Сервисы в docker-compose.yml

### app
- Laravel-приложение на PHP 8.5-FPM
- Подключен к сети `appnet`
- Зависит от PostgreSQL, RabbitMQ и Redis

### nginx
- Веб-сервер Nginx
- Проксирует запросы на PHP-FPM (порт 9000)
- Отдает файлы из директории `html/public`

### postgres
- База данных PostgreSQL 13
- База данных: `notification_db`
- Пользователь: `notification_user`
- Пароль: `notification_password`

### rabbitmq
- Брокер сообщений RabbitMQ 3
- Включен механизм приоритетов
- Админка доступна на порту 15672
- Виртуальный хост: `notification_vhost`

### redis
- Сервер Redis 6
- Используется для кэширования и дедупликации

## Остановка и очистка

```bash
docker-compose down       # остановка контейнеров
docker-compose down -v    # остановка + удаление томов БД
```

## Полная автоматическая инициализация

```bash
bash init.sh
```

Скрипт выполнит: сборку контейнеров → ожидание сервисов → создание тестовой БД → composer install → миграции (основная и тестовая БД) → настройку RabbitMQ → запуск воркера → наполнение тестовыми данными → запуск тестов.

## Дополнительные команды

| Команда | Описание |
|---|---|
| `docker-compose logs -f [service]` | Просмотр логов |
| `docker-compose run --rm app composer require <package>` | Установка пакета |
| `docker-compose run --rm app php artisan key:generate` | Генерация ключа |
| `docker-compose restart [service]` | Перезапуск сервиса |

## API

### Массовая рассылка уведомлений

```
POST /api/v1/notifications/batch
Content-Type: application/json
```

Тело запроса:

```json
{
  "recipients": [1, 2, 3],
  "channel": "SMS",
  "message": "Текст уведомления"
}
```

Параметры:
- `recipients` — массив идентификаторов получателей
- `channel` — канал связи: `SMS` или `Email`
- `message` — текст сообщения

Сообщения попадают в очередь RabbitMQ и обрабатываются асинхронно воркером.

### Статусы доставки уведомлений

Уведомление проходит следующие статусы:

| Статус | Описание |
|---|---|
| `in_queue` | Сообщение принято и ожидает отправки |
| `sended` | Передано шлюзу/провайдеру |
| `delivered` | Подтверждено провайдером |
| `fail` | Ошибка доставки (несуществующий номер/email и т.д.) |

### Получение истории уведомлений подписчика

```
GET /api/v1/recipients/{id}/notifications
```

Возвращает список всех уведомлений для указанного получателя с их текущими статусами.

## Надёжность доставки

- **At-least-once**: Сообщения не теряются при сбоях — воркер подтверждает обработку только после успешного сохранения результата.
- **Exactly-once на уровне бизнес-логики**: Дедупликация через Redis предотвращает повторную обработку одного и того же сообщения.
- **Retry-механизмы**: При временной недоступности шлюзов воркер автоматически повторяет отправку (настраивается через `--tries`). После исчерпания попыток сообщение перемещается в Dead Letter Queue (`notifications.failed`).

## Моки внешних шлюзов

Для имитации работы реальных провайдеров SMS и Email используются классы-заглушки (моки). Они эмулируют отправку и возвращают успех/ошибку без обращений к внешним сервисам. Это позволяет тестировать всю цепочку обработки локально.

## Особенности реализации

- **Приоритизация трафика**: RabbitMQ очередь `notifications` настроена с `x-max-priority=10`. Транзакционные уведомления (коды доступа, срочные изменения) получают наивысший приоритет и обрабатываются вне очереди, обгоняя маркетинговые рассылки.
- **Dead Letter Queue**: Сообщения, исчерпавшие попытки доставки, перемещаются в `notifications.failed` через DLX.
- **Дедупликация**: Redis предотвращает повторную отправку одинаковых сообщений (защита от дублирования запросов).
- **Multistage build**: Dockerfile использует multistage сборку для минимального размера образа.
