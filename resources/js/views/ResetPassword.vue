<template>
  <main class="reset-password-page">
    <h1 class="reset-title">Восстановление пароля</h1>

    <div v-if="sent" class="reset-success">
      <p>Ссылка для восстановления отправлена на email «{{ email }}».</p>
      <p class="reset-hint">Проверьте почту (включая спам).</p>
      <p class="reset-hint">Если письмо не пришло через 5 минут — обратитесь в поддержку.</p>
      <div class="reset-actions">
        <RouterLink to="/login" class="reset-link">← Вернуться ко входу</RouterLink>
      </div>
    </div>

    <form v-else @submit.prevent="sendResetLink" class="reset-form">
      <label>Email</label>
      <input v-model="email" type="email" required placeholder="example@mail.ru">

      <div v-if="error" class="reset-error">{{ error }}</div>

      <button type="submit" :disabled="submitting" class="reset-btn">
        {{ submitting ? 'Отправка...' : 'Отправить ссылку' }}
      </button>
      <RouterLink to="/password/reset/confirm" class="reset-btn" style="display: block; width: 100%; text-decoration: none; text-align: center;">Смените пароль напрямую</RouterLink>
      <RouterLink to="/login" class="reset-link">← Вернуться ко входу</RouterLink>
    </form>
  </main>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { apiPost } from '../utils/api';
import { useToast } from '../stores/toast';

const router = useRouter();
const toast = useToast();

const email = ref('');
const submitting = ref(false);
const sent = ref(false);
const error = ref('');

const sendResetLink = async () => {
  submitting.value = true;
  error.value = '';

  try {
    const response = await apiPost('/api/password/reset', { email: email.value });
    const data = await response.json();

    if (response.ok) {
      sent.value = true;
      toast.success('Ссылка для восстановления отправлена на email.');
    } else {
      error.value = data.message || 'Ошибка при отправке запроса.';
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
.reset-password-page {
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
  color: #9ca3af;
  font-size: 14px;
  margin: 0 0 12px;
  line-height: 1.5;
}

.reset-hint {
  color: #6b7280 !important;
  font-size: 13px !important;
}

.reset-actions {
  margin: 20px 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.reset-alt-link {
  color: #a78bfa;
  font-size: 14px;
  text-decoration: none;
  font-weight: 500;
  transition: color 0.2s;
}

.reset-alt-link:hover {
  color: #c4b5fd;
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
}

.reset-form input {
  width: 100%;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.16);
  background: rgba(0, 0, 0, 0.28);
  color: #e5e7eb;
  font-size: 14px;
  margin-bottom: 14px;
  box-sizing: border-box;
}

.reset-form input:focus {
  outline: none;
  border-color: rgba(124, 58, 237, 0.5);
}

.reset-error {
  color: #fca5a5;
  font-size: 13px;
  margin: 0 0 14px;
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
  margin-bottom: 14px;
}

.reset-btn:hover:not(:disabled) {
  opacity: 0.9;
}

.reset-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.reset-link {
  display: block;
  text-align: center;
  color: #9ca3af;
  font-size: 14px;
  text-decoration: none;
  transition: color 0.2s;
}

.reset-link:hover {
  color: #d1d5db;
}
</style>
