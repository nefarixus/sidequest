# Инструкция по деплою на Beget с PHP 8.2

## Что нужно перезалить в Beget

### Обязательные файлы для CORS фикс:
1. **config/cors.php** - обновлен для поддержки Vercel домена
2. **composer.json** - обновлен до PHP 8.2

### Полный список файлов для деплоя:
```
/
├── config/
│   └── cors.php                    # ОБНОВЛЕН
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   └── Services/
│       ├── B2DownloadStorage.php
│       └── ImageStorage.php
├── routes/
│   └── api.php
├── composer.json                  # ОБНОВЛЕН
├── composer.lock
├── artisan
├── .env                           # с настройками B2
├── server.php
└── vendor/                        # сгенерировать локально
```

## Шаги для деплоя на Beget

### 1. Подготовка локально
```bash
# Генерация vendor (если еще не сделано)
composer install --optimize-autoloader --no-dev

# Проверка синтаксиса PHP 8.2
php -l config/cors.php
php -l composer.json
```

### 2. Копирование файлов на Beget
Используйте FTP/SSH для копирования:

**FTP путь:** `domains/ваш-сайт/public_html/`
**SSH команда:** `scp -r ./* user@beget.ru:/domains/ваш-сайт/public_html/`

### 3. Установка зависимостей на Beget
Подключитесь по SSH и выполните:
```bash
cd /domains/ваш-сайт/public_html
composer install --optimize-autoloader --no-dev
```

### 4. Настройка PHP 8.2 в Beget
1. Зайдите в панель управления Beget
2. Перейдите: "Настройки" → "Настройки PHP" → "Версия PHP 8.2"
3. Перезагрузите сайт

### 5. Обязательные настройки в .env на Beget
```env
# Laravel CORS
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173,https://sidequest-xi-seven.vercel.app

# Backblaze B2
B2_KEY_ID=ваш_ключ_id
B2_APPLICATION_KEY=ваш_приложение_ключ
B2_BUCKET=имя_бакета
B2_REGION=регион
B2_ENDPOINT=https://s3.регион.backblazeb2.com

# Database
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=название_бд
DB_USERNAME=пользователь
DB_PASSWORD=пароль
```

### 6. Очистка кэша
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
```

### 7. Проверка прав
```bash
chmod -R 755 storage
chmod -R 774 storage/logs
chmod -R 774 bootstrap/cache
```

## Проверка работы
1. Проверьте доступность API: `https://ваш-сайт.beget.tech/api/health`
2. Попробуйте загрузить файл через админку
3. Проверьте логи: `tail -f storage/logs/laravel.log`

## Если что-то не работает
1. Проверьте права на файлы и директории
2. Убедитесь, что PHP 8.2 активирован
3. Проверьте .env файл на Beget
4. Посмотрите ошибки в логах Laravel