import { ref, computed } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { invalidateGetCache } from '../utils/apiQueue';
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
};

export const checkAuth = (): Promise<void> => {
  const token = getBearerToken();
  if (!token) {
    _clearUser();
    return Promise.resolve();
  }

  if (_authPromise) return _authPromise;

  const verify = async (attempt = 0): Promise<void> => {
    const response = await apiGet('/api/user');
    if (response.ok) {
      await response.json().then((u) => setUser(u, token));
      return;
    }
    if (response.status === 401 && attempt < 2) {
      await new Promise((r) => setTimeout(r, 350));
      return verify(attempt + 1);
    }
    if (response.status === 401) {
      _clearUser();
    }
  };

  _authPromise = verify()
    .catch(() => {
      // сеть — не выкидываем, остаёмся на кэше
    })
    .finally(() => {
      _authPromise = null;
    });

  return _authPromise;
};

/** Не разлогинивает при 401 — иначе «тихий» вылет при смене страницы */
export const refreshPointsBalance = async (): Promise<void> => {
  if (!getBearerToken()) return;
  try {
    const response = await apiGet('/api/user');
    if (!response.ok) return;

    const user = await response.json();
    pointsBalance.value = Number(user.points_balance ?? 0);
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const data = JSON.parse(raw);
      setUser({ ...data, points_balance: pointsBalance.value }, getBearerToken());
    }
  } catch {
    // silent
  }
};

export const logout = async () => {
  try {
    await apiPost('/api/logout');
  } catch {
    // silent
  }
  _clearUser();
  _authPromise = null;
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
