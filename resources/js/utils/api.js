import { apiUrl } from './apiBase';
import { dedupeGet, enqueueApi, invalidateGetCache } from './apiQueue';
import { getBearerToken } from './authToken';

let csrfTokenPromise = null;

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

export async function prefetchCsrf() {
  if (getBearerToken()) return getBearerToken();
  csrfTokenPromise = null;
  return fetchCsrfToken();
}

async function fetchCsrfToken() {
  try {
    const response = await enqueueApi(() =>
      fetchWithRetry(apiUrl('/api/csrf-cookie'), {
        method: 'GET',
        credentials: 'include',
      })
    );

    if (response.ok) {
      await new Promise((resolve) => setTimeout(resolve, 150));
      return getCsrfToken() || getCsrfTokenFromMeta();
    }

    console.warn('CSRF token not available. Status:', response.status);
    return null;
  } catch (error) {
    console.warn('Error fetching CSRF token:', error.message);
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

async function fetchWithRetry(url, init, attempt = 0) {
  try {
    const response = await fetch(url, init);
    if ((response.status === 502 || response.status === 503) && attempt < 5) {
      await new Promise((r) => setTimeout(r, 600 * (attempt + 1)));
      return fetchWithRetry(url, init, attempt + 1);
    }
    return response;
  } catch (err) {
    if (attempt < 3) {
      await new Promise((r) => setTimeout(r, 800 * (attempt + 1)));
      return fetchWithRetry(url, init, attempt + 1);
    }
    throw err;
  }
}

function doFetch(url, init) {
  return enqueueApi(() => fetchWithRetry(url, init));
}

const GET_CACHE_TTL = {
  '/api/news/latest': 300000,
  '/api/news': 180000,
  '/api/products': 120000,
  '/api/products/count': 300000,
  '/api/categories': 600000,
  '/api/tags': 600000,
  '/api/gamification/all': 120000,
  '/api/user': 60000,
  '/api/favorites': 120000,
  '/api/favorites/ids': 120000,
  '/api/user/library': 120000,
  '/api/notifications': 60000,
};

function getCacheTtl(url) {
  const path = url.replace(/\?.*$/, '');
  if (GET_CACHE_TTL[path]) return GET_CACHE_TTL[path];
  if (path.startsWith('/api/gamification/')) return 120000;
  if (path.startsWith('/api/admin/')) return 90000;
  return 45000;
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

async function fetchWithCsrfRetry(url, init, retried = false) {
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

const AUTH_PATH = /^\/api\/(login|register)$/;

export async function apiPost(url, data = {}) {
  const path = url.replace(/\?.*$/, '');
  if (AUTH_PATH.test(path)) {
    return doFetch(apiUrl(url), {
      method: 'POST',
      headers: buildHeaders({ 'Content-Type': 'application/json' }),
      body: JSON.stringify(data),
    });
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
