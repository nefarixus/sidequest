import { apiUrl } from './apiBase';

/**
 * Resolve product/news cover reference to a browser-loadable URL.
 * Supports static files (/images/foo.jpg), API blobs (blob:42), and legacy data URIs.
 */
export function imgSrc(img) {
  if (!img) return '';
  if (
    img.startsWith('data:') ||
    img.startsWith('http://') ||
    img.startsWith('https://')
  ) {
    return img;
  }
  if (img.startsWith('/api/')) {
    return apiUrl(img);
  }
  if (img.startsWith('blob:')) {
    return apiUrl(`/api/images/${img.slice(5)}`);
  }
  if (img.startsWith('uploads/')) {
    return apiUrl(`/api/storage/${img}`);
  }
  // Пути вида /accessories/... — уже абсолютные, отдаём как есть
  if (img.startsWith('/')) {
    return apiUrl(img);
  }
  return `/images/${img}`;
}
