в рна<template>
  <div class="search-page">
    <div class="search-layout">
      <!-- Sidebar filters -->
      <aside class="search-sidebar">
        <!-- Сортировка -->
        <div class="filter-section filter-section--open">
          <button class="filter-section__header" @click="toggleSection('sort')">
            <span class="filter-section__title">Сортировка</span>
            <span class="filter-section__icon" :class="{ 'filter-section__icon--rotated': openSections.sort }">▼</span>
          </button>
          <div v-show="openSections.sort" class="filter-section__content">
            <div class="sort-options">
              <button
                v-for="opt in sortOptions"
                :key="opt.value"
                class="sort-option"
                :class="{ 'sort-option--active': sortBy === opt.value }"
                @click="sortBy = opt.value; doSearch(query)"
              >
                {{ opt.label }}
              </button>
            </div>
          </div>
        </div>

        <!-- Категории -->
        <div class="filter-section filter-section--open">
          <button class="filter-section__header" @click="toggleSection('categories')">
            <span class="filter-section__title">
              Категории
              <span v-if="selectedCategories.length" class="filter-badge">{{ selectedCategories.length }}</span>
            </span>
            <span class="filter-section__icon" :class="{ 'filter-section__icon--rotated': openSections.categories }">▼</span>
          </button>
          <div v-show="openSections.categories" class="filter-section__content">
            <div class="filter-list">
              <label
                v-for="cat in visibleCategories"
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
                <span class="filter-item__check"></span>
                <span class="filter-item__name">{{ cat.name }}</span>
                <span class="filter-item__count">{{ cat.products_count || 0 }}</span>
              </label>
            </div>
            <button
              v-if="categories.length > SHOW_MORE_THRESHOLD"
              class="show-more-btn"
              @click="showAllCategories = !showAllCategories"
            >
              {{ showAllCategories ? 'Свернуть' : `Показать ещё (${categories.length - SHOW_MORE_THRESHOLD})` }}
            </button>
          </div>
        </div>

        <!-- Теги -->
        <div class="filter-section filter-section--open">
          <button class="filter-section__header" @click="toggleSection('tags')">
            <span class="filter-section__title">
              Теги
              <span v-if="selectedTags.length" class="filter-badge">{{ selectedTags.length }}</span>
            </span>
            <span class="filter-section__icon" :class="{ 'filter-section__icon--rotated': openSections.tags }">▼</span>
          </button>
          <div v-show="openSections.tags" class="filter-section__content">
            <div class="filter-list filter-list--tags">
              <label
                v-for="tag in visibleTags"
                :key="tag.id"
                class="filter-item filter-item--tag"
                :class="{ 'filter-item--active': selectedTags.includes(tag.slug) }"
                :style="{ '--tag-color': tag.color }"
              >
                <input
                  type="checkbox"
                  :value="tag.slug"
                  v-model="selectedTags"
                  @change="doSearch(query)"
                >
                <span class="filter-item__check"></span>
                <span class="filter-item__name">{{ tag.name }}</span>
              </label>
            </div>
            <button
              v-if="tags.length > SHOW_MORE_THRESHOLD"
              class="show-more-btn"
              @click="showAllTags = !showAllTags"
            >
              {{ showAllTags ? 'Свернуть' : `Показать ещё (${tags.length - SHOW_MORE_THRESHOLD})` }}
            </button>
          </div>
        </div>

        <!-- Сброс -->
        <button
          v-if="hasActiveFilters"
          class="clear-filters-btn"
          @click="clearFilters"
        >
          <span class="clear-filters-btn__icon">✕</span>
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
              <span class="search-card__price">{{ pointsLabel(product.price) }}</span>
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
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';

const { logAdvancedSearch } = useGamification();

const SHOW_MORE_THRESHOLD = 6;

const route = useRoute();
const query = ref('');
const results = ref<any[]>([]);
const loading = ref(false);
const sortBy = ref('default');
const selectedCategories = ref<string[]>([]);
const selectedTags = ref<string[]>([]);
const categories = ref<any[]>([]);
const tags = ref<any[]>([]);

const showAllCategories = ref(false);
const showAllTags = ref(false);
const openSections = ref<Record<string, boolean>>({
  sort: true,
  categories: true,
  tags: true,
});

const sortOptions = [
  { value: 'default', label: 'По умолчанию' },
  { value: 'rating_desc', label: 'По рейтингу ↓' },
  { value: 'price_asc', label: 'Сначала дешёвые ↑' },
  { value: 'price_desc', label: 'Сначала дорогие ↓' },
  { value: 'name_asc', label: 'По названию А-Я' },
];

const visibleCategories = computed(() =>
  showAllCategories.value ? categories.value : categories.value.slice(0, SHOW_MORE_THRESHOLD)
);

const visibleTags = computed(() =>
  showAllTags.value ? tags.value : tags.value.slice(0, SHOW_MORE_THRESHOLD)
);

const hasActiveFilters = computed(() =>
  sortBy.value !== 'default' ||
  selectedTags.value.length > 0 ||
  selectedCategories.value.length > 0
);

const toggleSection = (section: string) => {
  openSections.value[section] = !openSections.value[section];
};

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
  showAllCategories.value = false;
  showAllTags.value = false;
  doSearch(query.value);
};

const doSearch = async (q: string, opts: { silent?: boolean } = {}) => {
  const silent = opts.silent === true;
  query.value = q;
  if (!q.trim()) { results.value = []; return; }
  if (!silent) loading.value = true;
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

useAutoRefresh(
  ({ silent }) => {
    doSearch(String(route.query.q || query.value), { silent });
    fetchCategories();
    fetchTags();
  },
  RefreshPresets.search
);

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
  gap: 32px;
}

