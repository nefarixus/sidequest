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
  const auth = useAuth();

  // Находим квест для оптимистичного обновления
  const questIndex = state.quests.findIndex((q) => q.id === id);
  const quest = questIndex >= 0 ? state.quests[questIndex] : null;
  const rewardPoints = quest ? quest.reward_points : 0;

  // Оптимистично обновляем UI — мгновенно
  if (quest) {
    quest.is_claimed = true;
    quest.can_claim = false;
  }
  // Мгновенно добавляем баллы к балансу
  if (rewardPoints > 0 && auth.pointsBalance) {
    auth.pointsBalance.value += rewardPoints;
  }

  try {
    const res = await apiPost(`/api/gamification/daily-quests/${id}/claim`);
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Награда получена!');
      // Синхронизируем баланс с сервером в фоне
      auth.refreshPointsBalance();
      invalidateGetCache('GET:/api/gamification');
    } else {
      // Откат при ошибке
      if (quest) {
        quest.is_claimed = false;
        quest.can_claim = true;
      }
      if (rewardPoints > 0 && auth.pointsBalance) {
        auth.pointsBalance.value -= rewardPoints;
      }
      toast.error(data.message || 'Не удалось получить награду');
    }
  } catch {
    // Откат при сетевой ошибке
    if (quest) {
      quest.is_claimed = false;
      quest.can_claim = true;
    }
    if (rewardPoints > 0 && auth.pointsBalance) {
      auth.pointsBalance.value -= rewardPoints;
    }
    toast.error('Ошибка при получении награды');
  }
}

async function claimAchievement(id) {
  const toast = useToast();
  const auth = useAuth();

  // Находим достижение для оптимистичного обновления
  const achIndex = state.achievements.findIndex((a) => a.id === id);
  const achievement = achIndex >= 0 ? state.achievements[achIndex] : null;
  const rewardPoints = achievement ? achievement.reward_points : 0;

  // Оптимистично обновляем UI — мгновенно
  if (achievement) {
    achievement.is_claimed = true;
    achievement.can_claim = false;
  }
  // Мгновенно добавляем баллы к балансу
  if (rewardPoints > 0 && auth.pointsBalance) {
    auth.pointsBalance.value += rewardPoints;
  }

  try {
    const res = await apiPost(`/api/gamification/achievements/${id}/claim`);
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Награда получена!');
      // Синхронизируем баланс с сервером в фоне
      auth.refreshPointsBalance();
      invalidateGetCache('GET:/api/gamification');
    } else {
      // Откат при ошибке
      if (achievement) {
        achievement.is_claimed = false;
        achievement.can_claim = true;
      }
      if (rewardPoints > 0 && auth.pointsBalance) {
        auth.pointsBalance.value -= rewardPoints;
      }
      toast.error(data.message || 'Не удалось получить награду');
    }
  } catch {
    // Откат при сетевой ошибке
    if (achievement) {
      achievement.is_claimed = false;
      achievement.can_claim = true;
    }
    if (rewardPoints > 0 && auth.pointsBalance) {
      auth.pointsBalance.value -= rewardPoints;
    }
    toast.error('Ошибка при получении награды');
  }
}

/** Сбросить локальный кэш и перезагрузить — вызывать при действиях, влияющих на метрики */
export async function refreshGamification() {
  state._loadedAt = 0;
  invalidateGetCache('GET:/api/gamification');
  const auth = useAuth();
  if (auth.isLoggedIn.value && getBearerToken()) {
    await loadAll(true);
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
    refreshGamification,
  };
}
