<template>
  <main class="pd-wrap">
    <Modal
      v-model="modal.show"
      :type="modal.type"
      :title="modal.title"
      :message="modal.message"
    />

    <div v-if="loading" style="text-align:center; padding: 48px 0; color:#aaa;">Загрузка...</div>

    <article v-else-if="product" class="pd-card">
      <div class="pd-hero">
        <img :src="imgSrc(product.img)" :alt="product.name" loading="eager">
      </div>
      <div class="pd-divider"></div>
      <div class="pd-panel">
        <h1 class="pd-title">{{ product.name }}</h1>
        <div class="pd-meta">
          <span class="pd-price-badge">{{ pointsDisplay }}</span>
          <span v-if="product.rating > 0" class="pd-rating">★ {{ Number(product.rating).toFixed(1) }}</span>
        </div>
        <p v-if="product.description" class="pd-desc">{{ product.description }}</p>
        <p v-else class="pd-desc pd-desc--empty">Описание скоро появится.</p>

        <!-- Категории -->
        <div v-if="product.categories && product.categories.length > 0" class="pd-categories">
          <span class="pd-label">Категории:</span>
          <RouterLink
            v-for="cat in product.categories"
            :key="cat.id"
            :to="`/category/${cat.slug}`"
            class="pd-category-badge"
          >{{ cat.name }}</RouterLink>
        </div>

        <!-- Теги -->
        <div v-if="product.tags && product.tags.length > 0" class="pd-tags">
          <span class="pd-label">Теги:</span>
          <span
            v-for="tag in product.tags"
            :key="tag.id"
            class="pd-tag-badge"
            :style="{ backgroundColor: tag.color, boxShadow: `0 0 8px 2px ${tag.color}40` }"
          >{{ tag.name }}</span>
        </div>

        <div class="pd-actions">
          <RouterLink to="/" class="pd-btn pd-btn-secondary">← К каталогу</RouterLink>

          <button
            v-if="isLoggedIn && !isInLibrary"
            type="button"
            class="pd-btn pd-btn-fav"
            :class="{ 'pd-btn-fav--active': isFavorite }"
            @click="toggleFavorite"
            :title="isFavorite ? 'Удалить из избранного' : 'Добавить в избранное'"
          >
            {{ isFavorite ? '♥ В избранном' : '♡ В избранное' }}
          </button>

          <RouterLink v-if="!isLoggedIn" to="/login" class="pd-btn pd-btn-primary">
            Войти, чтобы добавить или купить
          </RouterLink>

          <template v-else-if="isInLibrary">
            <button
              v-if="product.has_download"
              type="button"
              class="pd-btn pd-btn-primary"
              :disabled="downloading"
              @click="onDownload"
            >
              {{ downloading ? 'Скачивание...' : 'Скачать игру (.exe)' }}
            </button>
            <button type="button" class="pd-btn pd-btn-secondary" disabled>
              Уже в библиотеке
            </button>
          </template>

          <RouterLink v-else :to="`/checkout/${product.id}`" class="pd-btn pd-btn-primary">
            Получить за баллы
          </RouterLink>
        </div>
      </div>
    </article>

    <!-- Секция отзывов -->
    <section v-if="product" class="reviews-section">
      <h2 class="reviews-title">Отзывы</h2>

      <!-- Форма написания отзыва -->
      <div v-if="isLoggedIn && isInLibrary && !editingReview && !hasMyReview" class="review-form-wrap">
        <h3>Оставить отзыв</h3>
        <p v-if="reviewSuccess" class="review-msg review-msg--ok">{{ reviewSuccess }}</p>
        <p v-if="reviewError" class="review-msg review-msg--err">{{ reviewError }}</p>

        <div class="review-stars">
          <span
            v-for="n in 5"
            :key="n"
            class="review-star"
            :class="{ active: n <= reviewForm.rating }"
            @click="reviewForm.rating = n"
          >★</span>
        </div>

        <textarea
          v-model="reviewForm.body"
          class="review-textarea"
          placeholder="Напишите ваш отзыв..."
          rows="4"
          maxlength="2000"
        ></textarea>
        <button class="pd-btn pd-btn-primary review-submit" @click="submitReview" :disabled="submittingReview">
          {{ submittingReview ? 'Отправка...' : 'Отправить отзыв' }}
        </button>
      </div>

      <!-- Форма редактирования отзыва -->
      <div v-if="isLoggedIn && isInLibrary && editingReview" class="review-form-wrap">
        <h3>Редактировать отзыв</h3>
        <div class="review-stars">
          <span
            v-for="n in 5"
            :key="n"
            class="review-star"
            :class="{ active: n <= reviewForm.rating }"
            @click="reviewForm.rating = n"
          >★</span>
        </div>
        <textarea
          v-model="reviewForm.body"
          class="review-textarea"
          placeholder="Напишите ваш отзыв..."
          rows="4"
          maxlength="2000"
        ></textarea>
        <div style="display:flex;gap:8px">
          <button class="pd-btn pd-btn-primary review-submit" @click="submitReview" :disabled="submittingReview">
            {{ submittingReview ? 'Сохранение...' : 'Сохранить' }}
          </button>
          <button class="pd-btn pd-btn-secondary" @click="cancelEditReview" style="background:transparent;border:1px solid rgba(255,255,255,.2);color:#9ca3af">
            Отмена
          </button>
        </div>
      </div>

      <div v-else-if="isLoggedIn && !isInLibrary" class="review-login-prompt">
        Отзыв можно оставить только после приобретения этого товара.
      </div>

      <!-- Список отзывов -->
      <div v-if="loadingReviews" class="reviews-loading">Загрузка отзывов...</div>

      <div v-else-if="reviews.length === 0" class="reviews-empty">
        Отзывов пока нет. Станьте первым!
      </div>

      <div v-else class="reviews-list">
        <div v-for="r in reviews" :key="r.id" class="review-card">
          <div class="review-card__header">
            <span class="review-card__user">{{ r.user_login }}</span>
            <span class="review-card__stars">
              <span v-for="n in 5" :key="n" :class="n <= r.rating ? 'star-filled' : 'star-empty'">★</span>
            </span>
            <span class="review-card__date">{{ r.created_at }}</span>
          </div>
          <p class="review-card__body">{{ r.body }}</p>
          <div style="display:flex;gap:6px;margin-top:10px">
            <button
              v-if="isLoggedIn && r.user_id === userId?.value"
              class="review-card__edit"
              @click="startEditReview(reviews.find(r => r.id === myReviewId))"
            >Редактировать</button>
            <button
              v-if="canDeleteReview(r)"
              class="review-card__del"
              @click="deleteReview(r.id)"
            >Удалить</button>
          </div>
        </div>
      </div>
      <!-- Похожие товары -->
      <section v-if="similarProducts.length > 0" class="similar-section">
        <h2 class="similar-title">Похожие товары</h2>
        <div class="similar-grid">
          <RouterLink
            v-for="sp in similarProducts"
            :key="sp.id"
            :to="`/product/${sp.id}`"
            class="similar-card"
          >
            <img :src="imgSrc(sp.img)" :alt="sp.name" class="similar-card__img" loading="lazy">
            <div class="similar-card__body">
              <h3 class="similar-card__name">{{ sp.name }}</h3>
              <span class="similar-card__price">{{ formatPointsNum(sp.price) }} баллов</span>
            </div>
          </RouterLink>
        </div>
      </section>
    </section>

    <div v-else-if="!loading" style="text-align:center; padding:48px 0; color:#aaa;">
      <p>Продукт не найден.</p>
      <RouterLink to="/" class="pd-btn pd-btn-secondary" style="margin-top:16px;">← К каталогу</RouterLink>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import { apiPost, apiGet, apiDelete } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import Modal from '../components/Modal.vue';
