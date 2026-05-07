import { ref } from 'vue';

export type ToastType = 'success' | 'error' | 'info' | 'warning';

export interface Toast {
  id: number;
  type: ToastType;
  message: string;
}

let nextId = 0;
const toasts = ref<Toast[]>([]);

const remove = (id: number) => {
  const index = toasts.value.findIndex(t => t.id === id);
  if (index !== -1) toasts.value.splice(index, 1);
};

const add = (message: string, type: ToastType = 'info', duration = 3800) => {
  const id = ++nextId;
  toasts.value.push({ id, type, message });
  setTimeout(() => remove(id), duration);
};

export function useToast() {
  const success = (message: string) => add(message, 'success');
  const error   = (message: string) => add(message, 'error');
  const info    = (message: string) => add(message, 'info');
  const warning = (message: string) => add(message, 'warning');

  return { toasts, add, remove, success, error, info, warning };
}
