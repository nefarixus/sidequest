const PREFIX = 'sq_api_cache:';
const MAX_AGE_MS = 5 * 60 * 1000; // 5 минут вместо 30

export function loadPersistedResponse(cacheKey) {
  try {
    const raw = sessionStorage.getItem(PREFIX + cacheKey);
    if (!raw) return null;
    const data = JSON.parse(raw);
    if (!data?.body || Date.now() - data.at > MAX_AGE_MS) {
      sessionStorage.removeItem(PREFIX + cacheKey);
      return null;
    }
    return new Response(data.body, {
      status: data.status || 200,
      headers: {
        'Content-Type': data.contentType || 'application/json',
        'X-Cache': 'persisted',
      },
    });
  } catch {
    return null;
  }
}

export async function persistResponse(cacheKey, response) {
  if (!response?.ok) return;
  try {
    const body = await response.clone().text();
    sessionStorage.setItem(
      PREFIX + cacheKey,
      JSON.stringify({
        at: Date.now(),
        status: response.status,
        contentType: response.headers.get('Content-Type') || 'application/json',
        body,
      })
    );
  } catch {
    // quota / private mode
  }
}

export function clearPersistedCache(prefix = '') {
  try {
    const keys = [];
    for (let i = 0; i < sessionStorage.length; i += 1) {
      const k = sessionStorage.key(i);
      if (k?.startsWith(PREFIX) && (!prefix || k.includes(prefix))) {
        keys.push(k);
      }
    }
    keys.forEach((k) => sessionStorage.removeItem(k));
  } catch {
    // ignore
  }
}
