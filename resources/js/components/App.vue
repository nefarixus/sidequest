<template>
  <div id="app">
    <ToastContainer />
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
            <img src="/images/home.svg" alt="navigation icon" class="icon">
            <RouterLink to="/" class="nav-text">Главная</RouterLink>
          </div>
          <div class="nav-block">
            <img src="/images/download.svg" alt="navigation icon" class="icon">
            <a href="#" class="nav-text">Установить СайдКвест</a>
          </div>
          <div class="nav-block">
            <img src="/images/rocket.svg" alt="navigation icon" class="icon">
            <a href="#" class="nav-text">Приложения и Игры</a>
          </div>
          <div class="nav-block">
            <img src="/images/community.svg" alt="navigation icon" class="icon">
            <a href="#" class="nav-text">Виртуальные Комнаты</a>
          </div>
          <div class="nav-block">
            <img src="/images/thunder.svg" alt="navigation icon" class="icon">
            <a href="#" class="nav-text">Вступить в альянс</a>
          </div>
          <div class="nav-block">
            <img src="/images/star.svg" alt="navigation icon" class="icon">
            <a href="#" class="nav-text">Выйти в Топ</a>
          </div>
          <div class="nav-block">
            <img src="/images/question.svg" alt="navigation icon" class="icon">
            <a href="#" class="nav-text">Поддержка</a>
          </div>
        </nav>

        <!-- Избранное (только для авторизованных) -->
        <div v-if="isLoggedIn" class="favorites-section">
          <div class="favorites-header" @click="toggleFavorites">
            <span class="favorites-title">♥ Избранное</span>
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
                :src="`/images/${fav.img}`"
                :alt="fav.name"
                class="fav-item__img"
                @error="onFavImgError"
              >
              <div class="fav-item__info">
                <span class="fav-item__name">{{ fav.name }}</span>
                <span class="fav-item__price">{{ fav.price > 0 ? fav.price + ' ₽' : 'Бесплатно' }}</span>
              </div>
            </RouterLink>
          </div>
        </div>

        <nav class="secondary-nav">
          <a href="#" class="nav-text">Портал для разработчиков</a>
          <a href="#" class="nav-text">Обратная связь</a>
          <a href="#" class="nav-text">О нас</a>
        </nav>
      </div>
      <div class="banner-add">
        <p>здесь могла бы быть ваша реклама</p>
      </div>
      <div class="auth">
        <div v-if="isLoggedIn" class="auth-buttons">
          <p class="login">{{ userLogin }}</p>
          <RouterLink to="/profile" class="account">Мой аккаунт</RouterLink>
          <RouterLink v-if="isAdmin" to="/admin" class="account account-admin">Админка</RouterLink>
          <a href="#" @click.prevent="handleLogout" class="account account-logout" style="color: #ff4444; border: 0;">Выход</a>
        </div>
        <div v-else class="auth-buttons">
          <RouterLink to="/login" class="login">Войти или <br> Зарегистрироваться</RouterLink>
        </div>
      </div>
    </aside>
    <div class="page-wrapper">
      <div class="container" id="main-container">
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
import { ref, watch, onMounted, onUnmounted } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import { apiGet } from '../utils/api';
import ToastContainer from './ToastContainer.vue';
import { useFavorites } from '../stores/favorites';

const { favorites, loadingFavorites, load: loadFavorites, reset: resetFavorites } = useFavorites();
const router = useRouter();
const searchQuery = ref('');

const { isLoggedIn, userLogin, isAdmin, checkAuth, logout } = useAuth();
const toast = useToast();

// const favorites = ref<any[]>([]);
// const loadingFavorites = ref(false);
const favoritesOpen = ref(false);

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
  resetFavorites();
  favoritesOpen.value = false;
  await logout();
  toast.info('Вы вышли из аккаунта.');
  router.push('/login');
};

// const loadFavorites = async () => {
//   if (!isLoggedIn.value) return;
//    loadingFavorites.value = true;
//   try {
//     const res = await apiGet('/api/favorites');
//     if (res.ok) favorites.value = await res.json();
//   } catch {}
//   finally { loadingFavorites.value = false; }
// };

const toggleFavorites = () => {
  favoritesOpen.value = !favoritesOpen.value;
  if (favoritesOpen.value && favorites.value.length === 0) {
    loadFavorites();
  }
};

const onFavImgError = (e: Event) => {
  (e.target as HTMLImageElement).style.opacity = '0.3';
};

watch(isLoggedIn, (val) => {
  if (!val) {
    resetFavorites();
    favoritesOpen.value = false;
  } else {
    loadFavorites();
  }
});

const DESIGN_WIDTH = 1920;
const MOBILE_BREAKPOINT = 1200;

const applyViewportZoom = () => {
  const vw = window.innerWidth;
  if (vw >= MOBILE_BREAKPOINT) {
    const scale = Math.min(1, vw / DESIGN_WIDTH);
    document.documentElement.style.zoom = scale.toString();
  } else {
    document.documentElement.style.zoom = '1';
  }
};

onMounted(() => {
  checkAuth();
  if (isLoggedIn.value) loadFavorites();
  applyViewportZoom();
  window.addEventListener('resize', applyViewportZoom);
});

onUnmounted(() => {
  window.removeEventListener('resize', applyViewportZoom);
  document.documentElement.style.zoom = '1';
});
</script>

<style scoped>
.favorites-section {
  margin: 12px 0 4px;
  border-top: 1px solid rgba(255,255,255,0.08);
  padding-top: 10px;
}
.favorites-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  cursor: pointer;
  padding: 4px 2px;
  user-select: none;
  border-radius: 8px;
  transition: background 0.15s;
}
.favorites-header:hover { background: rgba(255,255,255,0.06); }
.favorites-title {
  color: #f87171;
  font-size: 13px;
  font-weight: 600;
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
</style>
