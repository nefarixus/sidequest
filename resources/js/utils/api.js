import { apiUrl } from './apiBase';
import {
  isCircuitOpen,
  recordUpstreamFailure,
  recordUpstreamSuccess,
  resetCircuit,
  startCircuitProbe,
} from './apiCircuit';
import { dedupeGet, enqueueApi, invalidateGetCache, memoryGet } from './apiQueue';
import { getBearerToken } from './authToken';
import { eventBus, Events, notifyMutation } from './realtime';

let csrfTokenPromise = null;

const AUTH_PATH = /^\/api\/(login|register)$/;

function notifyIfMutated(url, response) {
  if (!response?.ok) return;
  const path = String(url).replace(/\?.*$/, '');
  if (AUTH_PATH.test(path)) {
    eventBus.emit(Events.USER_CHANGED);
    return;
  }
  notifyMutation(path);
}

function buildHeaders(extra = {}) {
  const headers = { Accept: 'application/json', ...extra };
  const bearer = getBearerToken();
  if (bearer) {
    headers.Authorization = `Bearer ${bearer}`;
  }
  return headers;
}

function getCsrfToken() {
  const cookies = document.cookie.split(';');
  for (const cookie of cookies) {
    const [name, value] = cookie.trim().split('=');
    if (name === 'XSRF-TOKEN') {
      return decodeURIComponent(value);
    }
  }
  return null;
}

function getCsrfTokenFromMeta() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : null;
}

const FETCH_TIMEOUT_MS = 12000;

function fetchWithTimeout(url, init) {
  const controller = new AbortController();
  // Увеличиваем таймаут для /api/accessories
  const isAccessories = url.includes('/api/accessories') && !url.includes('/profile');
  const timeout = isAccessories ? 30000 : FETCH_TIMEOUT_MS;
  const timer = setTimeout(() => controller.abort(), timeout);
  return fetch(url, { ...init, signal: controller.signal }).finally(() => clearTimeout(timer));
}

/** Один запрос с retry для GET при 502/503 */
async function fetchOnce(url, init, attempt = 0) {
  try {
    const response = await fetchWithTimeout(url, init);
    if (response.status === 502 || response.status === 503) {
      recordUpstreamFailure();
      startCircuitProbe(apiUrl);
      // GET-запросы безопасны — retry с backoff
      const isGet = !init.method || init.method === 'GET';
      if (isGet && attempt < 2) {
        await new Promise((r) => setTimeout(r, 600 * (attempt + 1)));
        return fetchOnce(url, init, attempt + 1);
      }
    } else if (response.ok) {
      recordUpstreamSuccess();
    }
    return response;
  } catch (err) {
    recordUpstreamFailure();
    startCircuitProbe(apiUrl);
    // GET-запросы — retry с backoff
    const isGet = !init.method || init.method === 'GET';
    if (isGet && attempt < 2) {
      await new Promise((r) => setTimeout(r, 600 * (attempt + 1)));
      return fetchOnce(url, init, attempt + 1);
    }
    throw err;
  }
}

function doFetch(url, init) {
  return enqueueApi(() => fetchOnce(url, init));
}

const GET_CACHE_TTL = {
  '/api/news/latest': 5000,        // 5 сек
  '/api/news': 5000,               // 5 сек
  '/api/products': 5000,           // 5 сек
  '/api/products/count': 5000,     // 5 сек
  '/api/categories': 10000,        // 10 сек
  '/api/tags': 10000,              // 10 сек
  '/api/gamification/all': 5000,   // 5 сек
  '/api/user': 3000,               // 3 сек
  '/api/favorites': 3000,          // 3 сек
  '/api/favorites/ids': 3000,      // 3 сек
  '/api/user/library': 3000,       // 3 сек
  '/api/notifications': 3000,      // 3 сек
  '/api/accessories': 5000,        // 5 сек
  '/api/accessories/profile': 5000,// 5 сек
};

