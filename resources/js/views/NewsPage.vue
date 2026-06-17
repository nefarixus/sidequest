<template>
  <main class="news-page">
    <div v-if="loading" class="news-loading">Загрузка...</div>

    <template v-else>
      <header class="news-hero">
        <p class="news-hero__eyebrow">Актуальное</p>
        <h1 class="news-hero__title">Новости и статьи</h1>
        <p class="news-hero__lead">
          Обновления каталога, советы по VR и заметки команды СайдКвест — коротко и по делу.
        </p>
      </header>

      <div v-if="news.length === 0" class="news-empty">
        <p>Новостей пока нет.</p>
      </div>

      <div v-else class="news-grid">
        <article v-for="item in news" :key="item.id" class="news-card">
          <div class="news-card__visual">
            <div class="news-card__placeholder" aria-hidden="true">
              <span class="news-card__placeholder-mark">◇</span>
            </div>
            <img
              v-if="item.img"
              class="news-card__img"
              :src="imgSrc(item.img)"
              :alt="item.title"
              @error="onImgError"
            >
            <div class="news-card__visual-overlay" aria-hidden="true" />
          </div>

          <div class="news-card__inner">
            <time class="news-card__time" :datetime="item.published_at || undefined">
              {{ formatDate(item.published_at) }}
            </time>
            <h2 class="news-card__title">{{ item.title }}</h2>
            <div class="news-card__content">
              <p class="news-card__excerpt">{{ excerpt(item.body) }}</p>
            </div>
            <div class="news-card__footer">
              <span v-if="item.author?.login" class="news-card__author">{{ item.author.login }}</span>
              <button
                v-if="item.body.length > 200"
                type="button"
                class="news-card__toggle"
                @click="openModal(item)"
              >
                Читать полностью
              </button>
            </div>
          </div>
        </article>
      </div>
    </template>

    <!-- Модальное окно для полной новости -->
    <Teleport to="body">
      <Transition name="news-modal">
        <div v-if="selectedNews" class="news-modal-overlay" @click.self="closeModal">
          <div class="news-modal-box">
            <button class="news-modal-close" @click="closeModal" aria-label="Закрыть">✕</button>
            
            <div v-if="selectedNews.img" class="news-modal-img-wrap">
              <img :src="imgSrc(selectedNews.img)" :alt="selectedNews.title" class="news-modal-img" />
            </div>
            
            <div class="news-modal-body">
              <time class="news-modal-time" :datetime="selectedNews.published_at || undefined">
                {{ formatDate(selectedNews.published_at) }}
              </time>
              <h2 class="news-modal-title">{{ selectedNews.title }}</h2>
              <div class="news-modal-text">{{ selectedNews.body }}</div>
              <div v-if="selectedNews.author?.login" class="news-modal-author">
                Автор: {{ selectedNews.author.login }}
              </div>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useAuth } from '../stores/auth';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';

const news = ref<any[]>([]);
const loading = ref(true);
const selectedNews = ref<any>(null);
const { isLoggedIn } = useAuth();

const fetchNews = async () => {
  try {
    const res = await apiGet('/api/news');
    if (res.ok) {
      news.value = await res.json();
    } else if (res.status !== 503) {
      news.value = [];
    }
  } catch {
    news.value = [];
  } finally {
    loading.value = false;
  }
};

const excerpt = (s: string) => (s.length > 160 ? `${s.slice(0, 160)}…` : s);
const formatDate = (d: string) => {
  if (!d) return '';
  return new Date(d).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric' });
};
const onImgError = (e: Event) => {
  (e.target as HTMLImageElement).style.display = 'none';
};

const markAsRead = async (id: number) => {
  if (isLoggedIn.value) {
    try {
      await apiPost(`/api/gamification/news/${id}/read`);
    } catch {
      // silent
    }
  }
};

const openModal = (item: any) => {
  selectedNews.value = item;
  markAsRead(item.id);
  document.body.style.overflow = 'hidden';
};

const closeModal = () => {
  selectedNews.value = null;
  document.body.style.overflow = '';
};

const markNewsAsRead = () => {
  try {
    localStorage.setItem('news_last_seen_at', new Date().toISOString());
  } catch {}
};

onMounted(() => {
  fetchNews().then(markNewsAsRead);
});

useAutoRefresh(async ({ silent }) => {
  await fetchNews();
  if (!silent) markNewsAsRead();
}, RefreshPresets.static);
</script>

<style scoped>
.news-page {
  margin: 0 auto 72px;
  max-width: 1200px;
  color: #f9fafb;
}

.news-loading {
  text-align: center;
  padding: 48px 0;
  color: #9ca3af;
}

.news-hero {
  margin-bottom: 40px;
  margin-top: 40px;
  padding: 28px;
  border-bottom: 1px solid rgba(168, 85, 247, .22);
  background: linear-gradient(180deg, rgba(124, 58, 237, .08) 0%, transparent 100%);
  border-radius: 0 0 20px 20px;
}

.news-hero__eyebrow {
  margin: 0 0 8px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: #c4b5fd;
}

.news-hero__title {
  margin: 0 0 12px;
  font-size: clamp(26px, 4vw, 34px);
  font-family: var(--font-display);
  font-weight: 700;
  line-height: 1.15;
}

.news-hero__lead {
  margin: 0;
  max-width: 520px;
  font-size: 15px;
  line-height: 1.65;
  color: rgba(229, 231, 235, 0.72);
}

.news-empty {
  text-align: center;
  color: #9ca3af;
  padding: 48px 16px;
}

.news-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr));
  gap: 22px;
  align-items: stretch;
}

