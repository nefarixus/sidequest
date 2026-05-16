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
| `VITE_API_BASE_URL` | **`https://api.ваш-домен.ru`** — прямой API в браузере; **нужен для файлов > ~4,5 МБ** (иначе Vercel-прокси вернёт 413). Должен быть **HTTPS**, даже если до Beget у вас HTTP за Cloudflare. |
| `VITE_API_THROUGH_VERCEL_PROXY` | опционально **`1`**: фронт не на `*.vercel.app`, но мелкие запросы ещё через прокси — чтобы админка предупреждала о лимите |
| `BEGET_ORIGIN` | `http://ваш-хост.beget.tech` — куда **сервера** Vercel шлёт запросы из `api/beget.js` (без слэша в конце) |
| `BEGET_PROXY_UPLOAD_TIMEOUT_MS` | опционально (по умолчанию 600000 мс) |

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

### Главное: лимит Vercel, а не Beget и не `.htaccess`

Пока браузер шлёт **`POST …/api/…`** на **`https://…vercel.app`**, запрос попадает в **Serverless Function** (`api/beget.js`). У Vercel **жёсткий** потолок на размер **входящего** тела запроса (в документации и KB фигурирует порядка **4,5 MiB** на всех тарифах).  
Тело **отсекается на краю Vercel** до того, как выполнится ваш код прокси — **ни streaming, ни `bodyParser: false` это не отменяют.**

Поэтому **133 МБ через прокси на Vercel невозможны.** Увеличение `upload_max_filesize` на Beget на это не влияет.

### Что сделать для больших файлов

1. **Собрать фронт с прямым HTTPS API** (рекомендуется): в переменных **сборки** Vercel задать  
   **`VITE_API_BASE_URL=https://ваш-api-домен.ru`** — тот же Laravel на Beget, но адрес в браузере должен быть **HTTPS** (см. ниже про HTTP на Beget).

2. **HTTPS к API**, пока на Beget только HTTP:
   - свой домен + SSL в панели Beget, **или**
   - **Cloudflare** (Flexible SSL): снаружи `https://api.…`, к origin — ваш `http://…beget.tech`.

3. **Beget** после этого: в `.env` добавить ваш фронт в **`CORS_ALLOWED_ORIGINS`**, в **`SANCTUM_STATEFUL_DOMAINS`** при необходимости; авторизация в приложении — через **Bearer** в `Authorization` для кросс-доменных запросов.

4. Если фронт на **своём домене** на Vercel (не `*.vercel.app`), но API всё ещё идёт через прокси и снова 413 — в сборке можно выставить **`VITE_API_THROUGH_VERCEL_PROXY=1`**, чтобы админка показывала предупреждение до отправки; надёжнее всё равно **`VITE_API_BASE_URL` с HTTPS**.

### Браузер и `http://` на Beget

Со страницы **`https://…`** нельзя вызывать **`http://…beget…`** из JS (mixed content). Поэтому **`VITE_API_BASE_URL` должен быть именно `https://…`**, даже если за прокси / Cloudflare на Beget уходит обычный HTTP.

### Про `api/beget.js` и `BEGET_ORIGIN=http://…`

Прокси по-прежнему удобен для **обычных** запросов и маленьких тел. Для **больших загрузок** используйте **прямой URL** с **`VITE_API_BASE_URL` (HTTPS)**; переменная **`BEGET_ORIGIN`** на Vercel нужна прокси для тех запросов, которые остаются на относительном `/api/…`.

### Если 413 всё ещё есть после `VITE_API_BASE_URL`

- Проверьте в Network, что запрос уходит на **домен из `VITE_API_BASE_URL`**, а не на `…vercel.app/api`.
- На **Nginx Beget** — лимит тела (например `client_max_body_size`), если 413 приходит уже с **Beget**.

После изменения **`VITE_*`** — **пересоберите** деплой на Vercel.

---

## Порядок действий

1. HTTPS для API (домен или Cloudflare).
2. Beget `.env`: CORS, Sanctum, `APP_URL`.
3. Vercel: `VITE_API_BASE_URL`, новый `vercel.json`, redeploy.
4. Проверка Network + логин.
5. Отключить PHP на Vercel (уже без `api/index.php` в новом vercel.json).
