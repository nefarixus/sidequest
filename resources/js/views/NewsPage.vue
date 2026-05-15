<template>
  <main class="news-page">
    <div v-if="loading" style="text-align:center; padding:48px 0; color:#9ca3af;">Загрузка...</div>

    <template v-else>
      <div class="news-header">
        <h1>Новости и статьи</h1>
      </div>

      <div v-if="news.length === 0" class="news-empty">
        <p>Новостей пока нет.</p>
      </div>

      <div v-else class="news-list">
        <article v-for="item in news" :key="item.id" class="news-card">
          <div v-if="item.img" class="news-card__media">
            <img :src="imgSrc(item.img)" :alt="item.title" @error="onImgError">
          </div>
          <div class="news-card__body">
            <h2 class="news-card__title">{{ item.title }}</h2>
            <div class="news-card__content">
              <p v-if="!expandedItems[item.id]" class="news-card__excerpt">{{ excerpt(item.body) }}</p>
              <p v-else class="news-card__full">{{ item.body }}</p>
            </div>
            <div class="news-card__meta">
              <span class="news-card__author">{{ item.author?.login }}</span>
              <span class="news-card__date">{{ formatDate(item.published_at) }}</span>
            </div>
            <button 
              v-if="item.body.length > 200"
              @click="toggleExpand(item.id)"
              class="news-card__toggle"
            >
              {{ expandedItems[item.id] ? 'Свернуть' : 'Читать полностью' }}
            </button>
          </div>
        </article>
      </div>
    </template>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useAuth } from '../stores/auth';

const news = ref<any[]>([]);
const loading = ref(true);
const expandedItems = ref<Record<number, boolean>>({});
const { isLoggedIn } = useAuth();

const fetchNews = async () => {
  try {
    const res = await apiGet('/api/news');
    if (res.ok) {
      news.value = await res.json();
    } else {
      console.error('Failed to fetch news:', res.status, res.statusText);
      news.value = [];
    }
  } catch (error) {
    console.error('Error fetching news:', error);
    news.value = [];
  } finally {
    loading.value = false;
  }
};

const excerpt = (s: string) => s.length > 200 ? s.slice(0, 200) + '…' : s;
const formatDate = (d: string) => {
  if (!d) return '';
  return new Date(d).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' });
};
const onImgError = (e: Event) => { (e.target as HTMLImageElement).style.display = 'none'; };

const markAsRead = async (id: number) => {
  // Отмечаем на сервере через API
  if (isLoggedIn.value) {
    try {
      await apiPost(`/api/gamification/news/${id}/read`);
    } catch {
      // silent
    }
  }
};

const toggleExpand = (id: number) => {
  const wasCollapsed = !expandedItems.value[id];
  expandedItems.value[id] = wasCollapsed;
  // Отмечаем как прочитанную при первом разворачивании
  if (wasCollapsed) {
    markAsRead(id);
  }
};

const markNewsAsRead = () => {
  try {
    localStorage.setItem('news_last_seen_at', new Date().toISOString());
  } catch {}
};

onMounted(() => {
  fetchNews().then(markNewsAsRead);
});
</script>

<style scoped>
h2 {
  padding: 20px 50px 0;
}

.news-page {
  max-width: 860px;
  margin: 40px auto 60px;
  padding: 0 16px;
  color: #f9fafb;
}
.news-header { margin-bottom: 32px; }
.news-header h1 { font-size: 28px; font-family: var(--font-display); margin: 0; }
.news-empty { text-align: center; color: #9ca3af; padding: 48px 0; }
.news-list { display: flex; flex-direction: column; gap: 24px; }
.news-card {
  background: #141414;
  border: 1px solid rgba(255,255,255,0.10);
  border-radius: 20px;
  overflow: hidden;
  transition: border-color 0.2s;
}
.news-card:hover { border-color: rgba(255,255,255,0.18); }
.news-card__media img {
  width: 100%;
  height: 240px;
  object-fit: cover;
  display: block;
}
.news-card__body { padding: 20px 24px 24px; }
.news-card__title { font-size: 20px; font-weight: 700; margin-bottom: 10px; font-family: var(--font-display); }
.news-card__content { margin-bottom: 14px; }
.news-card__excerpt { 
  color: #9ca3af; 
  font-size: 14px; 
  line-height: 1.6; 
  margin: 0;
}
.news-card__full { 
  color: #f9fafb; 
  font-size: 14px; 
  line-height: 1.6; 
  margin: 0;
  white-space: pre-wrap;
}
.news-card__meta { 
  display: flex; 
  gap: 16px; 
  font-size: 13px; 
  color: #6b7280; 
  margin-bottom: 12px;
}
.news-card__toggle {
  background: transparent;
  border: 1px solid rgba(255,255,255,0.16);
  color: #c4b5fd;
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 13px;
  cursor: pointer;
  transition: all 0.2s ease;
  font-family: var(--font-ui);
}
.news-card__toggle:hover {
  background: rgba(196, 181, 253, 0.1);
  border-color: rgba(196, 181, 253, 0.4);
}
</style>