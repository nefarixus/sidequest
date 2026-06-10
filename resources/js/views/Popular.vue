<template>
  <main class="pop-page">
    <header class="pop-head">
      <h1>Популярное</h1>
      <p>Подборка лучших приложений по рейтингу сообщества.</p>
    </header>

    <div v-if="loading" class="pop-empty">Загрузка...</div>
    <div v-else-if="products.length === 0" class="pop-empty">Пока нечего показать.</div>

    <section v-else class="pop-grid">
      <RouterLink v-for="p in products" :key="p.id" :to="`/product/${p.id}`" class="pop-card">
        <img :src="imgSrc(p.img)" :alt="p.name" class="pop-card__img" @error="onImgError" loading="lazy">
        <div class="pop-card__body">
          <h3>{{ p.name }}</h3>
          <div class="pop-meta">
            <span class="pop-rating">★ {{ Number(p.rating || 0).toFixed(1) }}</span>
            <span class="pop-price">{{ pointsLabel(p.price) }}</span>
          </div>
        </div>
      </RouterLink>
    </section>
  </main>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { apiGet } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';

const products = ref([]);
const loading = ref(true);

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

onMounted(fetchPopular);

useAutoRefresh(fetchPopular, RefreshPresets.catalog);
</script>

<style scoped>
.pop-page{margin:40px auto 60px;color:#f9fafb}.pop-head h1{font-size:30px;margin:0 0 6px;font-family:var(--font-display)}.pop-head p{color:#9ca3af;margin-bottom:20px}.pop-empty{text-align:center;color:#9ca3af;padding:40px 0}.pop-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px}.pop-card{background:#141414;border:1px solid rgba(255,255,255,.1);border-radius:16px;overflow:hidden;text-decoration:none;transition:.2s}.pop-card:hover{transform:translateY(-3px);border-color:rgba(255,255,255,.18)}.pop-card__img{width:100%;height:130px;object-fit:cover;display:block}.pop-card__body{padding:12px}.pop-card__body h3{margin:0 0 8px;color:#f9fafb;font-size:14px}.pop-meta{display:flex;justify-content:space-between;align-items:center}.pop-rating{font-size:12px;color:#fbbf24}.pop-price{font-size:12px;color:#d1d5db}
</style>
