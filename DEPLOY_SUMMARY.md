# Что закинуть на сервера

## 1. Supabase (База данных)

**Файл:** `supabase_accessories_and_levels.sql`

**Что делать:**
1. Открой Supabase Dashboard
2. Перейди в SQL Editor
3. Скопируй и выполни содержимое файла `supabase_accessories_and_levels.sql`
4. Убедись, что выполнились все CREATE TABLE и INSERT запросы

**Результат:**
- Созданы таблицы: `accessories`, `user_accessories`, `user_equipped_accessories`
- Добавлены поля `experience` и `level` в таблицу `users`
- Загружено 35+ аксессуаров
- Обновлён опыт существующих пользователей

---

## 2. Beget (Backend - Laravel)

**Файлы для загрузки:**

### Модели:
- `app/Models/User.php`
- `app/Models/Accessory.php` (новый)
- `app/Models/UserEquippedAccessory.php` (новый)

### Контроллеры:
- `app/Http/Controllers/GamificationController.php`
- `app/Http/Controllers/AccessoryController.php`
- `app/Http/Controllers/AdminAccessoryController.php` (новый)

### Маршруты:
- `routes/api.php`

### Миграции:
- `database/migrations/2024_05_20_000001_create_accessories_tables.php`

### Инструкции:
1. Загрузи все файлы через FTP/SSH или git pull
2. Выполни команды:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan config:clear
   php artisan cache:clear
   php artisan route:clear
   ```
3. Перезапусти queue workers (если есть):
   ```bash
   php artisan queue:restart
   ```

---

## 3. Vercel (Frontend - Vue.js)

**Файлы для загрузки:**

### Views:
- `resources/js/views/Profile.vue`
- `resources/js/views/AccessoryShop.vue` (новый)

### Router:
- `resources/js/router/index.js`

### Инструкции:
1. Push в Git автоматически запустит деплой на Vercel
2. Или сделай手动 деплой через Vercel Dashboard:
   ```bash
   npm run build
   ```
3. Проверь логи деплоя в Vercel Dashboard

---

## Проверка после деплоя

### 1. Проверь базу данных:
```sql
-- Должно быть 35+ аксессуаров
SELECT COUNT(*) FROM accessories;

-- Проверь, что у пользователей есть уровень
SELECT id, login, level, experience FROM users LIMIT 5;
```

### 2. Проверь API:
```bash
# Получить аксессуары
curl https://your-beget-domain.com/api/accessories

# Купить аксессуар (нужен авторизационный токен)
curl https://your-beget-domain.com/api/accessories/1/purchase \
  -X POST \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### 3. Проверь фронтенд:
- Открой `https://your-vercel-domain.com/profile` - должен отображаться уровень
- Открой `https://your-vercel-domain.com/accessories` - магазин аксессуаров

---

## Структура папок для аксессуаров

Создай папку для изображений аксессуаров на Beget:
```
/public/img/accessories/
├── frames/
│   ├── standard.png
│   ├── neon.png
│   ├── gold.png
│   └── ...
├── titles/
│   ├── novice.png
│   ├── explorer.png
│   └── ...
├── overlays/
├── icons/
└── effects/
```

**Примечание:** Изображения нужно загрузить вручную или через админку.

---

## Маршруты API

### Публичные:
- `GET /api/accessories` - список всех аксессуаров

### Авторизованные:
- `GET /api/accessories/profile` - профиль пользователя (аксессуары + баллы)
- `POST /api/accessories/{id}/purchase` - покупка аксессуара
- `POST /api/accessories/{id}/equip` - экипировка аксессуара
- `DELETE /api/accessories/unequip/{slot}` - снятие аксессуара

### Админка:
- `GET /api/admin/accessories` - список аксессуаров
- `POST /api/admin/accessories` - создать
- `PUT /api/admin/accessories/{id}` - обновить
- `DELETE /api/admin/accessories/{id}` - удалить
- `POST /api/admin/accessories/bulk-import` - массовый импорт

---

## Уровни и опыт

**Формула:**
- Уровень 1: 0-99 опыта
- Уровень 2: 100-249 опыта (требуется 100)
- Уровень 3: 250-449 опыта (требуется 150)
- Уровень 4: 450-699 опыта (требуется 200)
- Каждый следующий уровень требует на 50 опыта больше

**Начисление опыта:**
- +1 опыт за каждую минуту на сайте (через pingSession)

---

## Контакты

При проблемах:
1. Проверь логи: `storage/logs/laravel.log`
2. Проверь SQL ошибки в Supabase
3. Убедись, что все миграции выполнены

**Git репозиторий уже обновлён:**
```bash
git pull origin main
```
