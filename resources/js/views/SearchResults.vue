<template>
  <div class="search-page">
    <div class="search-page-header">
      <h1>Результаты поиска</h1>
      <p v-if="query" class="search-query">«{{ query }}»</p>
    </div>

    <!-- Фильтры поиска -->
    <div class="search-filters">
      <div class="filter-group">
        <label for="search-sort">Сортировка:</label>
        <select id="search-sort" v-model="sortBy" @change="doSearch(query)">
          <option value="default">По умолчанию</option>
          <option value="rating_desc">По рейтингу</option>
          <option value="price_asc">Сначала дешёвые</option>
          <option value="price_desc">Сначала дорогие</option>
          <option value="name_asc">По названию</option>
        </select>
      </div>

      <div class="filter-group">
        <label for="search-category">Категория:</label>
        <select id="search-category" v-model="selectedCategory" @change="doSearch(query)">
          <option value="">Все категории</option>
          <option v-for="cat in categories" :key="cat.id" :value="cat.slug">{{ cat.name }}</option>
        </select>
      </div>

      <div class="filter-group">
        <label for="search-tag">Тег:</label>
        <select id="search-tag" v-model="selectedTag" @change="doSearch(query)">
          <option value="">Все теги</option>
          <option v-for="tag in tags" :key="tag.id" :value="tag.slug">{{ tag.name }}</option>
        </select>
      </div>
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
          <img :src="imgSrc(product.img)" :alt="product.name" @error="onImgError" loading="lazy">
        </div>
        <div class="search-card__body">
          <h3 class="search-card__title">{{ product.name }}</h3>
          <p v-if="product.description" class="search-card__desc">{{ excerpt(product.description) }}</p>
          <span class="catalog-card__price-pill">{{ pointsLabel(product.price) }}</span>
        </div>
      </RouterLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { apiGet } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useGamification } from '../stores/gamification';

const { logAdvancedSearch } = useGamification();

const route = useRoute();
const query = ref('');
const results = ref<any[]>([]);
const loading = ref(false);
const sortBy = ref('default');
const selectedCategory = ref('');
const selectedTag = ref('');
const categories = ref<any[]>([]);
const tags = ref<any[]>([]);

const fetchCategories = async () => {
  try {
    const res = await apiGet('/api/categories');
    if (res.ok) categories.value = await res.json();
  } catch {}
};

const fetchTags = async () => {
  try {
    const res = await apiGet('/api/tags');
    if (res.ok) tags.value = await res.json();
  } catch {}
};

const doSearch = async (q: string) => {
  query.value = q;
  if (!q.trim()) { results.value = []; return; }
  loading.value = true;
  try {
    let url = `/api/products?search=${encodeURIComponent(q)}`;
    const params: string[] = [];
    
    if (sortBy.value !== 'default') {
      params.push(`sort=${encodeURIComponent(sortBy.value)}`);
    }
    if (selectedCategory.value) {
      params.push(`category=${encodeURIComponent(selectedCategory.value)}`);
    }
    if (selectedTag.value) {
      params.push(`tag=${encodeURIComponent(selectedTag.value)}`);
    }
    
    if (params.length > 0) {
      url += '&' + params.join('&');
    }

    let filterCount = 0;
    if (q.trim()) filterCount += 1;
    if (sortBy.value !== 'default') filterCount += 1;
    if (selectedCategory.value) filterCount += 1;
    if (selectedTag.value) filterCount += 1;
    if (filterCount >= 3) {
      logAdvancedSearch(filterCount);
    }

    const res = await apiGet(url);
    if (res.ok) results.value = await res.json();
  } catch {}
  finally { loading.value = false; }
};

watch(() => route.query.q, (q) => doSearch(String(q || '')), { immediate: true });
onMounted(() => {
  doSearch(String(route.query.q || ''));
  fetchCategories();
  fetchTags();
});

const excerpt = (s: string) => s.length > 90 ? s.slice(0, 90) + '…' : s;
const pointsLabel = (p: number) =>
  `${new Intl.NumberFormat('ru-RU').format(p || 0)} баллов`;

const onImgError = (e: Event) => {
  (e.target as HTMLImageElement).style.display = 'none';
};
</script>

<style scoped>
.search-page {
  margin: 40px auto 60px;
  color: #f9fafb;
}
.search-page-header { margin-bottom: 8px; }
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

.search-filters {
  margin: 16px 0 24px;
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