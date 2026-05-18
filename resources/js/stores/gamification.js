import { reactive, toRefs } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { isCircuitOpen } from '../utils/apiCircuit';
import { invalidateGetCache } from '../utils/apiQueue';
import { getBearerToken } from '../utils/authToken';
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

  if (!getBearerToken()) {
    return { ok: false };
  }

  if (isCircuitOpen() && state._loadedAt > 0) {
    return { ok: true, fromCache: true };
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
      // Мгновенно обновляем локальное состояние из ответа сервера
      if (data.quests) {
        state.quests = data.quests;
      }
      // Обновляем баланс баллов
      const auth = useAuth();
      auth.refreshPointsBalance();
      invalidateGetCache('GET:/api/gamification');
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
      // Мгновенно обновляем локальное состояние из ответа сервера
      if (data.achievements) {
        state.achievements = data.achievements;
      }
      // Обновляем баланс баллов
      const auth = useAuth();
      auth.refreshPointsBalance();
      invalidateGetCache('GET:/api/gamification');
    } else {
      toast.error(data.message || 'Не удалось получить награду');
    }
  } catch {
    toast.error('Ошибка при получении награды');
  }
}

/** Отключено: ping-session перегружал Beget и давал 502 в консоли */
function startPing() {}

function stopPing() {}

async function logAdvancedSearch(filtersCount) {
  if (filtersCount >= 4 && !isCircuitOpen()) {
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
