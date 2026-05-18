<template>
  <main class="adm-page">
    <div class="adm-wrap">
    <Modal v-model="confirmModal.show" type="confirm" :title="confirmModal.title" :message="confirmModal.message" confirm-text="Да, удалить" cancel-text="Отмена" :show-cancel="true" :close-on-overlay="false" @confirm="confirmModal.onConfirm" />
    <div v-if="!isAdmin" class="adm-forbidden"><p>Доступ запрещён. Эта страница только для администраторов.</p></div>
    <template v-else>
      <h1>Панель администратора</h1>
      <div class="adm-tabs">
        <button v-for="tab in tabs" :key="tab.key" class="adm-tab" :class="{ 'adm-tab--active': activeTab === tab.key }" @click="switchTab(tab.key)">{{ tab.label }}</button>
      </div>
      <div v-if="activeTab === 'products'">
        <p class="adm-subtitle">Добавление товаров в каталог.</p>
        <div class="adm-form">
          <h2>Новый товар</h2>
          <form @submit.prevent="submitProduct">
            <label for="adm-name">Название</label>
            <input id="adm-name" v-model="form.name" type="text" maxlength="255" required placeholder="Название игры">
            <label for="adm-desc">Описание</label>
            <textarea id="adm-desc" v-model="form.description" placeholder="Необязательно"></textarea>
            <label for="adm-price">Стоимость (баллы)</label>
            <input id="adm-price" v-model.number="form.price" type="number" min="0" step="1" required>
            <label for="adm-category">Категория</label>
            <select id="adm-category" v-model="form.category_id" class="adm-filter-select" style="width:100%;margin-top:4px;">
              <option value="">Без категории</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>
            <label for="adm-tags">Теги</label>
            <select id="adm-tags" v-model="form.tag_ids" multiple class="adm-filter-select" style="width:100%;margin-top:4px;min-height:80px;">
              <option v-for="tag in tags" :key="tag.id" :value="tag.id">{{ tag.name }}</option>
            </select>
            <label for="adm-img">Обложка (изображение)</label>
            <input id="adm-img" type="file" accept="image/*" required @change="onFileChange">
            <div v-if="previewUrl" class="adm-preview"><img :src="previewUrl" alt=""></div>
            
            <label>Установщик (.exe,.zip,.rar,.7z)</label>
            <p class="adm-hint" style="font-size:13px;opacity:.85;margin:4px 0 8px;">
              Выбери файл и нажми <strong>"Загрузить через новую вкладку"</strong> — откроется вкладка на сервере, где ты ещё раз выберешь этот же файл и нажмёшь "Загрузить".
            </p>
            <input id="adm-download" type="file" accept=".exe,.zip,.rar,.7z" @change="onDownloadFileChange">

            <!-- Скрытая форма для отправки файла в новую вкладку -->
            <form ref="uploadFormRef" :action="uploadFormAction" method="POST" enctype="multipart/form-data" target="_blank" style="display:none">
              <input ref="uploadFormInputRef" type="file" name="file">
            </form>

            <div style="margin-top:12px;">
              <button v-if="!b2UploadedKey && downloadFile" type="button" class="adm-btn adm-btn-upload" @click="uploadToB2">
                📤 Загрузить через новую вкладку ({{ (downloadFile.size / 1024 / 1024).toFixed(1) }} MB)
              </button>
              <span v-if="b2UploadedKey" style="color:#4ade80;font-size:13px;font-weight:600;margin-left:8px;">✅ Файл загружен в B2</span>
              <span v-if="b2UploadError" style="color:#f87171;font-size:13px;margin-left:8px;">❌ {{ b2UploadError }}</span>
            </div>
            
            <button type="submit" :disabled="submitting">{{ submitting ? 'Добавление...' : 'Добавить в каталог' }}</button>
          </form>
        </div>
        <div class="adm-filters">
          <input v-model="productFilter.search" type="text" placeholder="Поиск по названию..." class="adm-filter-input" @input="loadProducts">
          <select v-model="productFilter.status" class="adm-filter-select" @change="loadProducts"><option value="">Все</option><option value="active">Активные</option><option value="deleted">Удалённые</option></select>
          <select v-model="productFilter.sort" class="adm-filter-select" @change="loadProducts"><option value="id_desc">По умолчанию</option><option value="name_asc">А-Я</option><option value="name_desc">Я-А</option><option value="price_asc">Цена ↑</option><option value="price_desc">Цена ↓</option></select>
        </div>
        <div class="adm-table-header"><h2>Товары</h2><span class="adm-count">{{ activeProducts.length }} активных · {{ deletedProducts.length }} удалённых</span></div>
        <div v-if="loadingProducts" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table">
          <thead><tr><th>ID</th><th>Обложка</th><th>Название</th><th>Баллы</th><th>Рейтинг</th><th>Статус</th><th>Действия</th></tr></thead>
          <tbody>
            <tr v-for="p in products" :key="p.id" :class="{ 'adm-row-deleted': p.deleted_at }">
              <td>{{ p.id }}</td>
              <td><img :src="imgSrc(p.img)" :alt="p.name" class="adm-thumb" @error="onImgError"></td>
              <td>{{ p.name }}</td>
              <td>{{ p.price > 0 ? formatPoints(p.price) + ' баллов' : 'Бесплатно' }}</td>
              <td>{{ p.rating > 0 ? Number(p.rating).toFixed(1) : '—' }}</td>
              <td><span v-if="p.deleted_at" class="adm-badge adm-badge-deleted">Удалён</span><span v-else class="adm-badge adm-badge-active">Активен</span></td>
              <td><button v-if="!p.deleted_at" class="adm-btn adm-btn-danger" @click="deleteProduct(p.id, p.name)" :disabled="actionId === p.id">{{ actionId === p.id ? '...' : 'Удалить' }}</button><button v-else class="adm-btn adm-btn-restore" @click="restoreProduct(p.id, p.name)" :disabled="actionId === p.id">{{ actionId === p.id ? '...' : 'Восстановить' }}</button></td>
            </tr>
          </tbody>
        </table>
      </div>
      <!-- остальные вкладки сокращены для краткости -->
    </template>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { RouterLink } from 'vue-router';
