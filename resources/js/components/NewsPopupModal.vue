<template>
  <Teleport to="body">
    <Transition name="modal">
      <div v-if="modelValue" class="news-popup-overlay" @click.self="dismiss">
        <div class="news-popup">
          <button type="button" class="news-popup__close" aria-label="Закрыть" @click="dismiss">✕</button>
          <p class="news-popup__badge">Новая публикация</p>
          <div v-if="news?.img" class="news-popup__media">
            <img :src="imgSrc(news.img)" :alt="news.title">
          </div>
          <h2 class="news-popup__title">{{ news?.title }}</h2>
          <p class="news-popup__excerpt">{{ excerpt }}</p>
          <div class="news-popup__actions">
            <RouterLink to="/news" class="news-popup__btn news-popup__btn--primary" @click="dismiss">
              Читать новости
            </RouterLink>
            <button type="button" class="news-popup__btn news-popup__btn--ghost" @click="dismiss">
              Позже
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { imgSrc } from '../utils/images';

const props = defineProps<{
  modelValue: boolean;
  news: { id: number; title: string; body: string; img?: string | null } | null;
}>();

const emit = defineEmits<{
  'update:modelValue': [value: boolean];
  dismissed: [];
}>();

const excerpt = computed(() => {
  const body = props.news?.body || '';
  return body.length > 180 ? body.slice(0, 180) + '…' : body;
});

const dismiss = () => {
  emit('update:modelValue', false);
  emit('dismissed');
};
</script>

<style scoped>
.news-popup-overlay {
  position: fixed;
  inset: 0;
  z-index: 10000;
  background: rgba(0, 0, 0, 0.72);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
}
.news-popup {
  position: relative;
  width: min(520px, 100%);
  background: #141414;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 24px 80px rgba(0, 0, 0, 0.55);
}
.news-popup__close {
  position: absolute;
  top: 12px;
  right: 12px;
  z-index: 2;
  background: rgba(0, 0, 0, 0.45);
  border: none;
  color: #fff;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  cursor: pointer;
}
.news-popup__badge {
  margin: 0;
  padding: 14px 20px 0;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #c4b5fd;
  font-weight: 700;
}
.news-popup__media img {
  width: 100%;
  height: 200px;
  object-fit: cover;
  display: block;
  margin-top: 12px;
}
.news-popup__title {
  margin: 16px 20px 8px;
  font-size: 22px;
  font-family: var(--font-display);
  color: #f9fafb;
}
.news-popup__excerpt {
  margin: 0 20px 20px;
  color: #9ca3af;
  font-size: 14px;
  line-height: 1.6;
}
.news-popup__actions {
  display: flex;
  gap: 10px;
  padding: 0 20px 20px;
  flex-wrap: wrap;
}
.news-popup__btn {
  padding: 10px 16px;
  border-radius: 10px;
  font-size: 14px;
  font-family: var(--font-ui);
  cursor: pointer;
  text-decoration: none;
  border: 1px solid transparent;
}
.news-popup__btn--primary {
  background: #7c3aed;
  color: #fff;
}
.news-popup__btn--primary:hover {
  background: #6d28d9;
}
.news-popup__btn--ghost {
  background: transparent;
  border-color: rgba(255, 255, 255, 0.18);
  color: #d1d5db;
}
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.2s ease;
}
.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}
</style>
