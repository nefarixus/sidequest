import { reactive, toRefs } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { useAuth } from './auth';
import { useToast } from './toast';

const state = reactive({
  quests: [],
  achievements: [],
  loading: false,
  claimed: false,
  refreshing: false,
  _loadedAt: 0,
});

let pingInterval = null;

const CACHE_TTL = 60000; // 1 минута кэша

async function loadAll(force = false) {
  const auth = useAuth();
  const now = Date.now();

  if (!force && state._loadedAt > 0 && (now - state._loadedAt) < CACHE_TTL) {
    return;
  }

  if (!auth.isLoggedIn.value) {
    state.quests = [];
    state.achievements = [];
    state._loadedAt = now;
    return;
  }

  state.loading = true;
  try {
    const res = await apiGet('/api/gamification/all');
    if (res.ok) {
      const data = await res.json();
      state.quests = data.quests || [];
      state.achievements = data.achievements || [];
      state._loadedAt = now;
    }
  } catch {
    // silent
  } finally {
    state.loading = false;
  }
}

async function claimDailyQuest(id) {
  const toast = useToast();
  try {
    const res = await apiPost(`/api/gamification/daily-quests/${id}/claim`);
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Награда получена');
      const auth = useAuth();
      await auth.refreshPointsBalance();
      await loadAll(true);
    } else {
      toast.error(data.message || 'Не удалось получить награду');
    }
  } catch {
    toast.error('Ошибка при получении награды');
  }
}

async function claimAchievement(id) {
  const toast = useToast();
  try {
    const res = await apiPost(`/api/gamification/achievements/${id}/claim`);
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Награда получена');
      const auth = useAuth();
      await auth.refreshPointsBalance();
      await loadAll(true);
    } else {
      toast.error(data.message || 'Не удалось получить награду');
    }
  } catch {
    toast.error('Ошибка при получении награды');
  }
}

/**
 * Пинг сессии каждую минуту — увеличивает счётчик времени на сайте.
 */
function startPing() {
  const auth = useAuth();
  if (!auth.isLoggedIn.value) return;

  // Немедленно отправляем первый пинг
  apiPost('/api/gamification/ping-session').catch(() => {});

  // Затем каждую минуту
  pingInterval = setInterval(() => {
    if (!auth.isLoggedIn.value) {
      stopPing();
      return;
    }
    apiPost('/api/gamification/ping-session').catch(() => {});
  }, 60000);
}

function stopPing() {
  if (pingInterval) {
    clearInterval(pingInterval);
    pingInterval = null;
  }
}

/**
 * Зафиксировать расширенный поиск (4+ фильтров).
 */
async function logAdvancedSearch(filtersCount) {
  if (filtersCount >= 4) {
    try {
      await apiPost('/api/gamification/log-advanced-search', { filters_count: filtersCount });
    } catch {
      // silent
    }
  }
}

export function useGamification() {
  return {
    ...toRefs(state),
    loadAll,
    claimDailyQuest,
    claimAchievement,
    startPing,
    stopPing,
    logAdvancedSearch,
  };
}