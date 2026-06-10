<template>
  <div v-if="loading" class="lib-page lib-page--center">
    <div class="lib-loader">
      <span class="lib-loader__ring" />
      <span>Загрузка библиотеки…</span>
    </div>
  </div>

  <div v-else-if="!isLoggedIn" class="lib-page lib-page--center">
    <div class="lib-guest">
      <p>Войдите, чтобы открыть свою коллекцию VR-приложений.</p>
      <RouterLink to="/login" class="lib-btn lib-btn--primary">Войти</RouterLink>
    </div>
  </div>

  <main v-else class="lib-page">
    <header class="lib-hero">
      <div class="lib-hero__glow" aria-hidden="true" />
      <div class="lib-hero__content">
        <p class="lib-hero__eyebrow">Коллекция</p>
        <h1 class="lib-hero__title">Моя библиотека</h1>
        <p v-if="library.length" class="lib-hero__meta">
          {{ library.length }}
          {{ gamesLabel }}
        </p>
      </div>
    </header>

    <section v-if="library.length === 0" class="lib-empty">
      <div class="lib-empty__icon" aria-hidden="true">◇</div>
      <h2>Пока пусто</h2>
      <p>Добавляйте приложения за баллы на главной или в каталоге — они появятся здесь.</p>
      <div class="lib-empty__actions">
        <RouterLink to="/" class="lib-btn lib-btn--primary">На главную</RouterLink>
        <RouterLink to="/catalog" class="lib-btn lib-btn--ghost">Каталог</RouterLink>
      </div>
    </section>

    <section v-else class="lib-grid" aria-label="Игры в библиотеке">
      <article v-for="game in library" :key="game.id" class="lib-card">
        <RouterLink :to="`/product/${game.id}`" class="lib-card__media">
          <img :src="imgSrc(game.img)" :alt="game.name" loading="lazy">
          <span class="lib-card__shade" />
        </RouterLink>
        <div class="lib-card__body">
          <RouterLink :to="`/product/${game.id}`" class="lib-card__title">
            {{ game.name }}
          </RouterLink>
          <button
            v-if="game.has_download"
            type="button"
            class="lib-card__dl"
            :disabled="downloadingId === game.id"
            @click="onDownload(game)"
          >
            {{ downloadingId === game.id ? 'Загрузка…' : 'Скачать' }}
          </button>
          <RouterLink v-else :to="`/product/${game.id}`" class="lib-card__link">
            Открыть
          </RouterLink>
        </div>
      </article>
    </section>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { imgSrc } from '../utils/images';
import { apiGet } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import { downloadProductInstaller } from '../utils/download';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';

const toast = useToast();
const library = ref<any[]>([]);
const downloadingId = ref<number | null>(null);
const loading = ref(true);
const { isLoggedIn } = useAuth();

const gamesLabel = computed(() => {
  const n = library.value.length;
  const mod10 = n % 10;
  const mod100 = n % 100;
  if (mod100 >= 11 && mod100 <= 14) return 'игр';
  if (mod10 === 1) return 'игра';
  if (mod10 >= 2 && mod10 <= 4) return 'игры';
  return 'игр';
});

const fetchLibrary = async () => {
  if (!isLoggedIn.value) {
    loading.value = false;
    return;
  }
  try {
    const res = await apiGet('/api/user/library');
    if (res.ok) {
      library.value = await res.json();
    }
  } catch (error) {
    console.error('Failed to fetch library:', error);
  } finally {
    loading.value = false;
  }
};

watch(isLoggedIn, (loggedIn, wasLoggedIn) => {
  if (loggedIn && !wasLoggedIn) {
    fetchLibrary();
  } else if (!loggedIn) {
    library.value = [];
    loading.value = false;
  }
});

const onDownload = async (game: { id: number; name: string; download_name?: string }) => {
  downloadingId.value = game.id;
  try {
    await downloadProductInstaller(game.id, game.download_name || `${game.name}.exe`);
    toast.success('Загрузка началась.');
  } catch (e: unknown) {
    const msg = e instanceof Error ? e.message : 'Ошибка скачивания';
    toast.error(msg);
  } finally {
    downloadingId.value = null;
  }
};

onMounted(() => {
  if (!isLoggedIn.value) {
    loading.value = false;
    return;
  }
  fetchLibrary();
});

useAutoRefresh(() => fetchLibrary(), { ...RefreshPresets.user, enabled: isLoggedIn });
</script>

<style scoped>
.lib-page {
  margin: 48px auto 80px;
  color: #f9fafb;
}

