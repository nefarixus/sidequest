<template>
  <div class="admin-accessories">
    <Modal v-model="deleteModal.show" type="confirm" title="Удаление аксессуара" :message="deleteModal.message" confirm-text="Да, удалить" cancel-text="Отмена" :show-cancel="true" @confirm="confirmDelete" />
    
    <div class="admin-accessories__header">
      <RouterLink to="/admin" class="back-btn">← Назад в админку</RouterLink>
      <h1>Управление аксессуарами</h1>
    </div>
    
    <div class="admin-tabs">
      <button :class="['tab', { active: activeTab === 'list' }]" @click="activeTab = 'list'">Список</button>
      <button :class="['tab', { active: activeTab === 'add' }]" @click="activeTab = 'add'">Добавить</button>
    </div>

    <div v-if="activeTab === 'list'" class="accessory-list">
      <div v-if="loading" class="loading">Загрузка...</div>
      <div v-else-if="accessories.length === 0" class="empty">Нет аксессуаров</div>
      <template v-else>
        <!-- Фильтр по категориям -->
        <div class="category-tabs">
          <button
            v-for="opt in typeOptions"
            :key="opt.value"
            :class="['tab', { active: activeCategory === opt.value }]"
            @click="activeCategory = opt.value"
          >{{ opt.tabLabel }}</button>
        </div>
        <div class="accessories-grid">
          <div v-for="acc in filteredAccessories" :key="acc.id" class="accessory-card">
            <div v-if="acc.type !== 'title'" class="accessory-image">
              <img :src="getAccessoryImage(acc)" :alt="acc.name" />
            </div>
            <div class="accessory-info">
              <h3>{{ acc.name }}</h3>
              <p class="type">{{ getTypeLabel(acc.type) }}</p>
              <p class="price">{{ acc.price }} D</p>
              <div class="meta">
                <span v-if="acc.is_rare" class="rare-badge">RARE</span>
                <span v-if="acc.is_featured" class="featured-badge">FEATURED</span>
                <span v-if="!acc.is_active" class="inactive-badge">НЕАКТИВЕН</span>
              </div>
              <div class="actions">
                <button @click="editAccessory(acc)" class="edit-btn">Ред.</button>
                <button @click="deleteAccessory(acc.id)" class="delete-btn">Удалить</button>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>

    <div v-if="activeTab === 'add'" class="accessory-form">
      <h2>{{ editingId ? 'Редактировать' : 'Добавить новый' }}</h2>
      
      <div class="form-row">
        <div class="form-group">
          <label>Название *</label>
          <input v-model="form.name" type="text" required />
        </div>
      </div>

      <div class="form-group">
        <label>Описание</label>
        <textarea v-model="form.description" rows="3"></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Цена (баллы) *</label>
          <input v-model.number="form.price" type="number" min="0" required />
        </div>
        <div class="form-group">
          <label>Порядок отображения</label>
          <input v-model.number="form.sort_order" type="number" min="0" />
        </div>
      </div>

      <div class="form-group">
        <label>Тип</label>
        <select v-model="form.type" class="adm-filter-select">
          <option v-for="opt in typeOptions" :key="opt.value" :value="opt.value">{{ opt.tabLabel }}</option>
        </select>
      </div>

      <div v-if="form.type !== 'title'" class="form-group media-uploader-group">
        <label>Медиа файл (картинка/анимация)</label>
        <div class="media-uploader" :class="{ 'has-file': mediaFile }">
          <input ref="mediaInputRef" type="file" accept="image/png,image/jpeg,image/gif,.png,.jpg,.jpeg,.gif,.mp4,.webm" @change="onMediaSelect" hidden />
          <div v-if="mediaPreview" class="media-preview">
            <img v-if="mediaType === 'image'" :src="mediaPreview" alt="Preview" />
            <video v-else-if="mediaType === 'video'" :src="mediaPreview" controls muted loop class="video-preview"></video>
            <div v-else class="no-preview">Нет предпросмотра</div>
            <button type="button" @click.stop="removeMedia" class="remove-media-btn" title="Удалить файл">&#10005;</button>
          </div>
          <div v-else class="media-upload-placeholder" @click="mediaInputRef?.click()">
            <div class="upload-icon">&#8681;</div>
            <div class="upload-text">
              <span class="upload-title">Нажмите или перетащите файл</span>
              <span class="upload-desc">PNG, JPG, GIF (до 5 МБ) или MP4, WebM (до 10 МБ)</span>
            </div>
          </div>
        </div>
        <p v-if="mediaError" class="media-error">{{ mediaError }}</p>
      </div>

      <div class="form-row">
        <div class="form-group checkbox"><label><input v-model="form.is_rare" type="checkbox" /> Редкий</label></div>
        <div class="form-group checkbox"><label><input v-model="form.is_featured" type="checkbox" /> Избранный</label></div>
        <div class="form-group checkbox"><label><input v-model="form.is_active" type="checkbox" /> Активен</label></div>
      </div>

      <div class="form-actions">
        <button @click="submitForm" :disabled="saving" class="save-btn">{{ saving ? 'Сохранение...' : (editingId ? 'Обновить' : 'Создать') }}</button>
        <button v-if="editingId" @click="cancelEdit" class="cancel-btn">Отмена</button>
      </div>
      <p v-if="message" :class="['message', { success: ok, error: !ok }]">{{ message }}</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { apiGet, apiDelete, apiPostForm, invalidateGetCache } from '../utils/api';
