<template>
  <div class="search-page">
    <div class="search-page-header">
      <h1>Результаты поиска</h1>
      <p v-if="query" class="search-query">«{{ query }}»</p>
    </div>

    <div v-if="loading" class="search-loading">Поиск...</div>

    <div v-else-if="results.length === 0 && query" class="search-empty">
      <p>По запросу «{{ query }}» ничего не найдено.</p>
      <RouterLink to="/" class="pd-btn pd-btn-secondary" style="margin-top:16px; display:inline-block;">← На главную</RouterLink>
    </div>

    <div v-else-if="!query" class="search-empty">
      <p>Введите запрос в поле поиска в боковом меню.</p>
    </div>

    <div v-else class="search-grid">
      <RouterLink
        v-for="product in results"
        :key="product.id"
        :to="`/product/${product.id}`"
        class="search-card"
      >
        <div class="search-card__media">
          <img :src="`/images/${product.img}`" :alt="product.name" @error="onImgError">
        </div>
        <div class="search-card__body">
          <h3 class="search-card__title">{{ product.name }}</h3>
          <p v-if="product.description" class="search-card__desc">{{ excerpt(product.description) }}</p>
          <span :class="pricePillClass(product.price)">{{ priceLabel(product.price) }}</span>
        </div>
      </RouterLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { apiGet } from '../utils/api';

const route = useRoute();
const query = ref('');
const results = ref<any[]>([]);
const loading = ref(false);

const doSearch = async (q: string) => {
  query.value = q;
  if (!q.trim()) { results.value = []; return; }
  loading.value = true;
  try {
    const res = await apiGet(`/api/products?search=${encodeURIComponent(q)}`);
    if (res.ok) results.value = await res.json();
  } catch {}
  finally { loading.value = false; }
};

watch(() => route.query.q, (q) => doSearch(String(q || '')), { immediate: true });
onMounted(() => doSearch(String(route.query.q || '')));

const excerpt = (s: string) => s.length > 90 ? s.slice(0, 90) + '…' : s;
const priceLabel = (p: number) => p > 0
  ? new Intl.NumberFormat('ru-RU').format(p) + ' ₽'
  : 'Бесплатно';
const pricePillClass = (p: number) =>
  `catalog-card__price-pill${p > 0 ? '' : ' catalog-card__price-pill--free'}`;

const onImgError = (e: Event) => {
  (e.target as HTMLImageElement).style.display = 'none';
};
</script>

<style scoped>
.search-page {
  max-width: 1100px;
  margin: 40px auto 60px;
  padding: 0 16px;
  color: #f9fafb;
}
.search-page-header { margin-bottom: 28px; }
.search-page-header h1 {
  font-size: 26px;
  font-family: var(--font-display);
  margin-bottom: 4px;
}
.search-query { color: #9ca3af; font-size: 14px; }
.search-loading, .search-empty {
  text-align: center;
  color: #9ca3af;
  padding: 48px 0;
  font-size: 15px;
}
.search-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 20px;
}
.search-card {
  background: #141414;
  border: 1px solid rgba(255,255,255,0.10);
  border-radius: 16px;
  overflow: hidden;
  text-decoration: none;
  transition: transform 0.2s, box-shadow 0.2s;
  display: block;
}
.search-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 20px 50px rgba(0,0,0,0.6);
  border-color: rgba(255,255,255,0.18);
}
.search-card__media img {
  width: 100%;
  height: 130px;
  object-fit: cover;
  display: block;
}
.search-card__body { padding: 12px 14px 14px; }
.search-card__title {
  font-size: 14px;
  font-weight: 600;
  color: #f9fafb;
  margin-bottom: 6px;
  line-height: 1.4;
}
.search-card__desc {
  font-size: 12px;
  color: #9ca3af;
  margin-bottom: 8px;
  line-height: 1.5;
}
</style>
