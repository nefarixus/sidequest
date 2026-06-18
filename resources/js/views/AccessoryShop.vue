<template>
  <div class="accessory-shop">
    <header class="shop-header">
      <h1>Магазин аксессуаров</h1>
      <div class="points-balance">
        <span class="points-icon">D</span>
        <span>{{ pointsLoading ? '...' : formatPoints(userPoints) }}</span>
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
        <div v-if="acc.type !== 'title'" class="accessory-image">
          <img :src="getAccessoryImage(acc)" :alt="acc.name" />
          <div v-if="acc.is_rare" class="rare-badge">RARE</div>
        </div>

        <div class="accessory-info">
          <h3>{{ acc.name || 'Без названия' }}</h3>
          <p v-if="acc.description && acc.type !== 'title'" class="description">{{ acc.description }}</p>

          <div class="accessory-meta">
            <span v-if="acc.is_equipped" class="equipped-badge">Активировано</span>
            <span v-else-if="acc.is_owned" class="owned-badge">Куплено</span>
          </div>

          <div class="action-buttons">
            <button v-if="!acc.is_owned && acc.price > 0" @click="purchaseAccessory(acc)" :disabled="userPoints < acc.price" class="buy-btn">
              <span class="price">{{ formatPoints(acc.price) }}</span>
              <span class="currency">D</span>
            </button>
            <button v-else-if="!acc.is_owned && acc.price === 0" @click="purchaseAccessory(acc)" class="buy-btn free">
              Получить
            </button>
            <button v-else-if="acc.is_owned && !acc.is_equipped" @click="equipAccessory(acc)" class="equip-btn">
              Активировать
            </button>
            <button v-else class="owned-btn" disabled>
              Приобретено
            </button>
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
import { ACCESSORY_TYPE_OPTIONS, filterAccessoriesByCategory } from '../constants/accessoryTypes';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';

const { isLoggedIn } = useAuth();
const toast = useToast();

const userPoints = ref(0);
const activeCategory = ref('title');
const loading = ref(true);
const loadError = ref(false);
const pointsLoading = ref(false);

const categories = ACCESSORY_TYPE_OPTIONS.map((o) => ({ key: o.value, label: o.tabLabel }));

const accessories = ref<any[]>([]);

const filteredAccessories = computed(() =>
  filterAccessoriesByCategory(accessories.value, activeCategory.value)
);

const formatPoints = (p: number) =>
  new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(p || 0);

const getAccessoryImage = (acc: any) => {
  // Если есть загруженное изображение — показываем его
  if (acc.image_url) {
    return imgSrc(acc.image_url);
  }
  // Иначе SVG-заглушка с буквами
  const colors: Record<string, string> = {
    'frame': '4f46e5',
    'title': '7c3aed',
    'avatar_overlay': '059669',
    'icon': 'd97706',
    'effect': 'ec4899',
  };
  const color = colors[acc.type] || '6b7280';
  const name = acc.name || 'ACC';
  const text = name.length >= 2 ? name.slice(0, 2).toUpperCase() : name.toUpperCase();
  return `data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300' viewBox='0 0 300 300'%3E%3Crect width='300' height='300' fill='%231e1e1e'/%3E%3Crect width='300' height='300' fill='%23${color}' opacity='0.2'/%3E%3Ctext x='50%25' y='48%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial, sans-serif' font-size='72' font-weight='bold' fill='%23${color}'%3E${text}%3C/text%3E%3Ctext x='50%25' y='62%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial, sans-serif' font-size='14' fill='%239ca3af'%3E${name}%3C/text%3E%3C/svg%3E`;
};

