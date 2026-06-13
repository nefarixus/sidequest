<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/badge/SideQuest-VR%20Marketplace-8b5cf6?style=for-the-badge&logo=meta&logoColor=white&labelColor=1a1a2e">
    <img src="https://img.shields.io/badge/SideQuest-VR%20Marketplace-8b5cf6?style=for-the-badge&logo=meta&logoColor=white&labelColor=1a1a2e" alt="SideQuest VR Marketplace">
  </picture>
</p>

<p align="center">
  <a href="https://github.com/nefarixus/sidequest">
    <img src="https://img.shields.io/github/repo-size/nefarixus/sidequest?style=flat-square&logo=github&color=8b5cf6" alt="Repo size">
  </a>
  <a href="https://github.com/nefarixus/sidequest/blob/main/LICENSE">
    <img src="https://img.shields.io/badge/license-MIT-blue?style=flat-square" alt="License">
  </a>
  <a href="https://www.php.net/releases/8.2/">
    <img src="https://img.shields.io/badge/PHP-8.2-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2">
  </a>
  <a href="https://laravel.com/">
    <img src="https://img.shields.io/badge/Laravel-10-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 10">
  </a>
  <a href="https://vuejs.org/">
    <img src="https://img.shields.io/badge/Vue-3-4FC08D?style=flat-square&logo=vuedotjs&logoColor=white" alt="Vue 3">
  </a>
  <a href="https://vitejs.dev/">
    <img src="https://img.shields.io/badge/Vite-5-646CFF?style=flat-square&logo=vite&logoColor=white" alt="Vite 5">
  </a>
  <a href="https://supabase.com/">
    <img src="https://img.shields.io/badge/Supabase-PostgreSQL-3ECF8E?style=flat-square&logo=supabase&logoColor=white" alt="Supabase PostgreSQL">
  </a>
  <a href="https://vercel.com/">
    <img src="https://img.shields.io/badge/Vercel-Frontend-000000?style=flat-square&logo=vercel&logoColor=white" alt="Vercel">
  </a>
</p>

---

# 🚀 SideQuest — VR-маркетплейс с геймификацией

**SideQuest** — это полнофункциональный интернет-магазин VR-приложений с элементами геймификации. Пользователи могут просматривать каталог игр, покупать их за внутренние баллы, писать отзывы, выполнять ежедневные задания, получать достижения, накапливать опыт, прокачивать уровень и коллекционировать аксессуары для профиля.

Проект построен на архитектуре **SPA (Laravel API + Vue 3)** с раздельным деплоем: бэкенд на Beget, фронтенд на Vercel, база данных на Supabase.

---

## ✨ Возможности

### 🛍️ Каталог
- Просмотр игр с фильтрацией по категориям, тегам, цене и рейтингу
- Быстрый поиск с поисковыми подсказками
- Расширенный поиск с множеством фильтров
- Детальная страница каждого продукта с отзывами

### 💰 Покупки и баллы
- Внутренняя виртуальная валюта — баллы
- Покупка игр баллами
- Библиотека купленных игр
- История заказов

### ⭐ Отзывы и оценки
- Система отзывов с рейтингом от 1 до 5
- Модерация отзывов администратором
- Автоматический пересчёт рейтинга продукта

### 🎮 Геймификация
- **Ежедневные задания** — выполни задание и получи баллы (заход в каталог, просмотр новостей, написание отзывов и т.д.)
- **Достижения** — долгосрочные цели (100 игр в библиотеке, 50 отзывов, серия ежедневных входов и т.д.)
- **Уровни и опыт** — за каждое действие начисляется опыт, с ростом уровня открываются новые возможности
- **Серия (streak)** — ежедневные заходы увеличивают множитель наград

### 👤 Профиль и аксессуары
- Настраиваемый профиль с аватаром и био
- **Магазин аксессуаров**: рамки аватара, звания, иконки, эффекты
- Экипировка аксессуаров на странице профиля
- Анимированные рамки: neon, gold, rainbow

### 🛠️ Панель администратора
- Управление товарами (CRUD + мягкое удаление)
- Управление пользователями и ролями
- Модерация отзывов
- Управление новостями
- Управление ежедневными заданиями и достижениями
- Управление аксессуарами

### 🔐 Авторизация
- Регистрация и вход по email/паролю
- Вход через VK (Socialite)
- Сброс пароля через email
- Sanctum API tokens

---

## 🧱 Стек технологий

