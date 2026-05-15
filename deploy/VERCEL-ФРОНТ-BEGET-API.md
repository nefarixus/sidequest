# Vercel (фронт) + Beget (Laravel API)

## Схема

```
Пользователь
    → https://sidequest-xi-seven.vercel.app/     (Vue, CDN — быстро)
    → https://API-ДОМЕН/api/...                    (Laravel на Beget + Supabase)
```

**Важно:** страница на Vercel — **HTTPS**. API тоже должен быть **HTTPS**, иначе браузер заблокирует запросы (mixed content).  
`http://rxeltyi.beget.tech` для API с Vercel **не подойдёт**.

### Как получить HTTPS для API

1. **Свой домен** на Beget (например `api.ваш-сайт.ru`) + Let's Encrypt в панели Beget.
2. Или **Cloudflare** перед Beget (бесплатный SSL, origin — ваш HTTP Beget).

Техдомен `rxeltyi.beget.tech` — проверьте в панели Beget, можно ли включить SSL; если нет — нужен свой домен.

---

## Часть 1. Beget (только API)

Сайт уже работает на `http://rxeltyi.beget.tech/`.

Когда будет **HTTPS**-адрес API (пример `https://api.sidequest.ru`):

### `.env` на Beget

```env
APP_URL=https://api.sidequest.ru

CORS_ALLOWED_ORIGINS=https://sidequest-xi-seven.vercel.app
SANCTUM_STATEFUL_DOMAINS=sidequest-xi-seven.vercel.app

SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=none

# Supabase pooler — как уже настроено
DB_CONNECTION=pgsql
...
```

```bash
php8.2 artisan config:clear
php8.2 artisan route:cache
```

### VK и редирект после входа

```env
FRONTEND_URL=https://sidequest-xi-seven.vercel.app
VK_REDIRECT_URI=https://api.sidequest.ru/api/auth/vk/callback
```

В VK → тот же redirect. После VK пользователь вернётся на Vercel `/login?vk_success=1`.

На Beget **не нужен** фронт для продакшена (можно оставить для теста). Главное — отдаются `/api/*`, `/sanctum/*`, `/api/images/*`.

---

## Часть 2. Vercel (только фронт)

### 1. Код в репозитории

Уже добавлено:

- `resources/js/utils/apiBase.js` — базовый URL API
- `api.js` — все запросы через `apiUrl()`
- `vercel.frontend.json` — конфиг **без PHP**

### 2. Заменить `vercel.json`

Переименуйте старый `vercel.json` → `vercel.fullstack.json` (архив),  
скопируйте `vercel.frontend.json` → `vercel.json`.

### 3. Переменные в Vercel (Settings → Environment Variables)

| Имя | Значение |
|-----|----------|
| `VITE_API_BASE_URL` | `https://api.sidequest.ru` (ваш HTTPS API на Beget) |

Для **всех** окружений: Production, Preview.

### 4. Деплой

Push в Git → Vercel пересоберёт:

- `npm run build`
- `node scripts/generate-vercel-index.mjs` → `public/index.html`
- раздача статики из `public/` (без `api/index.php`)

### 5. Проверка

1. Открыть `https://sidequest-xi-seven.vercel.app/`
2. F12 → Network → запросы к `https://api.../api/products`, не к vercel.app/api
3. Вход / регистрация

---

## Часть 3. Login.vue — ссылка VK

В шаблоне заменить:

```html
<a href="/api/auth/vk"
```

на (после импорта `apiUrl`):

```html
<a :href="apiUrl('/api/auth/vk')"
```

---

## Идеальный вариант (проще с куками)

Один домен:

- `https://sidequest.ru` → Vercel (фронт)
- `https://api.sidequest.ru` → Beget (Laravel)

Или всё на Beget + CDN — один деплой, без cross-origin.

---

## Что оставить где

| | Vercel | Beget |
|---|--------|-------|
| Vue / build / images | да | нет (для прода) |
| Laravel / api | нет | да |
| Supabase | — | подключение с Beget |
| Большие .exe | — | да (без лимита Vercel) |

---

## Порядок действий

1. HTTPS для API (домен или Cloudflare).
2. Beget `.env`: CORS, Sanctum, `APP_URL`.
3. Vercel: `VITE_API_BASE_URL`, новый `vercel.json`, redeploy.
4. Проверка Network + логин.
5. Отключить PHP на Vercel (уже без `api/index.php` в новом vercel.json).
