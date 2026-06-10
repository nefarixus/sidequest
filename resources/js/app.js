import { createApp } from 'vue';
import App from './components/App.vue';
import router from './router';
import { initAutoRefreshHub } from './utils/autoRefreshHub';

// Import global styles
import '../../styles/style.css';

// Preload critical resources
if ('fontfaceset' in document) {
  document.fonts.ready.then(() => {
    document.documentElement.classList.add('fonts-loaded');
  });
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
