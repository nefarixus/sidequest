<template>
  <div id="app">
    <ToastContainer />
    <NewsPopupModal
      v-model="newsPopupOpen"
      :news="latestNews"
      @dismissed="onNewsPopupDismissed"
    />
    <aside>
      <div class="aside-scroll">
        <RouterLink to="/" class="logo">
          <img src="/images/logo.svg" alt="logo">
          <p class="logo-text">СайдКвест</p>
        </RouterLink>
        <div class="search">
          <form @submit.prevent="doSearch">
            <div class="search-box">
              <input
                type="text"
                placeholder="Поиск по СайдКвесту..."
                v-model="searchQuery"
                id="searchInput"
                @input="onSearchInput"
                @keyup.enter="doSearch"
              >
            </div>
          </form>
        </div>
        <nav class="primary-nav">
          <div class="nav-block">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
              <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <RouterLink to="/" class="nav-text">Главная</RouterLink>
          </div>
          <div class="nav-block">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/>
              <path d="M21 21l-4.35-4.35"/>
            </svg>
            <RouterLink to="/search" class="nav-text">Поиск приложений</RouterLink>
          </div>
          <div class="nav-block">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M4 19.5A2.5 2.5 0 016.5 17H20"/>
              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/>
            </svg>
            <RouterLink to="/news" class="nav-text nav-text--with-dot">Новости <span v-if="hasUnreadNews" class="nav-dot"></span></RouterLink>
          </div>
          <div class="nav-block">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
            </svg>
            <RouterLink to="/catalog" class="nav-text">Каталог игр</RouterLink>
          </div>
          <div class="nav-block">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
            <RouterLink to="/popular" class="nav-text">Популярное</RouterLink>
          </div>
          <div class="nav-block">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/>
            </svg>
            <RouterLink to="/library" class="nav-text">Библиотека</RouterLink>
          </div>
          <div class="nav-block" v-if="isLoggedIn">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 11l3 3L22 4"/>
              <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
            </svg>
            <RouterLink to="/daily-quests" class="nav-text nav-text--with-dot">Ежедневные задания <span v-if="hasClaimableDaily" class="nav-dot"></span></RouterLink>
          </div>
          <div class="nav-block" v-if="isLoggedIn">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>
            <RouterLink to="/achievements" class="nav-text nav-text--with-dot">Достижения <span v-if="hasClaimableAchievements" class="nav-dot"></span></RouterLink>
          </div>
          <div class="nav-block" v-if="isLoggedIn">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
              <circle cx="8.5" cy="8.5" r="1.5"/>
              <circle cx="15.5" cy="8.5" r="1.5"/>
              <circle cx="8.5" cy="15.5" r="1.5"/>
              <circle cx="15.5" cy="15.5" r="1.5"/>
            </svg>
            <RouterLink to="/accessories" class="nav-text">Магазин аксессуаров</RouterLink>
          </div>
        </nav>

        <div v-if="isLoggedIn" class="aside-points">
          <span class="aside-points__label">Ваши баллы</span>
          <strong class="aside-points__value">{{ pointsBalance.toLocaleString('ru-RU') }}</strong>
        </div>

        <!-- Избранное с желтой звездой -->
        <div v-if="isLoggedIn" class="favorites-section">
          <div class="favorites-header" @click="toggleFavorites">
            <svg class="icon star-icon" viewBox="0 0 24 24" fill="currentColor" stroke="#fbbf24" stroke-width="1.5">
              <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
            <span class="favorites-title">Избранное</span>
            <span class="favorites-toggle">{{ favoritesOpen ? '▲' : '▼' }}</span>
          </div>
          <div v-if="favoritesOpen" class="favorites-list">
            <div v-if="loadingFavorites" class="fav-empty">Загрузка...</div>
            <div v-else-if="favorites.length === 0" class="fav-empty">Список пуст</div>
            <RouterLink
              v-else
              v-for="fav in favorites"
              :key="fav.id"
              :to="`/product/${fav.id}`"
              class="fav-item"
            >
              <img
                :src="imgSrc(fav.img)"
                :alt="fav.name"
                class="fav-item__img"
                @error="onFavImgError"
              >
              <div class="fav-item__info">
                <span class="fav-item__name">{{ fav.name }}</span>
                <span class="fav-item__price">{{ fav.price }} баллов</span>
              </div>
            </RouterLink>
          </div>
        </div>
      </div>

      <div class="banner-add">
        <p>здесь могла бы быть ваша реклама</p>
      </div>

      <!-- Профиль и Уведомления ПОД рекламой -->
      <div class="aside-bottom-nav">
        <RouterLink to="/profile" class="aside-bottom-link">
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
          </svg>
          <span>Профиль</span>
        </RouterLink>
        <RouterLink v-if="isLoggedIn" to="/notifications" class="aside-bottom-link">
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 01-3.46 0"/>
          </svg>
          <span>Уведомления</span>
        </RouterLink>
      </div>

      <div class="auth">
        <div v-if="isLoggedIn" class="auth-buttons">
          <p class="login">{{ userLogin }}</p>
          <a href="#" @click.prevent="handleLogout" class="account account-logout" style="color: #ff4444; border: 0;">Выход</a>
          <RouterLink v-if="isAdmin" to="/admin" class="account account-admin">Админка</RouterLink>
        </div>
        <div v-else class="auth-buttons">
          <RouterLink to="/login" class="login">Войти или <br> Зарегистрироваться</RouterLink>
        </div>
      </div>
    </aside>
    <div class="page-wrapper">
      <div class="container container-full" id="main-container">
        <router-view />
        <footer class="site-footer">
          <div class="site-footer__left">
            <img src="/images/khronos.png" alt="khronos" class="site-footer__logo">
            <nav class="site-footer__links" aria-label="footer">
              <a href="#" class="site-footer__link">Настройки cookie</a>
              <a href="#" class="site-footer__link">Условия</a>
              <a href="#" class="site-footer__link">Конфиденциальность</a>
              <a href="#" class="site-footer__link">Команда</a>
              <a href="#" class="site-footer__link">Продвижение</a>
              <a href="#" class="site-footer__link">Предложить приложение</a>
            </nav>
          </div>
          <div class="site-footer__right" aria-label="social">
            <a href="#" class="site-footer__social"><img src="/images/logo-facebook.png" alt=""></a>
            <a href="#" class="site-footer__social"><img src="/images/logo-instagram.png" alt=""></a>
            <a href="#" class="site-footer__social"><img src="/images/logo-reddit.png" alt=""></a>
            <a href="#" class="site-footer__social"><img src="/images/ri_twitter-x-line.png" alt=""></a>
            <a href="#" class="site-footer__social"><img src="/images/mdi_youtube.png" alt=""></a>
            <a href="#" class="site-footer__social"><img src="/images/logo-tiktok.png" alt=""></a>
            <a href="#" class="site-footer__social"><img src="/images/logo-linkedin.png" alt=""></a>
          </div>
        </footer>
      </div>
    </div>
    <div class="mobile-warning">
      <img src="/images/logo.svg" alt="СайдКвест" class="mobile-warning__logo">
      <p class="mobile-warning__title">СайдКвест</p>
      <svg class="mobile-warning__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <rect x="2" y="3" width="20" height="14" rx="2"/>
        <path d="M8 21h8M12 17v4"/>
      </svg>
      <p class="mobile-warning__heading">Откройте на компьютере</p>
      <p class="mobile-warning__text">Чтобы пользоваться этим сайтом,<br>откройте его в браузере на вашем компьютере.</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import ToastContainer from './ToastContainer.vue';
