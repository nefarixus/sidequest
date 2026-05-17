<template>
  <main class="adm-page">
    <div class="adm-wrap">
    <Modal
      v-model="confirmModal.show"
      type="confirm"
      :title="confirmModal.title"
      :message="confirmModal.message"
      confirm-text="Да, удалить"
      cancel-text="Отмена"
      :show-cancel="true"
      :close-on-overlay="false"
      @confirm="confirmModal.onConfirm"
    />

    <div v-if="!isAdmin" class="adm-forbidden">
      <p>Доступ запрещён. Эта страница только для администраторов.</p>
    </div>

    <template v-else>
      <h1>Панель администратора</h1>

      <div class="adm-tabs">
        <button v-for="tab in tabs" :key="tab.key" class="adm-tab" :class="{ 'adm-tab--active': activeTab === tab.key }" @click="switchTab(tab.key)">{{ tab.label }}</button>
      </div>

      <div v-if="activeTab === 'products'">
        <p class="adm-subtitle">Добавление товаров в каталог. Изображение загружается автоматически.</p>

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
            <label>Установщик игры (.exe, .zip, .rar, .7z — необязательно)</label>
            <p class="adm-hint" style="font-size:13px;opacity:0.85;margin:4px 0 8px;">
              Файлы <strong>до ~4 МБ</strong> загружаются автоматически.<br>
              <strong>Большие файлы</strong> — нажми <strong>"Загрузить через форму"</strong> (откроется новая вкладка). После загрузки закрой её, ключ B2 подставится автоматически.
            </p>
            <input id="adm-download" type="file" accept=".exe,.zip,.rar,.7z" @change="onDownloadFileChange">
            <div v-if="downloadFile || b2UploadedKey" style="margin-top:8px;">
              <button type="button" class="adm-btn adm-btn-restore" @click="uploadViaForm" :disabled="!downloadFile" style="margin-right:8px;">
                📤 Загрузить через форму
              </button>
              <span v-if="b2UploadedKey" style="color:#4ade80;font-size:13px;">✅ B2 ключ получен: {{ b2UploadedKey?.substring(0, 40) }}...</span>
              <span v-else-if="downloadFile" style="color:#9ca3af;font-size:13px;">Размер: {{ (downloadFile.size / 1024 / 1024).toFixed(1) }} MB</span>
            </div>
            <div v-if="previewUrl" class="adm-preview">
              <img :src="previewUrl" alt="Превью обложки">
            </div>
            <button type="submit" :disabled="submitting">
              {{ submitting ? 'Добавление...' : 'Добавить в каталог' }}
            </button>
          </form>
        </div>

        <div class="adm-filters">
          <input v-model="productFilter.search" type="text" placeholder="Поиск..." class="adm-filter-input" @input="loadProducts">
          <select v-model="productFilter.status" class="adm-filter-select" @change="loadProducts">
            <option value="">Все</option>
            <option value="active">Активные</option>
            <option value="deleted">Удалённые</option>
          </select>
          <select v-model="productFilter.sort" class="adm-filter-select" @change="loadProducts">
            <option value="id_desc">По умолчанию</option>
            <option value="name_asc">А-Я</option>
            <option value="name_desc">Я-А</option>
            <option value="price_asc">Цена ↑</option>
            <option value="price_desc">Цена ↓</option>
            <option value="rating_desc">Рейтинг ↓</option>
          </select>
        </div>

        <div class="adm-table-header">
          <h2>Товары</h2>
          <span class="adm-count">{{ activeProducts.length }} активных · {{ deletedProducts.length }} удалённых</span>
        </div>

        <div v-if="loadingProducts" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table">
          <thead><tr>
            <th>ID</th><th>Обложка</th><th>Название</th><th>Категория</th><th>Баллы</th><th>Рейтинг</th><th>Статус</th><th>Действия</th>
          </tr></thead>
          <tbody>
            <tr v-for="p in products" :key="p.id" :class="{ 'adm-row-deleted': p.deleted_at }">
              <td>{{ p.id }}</td>
              <td><img :src="imgSrc(p.img)" :alt="p.name" class="adm-thumb" @error="onImgError"></td>
              <td>{{ p.name }}</td>
              <td class="adm-filename">{{ p.category_names?.join(', ') || '—' }}</td>
              <td>{{ p.price > 0 ? formatPoints(p.price) + ' баллов' : 'Бесплатно' }}</td>
              <td>{{ p.rating > 0 ? Number(p.rating).toFixed(1) : '—' }}</td>
              <td>
                <span v-if="p.deleted_at" class="adm-badge adm-badge-deleted">Удалён</span>
                <span v-else class="adm-badge adm-badge-active">Активен</span>
              </td>
              <td>
                <button v-if="!p.deleted_at" class="adm-btn adm-btn-danger" @click="deleteProduct(p.id, p.name)" :disabled="actionId === p.id">{{ actionId === p.id ? '...' : 'Удалить' }}</button>
                <button v-else class="adm-btn adm-btn-restore" @click="restoreProduct(p.id, p.name)" :disabled="actionId === p.id">{{ actionId === p.id ? '...' : 'Восстановить' }}</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="activeTab === 'users'">
        <p class="adm-subtitle">Управление пользователями.</p>
        <div class="adm-filters">
          <input v-model="userFilter.search" type="text" placeholder="Поиск..." class="adm-filter-input" @input="loadUsers">
          <select v-model="userFilter.role" class="adm-filter-select" @change="loadUsers">
            <option value="">Все</option>
            <option value="user">Пользователь</option>
            <option value="admin">Админ</option>
          </select>
          <select v-model="userFilter.sort" class="adm-filter-select" @change="loadUsers">
            <option value="id_desc">По умолчанию</option>
            <option value="login_asc">Логин А-Я</option>
            <option value="login_desc">Логин Я-А</option>
            <option value="date_asc">Дата ↑</option>
          </select>
        </div>
        <div v-if="loadingUsers" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table">
          <thead><tr><th>ID</th><th>Логин</th><th>Email</th><th>Роль</th><th>В библиотеке</th><th>VK</th><th>Действия</th></tr></thead>
          <tbody>
            <tr v-for="u in users" :key="u.id">
              <td>{{ u.id }}</td>
              <td><strong>{{ u.login }}</strong></td>
              <td class="adm-filename">{{ u.email }}</td>
              <td>
                <select class="adm-role-select" :value="u.role" @change="changeUserRole(u.id, u.login, ($event.target as HTMLSelectElement).value)">
                  <option value="user">user</option>
                  <option value="admin">admin</option>
                </select>
              </td>
              <td>{{ u.library_count }}</td>
              <td><span v-if="u.vk_id" class="adm-badge adm-badge-active">VK</span><span v-else style="color:#6b7280">—</span></td>
              <td><button class="adm-btn adm-btn-danger" @click="deleteUser(u.id, u.login)" :disabled="actionUserId === u.id">{{ actionUserId === u.id ? '...' : 'Удалить' }}</button></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="activeTab === 'news'">
        <p class="adm-subtitle">Создание и управление новостями.</p>
        <div class="adm-form">
          <h2>Новая новость</h2>
          <form @submit.prevent="submitNews">
            <label>Заголовок</label>
            <input v-model="newsForm.title" type="text" maxlength="255" required placeholder="Заголовок">
            <label>Текст</label>
            <textarea v-model="newsForm.body" required placeholder="Содержание..." style="min-height:160px"></textarea>
            <label>Обложка</label>
            <input type="file" accept="image/*" @change="onNewsFileChange">
            <div v-if="newsPreviewUrl" class="adm-preview"><img :src="newsPreviewUrl" alt=""></div>
            <label style="flex-direction:row;align-items:center;gap:10px;margin-top:16px;cursor:pointer">
              <input type="checkbox" v-model="newsForm.is_published" style="width:16px;height:16px;">
              <span>Опубликовать сразу</span>
            </label>
            <button type="submit" :disabled="newsSubmitting">{{ newsSubmitting ? 'Сохранение...' : 'Сохранить' }}</button>
          </form>
        </div>
        <div class="adm-table-header"><h2>Новости</h2><span class="adm-count">{{ newsList.length }} записей</span></div>
        <div v-if="loadingNews" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table">
          <thead><tr><th>ID</th><th>Заголовок</th><th>Автор</th><th>Статус</th><th>Действия</th></tr></thead>
          <tbody>
            <tr v-for="n in newsList" :key="n.id">
              <td>{{ n.id }}</td><td style="max-width:240px;word-break:break-word">{{ n.title }}</td><td>{{ n.author }}</td>
              <td><span v-if="n.is_published" class="adm-badge adm-badge-active">Опубликована</span><span v-else class="adm-badge adm-badge-deleted">Черновик</span></td>
              <td style="display:flex;gap:6px;">
                <button class="adm-btn" :class="n.is_published ? 'adm-btn-restore' : 'adm-btn-danger'" @click="toggleNews(n.id, n.is_published)" :disabled="actionNewsId === n.id">{{ actionNewsId === n.id ? '...' : (n.is_published ? 'Снять' : 'Опубликовать') }}</button>
                <button class="adm-btn adm-btn-danger" @click="deleteNews(n.id, n.title)" :disabled="actionNewsId === n.id">{{ actionNewsId === n.id ? '...' : 'Удалить' }}</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="activeTab === 'quests'">
        <p class="adm-subtitle">Ежедневные задания.</p>
        <div class="adm-form">
          <h2>{{ editingQuestId ? 'Редактировать' : 'Новое задание' }}</h2>
          <form @submit.prevent="submitQuest">
            <label>Код</label><input v-model="questForm.code" type="text" required placeholder="daily_get_1_game">
            <label>Название</label><input v-model="questForm.title" type="text" required>
            <label>Описание</label><input v-model="questForm.description" type="text" required>
            <label>Метрика</label>
            <select v-model="questForm.metric" class="adm-filter-select" style="width:100%;margin-top:4px;" required>
              <option v-for="m in gamificationMetrics" :key="m" :value="m">{{ m }}</option>
            </select>
            <label>Цель</label><input v-model.number="questForm.target" type="number" min="1" required>
            <label>Награда</label><input v-model.number="questForm.reward_points" type="number" min="0" required>
            <label style="flex-direction:row;align-items:center;gap:10px;margin-top:12px;cursor:pointer">
              <input v-model="questForm.is_active" type="checkbox" style="width:16px;height:16px;">
              <span>Активно</span>
            </label>
            <div style="display:flex;gap:8px;margin-top:12px;">
              <button type="submit" :disabled="questSubmitting">{{ questSubmitting ? '...' : (editingQuestId ? 'Сохранить' : 'Создать') }}</button>
              <button v-if="editingQuestId" type="button" class="adm-btn adm-btn-restore" @click="resetQuestForm">Отмена</button>
            </div>
          </form>
        </div>
        <div v-if="loadingQuests" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table">
          <thead><tr><th>ID</th><th>Код</th><th>Название</th><th>Метрика</th><th>Цель</th><th>Баллы</th><th>Активно</th><th></th></tr></thead>
          <tbody>
            <tr v-for="q in dailyQuests" :key="q.id">
              <td>{{ q.id }}</td><td class="adm-filename">{{ q.code }}</td><td>{{ q.title }}</td>
              <td>{{ q.metric }}</td><td>{{ q.target }}</td><td>{{ q.reward_points }}</td>
              <td>{{ q.is_active ? 'да' : 'нет' }}</td>
              <td><button class="adm-btn adm-btn-restore" @click="editQuest(q)">Изм.</button><button class="adm-btn adm-btn-danger" @click="deleteQuest(q.id)">Удал.</button></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="activeTab === 'achievements'">
        <p class="adm-subtitle">Достижения.</p>
        <div class="adm-form">
          <h2>{{ editingAchievementId ? 'Редактировать' : 'Новое достижение' }}</h2>
          <form @submit.prevent="submitAchievement">
            <label>Код</label><input v-model="achievementForm.code" type="text" required>
            <label>Название</label><input v-model="achievementForm.title" type="text" required>
            <label>Описание</label><input v-model="achievementForm.description" type="text" required>
            <label>Метрика</label>
            <select v-model="achievementForm.metric" class="adm-filter-select" style="width:100%;margin-top:4px;" required>
              <option v-for="m in gamificationMetrics" :key="m" :value="m">{{ m }}</option>
            </select>
            <label>Цель</label><input v-model.number="achievementForm.target" type="number" min="1" required>
            <label>Награда</label><input v-model.number="achievementForm.reward_points" type="number" min="0" required>
            <label>Бонусная игра (ID)</label><input v-model.number="achievementForm.reward_product_id" type="number" min="0" placeholder="0 = без игры">
            <label style="flex-direction:row;align-items:center;gap:10px;margin-top:12px;cursor:pointer">
              <input v-model="achievementForm.is_active" type="checkbox" style="width:16px;height:16px;">
              <span>Активно</span>
            </label>
            <div style="display:flex;gap:8px;margin-top:12px;">
              <button type="submit" :disabled="achievementSubmitting">{{ achievementSubmitting ? '...' : (editingAchievementId ? 'Сохранить' : 'Создать') }}</button>
              <button v-if="editingAchievementId" type="button" class="adm-btn adm-btn-restore" @click="resetAchievementForm">Отмена</button>
            </div>
          </form>
        </div>
        <div v-if="loadingAchievements" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table">
          <thead><tr><th>ID</th><th>Код</th><th>Название</th><th>Метрика</th><th>Цель</th><th>Баллы</th><th>Игра</th><th>Активно</th><th></th></tr></thead>
          <tbody>
            <tr v-for="a in achievementsAdmin" :key="a.id">
              <td>{{ a.id }}</td><td class="adm-filename">{{ a.code }}</td><td>{{ a.title }}</td>
              <td>{{ a.metric }}</td><td>{{ a.target }}</td><td>{{ a.reward_points }}</td>
              <td>{{ a.reward_product_name || '—' }}</td>
              <td>{{ a.is_active ? 'да' : 'нет' }}</td>
              <td><button class="adm-btn adm-btn-restore" @click="editAchievement(a)">Изм.</button><button class="adm-btn adm-btn-danger" @click="deleteAchievement(a.id)">Удал.</button></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="activeTab === 'reviews'">
        <p class="adm-subtitle">Модерация отзывов.</p>
        <div class="adm-filters">
          <input v-model="reviewFilter.search" type="text" placeholder="Поиск..." class="adm-filter-input" @input="loadReviews">
          <select v-model="reviewFilter.status" class="adm-filter-select" @change="loadReviews">
            <option value="">Все</option>
            <option value="pending">На модерации</option>
            <option value="approved">Одобрены</option>
            <option value="rejected">Отклонены</option>
          </select>
          <select v-model="reviewFilter.rating" class="adm-filter-select" @change="loadReviews">
            <option value="">Любой</option><option value="5">★★★★★</option><option value="4">★★★★</option><option value="3">★★★</option><option value="2">★★</option><option value="1">★</option>
          </select>
        </div>
        <div v-if="loadingReviews" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table">
          <thead><tr><th>ID</th><th>Товар</th><th>Автор</th><th>Оценка</th><th>Текст</th><th>Дата</th><th>Статус</th><th>Действия</th></tr></thead>
          <tbody>
            <tr v-for="r in reviews" :key="r.id">
              <td>{{ r.id }}</td>
              <td><RouterLink :to="`/product/${r.product_id}`" class="adm-link">{{ r.product_name }}</RouterLink></td>
              <td>{{ r.user_login }}</td>
              <td>{{ '★'.repeat(r.rating) }}</td>
              <td class="adm-review-body">{{ excerpt(r.body) }}</td>
              <td style="font-size:12px;color:#6b7280">{{ r.created_at }}</td>
              <td>
                <select class="adm-role-select" :value="r.status" @change="changeReviewStatus(r.id, ($event.target as HTMLSelectElement).value)">
                  <option value="pending">pending</option>
                  <option value="approved">approved</option>
                  <option value="rejected">rejected</option>
                </select>
              </td>
              <td><button class="adm-btn adm-btn-danger" @click="deleteReview(r.id)" :disabled="actionReviewId === r.id">{{ actionReviewId === r.id ? '...' : 'Удалить' }}</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { RouterLink } from 'vue-router';
