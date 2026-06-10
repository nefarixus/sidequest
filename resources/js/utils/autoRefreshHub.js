/**
 * Глобальные подписки: баланс, геймификация, избранное — на всех страницах.
 */
import { getBearerToken } from './authToken';
import { eventBus, Events } from './realtime';
import { refreshGamification } from '../stores/gamification';
import { refreshPointsBalance } from '../stores/auth';
import { useFavorites } from '../stores/favorites';

let initialized = false;
let gamificationDebounce = null;

function scheduleGamificationRefresh(delayMs = 1200) {
  clearTimeout(gamificationDebounce);
  gamificationDebounce = setTimeout(() => {
    gamificationDebounce = null;
    refreshGamification();
  }, delayMs);
}

export function initAutoRefreshHub() {
  if (initialized || typeof window === 'undefined') return;
  initialized = true;

  const { load: loadFavorites } = useFavorites();

  const refreshSharedUserState = async () => {
    if (!getBearerToken()) return;
    await Promise.all([
      refreshPointsBalance(),
      refreshGamification(),
      loadFavorites(true),
    ]);
  };

  eventBus.on(Events.FORCE_REFRESH, refreshSharedUserState);
  eventBus.on(Events.APP_VISIBLE, refreshSharedUserState);
  eventBus.on(Events.USER_CHANGED, () => refreshPointsBalance());
  eventBus.on(Events.GAMIFICATION_CHANGED, () => scheduleGamificationRefresh(300));
  eventBus.on(Events.GAMIFICATION_PROGRESS, () => scheduleGamificationRefresh(1500));
  eventBus.on(Events.LIBRARY_CHANGED, () => scheduleGamificationRefresh(800));
  eventBus.on(Events.REVIEW_CHANGED, () => scheduleGamificationRefresh(800));
  eventBus.on(Events.FAVORITES_CHANGED, () => scheduleGamificationRefresh(800));
}
