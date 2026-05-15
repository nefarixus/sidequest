import { ref, computed } from 'vue';
import { apiGet, apiPost } from '../utils/api';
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

export const setUser = (userData: any, token?: string | null) => {
  isLoggedIn.value = true;
  userLogin.value = userData.login || '';
  userEmail.value = userData.email || '';
  userRole.value = userData.role || '';
  userId.value = userData.id ?? null;
  pointsBalance.value = Number(userData.points_balance ?? 0);

  if (token) {
    setBearerToken(token);
  }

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
};

const _hasAuthCache = (): boolean => {
  try {
    return Boolean(localStorage.getItem(STORAGE_KEY)) && Boolean(getBearerToken());
  } catch {
    return false;
  }
};

export const checkAuth = (): Promise<void> => {
  if (!_hasAuthCache()) {
    _clearUser();
    return Promise.resolve();
  }

  if (_authPromise) return _authPromise;

  _authPromise = apiGet('/api/user')
    .then((response) => {
      if (response.ok) return response.json().then((u) => setUser(u));
      _clearUser();
    })
    .catch(() => _clearUser())
    .finally(() => {
      _authPromise = null;
    });

  return _authPromise;
};

export const refreshPointsBalance = async (): Promise<void> => {
  if (!isLoggedIn.value || !getBearerToken()) return;
  try {
    const response = await apiGet('/api/user');
    if (response.ok) {
      const user = await response.json();
      pointsBalance.value = Number(user.points_balance ?? 0);
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const data = JSON.parse(raw);
        data.points_balance = pointsBalance.value;
        localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
      }
    } else if (response.status === 401) {
      _clearUser();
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
