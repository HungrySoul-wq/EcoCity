================================================================================
ECOCITY — ИНСТРУКЦИЯ ПО РАЗВЁРТЫВАНИЮ И ПРОВЕРКЕ ПРОЕКТА
================================================================================

1. ТРЕБОВАНИЯ К ОКРУЖЕНИЮ
-------------------------
- PHP 8.2+ с расширениями: pdo_mysql, mbstring, gd (WebP), openssl, tokenizer, xml, ctype, json, fileinfo
- MySQL 8.0 / 8.4 (utf8mb4 / utf8mb4_unicode_ci)
- Composer 2.x, Node.js 20+ (опционально для Vite), Git 2.30+

2. ПОШАГОВАЯ УСТАНОВКА И ЗАПУСК
-------------------------------
1) Перейдите в каталог проекта Laravel:
   cd ecocity

2) Установите зависимости (если vendor не установлен):
   composer install

3) Создайте .env из .env.example и сгенерируйте ключ:
   cp .env.example .env
   php artisan key:generate

4) Создайте в MySQL две базы данных:
   CREATE DATABASE ecocity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

5) Настройте подключение в ecocity/.env (DB_HOST=127.0.1.31, DB_PORT=3306, DB_DATABASE=ecocity, DB_USERNAME=root, DB_PASSWORD=).

6) Выполните миграции и заполните демонстрационными данными:
   php artisan migrate:fresh --seed

7) Создайте символическую ссылку хранилища изображений:
   php artisan storage:link

8) Запустите сервер:
   php artisan serve

3. ПЛАНИРОВЩИК И ОБРАБОТЧИК ОЧЕРЕДЕЙ
------------------------------------
- Автоматическое закрытие регистраций:
  php artisan schedule:work
  (или разовый запуск: php artisan events:close-registrations)

- Обработчик очереди писем об отмене мероприятий:
  php artisan queue:work database --tries=3

- Лог отправленных писем (MAIL_MAILER=log):
  ecocity/storage/logs/laravel.log

4. УЧЁТНЫЕ ДАННЫЕ ДЕМОНСТРАЦИОННЫХ ПОЛЬЗОВАТЕЛЕЙ
------------------------------------------------
Администраторы:
- admin@ecocity.wsk / adminpass («Администратор EcoCity»)
- admin2@ecocity.wsk / adminpass2 («Второй администратор»)

Пользователи:
- user01@ecocity.wsk ... user29@ecocity.wsk / userpass1
- user30@ecocity.wsk / userpass1 (заблокирован: «Нарушение правил сообщества»)

Приглашения команды «Чистый берег»:
- Активное: /invite/TESTINVITE0000000000000000000000000000001
- Просроченное: /invite/TESTINVITE0000000000000000000000000000002

5. АВТОМАТИЧЕСКИЕ ТЕСТЫ
-----------------------
  cd ecocity
  php artisan test
