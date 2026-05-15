import { reactive, toRefs } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { invalidateGetCache } from '../utils/apiQueue';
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
let pingInFlight = false;

/** 5 мин — реже нагружаем Beget через Vercel proxy */
const PING_MS = 5 * 60 * 1000;
const CACHE_TTL = 5 * 60 * 1000;

function applyPayload(data) {
  state.quests = data.quests || [];
  state.achievements = data.achievements || [];
  state._loadedAt = Date.now();
}

export function hasClaimableQuests(quests = state.quests) {
  return quests.some((q) => q.can_claim);
}

export function hasClaimableAchievements(achievements = state.achievements) {
  return achievements.some((a) => a.can_claim);
}

async function loadAll(force = false) {
  const auth = useAuth();
  const now = Date.now();

  if (!force && state._loadedAt > 0 && now - state._loadedAt < CACHE_TTL) {
    return { ok: true, fromCache: true };
  }

  if (!auth.isLoggedIn.value) {
    state.quests = [];
    state.achievements = [];
    state._loadedAt = now;
    return { ok: false };
  }

  state.loading = true;
  try {
    const res = await apiGet('/api/gamification/all', { noCache: force });
    if (res.ok) {
      applyPayload(await res.json());
      return { ok: true };
    }
    return { ok: false, status: res.status };
  } catch {
    return { ok: false };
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
      invalidateGetCache('GET:/api/gamification');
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
      invalidateGetCache('GET:/api/gamification');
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

async function sendPing() {
  if (pingInFlight || document.visibilityState === 'hidden') return;
  const auth = useAuth();
  if (!auth.isLoggedIn.value) return;

  pingInFlight = true;
  try {
    await apiPost('/api/gamification/ping-session');
  } catch {
    // silent
  } finally {
    pingInFlight = false;
  }
}

function startPing() {
  const auth = useAuth();
  if (!auth.isLoggedIn.value) return;

  stopPing();
  sendPing();

  pingInterval = setInterval(sendPing, PING_MS);

  const onVisible = () => {
    if (document.visibilityState === 'visible' && auth.isLoggedIn.value) {
      sendPing();
    }
  };
  document.addEventListener('visibilitychange', onVisible);
  startPing._onVisible = onVisible;
}

function stopPing() {
  if (pingInterval) {
    clearInterval(pingInterval);
    pingInterval = null;
  }
  if (startPing._onVisible) {
    document.removeEventListener('visibilitychange', startPing._onVisible);
    startPing._onVisible = null;
  }
}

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
    hasClaimableQuests,
    hasClaimableAchievements,
  };
}
