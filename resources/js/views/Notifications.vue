<template>
  <main class="notif-page">
    <div v-if="loading" style="text-align:center; padding:48px 0; color:#9ca3af;">Загрузка...</div>

    <template v-else>
      <div class="notif-header">
        <h1>Уведомления</h1>
        <button v-if="hasUnread" class="notif-read-all" @click="markAllRead">Прочитать все</button>
      </div>

      <div v-if="notifications.length === 0" class="notif-empty">
        <p>У вас пока нет уведомлений.</p>
      </div>

      <div v-else class="notif-list">
        <div
          v-for="n in notifications"
          :key="n.id"
          class="notif-card"
          :class="{ 'notif-card--unread': !n.is_read }"
          @click="markRead(n)"
        >
          <div class="notif-card__dot" v-if="!n.is_read"></div>
          <div class="notif-card__icon" :class="`notif-card__icon--${n.type}`">
            {{ icons[n.type] || 'ℹ' }}
          </div>
          <div class="notif-card__body">
            <div class="notif-card__title">{{ n.title }}</div>
            <div class="notif-card__message">{{ n.message }}</div>
            <div class="notif-card__date">{{ n.created_at }}</div>
          </div>
        </div>
      </div>
    </template>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { apiGet, apiPost } from '../utils/api';
import { useAuth } from '../stores/auth';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';

const { isLoggedIn } = useAuth();
const notifications = ref<any[]>([]);
const loading = ref(true);

const icons: Record<string, string> = {
  success: '✓',
  error: '✕',
  info: 'ℹ',
  warning: '⚠',
};

const hasUnread = computed(() => notifications.value.some(n => !n.is_read));

const fetchNotifications = async () => {
  try {
    const res = await apiGet('/api/notifications');
    if (res.ok) notifications.value = await res.json();
  } catch {}
  finally { loading.value = false; }
};

const markRead = async (n: any) => {
  if (n.is_read) return;
  try {
    await apiPost(`/api/notifications/${n.id}/read`);
    n.is_read = true;
  } catch {}
};

const markAllRead = async () => {
  try {
    const res = await apiPost('/api/notifications/read-all');
    if (res.ok) {
      notifications.value.forEach(n => { n.is_read = true; });
    }
  } catch {}
};

onMounted(() => {
  if (isLoggedIn.value) fetchNotifications();
  else loading.value = false;
});

useAutoRefresh(() => fetchNotifications(), { ...RefreshPresets.notifications, enabled: isLoggedIn });
</script>

<style scoped>
.notif-page {
  margin: 48px auto 60px;
  color: #f9fafb;
}
.notif-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 28px;
}
.notif-header h1 { font-size: 26px; font-family: var(--font-display); margin: 0; }
.notif-read-all {
  background: rgba(255,255,255,0.06);
  border: 1px solid rgba(255,255,255,0.12);
  color: #93c5fd;
  padding: 6px 18px;
  border-radius: 999px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
}
.notif-read-all:hover { background: rgba(255,255,255,0.10); }
.notif-empty { text-align: center; color: #9ca3af; padding: 48px 0; }
.notif-list { display: flex; flex-direction: column; gap: 10px; }
.notif-card {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 16px 18px;
  border-radius: 16px;
  background: rgba(20,20,20,0.72);
  border: 1px solid rgba(255,255,255,0.06);
  cursor: pointer;
  transition: background 0.15s;
  position: relative;
}
.notif-card:hover { background: rgba(30,30,30,0.8); }
.notif-card--unread {
  border-color: rgba(96,165,250,0.25);
  background: rgba(96,165,250,0.05);
}
.notif-card__dot {
  position: absolute;
  top: 12px;
  left: 8px;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #60a5fa;
}
.notif-card__icon {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 16px;
  font-weight: 700;
}
.notif-card__icon--success { background: rgba(16,185,129,0.18); color: #6ee7b7; }
.notif-card__icon--error   { background: rgba(239,68,68,0.18); color: #fca5a5; }
.notif-card__icon--info    { background: rgba(96,165,250,0.18); color: #93c5fd; }
.notif-card__icon--warning { background: rgba(251,191,36,0.18); color: #fde68a; }
.notif-card__body { flex: 1; min-width: 0; }
.notif-card__title { font-weight: 600; font-size: 14px; margin-bottom: 4px; }
.notif-card__message { font-size: 13px; color: #9ca3af; line-height: 1.5; }
.notif-card__date { font-size: 11px; color: #6b7280; margin-top: 8px; }
</style>