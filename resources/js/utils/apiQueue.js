/** Очередь запросов к API — Beget не выдерживает пачку параллельных соединений с Vercel */
let chain = Promise.resolve();
const GAP_MS = 100;

export function enqueueApi(task) {
  const run = chain.then(() => task());
  chain = run
    .catch(() => {})
    .then(() => new Promise((r) => setTimeout(r, GAP_MS)));
  return run;
}

const inflightGet = new Map();

export function dedupeGet(key, factory) {
  if (inflightGet.has(key)) return inflightGet.get(key);
  const p = factory().finally(() => inflightGet.delete(key));
  inflightGet.set(key, p);
  return p;
}