import { useFavorites } from '../stores/favorites';

import { imgSrc } from '../utils/images';
import { downloadProductInstaller } from '../utils/download';

const { isFav, toggle: toggleFav, load: loadFavorites } = useFavorites();
const route = useRoute();
const productId = computed(() => Number(route.params.id));
const product = ref<any>(null);
const loading = ref(true);
const userLibrary = ref<number[]>([]);
const addingToLibrary = ref(false);
// const isFavorite = ref(false);
const isFavorite = computed(() => isFav(productId.value));

const reviews = ref<any[]>([]);
const loadingReviews = ref(false);
const reviewForm = ref({ rating: 5, body: '' });
const reviewSuccess = ref('');
const reviewError = ref('');
const submittingReview = ref(false);
const editingReview = ref(false);
const myReviewId = ref<number | null>(null); // ID своего отзыва
let reviewsPollingInterval: number | null = null;

const modal = ref({ show: false, type: 'error' as const, title: '', message: '' });
const showModal = (type: 'error' | 'success' | 'warning', title: string, message: string) => {
  modal.value = { show: true, type, title, message };
};

const { isLoggedIn, userId, isAdmin } = useAuth();
const toast = useToast();
const downloading = ref(false);

const onDownload = async () => {
  if (!product.value?.id) return;
  downloading.value = true;
  try {
    await downloadProductInstaller(
      product.value.id,
      product.value.download_name || `${product.value.name}.exe`,
    );
    toast.success('Загрузка началась.');
  } catch (e: unknown) {
    const msg = e instanceof Error ? e.message : 'Ошибка скачивания';
    toast.error(msg);
  } finally {
    downloading.value = false;
  }
};