import { apiGet, apiPost, apiPostForm, apiDelete, apiPut, multipartBlockedByVercelIngress } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useAuth } from '../stores/auth';
import { useToast } from '../stores/toast';
import Modal from '../components/Modal.vue';

const { isAdmin } = useAuth();
const toast = useToast();
const router = useRouter();
const route = useRoute();

const confirmModal = ref({ show: false, title: '', message: '', onConfirm: () => {} });
const askConfirm = (title: string, message: string, fn: () => void) => {
  confirmModal.value = { show: true, title, message, onConfirm: fn };
};

const tabs = [
  { key: 'products', label: 'Товары' },
  { key: 'users',    label: 'Пользователи' },
  { key: 'quests',   label: 'Задания' },
  { key: 'achievements', label: 'Достижения' },
  { key: 'reviews',  label: 'Отзывы' },
  { key: 'news',     label: 'Новости' },
];
const activeTab = ref('products');
const b2UploadedKey = ref<string | null>(null);
const b2UploadedName = ref<string | null>(null);

const switchTab = (tab: string) => {
  activeTab.value = tab;
  if (tab === 'products' && products.value.length === 0) loadProducts();
  if (tab === 'users'    && users.value.length === 0)    loadUsers();
  if (tab === 'reviews'  && reviews.value.length === 0)  loadReviews();
  if (tab === 'news'     && newsList.value.length === 0) loadNews();
  if (tab === 'quests'   && dailyQuests.value.length === 0) loadDailyQuests();
  if (tab === 'achievements' && achievementsAdmin.value.length === 0) loadAchievementsAdmin();
};

