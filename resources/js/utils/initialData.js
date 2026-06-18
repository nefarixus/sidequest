/**
 * Гидрация начальных данных из HTML.
 * Читает <script id="initial-data"> и кладёт данные в memory cache apiQueue.
 * Это позволяет Vue-компонентам получить данные мгновенно без API запроса.
 */
import { invalidateGetCache, memoryGet } from './apiQueue';

interface InitialData {
  categories: any[];
  tags: any[];
  products_count: number;
  news_latest: any | null;
  accessories: any[];
}

export function hydrateInitialData() {
  try {
    const el = document.getElementById('initial-data');
    if (!el) return;

    const raw = el.textContent?.trim();
    if (!raw) return;

    const data: InitialData = JSON.parse(raw);

    // Кэшируем в memoryGet — это тот же кэш, что использует dedupeGet
    // Ключи совпадают с GET_CACHE_TTL в api.js
    const now = Date.now();

    if (data.categories) {
      const cacheEntry = {
        at: now,
        response: new Response(JSON.stringify(data.categories), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        }),
      };
      memoryGet.set('GET:/api/categories:bearer', cacheEntry);
      memoryGet.set('GET:/api/categories:cookie', cacheEntry);
    }

    if (data.tags) {
      const cacheEntry = {
        at: now,
        response: new Response(JSON.stringify(data.tags), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        }),
      };
      memoryGet.set('GET:/api/tags:bearer', cacheEntry);
      memoryGet.set('GET:/api/tags:cookie', cacheEntry);
    }

    if (typeof data.products_count === 'number') {
      const cacheEntry = {
        at: now,
        response: new Response(JSON.stringify({ count: data.products_count }), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        }),
      };
      memoryGet.set('GET:/api/products/count:bearer', cacheEntry);
      memoryGet.set('GET:/api/products/count:cookie', cacheEntry);
    }

    if (data.news_latest) {
      const cacheEntry = {
        at: now,
        response: new Response(JSON.stringify(data.news_latest), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        }),
      };
      memoryGet.set('GET:/api/news/latest:bearer', cacheEntry);
      memoryGet.set('GET:/api/news/latest:cookie', cacheEntry);
    }

    if (data.accessories) {
      const cacheEntry = {
        at: now,
        response: new Response(JSON.stringify(data.accessories), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        }),
      };
      memoryGet.set('GET:/api/accessories:bearer', cacheEntry);
      memoryGet.set('GET:/api/accessories:cookie', cacheEntry);
    }
  } catch (e) {
    console.warn('[hydrateInitialData] Failed:', e);
  }
}