const canDeleteReview = (r: any) => isAdmin.value || (isLoggedIn.value && r.user_id === userId?.value);

const logProductView = async (id: number) => {
  if (!isLoggedIn.value || !id) return;
  try {
    await apiPost(`/api/gamification/product-view/${id}`);
  } catch {
    // silent
  }
};

const fetchProduct = async () => {
  try {
    const response = await apiGet(`/api/products/${productId.value}`);
    if (response.ok) {
      product.value = await response.json();
      if (product.value?.id) {
        logProductView(product.value.id);
      }
    }
  } catch (error) {
    console.error('Failed to fetch product:', error);
  } finally {
    loading.value = false;
  }
};

const fetchUserLibrary = async () => {
  if (!isLoggedIn.value) { userLibrary.value = []; return; }
  try {
    const response = await apiGet('/api/user/library');
    if (response.ok) {
      const libraryData = await response.json();
      userLibrary.value = libraryData.map((item: any) => item.id);
    }
  } catch { userLibrary.value = []; }
};

// const fetchFavoriteStatus = async () => {
//   if (!isLoggedIn.value) { isFavorite.value = false; return; }
//   try {
//     const res = await apiGet('/api/favorites/ids');
//     if (res.ok) {
//       const ids: number[] = await res.json();
//       isFavorite.value = ids.includes(productId);
//     }
//   } catch {}
// };

const fetchReviews = async () => {
  loadingReviews.value = true;
  try {
    const res = await apiGet(`/api/products/${productId.value}/reviews`);
    if (res.ok) {
      const data = await res.json();
      console.log('[Reviews] Raw data:', data);
      reviews.value = data;
      // Найти свой отзыв
      if (userId.value) {
        const myRev = data.find((r: any) => r.user_id === userId.value);
        myReviewId.value = myRev ? myRev.id : null;
        console.log('[Reviews] userId:', userId.value, 'myReviewId:', myReviewId.value, 'hasMyReview:', myReviewId.value !== null);
      } else {
        console.log('[Reviews] userId is null, cannot check my review');
      }
    }
  } catch (e) {
    console.error('[Reviews] Error:', e);
  } finally {
    loadingReviews.value = false;
  }
};

