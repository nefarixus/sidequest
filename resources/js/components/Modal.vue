<template>
  <Teleport to="body">
    <Transition name="modal">
      <div v-if="modelValue" class="modal-overlay" @click.self="onOverlayClick">
        <div class="modal-box" :class="typeClass">
          <div class="modal-header">
            <span class="modal-icon">{{ icon }}</span>
            <span class="modal-title">{{ title }}</span>
            <button class="modal-close" @click="emit('update:modelValue', false)">✕</button>
          </div>
          <div class="modal-body">
            <p>{{ message }}</p>
          </div>
          <div class="modal-footer">
            <button v-if="showCancel" class="modal-btn modal-btn-cancel" @click="onCancel">{{ cancelText }}</button>
            <button class="modal-btn modal-btn-confirm" :class="confirmBtnClass" @click="onConfirm">{{ confirmText }}</button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{
  modelValue: boolean;
  title?: string;
  message?: string;
  type?: 'info' | 'success' | 'error' | 'warning' | 'confirm';
  confirmText?: string;
  cancelText?: string;
  showCancel?: boolean;
  closeOnOverlay?: boolean;
}>(), {
  title: 'Уведомление',
  message: '',
  type: 'info',
  confirmText: 'OK',
  cancelText: 'Отмена',
  showCancel: false,
  closeOnOverlay: true,
});

const emit = defineEmits<{
  'update:modelValue': [value: boolean];
  'confirm': [];
  'cancel': [];
}>();

const icon = computed(() => {
  switch (props.type) {
    case 'success': return '✓';
    case 'error': return '✕';
    case 'warning': return '⚠';
    case 'confirm': return '?';
    default: return 'ℹ';
  }
});

const typeClass = computed(() => `modal-box--${props.type}`);
const confirmBtnClass = computed(() => `modal-btn-confirm--${props.type}`);

const onOverlayClick = () => {
  if (props.closeOnOverlay) emit('update:modelValue', false);
};

const onConfirm = () => {
  emit('confirm');
  emit('update:modelValue', false);
};

const onCancel = () => {
  emit('cancel');
  emit('update:modelValue', false);
};
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.7);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  padding: 16px;
}

.modal-box {
  background: #1b1b1b;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 20px;
  padding: 28px 32px 24px;
  width: 100%;
  max-width: 420px;
  box-shadow: 0 40px 80px rgba(0, 0, 0, 0.8);
}

.modal-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
}

.modal-icon {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  font-weight: 700;
  flex-shrink: 0;
}

.modal-box--info .modal-icon    { background: rgba(99,102,241,0.18); color: #818cf8; }
.modal-box--success .modal-icon { background: rgba(34,197,94,0.18); color: #4ade80; }
.modal-box--error .modal-icon   { background: rgba(239,68,68,0.18); color: #f87171; }
.modal-box--warning .modal-icon { background: rgba(251,191,36,0.18); color: #fbbf24; }
.modal-box--confirm .modal-icon { background: rgba(99,102,241,0.18); color: #818cf8; }

.modal-title {
  flex: 1;
  font-size: 16px;
  font-weight: 700;
  color: #f9fafb;
  font-family: var(--font-display);
}

.modal-close {
  background: none;
  border: none;
  color: #6b7280;
  font-size: 16px;
  cursor: pointer;
  padding: 2px 6px;
  border-radius: 6px;
  transition: color 0.15s, background 0.15s;
}
.modal-close:hover { color: #d1d5db; background: rgba(255,255,255,0.07); }

.modal-body {
  color: #d1d5db;
  font-size: 14px;
  line-height: 1.6;
  margin-bottom: 22px;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.modal-btn {
  padding: 9px 22px;
  border-radius: 999px;
  border: none;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.15s, transform 0.1s;
}
.modal-btn:active { transform: scale(0.97); }

.modal-btn-cancel {
  background: rgba(255,255,255,0.07);
  color: #9ca3af;
  border: 1px solid rgba(255,255,255,0.1);
}
.modal-btn-cancel:hover { background: rgba(255,255,255,0.12); }

.modal-btn-confirm { color: #fff; }
.modal-btn-confirm--info    { background: #4f46e5; }
.modal-btn-confirm--success { background: rgba(34,197,94,0.75); }
.modal-btn-confirm--error   { background: rgba(239,68,68,0.8); }
.modal-btn-confirm--warning { background: rgba(234,179,8,0.8); }
.modal-btn-confirm--confirm { background: #4f46e5; }
.modal-btn-confirm:hover { opacity: 0.88; }

.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.2s ease;
}
.modal-enter-active .modal-box,
.modal-leave-active .modal-box {
  transition: transform 0.2s ease, opacity 0.2s ease;
}
.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}
.modal-enter-from .modal-box,
.modal-leave-to .modal-box {
  transform: scale(0.93) translateY(10px);
  opacity: 0;
}
</style>
