<template>
  <div class="profile">
    <div class="profile-header">
      <h1>Профиль пользователя</h1>
      <div class="user-info">
        <div class="user-points">
          <div class="points-icon">D</div>
          <span>{{ formatPoints(userPoints) }}</span>
        </div>
      </div>
    </div>

    <div v-if="loading" class="loading">Загрузка профиля...</div>
    <div v-else-if="error" class="error">{{ error }}</div>
    <div v-else class="profile-content">
      <section class="accessories-section">
        <h2>Ваши аксессуары</h2>
        
        <div v-if="ownedAccessories.length === 0" class="empty-state">
          <p>У вас пока нет аксессуаров. Купите их в <router-link to="/accessories">магазине</router-link></p>
        </div>

        <div v-else class="accessories-tabs">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            :class="['tab', { active: activeTab === tab.key }]"
            @click="activeTab = tab.key"
          >
            {{ tab.label }}
          </button>
        </div>

        <div v-if="filteredAccessories.length > 0" class="accessories-grid">
          <div
            v-for="acc in filteredAccessories"
            :key="acc.id"
            :class="['accessory-card', acc.type, { equipped: acc.is_equipped }]"
          >
            <div v-if="acc.type !== 'title'" class="accessory-image">
              <img :src="getAccessoryImage(acc)" :alt="acc.name" />
              <div v-if="acc.is_equipped" class="equipped-badge">Активировано</div>
            </div>

            <div class="accessory-info">
              <h3>{{ acc.name }}</h3>
              <p v-if="acc.description && acc.type !== 'title'" class="description">{{ acc.description }}</p>
              <button
                v-if="!acc.is_equipped"
                @click="equipAccessory(acc)"
                class="equip-btn"
              >
                Активировать
              </button>
              <button v-else class="unequip-btn" @click="unequipAccessory(acc)">
                Снять
              </button>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { useToast } from '../stores/toast';
import { imgSrc } from '../utils/images';
import { getBearerToken } from '../utils/authToken';

const toast = useToast();

const loading = ref(true);
const error = ref('');
const userPoints = ref(0);
const ownedAccessories = ref<any[]>([]);
const equippedAccessories = ref<any[]>([]);
const activeTab = ref('title'); // Изменил на 'title' вместо 'frame'

const tabs = [
  { key: 'title', label: 'Звания' },
  { key: 'avatar_overlay', label: 'Рамка аватара' },
  { key: 'icon', label: 'Иконки' },
];

const filteredAccessories = computed(() => {
  return ownedAccessories.value.filter((a) => a.type === activeTab.value);
});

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
  };
  const color = colors[acc.type] || '6b7280';
  const name = acc.name || 'ACC';
  const text = name.length >= 2 ? name.slice(0, 2).toUpperCase() : name.toUpperCase();
  
  // Для иконок — компактная заглушка 64×64 (без текста названия)
  if (acc.type === 'icon') {
    return `data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='64' height='64' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' fill='%231e1e1e'/%3E%3Crect width='64' height='64' fill='%23${color}' opacity='0.25'/%3E%3Ctext x='50%25' y='52%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial, sans-serif' font-size='24' font-weight='bold' fill='%23${color}'%3E${text}%3C/text%3E%3C/svg%3E`;
  }
  
  return `data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300' viewBox='0 0 300 300'%3E%3Crect width='300' height='300' fill='%231e1e1e'/%3E%3Crect width='300' height='300' fill='%23${color}' opacity='0.2'/%3E%3Ctext x='50%25' y='48%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial, sans-serif' font-size='72' font-weight='bold' fill='%23${color}'%3E${text}%3C/text%3E%3Ctext x='50%25' y='62%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial, sans-serif' font-size='14' fill='%239ca3af'%3E${name}%3C/text%3E%3C/svg%3E`;
};

const fetchProfile = async () => {
  try {
    const res = await apiGet('/api/accessories/profile');
    if (!res.ok) throw new Error('Failed to fetch profile');
    const data = await res.json();
    userPoints.value = data.points || 0;
    ownedAccessories.value = data.owned || [];
    equippedAccessories.value = data.equipped || [];
  } catch (err: any) {
    error.value = err.message;
    console.error(err);
  } finally {
    loading.value = false;
  }
};

const equipAccessory = async (acc: any) => {
  try {
    const res = await apiPost(`/api/accessories/${acc.id}/equip`, {});
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Аксессуар активирован');
      await fetchProfile();
    } else {
      toast.error(data.message || 'Ошибка активации');
    }
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Ошибка активации');
  }
};

