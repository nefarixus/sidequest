/**
 * Глобальные подписки: баланс, геймификация, избранное — на всех страницах.
 */
import { getBearerToken } from './authToken';
import { eventBus, Events } from './realtime';
import { refreshGamification } from '../stores/gamification';
import { refreshPointsBalance } from '../stores/auth';
import { useFavorites } from '../stores/favorites';

let initialized = false;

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
  eventBus.on(Events.GAMIFICATION_CHANGED, () => refreshGamification());
  eventBus.on(Events.FAVORITES_CHANGED, () => loadFavorites(true));
}
