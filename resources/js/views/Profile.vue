<template>
  <main class="profile-page">
    <div v-if="loading" class="profile-container profile-container--plain">
      <p class="profile-state-msg">Загрузка...</p>
    </div>

    <div v-else-if="!isLoggedIn" class="profile-container profile-container--plain">
      <p class="profile-state-msg">
        Пожалуйста, <RouterLink to="/login" class="nav-text">войдите</RouterLink>, чтобы просмотреть профиль.
      </p>
    </div>

    <div v-else class="profile-container">
    <!-- Шапка профиля -->
    <div class="profile-header" :class="equippedFrame?.accessory?.slug || ''" style="position:relative">
      <div class="profile-avatar-wrapper" @click="avatarInputRef?.click()">
        <template v-if="user.avatar_url">
          <img :src="imgSrc(user.avatar_url)" alt="Avatar" class="profile-avatar-img">
          <div v-if="equippedOverlay?.accessory?.image_url" class="profile-avatar-overlay">
            <img :src="imgSrc(equippedOverlay.accessory.image_url)" alt="" />
          </div>
        </template>
        <template v-else>
          <div class="profile-avatar">{{ userInitial }}</div>
        </template>
      </div>
      <input ref="avatarInputRef" type="file" accept="image/*" @change="onAvatarChange" style="display:none">
      <div class="profile-info">
        <div class="profile-name-row">
          <h1>{{ user.login }}</h1>
          <div v-if="equippedIcon?.accessory?.image_url" class="profile-icon">
            <img :src="imgSrc(equippedIcon.accessory.image_url)" alt="" />
          </div>
        </div>
        <div v-if="equippedTitle?.accessory" class="profile-title">
          {{ equippedTitle.accessory.name }}
        </div>
        <div class="profile-level-badge" v-else>
          <strong>Уровень {{ user.level || 1 }}</strong>
        </div>
        <div class="profile-tagline" v-if="user.bio">{{ user.bio }}</div>
        <div class="profile-tagline" v-else>Личная библиотека VR-приложений</div>
        <div class="profile-stats">
          <div class="profile-stat-card">
            <span class="profile-stat-label">В библиотеке</span>
            <span class="profile-stat-value">{{ library.length }}</span>
          </div>
          <div class="profile-stat-card">
            <span class="profile-stat-label">Отзывов</span>
            <span class="profile-stat-value">{{ user.reviews_count || 0 }}</span>
          </div>
          <div class="profile-stat-card">
            <span class="profile-stat-label">Баллы</span>
            <span class="profile-stat-value">{{ formatPoints(user.points_balance || 0) }}</span>
          </div>
          <div class="profile-stat-card">
            <span class="profile-stat-label">Опыт</span>
            <span class="profile-stat-value">{{ formatPoints(user.experience || 0) }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Редактирование профиля -->
    <div class="profile-edit-section">
      <h3>Редактировать профиль</h3>
      <div class="profile-edit-form">
        <div class="form-group">
          <label for="edit-login">Логин</label>
          <input id="edit-login" v-model="editForm.login" type="text" maxlength="255">
        </div>
        <div class="form-group">
          <label for="edit-bio">О себе</label>
          <textarea id="edit-bio" v-model="editForm.bio" rows="3" maxlength="1000" placeholder="Расскажите о себе..."></textarea>
        </div>
        <button class="profile-save-btn" @click="saveProfile" :disabled="savingProfile">
          {{ savingProfile ? 'Сохранение...' : 'Сохранить' }}
        </button>
        <p v-if="saveMessage" class="profile-save-msg" :class="{ 'profile-save-msg--ok': saveOk }">{{ saveMessage }}</p>
      </div>
    </div>

    <!-- Аксессуары -->
    <div class="profile-section-header">
      <h2>Аксессуары</h2>
      <RouterLink to="/profile/accessories" class="accessories-link">Управлять</RouterLink>
    </div>

    <div v-if="owned.length === 0" class="empty">
      У вас пока нет аксессуаров. 
      <RouterLink to="/accessories" class="nav-text">Купите</RouterLink> в магазине!
    </div>

    <div v-else class="owned-accessories">
      <div v-for="acc in owned" :key="acc.id" class="owned-item">
        <div v-if="acc.type !== 'title'" class="owned-image">
          <img :src="getAccessoryImage(acc)" :alt="acc.name" />
        </div>
        <div class="owned-info">
          <h4>{{ acc.name }}</h4>
          <span class="owned-type">{{ getSlotLabel(acc.type) }}</span>
          <button
            v-if="!isEquipped(acc)"
            @click="equipAccessory(acc)"
            class="equip-btn"
          >
            Активировать
          </button>
          <span v-else class="equipped-badge">Активировано</span>
        </div>
      </div>
    </div>

    <!-- История заказов -->
    <div class="profile-section-header">
      <h2>История заказов</h2>
    </div>

    <div v-if="orders.length === 0" class="empty">У вас пока нет заказов.</div>

    <div v-else class="orders-list">
      <div v-for="order in orders" :key="order.id" class="order-card">
        <div class="order-card__header">
          <span class="order-card__id">Заказ #{{ order.id }}</span>
          <span class="order-card__date">{{ order.created_at }}</span>
          <span class="order-card__status" :class="`order-card__status--${order.status}`">{{ order.status === 'paid_points' ? 'Оплачено баллами' : order.status }}</span>
        </div>
        <div class="order-card__items">
          <div v-for="item in order.items" :key="item.product_id" class="order-card__item">
            <img v-if="item.product_img" :src="imgSrc(item.product_img)" :alt="item.product_name" class="order-card__item-img">
            <span class="order-card__item-name">{{ item.product_name }}</span>
            <span class="order-card__item-price">{{ formatPoints(item.points_spent) }} баллов</span>
          </div>
        </div>
        <div class="order-card__total">
          Итого: <strong>{{ formatPoints(order.total) }} баллов</strong>
        </div>
      </div>
    </div>

    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import { imgSrc } from '../utils/images';
import { getBearerToken } from '../utils/authToken';

const { isLoggedIn, userLogin, userEmail } = useAuth();
const toast = useToast();

const loading = ref(true);
const user = ref<any>(null);
const library = ref<any[]>([]);
const orders = ref<any[]>([]);
const owned = ref<any[]>([]);
const equippedFrame = ref<any>(null);
const equippedOverlay = ref<any>(null);
const equippedIcon = ref<any>(null);
const equippedTitle = ref<any>(null);
const equippedEffect = ref<any>(null);

const errorMessage = ref<string | null>(null);

const avatarInputRef = ref<HTMLInputElement>();

const editForm = ref({
  login: '',
  bio: ''
});

const savingProfile = ref(false);
const saveMessage = ref('');
const saveOk = ref(false);

const userInitial = computed(() => {
  if (!user.value?.login) return '?';
  return user.value.login.charAt(0).toUpperCase();
});

const fetchProfile = async () => {
  console.log('[Profile] Fetching profile started');
  try {
    const res = await apiGet('/api/user');
    if (!res.ok) throw new Error('Failed to fetch profile');
    const data = await res.json();
    console.log('[Profile] Profile loaded:', data);
    
    user.value = data;
    library.value = data.library || [];
    owned.value = data.accessories || [];

    // Extract equipped accessories from the user object
    equippedFrame.value = data.equipped_frame;
    equippedIcon.value = data.equipped_icon;
    equippedTitle.value = data.equipped_title;
    equippedOverlay.value = data.equipped_overlay;
    equippedEffect.value = data.equipped_effect;

    loading.value = false;
    console.log('[Profile] Profile loaded successfully');
  } catch (error: any) {
    console.error('[Profile] Error loading profile:', error);
    errorMessage.value = error.message || 'Failed to load profile';
    loading.value = false;
  }
};

const saveProfile = async () => {
  savingProfile.value = true;
  saveMessage.value = '';
  try {
    const res = await apiPost('/api/user/profile', editForm.value);
    const data = await res.json();
    if (res.ok) {
      user.value.login = data.user.login;
      user.value.bio = data.user.bio;
      saveOk.value = true;
      saveMessage.value = 'Профиль сохранен!';
      setTimeout(() => {
        saveMessage.value = '';
        saveOk.value = false;
      }, 3000);
    } else {
      throw new Error(data.message || 'Failed to save profile');
    }
  } catch (err: any) {
    saveOk.value = false;
    saveMessage.value = err.message || 'Ошибка при сохранении';
  } finally {
    savingProfile.value = false;
  }
};

const onAvatarChange = async (e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file) return;

  const formData = new FormData();
  formData.append('avatar', file);
  
  // NOTE: /api/user/avatar — специальный endpoint для загрузки аватаров (обход Vercel CORS)
  //       см. UserController::avatarUploadPage() для HTML-формы (popup)
  const res = await fetch('/api/user/avatar', {
    method: 'POST',
    body: formData,
    headers: {
      'Authorization': `Bearer ${token}`,
    },
  });

  const data = await res.json();
  if (res.ok) {
    user.value.avatar_url = data.avatar_url;
    toast.success('Аватар обновлен!');
  } else {
    throw new Error(data.message || 'Failed to upload avatar');
  }
};

