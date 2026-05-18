<template>
  <main class="checkout-page">
    <h1 class="checkout-page-title">Оформление</h1>

    <div v-if="loading" style="text-align:center; padding: 32px 0; color:#aaa;">Загрузка...</div>

    <div v-else-if="!isLoggedIn" style="text-align:center; padding: 32px 0; color:#aaa;">
      <p>Чтобы получить игру за баллы, необходимо <RouterLink to="/login" class="nav-text">войти</RouterLink>.</p>
    </div>

    <template v-else-if="product">
      <p v-if="error" class="checkout-err">{{ error }}</p>
      <p v-if="paid" class="checkout-err" style="color:#86efac;">{{ paidMessage }}</p>

      <div class="checkout-card">
        <div class="checkout-card__media">
          <img :src="imgSrc(product.img)" :alt="product.name" style="object-fit: cover; width: 100%; height: 220px;">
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
</script>

<style scoped>
/* All styles are handled by global style.css */
</style>