const fetchAccessories = async () => {
  console.log('[AccessoryShop] fetchAccessories started');
  try {
    const res = await apiGet('/api/accessories');
    console.log('[AccessoryShop] fetchAccessories response status:', res.status);
    if (!res.ok) {
      throw new Error('Ошибка загрузки аксессуаров: ' + res.status);
    }
    const data = await res.json();
    accessories.value = data.accessories || [];
    console.log('[AccessoryShop] Accessories loaded:', accessories.value.length, accessories.value);
  } catch (error: any) {
    if (error.name === 'AbortError') {
      console.error('[AccessoryShop] Request aborted (timeout)');
      return;
    }
    console.error('[AccessoryShop] Error loading accessories:', error);
    loadError.value = true;
  }
};

const fetchProfile = async () => {
  console.log('[AccessoryShop] fetchProfile started, isLoggedIn:', isLoggedIn.value);
  if (!isLoggedIn.value) {
    userPoints.value = 0;
    pointsLoading.value = false;
    console.log('[AccessoryShop] Not logged in, skipping profile fetch');
    return;
  }
  
  pointsLoading.value = true;
  try {
    const res = await apiGet('/api/accessories/profile');
    console.log('[AccessoryShop] fetchProfile response status:', res.status);
    if (!res.ok) {
      console.warn('Не удалось загрузить профиль:', res.status);
      userPoints.value = 0;
      return;
    }
    const data = await res.json();
    userPoints.value = data.points || 0;
    console.log('[AccessoryShop] User points:', userPoints.value);
  } catch (error: any) {
    if (error.name === 'AbortError') {
      console.error('[AccessoryShop] Profile request aborted (timeout)');
      return;
    }
    console.error('[AccessoryShop] Error loading profile:', error);
    userPoints.value = 0;
  } finally {
    pointsLoading.value = false;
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
  await fetchAccessories();
  await fetchProfile();
  loading.value = false;
});

useAutoRefresh(async () => {
  await fetchAccessories();
  await fetchProfile();
}, { ...RefreshPresets.user, enabled: isLoggedIn });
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
  margin-bottom: 24px;
  padding: 18px;
  background: linear-gradient(135deg, rgba(27, 27, 27, 0.9), rgba(35, 35, 35, 0.9));
  border-radius: 16px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
}

.shop-header h1 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
  color: #fff;
  font-family: var(--font-display);
}