import { getBearerToken } from '../utils/authToken';
import { useToast } from '../stores/toast';
import { imgSrc } from '../utils/images';
import {
  ACCESSORY_TYPE_OPTIONS,
  filterAccessoriesByCategory,
  getAccessoryTypeLabel,
  normalizeAccessoryType,
} from '../constants/accessoryTypes';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';
import Modal from '../components/Modal.vue';

const toast = useToast();
const activeTab = ref('list');
const loading = ref(false);
const accessories = ref<any[]>([]);
const typeOptions = ACCESSORY_TYPE_OPTIONS;
const activeCategory = ref('title');
const filteredAccessories = computed(() =>
  filterAccessoriesByCategory(accessories.value, activeCategory.value)
);
const saving = ref(false);
const message = ref('');
const ok = ref(false);
const editingId = ref<number | null>(null);
const mediaInputRef = ref<HTMLInputElement | null>(null);
const mediaFile = ref<File | null>(null);
const mediaPreview = ref<string | null>(null);
const mediaType = ref<'image' | 'video' | null>(null);
const mediaError = ref<string | null>(null);

const form = ref({
  id: null,
  name: '',
  type: 'title',
  description: '',
  price: 0,
  image: null as File | null,
  image_url: '',
  is_rare: false,
  is_featured: false,
  is_active: true,
  sort_order: 0
});

const getTypeLabel = getAccessoryTypeLabel;

const getAccessoryImage = (acc: any) => {
  if (acc.type === 'title') return '';
  if (acc.image_url) return imgSrc(acc.image_url);
  const colors: Record<string, string> = {
    frame: '4f46e5', title: '7c3aed', avatar_overlay: '059669',
    icon: 'd97706', effect: 'ec4899',
  };
  const color = colors[acc.type] || '6b7280';
  const text = (acc.name || 'ACC').slice(0, 2).toUpperCase();
  return `data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300' background='%231e1e1e'%3E%3Crect width='100%25' height='100%25' fill='%23${color}' opacity='0.2'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial' font-size='64' font-weight='bold' fill='%23${color}'%3E${text}%3C/text%3E%3C/svg%3E`;
};

