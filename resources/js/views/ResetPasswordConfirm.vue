<template>
  <main class="reset-password-confirm-page">
    <h1 class="reset-title">Смена пароля</h1>

    <div v-if="success" class="reset-success">
      <p>Пароль успешно изменён!</p>
      <RouterLink to="/login" class="reset-link">Войти с новым паролем →</RouterLink>
    </div>

    <form v-else @submit.prevent="resetPassword" class="reset-form">
      <label>Email</label>
      <input v-model="email" type="email" required placeholder="example@mail.ru" :readonly="hasEmailFromQuery" :style="hasEmailFromQuery ? 'opacity:0.7;cursor:not-allowed' : ''">

      <label>Новый пароль</label>
      <input v-model="password" type="password" required minlength="6" placeholder="Минимум 6 символов">

      <label>Повторите пароль</label>
      <input v-model="passwordConfirmation" type="password" required minlength="6" placeholder="Повторите пароль">

      <div v-if="error" class="reset-error">{{ error }}</div>

      <button type="submit" :disabled="submitting" class="reset-btn">
        {{ submitting ? 'Обработка...' : 'Сменить пароль' }}
      </button>

      <RouterLink to="/password/reset" class="reset-link-alt">← Вернуться назад</RouterLink>
    </form>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { apiPost } from '../utils/api';
import { useToast } from '../stores/toast';

const router = useRouter();
const route = useRoute();
const toast = useToast();

const email = ref('');
const token = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const submitting = ref(false);
const success = ref(false);
const error = ref('');

const hasEmailFromQuery = computed(() => !!route.query.email);

onMounted(() => {
  // Читаем токен и email из URL query параметров
  const queryToken = route.query.token as string;
  const queryEmail = route.query.email as string;
  if (queryToken) token.value = queryToken;
  if (queryEmail) email.value = decodeURIComponent(queryEmail);
  console.log('[ResetPassword] token:', token.value, 'email:', email.value);
});

const resetPassword = async () => {
  if (password.value !== passwordConfirmation.value) {
    error.value = 'Пароли не совпадают.';
    return;
  }

  if (!token.value) {
    error.value = 'Токен не найден. Перейдите по ссылке из письма.';
    toast.error(error.value);
    return;
  }

  if (!email.value) {
    error.value = 'Email не указан.';
    toast.error(error.value);
    return;
  }

  submitting.value = true;
  error.value = '';

  try {
    const response = await apiPost('/api/password/reset/confirm', {
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
      token: token.value,
    });
    const data = await response.json();

    if (response.ok) {
      success.value = true;
      toast.success('Пароль успешно изменён!');
    } else {
      error.value = data.message || 'Ошибка при смене пароля.';
      toast.error(error.value);
    }
  } catch (err) {
    error.value = 'Произошла ошибка при обработке запроса.';
    toast.error(error.value);
  } finally {
    submitting.value = false;
  }
};
</script>

<style scoped>
.reset-password-confirm-page {
  max-width: 420px;
  margin: 0 auto;
  padding: 48px 16px;
}

.reset-title {
  font-size: 26px;
  font-family: var(--font-display);
  font-weight: 700;
  color: #fff;
  margin: 0 0 24px;
  text-align: center;
}

.reset-success {
  background: rgba(20, 20, 20, 0.85);
  border-radius: 18px;
  padding: 24px;
  border: 1px solid rgba(55, 65, 81, 0.9);
  text-align: center;
}

.reset-success p {
  color: #86efac;
  font-size: 16px;
  font-weight: 600;
  margin: 0 0 16px;
}

.reset-form {
  background: rgba(20, 20, 20, 0.85);
  border-radius: 18px;
  padding: 24px;
  border: 1px solid rgba(55, 65, 81, 0.9);
}

.reset-form label {
  display: block;
  color: #9ca3af;
  font-size: 13px;
  margin-bottom: 6px;
  margin-top: 14px;
}

.reset-form input {
  width: 100%;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.16);
  background: rgba(0, 0, 0, 0.28);
  color: #e5e7eb;
  font-size: 14px;
  margin-bottom: 0;
  box-sizing: border-box;
}

.reset-form input:focus {
  outline: none;
  border-color: rgba(124, 58, 237, 0.5);
}

.reset-error {
  color: #fca5a5;
  font-size: 13px;
  margin: 14px 0;
  padding: 10px;
  background: rgba(239, 68, 68, 0.1);
  border-radius: 8px;
  border: 1px solid rgba(239, 68, 68, 0.2);
}

.reset-btn {
  width: 100%;
  padding: 12px 24px;
  border-radius: 999px;
  border: none;
  background: linear-gradient(135deg, #7c3aed, #3b82f6);
  color: #fff;
  font-size: 15px;
  font-weight: 600;
  font-family: var(--font-display);
  cursor: pointer;
  transition: opacity 0.2s;
  margin-top: 14px;
  margin-bottom: 14px;
}

.reset-btn:hover:not(:disabled) {
  opacity: 0.9;
}

.reset-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.reset-link-alt {
  display: block;
  text-align: center;
  color: #9ca3af;
  font-size: 14px;
  text-decoration: none;
  transition: color 0.2s;
}

.reset-link-alt:hover {
  color: #d1d5db;
}
</style>
