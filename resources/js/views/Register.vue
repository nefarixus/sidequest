<template>
  <div class="main-login">
    <div class="login-container">
      <h2>Создайте аккаунт СайдКвест!</h2>

      <div v-if="success" class="login-success">
        <p>Вы успешно зарегистрировались!</p>
        <p>Ваш email: <strong>{{ registeredEmail }}</strong></p>
        <p><RouterLink to="/login?registered=1" class="nav-text">Войдите в аккаунт</RouterLink></p>
      </div>

      <form v-else @submit.prevent="register">
        <div v-if="error" class="login-error">{{ error }}</div>

        <div class="form-group">
          <label for="login">Логин</label>
          <input v-model="login" type="text" id="login" name="login" required class="auth-input login-input">
        </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input v-model="email" type="email" id="email" name="email" required class="auth-input login-input">
        </div>

        <div class="form-group">
          <label for="password">Пароль</label>
          <input v-model="password" type="password" id="password" name="password" required minlength="6" class="auth-input login-input">
        </div>

        <div class="btn-group">
          <button type="submit" class="btn-login" :disabled="loading">
            {{ loading ? 'Регистрация...' : 'Зарегистрироваться' }}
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
          </div>
        </div>
      </form>

      <div class="login-footer">
        <p>Уже есть аккаунт?</p>
        <RouterLink to="/login">Войдите здесь!</RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { apiPost, prefetchCsrf } from '../utils/api';
import { useToast } from '../stores/toast';

const router = useRouter();
const toast = useToast();

const login = ref('');
const email = ref('');
const password = ref('');
const error = ref('');
const loading = ref(false);
const success = ref(false);
const registeredEmail = ref('');

const register = async () => {
  error.value = '';
  loading.value = true;

  try {
    await prefetchCsrf();
    const response = await apiPost('/api/register', {
      login: login.value,
      email: email.value,
      password: password.value,
    });

    const data = await response.json();

    if (response.ok) {
      success.value = true;
      registeredEmail.value = email.value;
      toast.success('Регистрация прошла успешно! Войдите в аккаунт.');
      login.value = '';
      email.value = '';
      password.value = '';
    } else {
      if (data.errors) {
        const firstError = Object.values(data.errors)[0];
        error.value = Array.isArray(firstError) ? firstError[0] as string : String(firstError);
      } else {
        error.value = data.message || 'Ошибка при регистрации.';
      }
    }
  } catch (err) {
    console.error('Registration error:', err);
    error.value = 'Произошла ошибка при регистрации. Пожалуйста, попробуйте еще раз.';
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
</style>