// const toggleFavorite = async () => {
//   try {
//     const res = await apiPost('/api/favorites/toggle', { product_id: productId.value });
//     if (res.ok) {
//       const data = await res.json();
//       isFavorite.value = data.status === 'added';
//       if (isFavorite.value) {
//         toast.success('Добавлено в избранное ♥');
//       } else {
//         toast.info('Удалено из избранного');
//       }
//     }
//   } catch {}
// };

const toggleFavorite = async () => {
  const result = await toggleFav(productId.value);
  if (result === 'added') toast.success('Добавлено в избранное ♥');
  else if (result === 'removed') toast.info('Удалено из избранного');
};

    const submitReview = async () => {
  reviewSuccess.value = '';
  reviewError.value = '';
  if (!reviewForm.value.body.trim()) { reviewError.value = 'Напишите текст отзыва.'; return; }

  submittingReview.value = true;
  try {
    const res = await apiPost(`/api/products/${productId.value}/reviews`, {
      rating: reviewForm.value.rating,
      body: reviewForm.value.body,
    });
    const data = await res.json();
    if (res.ok) {
      toast.success('Отзыв успешно опубликован!');
      reviewForm.value = { rating: 5, body: '' };
      editingReview.value = false;
      // Устанавливаем myReviewId сразу из ответа API, не дожидаясь fetchReviews
      if (data.review?.id) {
        myReviewId.value = data.review.id;
      }
      // Обновляем библиотеку и список отзывов
      await fetchUserLibrary();
      await fetchReviews();
    } else {
      if (data.errors) {
        reviewError.value = Object.values(data.errors).flat().join(' ');
      } else {
        reviewError.value = data.message || 'Ошибка при отправке отзыва.';
      }
      toast.error(reviewError.value);
    }
  } catch { reviewError.value = 'Сетевая ошибка.'; toast.error('Сетевая ошибка.'); }
  finally { submittingReview.value = false; }
};

const startEditReview = (r: any) => {
  if (!r) { console.error('[Review] No review found'); return; }
  console.log('[Review] Starting edit for review:', r);
  reviewForm.value = { rating: r.rating, body: r.body };
  editingReview.value = true;
  reviewSuccess.value = '';
  reviewError.value = '';
};

const cancelEditReview = () => {
  editingReview.value = false;
  reviewForm.value = { rating: 5, body: '' };
  reviewSuccess.value = '';
  reviewError.value = '';
};

const deleteReview = async (id: number) => {
  try {
    const res = await apiDelete(`/api/reviews/${id}`);
    if (res.ok) {
      toast.info('Отзыв удалён.');
      await fetchReviews();
    }
  } catch {}
};

const isInLibrary = computed(() => userLibrary.value.includes(productId.value));
const hasMyReview = computed(() => myReviewId.value !== null);

const pointsDisplay = computed(() => {
  if (!product.value) return '';
  return `${new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(product.value.price || 0)} баллов`;
});

const similarProducts = ref<any[]>([]);

const fetchSimilar = async () => {
  try {
    const res = await apiGet(`/api/products/${productId.value}/similar`);
    if (res.ok) similarProducts.value = await res.json();
  } catch {}
};

const formatPointsNum = (p: number) =>
  new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(p);

const loadAll = () => {
  product.value = null;
  similarProducts.value = [];
  reviews.value = [];
  loading.value = true;
  reviewSuccess.value = '';
  reviewError.value = '';
  fetchProduct();
  fetchUserLibrary();
  if (isLoggedIn.value) loadFavorites();
  fetchReviews();
  fetchSimilar();
};

watch(isLoggedIn, () => {
  fetchUserLibrary();
  fetchReviews(); // Обновляем отзывы когда пользователь входит/выходит
});

watch(userId, (newUserId) => {
  if (newUserId) {
    console.log('[ProductPage] userId changed to:', newUserId, 'fetching reviews');
    fetchReviews();
  }
});

