import { ref } from 'vue';
import { apiGet, apiPost, invalidateGetCache } from '../utils/api';
import { isCircuitOpen } from '../utils/apiCircuit';
import { getBearerToken } from '../utils/authToken';
import { invalidateGamificationCache } from './gamification';

const favorites = ref<any[]>([]);
const favoriteIds = ref<Set<number>>(new Set());
const loadingFavorites = ref(false);
let _loaded = false;
let _loadGeneration = 0;

const load = async (force = false) => {
  if (!getBearerToken()) return;
  if (_loaded && !force) return;
  if (isCircuitOpen() && _loaded) return;

  const generation = ++_loadGeneration;
  loadingFavorites.value = true;
  try {
    const res = await apiGet('/api/favorites');
    if (generation !== _loadGeneration || !getBearerToken()) return;

    if (res.status === 401) {
      reset();
      return;
    }

    if (res.ok) {
      favorites.value = await res.json();
      favoriteIds.value = new Set(favorites.value.map((f: any) => f.id));
      _loaded = true;
    }
  } catch {}
  finally {
    if (generation === _loadGeneration) {
      loadingFavorites.value = false;
    }
  }
};

const toggle = async (productId: number): Promise<'added' | 'removed' | null> => {
  if (!getBearerToken()) return null;
  try {
    const res = await apiPost('/api/favorites/toggle', { product_id: productId });
    if (res.ok) {
      const data = await res.json();
      if (data.status === 'added') {
        favoriteIds.value.add(productId);
        await load(true);
      } else {
        favoriteIds.value.delete(productId);
        favorites.value = favorites.value.filter((f: any) => f.id !== productId);
      }
      // Сбрасываем кэш геймификации — метрика favorites_today должна обновиться
      invalidateGamificationCache();
      return data.status;
    }
  } catch {}
  return null;
};

const isFav = (productId: number) => favoriteIds.value.has(productId);

const reset = () => {
  _loadGeneration += 1;
  favorites.value = [];
  favoriteIds.value = new Set();
  _loaded = false;
  loadingFavorites.value = false;
  invalidateGetCache('GET:/api/favorites');
};

export const useFavorites = () => ({
  favorites,
  favoriteIds,
  loadingFavorites,
  load,
  toggle,
  isFav,
  reset,
});