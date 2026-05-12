import { createRouter, createWebHistory } from 'vue-router';
import Home from '../views/Home.vue';
import Product from '../views/Product.vue';
import Library from '../views/Library.vue';
import Profile from '../views/Profile.vue';
import Login from '../views/Login.vue';
import Register from '../views/Register.vue';
import Checkout from '../views/Checkout.vue';
import Admin from '../views/Admin.vue';
import SearchResults from '../views/SearchResults.vue';
import Notifications from '../views/Notifications.vue';
import CategoryPage from '../views/CategoryPage.vue';
import NewsPage from '../views/NewsPage.vue';
import DailyQuests from '../views/DailyQuests.vue';
import Achievements from '../views/Achievements.vue';
import Popular from '../views/Popular.vue';

const routes = [
  { path: '/', component: Home },
  { path: '/product/:id', component: Product, props: true },
  { path: '/library', component: Library },
  { path: '/profile', component: Profile },
  { path: '/login', component: Login },
  { path: '/register', component: Register },
  { path: '/checkout/:id', component: Checkout, props: true },
  { path: '/admin', component: Admin },
  { path: '/search', component: SearchResults },
  { path: '/notifications', component: Notifications },
  { path: '/category/:slug', component: CategoryPage },
  { path: '/news', component: NewsPage },
  { path: '/popular', component: Popular },
  { path: '/daily-quests', component: DailyQuests },
  { path: '/achievements', component: Achievements },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

export default router;