import NewsPopupModal from './NewsPopupModal.vue';
import { useFavorites } from '../stores/favorites';
import { useGamification } from '../stores/gamification';
import { apiGet, invalidateGetCache } from '../utils/api';
import { apiUrl } from '../utils/apiBase';
import { getBearerToken } from '../utils/authToken';
import { imgSrc } from '../utils/images';
import { eventBus, Events, setupPolling, teardownPolling } from '../utils/realtime';

const { favorites, loadingFavorites, load: loadFavorites, reset: resetFavorites } = useFavorites();
const router = useRouter();
const searchQuery = ref('');

const { isLoggedIn, userLogin, isAdmin, pointsBalance, checkAuth, logout } = useAuth();
const toast = useToast();
const route = useRoute();

const favoritesOpen = ref(false);
const hasUnreadNews = ref(false);

const { quests, achievements, loadAll, startPing, stopPing } = useGamification();

// Точки в aside — привязаны к реактивному store геймификации
const hasClaimableDaily = computed(() =>
  isLoggedIn.value && quests.value.some((q) => q.can_claim)
);
const hasClaimableAchievements = computed(() =>
  isLoggedIn.value && achievements.value.some((a) => a.can_claim)
);
const newsPopupOpen = ref(false);
const latestNews = ref<{ id: number; title: string; body: string; img?: string | null; published_at?: string } | null>(null);

