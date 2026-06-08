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
          <p>У вас пока нет аксессуаров. Купите их в <router-link to="/shop">магазине</router-link></p>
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
            :class="['accessory-card', { equipped: acc.is_equipped }]"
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
const activeTab = ref('all');

const tabs = [
  { key: 'all', label: 'Все' },
  { key: 'frame', label: 'Рамки' },
  { key: 'title', label: 'Звания' },
  { key: 'avatar_overlay', label: 'Рамка аватара' },
  { key: 'icon', label: 'Иконки' },
  { key: 'effect', label: 'Эффекты' },
];

const filteredAccessories = computed(() => {
  if (activeTab.value === 'all') return ownedAccessories.value;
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
    'effect': 'ec4899',
  };
  const color = colors[acc.type] || '6b7280';
  const text = (acc.name || 'Accessory').slice(0, 2).toUpperCase();
  return `data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300' background='%231e1e1e'%3E%3Crect width='100%25' height='100%25' fill='%23${color}' opacity='0.2'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial' font-size='64' font-weight='bold' fill='%23${color}'%3E${text}%3C/text%3E%3C/svg%3E`;
};

const fetchProfile = async () => {
  try {
    const res = await apiGet('/api/accessories/profile');
    if (!res.ok) throw new Error('Ошибка загрузки');
    const data = await res.json();
    userPoints.value = data.points || 0;
    ownedAccessories.value = data.owned || [];
    equippedAccessories.value = data.equipped || [];
    
    // Обновляем is_equipped для каждого аксессуара
    const updated = ownedAccessories.value.map(acc => {
      const slot = typeToSlot[acc.type] || acc.type;
      const equipped = equippedAccessories.value.find(e => e.slot === slot);
      return {
        ...acc,
        is_equipped: equipped && equipped.accessory?.id === acc.id
      };
    });
    
    // Принудительно обновляем реактивность
    ownedAccessories.value = [];
    setTimeout(() => {
      ownedAccessories.value = updated;
    }, 0);
  } catch (e: any) {
    console.error(e);
    error.value = 'Не удалось загрузить профиль';
  } finally {
    loading.value = false;
  }
};

const typeToSlot: Record<string, string> = {
  'frame': 'frame',
  'title': 'title',
  'avatar_overlay': 'overlay',
  'icon': 'icon',
  'effect': 'effect',
};

const equipAccessory = async (acc: any) => {
  try {
    const res = await apiPost(`/api/accessories/${acc.id}/equip`, {});
    const data = await res.json();
    
    if (res.ok) {
      toast.success(data.message);
      await fetchProfile();
    } else {
      toast.error(data.message || 'Ошибка активации');
    }
  } catch (e: any) {
    toast.error('Ошибка активации');
  }
};

const unequipAccessory = async (acc: any) => {
  const slot = typeToSlot[acc.type] || acc.type;
  try {
    const res = await fetch(`/api/accessories/unequip/${slot}`, {
      method: 'DELETE',
      headers: {
        'Authorization': `Bearer ${getBearerToken()}`
      }
    });
    const data = await res.json();
    
    if (res.ok) {
      toast.success('Аксессуар снят');
      await fetchProfile();
    } else {
      toast.error(data.message || 'Ошибка снятия');
    }
  } catch (e: any) {
    toast.error('Ошибка снятия');
  }
};

onMounted(fetchProfile);
</script>

<style scoped>
.profile {
  max-width: 1200px;
  margin: 0 auto;
  padding: 32px 24px;
}

.profile-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 32px;
  padding: 24px;
  background: linear-gradient(135deg, rgba(27, 27, 27, 0.9), rgba(35, 35, 35, 0.9));
  border-radius: 16px;
  border: 1px solid rgba(255, 255, 255, 0.12);
}

.profile-header h1 {
  margin: 0;
  font-size: 28px;
  font-weight: 700;
  color: #fff;
}

.user-points {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 18px;
  background: linear-gradient(135deg, rgba(124, 58, 237, 0.4), rgba(109, 40, 217, 0.4));
  border: 1px solid rgba(124, 58, 237, 0.6);
  border-radius: 999px;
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

.user-points span {
  font-size: 18px;
  font-weight: 700;
  color: #fbbf24;
}

.loading, .error {
  text-align: center;
  padding: 60px 20px;
  font-size: 16px;
  color: #9ca3af;
}

.accessories-section {
  background: rgba(30, 30, 30, 0.8);
  border-radius: 16px;
  padding: 24px;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.accessories-section h2 {
  margin: 0 0 20px;
  font-size: 22px;
  font-weight: 600;
  color: #fff;
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #9ca3af;
  font-size: 16px;
}

.empty-state a {
  color: #a78bfa;
  text-decoration: underline;
}

.accessories-tabs {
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
  transition: all 0.2s;
  font-size: 13px;
  font-weight: 600;
}

.tab:hover {
  background: rgba(60, 60, 60, 0.9);
  color: #fff;
}

.tab.active {
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
  border-color: #8b5cf6;
  color: #fff;
}

.accessories-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 16px;
}

.accessory-card {
  background: linear-gradient(180deg, rgba(30, 30, 30, 0.95), rgba(25, 25, 25, 0.95));
  border-radius: 16px;
  overflow: hidden;
  border: 2px solid rgba(255, 255, 255, 0.1);
}

.accessory-card.equipped {
  border-color: #10b981;
  box-shadow: 0 0 20px rgba(16, 185, 129, 0.2);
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
}

.equipped-badge {
  position: absolute;
  top: 8px;
  right: 8px;
  background: linear-gradient(135deg, #10b981, #059669);
  color: #fff;
  padding: 4px 8px;
  border-radius: 4px;
  font-weight: 700;
  font-size: 10px;
  text-transform: uppercase;
}

.accessory-info {
  padding: 14px;
}

.accessory-info h3 {
  margin: 0 0 6px;
  color: #fff;
  font-size: 15px;
  font-weight: 600;
}

.description {
  color: #9ca3af;
  font-size: 12px;
  margin: 0 0 12px;
  line-height: 1.4;
}

.equip-btn, .unequip-btn {
  width: 100%;
  padding: 10px 16px;
  border: none;
  border-radius: 8px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 13px;
}

.equip-btn {
  background: linear-gradient(135deg, #059669, #047857);
  color: #fff;
}

.equip-btn:hover {
  background: linear-gradient(135deg, #10b981, #059669);
}

.unequip-btn {
  background: linear-gradient(135deg, #dc2626, #b91c1c);
  color: #fff;
}

.unequip-btn:hover {
  background: linear-gradient(135deg, #ef4444, #dc2626);
}
</style>
