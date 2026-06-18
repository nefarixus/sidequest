import { onMounted, onUnmounted, unref } from 'vue';
import { invalidateGetCache } from '../utils/apiQueue';
import { eventBus, Events, setupPolling } from '../utils/realtime';

let pollerSeq = 0;

/** Пресеты: интервал polling (мс) и события для фонового обновления */
export const RefreshPresets = {
  /** Каталог, главная, популярное */
  catalog: {
    interval: 2000,
    events: [Events.FORCE_REFRESH, Events.PRODUCT_CHANGED],
  },
  /** Профиль, библиотека, аксессуары */
  user: {
    interval: 2000,
    events: [
      Events.FORCE_REFRESH,
      Events.USER_CHANGED,
      Events.LIBRARY_CHANGED,
      Events.ACCESSORIES_CHANGED,
    ],
  },
  /** Уведомления */
  notifications: {
    interval: 2000,
    events: [Events.FORCE_REFRESH, Events.NOTIFICATIONS_CHANGED],
  },
  /** Геймификация */
  gamification: {
    interval: 4000,
    events: [Events.FORCE_REFRESH, Events.GAMIFICATION_CHANGED],
  },
  /** Админка */
  admin: {
    interval: 2000,
    events: [Events.FORCE_REFRESH, Events.PRODUCT_CHANGED],
  },
  /** Поиск */
  search: {
    interval: 0,
    events: [Events.FORCE_REFRESH, Events.PRODUCT_CHANGED],
  },
  /** Новости и категории */
  static: {
    interval: 10000,
    events: [Events.FORCE_REFRESH],
  },
};

/**
 * Автообновление данных страницы.
 * Работает как setInterval, без блокировок и задержек.
 * Каждый вызов refreshFn инвалидирует кэш и делает новый запрос.
 *
 * @param {Function} refreshFn - async ({ silent, reason }) => void
 * @param {Object} options
 */
export function useAutoRefresh(refreshFn, options = {}) {
  const {
    interval = 10000,
    events = [Events.FORCE_REFRESH, Events.APP_VISIBLE],
    enabled = true,
    pauseWhenHidden = true,
  } = options;

  let pollStop = null;
  const unsubs = [];

  const isEnabled = () => unref(enabled) !== false;

  const runRefresh = async (opts = {}) => {
    if (!isEnabled()) return;
    if (pauseWhenHidden && typeof document !== 'undefined' && document.visibilityState === 'hidden') return;

    // Всегда инвалидируем кэш перед обновлением
    invalidateGetCache();

    try {
      await refreshFn({ silent: true, reason: opts.reason || 'poll' });
    } catch (e) {
      // Silent — не прерываем работу
    }
  };

  for (const event of events) {
    unsubs.push(
      eventBus.on(event, () => runRefresh({ reason: event }))
    );
  }

  // При возврате на вкладку — сразу обновляем
  const onVisibilityChange = () => {
    if (document.visibilityState === 'visible') {
      runRefresh({ reason: Events.APP_VISIBLE });
    }
  };
  if (typeof document !== 'undefined') {
    document.addEventListener('visibilitychange', onVisibilityChange);
  }

  onMounted(() => {
    // Сразу загружаем данные
    runRefresh({ reason: 'mount' });

    // Запускаем интервальный polling
    if (interval > 0) {
      const pollName = `page-${++pollerSeq}`;
      pollStop = setupPolling(pollName, () => {
        runRefresh({ reason: 'poll' });
      }, interval);
    }
  });

  onUnmounted(() => {
    unsubs.forEach((u) => u());
    if (pollStop) pollStop();
    if (typeof document !== 'undefined') {
      document.removeEventListener('visibilitychange', onVisibilityChange);
    }
  });

  return {
    refresh: (opts = {}) => runRefresh({ silent: false, ...opts }),
  };
}