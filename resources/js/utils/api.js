import { apiUrl } from './apiBase';

let csrfTokenPromise = null;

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

/** Вызвать перед login/register — свежий CSRF в той же сессии */
export async function prefetchCsrf() {
  csrfTokenPromise = null;
  return fetchCsrfToken();
}

async function fetchCsrfToken() {
  try {
    const response = await fetch(apiUrl('/sanctum/csrf-cookie'), {
      method: 'GET',
      credentials: 'include',
    });

    if (response.ok) {
      await new Promise((resolve) => setTimeout(resolve, 150));

      let token = getCsrfToken();
      if (token) return token;

      token = getCsrfTokenFromMeta();
      if (token) return token;
    }

    console.warn('CSRF token not available. Status:', response.status);
    return null;
  } catch (error) {
    console.warn('Error fetching CSRF token:', error.message);
    return null;
  }
}

async function ensureCsrfToken() {
  let token = getCsrfToken() || getCsrfTokenFromMeta();
  if (token) return token;

  if (!csrfTokenPromise) {
    csrfTokenPromise = fetchCsrfToken().finally(() => {
      csrfTokenPromise = null;
    });
  }

  return csrfTokenPromise;
}

/** Повтор при 502 — Beget под нагрузкой отвечает ошибкой прокси Vercel */
async function fetchWithRetry(url, init, attempt = 0) {
  const response = await fetch(url, init);
  if (response.status === 502 && attempt < 2) {
    await new Promise((r) => setTimeout(r, 350 * (attempt + 1)));
    return fetchWithRetry(url, init, attempt + 1);
  }
  return response;
}

/** GET не требует CSRF; лишние вызовы sanctum/csrf-cookie перегружали Beget → 502 */
export async function apiGet(url) {
  return fetchWithRetry(apiUrl(url), {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  });
}

async function fetchWithCsrfRetry(url, init, retried = false) {
  const token = await ensureCsrfToken();
  const response = await fetchWithRetry(apiUrl(url), {
    ...init,
    credentials: 'include',
    headers: {
      ...(init.headers || {}),
      ...(token ? { 'X-XSRF-TOKEN': token } : {}),
    },
  });

  if (response.status === 419 && !retried) {
    csrfTokenPromise = null;
    await fetchCsrfToken();
    return fetchWithCsrfRetry(url, init, true);
  }

  return response;
}

export async function apiPost(url, data = {}) {
  return fetchWithCsrfRetry(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    body: JSON.stringify(data),
  });
}

export async function apiPostForm(url, formData) {
  return fetchWithCsrfRetry(url, {
    method: 'POST',
    headers: { Accept: 'application/json' },
    body: formData,
  });
}

export async function apiPut(url, data = {}) {
  return fetchWithCsrfRetry(url, {
    method: 'PUT',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    body: JSON.stringify(data),
  });
}

export async function apiDelete(url) {
  return fetchWithCsrfRetry(url, {
    method: 'DELETE',
    headers: { Accept: 'application/json' },
  });
}

export async function apiDownload(url) {
  const token = await ensureCsrfToken();
  return fetchWithRetry(apiUrl(url), {
    credentials: 'include',
    headers: {
      Accept: 'application/octet-stream, application/json',
      ...(token ? { 'X-XSRF-TOKEN': token } : {}),
    },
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
