import { onMounted, onUnmounted, unref } from 'vue';
import { invalidateGetCache } from '../utils/apiQueue';
import { eventBus, Events, setupPolling } from '../utils/realtime';

let pollerSeq = 0;

/** Пресеты: интервал polling (мс) и события для фонового обновления */
export const RefreshPresets = {
  /** Каталог, главная, популярное */
  catalog: {
    interval: 120000,
    events: [Events.FORCE_REFRESH, Events.APP_VISIBLE, Events.PRODUCT_CHANGED],
  },
  /** Профиль, библиотека, аксессуары */
  user: {
    interval: 120000,
    events: [
      Events.FORCE_REFRESH,
      Events.APP_VISIBLE,
      Events.USER_CHANGED,
      Events.LIBRARY_CHANGED,
      Events.ACCESSORIES_CHANGED,
    ],
  },
  /** Уведомления */
  notifications: {
    interval: 90000,
    events: [Events.FORCE_REFRESH, Events.APP_VISIBLE, Events.NOTIFICATIONS_CHANGED],
  },
  /** Геймификация */
  gamification: {
    interval: 120000,
    events: [Events.FORCE_REFRESH, Events.APP_VISIBLE, Events.GAMIFICATION_CHANGED],
  },
  /** Админка */
  admin: {
    interval: 180000,
    events: [Events.FORCE_REFRESH, Events.APP_VISIBLE, Events.PRODUCT_CHANGED],
  },
  /** Поиск — только при возврате на вкладку */
  search: {
    interval: 0,
    events: [Events.FORCE_REFRESH, Events.APP_VISIBLE, Events.PRODUCT_CHANGED],
  },
  /** Новости и категории */
  static: {
    interval: 120000,
    events: [Events.FORCE_REFRESH, Events.APP_VISIBLE],
  },
};

/**
 * Автообновление данных страницы:
 * - polling (только при видимой вкладке)
 * - при возврате на вкладку / сети
 * - при глобальных событиях мутаций
 *
 * @param {Function} refreshFn — async ({ silent, reason }) => void
 * @param {Object} options
 */
export function useAutoRefresh(refreshFn, options = {}) {
  const {
    interval = 60000,
    events = [Events.FORCE_REFRESH, Events.APP_VISIBLE],
    enabled = true,
    pauseWhenHidden = true,
    debounceMs = 400,
    invalidateCache = true,
  } = options;

  let debounceTimer = null;
  let inFlight = false;
  let pollStop = null;
  const unsubs = [];

  const isEnabled = () => unref(enabled) !== false;

  const runRefresh = async (opts = {}) => {
    const silent = opts.silent !== false;
    const reason = opts.reason || 'manual';

    if (!isEnabled()) return;
    if (pauseWhenHidden && typeof document !== 'undefined' && document.visibilityState === 'hidden') {
      return;
    }
    if (inFlight) return;

    inFlight = true;
    try {
      // Инвалидируем кэш для всех событий мутаций + FORCE_REFRESH/APP_VISIBLE/poll
      if (invalidateCache && (
        reason === Events.FORCE_REFRESH ||
        reason === Events.APP_VISIBLE ||
        reason === 'poll' ||
        reason === Events.LIBRARY_CHANGED ||
        reason === Events.USER_CHANGED ||
        reason === Events.ACCESSORIES_CHANGED ||
        reason === Events.GAMIFICATION_CHANGED ||
        reason === Events.FAVORITES_CHANGED ||
        reason === Events.NOTIFICATIONS_CHANGED ||
        reason === Events.PRODUCT_CHANGED ||
        reason === Events.REVIEW_CHANGED
      )) {
        invalidateGetCache();
      }
      await refreshFn({ silent, reason });
    } catch (e) {
      if (!silent) console.warn('[useAutoRefresh]', e);
    } finally {
      inFlight = false;
    }
  };

  const scheduleRefresh = (opts = {}) => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => runRefresh(opts), debounceMs);
  };

  for (const event of events) {
    unsubs.push(
      eventBus.on(event, () => scheduleRefresh({ silent: true, reason: event }))
    );
  }

  onMounted(() => {
    if (interval > 0) {
      const pollName = `page-${++pollerSeq}`;
      pollStop = setupPolling(pollName, () => {
        if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;
        scheduleRefresh({ silent: true, reason: 'poll' });
      }, interval);
    }
  });

  onUnmounted(() => {
    unsubs.forEach((u) => u());
    if (pollStop) pollStop();
    clearTimeout(debounceTimer);
  });

  return {
    refresh: (opts = {}) => runRefresh({ silent: false, ...opts }),
  };
}
