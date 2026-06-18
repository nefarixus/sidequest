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

// Prefetch данных через 500мс (гидрация отключена пока Vercel не использует Laravel blade)
const prefetchData = () => {
  apiGet('/api/news/latest', { noCache: false });
  apiGet('/api/products/count', { noCache: false });
  apiGet('/api/categories', { noCache: false });
  apiGet('/api/tags', { noCache: false });
  apiGet('/api/accessories', { noCache: false });
  apiGet('/api/gamification/all', { noCache: false });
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
