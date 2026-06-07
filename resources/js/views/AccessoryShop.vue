<template>
  <div class="accessory-shop">
    <header class="shop-header">
      <h1>Магазин аксессуаров</h1>
      <div class="points-balance">
        <span class="points-icon">D</span>
        <span>{{ formatPoints(userPoints) }}</span>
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

    <div v-else-if="accessories.length === 0" class="empty-message">
      В магазине пока нет аксессуаров
    </div>

    <div v-else class="accessories-grid">
      <div
        v-for="acc in filteredAccessories"
        :key="acc.id"
        :class="['accessory-card', acc.type, { rare: acc.is_rare }]"
      >
        <div class="accessory-image">
          <img :src="getAccessoryImage(acc)" :alt="acc.name" />
          <div v-if="acc.is_rare" class="rare-badge">RARE</div>
        </div>

        <div class="accessory-info">
          <h3>{{ acc.name }}</h3>
          <p v-if="acc.description" class="description">{{ acc.description }}</p>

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
                <span class="price">{{ formatPoints(acc.price) }}</span>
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
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import { imgSrc } from '../utils/images';

const { isLoggedIn, userLogin, userEmail } = useAuth();
const toast = useToast();

const userPoints = ref(0);
const activeCategory = ref('all');
const loading = ref(true);
const loadError = ref(false);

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

const formatPoints = (p: number) =>
  new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(p || 0);

const getAccessoryImage = (acc: any) => {
  if (acc.image_url) {
    return imgSrc(acc.image_url);
  }
  // Заглушка в зависимости от типа
  const placeholders: Record<string, string> = {
    'frame': '/placeholder-frame.svg',
    'title': '/placeholder-title.svg',
    'avatar_overlay': '/placeholder-overlay.svg',
    'icon': '/placeholder-icon.svg',
    'effect': '/placeholder-effect.svg',
  };
  return placeholders[acc.type] || '/placeholder.svg';
};

