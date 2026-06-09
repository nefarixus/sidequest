<template>
  <div class="admin-accessories">
    <h1>Управление аксессуарами</h1>
    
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
          <button :class="['tab', { active: activeCategory === 'title' }]" @click="activeCategory = 'title'">Звания</button>
          <button :class="['tab', { active: activeCategory === 'avatar_overlay' }]" @click="activeCategory = 'avatar_overlay'">Рамка аватара</button>
          <button :class="['tab', { active: activeCategory === 'icon' }]" @click="activeCategory = 'icon'">Иконки</button>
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
        <div class="form-group">
          <label>Тип *</label>
          <select v-model="form.type" required @change="onTypeChange">
            <option value="frame">Рамка</option>
            <option value="title">Звание</option>
            <option value="avatar_overlay">Оверлей</option>
            <option value="icon">Иконка</option>
            <option value="effect">Эффект</option>
          </select>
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
import { apiGet, apiDelete } from '../utils/api';
import { useToast } from '../stores/toast';
import { imgSrc } from '../utils/images';

const toast = useToast();
const activeTab = ref('list');
const loading = ref(false);
const accessories = ref<any[]>([]);
const activeCategory = ref('title');
const filteredAccessories = computed(() => {
  return accessories.value.filter((a: any) => a.type === activeCategory.value);
});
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
  type: 'frame',
  description: '',
  price: 0,
  image: null as File | null, // Добавляем тип для изображения
  image_url: '',
  is_rare: false,
  is_featured: false,
  is_active: true,
  sort_order: 0
});

const getTypeLabel = (type: string) => {
  const labels: Record<string, string> = {
    frame: 'Рамка', title: 'Звание', avatar_overlay: 'Оверлей',
    icon: 'Иконка', effect: 'Эффект',
  };
  return labels[type] || type;
};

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

const loadAccessories = async () => {
  loading.value = true;
  try {
    const res = await apiGet('/api/admin/accessories');
    accessories.value = (await res.json()).accessories || [];
  } catch { toast.error('Ошибка загрузки'); }
  finally { loading.value = false; }
};

const onTypeChange = () => {
  // При изменении типа аксессуара на 'title', очищаем поле изображения
  if (form.value.type === 'title') {
    form.value.image = null;
    if (mediaInputRef.value) {
      mediaInputRef.value.value = '';
    }
  }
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
  form.value.type = acc.type;
  form.value.description = acc.description || ''; 
  form.value.price = acc.price;
  form.value.image_url = acc.image_url || '';
  form.value.is_rare = acc.is_rare; 
  form.value.is_featured = acc.is_featured;
  form.value.is_active = acc.is_active; 
  form.value.sort_order = acc.sort_order || 0;
  activeTab.value = 'add';
};

const cancelEdit = () => { editingId.value = null; resetForm(); };

