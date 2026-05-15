import { ref } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { isCircuitOpen } from '../utils/apiCircuit';

const favorites = ref<any[]>([]);
const favoriteIds = ref<Set<number>>(new Set());
const loadingFavorites = ref(false);
let _loaded = false;

const load = async (force = false) => {
  if (_loaded && !force) return;
  if (isCircuitOpen() && _loaded) return;
  loadingFavorites.value = true;
  try {
    const res = await apiGet('/api/favorites');
    if (res.ok) {
      favorites.value = await res.json();
      favoriteIds.value = new Set(favorites.value.map((f: any) => f.id));
      _loaded = true;
    }
  } catch {}
  finally { loadingFavorites.value = false; }
};

const toggle = async (productId: number): Promise<'added' | 'removed' | null> => {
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
      return data.status;
    }
  } catch {}
  return null;
};

const isFav = (productId: number) => favoriteIds.value.has(productId);

const reset = () => {
  favorites.value = [];
  favoriteIds.value = new Set();
  _loaded = false;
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