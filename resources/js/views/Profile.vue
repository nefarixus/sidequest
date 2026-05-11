<template>
  <div v-if="loading" class="profile-container" style="padding: 60px 0; text-align:center; color:#9ca3af;">
    Загрузка...
  </div>

  <div v-else-if="!isLoggedIn" class="profile-container" style="padding: 60px 0; text-align:center;">
    <p>Пожалуйста, <RouterLink to="/login" class="nav-text">войдите</RouterLink>, чтобы просмотреть профиль.</p>
  </div>

  <main v-else class="profile-container">
    <!-- Шапка профиля -->
    <div class="profile-header">
      <div class="profile-avatar-wrapper">
        <img v-if="user.avatar" :src="`/images/${user.avatar}`" alt="Avatar" class="profile-avatar-img">
        <div v-else class="profile-avatar">{{ userInitial }}</div>
        <label class="profile-avatar-upload" title="Сменить аватар">
          <input type="file" accept="image/*" @change="onAvatarChange" hidden>
          ✎
        </label>
      </div>
      <div class="profile-info">
        <h1>{{ user.login }}</h1>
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
            <span class="profile-stat-label">Заказов</span>
            <span class="profile-stat-value">{{ orders.length }}</span>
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

    <!-- Вкладки -->
    <div class="profile-tabs">
      <button class="profile-tab" :class="{ 'profile-tab--active': activeTab === 'library' }" @click="activeTab = 'library'">Библиотека</button>
      <button class="profile-tab" :class="{ 'profile-tab--active': activeTab === 'orders' }" @click="activeTab = 'orders'">История заказов</button>
    </div>

    <!-- TAB: Library -->
    <div v-if="activeTab === 'library'">
      <div class="profile-section-header">
        <h2>Моя библиотека</h2>
        <div class="profile-section-meta">{{ library.length }} из {{ totalProducts }} приложений</div>
      </div>

      <template v-if="library.length === 0">
        <p class="empty">Вы ещё не добавили ни одного приложения.</p>
        <p class="empty-sub"><RouterLink to="/" class="nav-text">На главную</RouterLink></p>
      </template>

      <div v-else class="game-grid">
        <RouterLink v-for="game in library" :key="game.id" :to="`/product/${game.id}`" class="game-card">
          <img :src="`/images/${game.img}`" :alt="game.name" class="game-img">
          <div class="game-name">{{ game.name }}</div>
        </RouterLink>
      </div>
    </div>

    <!-- TAB: Orders -->
    <div v-if="activeTab === 'orders'">
      <div class="profile-section-header">
        <h2>История заказов</h2>
      </div>

      <div v-if="orders.length === 0" class="empty">У вас пока нет заказов.</div>

      <div v-else class="orders-list">
        <div v-for="order in orders" :key="order.id" class="order-card">
          <div class="order-card__header">
            <span class="order-card__id">Заказ #{{ order.id }}</span>
            <span class="order-card__date">{{ order.created_at }}</span>
            <span class="order-card__status" :class="`order-card__status--${order.status}`">{{ order.status === 'paid_test' ? 'Оплачен' : order.status }}</span>
          </div>
          <div class="order-card__items">
            <div v-for="item in order.items" :key="item.product_id" class="order-card__item">
              <img v-if="item.product_img" :src="`/images/${item.product_img}`" :alt="item.product_name" class="order-card__item-img">
              <span class="order-card__item-name">{{ item.product_name }}</span>
              <span class="order-card__item-price">{{ formatPrice(item.price_at_purchase) }} ₽</span>
            </div>
          </div>
          <div class="order-card__total">
            Итого: <strong>{{ formatPrice(order.total) }} ₽</strong>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { apiGet, apiPost, apiPostForm } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';

const library = ref<any[]>([]);
const totalProducts = ref(0);
const orders = ref<any[]>([]);
const loading = ref(true);
const { isLoggedIn, userLogin, userEmail, userId, setUser } = useAuth();
const toast = useToast();
const activeTab = ref('library');

const user = ref<any>({ login: '', bio: '', avatar: null, reviews_count: 0 });
const editForm = ref({ login: '', bio: '' });
const savingProfile = ref(false);
const saveMessage = ref('');
const saveOk = ref(false);

const userInitial = computed(() => {
  const name = user.value.login || userEmail.value;
  return name ? name.slice(0, 2).toUpperCase() : '??';
});