const NEWS_POPUP_KEY = 'news_popup_dismissed_id';

const applyLatestNews = (item: {
  id: number;
  title: string;
  body: string;
  img?: string | null;
  published_at?: string;
} | null) => {
  if (!item?.id || !item?.published_at) return;

  latestNews.value = item;

  const dismissedId = localStorage.getItem(NEWS_POPUP_KEY);
  const seen = localStorage.getItem('news_last_seen_at');
  const publishedTs = new Date(item.published_at).getTime();
  const seenTs = seen ? new Date(seen).getTime() : 0;
  const isNew = publishedTs > seenTs;

  hasUnreadNews.value = isNew;

  const notDismissed = String(item.id) !== dismissedId;
  if (route.path !== '/news' && isNew && notDismissed) {
    newsPopupOpen.value = true;
  }
};

const fetchLatestNews = async () => {
  try {
    const res = await apiGet('/api/news/latest');
    if (!res.ok) return null;
    return await res.json();
  } catch {
    return null;
  }
};

const onNewsPopupDismissed = () => {
  if (latestNews.value?.id) {
    localStorage.setItem(NEWS_POPUP_KEY, String(latestNews.value.id));
  }
  try {
    localStorage.setItem('news_last_seen_at', new Date().toISOString());
  } catch {}
  hasUnreadNews.value = false;
};

let searchDebounceTimer: ReturnType<typeof setTimeout> | null = null;

const doSearch = () => {
  const q = searchQuery.value.trim();
  if (q) {
    router.push({ path: '/search', query: { q } });
  }
};

const onSearchInput = () => {
  if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
  searchDebounceTimer = setTimeout(() => {
    const q = searchQuery.value.trim();
    if (q) {
      router.push({ path: '/search', query: { q } });
    }
  }, 350);
};

const handleLogout = async () => {
  clearLoggedInTimers();
  resetFavorites();
  favoritesOpen.value = false;
  await logout();
  toast.info('Вы вышли из аккаунта.');
  router.push('/login');
};

const toggleFavorites = () => {
  if (!isLoggedIn.value) return;
  favoritesOpen.value = !favoritesOpen.value;
  if (favoritesOpen.value && favorites.value.length === 0) {
    loadFavorites();
  }
};

const onFavImgError = (e: Event) => {
  (e.target as HTMLImageElement).style.opacity = '0.3';
};

let favoritesLoadTimer: ReturnType<typeof setTimeout> | null = null;
let gamificationIndicatorTimer: ReturnType<typeof setInterval> | null = null;

const clearLoggedInTimers = () => {
  if (favoritesLoadTimer) {
    clearTimeout(favoritesLoadTimer);
    favoritesLoadTimer = null;
  }
  if (gamificationIndicatorTimer) {
    clearInterval(gamificationIndicatorTimer);
    gamificationIndicatorTimer = null;
  }
};

