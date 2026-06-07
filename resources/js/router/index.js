import { createRouter, createWebHistory } from 'vue-router';

// Use dynamic imports for code splitting
const Home = () => import('../views/Home.vue');
const Catalog = () => import('../views/Catalog.vue');
const Product = () => import('../views/Product.vue');
const Library = () => import('../views/Library.vue');
const Profile = () => import('../views/Profile.vue');
const Login = () => import('../views/Login.vue');
const Register = () => import('../views/Register.vue');
const ResetPassword = () => import('../views/ResetPassword.vue');
const ResetPasswordConfirm = () => import('../views/ResetPasswordConfirm.vue');
const Checkout = () => import('../views/Checkout.vue');
const Admin = () => import('../views/Admin.vue');
const SearchResults = () => import('../views/SearchResults.vue');
const Notifications = () => import('../views/Notifications.vue');
const CategoryPage = () => import('../views/CategoryPage.vue');
const NewsPage = () => import('../views/NewsPage.vue');
const DailyQuests = () => import('../views/DailyQuests.vue');
const Achievements = () => import('../views/Achievements.vue');
const Popular = () => import('../views/Popular.vue');
const AccessoryShop = () => import('../views/AccessoryShop.vue');
const ProfileAccessories = () => import('../views/ProfileAccessories.vue');
const AdminAccessories = () => import('../views/AdminAccessories.vue');

const routes = [
  { path: '/', component: Home },
  { path: '/catalog', component: Catalog },
  { path: '/product/:id', component: Product, props: true },
  { path: '/library', component: Library },
  { path: '/profile', component: Profile },
  { path: '/login', component: Login },
  { path: '/register', component: Register },
  { path: '/password/reset', component: ResetPassword },
  { 
    path: '/password/reset/:token', 
    redirect: to => ({
      path: '/password/reset/confirm',
      query: { token: to.params.token, email: to.query.email }
    })
  },
  { path: '/password/reset/confirm', component: ResetPasswordConfirm },
  { path: '/checkout/:id', component: Checkout, props: true },
  { path: '/admin', component: Admin },
  { path: '/search', component: SearchResults },
  { path: '/notifications', component: Notifications },
  { path: '/category/:slug', component: CategoryPage },
  { path: '/news', component: NewsPage },
  { path: '/popular', component: Popular },
  { path: '/daily-quests', component: DailyQuests },
  { path: '/achievements', component: Achievements },
  { path: '/accessories', component: AccessoryShop },
  { path: '/profile/accessories', component: ProfileAccessories },
  { path: '/admin/accessories', component: AdminAccessories },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    return savedPosition || { top: 0 };
  }
});

export default router;