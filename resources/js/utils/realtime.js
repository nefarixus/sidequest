/**
 * Централизованная система реального времени
 * - EventBus для оповещения компонентов
 * - Автоматическое обновление при фокусе вкладки
 * - Короткий polling для критических данных
 * - Cache busting при мутациях
 */

import { invalidateGetCache } from './apiQueue';

/** Шина событий — любой компонент может подписаться */
class EventBus {
  constructor() {
    this._listeners = {};
    this._idCounter = 0;
  }

  /** Подписаться на событие. Возвращает функцию отписки */
  on(event, callback) {
    const id = ++this._idCounter;
    if (!this._listeners[event]) this._listeners[event] = [];
    this._listeners[event].push({ id, callback });
    return () => {
      const arr = this._listeners[event];
      if (arr) {
        const idx = arr.findIndex(item => item.id === id);
        if (idx !== -1) arr.splice(idx, 1);
      }
    };
  }

  /** Одноразовая подписка */
  once(event, callback) {
    const unsub = this.on(event, (...args) => {
      unsub();
      callback(...args);
    });
    return unsub;
  }

  /** Отправить событие всем подписчикам */
  emit(event, ...args) {
    const arr = this._listeners[event];
    if (arr) {
      arr.forEach(item => {
        try { item.callback(...args); } catch (e) { console.error('[EventBus] Error:', e); }
      });
    }
  }

  /** Отписаться от всех событий */
  off(event) {
    delete this._listeners[event];
  }

  /** Полностью очистить EventBus */
  destroy() {
    this._listeners = {};
  }
}

// Глобальный экземпляр EventBus
export const eventBus = new EventBus();

// Имена событий
export const Events = {
  // Глобальные
  APP_VISIBLE: 'app:visible',     // Вкладка стала активной
  APP_HIDDEN: 'app:hidden',       // Вкладка скрыта
  NETWORK_ONLINE: 'network:online',
  NETWORK_OFFLINE: 'network:offline',

  // Данные
  DATA_CHANGED: 'data:changed',       // Любые данные изменились
  PRODUCT_CHANGED: 'product:changed', // Товар создан/обновлён/удалён
  REVIEW_CHANGED: 'review:changed',   // Отзыв создан/изменён/удалён
  USER_CHANGED: 'user:changed',       // Пользовательские данные
  LIBRARY_CHANGED: 'library:changed', // Библиотека изменилась
  FAVORITES_CHANGED: 'favorites:changed',
  GAMIFICATION_CHANGED: 'gamification:changed',
  /** Прогресс заданий (просмотр товара и др.) — только обновить индикаторы в aside */
  GAMIFICATION_PROGRESS: 'gamification:progress',
  ACCESSORIES_CHANGED: 'accessories:changed',
  NOTIFICATIONS_CHANGED: 'notifications:changed',

  // Действия
  FORCE_REFRESH: 'force:refresh',   // Принудительное обновление
};

/** Запросы-«пинги»: не должны перерисовывать открытые страницы */
const SILENT_MUTATION_PATHS = [
  /\/gamification\/product-view/i,
  /\/gamification\/log-advanced-search/i,
  /\/gamification\/ping-session/i,
];

/** После успешной мутации — сброс кэша и точечные события для подписчиков */
export function notifyMutation(url = '') {
  const path = String(url).replace(/\?.*$/, '');
  if (SILENT_MUTATION_PATHS.some((re) => re.test(path))) {
    eventBus.emit(Events.GAMIFICATION_PROGRESS);
    return;
  }

  invalidateGetCache();

  eventBus.emit(Events.DATA_CHANGED);

  if (/\/reviews?|\/review\b/i.test(path)) eventBus.emit(Events.REVIEW_CHANGED);
  if (/\/library|\/purchase|\/checkout/i.test(path)) eventBus.emit(Events.LIBRARY_CHANGED);
  if (/\/favorites/i.test(path)) eventBus.emit(Events.FAVORITES_CHANGED);
  if (/\/accessories|\/equip|\/unequip/i.test(path)) eventBus.emit(Events.ACCESSORIES_CHANGED);
  if (/\/gamification|\/daily-quests|\/achievements/i.test(path)) eventBus.emit(Events.GAMIFICATION_CHANGED);
  if (/\/notifications/i.test(path)) eventBus.emit(Events.NOTIFICATIONS_CHANGED);
  if (/\/products|\/admin\/products/i.test(path)) eventBus.emit(Events.PRODUCT_CHANGED);
  if (/\/user\b|\/avatar|\/profile/i.test(path)) eventBus.emit(Events.USER_CHANGED);
}

// ---- Автоматическое обновление при фокусе вкладки ----
if (typeof document !== 'undefined') {
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
      eventBus.emit(Events.APP_VISIBLE);
      // При возвращении на вкладку - сбрасываем кэш и обновляем
      invalidateGetCache();
      eventBus.emit(Events.FORCE_REFRESH);
    } else {
      eventBus.emit(Events.APP_HIDDEN);
    }
  });
}

// ---- Автоматическое обновление при возвращении онлайн ----
if (typeof window !== 'undefined') {
  window.addEventListener('online', () => {
    eventBus.emit(Events.NETWORK_ONLINE);
    invalidateGetCache();
    eventBus.emit(Events.FORCE_REFRESH);
  });
  window.addEventListener('offline', () => {
    eventBus.emit(Events.NETWORK_OFFLINE);
  });
}

// ---- Универсальный хук для автоматического polling ----
// Использование: setupPolling('my-data', callback, 5000)
const activePollers = new Map();

export function setupPolling(name, callback, intervalMs = 5000) {
  // Очищаем предыдущий поллер с таким же именем
  teardownPolling(name);

  const id = setInterval(() => {
    try { callback(); } catch (e) { console.error(`[Polling:${name}] Error:`, e); }
  }, intervalMs);

  activePollers.set(name, id);
  return () => teardownPolling(name);
}

export function teardownPolling(name) {
  if (activePollers.has(name)) {
    clearInterval(activePollers.get(name));
    activePollers.delete(name);
  }
}

export function teardownAllPolling() {
  for (const [name] of activePollers) {
    teardownPolling(name);
  }
}

// ---- Утилита: принудительное обновление всех данных на странице ----
export function triggerRefresh() {
  invalidateGetCache();
  eventBus.emit(Events.FORCE_REFRESH);
  eventBus.emit(Events.DATA_CHANGED);
}

// ---- Автоматическая очистка при HMR (hot reload) ----
if (import.meta.hot) {
  import.meta.hot.dispose(() => {
    teardownAllPolling();
    eventBus.destroy();
  });
}