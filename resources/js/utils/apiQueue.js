import {
  isCircuitOpen,
  recordUpstreamFailure,
  recordUpstreamSuccess,
  startCircuitProbe,
} from './apiCircuit';
import { apiUrl } from './apiBase';
import { loadPersistedResponse, persistResponse, clearPersistedCache } from './apiPersistCache';

const MAX_CONCURRENT = 3;
let active = 0;
const waitQueue = [];

// Версия кэша — увеличивается при полной инвалидации
let cacheVersion = 0;

function drainQueue() {
  while (active < MAX_CONCURRENT && waitQueue.length > 0) {
    const { task, resolve, reject } = waitQueue.shift();
    active += 1;
    Promise.resolve()
      .then(() => task())
      .then(resolve, reject)
      .finally(() => {
        active -= 1;
        drainQueue();
      });
  }
}

export function enqueueApi(task) {
  return new Promise((resolve, reject) => {
    waitQueue.push({ task, resolve, reject });
    drainQueue();
  });
}

const inflightGet = new Map();
export const memoryGet = new Map();

function getFallbackResponse(key) {
  const mem = memoryGet.get(key);
  if (mem) return mem.response.clone();
  const persisted = loadPersistedResponse(key);
  if (persisted) return persisted;
  return null;
}

export function dedupeGet(key, factory, ttlMs = 20000) {
  // Проверяем inflight запросы
  if (inflightGet.has(key)) {
    return inflightGet.get(key).then((r) => r.clone());
  }

  const mem = memoryGet.get(key);
  // Проверяем кэш с учётом TTL
  if (ttlMs > 0 && mem && Date.now() - mem.at < ttlMs) {
    return Promise.resolve(mem.response.clone());
  }

  // Если circuit открыт — пробуем fallback (кеш), затем всё равно пробуем запрос
  if (isCircuitOpen()) {
    const fallback = getFallbackResponse(key);
    if (fallback) return Promise.resolve(fallback);
    // Запускаем probe в фоне, но не блокируем — пробуем запрос
    startCircuitProbe(apiUrl);
  }

  const p = factory()
    .then(async (response) => {
      if (response.ok) {
        recordUpstreamSuccess();
        await persistResponse(key, response);
        memoryGet.set(key, {
          at: Date.now(),
          response: await response.clone(),
        });
        return response;
      }

      if (response.status === 502 || response.status === 503) {
        recordUpstreamFailure();
        const fallback = getFallbackResponse(key);
        if (fallback) return fallback;
      }

      return response;
    })
    .catch((err) => {
      recordUpstreamFailure();
      const fallback = getFallbackResponse(key);
      if (fallback) return fallback;
      throw err;
    })
    .finally(() => inflightGet.delete(key));

  inflightGet.set(key, p);
  return p.then((r) => r.clone());
}

export function invalidateGetCache(prefix = '') {
  // Увеличиваем версию кэша — это помечает все старые записи как невалидные
  cacheVersion++;
  
  // Очищаем memory cache
  for (const key of memoryGet.keys()) {
    if (!prefix) {
      memoryGet.delete(key);
    } else {
      // Ключи имеют формат GET:/api/... или POST:/api/...
      // Проверяем содержит ли ключ префикс после метода
      const urlPart = key.replace(/^(GET|POST|PUT|DELETE):/, '');
      if (urlPart.startsWith(prefix)) {
        memoryGet.delete(key);
      }
    }
  }
  
  // Очищаем persisted cache (sessionStorage)
  clearPersistedCache(prefix ? prefix : '');
  
  console.log(`[Cache] Invalidated${prefix ? ` prefix: ${prefix}` : ''}, version: ${cacheVersion}, memory size: ${memoryGet.size}`);
}

/** Полная очистка ВСЕГО кэша (для отладки) */
export function clearAllCaches() {
  cacheVersion++;
  memoryGet.clear();
  try {
    const keys = [];
    for (let i = 0; i < sessionStorage.length; i += 1) {
      const k = sessionStorage.key(i);
      if (k?.startsWith('sq_api_cache:')) {
        keys.push(k);
      }
    }
    keys.forEach((k) => sessionStorage.removeItem(k));
  } catch {}
  console.log('[Cache] All caches cleared');
}