const resetForm = () => {
  editingId.value = null;
  form.value.name = ''; 
  form.value.type = 'frame'; 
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
    // Отладочная информация
    console.log('DEBUG: Starting submitForm');
    console.log('DEBUG: Token exists:', !!localStorage.getItem('token'));
    console.log('DEBUG: Editing ID:', editingId.value);
    console.log('DEBUG: Form data keys:', Object.keys(form.value));
    console.log('DEBUG: Media file selected:', !!mediaFile.value);
    console.log('DEBUG: VITE_API_BASE_URL:', import.meta.env.VITE_API_BASE_URL);

    // Пробуем получить токен из localStorage
    let token = localStorage.getItem('token');
    
    // Если токен не найден в localStorage, пробуем получить из cookie
    if (!token) {
      const cookies = document.cookie.split(';');
      for (let i = 0; i < cookies.length; i++) {
        const cookie = cookies[i].trim();
        if (cookie.startsWith('token=')) {
          token = cookie.substring('token='.length, cookie.length);
          break;
        }
      }
    }
    
    if (!token) {
      console.log('DEBUG: Token not found in localStorage or cookies');
      // Попробуем получить CSRF токен и использовать сессию
      try {
        const csrfResponse = await fetch('/sanctum/csrf-cookie');
        console.log('DEBUG: CSRF cookie response status:', csrfResponse.status);
        
        // Проверим, аутентифицирован ли пользователь
        const userResponse = await fetch('/api/user', {
          credentials: 'include'
        });
        console.log('DEBUG: User check response status:', userResponse.status);
        
        if (!userResponse.ok) {
          console.log('DEBUG: User not authenticated, redirecting to login');
          window.location.href = '/login';
          return;
        }
        
        // Если пользователь аутентифицирован через сессию, продолжаем
        console.log('DEBUG: User authenticated via session');
      } catch (csrfError) {
        console.error('CSRF or session error:', csrfError);
        window.location.href = '/login';
        return;
      }
    } else {
      console.log('DEBUG: Token retrieved from storage');
    }

    const formData = new FormData();
    
    // Добавляем все текстовые поля
    for (const key in form.value) {
      if (key !== 'id' && key !== 'image_url' && form.value[key] !== undefined && form.value[key] !== null) {
        formData.append(key, form.value[key]);
        console.log(`DEBUG: Added form field ${key}: ${form.value[key]}`);
      }
    }
    
    // Обработка изображения: если выбран новый файл, отправляем его, иначе используем существующий URL
    if (mediaFile.value) {
      formData.append('media', mediaFile.value);
      console.log('DEBUG: Added media file to form data');
    } else {
      // При обновлении отправляем текущий image_url, если он есть
      if (editingId.value && form.value.image_url) {
        formData.append('image_url', form.value.image_url);
        console.log('DEBUG: Added existing image_url to form data');
      } else {
        formData.append('image_url', form.value.image_url || '');
        console.log('DEBUG: Added empty image_url to form data');
      }
    }

    // Определяем URL и метод
    // Используем базовый URL, но убираем лишние части, если VITE_API_BASE_URL не определен
    let baseUrl = import.meta.env.VITE_API_BASE_URL || '';
    console.log('DEBUG: Base URL before processing:', baseUrl);
    
    // Убираем завершающий слэш, если есть
    baseUrl = baseUrl.replace(/\/$/, '');
    console.log('DEBUG: Base URL after processing:', baseUrl);
    
    // Формируем URL в зависимости от наличия baseUrl
    // Если baseUrl пустой, используем относительный путь к API
    const url = editingId.value 
      ? `${baseUrl ? baseUrl + '/' : ''}api/admin/accessories/${editingId.value}`
      : `${baseUrl ? baseUrl + '/' : ''}api/admin/accessories`;
    const method = editingId.value ? 'PUT' : 'POST';
    
    console.log('DEBUG: Final request URL:', url);
    console.log('DEBUG: Request method:', method);
    if (token) {
      console.log('DEBUG: Authorization header will be used');
    } else {
      console.log('DEBUG: Session authentication will be used');
    }

    // Выполняем запрос с использованием fetch
    const headers = {};
    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }
    
    const response = await fetch(url, {
      method,
      body: formData,
      headers: headers,
      // Используем credentials для поддержки сессии Laravel Sanctum
      credentials: 'include'
    });

    console.log('DEBUG: Response status:', response.status);
    console.log('DEBUG: Response headers:', [...response.headers.entries()]);
    
    // Проверяем статус ответа
    if (!response.ok) {
      console.log('DEBUG: Response not OK, status:', response.status);
      // Проверяем, является ли ошибка 401 (Unauthorized)
      if (response.status === 401) {
        console.log('DEBUG: 401 error - clearing token and redirecting');
        // Очищаем токен из localStorage, если он недействителен
        localStorage.removeItem('token');
        window.location.href = '/login'; // Перенаправляем на страницу входа
      }
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    // Читаем тело ответа как текст, а затем парсим как JSON
    const responseText = await response.text();
    console.log('DEBUG: Response text (first 200 chars):', responseText.substring(0, 200));
    let result;
    
    try {
      result = JSON.parse(responseText);
    } catch (parseError) {
      console.error('Failed to parse JSON response:', responseText);
      throw new Error('Invalid JSON response from server');
    }

    if (result.ok) {
      ok.value = true;
      message.value = result.message || (editingId.value ? 'Аксессуар обновлён' : 'Аксессуар создан');
      resetForm();
      await loadAccessories(); // Обновляем список
      
      // Если это обновление, закрываем форму
      if (editingId.value) {
        editingId.value = null;
      }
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

const deleteAccessory = async (id: number) => {
  if (!confirm('Удалить аксессуар?')) return;
  try {
    const res = await apiDelete(`/api/admin/accessories/${id}`);
    const data = await res.json();
    if (res.ok) { toast.success(data.message); await loadAccessories(); }
    else toast.error(data.message || 'Ошибка');
  } catch { toast.error('Ошибка удаления'); }
};

onMounted(loadAccessories);
</script>

<style scoped>
.admin-accessories { max-width: 1200px; margin: 0 auto; padding: 32px 24px; }
.admin-accessories h1 { margin: 0 0 24px; font-size: 28px; font-weight: 700; color: #fff; }
.admin-tabs { display: flex; gap: 10px; margin-bottom: 24px; }
.tab { padding: 10px 20px; border: 1px solid rgba(255,255,255,.15); border-radius: 999px; background: rgba(42,42,42,.7); color: #d1d5db; cursor: pointer; font-size: 14px; font-weight: 600; }
.tab:hover { background: rgba(60,60,60,.9); color: #fff; }
.tab.active { background: linear-gradient(135deg,#7c3aed,#6d28d9); border-color: #8b5cf6; color: #fff; }
.category-tabs { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
.loading, .empty { text-align: center; padding: 60px 20px; color: #9ca3af; font-size: 16px; }
.accessories-grid { display: grid; grid-template-columns: repeat(auto-fill,minmax(220px,1fr)); gap: 16px; }
.accessory-card { background: rgba(30,30,30,.9); border-radius: 16px; overflow: hidden; border: 1px solid rgba(255,255,255,.1); }
.accessory-image { aspect-ratio: 1; background: linear-gradient(135deg,#2a2a2a,#1e1e1e); display: flex; align-items: center; justify-content: center; }
.accessory-image img { width: 100%; height: 100%; object-fit: contain; }
.accessory-info { padding: 14px; }
.accessory-info h3 { margin: 0 0 6px; color: #fff; font-size: 15px; font-weight: 600; }
.type { color: #9ca3af; font-size: 12px; margin: 0 0 4px; }
.price { color: #fbbf24; font-weight: 700; font-size: 14px; margin: 0 0 8px; }
.meta { display: flex; gap: 6px; margin-bottom: 12px; flex-wrap: wrap; }
.rare-badge, .featured-badge, .inactive-badge { font-size: 9px; padding: 3px 6px; border-radius: 4px; font-weight: 700; text-transform: uppercase; }
.rare-badge { background: #fbbf24; color: #000; }
.featured-badge { background: #7c3aed; color: #fff; }
.inactive-badge { background: #6b7280; color: #fff; }
.actions { display: flex; gap: 8px; }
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