const getSlotLabel = (type: string) => {
  const labels: Record<string, string> = {
    'frame': 'Рамка',
    'title': 'Звание',
    'avatar_overlay': 'Оверлей',
    'icon': 'Иконка',
    'effect': 'Эффект',
  };
  return labels[type] || type;
};

const isEquipped = (acc: any) => {
  return [equippedFrame.value, equippedOverlay.value, equippedIcon.value, equippedTitle.value]
    .some(item => item?.accessory?.id === acc.id);
};

const equipAccessory = async (acc: any) => {
  try {
    const res = await apiPost(`/api/accessories/${acc.id}/equip`, {});
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Аксессуар активирован');
      await fetchProfile(); // Обновляем данные после активации
    } else {
      throw new Error(data.message || 'Failed to equip accessory');
    }
  } catch (err: any) {
    toast.error(err.message || 'Ошибка активации');
  }
};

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

const formatPoints = (p: number) =>
  new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(p || 0);

onMounted(fetchProfile);
</script>

<style scoped>
.profile-page {
  background: linear-gradient(180deg, #1e1e2e 0%, #161622 100%);
  min-height: 100vh;
  padding-bottom: 40px;
}

.profile-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 20px;
  background: rgba(30, 30, 46, 0.6);
  backdrop-filter: blur(10px);
  border-radius: 16px;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.profile-container--plain {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 50vh;
}

.profile-state-msg {
  color: #d1d5db;
  font-size: 18px;
  text-align: center;
}

.profile-header {
  display: flex;
  gap: 24px;
  padding: 24px;
  background: rgba(20, 20, 30, 0.7);
  border-radius: 12px;
  margin-bottom: 24px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  position: relative;
  overflow: hidden;
}

.profile-header::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, rgba(124, 58, 237, 0.15), rgba(79, 70, 229, 0.1));
  z-index: 0;
}

