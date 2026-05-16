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
| `BEGET_ORIGIN` | `http://ваш-хост.beget.tech` (Laravel по **HTTP** — серверный прокси ходит сюда; без слэша в конце) |
| `BEGET_PROXY_UPLOAD_TIMEOUT_MS` | опционально, для очень больших zip (по умолчанию 600000) |
| `VITE_API_BASE_URL` | `https://api.sidequest.ru` (ваш HTTPS API на Beget) — если задаёте, фронт ходит на API **напрямую** |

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

## Лимит 413 на `*.vercel.app` (большие zip / установщики)

### Браузер и `http://` на Beget

- Фронт открыт как **`https://…`** (Vercel). Запросы из JS на **`http://…`** с **того же** окна браузера режутся как **mixed content** — напрямую ходить на `http://rxeltyi.beget.tech` нельзя.
- Ожидаемая схема: **тот же HTTPS-ориджин** запросов (`https://ваш-проект.vercel.app/api/...`) → серверless **`api/beget.js`** уже **сервера** дергает **HTTP Beget** (`BEGET_ORIGIN`) — для браузера всё HTTPS.

### Как устроен `api/beget.js` сейчас

- Тело **не** прогоняется через `bodyParser` (нет лимита «12 mb» на буфер в функции): **входящий поток** уходит в **`fetch` на Beget** (`duplex: 'half'`), ответ тоже **стримится** клиенту.
- В **Environment** на Vercel задайте **`BEGET_ORIGIN=http://ваш-хост.beget.tech`** (без слэша в конце). Подойдёт обычный HTTP-техдомен Beget.
- Долгие заливки: **`BEGET_PROXY_UPLOAD_TIMEOUT_MS`** (по умолчанию **600000** мс = 10 мин).  
  **`BEGET_PROXY_READ_TIMEOUT_MS`** — таймаут для GET/HEAD (по умолчанию **60000**).
- В **`vercel.json`** для функции задано **`maxDuration`: 300** — на **бесплатном** тарифе Vercel фактический максимум времени функции может быть **меньше** (часто **10–60 с**). Для очень больших файлов может понадобиться **Pro** или **прямой HTTPS API** без прокси.

### Если 413 всё ещё есть

- На стороне **Vercel** у входа в serverless иногда остаётся **жёсткий потолок** размера тела (зависит от тарифа/платформы). Тогда остаётся: **`VITE_API_BASE_URL` на HTTPS** к API (свой домен / Cloudflare перед Beget) или разнести выгрузку файлов в **object storage** с presigned URL (отдельная доработка бэкенда).
- На **Beget / Nginx** проверьте **`client_max_body_size`** (или лимит панели) не ниже размера загрузки (в Laravel уже до **~500 МБ** для `download_file`).

### Прямой API из браузера (минуя прокси)

- Если задать **`VITE_API_BASE_URL`** или **`VITE_DIRECT_API_ORIGIN`** с **`https://`**, крупные **multipart** по возможности уйдут **напрямую** на хост (см. `resources/js/utils/api.js`).  
- С **HTTPS-страницы** на **`http://`** прямой вызов **заблокирован**: для таких сборок большие формы по-прежнему идут через **относительный `/api/` → прокси**.

После изменения **`VITE_*`** — пересоберите деплой на Vercel.

---

## Порядок действий

1. HTTPS для API (домен или Cloudflare).
2. Beget `.env`: CORS, Sanctum, `APP_URL`.
3. Vercel: `VITE_API_BASE_URL`, новый `vercel.json`, redeploy.
4. Проверка Network + логин.
5. Отключить PHP на Vercel (уже без `api/index.php` в новом vercel.json).