.lib-page--center {
  min-height: 320px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.lib-loader {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 14px;
  color: #9ca3af;
  font-size: 14px;
}

.lib-loader__ring {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: 2px solid rgba(167, 139, 250, 0.25);
  border-top-color: #a78bfa;
  animation: lib-spin 0.8s linear infinite;
}

@keyframes lib-spin {
  to {
    transform: rotate(360deg);
  }
}

.lib-guest {
  text-align: center;
  padding: 48px 24px;
  border-radius: 24px;
  background: #111;
  border: 1px solid rgba(255, 255, 255, 0.08);
  max-width: 420px;
}

.lib-guest p {
  margin: 0 0 20px;
  color: #9ca3af;
}

.lib-hero {
  position: relative;
  margin-bottom: 36px;
  padding: 28px 32px;
  border-radius: 24px;
  background: linear-gradient(135deg, rgba(30, 27, 75, 0.55) 0%, rgba(15, 15, 15, 0.9) 55%);
  border: 1px solid rgba(167, 139, 250, 0.18);
  overflow: hidden;
}

.lib-hero__glow {
  position: absolute;
  top: -40%;
  right: -10%;
  width: 280px;
  height: 280px;
  background: radial-gradient(circle, rgba(124, 58, 237, 0.35) 0%, transparent 70%);
  pointer-events: none;
}

.lib-hero__content {
  position: relative;
  z-index: 1;
}

.lib-hero__eyebrow {
  margin: 0 0 6px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: #c4b5fd;
}

.lib-hero__title {
  margin: 0;
  font-size: clamp(28px, 4vw, 36px);
  font-family: var(--font-display, system-ui, sans-serif);
  font-weight: 700;
  letter-spacing: 0.02em;
}

.lib-hero__meta {
  margin: 10px 0 0;
  font-size: 15px;
  color: #9ca3af;
}

.lib-empty {
  text-align: center;
  padding: 56px 28px;
  border-radius: 24px;
  background: #0f0f0f;
  border: 1px dashed rgba(255, 255, 255, 0.12);
}

.lib-empty__icon {
  display: inline-flex;
  width: 56px;
  height: 56px;
  align-items: center;
  justify-content: center;
  margin-bottom: 16px;
  font-size: 24px;
  color: #a78bfa;
  border-radius: 16px;
  background: rgba(124, 58, 237, 0.15);
  border: 1px solid rgba(167, 139, 250, 0.25);
}

.lib-empty h2 {
  margin: 0 0 10px;
  font-size: 22px;
  font-family: var(--font-display, system-ui, sans-serif);
}

.lib-empty p {
  margin: 0 auto 24px;
  max-width: 360px;
  font-size: 14px;
  line-height: 1.55;
  color: #9ca3af;
}

.lib-empty__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: center;
}

.lib-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 10px 22px;
  border-radius: 999px;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  transition: transform 0.15s ease, background 0.15s ease, border-color 0.15s ease;
}

.lib-btn--primary {
  background: linear-gradient(135deg, #7c3aed, #4f46e5);
  color: #fff;
  border: none;
}

.lib-btn--primary:hover {
  transform: translateY(-1px);
  filter: brightness(1.08);
}

.lib-btn--ghost {
  color: #e5e7eb;
  border: 1px solid rgba(255, 255, 255, 0.16);
  background: transparent;
}

.lib-btn--ghost:hover {
  border-color: rgba(255, 255, 255, 0.28);
  background: rgba(255, 255, 255, 0.04);
}

.lib-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 20px;
}

.lib-card {
  display: flex;
  flex-direction: column;
  border-radius: 18px;
  background: #141414;
  border: 1px solid rgba(255, 255, 255, 0.08);
  overflow: hidden;
  transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}

.lib-card:hover {
  transform: translateY(-4px);
  border-color: rgba(167, 139, 250, 0.35);
  box-shadow:
    0 24px 48px rgba(0, 0, 0, 0.55),
    0 0 0 1px rgba(167, 139, 250, 0.12);
}

.lib-card__media {
  position: relative;
  display: block;
  aspect-ratio: 16 / 10;
  overflow: hidden;
  text-decoration: none;
}

.lib-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.35s ease;
}

.lib-card:hover .lib-card__media img {
  transform: scale(1.04);
}

.lib-card__shade {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.65) 0%, transparent 50%);
  pointer-events: none;
}

.lib-card__body {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 14px 14px 16px;
}

.lib-card__title {
  font-size: 15px;
  font-weight: 600;
  color: #f3f4f6;
  text-decoration: none;
  line-height: 1.35;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.lib-card__title:hover {
  color: #c4b5fd;
}

.lib-card__dl,
.lib-card__link {
  align-self: flex-start;
  padding: 8px 14px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 600;
  font-family: var(--font-ui, system-ui, sans-serif);
  cursor: pointer;
  text-decoration: none;
  transition: background 0.15s ease, opacity 0.15s ease;
}

.lib-card__dl {
  border: 1px solid rgba(167, 139, 250, 0.4);
  background: rgba(124, 58, 237, 0.22);
  color: #ede9fe;
}

.lib-card__dl:hover:not(:disabled) {
  background: rgba(124, 58, 237, 0.38);
}

.lib-card__dl:disabled {
  opacity: 0.65;
  cursor: wait;
}

.lib-card__link {
  color: #9ca3af;
  border: 1px solid rgba(255, 255, 255, 0.1);
  background: rgba(255, 255, 255, 0.03);
}

.lib-card__link:hover {
  color: #e5e7eb;
  border-color: rgba(255, 255, 255, 0.2);
}

@media (max-width: 640px) {
  .lib-page {
    margin-top: 32px;
    padding: 0 14px 32px;
  }

  .lib-hero {
    padding: 22px 20px;
  }

  .lib-grid {
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 14px;
  }
}
</style>
