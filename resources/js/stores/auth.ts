import { ref, computed } from 'vue';
import { apiGet, apiPost } from '../utils/api';

const STORAGE_KEY = 'auth_user';

const isLoggedIn = ref(false);
const userLogin = ref('');
const userEmail = ref('');
const userRole = ref('');
const userId = ref<number | null>(null);
const pointsBalance = ref(0);
const isAdmin = computed(() => userRole.value === 'admin');

let _authPromise: Promise<void> | null = null;
/** После login не сбрасывать пользователя при первом 401 (сессия ещё записывается) */
let _loginGraceUntil = 0;

export const setUser = (userData: any) => {
  _loginGraceUntil = Date.now() + 8000;
  isLoggedIn.value = true;
  userLogin.value = userData.login || '';
  userEmail.value = userData.email || '';
  userRole.value = userData.role || '';
  userId.value = userData.id ?? null;
  pointsBalance.value = Number(userData.points_balance ?? 0);
  localStorage.setItem(STORAGE_KEY, JSON.stringify({
    id: userId.value,
    login: userLogin.value,
    email: userEmail.value,
    role: userRole.value,
    points_balance: pointsBalance.value,
  }));
};

const _clearUser = () => {
  isLoggedIn.value = false;
  userLogin.value = '';
  userEmail.value = '';
  userRole.value = '';
  userId.value = null;
  pointsBalance.value = 0;
  localStorage.removeItem(STORAGE_KEY);
};

/** Только читает кэш; isLoggedIn НЕ выставляет — иначе лишние 401 до проверки сессии */
const _readStorage = (): boolean => {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    return Boolean(raw);
  } catch {
    return false;
  }
};

export const checkAuth = (): Promise<void> => {
  if (!_readStorage()) {
    _clearUser();
    return Promise.resolve();
  }

  if (_authPromise) return _authPromise;

  const verifySession = async (retried = false): Promise<void> => {
    const response = await apiGet('/api/user');
    if (response.ok) {
      await response.json().then(setUser);
      return;
    }
    if (response.status === 401 && !retried) {
      await new Promise((r) => setTimeout(r, 400));
      return verifySession(true);
    }
    if (Date.now() < _loginGraceUntil) return;
    _clearUser();
  };

  _authPromise = verifySession()
    .catch(() => {
      if (Date.now() >= _loginGraceUntil) _clearUser();
    })
    .finally(() => {
      _authPromise = null;
    });

  return _authPromise;
};

export const refreshPointsBalance = async (): Promise<void> => {
  if (!isLoggedIn.value) return;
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
    } else if (response.status === 401 && Date.now() >= _loginGraceUntil) {
      _clearUser();
    }
  } catch {
    // silent
  }
};

export const logout = async () => {
  try {
    await apiPost('/api/logout');
  } catch {}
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
