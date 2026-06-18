import { createApp } from 'vue';
import App from './components/App.vue';
import router from './router';
import { initAutoRefreshHub } from './utils/autoRefreshHub';
import { apiGet } from './utils/api';

// Import global styles
import '../../styles/style.css';

// Preload critical resources
if ('fontfaceset' in document) {
  document.fonts.ready.then(() => {
    document.documentElement.classList.add('fonts-loaded');
  });
}

// Prefetch критических API данных при загрузке страницы
// Это заполняет memory cache до того, как компоненты его запросят
const prefetchCritical = () => {
  apiGet('/api/news/latest', { noCache: false });
  apiGet('/api/products/count', { noCache: false });
  apiGet('/api/categories', { noCache: false });
  apiGet('/api/tags', { noCache: false });
  apiGet('/api/accessories', { noCache: false });
};

// Запускаем prefetch через 1 секунду после загрузки чтобы не блокировать рендер
if (document.readyState === 'complete') {
  setTimeout(prefetchCritical, 1000);
} else {
  window.addEventListener('load', () => setTimeout(prefetchCritical, 1000));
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