/* ========== SIDEBAR ========== */
.search-sidebar {
  width: 260px;
  flex-shrink: 0;
  position: relative;
  z-index: 1;
  background: transparent;
}

.search-layout {
  background: transparent;
}

.search-page {
  background: transparent;
}

:deep(main) {
  background: transparent;
}

/* Filter sections (accordions) */
.filter-section {
  margin-bottom: 12px;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 14px;
  overflow: hidden;
}

.filter-section__header {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 14px;
  background: transparent;
  border: none;
  cursor: pointer;
  transition: background 0.15s;
}

.filter-section__header:hover {
  background: rgba(255, 255, 255, 0.04);
}

.filter-section__title {
  font-size: 13px;
  font-weight: 600;
  color: #e5e7eb;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  display: flex;
  align-items: center;
  gap: 8px;
}

.filter-section__icon {
  font-size: 10px;
  color: #6b7280;
  transition: transform 0.2s;
}

.filter-section__icon--rotated {
  transform: rotate(180deg);
}

.filter-section__content {
  padding: 0 14px 14px;
}

/* Sort options */
.sort-options {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.sort-option {
  padding: 8px 10px;
  background: transparent;
  border: 1px solid transparent;
  border-radius: 8px;
  color: #9ca3af;
  font-size: 13px;
  text-align: left;
  cursor: pointer;
  transition: all 0.15s;
}

.sort-option:hover {
  background: rgba(255, 255, 255, 0.05);
  color: #e5e7eb;
}

.sort-option--active {
  background: rgba(79, 70, 229, 0.15);
  border-color: rgba(79, 70, 229, 0.3);
  color: #a5b4fc;
  font-weight: 600;
}

/* Filter list */
.filter-list {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.filter-list--tags {
  gap: 4px;
}

.filter-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 7px 9px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s;
  font-size: 13px;
  color: #9ca3af;
  position: relative;
}

.filter-item:hover {
  background: rgba(255, 255, 255, 0.05);
}

.filter-item--active {
  color: #f9fafb;
  background: rgba(79, 70, 229, 0.12);
}

.filter-item--tag {
  padding: 6px 10px;
}

.filter-item input[type="checkbox"] {
  display: none;
}

.filter-item__check {
  width: 17px;
  height: 17px;
  border: 2px solid rgba(255, 255, 255, 0.2);
  border-radius: 4px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s;
}

.filter-item--active .filter-item__check {
  background: var(--tag-color, #4f46e5);
  border-color: var(--tag-color, #4f46e5);
}

.filter-item--active .filter-item__check::after {
  content: '✓';
  color: #fff;
  font-size: 11px;
  font-weight: 700;
}

.filter-item__name {
  flex: 1;
}

.filter-item__count {
  font-size: 11px;
  color: #4b5563;
  background: rgba(0, 0, 0, 0.3);
  padding: 1px 6px;
  border-radius: 999px;
}

/* Show more button */
.show-more-btn {
  width: 100%;
  margin-top: 8px;
  padding: 7px;
  background: rgba(79, 70, 229, 0.1);
  border: 1px dashed rgba(79, 70, 229, 0.3);
  border-radius: 8px;
  color: #818cf8;
  font-size: 12px;
  cursor: pointer;
  transition: all 0.15s;
}

.show-more-btn:hover {
  background: rgba(79, 70, 229, 0.18);
  border-color: rgba(79, 70, 229, 0.5);
}

/* Clear filters button */
.clear-filters-btn {
  width: 100%;
  margin-top: 16px;
  padding: 10px 14px;
  background: rgba(239, 68, 68, 0.12);
  border: 1px solid rgba(239, 68, 68, 0.25);
  border-radius: 10px;
  color: #fca5a5;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: all 0.15s;
}

.clear-filters-btn:hover {
  background: rgba(239, 68, 68, 0.2);
  border-color: rgba(239, 68, 68, 0.4);
}

.clear-filters-btn__icon {
  font-size: 14px;
}

/* Badge */
.filter-badge {
  background: #4f46e5;
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 999px;
}

/* ========== MAIN CONTENT ========== */
.search-main {
  flex: 1;
  min-width: 0;
}

.search-page-header {
  margin-bottom: 8px;
}

.search-page-header h1 {
  font-size: 26px;
  font-family: var(--font-display);
  margin-bottom: 4px;
}

.search-query {
  color: #9ca3af;
  font-size: 14px;
}

.search-loading,
.search-empty {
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

/* Grid */
.search-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 20px;
}

.search-card {
  background: #141414;
  border: 1px solid rgba(255, 255, 255, 0.10);
  border-radius: 16px;
  overflow: hidden;
  text-decoration: none;
  transition: transform 0.2s, box-shadow 0.2s;
  display: block;
}

.search-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
  border-color: rgba(255, 255, 255, 0.18);
}

.search-card__media img {
  width: 100%;
  height: 130px;
  object-fit: cover;
  display: block;
}

.search-card__body {
  padding: 12px 14px 14px;
}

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

.search-card__price {
  display: inline-block;
  background: rgba(251, 191, 36, 0.12);
  color: #fbbf24;
  border: 1px solid rgba(251, 191, 36, 0.25);
  border-radius: 999px;
  padding: 2px 10px;
  font-size: 12px;
  font-weight: 700;
}

/* Mobile */
@media (max-width: 900px) {
  .search-layout {
    flex-direction: column;
  }
  .search-sidebar {
    width: 100%;
  }
  .filter-section__content {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 16px;
  }
  .show-more-btn {
    grid-column: 1 / -1;
  }
}

@media (max-width: 640px) {
  .search-grid {
    grid-template-columns: 1fr;
  }
}
</style>