function getCacheTtl(url) {
  const path = url.replace(/\?.*$/, '');
  if (GET_CACHE_TTL[path]) return GET_CACHE_TTL[path];
  if (path.startsWith('/api/gamification/')) return 5000;
  if (path.startsWith('/api/admin/')) return 0; // Без кэша для админки!
  if (path.startsWith('/api/')) return 5000; // По умолчанию 5 сек для всех API
  return 30000; // Для не-API 30 сек
}

export async function apiGet(url, { noCache = false } = {}) {
  const useCookies = !getBearerToken();
  const key = `GET:${url}:${getBearerToken() ? 'bearer' : 'cookie'}`;
  const ttl = noCache ? 0 : getCacheTtl(url);

  // Если noCache=true, очищаем кэш для этого URL перед запросом
  if (noCache) {
    const urlPath = url.replace(/\?.*$/, '');
    // Очищаем memory cache
    memoryGet.delete(key);
    // Очищаем sessionStorage
    try {
      const persistedKey = 'sq_api_cache:GET:' + url;
      if (sessionStorage.getItem(persistedKey)) {
        sessionStorage.removeItem(persistedKey);
      }
    } catch {}
  }

  return dedupeGet(
    key,
    () =>
      doFetch(apiUrl(url), {
        credentials: useCookies ? 'include' : 'same-origin',
        headers: buildHeaders(),
      }),
    ttl
  );
}

export { invalidateGetCache, clearAllCaches } from './apiQueue';

export async function prefetchCsrf() {
  if (getBearerToken()) return getBearerToken();
  csrfTokenPromise = null;
  return fetchCsrfToken();
}

async function fetchCsrfToken() {
  try {
    const response = await doFetch(apiUrl('/api/csrf-cookie'), {
      method: 'GET',
      credentials: 'include',
    });

    if (response.ok) {
      await new Promise((resolve) => setTimeout(resolve, 150));
      return getCsrfToken() || getCsrfTokenFromMeta();
    }
    return null;
  } catch {
    return null;
  }
}

async function ensureCsrfToken() {
  if (getBearerToken()) return null;

  let token = getCsrfToken() || getCsrfTokenFromMeta();
  if (token) return token;

  if (!csrfTokenPromise) {
    csrfTokenPromise = fetchCsrfToken().finally(() => {
      csrfTokenPromise = null;
    });
  }

  return csrfTokenPromise;
}

async function fetchWithCsrfRetry(url, init, retried = false) {
  const path = url.replace(/\?.*$/, '');
  const isGet = !init.method || init.method === 'GET';

  // Circuit breaker блокирует только mutating запросы (POST/PUT/DELETE).
  // GET-запросы безопасны для повторения — пускаем их всегда.
  if (!isGet && isCircuitOpen() && !AUTH_PATH.test(path)) {
    return new Response(JSON.stringify({ message: 'API временно недоступен' }), {
      status: 503,
      headers: { 'Content-Type': 'application/json' },
    });
  }

  const useCookies = !getBearerToken();

  if (getBearerToken()) {
    return doFetch(apiUrl(url), {
      ...init,
      credentials: 'same-origin',
      headers: buildHeaders(init.headers || {}),
    });
  }

  const token = await ensureCsrfToken();
  const response = await doFetch(apiUrl(url), {
    ...init,
    credentials: 'include',
    headers: {
      ...buildHeaders(init.headers || {}),
      ...(token ? { 'X-XSRF-TOKEN': token } : {}),
    },
  });

  if (response.status === 419 && !retried) {
    if (/\/api\/(login|register)$/.test(url.replace(/\?.*$/, ''))) {
      return response;
    }
    csrfTokenPromise = null;
    await fetchCsrfToken();
    return fetchWithCsrfRetry(url, init, true);
  }

  return response;
}

