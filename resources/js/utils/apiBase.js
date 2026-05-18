/**
 * Базовый URL API.
 * Если HTTP бэкенд с HTTPS фронтенда → используем Vercel прокси (/api/beget).
 * Локально и на Beget (монолит) → относительные URL (/api/...).
 */
export const API_BASE = (import.meta.env.VITE_API_BASE_URL || '').replace(/\/$/, '');

export function apiUrl(path) {
  if (!path) return API_BASE || '/';
  if (path.startsWith('http://') || path.startsWith('https://')) {
    return path;
  }
  const p = path.startsWith('/') ? path : `/${path}`;
  
  // Если HTTP бэкенд с HTTPS фронтенда → используем прокси /api/beget
  if (API_BASE && API_BASE.startsWith('http://') && typeof window !== 'undefined' && window.location.protocol === 'https:') {
    // Превращаем /api/admin/news/8 → /api/beget?target=api&path=admin/news/8
    const apiPath = p.replace(/^\/api\//, '');
    return `/api/beget?target=api&path=${apiPath}`;
  }
  
  return API_BASE ? `${API_BASE}${p}` : p;
}

/** Проверяем Mixed Content: HTTPS страница + HTTP API */
export function needsProxy() {
  return API_BASE && API_BASE.startsWith('http://') && typeof window !== 'undefined' && window.location.protocol === 'https:';
}
