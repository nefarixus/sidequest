<template>
  <div class="admin-accessories">
    <h1>Управление аксессуарами</h1>
    
    <div class="admin-tabs">
      <button :class="['tab', { active: activeTab === 'list' }]" @click="activeTab = 'list'">Список</button>
      <button :class="['tab', { active: activeTab === 'add' }]" @click="activeTab = 'add'">Добавить</button>
    </div>

    <!-- Список аксессуаров -->
    <div v-if="activeTab === 'list'" class="accessory-list">
      <div v-if="loading" class="loading">Загрузка...</div>
      <div v-else-if="accessories.length === 0" class="empty">Нет аксессуаров</div>
      <div v-else class="accessories-grid">
        <div v-for="acc in accessories" :key="acc.id" class="accessory-card">
          <div class="accessory-image">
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
    </div>

    <!-- Форма добавления/редактирования -->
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

      <!-- Медиа-аплоадер — только для типов, где нужна картинка -->
      <div v-if="form.type !== 'title'" class="form-group media-uploader-group">
        <label>Медиа файл (картинка/анимация)</label>
        
        <div class="media-uploader" :class="{ 'has-file': mediaFile }">
          <input
            ref="mediaInput"
            type="file"
            accept="image/png,image/jpeg,image/gif,.png,.jpg,.jpeg,.gif,.mp4,.webm"
            @change="onMediaSelect"
            hidden
          />
          
          <div v-if="mediaPreview" class="media-preview">
            <img v-if="mediaType === 'image'" :src="mediaPreview" alt="Preview" />
            <video v-else-if="mediaType === 'video'" :src="mediaPreview" controls muted loop class="video-preview"></video>
            <div v-else class="no-preview">Нет предпросмотра</div>
            
            <button type="button" @click.stop="removeMedia" class="remove-media-btn" title="Удалить файл">
              &#10005;
            </button>
          </div>
          
          <div v-else class="media-upload-placeholder" @click="$refs.mediaInput.click()">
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
        <div class="form-group checkbox">
          <label>
            <input v-model="form.is_rare" type="checkbox" />
            Редкий
          </label>
        </div>
        
        <div class="form-group checkbox">
          <label>
            <input v-model="form.is_featured" type="checkbox" />
            Избранный
          </label>
        </div>
        
        <div class="form-group checkbox">
          <label>
            <input v-model="form.is_active" type="checkbox" />
            Активен
          </label>
        </div>
      </div>

      <div class="form-group">
        <label>Порядок отображения</label>
        <input v-model.number="form.sort_order" type="number" min="0" />
      </div>

      <div class="form-actions">
        <button @click="submitForm" :disabled="saving" class="save-btn">
          {{ saving ? 'Сохранение...' : (editingId ? 'Обновить' : 'Создать') }}
        </button>
        <button v-if="editingId" @click="cancelEdit" class="cancel-btn">Отмена</button>
      </div>

      <p v-if="message" :class="['message', { success: ok, error: !ok }]">{{ message }}</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import { apiGet, apiDelete } from '../utils/api';
import { useToast } from '../stores/toast';
import { imgSrc } from '../utils/images';
import { useAuth } from '../stores/auth';
import { getBearerToken } from '../utils/authToken';

const toast = useToast();
const activeTab = ref('list');
const loading = ref(false);
const accessories = ref<any[]>([]);
const saving = ref(false);
const message = ref('');
const ok = ref(false);
const editingId = ref<number | null>(null);

const saveBtn = ref<HTMLButtonElement | null>(null);
const mediaInput = ref<HTMLInputElement | null>(null);
const mediaFile = ref<File | null>(null);
const mediaPreview = ref<string | null>(null);
const mediaType = ref<'image' | 'video' | null>(null);
const mediaError = ref<string | null>(null);

const form = reactive({
  name: '',
  type: 'frame',
  description: '',
  price: 0,
  image_url: '',
  is_rare: false,
  is_featured: false,
  is_active: true,
  sort_order: 0,
});

const getTypeLabel = (type: string) => {
  const labels: Record<string, string> = {
    frame: 'Рамка',
    title: 'Звание',
    avatar_overlay: 'Оверлей',
    icon: 'Иконка',
    effect: 'Эффект',
  };
  return labels[type] || type;
};

const getAccessoryImage = (acc: any) => {
  // Для званий (title) картинка не нужна
  if (acc.type === 'title') return '';
  if (acc.image_url) {
    return imgSrc(acc.image_url);
  }
  const colors: Record<string, string> = {
    frame: '4f46e5',
    title: '7c3aed',
    avatar_overlay: '059669',
    icon: 'd97706',
    effect: 'ec4899',
  };
  const color = colors[acc.type] || '6b7280';
  const text = (acc.name || 'ACC').slice(0, 2).toUpperCase();
  return `data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300' background='%231e1e1e'%3E%3Crect width='100%25' height='100%25' fill='%23${color}' opacity='0.2'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' font-family='Arial' font-size='64' font-weight='bold' fill='%23${color}'%3E${text}%3C/text%3E%3C/svg%3E`;
};

// ... rest of the component
</script>