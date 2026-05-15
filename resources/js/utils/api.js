import { apiUrl } from './apiBase';
import {
  isCircuitOpen,
  recordUpstreamFailure,
  recordUpstreamSuccess,
  resetCircuit,
} from './apiCircuit';
import { dedupeGet, enqueueApi, invalidateGetCache } from './apiQueue';
import { getBearerToken } from './authToken';

let csrfTokenPromise = null;

const AUTH_PATH = /^\/api\/(login|register)$/;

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

/** Один запрос, без retry на 502 — иначе лавина в консоли */
async function fetchOnce(url, init) {
  try {
    const response = await fetch(url, init);
    if (response.status === 502 || response.status === 503) {
      recordUpstreamFailure();
    } else if (response.ok) {
      recordUpstreamSuccess();
    }
    return response;
  } catch (err) {
    recordUpstreamFailure();
    throw err;
  }
}

function doFetch(url, init) {
  return enqueueApi(() => fetchOnce(url, init));
}

const GET_CACHE_TTL = {
  '/api/news/latest': 300000,
  '/api/news': 300000,
  '/api/products': 180000,
  '/api/products/count': 300000,
  '/api/categories': 600000,
  '/api/tags': 600000,
  '/api/gamification/all': 300000,
  '/api/user': 300000,
  '/api/favorites': 300000,
  '/api/favorites/ids': 300000,
  '/api/user/library': 300000,
  '/api/notifications': 180000,
};

function getCacheTtl(url) {
  const path = url.replace(/\?.*$/, '');
  if (GET_CACHE_TTL[path]) return GET_CACHE_TTL[path];
  if (path.startsWith('/api/gamification/')) return 300000;
  if (path.startsWith('/api/admin/')) return 120000;
  return 120000;
}

export async function apiGet(url, { noCache = false } = {}) {
  const useCookies = !getBearerToken();
  const key = `GET:${url}:${getBearerToken() ? 'bearer' : 'cookie'}`;
  const ttl = noCache ? 0 : getCacheTtl(url);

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

export { invalidateGetCache };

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
  if (isCircuitOpen() && !AUTH_PATH.test(path)) {
    return new Response(JSON.stringify({ message: 'API временно недоступен' }), {
      status: 503,
      headers: { 'Content-Type': 'application/json' },
    });
  }

  if (getBearerToken()) {
    return doFetch(apiUrl(url), {
      ...init,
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

export async function apiPost(url, data = {}) {
  const path = url.replace(/\?.*$/, '');
  if (AUTH_PATH.test(path)) {
    return authPost(url, data);
  }

  return fetchWithCsrfRetry(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });
}

export async function apiPostForm(url, formData) {
  return fetchWithCsrfRetry(url, {
    method: 'POST',
    headers: buildHeaders(),
    body: formData,
  });
}

export async function apiPut(url, data = {}) {
  return fetchWithCsrfRetry(url, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });
}

export async function apiDelete(url) {
  return fetchWithCsrfRetry(url, {
    method: 'DELETE',
    headers: buildHeaders(),
  });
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
