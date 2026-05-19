import { ref, computed } from 'vue';
import { apiGet } from '../utils/api';
import { apiUrl } from '../utils/apiBase';
import { isCircuitOpen, resetCircuit } from '../utils/apiCircuit';
import { invalidateGetCache } from '../utils/apiQueue';
import { clearPersistedCache } from '../utils/apiPersistCache';
import { clearBearerToken, getBearerToken, setBearerToken } from '../utils/authToken';

const STORAGE_KEY = 'auth_user';

const isLoggedIn = ref(false);
const userLogin = ref('');
const userEmail = ref('');
const userRole = ref('');
const userId = ref<number | null>(null);
const pointsBalance = ref(0);
const isAdmin = computed(() => userRole.value === 'admin');

let _authPromise: Promise<void> | null = null;
let _lastSoftVerify = 0;

function hydrateFromStorage() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    const token = getBearerToken();
    if (!raw || !token) return;

    const data = JSON.parse(raw);
    isLoggedIn.value = true;
    userLogin.value = data.login || '';
    userEmail.value = data.email || '';
    userRole.value = data.role || '';
    userId.value = data.id ?? null;
    pointsBalance.value = Number(data.points_balance ?? 0);
  } catch {
    // ignore
  }
}

hydrateFromStorage();

export const setUser = (userData: any, token?: string | null) => {
  isLoggedIn.value = true;
  userLogin.value = userData.login || '';
  userEmail.value = userData.email || '';
  userRole.value = userData.role || '';
  userId.value = userData.id ?? null;
  pointsBalance.value = Number(userData.points_balance ?? 0);

  const t = token ?? getBearerToken();
  if (t) setBearerToken(t);

  localStorage.setItem(
    STORAGE_KEY,
    JSON.stringify({
      id: userId.value,
      login: userLogin.value,
      email: userEmail.value,
      role: userRole.value,
      points_balance: pointsBalance.value,
    })
  );
};

const _clearUser = () => {
  isLoggedIn.value = false;
  userLogin.value = '';
  userEmail.value = '';
  userRole.value = '';
  userId.value = null;
  pointsBalance.value = 0;
  localStorage.removeItem(STORAGE_KEY);
  clearBearerToken();
  invalidateGetCache();
  clearPersistedCache();
};

/** Мягкая проверка: не спамит /api/user, при 502 остаёмся в аккаунте */
export const checkAuth = (options: { force?: boolean } = {}): Promise<void> => {
  const token = getBearerToken();
  if (!token) {
    _clearUser();
    return Promise.resolve();
  }

  const now = Date.now();
  if (!options.force && isLoggedIn.value && now - _lastSoftVerify < 120000) {
    return Promise.resolve();
  }

  if (_authPromise) return _authPromise;

  if (isCircuitOpen() && isLoggedIn.value) {
    return Promise.resolve();
  }

  _authPromise = (async () => {
    const response = await apiGet('/api/user');
    if (response.ok) {
      await response.json().then((u) => setUser(u, token));
      _lastSoftVerify = Date.now();
      return;
    }
    if (response.status === 401) {
      _clearUser();
    }
    // 502/503 — остаёмся на localStorage, без повторов
  })()
    .catch(() => {})
    .finally(() => {
      _authPromise = null;
    });

  return _authPromise;
};

export const refreshPointsBalance = async (): Promise<void> => {
  if (!getBearerToken() || isCircuitOpen()) return;
  try {
    const response = await apiGet('/api/user', { noCache: true });
    if (!response.ok) return;

    const user = await response.json();
    pointsBalance.value = Number(user.points_balance ?? 0);
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const data = JSON.parse(raw);
      setUser({ ...data, points_balance: pointsBalance.value }, getBearerToken());
    }
  } catch {
    // ignore
  }
};

export const logout = async () => {
  const token = getBearerToken();
  _clearUser();
  _authPromise = null;
  _lastSoftVerify = 0;
  resetCircuit();

  if (!token) return;

  // Сразу чистим UI; отзыв токена — в фоне, без очереди и без auth:sanctum
  try {
    fetch(apiUrl('/api/logout'), {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
      },
      body: '{}',
      keepalive: true,
    }).catch(() => {});
  } catch {
    // silent
  }
};

export function useAuth() {
  return {
    isLoggedIn,
    userLogin,
    userEmail,
    userRole,
    userId,
    pointsBalance,
    isAdmin,
    checkAuth,
    refreshPointsBalance,
    logout,
    setUser,
  };
}