.profile-header.frame-bronze::before {
  background: linear-gradient(135deg, rgba(205, 127, 50, 0.2), rgba(139, 69, 19, 0.15));
}

.profile-header.frame-silver::before {
  background: linear-gradient(135deg, rgba(206, 206, 206, 0.2), rgba(192, 192, 192, 0.15));
}

.profile-header.frame-gold::before {
  background: linear-gradient(135deg, rgba(255, 215, 0, 0.2), rgba(255, 193, 7, 0.15));
}

.profile-header.frame-diamond::before {
  background: linear-gradient(135deg, rgba(185, 242, 255, 0.2), rgba(176, 224, 230, 0.15));
}

.profile-header.frame-rainbow::before {
  background: linear-gradient(135deg, rgba(255, 0, 0, 0.15), rgba(255, 165, 0, 0.15), rgba(255, 255, 0, 0.15), 
                              rgba(0, 255, 0, 0.15), rgba(0, 0, 255, 0.15), rgba(75, 0, 130, 0.15), rgba(238, 130, 238, 0.15));
}

.profile-header > * {
  position: relative;
  z-index: 1;
}

.profile-avatar-wrapper {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  overflow: hidden;
  cursor: pointer;
  position: relative;
  border: 3px solid rgba(255, 255, 255, 0.2);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.profile-avatar-wrapper:hover {
  transform: scale(1.05);
  box-shadow: 0 0 20px rgba(124, 58, 237, 0.5);
}

.profile-avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.profile-avatar {
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, #7c3aed, #4f46e5);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 48px;
  font-weight: bold;
  color: white;
  text-transform: uppercase;
}

.profile-avatar-overlay {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 40%;
  height: 40%;
  z-index: 2;
}

.profile-avatar-overlay img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.profile-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.profile-name-row {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 8px;
}

.profile-name-row h1 {
  margin: 0;
  font-size: 32px;
  font-weight: 700;
  color: #ffffff;
  flex: 1;
}

.profile-icon {
  width: 32px;
  height: 32px;
  flex-shrink: 0;
}

.profile-icon img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.profile-title {
  font-size: 18px;
  font-weight: 600;
  color: #a78bfa;
  margin-bottom: 8px;
  padding: 4px 12px;
  background: rgba(124, 58, 237, 0.2);
  border-radius: 20px;
  display: inline-block;
  max-width: fit-content;
}

.profile-level-badge {
  font-size: 16px;
  font-weight: 600;
  color: #fbbf24;
  margin-bottom: 8px;
  padding: 4px 12px;
  background: rgba(251, 191, 36, 0.2);
  border-radius: 20px;
  display: inline-block;
  max-width: fit-content;
}

.profile-tagline {
  color: #9ca3af;
  margin-bottom: 16px;
  font-size: 16px;
  line-height: 1.5;
}

.profile-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(120px, max-content));
  gap: 16px;
}

