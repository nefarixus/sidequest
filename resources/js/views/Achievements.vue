<template>
  <main class="g-page">
    <header class="g-head">
      <h1>Достижения</h1>
      <p>Долгосрочные цели профиля. Выполняйте и получайте крупные награды.</p>
    </header>

    <div v-if="loading" class="g-empty">Загрузка достижений...</div>
    <div v-else-if="!isLoggedIn" class="g-empty">
      <RouterLink to="/login" class="g-link">Войдите</RouterLink>, чтобы видеть достижения.
    </div>
    <div v-else-if="items.length === 0" class="g-empty">Достижения пока недоступны.</div>

    <section v-else class="g-grid">
      <article v-for="a in items" :key="a.id" class="g-card">
        <div class="g-card__top">
          <h3>{{ a.title }}</h3>
          <span class="g-badge" :class="a.is_claimed ? 'ok' : (a.is_completed ? 'done' : 'progress')">
            {{ a.is_claimed ? 'Получено' : (a.is_completed ? 'Выполнено' : 'В процессе') }}
          </span>
        </div>
        <p class="g-desc">{{ a.description }}</p>

        <div class="g-progress-wrap">
          <div class="g-progress-bar"><div class="g-progress-fill" :style="{ width: progressPercent(a) + '%' }"></div></div>
          <div class="g-progress-text">{{ a.progress }} / {{ a.target }}</div>
        </div>

        <div class="g-footer-col">
          <span class="g-reward">Награда: {{ formatPoints(a.reward_points) }} баллов</span>
          <span v-if="a.reward_product_name" class="g-reward">+ игра: {{ a.reward_product_name }}</span>
          <button v-if="a.can_claim" class="g-btn" @click="claim(a.id)" :disabled="claimingId === a.id">
            {{ claimingId === a.id ? 'Получение...' : 'Забрать награду' }}
          </button>
        </div>
      </article>
    </section>
  </main>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { apiGet, apiPost } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';

const { isLoggedIn, checkAuth } = useAuth();
const toast = useToast();
const items = ref([]);
const loading = ref(true);
const claimingId = ref(null);

const formatPoints = (p) => new Intl.NumberFormat('ru-RU').format(p || 0);
const progressPercent = (a) => Math.max(0, Math.min(100, Math.round(((a.progress || 0) / Math.max(1, a.target || 1)) * 100)));

const load = async () => {
  if (!isLoggedIn.value) { loading.value = false; items.value = []; return; }
  loading.value = true;
  try {
    const res = await apiGet('/api/gamification/achievements');
    if (res.ok) items.value = await res.json();
  } finally { loading.value = false; }
};

const claim = async (id) => {
  claimingId.value = id;
  try {
    const res = await apiPost(`/api/gamification/achievements/${id}/claim`);
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Награда получена');
      await checkAuth();
      await load();
    } else toast.error(data.message || 'Не удалось получить награду');
  } catch {
    toast.error('Ошибка при получении награды');
  } finally { claimingId.value = null; }
};

onMounted(load);
</script>

<style scoped>
.g-page{max-width:1100px;margin:42px auto 64px;padding:0 16px;color:#f9fafb}.g-head h1{font-size:30px;font-family:var(--font-display);margin-bottom:6px}.g-head p{color:#9ca3af;margin-bottom:20px}.g-empty{text-align:center;color:#9ca3af;padding:44px 0}.g-link{color:#60a5fa}.g-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px}.g-card{background:#131313;border:1px solid rgba(255,255,255,.1);border-radius:16px;padding:16px;box-shadow:0 18px 40px rgba(0,0,0,.45)}.g-card__top{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}.g-card__top h3{margin:0;font-size:16px}.g-badge{font-size:11px;padding:3px 10px;border-radius:999px}.g-badge.ok{background:rgba(34,197,94,.15);color:#86efac}.g-badge.done{background:rgba(59,130,246,.15);color:#93c5fd}.g-badge.progress{background:rgba(255,255,255,.1);color:#d1d5db}.g-desc{font-size:13px;color:#9ca3af;margin:10px 0 12px}.g-progress-wrap{display:flex;align-items:center;gap:10px}.g-progress-bar{height:8px;flex:1;background:#1f2937;border-radius:999px;overflow:hidden}.g-progress-fill{height:100%;background:linear-gradient(90deg,#a855f7,#3b82f6)}.g-progress-text{font-size:12px;color:#cbd5e1}.g-footer-col{display:flex;flex-direction:column;gap:8px;margin-top:12px}.g-reward{font-size:13px;color:#e5e7eb}.g-btn{align-self:flex-start;border:1px solid rgba(255,255,255,.16);background:#0b0b0b;color:#fff;padding:8px 14px;border-radius:999px;cursor:pointer}.g-btn:disabled{opacity:.6;cursor:not-allowed}
</style>
