# Установка SideQuest на хостинг (OS Panel / MySQL)

## Что скачивать

Скачайте весь проект через Replit: три точки ⋮ → **Download as ZIP**.

Из архива НЕ нужны папки:
- `node_modules/` — слишком большие, устанавливаются командой
- `vendor/` — тоже устанавливаются командой
- `.git/` — история git (не нужна на сервере)

Всё остальное загружайте на хостинг.

---

## Шаг 1 — Создайте базу данных в phpMyAdmin

1. Откройте phpMyAdmin → вкладка **Базы данных**
2. Создайте новую БД, например `sidequest` с кодировкой `utf8mb4_unicode_ci`
3. Запомните: имя БД, пользователь, пароль (из OS Panel → MySQL)

---

## Шаг 2 — Загрузите файлы

Загрузите содержимое архива в папку сайта (обычно `public_html` или отдельная директория).

> **Важно:** публичная папка сайта должна вести на `public/` внутри проекта.
> В OS Panel это настраивается как «Корневая директория» → укажите `/public`

---

## Шаг 3 — Настройте .env

Скопируйте `.env.example` в `.env` и заполните:

```
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=sidequest          # имя БД из шага 1
DB_USERNAME=ваш_пользователь
DB_PASSWORD=ваш_пароль
APP_URL=https://ваш-домен.ru
```

---

## Шаг 4 — Установите зависимости (через SSH или терминал хостинга)

```bash
composer install --no-dev --optimize-autoloader
npm install
npm run build
php artisan key:generate
php artisan config:cache
php artisan migrate --force
```

---

## Шаг 5 — Права на папки

```bash
chmod -R 775 storage/
chmod -R 775 bootstrap/cache/
```

---

## Готово!

Откройте ваш домен в браузере. Если что-то не работает — проверьте `storage/logs/laravel.log`.

---

## VK OAuth (если нужен)

1. Зайдите на https://dev.vk.com/ → Создать приложение
2. Тип: **Веб-сайт**
3. Адрес сайта: `https://ваш-домен.ru`
4. Redirect URI: `https://ваш-домен.ru/api/auth/vk/callback`
5. Скопируйте ID и секретный ключ в `.env`:
```
VK_CLIENT_ID=12345678
VK_CLIENT_SECRET=абвгдеёжзийк
VK_REDIRECT_URI=https://ваш-домен.ru/api/auth/vk/callback
```
