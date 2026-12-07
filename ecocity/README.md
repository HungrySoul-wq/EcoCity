# EcoCity — Платформа экологических мероприятий (Laravel 12 + MySQL 8.4)

Полноценный MVP проекта **EcoCity** (модули A–J): каталог эко-акций, ролевая авторизация, транзакционная запись с пессимистическими блокировками (`lockForUpdate`), эко-команды, начисление эко-баллов, событийная модель с очередями (`ShouldQueue`), журнал аудита и аналитика.

## Инструкция по развёртыванию

1. Установите зависимости Composer:
   ```bash
   composer install
   ```
2. Настройте окружение и подключение к MySQL 8.4:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Примените миграции и заполните базу тестовыми данными:
   ```bash
   php artisan migrate --seed
   ```
4. Запустите обработчик очередей уведомлений:
   ```bash
   php artisan queue:work
   ```
5. Активируйте Git-хук предварительной проверки и запустите тесты:
   ```bash
   git config core.hooksPath .githooks
   php artisan test
   ```

## Тестовые учётные записи (`--seed`)
- **Администратор:** `admin@ecocity.kz` / `password123`
- **Организатор:** `organizer@ecocity.kz` / `password123`
- **Волонтёр:** `volunteer@ecocity.kz` / `password123`
