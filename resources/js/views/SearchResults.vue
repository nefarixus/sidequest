<template>
  <div class="search-page">
    <div class="search-layout">
      <!-- Sidebar filters -->
      <aside class="search-sidebar">
        <div class="sidebar-section">
          <h3 class="sidebar-title">Сортировка</h3>
          <select v-model="sortBy" @change="doSearch(query)" class="sidebar-select">
            <option value="default">По умолчанию</option>
            <option value="rating_desc">По рейтингу</option>
            <option value="price_asc">Сначала дешёвые</option>
            <option value="price_desc">Сначала дорогие</option>
            <option value="name_asc">По названию</option>
          </select>
        </div>

        <div class="sidebar-section">
          <h3 class="sidebar-title">
            Категории
            <span v-if="selectedCategories.length > 0" class="filter-badge">{{ selectedCategories.length }}</span>
          </h3>
          <div class="filter-list">
            <label
              v-for="cat in categories"
              :key="cat.id"
              class="filter-item"
              :class="{ 'filter-item--active': selectedCategories.includes(cat.slug) }"
            >
              <input
                type="checkbox"
                :value="cat.slug"
                v-model="selectedCategories"
                @change="doSearch(query)"
              >
              <span class="filter-check"></span>
              <span class="filter-name">{{ cat.name }}</span>
              <span class="filter-count">{{ cat.products_count || 0 }}</span>
            </label>
          </div>
        </div>

        <div class="sidebar-section">
          <h3 class="sidebar-title">
            Теги
            <span v-if="selectedTags.length > 0" class="filter-badge">{{ selectedTags.length }}</span>
          </h3>
          <div class="filter-list">
            <label
              v-for="tag in tags"
              :key="tag.id"
              class="filter-item"
              :class="{ 'filter-item--active': selectedTags.includes(tag.slug) }"
            >
              <input
                type="checkbox"
                :value="tag.slug"
                v-model="selectedTags"
                @change="doSearch(query)"
              >
              <span class="filter-check" :style="{ '--tag-color': tag.color }"></span>
              <span class="filter-name">{{ tag.name }}</span>
            </label>
          </div>
        </div>

        <button
          v-if="hasActiveFilters"
          class="sidebar-clear"
          @click="clearFilters"
        >
          Сбросить фильтры
        </button>
      </aside>

      <!-- Main content -->
      <div class="search-main">
        <div class="search-page-header">
          <h1>Результаты поиска</h1>
          <p v-if="query" class="search-query">«{{ query }}» — {{ results.length }} результатов</p>
        </div>

        <div v-if="loading" class="search-loading">Поиск...</div>

        <div v-else-if="results.length === 0 && query" class="search-empty">
          <p>По запросу «{{ query }}» ничего не найдено.</p>
          <button v-if="hasActiveFilters" class="clear-btn" @click="clearFilters">Сбросить фильтры</button>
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
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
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
const selectedCategories = ref<string[]>([]);
const selectedTags = ref<string[]>([]);
const categories = ref<any[]>([]);
const tags = ref<any[]>([]);

const hasActiveFilters = computed(() =>
  sortBy.value !== 'default' ||
  selectedTags.value.length > 0 ||
  selectedCategories.value.length > 0
);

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

const clearFilters = () => {
  sortBy.value = 'default';
  selectedTags.value = [];
  selectedCategories.value = [];
  doSearch(query.value);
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
    if (selectedCategories.value.length > 0) {
      params.push(`categories=${encodeURIComponent(selectedCategories.value.join(','))}`);
    }
    if (selectedTags.value.length > 0) {
      params.push(`tags=${encodeURIComponent(selectedTags.value.join(','))}`);
    }

    if (params.length > 0) {
      url += '&' + params.join('&');
    }

    // Gamification: count active filters
    let filterCount = 0;
    if (q.trim()) filterCount += 1;
    if (sortBy.value !== 'default') filterCount += 1;
    filterCount += selectedCategories.value.length;
    filterCount += selectedTags.value.length;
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

.search-layout {
  display: flex;
  gap: 28px;
}

/* Sidebar */
.search-sidebar {
  width: 240px;
  flex-shrink: 0;
  position: sticky;
  top: 20px;
  align-self: flex-start;
}

.sidebar-section {
  margin-bottom: 24px;
}

.sidebar-title {
  font-size: 13px;
  font-weight: 600;
  color: #e5e7eb;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  margin-bottom: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.filter-badge {
  background: #4f46e5;
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 999px;
}

.sidebar-select {
  width: 100%;
  background: #141414;
  color: #e5e7eb;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 10px;
  padding: 8px 10px;
  font-size: 13px;
  cursor: pointer;
}

.sidebar-select:focus {
  outline: none;
  border-color: rgba(79, 70, 229, 0.6);
}

.filter-list {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.filter-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 8px;
  border-radius: 8px;
  cursor: pointer;
  transition: background 0.15s;
  font-size: 13px;
  color: #9ca3af;
}

.filter-item:hover {
  background: rgba(255, 255, 255, 0.05);
}

.filter-item--active {
  color: #f9fafb;
  background: rgba(79, 70, 229, 0.12);
}

.filter-item input[type="checkbox"] {
  display: none;
}

.filter-check {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.25);
  border-radius: 4px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s;
}

.filter-item--active .filter-check {
  background: var(--tag-color, #4f46e5);
  border-color: var(--tag-color, #4f46e5);
}

.filter-item--active .filter-check::after {
  content: '✓';
  color: #fff;
  font-size: 10px;
  font-weight: 700;
}

.filter-name {
  flex: 1;
}

.filter-count {
  font-size: 11px;
  color: #6b7280;
}

.sidebar-clear {
  width: 100%;
  padding: 8px;
  background: transparent;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 10px;
  color: #9ca3af;
  font-size: 12px;
  cursor: pointer;
  transition: all 0.15s;
}

.sidebar-clear:hover {
  background: rgba(255, 255, 255, 0.05);
  color: #f9fafb;
}

/* Main content */
.search-main {
  flex: 1;
  min-width: 0;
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

.clear-btn {
  margin-top: 12px;
  padding: 8px 20px;
  background: rgba(79, 70, 229, 0.15);
  border: 1px solid rgba(79, 70, 229, 0.3);
  border-radius: 999px;
  color: #818cf8;
  font-size: 13px;
  cursor: pointer;
  transition: all 0.15s;
}

.clear-btn:hover {
  background: rgba(79, 70, 229, 0.25);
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

/* Mobile */
@media (max-width: 900px) {
  .search-layout {
    flex-direction: column;
  }
  .search-sidebar {
    width: 100%;
    position: static;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
  }
  .sidebar-section {
    margin-bottom: 0;
  }
  .sidebar-clear {
    grid-column: 1 / -1;
  }
}
</style>