watch(() => route.params.id, () => {
  window.scrollTo({ top: 0, behavior: 'smooth' });
  loadAll();
});

const retryFindMyReview = async () => {
  // Если userId уже есть, но myReviewId не найден - попробуем перезапросить
  if (userId.value && myReviewId.value === null && reviews.value.length > 0) {
    console.log('[Reviews] Retrying to find my review for userId:', userId.value);
    const myRev = reviews.value.find((r: any) => r.user_id === userId.value);
    if (myRev) {
      myReviewId.value = myRev.id;
      console.log('[Reviews] Found my review on retry:', myReviewId.value);
    }
  }
};

onMounted(() => {
  console.log('[ProductPage] Mounted, userId:', userId.value);
  // Prefetch API для ускорения загрузки
  if (isLoggedIn.value) {
    apiGet('/api/user/library');
  }
  loadAll();
  
  // Автоматическое обновление отзывов каждые 10 секунд
  reviewsPollingInterval = setInterval(() => {
    console.log('[Reviews] Polling...');
    fetchReviews();
  }, 10000) as unknown as number;
  
  // Если userId появился с задержкой - найдём свой отзыв повторно
  setTimeout(retryFindMyReview, 2000);
});

onUnmounted(() => {
  if (reviewsPollingInterval) {
    clearInterval(reviewsPollingInterval);
    reviewsPollingInterval = null;
  }
});
</script>

<style scoped>
/* Hero image - квадратная слева, текст справа */
.pd-card {
  display: flex;
  flex-direction: row;
  align-items: stretch;
  gap: 0;
  max-width: 800px;
  margin: 0 auto;
  background: rgba(20,20,20,0.72);
  border: 1px solid rgba(255,255,255,0.10);
  border-radius: 16px;
  overflow: hidden;
}
.pd-hero {
  width: 340px;
  min-width: 340px;
  height: 340px;
  overflow: hidden;
  background: linear-gradient(135deg, #0e0e0e 0%, #1a1a2e 100%);
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 16px 0 0 16px;
}
.pd-hero img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.4s ease;
}
.pd-card:hover .pd-hero img {
  transform: scale(1.03);
}
.pd-divider { display: none; }
.pd-panel {
  flex: 1;
  padding: 24px;
  display: flex;
  flex-direction: column;
}