async function authPost(url, data, attempt = 0) {
  resetCircuit();
  let response;
  try {
    response = await enqueueApi(() =>
      fetch(apiUrl(url), {
        method: 'POST',
        headers: buildHeaders({ 'Content-Type': 'application/json' }),
        credentials: 'include',
        body: JSON.stringify(data),
      })
    );
  } catch {
    if (attempt < 2) {
      await new Promise((r) => setTimeout(r, 1500 * (attempt + 1)));
      return authPost(url, data, attempt + 1);
    }
    recordUpstreamFailure();
    throw new Error('network');
  }

  if (response.ok) {
    recordUpstreamSuccess();
    notifyIfMutated(url, response);
    return response;
  }

  if ((response.status === 502 || response.status === 503) && attempt < 2) {
    await new Promise((r) => setTimeout(r, 1500 * (attempt + 1)));
    return authPost(url, data, attempt + 1);
  }

  if (response.status === 502 || response.status === 503) {
    recordUpstreamFailure();
  }

  return response;
}

export async function apiPost(url, data = {}, attempt = 0) {
  const path = url.replace(/\?.*$/, '');
  if (AUTH_PATH.test(path)) {
    return authPost(url, data);
  }

  const response = await fetchWithCsrfRetry(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });

  if ((response.status === 502 || response.status === 503) && attempt < 2) {
    await new Promise((r) => setTimeout(r, 800 * (attempt + 1)));
    return apiPost(url, data, attempt + 1);
  }

  notifyIfMutated(url, response);
  return response;
}

/**
 * Приблизительный размер тела multipart (файлы + строковые поля).
 * Важно: у Vercel жёсткий лимит ~4.5 MiB на тело запроса в Serverless Function — трафик
 * на /api/beget не может пронести файл больше этого через прокси (см. доку Vercel / KB).
 */
export function estimateFormDataPayloadBytes(formData) {
  if (!formData || typeof formData.entries !== 'function') return 0;
  let bytes = 0;
  try {
    for (const [, value] of formData.entries()) {
      if (typeof File !== 'undefined' && value instanceof File) {
        bytes += Number(value.size) || 0;
      } else if (typeof Blob !== 'undefined' && value instanceof Blob) {
        bytes += Number(value.size) || 0;
      } else if (typeof value === 'string') {
        bytes += new TextEncoder().encode(value).length;
      }
    }
  } catch {
    return 0;
  }
  return bytes;
}

/** ~4.5 MiB: платформенный потолок Vercel на вход в Serverless Function (не снимается bodyParser/streaming). */
export const VERCEL_SERVERLESS_MAX_BODY_BYTES = 4.5 * 1024 * 1024;

/**
 * Крупный multipart не дойдёт до Beget через *.vercel.app/api → api/beget.js.
 * Выход: сборка с VITE_API_BASE_URL на HTTPS Laravel (или VITE_API_THROUGH_VERCEL_PROXY=0 и прямой API).
 */
export function multipartBlockedByVercelIngress(formData) {
  const n = estimateFormDataPayloadBytes(formData);
  if (n <= VERCEL_SERVERLESS_MAX_BODY_BYTES) return false;
  const base = String(import.meta.env.VITE_API_BASE_URL || '').trim();
  if (base.startsWith('https://')) return false;
  if (typeof window === 'undefined') return false;
  const h = window.location.hostname;
  if (h === 'localhost' || h === '127.0.0.1' || h.endsWith('.local')) return false;
  if (/\.vercel\.app$/i.test(h)) return true;
  if (String(import.meta.env.VITE_API_THROUGH_VERCEL_PROXY || '') === '1') return true;
  return false;
}

/** Прямой origin API для больших FormData (когда сборка без VITE_API_BASE_URL → идём через прокси). */
function directApiOriginForUploads() {
  const explicit = String(import.meta.env.VITE_DIRECT_API_ORIGIN || '').replace(/\/$/, '');
  if (explicit) return explicit;
  return (import.meta.env.VITE_API_BASE_URL || '').replace(/\/$/, '');
}

/** Порог: выше него POST multipart при наличии HTTPS API-ориджина уходит на него напрямую (экономия на прокси). На http:// API с HTTPS-страницы прямой вызов невозможен — всегда прокси. */
function largeUploadThresholdBytes() {
  const raw = Number(import.meta.env.VITE_LARGE_UPLOAD_THRESHOLD_BYTES ?? 9 * 1024 * 1024);
  return Number.isFinite(raw) && raw > 1024 ? raw : 9 * 1024 * 1024;
}

