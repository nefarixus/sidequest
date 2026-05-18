<template>
  <div class="main-login">
    <div class="login-container">
      <h2>Войдите сейчас, чтобы исследовать мир VR!</h2>

      <form @submit.prevent="login">
        <div v-if="registered" class="login-success">
          Регистрация прошла успешно! Войдите в свой новый аккаунт.
        </div>
        <div v-if="vkSuccess" class="login-success">
          Вход через ВКонтакте выполнен. Добро пожаловать, {{ vkLogin }}!
        </div>

        <div v-if="error" class="login-error">{{ error }}</div>

        <div class="form-group">
          <label for="email">Email или логин</label>
          <input v-model="email" type="text" id="email" name="email" required class="auth-input login-input">
        </div>

        <div class="form-group">
          <label for="password">Пароль</label>
          <input v-model="password" type="password" id="password" name="password" required class="auth-input login-input">
        </div>

        <RouterLink to="/password/reset" class="forgot-password">Забыли пароль?</RouterLink>

        <div class="btn-group">
          <button type="submit" class="btn-login" :disabled="loading">
            {{ loading ? 'Вход...' : 'Войти' }}
          </button>
          <div class="social-icons">
            <a href="#" class="social-btn">
              <img src="/images/ic_baseline-discord.png" alt="Discord">
            </a>
            <a href="#" class="social-btn">
              <img src="/images/mdi_github.png" alt="GitHub">
            </a>
            <a href="#" class="social-btn">
              <img src="/images/flowbite_google-solid.png" alt="Google">
            </a>
            <a :href="vkAuthUrl" class="social-btn social-btn-vk" title="Войти через ВКонтакте">
              <span class="vk-icon">VK</span>
            </a>
          </div>
        </div>
      </form>

      <div class="login-footer">
        <p>Нет аккаунта?</p>
        <RouterLink to="/register">Создайте здесь!</RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter, useRoute, RouterLink } from 'vue-router';
import { apiPost } from '../utils/api';
import { resetCircuit } from '../utils/apiCircuit';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import { apiUrl } from '../utils/apiBase';

const vkAuthUrl = apiUrl('/api/auth/vk');

const router = useRouter();
const route = useRoute();
const email = ref('');
const password = ref('');
const error = ref('');
const loading = ref(false);
const registered = ref(false);
const vkSuccess = ref(false);
const vkLogin = ref('');

const { setUser, checkAuth } = useAuth();
const toast = useToast();

onMounted(() => {
  resetCircuit();

  if (route.query.registered === '1') registered.value = true;

  if (route.query.vk_success === '1') {
    vkLogin.value = String(route.query.login || '');
    const role = String(route.query.role || 'user');
    vkSuccess.value = true;
    checkAuth().then(() => {
      toast.success(`Добро пожаловать, ${vkLogin.value}!`);
      setTimeout(() => router.replace('/'), 1800);
    });
  }

  if (route.query.error === 'vk_failed') {
    error.value = 'Не удалось войти через ВКонтакте. Попробуйте снова.';
  }
});

const login = async () => {
  error.value = '';
  loading.value = true;

  try {
    // login/register без CSRF на сервере (VerifyCsrfToken except)
    const response = await apiPost('/api/login', {
      login: email.value,
      password: password.value,
    });

    if (response.status === 500) {
      error.value =
        'Ошибка сервера (500). Удалите cookies для сайта, залейте на Beget EncryptCookies.php и VerifyCsrfToken.php, redeploy Vercel.';
      return;
    }

    if (response.status === 502 || response.status === 503) {
      error.value =
        'Сервер временно недоступен. Подождите 10–20 секунд и нажмите «Войти» ещё раз. Если не помогает — проверьте http://rxeltyi.beget.tech/api/health';
      return;
    }

    let data: {
      message?: string;
      token?: string;
      user?: { login: string };
    };
    try {
      data = await response.json();
    } catch {
      error.value =
        'Сервер вернул не JSON (часто 502/500). Проверьте Beget: storage/logs/laravel.log';
      return;
    }

    if (response.status === 419) {
      error.value =
        'Ошибка сессии (419). Очистите cookies для sidequest-xi-seven.vercel.app, на Beget: SESSION_DRIVER=cookie и залейте app/Http/Middleware/VerifyCsrfToken.php, затем php artisan config:clear.';
      return;
    }

    if (response.ok) {
      if (!data.token || !data.user) {
        error.value =
          'Сервер не вернул token. Залейте AuthController.php и выполните migrate на Beget.';
        return;
      }
      setUser(data.user, data.token);
      toast.success(`Добро пожаловать, ${data.user.login}!`);
      const redirectTo = (route.query.redirect as string) || '/';
      router.push(redirectTo);
    } else {
      error.value = data.message || 'Неверный email или пароль.';
    }
  } catch (err) {
    console.error('[Login] Network error:', err);
    error.value = 'Сеть недоступна. Проверьте Beget и прокси Vercel.';
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.auth-input {
  width: 100%;
  padding: 10px 15px;
  border-radius: 8px;
  border: 1px solid #333;
  background: #1e1e1e;
  color: #eee;
  font-size: 1rem;
  transition: border-color 0.2s;
}
.auth-input:focus {
  border-color: #7a3a9b;
  outline: none;
}

.login-success {
  background: rgba(34, 197, 94, 0.1);
  border: 1px solid rgba(34, 197, 94, 0.3);
  border-radius: 6px;
  color: #86efac;
  padding: 10px 14px;
  margin-bottom: 16px;
  font-size: 14px;
  text-align: center;
}
.login-error {
  background: rgba(239, 68, 68, 0.1);
  border: 1px solid rgba(239, 68, 68, 0.3);
  border-radius: 6px;
  color: #fca5a5;
  padding: 10px 14px;
  margin-bottom: 16px;
  font-size: 14px;
  text-align: center;
}
.social-btn-vk {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: #0077FF;
  transition: opacity 0.2s;
}
.social-btn-vk:hover { opacity: 0.85; }
.vk-icon {
  color: #fff;
  font-weight: 800;
  font-size: 13px;
  letter-spacing: -0.5px;
  font-family: sans-serif;
}
</style>
