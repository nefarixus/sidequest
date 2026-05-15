<template>
  <main class="catalog-page">
    <div v-if="loading" style="text-align:center; padding:48px 0; color:#9ca3af;">Загрузка...</div>

    <div class="catalog-header">
      <h1>Каталог игр</h1>
      <p class="catalog-count">{{ products.length }} приложений</p>

      <div class="catalog-filters">
        <div class="filter-group">
          <label for="catalog-sort">Сортировка:</label>
          <select id="catalog-sort" v-model="sortBy" @change="fetchProducts">
            <option value="default">По умолчанию</option>
            <option value="rating_desc">По рейтингу</option>
            <option value="price_asc">Сначала дешёвые</option>
            <option value="price_desc">Сначала дорогие</option>
            <option value="name_asc">По названию</option>
          </select>
        </div>

        <div class="filter-group">
          <label for="catalog-tag">Теги:</label>
          <select id="catalog-tag" v-model="selectedTag" @change="fetchProducts">
            <option value="">Все теги</option>
            <option v-for="tag in tags" :key="tag.id" :value="tag.slug">{{ tag.name }}</option>
          </select>
        </div>

        <div class="filter-group">
          <label for="catalog-category">Категории:</label>
          <select id="catalog-category" v-model="selectedCategory" @change="fetchProducts">
            <option value="">Все категории</option>
            <option v-for="category in categories" :key="category.id" :value="category.slug">{{ category.name }}</option>
          </select>
        </div>
      </div>
    </div>

    <div v-if="products.length === 0" class="catalog-empty">
      <p>Нет доступных приложений по выбранным фильтрам.</p>
    </div>

    <div v-else class="catalog-grid">
      <RouterLink
        v-for="p in products"
        :key="p.id"
        :to="`/product/${p.id}`"
        class="catalog-card"
      >
        <div class="catalog-card__media">
          <img :src="imgSrc(p.img)" :alt="p.name" @error="onImgError">
        </div>
        <div class="catalog-card__body">
          <h3 class="catalog-card__title">{{ p.name }}</h3>
          <span class="catalog-card__price">{{ pointsLabel(p.price) }}</span>
          <div v-if="p.tags && p.tags.length > 0" class="catalog-card__tags">
            <span
              v-for="tag in p.tags"
              :key="tag.id"
              class="catalog-card__tag"
              :style="{ backgroundColor: tag.color, boxShadow: `0 0 8px 2px ${tag.color}40` }"
            >
              {{ tag.name }}
            </span>
          </div>
        </div>
      </RouterLink>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { apiGet } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useGamification } from '../stores/gamification';

const { logAdvancedSearch } = useGamification();

const products = ref<any[]>([]);
const tags = ref<any[]>([]);
const categories = ref<any[]>([]);
const loading = ref(true);
const sortBy = ref('default');
const selectedTag = ref('');
const selectedCategory = ref('');

const fetchProducts = async () => {
  try {
    let url = '/api/products?';
    const params = [];
    
    if (sortBy.value !== 'default') {
      params.push(`sort=${encodeURIComponent(sortBy.value)}`);
    }
    if (selectedTag.value) {
      params.push(`tag=${encodeURIComponent(selectedTag.value)}`);
    }
    if (selectedCategory.value) {
      params.push(`category=${encodeURIComponent(selectedCategory.value)}`);
    }
    
    if (params.length > 0) {
      url += params.join('&');
    }

    let filterCount = 0;
    if (sortBy.value !== 'default') filterCount += 1;
    if (selectedTag.value) filterCount += 1;
    if (selectedCategory.value) filterCount += 1;
    if (filterCount >= 3) {
      logAdvancedSearch(filterCount);
    }

    const res = await apiGet(url);
    if (res.ok) {
      products.value = await res.json();
    }
  } catch {}
  finally { loading.value = false; }
};

const fetchTags = async () => {
  try {
    const res = await apiGet('/api/tags');
    if (res.ok) {
      tags.value = await res.json();
    }
  } catch {}
};

const fetchCategories = async () => {
  try {
    const res = await apiGet('/api/categories');
    if (res.ok) {
      categories.value = await res.json();
    }
  } catch {}
};

const pointsLabel = (p: number) => `${new Intl.NumberFormat('ru-RU').format(p || 0)} баллов`;
const onImgError = (e: Event) => { (e.target as HTMLImageElement).style.display = 'none'; };

onMounted(() => {
  Promise.all([
    fetchProducts(),
    fetchTags(),
    fetchCategories()
  ]);
});
</script>

<style scoped>
.catalog-page {
  margin: 40px auto 60px;
  color: #f9fafb;
}

.catalog-header {
  margin-bottom: 28px;
}

.catalog-header h1 {
  font-size: 28px;
  font-family: var(--font-display);
  margin-bottom: 6px;
}

.catalog-count {
  color: #6b7280;
  font-size: 13px;
  margin-top: 6px;
}

.catalog-filters {
  margin-top: 16px;
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
  align-items: center;
}

.filter-group {
  display: flex;
  align-items: center;
  gap: 8px;
}

.filter-group label {
  font-size: 13px;
  color: #9ca3af;
}

.filter-group select {
  background: #111;
  color: #e5e7eb;
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 10px;
  padding: 6px 10px;
  font-size: 13px;
}

.catalog-empty {
  text-align: center;
  color: #9ca3af;
  padding: 48px 0;
}

.catalog-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 20px;
}

.catalog-card {
  background: #141414;
  border: 1px solid rgba(255, 255, 255, 0.10);
  border-radius: 16px;
  overflow: hidden;
  text-decoration: none;
  transition: transform 0.2s, box-shadow 0.2s;
  display: block;
}

.catalog-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
  border-color: rgba(255, 255, 255, 0.18);
}

.catalog-card__media {
  width: 100%;
}

.catalog-card__media img {
  width: 100%;
  height: 160px;
  object-fit: cover;
  display: block;
}

.catalog-card__body {
  padding: 14px;
}

.catalog-card__title {
  font-size: 15px;
  font-weight: 600;
  color: #f9fafb;
  margin-bottom: 8px;
}

.catalog-card__price {
  display: inline-block;
  background: rgba(251, 191, 36, 0.12);
  color: #fbbf24;
  border: 1px solid rgba(251, 191, 36, 0.25);
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
  margin-bottom: 8px;
}

.catalog-card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}

.catalog-card__tag {
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 600;
  color: white;
  position: relative;
  animation: blinkShadow 2s infinite alternate;
}

@keyframes blinkShadow {
  0% {
    box-shadow: 0 0 4px 1px var(--tag-color);
  }
  100% {
    box-shadow: 0 0 12px 4px var(--tag-color);
  }
}
</style>