.points-balance {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 18px;
  background: linear-gradient(135deg, rgba(124, 58, 237, 0.4), rgba(109, 40, 217, 0.4));
  border: 1px solid rgba(124, 58, 237, 0.6);
  border-radius: 999px;
  box-shadow: 0 4px 20px rgba(124, 58, 237, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.points-icon {
  width: 28px;
  height: 28px;
  background: linear-gradient(135deg, #fbbf24, #f59e0b);
  color: #000;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 14px;
  box-shadow: 0 2px 8px rgba(251, 191, 36, 0.5);
}

.points-balance span:last-child {
  font-size: 18px;
  font-weight: 700;
  color: #fbbf24;
  font-family: var(--font-ui);
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.category-tabs {
  display: flex;
  gap: 8px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.tab {
  padding: 8px 16px;
  border: 1px solid rgba(255, 255, 255, 0.15);
  border-radius: 999px;
  background: rgba(42, 42, 42, 0.7);
  color: #d1d5db;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 13px;
  font-weight: 600;
  font-family: var(--font-ui);
}

.tab:hover {
  background: rgba(60, 60, 60, 0.9);
  border-color: rgba(255, 255, 255, 0.3);
  color: #fff;
}

.tab.active {
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
  border-color: #8b5cf6;
  color: #fff;
  box-shadow: 0 4px 12px rgba(124, 58, 237, 0.4);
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
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 16px;
  width: 100%;
}

.accessory-card {
  background: linear-gradient(180deg, rgba(30, 30, 30, 0.95), rgba(25, 25, 25, 0.95));
  border-radius: 16px;
  overflow: hidden;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  border: 1px solid rgba(255, 255, 255, 0.12);
  display: flex;
  flex-direction: column;
  min-height: 280px !important;
  width: auto !important;
  height: auto !important;
}

.accessory-card.title {
  min-height: 200px !important;
  height: auto !important;
}

.accessory-card.icon {
  min-height: 280px !important;
  width: auto !important;
  height: auto !important;
}

.accessory-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.5);
  border-color: rgba(139, 92, 246, 0.5);
}

.accessory-card.rare {
  border: 2px solid #fbbf24;
  box-shadow: 0 0 24px rgba(251, 191, 36, 0.25), inset 0 0 20px rgba(251, 191, 36, 0.05);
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
  object-fit: contain;
  transition: transform 0.3s ease;
}

.accessory-card:hover .accessory-image img {
  transform: scale(1.08);
}

.rare-badge {
  position: absolute;
  top: 8px;
  right: 8px;
  background: linear-gradient(135deg, #fbbf24, #f59e0b);
  color: #000;
  padding: 4px 8px;
  border-radius: 4px;
  font-weight: 800;
  font-size: 9px;
  letter-spacing: 0.5px;
  box-shadow: 0 2px 8px rgba(251, 191, 36, 0.5);
  z-index: 1;
}

.accessory-info {
  padding: 14px;
  flex: 1;
  display: flex;
  flex-direction: column;
}

.accessory-info h3 {
  margin: 0 0 6px;
  color: #fff;
  font-size: 15px;
  font-weight: 600;
  font-family: var(--font-display);
  line-height: 1.3;
}

.description {
  color: #9ca3af;
  font-size: 12px;
  margin: 0 0 12px;
  line-height: 1.4;
  font-family: var(--font-ui);
  flex: 1;
}

.accessory-info .description {
  flex: 1;
}

.accessory-meta {
  display: flex;
  gap: 6px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}

.owned-badge,
.equipped-badge {
  font-size: 10px;
  padding: 3px 8px;
  border-radius: 4px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  font-family: var(--font-ui);
}

.owned-badge {
  background: rgba(5, 150, 105, 0.25);
  color: #34d399;
  border: 1px solid rgba(5, 150, 105, 0.5);
}

.equipped-badge {
  background: rgba(124, 58, 237, 0.25);
  color: #a78bfa;
  border: 1px solid rgba(124, 58, 237, 0.5);
}

.action-buttons {
  display: flex;
  gap: 8px;
  margin-top: auto;
}

.buy-btn,
.equip-btn,
.owned-btn {
  flex: 1;
  padding: 10px 16px;
  border: none;
  border-radius: 8px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 13px;
  font-family: var(--font-ui);
}

.buy-btn {
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  box-shadow: 0 4px 12px rgba(124, 58, 237, 0.35);
}

.buy-btn.free {
  background: linear-gradient(135deg, #059669, #047857);
  box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35);
}

.buy-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
  box-shadow: 0 6px 20px rgba(124, 58, 237, 0.5);
  transform: translateY(-2px);
}

.buy-btn.free:hover:not(:disabled) {
  background: linear-gradient(135deg, #10b981, #059669);
  box-shadow: 0 6px 20px rgba(5, 150, 105, 0.5);
  transform: translateY(-2px);
}

.buy-btn:disabled {
  background: linear-gradient(135deg, #3a3a3a, #333333);
  color: #6b7280;
  cursor: not-allowed;
  opacity: 0.7;
  box-shadow: none;
}

.buy-btn .price {
  font-size: 16px;
  font-weight: 700;
}

.buy-btn .currency {
  font-size: 12px;
  opacity: 0.85;
}

.equip-btn {
  background: linear-gradient(135deg, #059669, #047857);
  color: #fff;
  box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35);
}

.equip-btn:hover {
  background: linear-gradient(135deg, #10b981, #059669);
  box-shadow: 0 6px 20px rgba(5, 150, 105, 0.5);
  transform: translateY(-2px);
}

.owned-btn {
  background: linear-gradient(135deg, #2a2a2a, #252525);
  color: #6b7280;
  cursor: default;
  border: 1px solid rgba(255, 255, 255, 0.1);
}
</style>