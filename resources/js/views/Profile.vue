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
    <div class="profile-header" :class="equippedFrame?.accessory?.slug || ''">
      <div class="profile-avatar-wrapper">
        <template v-if="user.avatar_url">
          <img :src="imgSrc(user.avatar_url)" alt="Avatar" class="profile-avatar-img">
          <div v-if="equippedOverlay?.accessory" class="profile-avatar-overlay">
            <img :src="equippedOverlay.accessory.image_url" alt="" />
          </div>
        </template>
        <template v-else>
          <div class="profile-avatar">{{ userInitial }}</div>
        </template>
        <label class="profile-avatar-upload" title="Сменить аватар">
          <input type="file" accept="image/*" @change="onAvatarChange" hidden>
          &#9998;
        </label>
      </div>
      <div class="profile-info">
        <div class="profile-name-row">
          <h1>{{ user.login }}</h1>
          <div v-if="equippedIcon?.accessory" class="profile-icon">
            <img :src="equippedIcon.accessory.image_url" alt="" />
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
        <div class="owned-image">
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
import { ref, computed, onMounted, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { apiGet, apiPostForm } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import { imgSrc } from '../utils/images';

const { isLoggedIn, userLogin, userEmail, setUser } = useAuth();
const toast = useToast();
const library = ref<any[]>([]);
const orders = ref<any[]>([]);
const accessories = ref<any[]>([]);
const equipped = ref<any[]>([]);
const owned = ref<any[]>([]);
const loading = ref(true);
const user = ref<any>({ login: '', bio: '', avatar: null, reviews_count: 0, points_balance: 0, experience: 0, level: 1 });
const editForm = ref({ login: '', bio: '' });
const savingProfile = ref(false);
const saveMessage = ref('');
const saveOk = ref(false);

const equippedFrame = computed(() => equipped.value.find((e: any) => e.slot === 'frame'));
const equippedTitle = computed(() => equipped.value.find((e: any) => e.slot === 'title'));
const equippedOverlay = computed(() => equipped.value.find((e: any) => e.slot === 'overlay'));
const equippedIcon = computed(() => equipped.value.find((e: any) => e.slot === 'icon'));
const equippedEffect = computed(() => equipped.value.find((e: any) => e.slot === 'effect'));

const userInitial = computed(() => {
  const name = user.value.login || userEmail.value;
  return name ? name.slice(0, 2).toUpperCase() : '??';
});

const getSlotLabel = (slot: string) => {
  const labels: Record<string, string> = {
    'frame': 'Рамка',
    'title': 'Звание',
    'overlay': 'Оверлей',
    'icon': 'Иконка',
    'effect': 'Эффект',
  };
  return labels[slot] || slot;
};

const getAccessoryImage = (acc: any) => {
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

const saveProfile = async () => {
  savingProfile.value = true;
  saveMessage.value = '';
  try {
    const fd = new FormData();
    fd.append('login', editForm.value.login);
    fd.append('bio', editForm.value.bio);
    const res = await apiPostForm('/api/user/profile', fd);
    const data = await res.json();
    if (res.ok) {
      saveMessage.value = 'Профиль обновлён!';
      saveOk.value = true;
      toast.success('Профиль обновлён!');
      user.value = data.user;
      setUser(data.user);
    } else {
      saveMessage.value = data.message || 'Ошибка сохранения.';
      saveOk.value = false;
      toast.error(saveMessage.value);
    }
  } catch {
    saveMessage.value = 'Сетевая ошибка.';
    saveOk.value = false;
  } finally { savingProfile.value = false; }
};

const MAX_AVATAR_BYTES = 5 * 1024 * 1024;
const MAX_GIF_BYTES = 4 * 1024 * 1024; // Vercel лимит ~4.5 МБ
const ALLOWED_AVATAR_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

/** Сжимает статичное изображение через canvas (GIF НЕ трогаем — убьёт анимацию) */
function compressStaticImage(file: File, targetBytes = 900_000): Promise<Blob> {
  return new Promise((resolve, reject) => {
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = () => {
      URL.revokeObjectURL(url);
      let { width, height } = img;
      const maxDim = 800;
      if (width > maxDim || height > maxDim) {
        const scale = maxDim / Math.max(width, height);
        width = Math.round(width * scale);
        height = Math.round(height * scale);
      }
      const canvas = document.createElement('canvas');
      canvas.width = width;
      canvas.height = height;
      const ctx = canvas.getContext('2d');
      if (!ctx) { reject(new Error('Canvas не поддерживается')); return; }
      ctx.drawImage(img, 0, 0, width, height);

      let quality = 0.92;
      const tryBlob = (q: number) =>
        new Promise<Blob | null>((r) => canvas.toBlob((b) => r(b), 'image/jpeg', q));

      (async () => {
        for (let i = 0; i < 6; i++) {
          const blob = await tryBlob(quality);
          if (!blob) { reject(new Error('Ошибка сжатия')); return; }
          if (blob.size <= targetBytes) { resolve(blob); return; }
          quality -= 0.15;
          if (quality < 0.2) quality = 0.2;
        }
        const blob = await tryBlob(0.2);
        if (blob) resolve(blob);
        else reject(new Error('Не удалось сжать изображение'));
      })();
    };
    img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Ошибка чтения изображения')); };
    img.src = url;
  });
}

const onAvatarChange = async (e: Event) => {
  const input = e.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;

  // Фронт-валидация
  if (!ALLOWED_AVATAR_TYPES.includes(file.type)) {
    toast.error('Допустимые форматы: jpg, jpeg, png, webp, gif.');
    input.value = '';
    return;
  }
  if (file.size > MAX_AVATAR_BYTES) {
    toast.error('Максимальный размер аватара — 5 МБ.');
    input.value = '';
    return;
  }
  
  let uploadFile: Blob = file;
  let uploadName = file.name;
  const isGif = file.type === 'image/gif';

  if (isGif && file.size > MAX_GIF_BYTES) {
    toast.error('GIF больше 4 МБ нельзя загрузить. Сожмите на ezgif.com или выберите файл меньше 4 МБ.');
    input.value = '';
    return;
  }
  
  if (isGif) {
    // GIF ≤4 МБ — грузим как есть
  } else if (file.size > 1.5 * 1024 * 1024) {
    // Статичные изображения > 1.5 МБ — сжимаем
    toast.info('Сжимаем изображение...');
    try {
      uploadFile = await compressStaticImage(file);
      uploadName = file.name.replace(/\.[^.]+$/, '.jpg');
      toast.info(`Сжато до ${(uploadFile.size / 1024 / 1024).toFixed(2)} МБ`);
    } catch {
      toast.error('Не удалось сжать изображение. Попробуйте другое.');
      input.value = '';
      return;
    }
  }

  const fd = new FormData();
  fd.append('avatar', uploadFile, uploadName);
  try {
    const res = await apiPostForm('/api/user/avatar', fd);
    if (res.ok) {
      const data = await res.json();
      user.value.avatar_url = data.avatar_url;
      toast.success('Аватар обновлён!');
    } else {
      const err = await res.json().catch(() => ({}));
      toast.error(err.message || 'Не удалось загрузить аватар.');
    }
  } catch { toast.error('Ошибка при загрузке аватара.'); }
  finally { input.value = ''; }
};

const formatPoints = (p: number) =>
  new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(p || 0);

watch(isLoggedIn, (val: boolean) => {
  if (val) { loadData(); }
  else { library.value = []; orders.value = []; }
});

const loadData = async () => {
  if (!isLoggedIn.value) {
    loading.value = false;
    return;
  }
  
  // Сначала показываем профиль (один запрос)
  try {
    const res = await apiGet('/api/user');
    if (res.ok) {
      user.value = await res.json();
      editForm.value.login = user.value.login || '';
      editForm.value.bio = user.value.bio || '';
    }
  } catch {}
  loading.value = false;
  
  // Потом фоново подгружаем остальное (не блокируя интерфейс)
  Promise.all([
    apiGet('/api/user/library').then(r => r.ok && r.json().then((d: any) => library.value = d)).catch(() => {}),
    apiGet('/api/user/orders').then(r => r.ok && r.json().then((d: any) => orders.value = d)).catch(() => {}),
    apiGet('/api/accessories/profile').then(r => r.ok && r.json().then((d: any) => {
      equipped.value = d.equipped || [];
      owned.value = d.owned || [];
    })).catch(() => {}),
  ]);
const isEquipped = (acc: any) => {
  return equipped.value.some((e: any) => e.accessory?.id === acc.id);
};

const equipAccessory = async (acc: any) => {
  try {
    const res = await apiPost(`/api/accessories/${acc.id}/equip`, {});
    const data = await res.json();
    
    if (res.ok) {
      toast.success(data.message || 'Аксессуар активирован');
      // Перезагрузить данные
      const profileRes = await apiGet('/api/accessories/profile');
      if (profileRes.ok) {
        const profileData = await profileRes.json();
        equipped.value = profileData.equipped || [];
        owned.value = profileData.owned || [];
      }
    } else {
      toast.error(data.message || 'Ошибка активации');
    }
  } catch (error: any) {
    toast.error('Ошибка активации');
  }
};

watch(isLoggedIn, (val: boolean) => {
  if (val) { loadData(); }
  else { library.value = []; orders.value = []; owned.value = []; equipped.value = []; }
});

const loadData = async () => {
  if (!isLoggedIn.value) {
    loading.value = false;
    return;
  }
  
  // Сначала показываем профиль (один запрос)
  try {
    const res = await apiGet('/api/user');
    if (res.ok) {
      user.value = await res.json();
      editForm.value.login = user.value.login || '';
      editForm.value.bio = user.value.bio || '';
    }
  } catch {}
  loading.value = false;
  
  // Потом фоново подгружаем остальное (не блокируя интерфейс)
  Promise.all([
    apiGet('/api/user/library').then(r => r.ok && r.json().then((d: any) => library.value = d)).catch(() => {}),
    apiGet('/api/user/orders').then(r => r.ok && r.json().then((d: any) => orders.value = d)).catch(() => {}),
    apiGet('/api/accessories/profile').then(r => r.ok && r.json().then((d: any) => {
      equipped.value = d.equipped || [];
      owned.value = d.owned || [];
    })).catch(() => {}),
  ]);
};

onMounted(() => loadData());
</script>

<style scoped>
.profile-container {
  margin: 0 auto;
  padding: 32px 32px 40px;
  border-radius: 32px;
  background: #0f0f0f;
  border: 1px solid rgba(255, 255, 255, 0.10);
  box-shadow: 0 40px 80px rgba(0, 0, 0, 0.75);
  color: #f9fafb;
}
.profile-container--plain {
  background: transparent;
  border: none;
  box-shadow: none;
  padding: 60px 32px;
}
.profile-state-msg {
  margin: 0;
  text-align: center;
  color: #9ca3af;
}
.profile-name-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.profile-icon img {
  width: 24px;
  height: 24px;
}

.profile-title {
  background: #7c3aed;
  color: #fff;
  padding: 0.25rem 0.75rem;
  border-radius: 4px;
  font-size: 0.875rem;
  margin-top: 0.5rem;
  display: inline-block;
  position: relative;
  z-index: 10;
}

.profile-level {
  background: #2563eb;
  color: #fff;
  padding: 0.25rem 0.75rem;
  border-radius: 4px;
  font-size: 0.875rem;
  margin-top: 0.5rem;
  display: inline-block;
  font-weight: 600;
}

.profile-level-badge {
  background: linear-gradient(135deg, #f59e0b, #d97706);
  color: #fff;
  padding: 0.5rem 1rem;
  border-radius: 8px;
  font-size: 1rem;
  margin-top: 0.5rem;
  display: inline-block;
  font-weight: 700;
  box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
}

.level-bar {
  margin-top: 0.75rem;
  background: rgba(0,0,0,0.3);
  border-radius: 4px;
  height: 8px;
  overflow: hidden;
}

.level-progress {
  height: 100%;
  background: linear-gradient(90deg, #2563eb, #7c3aed);
  border-radius: 4px;
  transition: width 0.3s ease;
}

.profile-avatar-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  border-radius: 24px;
  pointer-events: none;
}

.profile-avatar-overlay img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.profile-header.standard-frame {
  border: 3px solid #444;
  padding: 0.5rem;
  border-radius: 24px;
  background: transparent;
}

.profile-header.neon-frame {
  border: 3px solid #00ff88;
  padding: 0.5rem;
  border-radius: 24px;
  box-shadow: 0 0 15px rgba(0, 255, 136, 0.3);
  background: transparent;
}

.profile-header.gold-frame {
  border: 3px solid #ffd700;
  padding: 0.5rem;
  border-radius: 24px;
  box-shadow: 0 0 20px rgba(255, 215, 0, 0.4);
  background: transparent;
}

.profile-header.rainbow-frame {
  border: 3px solid transparent;
  padding: 0.5rem;
  border-radius: 24px;
  background: linear-gradient(45deg, #ff0000, #ff7300, #fffb00, #48ff00, #00ffd5, #002bff, #7a00ff, #ff00c8, #ff0000) border-box;
  box-shadow: 0 0 20px rgba(124, 58, 237, 0.4);
  background-clip: padding-box, border-box;
  background-size: 400%;
  animation: rainbow 20s linear infinite;
}

@keyframes rainbow {
  0% { background-position: 0%; }
  100% { background-position: 400%; }
}

.profile-effect {
  position: absolute;
  top: -10px;
  left: -10px;
  right: -10px;
  bottom: -10px;
  border-radius: 24px;
  background: radial-gradient(circle, transparent 50%, rgba(124, 58, 237, 0.3) 100%);
  pointer-events: none;
}
.profile-avatar-wrapper { position: relative; flex-shrink: 0; }
.profile-avatar-img {
  width: 80px; height: 80px; border-radius: 24px; object-fit: cover;
  box-shadow: 0 12px 32px rgba(0,0,0,0.55);
}
.profile-avatar {
  width: 80px; height: 80px; border-radius: 24px; background: #2a2a2a;
  display: flex; align-items: center; justify-content: center;
  font-size: 26px; font-weight: 800; letter-spacing: 0.08em;
}
.profile-header {
  display: flex;
  align-items: center;
  gap: 24px;
  margin-bottom: 28px;
  padding: 0.5rem;
  border-radius: 24px;
}
.profile-avatar-upload {
  position: absolute; bottom: -4px; right: -4px;
  width: 28px; height: 28px; border-radius: 50%;
  background: #4f46e5; color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: 14px; cursor: pointer;
  border: 2px solid #0f0f0f;
  transition: transform 0.15s;
}
.profile-avatar-upload:hover { transform: scale(1.1); }
.profile-info h1 { margin: 0; font-size: 26px; font-family: var(--font-display); }
.profile-level, .profile-title {
  margin-top: 0.5rem;
}
.profile-tagline { margin-top: 6px; font-size: 13px; color: #9ca3af; }
.profile-stats { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
.profile-stat-card {
  min-width: 130px; padding: 10px 16px; border-radius: 999px;
  background: rgba(0,0,0,0.22); border: 1px solid rgba(255,255,255,0.12);
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  font-size: 13px; color: #e5e7eb;
}
.profile-stat-label { opacity: 0.75; }
.profile-stat-value { font-weight: 700; }
.profile-edit-section {
  background: rgba(20,20,20,0.72); padding: 20px 24px 24px;
  border-radius: 18px; margin-bottom: 20px;
  border: 1px solid rgba(55,65,81,0.9);
}
.profile-edit-section h3 { margin: 0 0 14px; font-size: 16px; }
.profile-edit-form .form-group { margin-bottom: 12px; }
.profile-edit-form label { display: block; color: #9ca3af; font-size: 13px; margin-bottom: 4px; }
.profile-edit-form input,
.profile-edit-form textarea {
  width: 100%; box-sizing: border-box; padding: 10px 12px;
  border-radius: 10px; border: 1px solid rgba(255,255,255,0.16);
  background: rgba(0,0,0,0.28); color: #e5e7eb; font-family: inherit; font-size: 14px;
}
.profile-edit-form textarea { resize: vertical; min-height: 70px; }
.profile-save-btn {
  margin-top: 8px; padding: 10px 24px; border-radius: 999px; border: none;
  background: #2a2a2a; color: #fff; cursor: pointer; font-size: 14px; font-weight: 600;
}
.profile-save-btn:hover:not(:disabled) { background: #3a3a3a; }
.profile-save-btn:disabled { opacity: 0.6; cursor: not-allowed; }
.profile-save-msg { margin-top: 10px; font-size: 13px; }
.profile-save-msg--ok { color: #4ade80; }
.profile-section-header { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
.profile-section-header h2 { margin: 0; font-size: 18px; font-weight: 600; }
.accessories-link {
  color: #a78bfa;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  padding: 6px 12px;
  border-radius: 8px;
  background: rgba(124, 58, 237, 0.15);
  border: 1px solid rgba(124, 58, 237, 0.4);
  transition: all 0.2s;
}
.accessories-link:hover {
  background: rgba(124, 58, 237, 0.25);
  border-color: rgba(124, 58, 237, 0.6);
}
.equipped-accessories,
.owned-accessories {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
}

.equipped-item,
.owned-item {
  background: rgba(20,20,20,0.72);
  border: 1px solid rgba(255,255,255,0.09);
  border-radius: 12px;
  overflow: hidden;
}

.equipped-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
}

.owned-item {
  display: flex;
  flex-direction: column;
}

.owned-image {
  aspect-ratio: 1;
  background: linear-gradient(135deg, #2a2a2a, #1e1e1e);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.owned-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.owned-info {
  padding: 12px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.owned-info h4 {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: #fff;
}

.owned-type {
  font-size: 12px;
  color: #9ca3af;
}

.equipped-slot {
  font-weight: 600;
  color: #9ca3af;
  font-size: 13px;
}

.equipped-name {
  color: #d1d5db;
  font-size: 14px;
}

.equip-btn {
  padding: 8px 16px;
  border: none;
  border-radius: 6px;
  background: linear-gradient(135deg, #059669, #047857);
  color: #fff;
  font-weight: 600;
  font-size: 13px;
  cursor: pointer;
  transition: all 0.2s;
}

.equip-btn:hover {
  background: linear-gradient(135deg, #10b981, #059669);
}

.equipped-badge {
  padding: 8px 16px;
  border-radius: 6px;
  background: rgba(5, 150, 105, 0.2);
  color: #34d399;
  font-size: 13px;
  font-weight: 600;
  border: 1px solid rgba(5, 150, 105, 0.4);
}
.equipped-item {
  background: rgba(20,20,20,0.72);
  border: 1px solid rgba(255,255,255,0.09);
  border-radius: 12px;
  padding: 12px 16px;
  display: flex;
  align-items: center;
  gap: 12px;
}
.equipped-slot {
  font-weight: 600;
  color: #9ca3af;
  font-size: 13px;
}
.equipped-name {
  color: #d1d5db;
  font-size: 14px;
}
.empty { text-align: center; color: #9ca3af; font-size: 16px; margin: 40px 0 8px; }
.orders-list { display: flex; flex-direction: column; gap: 16px; }
.order-card {
  background: rgba(20,20,20,0.72); border: 1px solid rgba(255,255,255,0.09);
  border-radius: 16px; padding: 16px 20px;
}
.order-card__header { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; flex-wrap: wrap; }
.order-card__id { font-weight: 700; font-size: 15px; }
.order-card__date { font-size: 12px; color: #6b7280; }
.order-card__status {
  padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 600;
  background: rgba(34,197,94,0.12); color: #4ade80; border: 1px solid rgba(34,197,94,0.25);
}
.order-card__items { display: flex; flex-direction: column; gap: 8px; margin-bottom: 10px; }
.order-card__item { display: flex; align-items: center; gap: 10px; }
.order-card__item-img { width: 40px; height: 26px; object-fit: cover; border-radius: 4px; background: #1a1a1a; flex-shrink: 0; }
.order-card__item-name { flex: 1; font-size: 14px; color: #d1d5db; }
.order-card__item-price { font-size: 13px; color: #9ca3af; font-variant-numeric: tabular-nums; }
.order-card__total { text-align: right; font-size: 14px; color: #e5e7eb; border-top: 1px solid rgba(255,255,255,0.07); padding-top: 10px; }
</style>
