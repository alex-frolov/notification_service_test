<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notification Service</title>
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                line-height: 1.6;
                max-width: 960px;
                margin: 0 auto;
                padding: 20px;
                color: #1b1b18;
                background: #fdfdfc;
            }
            pre {
                background: #f4f4f4;
                padding: 12px 16px;
                border-radius: 6px;
                overflow-x: auto;
                font-size: 14px;
            }
            code {
                background: #f0f0f0;
                padding: 2px 6px;
                border-radius: 4px;
                font-size: 14px;
            }
            pre code { background: none; padding: 0; }
            table { border-collapse: collapse; width: 100%; margin: 16px 0; }
            th, td { border: 1px solid #ddd; padding: 8px 12px; text-align: left; }
            th { background: #f4f4f4; }
            h1 { font-size: 28px; margin-top: 0; }
            h2 { font-size: 22px; margin-top: 32px; border-bottom: 1px solid #eee; padding-bottom: 8px; }
            h3 { font-size: 18px; margin-top: 24px; }
            ul, ol { padding-left: 24px; }
            li { margin: 4px 0; }
            hr { border: none; border-top: 1px solid #eee; margin: 24px 0; }
            .container { background: #fff; padding: 32px 40px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        </style>
    @endif
</head>
<body>
    <div class="container">

<h1>Микросервис уведомлений (Notification Service)</h1>

<p>Проект микросервиса уведомлений на базе Laravel с использованием Docker-контейнеров.</p>

<h2>Технологический стек</h2>

<ul>
    <li><strong>PHP 8.5</strong> и <strong>Laravel 13</strong></li>
    <li><strong>PostgreSQL</strong> 13+ (база данных)</li>
    <li><strong>RabbitMQ</strong> 3+ (брокер сообщений с поддержкой приоритетов)</li>
    <li><strong>Redis</strong> 6+ (кэширование и дедупликация)</li>
    <li><strong>Nginx</strong> (веб-сервер)</li>
    <li><strong>Docker</strong> и <strong>Docker Compose</strong> (оркестрация)</li>
</ul>

<h2>Быстрый старт</h2>

<h3>1. Сборка образа</h3>
<pre><code>docker build -t notification-service .</code></pre>

<h3>2. Запуск всех контейнеров</h3>
<pre><code>docker-compose up --build -d</code></pre>
<p>Приложение будет доступно по адресу: <a href="http://localhost">http://localhost</a><br>
Админка RabbitMQ: <a href="http://localhost:15672">http://localhost:15672</a> (<code>notification_user</code> / <code>notification_password</code>)</p>

<h3>3. Установка зависимостей Composer</h3>
<pre><code>docker-compose run --rm app composer install</code></pre>

<h3>4. Выполнение миграций</h3>
<pre><code>docker-compose run --rm app php artisan migrate --force</code></pre>

<h3>5. Инициализация RabbitMQ (объявление exchange, очередей, DLX)</h3>
<pre><code>docker-compose run --rm app php artisan rabbitmq:setup-queue</code></pre>

<h3>6. Запуск воркеров</h3>
<pre><code>docker-compose exec -d app php artisan queue:work --queue=notifications --tries=5 --timeout=120</code></pre>

<h3>7. Генерация Swagger-документации</h3>
<pre><code>docker-compose exec app php artisan app:swagger-generate</code></pre>
<p>Swagger UI: <a href="http://localhost/api-docs">http://localhost/api-docs</a><br>
JSON-схема: <a href="http://localhost/swagger.json">http://localhost/swagger.json</a><br>
Локальный файл спецификации: <code>./html/public/swagger.json</code></p>

<h3>8. Запуск тестов</h3>
<pre><code>docker-compose run --rm app php artisan test</code></pre>

<h2>Структура проекта</h2>

<pre><code>.
├── docker/               # Конфигурация Docker-сервисов
│   ├── nginx.conf        # Конфигурация Nginx
│   └── supervisord.conf  # Конфигурация Supervisor
├── html/                 # Код Laravel-приложения
│   └── .env              # Переменные окружения
├── docker-compose.yml    # Оркестрация контейнеров
├── Dockerfile            # Сборка PHP-образа
├── init.sh               # Скрипт полной инициализации
└── README.md             # Документация
</code></pre>

<h2>Сервисы в docker-compose.yml</h2>

<h3>app</h3>
<ul>
    <li>Laravel-приложение на PHP 8.5-FPM</li>
    <li>Подключен к сети <code>appnet</code></li>
    <li>Зависит от PostgreSQL, RabbitMQ и Redis</li>
</ul>

<h3>nginx</h3>
<ul>
    <li>Веб-сервер Nginx</li>
    <li>Проксирует запросы на PHP-FPM (порт 9000)</li>
    <li>Отдает файлы из директории <code>html/public</code></li>
</ul>

<h3>postgres</h3>
<ul>
    <li>База данных PostgreSQL 13</li>
    <li>База данных: <code>notification_db</code></li>
    <li>Пользователь: <code>notification_user</code></li>
    <li>Пароль: <code>notification_password</code></li>
</ul>

<h3>rabbitmq</h3>
<ul>
    <li>Брокер сообщений RabbitMQ 3</li>
    <li>Включен механизм приоритетов</li>
    <li>Админка доступна на порту 15672</li>
    <li>Виртуальный хост: <code>notification_vhost</code></li>
</ul>

<h3>redis</h3>
<ul>
    <li>Сервер Redis 6</li>
    <li>Используется для кэширования и дедупликации</li>
</ul>

<h2>Остановка и очистка</h2>

<pre><code>docker-compose down       # остановка контейнеров
docker-compose down -v    # остановка + удаление томов БД</code></pre>

<h2>Полная автоматическая инициализация</h2>

<pre><code>bash init.sh</code></pre>

<p>Скрипт выполнит: сборку контейнеров → ожидание сервисов → создание тестовой БД → composer install → миграции (основная и тестовая БД) → настройку RabbitMQ → запуск воркера → наполнение тестовыми данными → запуск тестов.</p>

<h2>Дополнительные команды</h2>

<table>
    <thead>
        <tr>
            <th>Команда</th>
            <th>Описание</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><code>docker-compose logs -f [service]</code></td>
            <td>Просмотр логов</td>
        </tr>
        <tr>
            <td><code>docker-compose run --rm app composer require &lt;package&gt;</code></td>
            <td>Установка пакета</td>
        </tr>
        <tr>
            <td><code>docker-compose run --rm app php artisan key:generate</code></td>
            <td>Генерация ключа</td>
        </tr>
        <tr>
            <td><code>docker-compose restart [service]</code></td>
            <td>Перезапуск сервиса</td>
        </tr>
    </tbody>
</table>

<h2>API</h2>

<h3>Массовая рассылка уведомлений</h3>

<pre><code>POST /api/v1/notifications/batch
Content-Type: application/json</code></pre>

<p>Тело запроса:</p>

<pre><code>{
  "recipients": [1, 2, 3],
  "channel": "SMS",
  "message": "Текст уведомления"
}</code></pre>

<ul>
    <li><code>recipients</code> — массив идентификаторов получателей</li>
    <li><code>channel</code> — канал связи: <code>SMS</code> или <code>Email</code></li>
    <li><code>message</code> — текст сообщения</li>
</ul>

<p>Сообщения попадают в очередь RabbitMQ и обрабатываются асинхронно воркером.</p>

<h3>Статусы доставки уведомлений</h3>

<p>Уведомление проходит следующие статусы:</p>

<table>
    <thead>
        <tr>
            <th>Статус</th>
            <th>Описание</th>
        </tr>
    </thead>
    <tbody>
        <tr><td><code>in_queue</code></td><td>Сообщение принято и ожидает отправки</td></tr>
        <tr><td><code>sended</code></td><td>Передано шлюзу/провайдеру</td></tr>
        <tr><td><code>delivered</code></td><td>Подтверждено провайдером</td></tr>
        <tr><td><code>fail</code></td><td>Ошибка доставки (несуществующий номер/email и т.д.)</td></tr>
    </tbody>
</table>

<h3>Получение истории уведомлений подписчика</h3>

<pre><code>GET /api/v1/recipients/{id}/notifications</code></pre>

<p>Возвращает список всех уведомлений для указанного получателя с их текущими статусами.</p>

<h2>Надёжность доставки</h2>

<ul>
    <li><strong>At-least-once</strong>: Сообщения не теряются при сбоях — воркер подтверждает обработку только после успешного сохранения результата.</li>
    <li><strong>Exactly-once на уровне бизнес-логики</strong>: Дедупликация через Redis предотвращает повторную обработку одного и того же сообщения.</li>
    <li><strong>Retry-механизмы</strong>: При временной недоступности шлюзов воркер автоматически повторяет отправку (настраивается через <code>--tries</code>). После исчерпания попыток сообщение перемещается в Dead Letter Queue (<code>notifications.failed</code>).</li>
</ul>

<h2>Моки внешних шлюзов</h2>

<p>Для имитации работы реальных провайдеров SMS и Email используются классы-заглушки (моки). Они эмулируют отправку и возвращают успех/ошибку без обращений к внешним сервисам. Это позволяет тестировать всю цепочку обработки локально.</p>

<h2>Особенности реализации</h2>

<ul>
    <li><strong>Приоритизация трафика</strong>: RabbitMQ очередь <code>notifications</code> настроена с <code>x-max-priority=10</code>. Транзакционные уведомления (коды доступа, срочные изменения) получают наивысший приоритет и обрабатываются вне очереди, обгоняя маркетинговые рассылки.</li>
    <li><strong>Dead Letter Queue</strong>: Сообщения, исчерпавшие попытки доставки, перемещаются в <code>notifications.failed</code> через DLX.</li>
    <li><strong>Дедупликация</strong>: Redis предотвращает повторную отправку одинаковых сообщений (защита от дублирования запросов).</li>
    <li><strong>Multistage build</strong>: Dockerfile использует multistage сборку для минимального размера образа.</li>
</ul>

    </div>
</body>
</html>
