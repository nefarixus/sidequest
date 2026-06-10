<template>
  <main class="cat-page">
    <div v-if="loading" style="text-align:center; padding:48px 0; color:#9ca3af;">Загрузка...</div>

    <template v-else-if="category">
      <div class="cat-header">
        <h1>{{ category.name }}</h1>
        <p v-if="category.description" class="cat-desc">{{ category.description }}</p>
        <p class="cat-count">{{ products.length }} приложений</p>
        <div class="cat-sort-row">
          <label for="cat-sort">Сортировка:</label>
          <select id="cat-sort" v-model="sortBy" @change="fetchCategory">
            <option value="default">По умолчанию</option>
            <option value="rating_desc">По рейтингу</option>
            <option value="price_asc">Сначала дешёвые</option>
            <option value="price_desc">Сначала дорогие</option>
            <option value="name_asc">По названию</option>
          </select>
        </div>
      </div>

      <div v-if="products.length === 0" class="cat-empty">
        <p>В этой категории пока нет приложений.</p>
      </div>

      <div v-else class="cat-grid">
        <RouterLink
          v-for="p in products"
          :key="p.id"
          :to="`/product/${p.id}`"
          class="cat-card"
        >
          <div class="cat-card__media">
            <img :src="imgSrc(p.img)" :alt="p.name" @error="onImgError" loading="lazy">
          </div>
          <div class="cat-card__body">
            <h3 class="cat-card__title">{{ p.name }}</h3>
            <span class="catalog-card__price-pill">{{ pointsLabel(p.price) }}</span>
          </div>
        </RouterLink>
      </div>
    </template>

    <div v-else class="cat-empty">
      <p>Категория не найдена.</p>
      <RouterLink to="/" class="pd-btn pd-btn-secondary" style="margin-top:16px; display:inline-block;">← На главную</RouterLink>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { apiGet } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';

const route = useRoute();
const category = ref<any>(null);
const products = ref<any[]>([]);
const loading = ref(true);
const sortBy = ref('default');

const fetchCategory = async () => {
  try {
    const q = sortBy.value !== 'default' ? `?sort=${encodeURIComponent(sortBy.value)}` : '';
    const res = await apiGet(`/api/categories/${route.params.slug}${q}`);
    if (res.ok) {
      const data = await res.json();
      category.value = data.category;
      products.value = data.products;
    }
  } catch {}
  finally { loading.value = false; }
};

const pointsLabel = (p: number) => `${new Intl.NumberFormat('ru-RU').format(p || 0)} баллов`;
const onImgError = (e: Event) => { (e.target as HTMLImageElement).style.display = 'none'; };

onMounted(fetchCategory);

useAutoRefresh(fetchCategory, RefreshPresets.catalog);
</script>

<style scoped>
.cat-page {
  margin: 40px auto 60px;
  color: #f9fafb;
}
.cat-header { margin-bottom: 28px; }
.cat-header h1 { font-size: 28px; font-family: var(--font-display); margin-bottom: 6px; }
.cat-desc { color: #9ca3af; font-size: 14px; }
.cat-count { color: #6b7280; font-size: 13px; margin-top: 6px; }
.cat-sort-row { margin-top: 10px; display:flex; align-items:center; gap:10px; }
.cat-sort-row label { font-size: 13px; color:#9ca3af; }
.cat-sort-row select { background:#111; color:#e5e7eb; border:1px solid rgba(255,255,255,.16); border-radius:10px; padding:6px 10px; }
.cat-empty { text-align: center; color: #9ca3af; padding: 48px 0; }
.cat-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 20px;
}
.cat-card {
  background: #141414;
  border: 1px solid rgba(255,255,255,0.10);
  border-radius: 16px;
  overflow: hidden;
  text-decoration: none;
  transition: transform 0.2s, box-shadow 0.2s;
  display: block;
}
.cat-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 20px 50px rgba(0,0,0,0.6);
  border-color: rgba(255,255,255,0.18);
}
.cat-card__media img { width: 100%; height: 130px; object-fit: cover; display: block; }
.cat-card__body { padding: 12px 14px 14px; }
.cat-card__title { font-size: 14px; font-weight: 600; color: #f9fafb; margin-bottom: 6px; }
</style>