const refreshNewsBadge = async () => {
  const latest = await fetchLatestNews();
  if (latest) applyLatestNews(latest);
};

// Резервное обновление индикаторов (если событие не сработало)
const startGamificationIndicatorRefresh = () => {
  if (gamificationIndicatorTimer) {
    clearInterval(gamificationIndicatorTimer);
  }
  gamificationIndicatorTimer = setInterval(async () => {
    if (!isLoggedIn.value) return;
    await loadAll(true);
  }, 60000);
};

watch(isLoggedIn, (val) => {
  if (!val) {
    clearLoggedInTimers();
    resetFavorites();
    favoritesOpen.value = false;
    stopPing();
    stopSessionPing();
  } else {
    loadAll(true);
    startSessionPing();
    favoritesLoadTimer = setTimeout(() => {
      favoritesLoadTimer = null;
      if (isLoggedIn.value) loadFavorites();
    }, 3500);
    startGamificationIndicatorRefresh();
  }
});

let sessionPingTimer: ReturnType<typeof setInterval> | null = null;
let hotStartPingTimer: ReturnType<typeof setInterval> | null = null;

const startHotStartPing = () => {
  if (hotStartPingTimer) clearInterval(hotStartPingTimer);
  // Ping каждые 4 минуты чтобы Vercel Serverless Function не "засыпала"
  hotStartPingTimer = setInterval(async () => {
    try {
      await fetch(apiUrl('/api/health'), { method: 'GET', credentials: 'same-origin' });
    } catch {}
  }, 240000);
};

const stopHotStartPing = () => {
  if (hotStartPingTimer) {
    clearInterval(hotStartPingTimer);
    hotStartPingTimer = null;
  }
};

