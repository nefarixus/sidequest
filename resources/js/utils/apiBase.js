/**
 * Базовый URL API (Beget). На Vercel в Environment: VITE_API_BASE_URL=https://api.ваш-домен.ru
 * Локально и на Beget (монолит) — пусто, запросы идут на тот же origin (/api/...).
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
