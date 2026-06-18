import { createApp } from 'vue';
import App from './components/App.vue';
import router from './router';
import { initAutoRefreshHub } from './utils/autoRefreshHub';
import { apiGet, clearAllCaches } from './utils/api';

// Import global styles
import '../../styles/style.css';

// Debug helpers (доступно в консоли)
if (typeof window !== 'undefined') {
  window.clearAllCaches = clearAllCaches;
  console.log('[Debug] clearAllCaches() available in console');
}

// Preload critical resources
if ('fontfaceset' in document) {
  document.fonts.ready.then(() => {
    document.documentElement.classList.add('fonts-loaded');
  });
}

// Prefetch неавторизованных данных после загрузки страницы
const prefetchData = () => {
  // Загружаем основные данные для кэша
  apiGet('/api/categories', { noCache: false });
  apiGet('/api/tags', { noCache: false });
  apiGet('/api/products/count', { noCache: false });
  apiGet('/api/news/latest', { noCache: false });
  apiGet('/api/accessories', { noCache: false });
  // Личные данные
  apiGet('/api/favorites/ids', { noCache: false });
  apiGet('/api/notifications', { noCache: false });
};

if (document.readyState === 'complete') {
  setTimeout(prefetchData, 500);
} else {
  window.addEventListener('load', () => setTimeout(prefetchData, 500));
}

// Create app with performance optimizations
const app = createApp(App);

initAutoRefreshHub();
app.use(router);

// Only mount when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    app.mount('#app');
  });
} else {
  app.mount('#app');
}
