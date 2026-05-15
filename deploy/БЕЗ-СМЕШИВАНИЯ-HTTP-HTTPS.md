# Как не смешивать HTTPS (Vercel) и HTTP (Beget)

## Почему вообще проблема

- Страница на **https://**vercel.app
- API на **http://**beget.tech  
→ браузер **блокирует** запросы (mixed content). Это нельзя отключить.

Нужно одно из:

1. **И там и там HTTPS** (нормальный прод)
2. **Для браузера один HTTPS-origin** — API «прячется» за Vercel (прокси)

---

## Вариант A — HTTPS на Beget (лучше надолго)

| | URL |
|---|-----|
| Фронт | `https://sidequest-xi-seven.vercel.app` |
| API | `https://api.ваш-домен.ru` (Beget + Let's Encrypt / Cloudflare) |

В Vercel: `VITE_API_BASE_URL=https://api.ваш-домен.ru`  
Оба конца HTTPS — смешивания нет.

---

## Вариант B — Прокси Vercel → Beget (без SSL на Beget)

Браузер **всегда** ходит только на Vercel по HTTPS:

```
https://sidequest-xi-seven.vercel.app/api/products
         ↓ (на серверах Vercel, не в браузере)
http://rxeltyi.beget.tech/api/products
```

Для пользователя всё **https://vercel.app** — mixed content нет.

### Vercel

1. `vercel.proxy.json` → переименовать в `vercel.json`
2. **Не задавать** `VITE_API_BASE_URL` (пусто — запросы на `/api/...` как раньше)
3. Redeploy

### Beget `.env`

```env
APP_URL=https://sidequest-xi-seven.vercel.app
FRONTEND_URL=https://sidequest-xi-seven.vercel.app
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

# CORS не нужен — для браузера один origin (Vercel)
```

`TrustProxies` на Beget уже есть — Vercel передаёт `X-Forwarded-*`.

### Минусы прокси

- Трафик API идёт через Vercel (лимиты, задержка)
- Большие файлы (.exe) лучше отдавать с Beget по прямой HTTPS-ссылке позже
- Зависимость от двух платформ

---

## Вариант C — Всё на Beget с HTTPS

Один домен, один SSL, без Vercel:

`https://ваш-сайт.ru` → только Beget.

Проще куки и VK, нет cross-origin. CDN Vercel не используется.

---

## Вариант D — «всё HTTP»

**Нельзя** для `*.vercel.app` — Vercel всегда отдаёт сайт по HTTPS.

---

## Что выбрать

| Цель | Решение |
|------|---------|
| Быстрый фронт + Beget без покупки SSL | **B — прокси** (`vercel.proxy.json`) |
| Надёжный прод | **A — HTTPS на API** |
| Максимальная простота | **C — только Beget** |

---

## Итог

Смешивание **в браузере** избегают так:

- либо **два HTTPS**,
- либо **один HTTPS** (Vercel) + прокси на HTTP Beget на сервере.

Файл конфига прокси: `vercel.proxy.json` в корне проекта.
