/**
 * Базовый URL API (Beget).
 * Локально (localhost) — относительные URL (/api/...)
 * Vercel проксирует /api/* через vercel.json → beget.js → HTTP Beget
 */
export const API_BASE = (import.meta.env.VITE_API_BASE_URL || '').replace(/\/$/, '');

export function apiUrl(path) {
  if (!path) return API_BASE || '/';
  if (path.startsWith('http://') || path.startsWith('https://')) {
    return path;
  }
  const p = path.startsWith('/') ? path : `/${path}`;
  return API_BASE ? `${API_BASE}${p}` : p;
}

/** Проверяем, нужен ли прокси (HTTPS фронт + HTTP бэк) */
export function needsProxy() {
  return API_BASE && API_BASE.startsWith('http://') && typeof window !== 'undefined' && window.location.protocol === 'https:';
}
