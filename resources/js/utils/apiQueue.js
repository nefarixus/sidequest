/** Beget + Vercel proxy: ограниченная параллельность и кэш при 502 */
const MAX_CONCURRENT = 2;
let active = 0;
const waitQueue = [];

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
const completedGet = new Map();
const staleGet = new Map();

/**
 * Дедупликация + кэш успешных GET + отдача устаревшего кэша при 502 (без сброса сессии).
 */
export function dedupeGet(key, factory, ttlMs = 20000) {
  const now = Date.now();
  if (ttlMs > 0) {
    const cached = completedGet.get(key);
    if (cached && now - cached.at < ttlMs) {
      return cached.promise.then((r) => r.clone());
    }
  }

  if (inflightGet.has(key)) {
    return inflightGet.get(key).then((r) => r.clone());
  }

  const p = factory()
    .then(async (response) => {
      if (response.ok) {
        try {
          const clone = response.clone();
          staleGet.set(key, { at: Date.now(), response: clone });
          completedGet.set(key, { at: Date.now(), promise: Promise.resolve(clone) });
        } catch {
          // ignore clone errors
        }
        return response;
      }
      if (response.status === 502 || response.status === 503) {
        const stale = staleGet.get(key);
        if (stale) {
          return stale.response.clone();
        }
      }
      return response;
    })
    .finally(() => inflightGet.delete(key));

  inflightGet.set(key, p);
  return p.then((r) => r.clone());
}

export function invalidateGetCache(prefix = '') {
  for (const key of completedGet.keys()) {
    if (!prefix || key.startsWith(prefix)) {
      completedGet.delete(key);
    }
  }
  for (const key of staleGet.keys()) {
    if (!prefix || key.startsWith(prefix)) {
      staleGet.delete(key);
    }
  }
}