const startSessionPing = () => {
  // Очищаем старый таймер если есть (предотвращаем дублирование)
  if (sessionPingTimer) {
    clearInterval(sessionPingTimer);
  }
  // Увеличил интервал с 2 до 10 минут чтобы снизить нагрузку на сервер Beget
  sessionPingTimer = setInterval(async () => {
    if (!isLoggedIn.value || !getBearerToken()) return;
    try {
      const res = await fetch(apiUrl('/api/gamification/ping-session'), {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${getBearerToken()}`,
          'Content-Type': 'application/json',
        },
        body: '{}',
      });
      // Если сервер возвращает ошибку — прекращаем пинги
      if (!res.ok) {
        console.warn('Ping session failed, stopping pings');
        stopSessionPing();
      }
    } catch (err) {
      console.warn('Ping session error:', err);
      // Останавливаем пинги после 3 ошибок подряд
      stopSessionPing();
    }
  }, 600000); // 10 минут вместо 2
};

const stopSessionPing = () => {
  if (sessionPingTimer) {
    clearInterval(sessionPingTimer);
    sessionPingTimer = null;
  }
};

// ---- Подписки на события реального времени ----
const unsubscribeEvents: (() => void)[] = [];

onMounted(() => {
  // Hot-start пинг чтобы Vercel Function не засыпала
  startHotStartPing();
  
  // Сессия уже из localStorage — не блокируем UI и не шлём пачку запросов сразу
  if (getBearerToken()) {
    loadAll(true);
    startSessionPing();
    startGamificationIndicatorRefresh();
    setTimeout(() => checkAuth(), 1500);
  }
  setTimeout(() => refreshNewsBadge(), 2500);
  
  // Подписываемся на события реального времени
  unsubscribeEvents.push(
    eventBus.on(Events.FORCE_REFRESH, () => {
      // При возвращении на вкладку или при force refresh обновляем всё
      invalidateGetCache();
      if (isLoggedIn.value) {
        loadFavorites();
      }
      refreshNewsBadge();
    }),
    
    eventBus.on(Events.DATA_CHANGED, () => {
      // Любые данные изменились — обновляем кэш
      invalidateGetCache();
    }),
    
    eventBus.on(Events.REVIEW_CHANGED, () => {
      // Отзывы изменились
      invalidateGetCache();
    }),
    
    eventBus.on(Events.LIBRARY_CHANGED, () => {
      // Библиотека изменилась — обновляем
      invalidateGetCache();
      loadFavorites();
    }),
    
    eventBus.on(Events.FAVORITES_CHANGED, () => {
      invalidateGetCache();
    }),
  );
  
  setupPolling('news-badge', () => refreshNewsBadge(), 30000);
});

onUnmounted(() => {
  clearLoggedInTimers();
  stopPing();
  stopSessionPing();
  stopHotStartPing();
  // Отписываемся от всех событий
  unsubscribeEvents.forEach(fn => fn());
  teardownPolling('news-badge');
});

</script>

<style scoped>
.aside-points {
  margin: 14px 4px 6px;
  padding: 12px 14px;
  border-radius: 12px;
  background: linear-gradient(135deg, rgba(124, 58, 237, 0.22), rgba(59, 130, 246, 0.12));
  border: 1px solid rgba(196, 181, 253, 0.25);
}
.aside-points__label {
  display: block;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #9ca3af;
  margin-bottom: 4px;
}
.aside-points__value {
  font-size: 22px;
  font-family: var(--font-display);
  color: #f9fafb;
  font-weight: 700;
}
.favorites-section {
  margin: 12px 0 4px;
  border-top: 1px solid rgba(255,255,255,0.08);
  padding-top: 10px;
}
.favorites-header {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  padding: 4px 2px;
  user-select: none;
  border-radius: 8px;
  transition: background 0.15s;
}
.favorites-header:hover { background: rgba(255,255,255,0.06); }
.star-icon {
  width: 18px;
  height: 18px;
  color: #fbbf24;
  flex-shrink: 0;
}
.favorites-title {
  color: #fbbf24;
  font-size: 13px;
  font-weight: 600;
  flex: 1;
}
.favorites-toggle { color: #6b7280; font-size: 10px; }
.favorites-list {
  margin-top: 6px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  max-height: 240px;
  overflow-y: auto;
}
.fav-empty {
  color: #6b7280;
  font-size: 12px;
  padding: 6px 2px;
  text-align: center;
}
.fav-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 5px 4px;
  border-radius: 8px;
  text-decoration: none;
  transition: background 0.15s;
}
.fav-item:hover { background: rgba(255,255,255,0.07); }
.fav-item__img {
  width: 36px;
  height: 24px;
  object-fit: cover;
  border-radius: 4px;
  background: #1a1a1a;
  flex-shrink: 0;
}
.fav-item__info {
  display: flex;
  flex-direction: column;
  gap: 1px;
  overflow: hidden;
}
.fav-item__name {
  font-size: 12px;
  color: #e5e7eb;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.fav-item__price {
  font-size: 11px;
  color: #9ca3af;
}
.aside-bottom-nav {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 10px 36px 6px;
  background: rgba(0,0,0,0.15);
  border-top: 1px solid rgba(255,255,255,0.06);
  flex-shrink: 0;
}
.aside-bottom-link {
  display: flex;
  align-items: center;
  gap: 10px;
  color: white;
  text-decoration: none;
  padding: 6px 0;
  font-size: 14px;
  font-weight: 500;
  transition: color 0.2s;
}
.aside-bottom-link:hover {
  color: #d1d5db;
}

.nav-text--with-dot {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.nav-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #ef4444;
  box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.16);
  flex-shrink: 0;
  animation: navDotBlink 1.5s ease-in-out infinite;
}

@keyframes navDotBlink {
  0%, 100% { opacity: 1; box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.16); }
  50% { opacity: 0.3; box-shadow: 0 0 0 6px rgba(239, 68, 68, 0.05); }
}
</style>