.profile-stat-card {
  background: rgba(15, 23, 42, 0.5);
  padding: 12px;
  border-radius: 8px;
  text-align: center;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.profile-stat-label {
  display: block;
  font-size: 12px;
  color: #9ca3af;
  margin-bottom: 4px;
}

.profile-stat-value {
  display: block;
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
}

.profile-edit-section {
  margin-bottom: 32px;
}

.profile-edit-section h3 {
  margin: 0 0 16px;
  font-size: 24px;
  color: #ffffff;
  font-weight: 600;
}

.form-group {
  margin-bottom: 16px;
}

.form-group label {
  display: block;
  margin-bottom: 6px;
  color: #d1d5db;
  font-weight: 500;
}

.form-group input,
.form-group textarea {
  width: 100%;
  padding: 12px;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  background: rgba(30, 30, 46, 0.7);
  color: #ffffff;
  font-size: 16px;
}

.form-group input:focus,
.form-group textarea:focus {
  outline: none;
  border-color: #8b5cf6;
  box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.3);
}

.profile-save-btn {
  padding: 12px 24px;
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
  color: white;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.profile-save-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(124, 58, 237, 0.4);
}

.profile-save-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.profile-save-msg {
  margin: 12px 0 0;
  padding: 8px 12px;
  border-radius: 6px;
  font-size: 14px;
}

.profile-save-msg--ok {
  background: rgba(5, 150, 105, 0.2);
  color: #34d399;
  border: 1px solid rgba(5, 150, 105, 0.3);
}

.profile-section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin: 32px 0 16px;
}

.profile-section-header h2 {
  margin: 0;
  font-size: 24px;
  color: #ffffff;
  font-weight: 600;
}

.accessories-link {
  color: #8b5cf6;
  text-decoration: none;
  font-weight: 600;
  padding: 6px 12px;
  border-radius: 6px;
  transition: all 0.2s ease;
}

.accessories-link:hover {
  background: rgba(139, 92, 246, 0.1);
  color: #a78bfa;
}

.empty {
  text-align: center;
  padding: 40px 20px;
  color: #9ca3af;
  font-size: 16px;
}

.owned-accessories {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
}

.owned-item {
  background: rgba(30, 30, 46, 0.7);
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid rgba(255, 255, 255, 0.1);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.owned-item:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
  border-color: rgba(139, 92, 246, 0.3);
}

.owned-image {
  aspect-ratio: 1;
  background: linear-gradient(135deg, #2a2a2a, #1e1e1e);
  display: flex;
  align-items: center;
  justify-content: center;
}

.owned-image img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.owned-info {
  padding: 14px;
}

.owned-info h4 {
  margin: 0 0 6px;
  color: #fff;
  font-size: 15px;
  font-weight: 600;
  line-height: 1.3;
}

.owned-type {
  display: block;
  font-size: 12px;
  color: #9ca3af;
  margin-bottom: 10px;
}

.equip-btn {
  width: 100%;
  padding: 10px;
  background: linear-gradient(135deg, #059669, #047857);
  color: white;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.equip-btn:hover {
  background: linear-gradient(135deg, #10b981, #059669);
  transform: translateY(-2px);
}

.equipped-badge {
  display: block;
  width: 100%;
  padding: 10px;
  background: rgba(124, 58, 237, 0.2);
  color: #a78bfa;
  border: 1px solid rgba(124, 58, 237, 0.3);
  border-radius: 8px;
  text-align: center;
  font-weight: 600;
  font-size: 14px;
}

.orders-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.order-card {
  background: rgba(30, 30, 46, 0.7);
  border-radius: 12px;
  padding: 16px;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.order-card__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
  flex-wrap: wrap;
  gap: 8px;
}

.order-card__id {
  font-weight: 600;
  color: #ffffff;
}

.order-card__date {
  color: #9ca3af;
  font-size: 14px;
}

.order-card__status {
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
}

.order-card__status--pending {
  background: rgba(245, 158, 11, 0.2);
  color: #fbbf24;
}

.order-card__status--paid {
  background: rgba(5, 150, 105, 0.2);
  color: #34d399;
}

.order-card__status--paid_points {
  background: rgba(5, 150, 105, 0.2);
  color: #34d399;
}

.order-card__status--cancelled {
  background: rgba(239, 68, 68, 0.2);
  color: #f87171;
}

.order-card__items {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 12px;
}

.order-card__item {
  display: flex;
  align-items: center;
  gap: 12px;
}

.order-card__item-img {
  width: 40px;
  height: 40px;
  border-radius: 6px;
  object-fit: contain;
  background: rgba(255, 255, 255, 0.1);
}

.order-card__item-name {
  flex: 1;
  color: #ffffff;
}

.order-card__item-price {
  color: #fbbf24;
  font-weight: 600;
}

.order-card__total {
  padding-top: 12px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  text-align: right;
  font-weight: 600;
  color: #ffffff;
}

@media (max-width: 768px) {
  .profile-header {
    flex-direction: column;
    text-align: center;
  }
  
  .profile-name-row {
    justify-content: center;
  }
  
  .profile-stats {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .profile-section-header {
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
  }
  
  .owned-accessories {
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  }
}
</style>