function resolveMultipartPostUrl(pathOrUrl, formData) {
  const alreadyAbsolute = /^https?:\/\//i.test(pathOrUrl);
  if (alreadyAbsolute) return pathOrUrl;

  const bytes = estimateFormDataPayloadBytes(formData);
  if (bytes < largeUploadThresholdBytes()) return pathOrUrl;

  const origin = directApiOriginForUploads();
  if (!origin) return pathOrUrl;

  /** Страница на HTTPS (напр. Vercel) не может дергать http:// API напрямую (mixed content). Оставляем относительный URL → прокси beget.js */
  if (typeof window !== 'undefined' && window.location.protocol === 'https:' && /^http:\/\//i.test(origin)) {
    return pathOrUrl;
  }

  const path = pathOrUrl.startsWith('/') ? pathOrUrl : `/${pathOrUrl}`;
  return `${origin}${path}`;
}

export async function apiPostForm(url, formData) {
  const target = resolveMultipartPostUrl(url, formData);
  const isAbsolute = /^https?:\/\//i.test(target);
  const finalUrl = isAbsolute ? target : apiUrl(target);

  // Multipart upload — большой таймаут (60с), минуя circuit breaker и очередь
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 60000);

  try {
    const response = await fetch(finalUrl, {
      method: 'POST',
      headers: buildHeaders(),
      body: formData,
      signal: controller.signal,
      credentials: isAbsolute ? 'include' : 'same-origin',
    });
    if (response.ok) {
      recordUpstreamSuccess();
      notifyIfMutated(target, response);
    }
    return response;
  } catch (err) {
    recordUpstreamFailure();
    throw err;
  } finally {
    clearTimeout(timeout);
  }
}

export async function apiDelete(url, attempt = 0) {
  const useCookies = !getBearerToken();
  const response = await fetchWithCsrfRetry(url, {
    method: 'DELETE',
    headers: buildHeaders(),
    credentials: useCookies ? 'include' : 'same-origin',
  });
  if ((response.status === 502 || response.status === 503) && attempt < 2) {
    await new Promise((r) => setTimeout(r, 800 * (attempt + 1)));
    return apiDelete(url, attempt + 1);
  }
  notifyIfMutated(url, response);
  return response;
}

export async function apiPut(url, data = {}, attempt = 0) {
  const response = await fetchWithCsrfRetry(url, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });
  if ((response.status === 502 || response.status === 503) && attempt < 2) {
    await new Promise((r) => setTimeout(r, 800 * (attempt + 1)));
    return apiPut(url, data, attempt + 1);
  }
  notifyIfMutated(url, response);
  return response;
}

export async function apiPutForm(url, formData) {
  const target = resolveMultipartPostUrl(url, formData);
  const isAbsolute = /^https?:\/\//i.test(target);
  const finalUrl = isAbsolute ? target : apiUrl(target);

  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 60000);

  try {
    const response = await fetch(finalUrl, {
      method: 'PUT',
      headers: buildHeaders(),
      body: formData,
      signal: controller.signal,
      credentials: isAbsolute ? 'include' : 'same-origin',
    });
    if (response.ok) {
      recordUpstreamSuccess();
      notifyIfMutated(target, response);
    }
    return response;
  } catch (err) {
    recordUpstreamFailure();
    throw err;
  } finally {
    clearTimeout(timeout);
  }
}

export async function apiDownload(url) {
  return doFetch(apiUrl(url), {
    credentials: getBearerToken() ? 'same-origin' : 'include',
    headers: buildHeaders({
      Accept: 'application/octet-stream, application/json',
    }),
  });
}

export function parseFilenameFromDisposition(header) {
  if (!header) return null;
  const utf = header.match(/filename\*=UTF-8''([^;]+)/i);
  if (utf) return decodeURIComponent(utf[1]);
  const plain = header.match(/filename="?([^";]+)"?/i);
  return plain ? plain[1] : null;
}

export { apiUrl } from './apiBase';
