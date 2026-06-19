<template>
  <main class="pop-page">
    <header class="pop-head">
      <h1>Популярное</h1>
      <p>Подборка лучших приложений по рейтингу сообщества.</p>
    </header>

    <div v-if="loading" class="pop-empty">Загрузка...</div>
    <div v-else-if="products.length === 0" class="pop-empty">Пока нечего показать.</div>

    <section v-else class="pop-grid">
      <RouterLink v-for="p in products" :key="p.id" :to="`/product/${p.id}`" class="pop-card" :class="{ 'pop-card--owned': isLoggedIn && userLibrary.includes(p.id) }">
        <img :src="imgSrc(p.img)" :alt="p.name" class="pop-card__img" @error="onImgError" loading="lazy">
        <div class="pop-card__body">
          <h3>{{ p.name }}</h3>
          <div class="pop-meta">
            <span v-if="(p.rating || 0) > 0" class="pop-rating">★ {{ Number(p.rating).toFixed(1) }}</span>
            <span class="catalog-card__price">{{ pointsLabel(p.price) }}</span>
          </div>
        </div>
        <span v-if="isLoggedIn && userLibrary.includes(p.id)" class="pop-card__lib-badge" @click.prevent.stop="router.push('/library')">В библиотеке</span>
      </RouterLink>
    </section>
  </main>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { apiGet } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';
import { useAuth } from '../stores/auth';
import { hasBearerToken } from '../utils/authToken';

const { isLoggedIn } = useAuth();
const router = useRouter();
const products = ref([]);
const loading = ref(true);
const userLibrary = ref([]);

const pointsLabel = (p) => `${new Intl.NumberFormat('ru-RU').format(p || 0)} баллов`;
const onImgError = (e) => { e.target.style.display = 'none'; };

const fetchPopular = async () => {
  try {
    const res = await apiGet('/api/products?sort=rating_desc');
    if (res.ok) {
      const data = await res.json();
      products.value = data.slice(0, 12);
    }
  } finally { loading.value = false; }
};

const fetchUserLibrary = async () => {
  if (!isLoggedIn.value || !hasBearerToken()) { userLibrary.value = []; return; }
  try {
    const response = await apiGet('/api/user/library');
    if (response.ok) {
      const data = await response.json();
      userLibrary.value = data.map((item) => item.id);
    }
  } catch { userLibrary.value = []; }
};

onMounted(() => {
  fetchPopular();
  fetchUserLibrary();
});

useAutoRefresh(() => Promise.all([fetchPopular(), fetchUserLibrary()]), RefreshPresets.catalog);
</script>

<style scoped>
.pop-page{margin:40px auto 60px;color:#f9fafb}.pop-head h1{font-size:30px;margin:0 0 6px;font-family:var(--font-display)}.pop-head p{color:#9ca3af;margin-bottom:20px}.pop-empty{text-align:center;color:#9ca3af;padding:40px 0}.pop-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px}.pop-card{position:relative;background:#141414;border:1px solid rgba(255,255,255,.1);border-radius:16px;overflow:hidden;text-decoration:none;transition:.2s}.pop-card:hover{transform:translateY(-3px);border-color:rgba(255,255,255,.18)}.pop-card__img{width:100%;height:130px;object-fit:cover;display:block}.pop-card__body{padding:12px}.pop-card__body h3{margin:0 0 8px;color:#f9fafb;font-size:14px}.pop-meta{display:flex;justify-content:space-between;align-items:center}.pop-rating{font-size:12px;color:#fbbf24}.pop-price{font-size:12px;color:#d1d5db}.pop-card__lib-badge{position:absolute;top:6px;right:6px;background:rgba(34,197,94,.85);color:#fff;font-size:10px;font-weight:700;padding:2px 8px;border-radius:6px;cursor:pointer;z-index:2;transition:background .15s;line-height:1.4}.pop-card__lib-badge:hover{background:rgba(34,197,94,1)}.catalog-card__price {display: inline-block;background: rgba(251, 191, 36, 0.12);color: #fbbf24;border: 1px solid rgba(251, 191, 36, 0.25);border-radius: 999px;padding: 2px 10px;font-size: 12px;font-weight: 700;width: fit-content;}
</style>