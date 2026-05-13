import { createApp } from 'vue';
import App from './components/App.vue';
import router from './router';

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

app.use(router);

// Only mount when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    app.mount('#app');
    
    // Check for service worker updates
    if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
      navigator.serviceWorker.controller.postMessage({action: 'skipWaiting'});
    }
  });
} else {
  app.mount('#app');
  
  // Check for service worker updates
  if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
    navigator.serviceWorker.controller.postMessage({action: 'skipWaiting'});
  }
}