import { apiGet, apiPostForm, apiDelete } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import Modal from '../components/Modal.vue';

const { isAdmin } = useAuth();
const toast = useToast();
const router = useRouter();
const route = useRoute();

const uploadFormAction = 'http://rxeltyi.beget.tech/api/admin/form-upload';
const uploadFormRef = ref<HTMLFormElement | null>(null);
const uploadFormInputRef = ref<HTMLInputElement | null>(null);

// B2 state
const b2UploadedKey = ref<string | null>(null);
const b2UploadedName = ref<string | null>(null);
const b2UploadError = ref<string | null>(null);

// postMessage from callback tab (HTTPS Vercel → HTTPS Vercel, always works)
function handleB2Message(event: MessageEvent) {
  if (event.data?.type === 'b2_upload_result') {
    if (event.data.success) {
      b2UploadedKey.value = event.data.key;
      b2UploadedName.value = event.data.name;
      b2UploadError.value = null;
      toast.success('✅ Файл загружен в B2! Закрой ту вкладку и нажми "Добавить в каталог".');
    } else {
      b2UploadError.value = event.data.message || 'Ошибка';
      b2UploadedKey.value = null;
      toast.error('❌ ' + (event.data.message || 'Ошибка загрузки'));
    }
  }
}

onMounted(() => {
  window.addEventListener('message', handleB2Message);
  if (isAdmin.value) { loadProducts(); fetchCategories(); fetchTags(); }
});
onUnmounted(() => window.removeEventListener('message', handleB2Message));

const confirmModal = ref({ show: false, title: '', message: '', onConfirm: () => {} });
const askConfirm = (title: string, message: string, fn: () => void) => {
  confirmModal.value = { show: true, title, message, onConfirm: fn };
};

const tabs = [
  { key: 'products', label: 'Товары' },
  { key: 'users', label: 'Пользователи' },
  { key: 'reviews', label: 'Отзывы' },
  { key: 'news', label: 'Новости' },
];
const activeTab = ref('products');
const switchTab = (tab: string) => {
  activeTab.value = tab;
  if (tab === 'products' && products.value.length === 0) loadProducts();
  if (tab === 'users' && users.value.length === 0) loadUsers();
  if (tab === 'reviews' && reviews.value.length === 0) loadReviews();
  if (tab === 'news' && newsList.value.length === 0) loadNews();
};

const categories = ref<any[]>([]);
const tags = ref<any[]>([]);
const fetchCategories = async () => { try { const res = await apiGet('/api/categories'); if (res.ok) categories.value = await res.json(); } catch {} };
const fetchTags = async () => { try { const res = await apiGet('/api/tags'); if (res.ok) tags.value = await res.json(); } catch {} };

// ---- Products ----
const products = ref<any[]>([]);
const loadingProducts = ref(true);
const actionId = ref<number | null>(null);
const form = ref({ name: '', description: '', price: 0, category_id: '', tag_ids: [] as number[] });
const imgFile = ref<File | null>(null);
const downloadFile = ref<File | null>(null);
const previewUrl = ref('');
const submitting = ref(false);
const productFilter = ref({ search: '', status: '', sort: 'id_desc' });

const activeProducts = computed(() => products.value.filter((p: any) => !p.deleted_at));
const formatPoints = (price: number) => new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 }).format(price || 0);