// Load full user data
const fetchUserData = async () => {
  try {
    const res = await apiGet('/api/user');
    if (res.ok) {
      user.value = await res.json();
      editForm.value.login = user.value.login || '';
      editForm.value.bio = user.value.bio || '';
    }
  } catch {}
};

const fetchTotalProducts = async () => {
  try {
    const res = await apiGet('/api/products/count');
    if (res.ok) {
      const data = await res.json();
      totalProducts.value = data.total ?? 0;
    }
  } catch {}
};

const fetchLibrary = async () => {
  if (!isLoggedIn.value) { library.value = []; return; }
  try {
    const res = await apiGet('/api/user/library');
    if (res.ok) library.value = await res.json();
  } catch { library.value = []; }
};

const fetchOrders = async () => {
  if (!isLoggedIn.value) { orders.value = []; return; }
  try {
    const res = await apiGet('/api/user/orders');
    if (res.ok) orders.value = await res.json();
  } catch { orders.value = []; }
};

const saveProfile = async () => {
  savingProfile.value = true;
  saveMessage.value = '';
  try {
    const res = await apiPost('/api/user/profile', {
      _method: 'PUT',
      login: editForm.value.login,
      bio: editForm.value.bio,
    }, true); // use raw POST
    const data = await res.json();
    if (res.ok) {
      saveMessage.value = 'Профиль обновлён!';
      saveOk.value = true;
      toast.success('Профиль обновлён!');
      user.value = data.user;
      // Update auth store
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

const onAvatarChange = async (e: Event) => {
  const input = e.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;

  const fd = new FormData();
  fd.append('avatar', file);
  try {
    const res = await apiPostForm('/api/user/avatar', fd);
    if (res.ok) {
      const data = await res.json();
      user.value.avatar = data.avatar_url?.replace('/images/', '');
      toast.success('Аватар обновлён!');
    } else {
      const err = await res.json().catch(() => ({}));
      toast.error(err.message || 'Не удалось загрузить аватар.');
    }
  } catch { toast.error('Ошибка при загрузке аватара.'); }
};

const formatPrice = (p: number) =>
  new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(p);

watch(isLoggedIn, (val) => {
  if (val) { fetchLibrary(); fetchOrders(); }
  else { library.value = []; orders.value = []; }
});

onMounted(async () => {
  await Promise.all([fetchUserData(), fetchTotalProducts(), fetchLibrary(), fetchOrders()]);
  loading.value = false;
});
</script>

<style scoped>
.profile-container {
  max-width: 1120px;
  margin: 56px auto 72px;
  padding: 32px 32px 40px;
  border-radius: 32px;
  background: #0f0f0f;
  border: 1px solid rgba(255, 255, 255, 0.10);
  box-shadow: 0 40px 80px rgba(0, 0, 0, 0.75);
  color: #f9fafb;
}
.profile-header { display: flex; align-items: center; gap: 24px; margin-bottom: 28px; }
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

/* Tabs */
.profile-tabs { display: flex; gap: 8px; margin-bottom: 20px; }
.profile-tab {
  padding: 8px 22px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.14);
  background: rgba(255,255,255,0.04); color: #9ca3af; cursor: pointer; font-size: 14px;
  font-weight: 600; transition: all 0.15s;
}
.profile-tab:hover { background: rgba(255,255,255,0.08); color: #e5e7eb; }
.profile-tab--active { background: rgba(255,255,255,0.12); color: #fff; border-color: rgba(255,255,255,0.30); }

.profile-section-header { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
.profile-section-header h2 { margin: 0; font-size: 18px; font-weight: 600; }
.profile-section-meta { font-size: 13px; color: #9ca3af; }
.empty { text-align: center; color: #9ca3af; font-size: 16px; margin: 40px 0 8px; }
.empty-sub { text-align: center; color: #6b7280; font-size: 13px; }
.game-grid { margin-top: 8px; display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 18px; }
.game-card {
  background: #141414; border-radius: 16px; overflow: hidden; border: 1px solid rgba(255,255,255,0.10);
  box-shadow: 0 20px 40px rgba(0,0,0,0.65); transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s; text-decoration: none; display: block;
}
.game-card:hover { transform: translateY(-3px); box-shadow: 0 28px 60px rgba(0,0,0,0.75); border-color: rgba(255,255,255,0.16); }
.game-img { width: 100%; height: 126px; object-fit: cover; display: block; }
.game-name { padding: 10px 12px 12px; text-align: center; font-size: 14px; font-weight: 500; color: #e5e7eb; }

/* Orders */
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