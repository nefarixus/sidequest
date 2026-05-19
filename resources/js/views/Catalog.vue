<template>
  <main class="catalog-page">
    <div v-if="loading" style="text-align:center; padding:48px 0; color:#9ca3af;">Загрузка...</div>

    <div class="catalog-layout" v-else>
      <!-- Sidebar filters -->
      <aside class="catalog-sidebar">
        <div class="sidebar-section">
          <h3 class="sidebar-title">Сортировка</h3>
          <select v-model="sortBy" @change="fetchProducts" class="sidebar-select">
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
                @change="fetchProducts"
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
                @change="fetchProducts"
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
      <div class="catalog-main">
        <div class="catalog-header">
          <h1>Каталог игр</h1>
          <p class="catalog-count">{{ products.length }} приложений</p>
        </div>

        <div v-if="products.length === 0" class="catalog-empty">
          <p>Нет доступных приложений по выбранным фильтрам.</p>
          <button v-if="hasActiveFilters" class="clear-btn" @click="clearFilters">Сбросить фильтры</button>
        </div>

        <div v-else class="catalog-grid">
          <RouterLink
            v-for="p in products"
            :key="p.id"
            :to="`/product/${p.id}`"
            class="catalog-card"
          >
            <div class="catalog-card__media">
              <img :src="imgSrc(p.img)" :alt="p.name" @error="onImgError" loading="lazy">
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
      </div>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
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
const selectedTags = ref<string[]>([]);
const selectedCategories = ref<string[]>([]);

const hasActiveFilters = computed(() =>
  sortBy.value !== 'default' ||
  selectedTags.value.length > 0 ||
  selectedCategories.value.length > 0
);

const fetchProducts = async () => {
  try {
    let url = '/api/products?';
    const params = [];
    
    if (sortBy.value !== 'default') {
      params.push(`sort=${encodeURIComponent(sortBy.value)}`);
    }
    if (selectedTags.value.length > 0) {
      params.push(`tags=${encodeURIComponent(selectedTags.value.join(','))}`);
    }
    if (selectedCategories.value.length > 0) {
      params.push(`categories=${encodeURIComponent(selectedCategories.value.join(','))}`);
    }
    
    if (params.length > 0) {
      url += params.join('&');
    }

    // Gamification: count active filters
    let filterCount = 0;
    if (sortBy.value !== 'default') filterCount += 1;
    filterCount += selectedTags.value.length;
    filterCount += selectedCategories.value.length;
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

const clearFilters = () => {
  sortBy.value = 'default';
  selectedTags.value = [];
  selectedCategories.value = [];
  fetchProducts();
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

.catalog-layout {
  display: flex;
  gap: 28px;
}

/* Sidebar */
.catalog-sidebar {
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
.catalog-main {
  flex: 1;
  min-width: 0;
}

.catalog-header {
  margin-bottom: 20px;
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

.catalog-empty {
  text-align: center;
  color: #9ca3af;
  padding: 48px 0;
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

.catalog-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 14px;
}

.catalog-card {
  background: #141414;
  border: 1px solid rgba(255, 255, 255, 0.10);
  border-radius: 14px;
  overflow: hidden;
  text-decoration: none;
  transition: transform 0.2s, box-shadow 0.2s;
  display: flex;
  flex-direction: row;
  min-height: 100px;
}

.catalog-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5);
  border-color: rgba(255, 255, 255, 0.16);
}

.catalog-card__media {
  width: 100px;
  min-width: 100px;
  height: 100px;
  overflow: hidden;
  flex-shrink: 0;
}

.catalog-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.catalog-card__body {
  padding: 10px 14px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  min-width: 0;
  flex: 1;
}

.catalog-card__title {
  font-size: 15px;
  font-weight: 600;
  color: #f9fafb;
  margin-bottom: 6px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.catalog-card__price {
  display: inline-block;
  background: rgba(251, 191, 36, 0.12);
  color: #fbbf24;
  border: 1px solid rgba(251, 191, 36, 0.25);
  border-radius: 999px;
  padding: 2px 10px;
  font-size: 12px;
  font-weight: 700;
  width: fit-content;
}

.catalog-card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 6px;
}

.catalog-card__tag {
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 10px;
  font-weight: 600;
  color: white;
  animation: blinkShadow 2s infinite alternate;
}

@keyframes blinkShadow {
  0% {
    box-shadow: 0 0 4px 1px var(--tag-color);
  }
  100% {
    box-shadow: 0 0 10px 3px var(--tag-color);
  }
}

/* Mobile */
@media (max-width: 900px) {
  .catalog-layout {
    flex-direction: column;
  }
  .catalog-sidebar {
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

@media (max-width: 640px) {
  .catalog-grid {
    grid-template-columns: 1fr;
  }
  .catalog-card__media {
    width: 80px;
    min-width: 80px;
    height: 80px;
  }
}
</style>