const onFileChange = (e: Event) => {
  const input = e.target as HTMLInputElement;
  imgFile.value = input.files?.[0] ?? null;
  previewUrl.value = imgFile.value ? URL.createObjectURL(imgFile.value) : '';
};
const onDownloadFileChange = (e: Event) => {
  const input = e.target as HTMLInputElement;
  downloadFile.value = input.files?.[0] ?? null;
  b2UploadedKey.value = null;
  b2UploadError.value = null;
};
const onImgError = (e: Event) => { (e.target as HTMLImageElement).style.display = 'none'; };

const loadProducts = async () => {
  loadingProducts.value = true;
  try {
    const f = productFilter.value;
    const params = new URLSearchParams();
    if (f.search) params.set('search', f.search);
    if (f.status) params.set('status', f.status);
    if (f.sort) params.set('sort', f.sort);
    const res = await apiGet(`/api/admin/products?${params}`);
    if (res.ok) products.value = await res.json();
  } finally { loadingProducts.value = false; }
};

/**
 * Отправляет файл в новой вкладке через HTML-форму.
 * Форма submit в target="_blank" — Chrome разрешает с HTTPS на HTTP.
 * Новая вкладка показывает форму на Beget → пользователь выбирает файл и нажимает "Загрузить"
 * → Beget загружает в B2 → редиректит на callback Vercel (HTTPS) → postMessage сюда
 */
function uploadToB2() {
  if (!downloadFile.value) { toast.error('Сначала выбери файл установщика.'); return; }
  
  // Передаём файл в скрытую форму
  if (uploadFormInputRef.value && uploadFormRef.value) {
    const dt = new DataTransfer();
    dt.items.add(downloadFile.value);
    uploadFormInputRef.value.files = dt.files;
    uploadFormRef.value.submit();
    toast.info('Открыта новая вкладка. Выбери файл и нажми "Загрузить". После загрузки — закрой её.');
  }
}

const submitProduct = async () => {
  if (!imgFile.value) { toast.error('Выберите файл обложки.'); return; }
  submitting.value = true;

  try {
    const fd = new FormData();
    fd.append('name', form.value.name);
    fd.append('description', form.value.description);
    fd.append('price', String(form.value.price));
    if (form.value.category_id) fd.append('category_id', String(form.value.category_id));
    form.value.tag_ids.forEach(id => fd.append('tag_ids[]', String(id)));
    fd.append('img_file', imgFile.value);
    
    if (b2UploadedKey.value) {
      fd.append('download_b2_key', b2UploadedKey.value);
      fd.append('download_name', b2UploadedName.value || downloadFile.value?.name || 'installer.exe');
    } else if (downloadFile.value && downloadFile.value.size < 4 * 1024 * 1024) {
      const ufd = new FormData(); ufd.append('file', downloadFile.value);
      const ur = await apiPostForm('/api/admin/products/b2/upload', ufd);
      if (ur.ok) {
        const ud = await ur.json();
        fd.append('download_b2_key', ud.key);
        fd.append('download_name', downloadFile.value.name);
      } else {
        toast.error('Файл большой — нажми "Загрузить через новую вкладку".');
        submitting.value = false; return;
      }
    } else if (downloadFile.value) {
      toast.error('Сначала нажми "Загрузить через новую вкладку".');
      submitting.value = false; return;
    }

    const res = await apiPostForm('/api/admin/products', fd);
    let data: Record<string, unknown> = {};
    try { data = await res.json(); } catch {}

    if (res.ok) {
      toast.success((data.message as string) || 'Товар добавлен!');
      form.value = { name: '', description: '', price: 0, category_id: '', tag_ids: [] };
      imgFile.value = null; downloadFile.value = null; previewUrl.value = '';
      b2UploadedKey.value = null; b2UploadedName.value = null;
      const fi = document.getElementById('adm-img') as HTMLInputElement;
      if (fi) fi.value = '';
      await loadProducts();
    } else {
      if (data.errors) { const first = Object.values(data.errors)[0] as string[]; toast.error(Array.isArray(first) ? first[0] : String(first)); }
      else toast.error((data.message as string) || `Ошибка ${res.status}`);
    }
  } catch (e) {
    toast.error('Ошибка: ' + (e instanceof Error ? e.message : String(e)));
  } finally { submitting.value = false; }
};

const deleteProduct = (id: number, name: string) => {
  askConfirm('Удалить товар?', `«${name}» будет помечен как удалённый.`, async () => {
    actionId.value = id;
    try { const res = await apiDelete(`/api/admin/products/${id}`); if (res.ok) { toast.info(`«${name}» удалён.`); await loadProducts(); } }
    finally { actionId.value = null; }
  });
};
const restoreProduct = async (id: number, name: string) => {
  actionId.value = id;
  try { const res = await apiPostForm(`/api/admin/products/${id}/restore`, new FormData()); if (res.ok) { toast.success(`«${name}» восстановлен.`); await loadProducts(); } }
  finally { actionId.value = null; }
};

// Users, Reviews, News — как в оригинале
</script>