const fetchAccessories = async () => {
  try {
    const res = await apiGet('/api/accessories');
    if (!res.ok) {
      throw new Error('Ошибка загрузки аксессуаров');
    }
    const data = await res.json();
    accessories.value = data.accessories || [];
  } catch (error: any) {
    if (error.name === 'AbortError') return;
    console.error('Ошибка загрузки аксессуаров:', error);
    loadError.value = true;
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

onMounted(async () => {
  await Promise.all([fetchAccessories(), fetchProfile()]);
  loading.value = false;
});
</script>

<style scoped>
.accessory-shop {
  max-width: 1200px;
  margin: 0 auto;
  padding: 32px 24px;
}

.shop-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 32px;
  padding: 24px;
  background: rgba(27, 27, 27, 0.8);
  border-radius: 24px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

.shop-header h1 {
  margin: 0;
  font-size: 28px;
  font-weight: 700;
  color: #fff;
  font-family: var(--font-display);
}

.points-balance {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 24px;
  background: linear-gradient(135deg, rgba(124, 58, 237, 0.3), rgba(109, 40, 217, 0.3));
  border: 1px solid rgba(124, 58, 237, 0.5);
  border-radius: 999px;
  box-shadow: 0 4px 16px rgba(124, 58, 237, 0.3);
}

.points-icon {
  width: 32px;
  height: 32px;
  background: linear-gradient(135deg, #fbbf24, #f59e0b);
  color: #000;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 16px;
}

.points-balance span:last-child {
  font-size: 20px;
  font-weight: 700;
  color: #fbbf24;
  font-family: var(--font-ui);
}

.category-tabs {
  display: flex;
  gap: 10px;
  margin-bottom: 32px;
  flex-wrap: wrap;
}

.tab {
  padding: 10px 20px;
  border: 1px solid rgba(255, 255, 255, 0.15);
  border-radius: 999px;
  background: rgba(42, 42, 42, 0.6);
  color: #d1d5db;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 14px;
  font-weight: 600;
  font-family: var(--font-ui);
}

.tab:hover {
  background: rgba(60, 60, 60, 0.8);
  border-color: rgba(255, 255, 255, 0.25);
  color: #fff;
}

.tab.active {
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
  border-color: #7c3aed;
  color: #fff;
}

.loading-message {
  text-align: center;
  padding: 60px 20px;
  color: #9ca3af;
  font-size: 16px;
  font-family: var(--font-ui);
}

.empty-message {
  text-align: center;
  padding: 80px 20px;
  color: #9ca3af;
  font-size: 16px;
  font-family: var(--font-ui);
  background: rgba(0, 0, 0, 0.2);
  border-radius: 16px;
  border: 1px dashed rgba(255, 255, 255, 0.15);
}

.accessories-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 24px;
}

.accessory-card {
  background: rgba(30, 30, 30, 0.8);
  border-radius: 16px;
  overflow: hidden;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.accessory-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.5);
  border-color: rgba(124, 58, 237, 0.5);
}

.accessory-card.rare {
  border: 2px solid #fbbf24;
  box-shadow: 0 0 20px rgba(251, 191, 36, 0.2);
}

.accessory-image {
  position: relative;
  aspect-ratio: 1;
  background: linear-gradient(135deg, #2a2a2a, #1e1e1e);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.accessory-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s ease;
}

.accessory-card:hover .accessory-image img {
  transform: scale(1.05);
}

.rare-badge {
  position: absolute;
  top: 12px;
  right: 12px;
  background: linear-gradient(135deg, #fbbf24, #f59e0b);
  color: #000;
  padding: 6px 12px;
  border-radius: 6px;
  font-weight: 800;
  font-size: 11px;
  letter-spacing: 0.5px;
  box-shadow: 0 4px 12px rgba(251, 191, 36, 0.4);
  z-index: 1;
}

.accessory-info {
  padding: 20px;
}

.accessory-info h3 {
  margin: 0 0 8px;
  color: #fff;
  font-size: 18px;
  font-weight: 600;
  font-family: var(--font-display);
}

.description {
  color: #9ca3af;
  font-size: 13px;
  margin: 0 0 16px;
  line-height: 1.5;
  font-family: var(--font-ui);
}

.accessory-meta {
  display: flex;
  gap: 8px;
  margin-bottom: 16px;
  flex-wrap: wrap;
}

.owned-badge,
.equipped-badge {
  font-size: 11px;
  padding: 4px 10px;
  border-radius: 6px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  font-family: var(--font-ui);
}

.owned-badge {
  background: rgba(5, 150, 105, 0.2);
  color: #34d399;
  border: 1px solid rgba(5, 150, 105, 0.4);
}

.equipped-badge {
  background: rgba(124, 58, 237, 0.2);
  color: #a78bfa;
  border: 1px solid rgba(124, 58, 237, 0.4);
}

.action-buttons {
  display: flex;
  gap: 10px;
}

.buy-btn,
.equip-btn,
.equipped-btn {
  flex: 1;
  padding: 12px 20px;
  border: none;
  border-radius: 10px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 14px;
  font-family: var(--font-ui);
}

.buy-btn {
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.buy-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
  box-shadow: 0 4px 16px rgba(124, 58, 237, 0.4);
  transform: translateY(-1px);
}

.buy-btn:disabled {
  background: #3a3a3a;
  color: #6b7280;
  cursor: not-allowed;
  opacity: 0.6;
}

.buy-btn .price {
  font-size: 16px;
  font-weight: 700;
}

.buy-btn .currency {
  font-size: 12px;
  opacity: 0.8;
}

.equip-btn {
  background: linear-gradient(135deg, #059669, #047857);
  color: #fff;
}

.equip-btn:hover {
  background: linear-gradient(135deg, #10b981, #059669);
  box-shadow: 0 4px 16px rgba(5, 150, 105, 0.4);
  transform: translateY(-1px);
}

.equipped-btn {
  background: #2a2a2a;
  color: #6b7280;
  cursor: default;
  border: 1px solid rgba(255, 255, 255, 0.1);
}
</style>