| Компонент          | Технология                                                                 |
|--------------------|----------------------------------------------------------------------------|
| **Frontend**       | [Vue 3](https://vuejs.org/) (Composition API, `<script setup>`)            |
| **Сборка**         | [Vite 5](https://vitejs.dev/)                                              |
| **Backend**        | [Laravel 10](https://laravel.com/)                                         |
| **Язык**           | [PHP 8.2](https://www.php.net/releases/8.2/)                               |
| **База данных**    | [Supabase (PostgreSQL 15)](https://supabase.com/)                          |
| **Хостинг API**    | Beget                                                                      |
| **Хостинг фронта** | [Vercel](https://vercel.com/) + edge-функции                               |
| **Хранение файлов**| [ImageKit](https://imagekit.io/) (изображения) + локальный диск (установщики) |
| **S3-совместимое** | [Backblaze B2](https://www.backblaze.com/cloud-storage)                    |
| **Авторизация**    | [Laravel Sanctum](https://laravel.com/docs/10/sanctum)                     |
| **Соц. вход**      | [Laravel Socialite](https://laravel.com/docs/10/socialite) + VK            |

---

## 📂 Структура проекта

```
├── api/                          # Serverless edge-функции для Vercel
├── app/
│   ├── Console/Commands/         # Artisan-команды (fix sequences, setup)
│   ├── Http/Controllers/        # API-контроллеры
│   ├── Models/                   # Eloquent-модели
│   ├── Services/                 # Бизнес-логика (Image, Cache, B2, Sequences)
│   └── Support/                  # Утилиты (PgBool, AccessorySlots)
├── config/                       # Конфигурация Laravel
├── database/                     # Миграции и сиды
├── public/build/                 # Собранные ассеты Vite
├── resources/js/
│   ├── components/               # Vue-компоненты (Modal, Toast, etc.)
│   ├── composables/              # Vue composables (useAutoRefresh)
│   ├── constants/                # Константы (accessoryTypes, etc.)
│   ├── router/                   # Vue Router
│   ├── stores/                   # Pinia stores (auth, favorites, toast, gamification)
│   ├── utils/                    # API-клиенты и утилиты
│   └── views/                    # Страницы
├── routes/
│   ├── api.php                   # API-маршруты
│   └── web.php                   # Web-маршруты (SPA catch-all)
└── styles/                       # Глобальные стили
```

---

## 🚀 Деплой

Проект использует **раздельный деплой**:

| Часть       | Где                                | Как обновлять                             |
|-------------|-------------------------------------|-------------------------------------------|
| **Backend** | Beget (хостинг)                     | SFTP-загрузка PHP-файлов → `php8.2 artisan optimize:clear` |
| **Frontend**| [Vercel](https://vercel.com/)       | Push в GitHub → автосборка                |
| **DB**      | [Supabase](https://supabase.com/)   | Через SQL Editor или миграции             |

### Vercel-деплой
- Фронтенд собирается через `npm run build` (Vite)
- Серверные функции в `/api/` работают как Vercel Serverless Functions (раньше использовались для прокси, сейчас основная логика на Beget)
- `vercel.json` + `vercel-build.sh` управляют процессом сборки

---

## ⚙️ Архитектурные особенности

### PostgreSQL и boolean
Проект использует базу данных Supabase (PostgreSQL). Для корректной вставки boolean-значений используется хелпер `App\Support\PgBool`, который генерирует нативный SQL `true`/`false`. Это решает проблему несовместимости Laravel-каста `'boolean'` (integer 0/1) с PostgreSQL.

### Обработка последовательностей
Из-за дампа с явными ID последовательности PostgreSQL могут отставать. Сервис `PostgresSequenceService` автоматически исправляет их при ошибках `duplicate key`.

### Загрузка файлов
- Изображения продуктов хранятся через ImageKit
- Аватары пользователей сжимаются на клиенте через Canvas и загружаются на Beget
- Установщики игр загружаются напрямую на Beget (обходится лимит Vercel ~4.5 МБ)

---

## 📸 Скриншоты

<p align="center">
  <img src="https://img.shields.io/badge/Screenshots-coming%20soon-8b5cf6?style=flat-square" alt="Screenshots coming soon">
</p>

---

## 📄 Лицензия

Проект распространяется под лицензией MIT.

---

<p align="center">
  <sub>Сделано с ❤️ для VR-сообщества</sub>
  <br>
  <sub>SideQuest © 2026</sub>
</p>