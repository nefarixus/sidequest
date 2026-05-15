/** Ограниченная параллельность — Beget не выдерживает десятки одновременных запросов */
const MAX_CONCURRENT = 4;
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

/**
 * Дедупликация + краткий кэш успешных GET (снижает повторные вызовы при навигации).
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
    .then((response) => {
      if (response.ok) {
        completedGet.set(key, { at: Date.now(), promise: Promise.resolve(response) });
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
}
