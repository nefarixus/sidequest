import { createApp } from 'vue';
import App from './components/App.vue';
import router from './router';
import { initAutoRefreshHub } from './utils/autoRefreshHub';
import { apiGet } from './utils/api';
import { hydrateInitialData } from './utils/initialData';

// Import global styles
import '../../styles/style.css';

// Preload critical resources
if ('fontfaceset' in document) {
  document.fonts.ready.then(() => {
    document.documentElement.classList.add('fonts-loaded');
  });
}

// Гидрируем данные из HTML — заполняем memory cache до загрузки Vue
hydrateInitialData();

// Prefetch остальных данных через 1 секунду
const prefetchRest = () => {
  apiGet('/api/products/count', { noCache: false });
  apiGet('/api/gamification/all', { noCache: false });
  apiGet('/api/favorites/ids', { noCache: false });
  apiGet('/api/notifications', { noCache: false });
};

// Запускаем prefetch через 1 секунду после загрузки чтобы не блокировать рендер
if (document.readyState === 'complete') {
  setTimeout(prefetchRest, 1000);
} else {
  window.addEventListener('load', () => setTimeout(prefetchRest, 1000));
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