const unequipAccessory = async (acc: any) => {
  try {
    const res = await apiPost(`/api/accessories/${acc.id}/unequip`, {});
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Аксессуар снят');
      await fetchProfile();
    } else {
      toast.error(data.message || 'Ошибка');
    }
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Ошибка');
  }
};

onMounted(fetchProfile);
</script>

<style scoped>
.profile { max-width: 1200px; margin: 0 auto; padding: 32px 24px; }
.profile-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
.profile-header h1 { margin: 0; font-size: 24px; font-weight: 700; color: #fff; }
.user-info { display: flex; gap: 12px; }
.user-points { display: flex; align-items: center; gap: 8px; padding: 8px 16px; background: rgba(124, 58, 237, 0.2); border: 1px solid rgba(124, 58, 237, 0.4); border-radius: 999px; }
.points-icon { width: 24px; height: 24px; background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #000; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px; }
.user-points span { color: #fbbf24; font-weight: 700; }

.loading, .error { text-align: center; padding: 60px 20px; color: #9ca3af; font-size: 16px; }

.accessories-section h2 { margin: 0 0 24px; font-size: 22px; font-weight: 600; color: #fff; }

.empty-state { text-align: center; padding: 40px 20px; color: #9ca3af; font-size: 16px; }
.empty-state a { color: #8b5cf6; text-decoration: none; font-weight: 600; }
.empty-state a:hover { text-decoration: underline; }

.accessories-tabs { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }

.tab { 
  padding: 8px 16px; 
  border: 1px solid rgba(255,255,255,.15); 
  border-radius: 999px; 
  background: rgba(42,42,42,.7); 
  color: #d1d5db; 
  cursor: pointer; 
  transition: all .2s ease; 
  font-size: 13px; 
  font-weight: 600; 
  font-family: var(--font-ui);
}

.tab:hover { background: rgba(60,60,60,.9); border-color: rgba(255,255,255,.3); color: #fff; }
.tab.active { background: linear-gradient(135deg, #7c3aed, #6d28d9); border-color: #8b5cf6; color: #fff; box-shadow: 0 4px 12px rgba(124, 58, 237, 0.4); }

.accessories-grid { 
  display: grid; 
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); 
  gap: 16px; 
}

.accessory-card { 
  background: linear-gradient(180deg, rgba(30, 30, 30, 0.95), rgba(25, 25, 25, 0.95));
  border-radius: 16px; 
  overflow: hidden; 
  transition: transform .2s ease, box-shadow .2s ease; 
  border: 1px solid rgba(255, 255, 255, 0.12);
  display: flex;
  flex-direction: column;
  min-height: 240px;
}

.accessory-card.title {
  min-height: 180px !important;
  height: auto !important;
}

.accessory-card:hover { 
  transform: translateY(-6px); 
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.5); 
  border-color: rgba(139, 92, 246, 0.5); 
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
  transition: transform .3s ease; 
}

.accessory-card:hover .accessory-image img:not(.accessory-icon-img) { 
  transform: scale(1.08); 
}

/* Специальный стиль для иконок: изображение по центру с отступами */
.accessory-card.icon .accessory-image { 
  aspect-ratio: 1; 
  background: radial-gradient(circle, #2a2a2a, #1a1a1a); 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  padding: 24px;
  box-sizing: border-box;
}

.accessory-card.icon .accessory-image img { 
  width: 100%; 
  height: 100%; 
  object-fit: contain; 
  transition: transform .3s ease; 
}

.accessory-card.icon:hover .accessory-image img { 
  transform: scale(1.12); 
}

.equipped-badge { 
  position: absolute; 
  top: 8px; 
  left: 8px; 
  background: rgba(124, 58, 237, 0.8); 
  color: #fff; 
  padding: 4px 8px; 
  border-radius: 4px; 
  font-weight: 700; 
  font-size: 10px; 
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

.accessory-info button {
  margin-top: auto;
}

.equip-btn, .unequip-btn { 
  width: 100%; 
  padding: 10px 16px; 
  border: none; 
  border-radius: 8px; 
  font-weight: 700; 
  cursor: pointer; 
  transition: all .2s ease; 
  font-size: 14px; 
  font-family: var(--font-ui); 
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

.unequip-btn { 
  background: linear-gradient(135deg, #7c3aed, #6d28d9); 
  color: #fff; 
  box-shadow: 0 4px 12px rgba(124, 58, 237, 0.35); 
}

.unequip-btn:hover { 
  background: linear-gradient(135deg, #8b5cf6, #7c3aed); 
  box-shadow: 0 6px 20px rgba(124, 58, 237, 0.5); 
  transform: translateY(-2px); 
}
</style>