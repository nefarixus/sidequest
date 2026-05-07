<template>
  <Teleport to="body">
    <div class="toast-container" aria-live="polite">
      <TransitionGroup name="toast" tag="div" class="toast-list">
        <div
          v-for="toast in toasts"
          :key="toast.id"
          class="toast"
          :class="`toast--${toast.type}`"
          @click="remove(toast.id)"
        >
          <span class="toast__icon">{{ icons[toast.type] }}</span>
          <span class="toast__message">{{ toast.message }}</span>
          <button class="toast__close" @click.stop="remove(toast.id)" aria-label="Закрыть">✕</button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { useToast } from '../stores/toast';

const { toasts, remove } = useToast();

const icons: Record<string, string> = {
  success: '✓',
  error:   '✕',
  info:    'ℹ',
  warning: '⚠',
};
</script>

<style scoped>
.toast-container {
  position: fixed;
  bottom: 28px;
  right: 28px;
  z-index: 9999;
  pointer-events: none;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 10px;
}

.toast-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  align-items: flex-end;
}

.toast {
  pointer-events: all;
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 260px;
  max-width: 380px;
  padding: 13px 16px;
  border-radius: 14px;
  backdrop-filter: blur(18px);
  border: 1px solid rgba(255,255,255,0.10);
  cursor: pointer;
  box-shadow: 0 8px 32px rgba(0,0,0,0.45);
  font-size: 14px;
  font-family: inherit;
  transition: transform 0.15s, opacity 0.15s;
}

.toast:hover { opacity: 0.9; transform: scale(1.01); }

.toast--success {
  background: rgba(16, 185, 129, 0.18);
  border-color: rgba(16, 185, 129, 0.35);
  color: #6ee7b7;
}
.toast--error {
  background: rgba(239, 68, 68, 0.18);
  border-color: rgba(239, 68, 68, 0.35);
  color: #fca5a5;
}
.toast--info {
  background: rgba(96, 165, 250, 0.15);
  border-color: rgba(96, 165, 250, 0.30);
  color: #93c5fd;
}
.toast--warning {
  background: rgba(251, 191, 36, 0.15);
  border-color: rgba(251, 191, 36, 0.30);
  color: #fde68a;
}

.toast__icon {
  flex-shrink: 0;
  width: 22px;
  height: 22px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  font-size: 12px;
  font-weight: 800;
  background: rgba(255,255,255,0.08);
}

.toast__message {
  flex: 1;
  line-height: 1.4;
  font-weight: 500;
}

.toast__close {
  background: none;
  border: none;
  color: inherit;
  opacity: 0.5;
  cursor: pointer;
  font-size: 12px;
  padding: 0;
  flex-shrink: 0;
  transition: opacity 0.15s;
}
.toast__close:hover { opacity: 1; }

.toast-enter-active  { transition: all 0.30s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
.toast-leave-active  { transition: all 0.25s ease-in; }
.toast-enter-from    { opacity: 0; transform: translateX(60px) scale(0.92); }
.toast-leave-to      { opacity: 0; transform: translateX(60px) scale(0.88); }
.toast-move          { transition: transform 0.3s ease; }
</style>
