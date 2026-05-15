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

export const setUser = (userData: any) => {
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

const _loadFromStorage = (): boolean => {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (!raw) return false;
    const data = JSON.parse(raw);
    isLoggedIn.value = true;
    userLogin.value = data.login || '';
    userEmail.value = data.email || '';
    userRole.value = data.role || '';
    userId.value = data.id ?? null;
    pointsBalance.value = Number(data.points_balance ?? 0);
    return true;
  } catch {
    return false;
  }
};

export const checkAuth = (): Promise<void> => {
  _loadFromStorage();

  if (!isLoggedIn.value) {
    return Promise.resolve();
  }

  if (_authPromise) return _authPromise;

  _authPromise = apiGet('/api/user')
    .then(response => {
      if (response.ok) return response.json().then(setUser);
      _clearUser();
    })
    .catch(() => _clearUser())
    .finally(() => {
      _authPromise = null;
    });

  return _authPromise;
};

/** Обновить баланс баллов с сервера (после покупки, награды и т.д.) */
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
