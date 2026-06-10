<template>
  <main class="checkout-page">
    <h1 class="checkout-page-title">Оформление</h1>

    <div v-if="loading" style="text-align:center; padding: 32px 0; color:#aaa;">Загрузка...</div>

    <div v-else-if="!isLoggedIn" style="text-align:center; padding: 32px 0; color:#aaa;">
      <p>Чтобы получить игру за баллы, необходимо <RouterLink to="/login" class="nav-text">войти</RouterLink>.</p>
    </div>

    <template v-else-if="product">
      <p v-if="error" class="checkout-err">{{ error }}</p>
      <p v-if="paid" class="checkout-success">{{ paidMessage }}</p>

      <div class="checkout-card">
        <div class="checkout-card__media">
          <img :src="imgSrc(product.img)" :alt="product.name" loading="eager">
        </div>
        <div class="checkout-card__divider"></div>
        <div class="checkout-card__body">
          <h2 class="checkout-card__title">{{ product.name }}</h2>
          <p v-if="product.description" class="checkout-card__desc">{{ product.description }}</p>
          <p v-else class="checkout-card__desc">Описание скоро появится.</p>

          <div class="checkout-card__row">
            <span>Стоимость:</span>
            <span class="checkout-price-badge">{{ formatPoints(product.price) }} баллов</span>
          </div>

          <p class="checkout-hint">Оплата происходит внутренними баллами аккаунта.</p>

          <button
            v-if="!paid"
            type="button"
            class="checkout-btn"
            @click="completePayment"
            :disabled="processing"
          >{{ processing ? 'Обработка...' : 'Получить за баллы' }}</button>
        </div>
      </div>

      <p class="checkout-back">
        <RouterLink :to="`/product/${product.id}`">← Назад к карточке</RouterLink>
      </p>
    </template>

    <div v-else style="text-align:center; padding: 32px 0; color:#aaa;">
      <p>Продукт не найден.</p>
      <RouterLink to="/" class="pd-btn pd-btn-secondary" style="margin-top:16px;">← К каталогу</RouterLink>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';

import { imgSrc } from '../utils/images';
import { useRoute, useRouter, RouterLink } from 'vue-router';
import { apiPost, apiGet, invalidateGetCache } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';

const route = useRoute();
const router = useRouter();
const productId = Number(route.params.id);
const product = ref<any>(null);
const loading = ref(true);
const processing = ref(false);
const paid = ref(false);
const paidMessage = ref('');
const error = ref('');

const { isLoggedIn, refreshPointsBalance } = useAuth();
const toast = useToast();

const fetchProduct = async () => {
  try {
    const response = await apiGet(`/api/products/${productId}`);
    if (response.ok) {
      product.value = await response.json();
    }
  } catch (err) {
    console.error('Failed to fetch product:', err);
  }
};

const formatPoints = (price: number) =>
  new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(price || 0);

const completePayment = async () => {
  if (!product.value) return;

  processing.value = true;
  error.value = '';

  try {
    const response = await apiPost('/api/checkout', { product_id: productId });
    const data = await response.json();

    if (response.ok) {
      paid.value = true;
      paidMessage.value = data.message || 'Игра успешно получена за баллы.';
      toast.success('Игра получена за баллы!');
      
      // Refresh user's points balance and invalidate caches
      await refreshPointsBalance();
      
      // Invalidate caches for library and related data to ensure dynamic updates
      invalidateGetCache();
      invalidateGetCache('GET:/api/user');
      invalidateGetCache('GET:/api/user/library');
      invalidateGetCache('GET:/api/favorites');
      invalidateGetCache('GET:/api/favorites/ids');
      
      // Navigate to library after a delay
      setTimeout(() => router.push('/library'), 2000);
    } else {
      error.value = data.message || 'Ошибка при обработке платежа.';
      toast.error(error.value);
    }
  } catch (err) {
    error.value = 'Произошла ошибка при обработке платежа.';
    toast.error(error.value);
  } finally {
    processing.value = false;
  }
};

onMounted(async () => {
  await fetchProduct();
  loading.value = false;
});

useAutoRefresh(async ({ silent }) => {
  if (!silent) loading.value = true;
  await fetchProduct();
  if (!silent) loading.value = false;
}, RefreshPresets.product);

// Prefetch library data while user is viewing checkout
if (isLoggedIn.value) {
  apiGet('/api/user/library');
}
</script>

<style scoped>
.checkout-page {
  max-width: 520px;
  margin: 0 auto;
  padding: 24px 16px 48px;
}

.checkout-page-title {
  font-size: 26px;
  font-family: var(--font-display);
  font-weight: 700;
  color: #fff;
  margin: 0 0 24px;
}

.checkout-card {
  background: rgba(20, 20, 20, 0.85);
  border-radius: 18px;
  overflow: hidden;
  border: 1px solid rgba(55, 65, 81, 0.9);
  box-shadow: 0 28px 60px rgba(15, 23, 42, 0.9);
  margin-bottom: 20px;
}

.checkout-card__media {
  width: 100%;
  height: 200px;
  background: linear-gradient(135deg, #0e0e0e 0%, #1a1a2e 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  border-radius: 18px 18px 0 0;
}

.checkout-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.checkout-card__divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.08);
}

.checkout-card__body {
  padding: 22px 24px;
}

.checkout-card__title {
  font-size: 20px;
  font-family: var(--font-display);
  font-weight: 700;
  color: #f9fafb;
  margin: 0 0 10px;
}

.checkout-card__desc {
  font-size: 14px;
  color: #9ca3af;
  margin: 0 0 16px;
  line-height: 1.5;
}

.checkout-card__row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 0;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  margin-bottom: 14px;
}

.checkout-card__row span:first-child {
  color: #d1d5db;
  font-size: 14px;
}

.checkout-price-badge {
  font-size: 16px;
  font-weight: 600;
  color: #a78bfa;
  font-family: var(--font-display);
}

.checkout-hint {
  font-size: 12px;
  color: #6b7280;
  margin: 0 0 16px;
}

.checkout-btn {
  width: 100%;
  padding: 14px 24px;
  border-radius: 12px;
  border: none;
  background: linear-gradient(135deg, #7c3aed, #3b82f6);
  color: #fff;
  font-size: 15px;
  font-weight: 600;
  font-family: var(--font-display);
  cursor: pointer;
  transition: opacity 0.2s, transform 0.15s;
}

.checkout-btn:hover:not(:disabled) {
  opacity: 0.9;
  transform: translateY(-1px);
}

.checkout-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.checkout-err {
  color: #fca5a5;
  font-size: 14px;
  margin: 0 0 16px;
  padding: 12px;
  background: rgba(239, 68, 68, 0.1);
  border-radius: 8px;
  border: 1px solid rgba(239, 68, 68, 0.2);
}

.checkout-success {
  color: #86efac;
  font-size: 14px;
  margin: 0 0 16px;
  padding: 12px;
  background: rgba(34, 197, 94, 0.1);
  border-radius: 8px;
  border: 1px solid rgba(34, 197, 94, 0.2);
}

.checkout-back {
  text-align: center;
}

.checkout-back a {
  color: #9ca3af;
  font-size: 14px;
  text-decoration: none;
  transition: color 0.2s;
}

.checkout-back a:hover {
  color: #d1d5db;
}
</style>