// URL handler for b2_key from form redirect
if (route.query.b2_key) {
  b2UploadedKey.value = route.query.b2_key as string;
  b2UploadedName.value = (route.query.b2_name as string) || null;
  router.replace({ query: {} });
  toast.success('Файл загружен в B2! Теперь заполни остальные поля и нажми "Добавить в каталог".');
}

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

const activeProducts = computed(() => products.value.filter(p => !p.deleted_at));
const deletedProducts = computed(() => products.value.filter(p => p.deleted_at));
const formatPoints = (price: number) => new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 }).format(price || 0);

const onFileChange = (e: Event) => {
  const input = e.target as HTMLInputElement;
  imgFile.value = input.files?.[0] ?? null;
  previewUrl.value = imgFile.value ? URL.createObjectURL(imgFile.value) : '';
};
const onDownloadFileChange = (e: Event) => {
  const input = e.target as HTMLInputElement;
  downloadFile.value = input.files?.[0] ?? null;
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
 * Загрузка большого файла через HTML-форму — обходит Mixed Content.
 * Открывает новую вкладку → Beget принимает файл → загружает в B2 → редирект обратно с ключом
 */
const uploadViaForm = () => {
  if (!downloadFile.value) { toast.error('Сначала выбери файл установщика.'); return; }
  
  // Создаём форму для отправки на Beget
  const formEl = document.createElement('form');
  formEl.method = 'POST';
  formEl.action = 'http://rxeltyi.beget.tech/api/admin/form-upload';
  formEl.enctype = 'multipart/form-data';
  formEl.target = 'b2_upload';
  
  // Создаём невидимый input[type=file] и передаём в него файл
  const fi = document.createElement('input');
  fi.type = 'file';
  fi.name = 'file';
  const dt = new DataTransfer();
  dt.items.add(downloadFile.value);
  fi.files = dt.files;
  
  formEl.appendChild(fi);
  document.body.appendChild(formEl);
  
  // Открываем вкладку
  window.open('', 'b2_upload');
  formEl.submit();
  document.body.removeChild(formEl);
  
  toast.info('Файл загружается в новой вкладке. После перенаправления — закрой её и вернись сюда.');
};

const submitProduct = async () => {
  if (!imgFile.value) { toast.error('Выберите файл обложки.'); return; }
  submitting.value = true;
  const showError = (msg: string) => { console.error('[submitProduct]', msg); toast.error(msg); };

  try {
    const fd = new FormData();
    fd.append('name', form.value.name);
    fd.append('description', form.value.description);
    fd.append('price', String(form.value.price));
    if (form.value.category_id) fd.append('category_id', String(form.value.category_id));
    form.value.tag_ids.forEach(id => fd.append('tag_ids[]', String(id)));
    fd.append('img_file', imgFile.value);

    // Если ключ B2 получен через форму-редирект
    if (b2UploadedKey.value) {
      fd.append('download_b2_key', b2UploadedKey.value);
      fd.append('download_name', b2UploadedName.value || downloadFile.value?.name || '');
      fd.append('download_b2_size', '0');
      b2UploadedKey.value = null;
      b2UploadedName.value = null;
    }
    // Если файл выбран (маленький) — через fetch
    else if (downloadFile.value) {
      const uploadFormData = new FormData();
      uploadFormData.append('file', downloadFile.value);
      
      let uploadRes: Response;
      try { uploadRes = await apiPostForm('/api/admin/products/b2/upload', uploadFormData); }
      catch (e) {
        showError('Ошибка сети при загрузке файла: ' + (e instanceof Error ? e.message : String(e)));
        submitting.value = false; return;
      }
      
      if (!uploadRes.ok) {
        let body = '';
        try { body = JSON.stringify(await uploadRes.json()); } catch {}
        showError(`Ошибка ${uploadRes.status}: ${body || ''}. Для больших файлов используй "Загрузить через форму".`);
        submitting.value = false; return;
      }
      
      let uploadData;
      try { uploadData = await uploadRes.json(); }
      catch (e) { showError('Ошибка ответа: ' + (e instanceof Error ? e.message : String(e))); submitting.value = false; return; }
      
      fd.append('download_b2_key', uploadData.key);
      fd.append('download_name', downloadFile.value.name);
      fd.append('download_b2_size', downloadFile.value.size.toString());
    }

    if (multipartBlockedByVercelIngress(fd)) {
      showError('Запрос слишком большой. Используй "Загрузить через форму" для установщика.');
      submitting.value = false; return;
    }

    let res: Response;
    try { res = await apiPostForm('/api/admin/products', fd); }
    catch (e) {
      showError('Ошибка сети при создании товара: ' + (e instanceof Error ? e.message : String(e)));
      submitting.value = false; return;
    }
    
    let data: Record<string, unknown> = {};
    try { data = (await res.json()) as Record<string, unknown>; } catch { data = {}; }

    if (res.status === 413) {
      showError('413: Слишком большой. Для установщика используй "Загрузить через форму".');
      submitting.value = false; return;
    }

    if (res.ok) {
      toast.success((data.message as string) || 'Товар успешно добавлен!');
      form.value = { name: '', description: '', price: 0, category_id: '', tag_ids: [] };
      imgFile.value = null;
      downloadFile.value = null;
      previewUrl.value = '';
      const fi = document.getElementById('adm-img') as HTMLInputElement;
      if (fi) fi.value = '';
      const dl = document.getElementById('adm-download') as HTMLInputElement;
      if (dl) dl.value = '';
      await loadProducts();
    } else {
      if (data.errors) {
        const first = Object.values(data.errors)[0] as string[];
        showError(Array.isArray(first) ? first[0] : String(first));
      } else {
        showError((data.message as string) || `Ошибка ${res.status}`);
      }
    }
  } catch (e) {
    showError('Ошибка: ' + (e instanceof Error ? e.message : String(e)));
  } finally {
    submitting.value = false;
  }
};

const deleteProduct = (id: number, name: string) => {
  askConfirm('Удалить товар?', `«${name}» будет помечен как удалённый.`, async () => {
    actionId.value = id;
    try { const res = await apiDelete(`/api/admin/products/${id}`); if (res.ok) { toast.info(`«${name}» удалён.`); await loadProducts(); } else toast.error('Не удалось удалить.'); }
    finally { actionId.value = null; }
  });
};
const restoreProduct = async (id: number, name: string) => {
  actionId.value = id;
  try { const res = await apiPostForm(`/api/admin/products/${id}/restore`, new FormData()); if (res.ok) { toast.success(`«${name}» восстановлен.`); await loadProducts(); } else toast.error('Не удалось восстановить.'); }
  finally { actionId.value = null; }
};

// ---- Gamification ----
const gamificationMetrics = ref<string[]>([]);
const dailyQuests = ref<any[]>([]);
const achievementsAdmin = ref<any[]>([]);
const loadingQuests = ref(false);
const loadingAchievements = ref(false);
const questSubmitting = ref(false);
const achievementSubmitting = ref(false);
const editingQuestId = ref<number | null>(null);
const editingAchievementId = ref<number | null>(null);

const defaultQuestForm = () => ({ code: '', title: '', description: '', metric: 'library_today', target: 1, reward_points: 50, is_active: true });
const questForm = ref(defaultQuestForm());
const defaultAchievementForm = () => ({ code: '', title: '', description: '', metric: 'library_count', target: 1, reward_points: 100, reward_product_id: null as number | null, is_active: true });
const achievementForm = ref(defaultAchievementForm());

const loadGamificationMetrics = async () => { try { const res = await apiGet('/api/admin/gamification/metrics'); if (res.ok) gamificationMetrics.value = await res.json(); } catch {} };
const loadDailyQuests = async () => { loadingQuests.value = true; try { const res = await apiGet('/api/admin/daily-quests'); if (res.ok) dailyQuests.value = await res.json(); } finally { loadingQuests.value = false; } };
const loadAchievementsAdmin = async () => { loadingAchievements.value = true; try { const res = await apiGet('/api/admin/achievements'); if (res.ok) achievementsAdmin.value = await res.json(); } finally { loadingAchievements.value = false; } };

const resetQuestForm = () => { editingQuestId.value = null; questForm.value = defaultQuestForm(); };
const editQuest = (q: any) => { editingQuestId.value = q.id; questForm.value = { code: q.code, title: q.title, description: q.description, metric: q.metric, target: q.target, reward_points: q.reward_points, is_active: !!q.is_active }; };
const submitQuest = async () => {
  questSubmitting.value = true;
  try {
    const payload = { ...questForm.value };
    const jsonRes = editingQuestId.value ? await apiPut(`/api/admin/daily-quests/${editingQuestId.value}`, payload) : await apiPost('/api/admin/daily-quests', payload);
    const data = await jsonRes.json();
    if (jsonRes.ok) { toast.success(data.message || 'Сохранено'); resetQuestForm(); await loadDailyQuests(); }
    else toast.error(data.message || 'Ошибка');
  } catch { toast.error('Ошибка сохранения'); }
  finally { questSubmitting.value = false; }
};
const deleteQuest = (id: number) => {
  askConfirm('Удалить задание?', '', async () => {
    const res = await apiDelete(`/api/admin/daily-quests/${id}`);
    if (res.ok) { toast.info('Удалено'); await loadDailyQuests(); }
    else toast.error('Не удалось удалить');
  });
};

const resetAchievementForm = () => { editingAchievementId.value = null; achievementForm.value = defaultAchievementForm(); };
const editAchievement = (a: any) => { editingAchievementId.value = a.id; achievementForm.value = { code: a.code, title: a.title, description: a.description, metric: a.metric, target: a.target, reward_points: a.reward_points, reward_product_id: a.reward_product_id || null, is_active: !!a.is_active }; };
const submitAchievement = async () => {
  achievementSubmitting.value = true;
  try {
    const payload = { ...achievementForm.value, reward_product_id: achievementForm.value.reward_product_id || null };
    const jsonRes = editingAchievementId.value ? await apiPut(`/api/admin/achievements/${editingAchievementId.value}`, payload) : await apiPost('/api/admin/achievements', payload);
    const data = await jsonRes.json();
    if (jsonRes.ok) { toast.success(data.message || 'Сохранено'); resetAchievementForm(); await loadAchievementsAdmin(); }
    else toast.error(data.message || 'Ошибка');
  } catch { toast.error('Ошибка сохранения'); }
  finally { achievementSubmitting.value = false; }
};
const deleteAchievement = (id: number) => {
  askConfirm('Удалить достижение?', '', async () => {
    const res = await apiDelete(`/api/admin/achievements/${id}`);
    if (res.ok) { toast.info('Удалено'); await loadAchievementsAdmin(); }
    else toast.error('Не удалось удалить');
  });
};

// ---- Users ----
const users = ref<any[]>([]);
const loadingUsers = ref(false);
const actionUserId = ref<number | null>(null);
const userFilter = ref({ search: '', role: '', sort: 'id_desc' });

const loadUsers = async () => {
  loadingUsers.value = true;
  try {
    const f = userFilter.value;
    const params = new URLSearchParams();
    if (f.search) params.set('search', f.search);
    if (f.role)   params.set('role', f.role);
    if (f.sort)   params.set('sort', f.sort);
    const res = await apiGet(`/api/admin/users?${params}`);
    if (res.ok) users.value = await res.json();
  } finally { loadingUsers.value = false; }
};
const changeUserRole = async (id: number, login: string, role: string) => {
  try {
    const fd = new FormData(); fd.append('role', role);
    const res = await apiPostForm(`/api/admin/users/${id}/role`, fd);
    const data = await res.json();
    if (!res.ok) toast.error(data.message || 'Не удалось изменить роль.');
    else { toast.success(`Роль «${login}» изменена на «${role}».`); await loadUsers(); }
  } catch { toast.error('Не удалось изменить роль.'); }
};
const deleteUser = (id: number, login: string) => {
  askConfirm('Удалить пользователя?', `«${login}» будет удалён безвозвратно.`, async () => {
    actionUserId.value = id;
    try { const res = await apiDelete(`/api/admin/users/${id}`); if (res.ok) { toast.info(`«${login}» удалён.`); await loadUsers(); } else toast.error('Не удалось удалить.'); }
    finally { actionUserId.value = null; }
  });
};

// ---- Reviews ----
const reviews = ref<any[]>([]);
const loadingReviews = ref(false);
const actionReviewId = ref<number | null>(null);
const reviewFilter = ref({ search: '', status: '', rating: '' });

const loadReviews = async () => {
  loadingReviews.value = true;
  try {
    const f = reviewFilter.value; const params = new URLSearchParams();
    if (f.search) params.set('search', f.search);
    if (f.status) params.set('status', f.status);
    if (f.rating) params.set('rating', f.rating);
    const res = await apiGet(`/api/admin/reviews?${params}`);
    if (res.ok) reviews.value = await res.json();
  } finally { loadingReviews.value = false; }
};
const statusLabel: Record<string, string> = { pending: 'на модерации', approved: 'одобрен', rejected: 'отклонён' };
const changeReviewStatus = async (id: number, status: string) => {
  try {
    const fd = new FormData(); fd.append('status', status);
    const res = await apiPostForm(`/api/admin/reviews/${id}/status`, fd);
    if (!res.ok) { const data = await res.json(); toast.error(data.message || 'Ошибка'); }
    else { toast.success(`Отзыв #${id} — ${statusLabel[status] ?? status}.`); await loadReviews(); }
  } catch { toast.error('Ошибка'); }
};
const deleteReview = (id: number) => {
  askConfirm('Удалить отзыв?', `Отзыв #${id} будет удалён.`, async () => {
    actionReviewId.value = id;
    try { const res = await apiDelete(`/api/admin/reviews/${id}`); if (res.ok) { toast.info(`Отзыв #${id} удалён.`); await loadReviews(); } }
    finally { actionReviewId.value = null; }
  });
};
const excerpt = (s: string) => s.length > 80 ? s.slice(0, 80) + '…' : s;

// ---- News ----
const newsList = ref<any[]>([]);
const loadingNews = ref(false);
const actionNewsId = ref<number | null>(null);
const newsForm = ref({ title: '', body: '', is_published: false });
const newsImgFile = ref<File | null>(null);
const newsPreviewUrl = ref('');
const newsSubmitting = ref(false);

const onNewsFileChange = (e: Event) => {
  const input = e.target as HTMLInputElement;
  newsImgFile.value = input.files?.[0] ?? null;
  newsPreviewUrl.value = newsImgFile.value ? URL.createObjectURL(newsImgFile.value) : '';
};
const loadNews = async () => {
  loadingNews.value = true;
  try { const res = await apiGet('/api/admin/news'); if (res.ok) newsList.value = await res.json(); }
  finally { loadingNews.value = false; }
};
const submitNews = async () => {
  newsSubmitting.value = true;
  try {
    const fd = new FormData();
    fd.append('title', newsForm.value.title); fd.append('body', newsForm.value.body);
    fd.append('is_published', newsForm.value.is_published ? '1' : '0');
    if (newsImgFile.value) fd.append('img_file', newsImgFile.value);
    const res = await apiPostForm('/api/admin/news', fd);
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message || 'Новость сохранена!');
      newsForm.value = { title: '', body: '', is_published: false };
      newsImgFile.value = null; newsPreviewUrl.value = '';
      const fi = document.getElementById('news-img') as HTMLInputElement;
      if (fi) fi.value = '';
      await loadNews();
    } else {
      if (data.errors) { const first = Object.values(data.errors)[0] as string[]; toast.error(Array.isArray(first) ? first[0] : String(first)); }
      else toast.error(data.message || 'Ошибка при сохранении.');
    }
  } catch { toast.error('Сетевая ошибка.'); }
  finally { newsSubmitting.value = false; }
};
const toggleNews = async (id: number, currentlyPublished: boolean) => {
  actionNewsId.value = id;
  try { const res = await apiPostForm(`/api/admin/news/${id}/toggle`, new FormData()); if (res.ok) { await loadNews(); } else toast.error('Ошибка.'); }
  finally { actionNewsId.value = null; }
};
const deleteNews = (id: number, title: string) => {
  askConfirm('Удалить новость?', `«${title}» будет удалена.`, async () => {
    actionNewsId.value = id;
    try { const res = await apiDelete(`/api/admin/news/${id}`); if (res.ok) toast.info('Новость удалена.'); await loadNews(); }
    finally { actionNewsId.value = null; }
  });
};