const loadAccessories = async (opts = {}) => {
  const silent = opts.silent === true;
  if (!silent) loading.value = true;
  try {
    // Очищаем кэш перед загрузкой
    invalidateGetCache('/api/admin/accessories');
    const res = await apiGet('/api/admin/accessories', { noCache: true });
    accessories.value = (await res.json()).accessories || [];
  } catch { if (!silent) toast.error('Ошибка загрузки'); }
  finally { if (!silent) loading.value = false; }
};

const onMediaSelect = (event: Event) => {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;
  const isVideo = file.type.startsWith('video/');
  const maxSize = isVideo ? 10 * 1024 * 1024 : 5 * 1024 * 1024;
  if (file.size > maxSize) {
    mediaError.value = (isVideo ? 'Видео' : 'Изображение') + ' должно быть не больше ' + (isVideo ? '10' : '5') + ' МБ';
    input.value = ''; return;
  }
  mediaError.value = null;
  mediaFile.value = file;
  const reader = new FileReader();
  reader.onload = (e) => {
    mediaPreview.value = e.target?.result as string;
    mediaType.value = isVideo ? 'video' : 'image';
  };
  reader.readAsDataURL(file);
};

const removeMedia = () => {
  mediaFile.value = null;
  mediaPreview.value = null;
  mediaType.value = null;
  mediaError.value = null;
  if (mediaInputRef.value) mediaInputRef.value.value = '';
};

const editAccessory = (acc: any) => {
  editingId.value = acc.id;
  form.value.name = acc.name; 
  form.value.type = normalizeAccessoryType(acc.type);
  form.value.description = acc.description || ''; 
  form.value.price = acc.price;
  form.value.image_url = acc.image_url || '';
  form.value.is_rare = acc.is_rare; 
  form.value.is_featured = acc.is_featured;
  form.value.is_active = acc.is_active; 
  form.value.sort_order = acc.sort_order || 0;
  // Показываем текущее изображение при редактировании
  if (acc.image_url && acc.type !== 'title') {
    mediaPreview.value = imgSrc(acc.image_url);
    mediaType.value = 'image';
  } else {
    mediaPreview.value = null;
    mediaType.value = null;
  }
  mediaFile.value = null;
  mediaError.value = null;
  activeTab.value = 'add';
};

const cancelEdit = () => { editingId.value = null; resetForm(); };

const resetForm = () => {
  editingId.value = null;
  form.value.name = ''; 
  form.value.type = 'title'; 
  form.value.description = '';
  form.value.price = 0; 
  form.value.image_url = ''; 
  form.value.is_rare = false;
  form.value.is_featured = false; 
  form.value.is_active = true; 
  form.value.sort_order = 0;
};

async function submitForm() {
  saving.value = true;
  message.value = '';
  ok.value = false;

  try {
    const token = getBearerToken();
    if (!token) {
      message.value = 'Токен авторизации не найден. Пожалуйста, войдите в систему.';
      ok.value = false;
      return;
    }

    const formData = new FormData();
    
    for (const key in form.value) {
      if (key !== 'id' && key !== 'image_url' && key !== 'type' && form.value[key] !== undefined && form.value[key] !== null) {
        if (typeof form.value[key] === 'boolean') {
          formData.append(key, form.value[key] ? '1' : '0');
        } else {
          formData.append(key, String(form.value[key]));
        }
      }
    }
    
    if (mediaFile.value) {
      formData.append('media', mediaFile.value);
    } else {
      if (editingId.value && form.value.image_url) {
        formData.append('image_url', form.value.image_url);
      } else {
        formData.append('image_url', form.value.image_url || '');
      }
    }

    const url = editingId.value 
      ? `/api/admin/accessories/${editingId.value}`
      : `/api/admin/accessories`;

    let response;
    if (editingId.value) {
      formData.append('_method', 'PUT');
      response = await apiPostForm(url, formData);
    } else {
      response = await apiPostForm(url, formData);
    }

    if (!response.ok) {
      if (response.status === 401) {
        message.value = 'Ошибка авторизации. Пожалуйста, войдите в систему заново.';
        ok.value = false;
        return;
      }
      
      const errorText = await response.text().catch(() => '');
      let errorData;
      try {
        errorData = JSON.parse(errorText);
      } catch {
        errorData = null;
      }
      throw new Error(errorData?.message || `HTTP error! status: ${response.status}`);
    }

    const result = await response.json();

    if (result.ok) {
      ok.value = true;
      message.value = result.message || (editingId.value ? 'Аксессуар обновлён' : 'Аксессуар создан');
      resetForm();
      await loadAccessories();
      
      // Переключаемся на список
      activeTab.value = 'list';
    } else {
      ok.value = false;
      message.value = result.message || 'Ошибка при сохранении';
    }
  } catch (error) {
    console.error('Submit error:', error);
    ok.value = false;
    message.value = error.message || 'Ошибка при отправке запроса';
  } finally {
    saving.value = false;
  }
}

