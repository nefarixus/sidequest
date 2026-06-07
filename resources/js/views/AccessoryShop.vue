<template>
  <div class="accessory-shop">
    <header class="shop-header">
      <h1>Магазин аксессуаров</h1>
      <div class="points-balance">
        <span class="points-icon">D</span>
        <span>{{ userPoints }}</span>
      </div>
    </header>

    <div class="category-tabs">
      <button
        v-for="cat in categories"
        :key="cat.key"
        :class="['tab', { active: activeCategory === cat.key }]"
        @click="activeCategory = cat.key"
      >
        {{ cat.label }}
      </button>
    </div>

    <div v-if="loading" class="loading-message">Загрузка...</div>

    <div v-else class="accessories-grid">
      <div
        v-for="acc in filteredAccessories"
        :key="acc.id"
        :class="['accessory-card', acc.type, { rare: acc.is_rare }]"
      >
        <div class="accessory-image">
          <img :src="acc.image_url || '/img/accessories/placeholder.svg'" :alt="acc.name" />
          <div v-if="acc.is_rare" class="rare-badge">RARE</div>
        </div>

        <div class="accessory-info">
          <h3>{{ acc.name }}</h3>
          <p class="description">{{ acc.description }}</p>

          <div class="accessory-meta">
            <span v-if="acc.is_owned" class="owned-badge">Куплено</span>
            <span v-if="acc.is_equipped" class="equipped-badge">Активировано</span>
          </div>

          <div class="action-buttons">
            <template v-if="!acc.is_owned">
              <button
                :disabled="userPoints < acc.price"
                @click="purchaseAccessory(acc)"
                class="buy-btn"
              >
                <span class="price">{{ acc.price }}</span>
                <span class="currency">D</span>
              </button>
            </template>
            <template v-else>
              <button
                v-if="!acc.is_equipped"
                @click="equipAccessory(acc)"
                class="equip-btn"
              >
                Активировать
              </button>
              <button v-else class="equipped-btn" disabled>
                Активировано
              </button>
            </template>
          </div>
        </div>
      </div>
    </div>

    <div v-if="!loading && filteredAccessories.length === 0" class="empty-message">
      В этой категории пока нет аксессуаров
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';

const { isLoggedIn, user } = useAuth();
const toast = useToast();

const userPoints = ref(0);
const activeCategory = ref('all');
const loading = ref(true);

const categories = [
  { key: 'all', label: 'Все' },
  { key: 'frame', label: 'Рамки' },
  { key: 'title', label: 'Звания' },
  { key: 'avatar_overlay', label: 'Оверлеи' },
  { key: 'icon', label: 'Иконки' },
  { key: 'effect', label: 'Эффекты' },
];

const accessories = ref<any[]>([]);

const filteredAccessories = computed(() => {
  if (activeCategory.value === 'all') return accessories.value;
  return accessories.value.filter((a) => a.type === activeCategory.value);
});

const fetchAccessories = async () => {
  try {
    const res = await apiGet('/api/accessories');
    if (!res.ok) {
      throw new Error('Ошибка загрузки аксессуаров');
    }
    const data = await res.json();
    accessories.value = data.accessories || [];
  } catch (error: any) {
    if (error.name === 'AbortError') return; // игнорируем AbortError
    console.error('Ошибка загрузки аксессуаров:', error);
    toast.error('Не удалось загрузить магазин');
  }
};

const fetchProfile = async () => {
  try {
    const res = await apiGet('/api/accessories/profile');
    if (!res.ok) {
      throw new Error('Ошибка загрузки профиля');
    }
    const data = await res.json();
    userPoints.value = data.points || 0;
  } catch (error: any) {
    if (error.name === 'AbortError') return;
    console.error('Ошибка загрузки профиля:', error);
  }
};

const purchaseAccessory = async (acc: any) => {
  try {
    const res = await apiPost(`/api/accessories/${acc.id}/purchase`, {});
    const data = await res.json();
    
    if (res.ok) {
      toast.success(data.message || 'Аксессуар приобретён');
      await Promise.all([fetchAccessories(), fetchProfile()]);
    } else {
      toast.error(data.message || 'Ошибка покупки');
    }
  } catch (error: any) {
    const msg = error.response?.data?.message || 'Ошибка покупки';
    toast.error(msg);
  }
};

const equipAccessory = async (acc: any) => {
  try {
    const res = await apiPost(`/api/accessories/${acc.id}/equip`, {});
    const data = await res.json();
    
    if (res.ok) {
      toast.success(data.message || 'Аксессуар активирован');
      await fetchAccessories();
    } else {
      toast.error(data.message || 'Ошибка активации');
    }
  } catch (error: any) {
    toast.error(error.response?.data?.message || 'Ошибка активации');
  }
};

onMounted(() => {
  fetchAccessories().then(() => {
    fetchProfile().then(() => {
      loading.value = false;
    });
  });
});
</script>

<style scoped>
.accessory-shop {
  max-width: 1200px;
  margin: 0 auto;
  padding: 2rem;
}

.shop-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.points-balance {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1.25rem;
  font-weight: bold;
  color: #ffd700;
}

.category-tabs {
  display: flex;
  gap: 0.5rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.tab {
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 8px;
  background: #2a2a2a;
  color: #fff;
  cursor: pointer;
  transition: all 0.2s;
}

.tab:hover {
  background: #3a3a3a;
}

.tab.active {
  background: #7c3aed;
}

.accessories-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1.5rem;
}

.accessory-card {
  background: #1e1e1e;
  border-radius: 12px;
  overflow: hidden;
  transition: transform 0.2s;
}

.accessory-card:hover {
  transform: translateY(-4px);
}

.accessory-card.rare {
  border: 2px solid #ffd700;
}

.accessory-image {
  position: relative;
  aspect-ratio: 1;
  background: #2a2a2a;
}

.accessory-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.rare-badge {
  position: absolute;
  top: 0.5rem;
  right: 0.5rem;
  background: #ffd700;
  color: #000;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
  font-weight: bold;
  font-size: 0.75rem;
}

.accessory-info {
  padding: 1.25rem;
}

.accessory-info h3 {
  margin: 0 0 0.5rem;
  color: #fff;
}

.description {
  color: #888;
  font-size: 0.875rem;
  margin: 0 0 1rem;
}

.accessory-meta {
  display: flex;
  gap: 0.5rem;
  margin-bottom: 1rem;
}

.owned-badge,
.equipped-badge {
  font-size: 0.75rem;
  padding: 0.25rem 0.75rem;
  border-radius: 4px;
}

.owned-badge {
  background: #059669;
  color: #fff;
}

.equipped-badge {
  background: #7c3aed;
  color: #fff;
}

.action-buttons {
  display: flex;
  gap: 0.5rem;
}

.buy-btn,
.equip-btn,
.equipped-btn {
  flex: 1;
  padding: 0.75rem;
  border: none;
  border-radius: 8px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s;
}

.buy-btn {
  background: #7c3aed;
  color: #fff;
}

.buy-btn:hover:not(:disabled) {
  background: #6d28d9;
}

.buy-btn:disabled {
  background: #3a3a3a;
  color: #666;
  cursor: not-allowed;
}

.equip-btn {
  background: #059669;
  color: #fff;
}

.equip-btn:hover {
  background: #047857;
}

.equipped-btn {
  background: #2a2a2a;
  color: #666;
  cursor: default;
}
</style>