onMounted(() => {
  if (isAdmin.value) { loadProducts(); fetchCategories(); fetchTags(); loadGamificationMetrics(); }
});
</script>

<style scoped>
.adm-wrap { margin: 0 auto; padding: 0 0 32px; color: #fff; }
.adm-forbidden { text-align: center; padding: 80px 0; color: #f87171; font-size: 18px; }
.adm-wrap h1 { font-size: 26px; margin: 0 0 16px; font-family: var(--font-display); }
.adm-subtitle { color: #9ca3af; font-size: 13px; margin-bottom: 20px; }
.adm-tabs { display: flex; gap: 8px; margin-bottom: 28px; flex-wrap: wrap; }
.adm-tab { padding: 8px 22px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.14); background: rgba(255,255,255,0.04); color: #9ca3af; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.15s; }
.adm-tab:hover { background: rgba(255,255,255,0.08); color: #e5e7eb; }
.adm-tab--active { background: rgba(255,255,255,0.12); color: #fff; border-color: rgba(255,255,255,0.30); }
.adm-filters { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
.adm-filter-input { flex: 1; min-width: 200px; padding: 8px 12px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.14); background: rgba(0,0,0,0.28); color: #e5e7eb; font-size: 13px; font-family: inherit; }
.adm-filter-input:focus { outline: none; border-color: rgba(255,255,255,0.3); }
.adm-filter-select { padding: 8px 10px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.14); background: rgba(0,0,0,0.28); color: #e5e7eb; font-size: 13px; font-family: inherit; cursor: pointer; }
.adm-form { background: rgba(20,20,20,0.72); padding: 12px 26px 26px; border-radius: 18px; margin-bottom: 24px; border: 1px solid rgba(55,65,81,0.9); box-shadow: 0 28px 60px rgba(15,23,42,0.9); }
.adm-form h2 { margin: 0 0 14px; font-size: 18px; font-family: var(--font-display); font-weight: 700; }
.adm-form label { display: block; margin-top: 14px; color: #9ca3af; font-size: 13px; }
.adm-form input[type="text"], .adm-form input[type="number"], .adm-form textarea { width: 100%; box-sizing: border-box; margin-top: 4px; padding: 10px 12px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.16); background: rgba(0,0,0,0.28); color: #e5e7eb; font-family: inherit; font-size: 14px; }
.adm-form input[type="file"] { display: block; margin-top: 6px; color: #9ca3af; font-size: 13px; }
.adm-form textarea { min-height: 90px; resize: vertical; }
.adm-form input:focus, .adm-form textarea:focus { outline: none; border-color: rgba(255,255,255,0.3); }
.adm-preview { margin-top: 12px; border-radius: 10px; overflow: hidden; max-width: 280px; }
.adm-preview img { width: 100%; height: auto; display: block; object-fit: cover; max-height: 160px; }
.adm-form button { margin-top: 22px; padding: 12px 26px; border-radius: 999px; border: none; background: #2a2a2a; color: #fff; cursor: pointer; font-size: 15px; font-weight: 600; box-shadow: 0 16px 40px rgba(0,0,0,0.45); transition: box-shadow 0.2s, transform 0.2s; }
.adm-form button:hover:not(:disabled) { box-shadow: 0 20px 55px rgba(0,0,0,0.55); transform: translateY(-1px); }
.adm-form button:disabled { opacity: 0.6; cursor: not-allowed; }
.adm-table-header { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 10px; }
.adm-table-header h2 { font-size: 18px; font-family: var(--font-display); font-weight: 700; margin: 0; }
.adm-count { font-size: 13px; color: #9ca3af; }
.adm-loading { text-align: center; color: #9ca3af; padding: 32px 0; }
table.adm-table { width: 100%; border-collapse: collapse; font-size: 14px; border-radius: 14px; overflow: hidden; border: 1px solid rgba(255,255,255,0.10); background: rgba(20,20,20,0.72); }
table.adm-table thead { background: rgba(0,0,0,0.22); }
table.adm-table th, table.adm-table td { padding: 10px 12px; text-align: left; vertical-align: middle; }
table.adm-table th { color: #9ca3af; font-weight: 500; border-bottom: 1px solid rgba(255,255,255,0.08); font-size: 13px; }
table.adm-table tbody tr { border-top: 1px solid rgba(255,255,255,0.06); }
table.adm-table tbody tr:nth-child(odd) { background: rgba(0,0,0,0.12); }
table.adm-table tbody tr:nth-child(even) { background: rgba(0,0,0,0.20); }
table.adm-table tbody tr:hover { background: rgba(255,255,255,0.05); }
.adm-row-deleted td { opacity: 0.45; }
.adm-thumb { width: 56px; height: 36px; object-fit: cover; border-radius: 6px; display: block; background: #1a1a1a; }
.adm-filename { font-size: 12px; color: #6b7280; max-width: 200px; word-break: break-all; }
.adm-review-body { font-size: 13px; color: #9ca3af; max-width: 240px; }
.adm-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
.adm-badge-active { background: rgba(34,197,94,0.12); color: #4ade80; border: 1px solid rgba(34,197,94,0.25); }
.adm-badge-deleted { background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.25); }
.adm-btn { padding: 5px 14px; border-radius: 999px; border: none; font-size: 13px; font-weight: 600; cursor: pointer; transition: opacity 0.15s, background 0.15s; }
.adm-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.adm-btn-danger { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
.adm-btn-danger:hover:not(:disabled) { background: rgba(239,68,68,0.25); }
.adm-btn-restore { background: rgba(34,197,94,0.12); color: #4ade80; border: 1px solid rgba(34,197,94,0.25); }
.adm-btn-restore:hover:not(:disabled) { background: rgba(34,197,94,0.22); }
.adm-role-select { padding: 4px 8px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.14); background: rgba(0,0,0,0.28); color: #e5e7eb; font-size: 13px; font-family: inherit; cursor: pointer; }
.adm-link { color: #60a5fa; text-decoration: none; }
.adm-link:hover { text-decoration: underline; }
</style>