.news-card {
  display: flex;
  flex-direction: column;
  border-radius: 18px;
  overflow: hidden;
  background: linear-gradient(145deg, rgba(28, 28, 32, 0.98) 0%, rgba(18, 18, 22, 1) 100%);
  border: 1px solid rgba(255, 255, 255, 0.08);
  box-shadow:
    0 4px 24px rgba(0, 0, 0, 0.35),
    0 0 0 1px rgba(124, 58, 237, 0.06) inset;
  transition:
    transform 0.28s ease,
    border-color 0.28s ease,
    box-shadow 0.28s ease;
}

.news-card:hover {
  transform: translateY(-4px);
  border-color: rgba(168, 85, 247, 0.35);
  box-shadow:
    0 18px 44px rgba(0, 0, 0, 0.45),
    0 0 48px rgba(124, 58, 237, 0.12);
}

.news-card__visual {
  position: relative;
  aspect-ratio: 16 / 10;
  background: linear-gradient(135deg, #1e1b2e 0%, #0f172a 50%, #1a1025 100%);
  flex-shrink: 0;
  overflow: hidden;
}

.news-card__placeholder {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: rgba(196, 181, 253, 0.35);
  font-size: 42px;
  z-index: 0;
}

.news-card__img {
  position: relative;
  z-index: 1;
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.45s ease;
}

.news-card:hover .news-card__img {
  transform: scale(1.04);
}

.news-card__placeholder-mark {
  opacity: 0.9;
}

.news-card__visual-overlay {
  pointer-events: none;
  position: absolute;
  inset: 0;
  z-index: 2;
  background: linear-gradient(180deg, transparent 40%, rgba(0, 0, 0, 0.55) 100%);
  opacity: 0.85;
}

.news-card__inner {
  display: flex;
  flex-direction: column;
  flex: 1;
  padding: 18px 20px 20px;
  min-height: 0;
}

.news-card__time {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: #a78bfa;
  letter-spacing: 0.02em;
  margin-bottom: 8px;
}

.news-card__title {
  margin: 0 0 10px;
  font-size: 17px;
  font-weight: 700;
  font-family: var(--font-display);
  line-height: 1.35;
  color: #fafafa;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.news-card__content {
  flex: 1;
  margin-bottom: 16px;
}

.news-card__excerpt {
  margin: 0;
  font-size: 14px;
  line-height: 1.65;
  color: rgba(209, 213, 219, 0.82);
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.news-card__footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding-top: 14px;
  margin-top: auto;
  border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.news-card__author {
  font-size: 12px;
  color: #9ca3af;
}

.news-card__toggle {
  margin-left: auto;
  padding: 8px 16px;
  border-radius: 999px;
  border: 1px solid rgba(167, 139, 250, 0.45);
  background: rgba(124, 58, 237, 0.15);
  color: #e9d5ff;
  font-size: 13px;
  font-weight: 600;
  font-family: var(--font-ui);
  cursor: pointer;
  transition:
    background 0.2s ease,
    border-color 0.2s ease,
    box-shadow 0.2s ease;
}

.news-card__toggle:hover {
  background: rgba(124, 58, 237, 0.28);
  border-color: rgba(196, 181, 253, 0.7);
  box-shadow: 0 0 20px rgba(124, 58, 237, 0.25);
}

@media (min-width: 900px) {
  .news-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 26px;
  }
}

@media (min-width: 1180px) {
  .news-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
</style>

<!-- Глобальные стили для модального окна (вне scoped, чтобы Teleport работал) -->
<style>
.news-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(0, 0, 0, 0.75);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  overflow-y: auto;
}

.news-modal-box {
  background: #1a1a1e;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 20px;
  width: 100%;
  max-width: 720px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 40px 80px rgba(0, 0, 0, 0.8);
  position: relative;
}

.news-modal-close {
  position: absolute;
  top: 16px;
  right: 16px;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.5);
  border: 1px solid rgba(255, 255, 255, 0.15);
  color: #d1d5db;
  font-size: 18px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 10;
  transition: background 0.2s, color 0.2s;
}
.news-modal-close:hover {
  background: rgba(239, 68, 68, 0.7);
  color: #fff;
}

.news-modal-img-wrap {
  width: 100%;
  aspect-ratio: 16 / 9;
  overflow: hidden;
  border-radius: 20px 20px 0 0;
  background: linear-gradient(135deg, #1e1b2e, #0f172a);
}

.news-modal-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.news-modal-body {
  padding: 28px 32px 32px;
}

.news-modal-time {
  display: block;
  font-size: 13px;
  font-weight: 500;
  color: #a78bfa;
  margin-bottom: 10px;
  letter-spacing: 0.02em;
}

.news-modal-title {
  margin: 0 0 18px;
  font-size: 24px;
  font-weight: 700;
  font-family: var(--font-display);
  color: #fafafa;
  line-height: 1.3;
}

.news-modal-text {
  font-size: 15px;
  line-height: 1.75;
  color: #d1d5db;
  white-space: pre-wrap;
}

.news-modal-author {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  font-size: 13px;
  color: #9ca3af;
}

/* Плавные переходы */
.news-modal-enter-active {
  transition: opacity 0.25s ease;
}
.news-modal-enter-active .news-modal-box {
  transition: transform 0.25s ease, opacity 0.25s ease;
}
.news-modal-leave-active {
  transition: opacity 0.2s ease;
}
.news-modal-leave-active .news-modal-box {
  transition: transform 0.2s ease, opacity 0.2s ease;
}
.news-modal-enter-from,
.news-modal-leave-to {
  opacity: 0;
}
.news-modal-enter-from .news-modal-box,
.news-modal-leave-to .news-modal-box {
  transform: scale(0.93) translateY(12px);
  opacity: 0;
}
</style>