const deleteModal = ref({ show: false, message: '', id: null as number | null });

const deleteAccessory = (id: number) => {
  const acc = accessories.value.find((a: any) => a.id === id);
  deleteModal.value = { show: true, message: `Вы точно хотите удалить аксессуар «${acc?.name || id}»?`, id };
};

const confirmDelete = async () => {
  const id = deleteModal.value.id;
  if (!id) return;
  try {
    const res = await apiDelete(`/api/admin/accessories/${id}`);
    const data = await res.json();
    if (res.ok) {
      toast.success(data.message);
      await loadAccessories();
      activeTab.value = 'list';
    }
    else toast.error(data.message || 'Ошибка');
  } catch { toast.error('Ошибка удаления'); }
};

onMounted(loadAccessories);

useAutoRefresh(loadAccessories, { ...RefreshPresets.admin, enabled: () => !saving.value });
</script>

<style scoped>
.admin-accessories { max-width: 1200px; margin: 0 auto; padding: 32px 24px; }
.admin-accessories__header { display: flex; align-items: center; gap: 16px; margin-bottom: 24px; }
.admin-accessories__header h1 { margin: 0; font-size: 28px; font-weight: 700; color: #fff; }
.back-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  border-radius: 999px;
  background: rgba(124,58,237,.15);
  border: 1px solid rgba(124,58,237,.4);
  color: #a78bfa;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
  transition: all .2s;
}
.back-btn:hover { background: rgba(124,58,237,.25); border-color: rgba(124,58,237,.6); }
.admin-tabs { display: flex; gap: 10px; margin-bottom: 24px; }
.tab { padding: 10px 20px; border: 1px solid rgba(255,255,255,.15); border-radius: 999px; background: rgba(42,42,42,.7); color: #d1d5db; cursor: pointer; font-size: 14px; font-weight: 600; }
.tab:hover { background: rgba(60,60,60,.9); color: #fff; }
.tab.active { background: linear-gradient(135deg,#7c3aed,#6d28d9); border-color: #8b5cf6; color: #fff; }
.category-tabs { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
.loading, .empty { text-align: center; padding: 60px 20px; color: #9ca3af; font-size: 16px; }
.accessories-grid { display: grid; grid-template-columns: repeat(auto-fill,minmax(220px,1fr)); gap: 16px; }
.accessory-card { 
  background: rgba(30,30,30,.9); 
  border-radius: 16px; 
  overflow: hidden; 
  border: 1px solid rgba(255,255,255,.1); 
  display: flex; 
  flex-direction: column;
}
.accessory-image { aspect-ratio: 1; background: linear-gradient(135deg,#2a2a2a,#1e1e1e); display: flex; align-items: center; justify-content: center; }
.accessory-image img { width: 100%; height: 100%; object-fit: contain; }
.accessory-info { 
  padding: 14px; 
  display: flex; 
  flex-direction: column; 
  flex: 1;
}
.accessory-info h3 { margin: 0 0 6px; color: #fff; font-size: 15px; font-weight: 600; }
.type { color: #9ca3af; font-size: 12px; margin: 0 0 4px; }
.price { color: #fbbf24; font-weight: 700; font-size: 14px; margin: 0 0 8px; }
.meta { display: flex; gap: 6px; margin-bottom: 12px; flex-wrap: wrap; }
.rare-badge, .featured-badge, .inactive-badge { font-size: 9px; padding: 3px 6px; border-radius: 4px; font-weight: 700; text-transform: uppercase; }
.rare-badge { background: #fbbf24; color: #000; }
.featured-badge { background: #7c3aed; color: #fff; }
.inactive-badge { background: #6b7280; color: #fff; }
.actions { display: flex; gap: 8px; margin-top: auto; padding-top: 8px; }
.edit-btn, .delete-btn { flex: 1; padding: 8px 12px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 12px; }
.edit-btn { background: linear-gradient(135deg,#059669,#047857); color: #fff; }
.delete-btn { background: linear-gradient(135deg,#dc2626,#b91c1c); color: #fff; }
.accessory-form { background: rgba(30,30,30,.9); border-radius: 16px; padding: 24px; border: 1px solid rgba(255,255,255,.1); }
.accessory-form h2 { margin: 0 0 20px; font-size: 22px; font-weight: 600; color: #fff; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group.checkbox { flex-direction: row; align-items: center; }
.form-group label { color: #d1d5db; font-size: 13px; font-weight: 600; }
.form-group input[type="text"], .form-group input[type="number"], .form-group select, .form-group textarea {
  padding: 10px 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,.15);
  background: rgba(0,0,0,.3); color: #fff; font-size: 14px;
}
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #7c3aed; }
.media-uploader-group { margin-bottom: 16px; }
.media-uploader { border: 2px dashed rgba(255,255,255,.2); border-radius: 12px; background: rgba(0,0,0,.2); cursor: pointer; }
.media-uploader:hover { border-color: #7c3aed; background: rgba(124,58,237,.1); }
.media-uploader.has-file { border-color: #059669; background: rgba(5,150,105,.1); }
.media-upload-placeholder { padding: 40px 20px; display: flex; align-items: center; gap: 20px; text-align: center; }
.upload-icon { font-size: 48px; color: #7c3aed; opacity: .6; }
.upload-title { display: block; font-size: 15px; font-weight: 600; color: #d1d5db; margin-bottom: 4px; }
.upload-desc { display: block; font-size: 12px; color: #9ca3af; }
.media-preview { position: relative; width: 100%; height: 200px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.3); border-radius: 8px; overflow: hidden; }
.media-preview img, .media-preview video { max-width: 100%; max-height: 100%; object-fit: contain; }
.remove-media-btn { position: absolute; top: 8px; right: 8px; width: 32px; height: 32px; border-radius: 50%; background: rgba(220,38,38,.9); color: #fff; border: none; font-size: 18px; cursor: pointer; }
.media-error { margin-top: 8px; padding: 8px 12px; background: rgba(220,38,38,.2); color: #f87171; border: 1px solid rgba(220,38,38,.4); border-radius: 6px; font-size: 12px; }
.form-actions { display: flex; gap: 12px; margin-top: 20px; }
.save-btn, .cancel-btn { flex: 1; padding: 12px 20px; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 14px; }
.save-btn { background: linear-gradient(135deg,#7c3aed,#6d28d9); color: #fff; }
.save-btn:disabled { opacity: .6; cursor: not-allowed; }
.cancel-btn { background: rgba(60,60,60,.8); color: #d1d5db; border: 1px solid rgba(255,255,255,.15); }
.message { margin-top: 16px; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; }
.message.success { background: rgba(5,150,105,.2); color: #34d399; border: 1px solid rgba(5,150,105,.4); }
.message.error { background: rgba(220,38,38,.2); color: #f87171; border: 1px solid rgba(220,38,38,.4); }
</style>