/* Similar products */
.similar-section { margin-top: 48px; }
.similar-title {
  font-size: 20px;
  font-family: var(--font-display);
  margin-bottom: 18px;
}
.similar-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 16px;
}
.similar-card {
  background: rgba(20,20,20,0.72);
  border: 1px solid rgba(255,255,255,0.09);
  border-radius: 14px;
  overflow: hidden;
  text-decoration: none;
  transition: transform 0.2s, box-shadow 0.2s;
  display: block;
}
.similar-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 16px 40px rgba(0,0,0,0.5);
  border-color: rgba(255,255,255,0.16);
}
.similar-card__img {
  width: 100%;
  height: 110px;
  object-fit: cover;
  display: block;
}
.similar-card__body { padding: 10px 12px 12px; }
.similar-card__name {
  font-size: 13px;
  font-weight: 600;
  color: #e5e7eb;
  margin-bottom: 6px;
}
.similar-card__price { font-size: 12px; color: #9ca3af; }

/* Categories & Tags on product page */
.pd-categories, .pd-tags {
  margin-top: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.pd-label {
  font-size: 13px;
  color: #9ca3af;
  font-weight: 500;
}
.pd-category-badge {
  color: #60a5fa;
  background: rgba(96,165,250,0.12);
  border: 1px solid rgba(96,165,250,0.25);
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
  transition: background 0.15s;
}
.pd-category-badge:hover {
  background: rgba(96,165,250,0.22);
}
.pd-tag-badge {
  color: white;
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 600;
}
.pd-rating {
  margin-left: 10px;
  background: rgba(251,191,36,0.12);
  color: #fbbf24;
  border: 1px solid rgba(251,191,36,0.25);
  border-radius: 999px;
  padding: 2px 12px;
  font-size: 13px;
  font-weight: 700;
}
.pd-btn-fav {
  padding: 10px 22px;
  border-radius: 999px;
  border: 1px solid rgba(255,255,255,0.18);
  background: rgba(255,255,255,0.06);
  color: #d1d5db;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: background 0.2s, color 0.2s, border-color 0.2s;
}
.pd-btn-fav--active {
  background: rgba(239,68,68,0.14);
  color: #f87171;
  border-color: rgba(239,68,68,0.35);
}
.pd-btn-fav:hover:not(.pd-btn-fav--active) {
  background: rgba(255,255,255,0.10);
}

/* Reviews */
.reviews-section {
  max-width: 820px;
  margin: 40px auto 60px;
  padding: 0 8px;
  color: #f9fafb;
}
.reviews-title {
  font-size: 22px;
  font-family: var(--font-display);
  margin-bottom: 24px;
}
.review-form-wrap {
  background: rgba(20,20,20,0.72);
  border: 1px solid rgba(255,255,255,0.10);
  border-radius: 16px;
  padding: 20px 24px 24px;
  margin-bottom: 32px;
}
.review-form-wrap h3 { font-size: 16px; margin-bottom: 14px; }
.review-stars { display: flex; gap: 6px; margin-bottom: 14px; cursor: pointer; }
.review-star { font-size: 28px; color: #4b5563; transition: color 0.15s; }
.review-star.active { color: #fbbf24; }
.review-textarea {
  width: 100%;
  box-sizing: border-box;
  background: rgba(0,0,0,0.28);
  border: 1px solid rgba(255,255,255,0.14);
  border-radius: 10px;
  color: #e5e7eb;
  font-family: inherit;
  font-size: 14px;
  padding: 10px 12px;
  resize: vertical;
  margin-bottom: 14px;
}
.review-textarea:focus { outline: none; border-color: rgba(255,255,255,0.3); }
.review-submit { margin-top: 0; }
.review-msg { font-size: 13px; margin-bottom: 10px; }
.review-msg--ok { color: #4ade80; }
.review-msg--err { color: #f87171; }
.review-login-prompt {
  color: #9ca3af;
  font-size: 14px;
  margin-bottom: 24px;
}
.review-login-prompt a { color: #60a5fa; text-decoration: underline; }
.reviews-loading, .reviews-empty {
  color: #9ca3af;
  padding: 24px 0;
  font-size: 14px;
}
.reviews-list { display: flex; flex-direction: column; gap: 16px; }
.review-card {
  background: rgba(20,20,20,0.72);
  border: 1px solid rgba(255,255,255,0.09);
  border-radius: 14px;
  padding: 16px 20px;
}
.review-card__header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 10px;
  flex-wrap: wrap;
}
.review-card__user { font-weight: 600; font-size: 14px; }
.review-card__stars { font-size: 16px; letter-spacing: 1px; }
.star-filled { color: #fbbf24; }
.star-empty { color: #374151; }
.review-card__date { font-size: 12px; color: #6b7280; margin-left: auto; }
.review-card__body { font-size: 14px; color: #d1d5db; line-height: 1.6; }
.review-card__del {
  margin-top: 10px;
  background: none;
  border: 1px solid rgba(239,68,68,0.3);
  color: #f87171;
  border-radius: 999px;
  padding: 3px 14px;
  font-size: 12px;
  cursor: pointer;
  transition: background 0.15s;
}
.review-card__del:hover { background: rgba(239,68,68,0.10); }
.review-card__edit {
  background: none;
  border: 1px solid rgba(96,165,250,0.3);
  color: #60a5fa;
  border-radius: 999px;
  padding: 3px 14px;
  font-size: 12px;
  cursor: pointer;
  transition: background 0.15s;
}
.review-card__edit:hover { background: rgba(96,165,250,0.10); }
</style>
