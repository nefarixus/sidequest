<template>
  <main class="adm-page">
    <div class="adm-wrap">
    <Modal v-model="confirmModal.show" type="confirm" :title="confirmModal.title" :message="confirmModal.message" confirm-text="Да, удалить" cancel-text="Отмена" :show-cancel="true" :close-on-overlay="false" @confirm="confirmModal.onConfirm" />
    <div v-if="!isAdmin" class="adm-forbidden"><p>Доступ запрещён.</p></div>
    <template v-else>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:8px">
        <h1 style="margin:0">Панель администратора</h1>
        <button class="adm-btn adm-btn-restore" @click="setupB2Cors" :disabled="settingUpCors" style="font-size:12px;padding:4px 12px">{{ settingUpCors ? '...' : '🔄 Настроить CORS B2' }}</button>
      </div>
      <div class="adm-tabs">
        <button v-for="tab in tabs" :key="tab.key" class="adm-tab" :class="{ 'adm-tab--active': activeTab === tab.key }" @click="switchTab(tab.key)">{{ tab.label }}</button>
      </div>
      <div v-if="activeTab === 'products'">
        <p class="adm-subtitle">Добавление товаров в каталог.</p>
        <div class="adm-form">
          <h2>Новый товар</h2>
          <form @submit.prevent="submitProduct">

            <!-- ШАГ A: Основная информация о товаре -->
            <div class="adm-section">
              <h3>📋 Шаг A: Информация о товаре</h3>
              <label for="adm-name">Название</label>
              <input id="adm-name" v-model="form.name" type="text" maxlength="255" required placeholder="Название игры">
              <label for="adm-desc">Описание</label>
              <textarea id="adm-desc" v-model="form.description" placeholder="Необязательно"></textarea>
              <label for="adm-price">Стоимость (баллы)</label>
              <input id="adm-price" v-model.number="form.price" type="number" min="0" step="1" required>
              <label for="adm-category">Категория</label>
              <select id="adm-category" v-model="form.category_id" class="adm-filter-select" style="width:100%;margin-top:4px;"><option value="">Без категории</option><option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option></select>
              <label for="adm-tags">Теги</label>
              <select id="adm-tags" v-model="form.tag_ids" multiple class="adm-filter-select" style="width:100%;margin-top:4px;min-height:80px;"><option v-for="tag in tags" :key="tag.id" :value="tag.id">{{ tag.name }}</option></select>
            </div>

            <!-- ШАГ B: Обложка -->
            <div class="adm-section">
              <h3>🖼️ Шаг B: Обложка</h3>
              <label for="adm-img">Изображение</label>
              <input id="adm-img" type="file" accept="image/*" required @change="onFileChange">
              <div v-if="previewUrl" class="adm-preview"><img :src="previewUrl" alt="Превью"></div>
            </div>

            <!-- ШАГ C: Установщик (появляется после заполнения Шага A и B) -->
            <div v-if="stepReady" class="adm-section">
              <h3>📦 Шаг C: Установщик игры</h3>
              <p style="font-size:13px;opacity:.85;margin:4px 0 8px;color:#9ca3af">
                Загрузи установщик (.exe, .zip, .rar, .7z) в облако. После загрузки ключ подставится автоматически.
              </p>
              <input type="file" accept=".exe,.zip,.rar,.7z" @change="onDownloadFileChange">
              <div v-if="!b2UploadedKey && downloadFile" style="margin-top:10px;">
                <a :href="uploadFormUrl" target="_blank" class="adm-btn adm-btn-restore" style="display:inline-block;padding:10px 24px;font-size:15px;text-decoration:none" @click="saveFormToSession">
                  📤 Загрузить установщик в облако ({{ (downloadFile.size / 1024 / 1024).toFixed(1) }} MB)
                </a>
                <p style="font-size:12px;color:#9ca3af;margin-top:4px">Нажми → выбери файл → Загрузить в B2 → Вернуться в админку</p>
              </div>
              <div v-if="b2UploadedKey" style="margin:10px 0;color:#4ade80;font-size:14px;font-weight:600">✅ Файл загружен в B2!</div>
              <div v-if="b2UploadError" style="margin:10px 0;color:#f87171;font-size:13px">❌ {{ b2UploadError }}</div>
            </div>

            <!-- Кнопка отправки -->
            <button type="submit" :disabled="submitting || !stepReady" style="margin-top:24px;">
              {{ submitting ? 'Добавление...' : '📦 Готово: Добавить в каталог' }}
            </button>
            <div v-if="submitError" style="margin-top:8px;color:#f87171;font-size:13px">❌ {{ submitError }}</div>

          </form>
        </div>
        <div class="adm-filters" style="margin-top:16px">
          <input v-model="productFilter.search" type="text" placeholder="Поиск..." class="adm-filter-input" @input="loadProducts">
          <select v-model="productFilter.status" class="adm-filter-select" @change="loadProducts"><option value="">Все</option><option value="active">Активные</option><option value="deleted">Удалённые</option></select>
          <select v-model="productFilter.sort" class="adm-filter-select" @change="loadProducts"><option value="id_desc">По умолчанию</option><option value="name_asc">А-Я</option><option value="price_asc">Цена ↑</option><option value="price_desc">Цена ↓</option></select>
        </div>
        <div class="adm-table-header"><h2>Товары</h2><span class="adm-count">{{ (products||[]).filter(p=>!p?.deleted_at).length }} активных</span></div>
        <div v-if="loadingProducts" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table"><thead><tr><th>ID</th><th>Обложка</th><th>Название</th><th>Баллы</th><th>Статус</th><th>Действия</th></tr></thead>
          <tbody><tr v-for="p in (products||[])" :key="p?.id" :class="{'adm-row-deleted':p?.deleted_at}"><td>{{ p?.id }}</td><td><img :src="imgSrc(p?.img)" class="adm-thumb" @error="onImgError"></td><td>{{ p?.name }}</td><td>{{ (p?.price||0)>0 ? formatPoints(p?.price)+' баллов' : 'Бесплатно' }}</td><td><span :class="p?.deleted_at?'adm-badge-deleted':'adm-badge-active'" class="adm-badge">{{ p?.deleted_at?'Удалён':'Активен' }}</span></td><td><button v-if="!p?.deleted_at" class="adm-btn adm-btn-danger" @click="deleteProduct(p?.id,p?.name)">Удалить</button><button v-else class="adm-btn adm-btn-restore" @click="restoreProduct(p?.id,p?.name)">Восстановить</button></td></tr></tbody>
        </table>
      </div>
    </template>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { apiGet, apiPost, apiPostForm, apiDelete } from '../utils/api'
import { imgSrc } from '../utils/images'
import { useAuth } from '../stores/auth'
import { useToast } from '../stores/toast'
import Modal from '../components/Modal.vue'

const { isAdmin } = useAuth()
const toast = useToast()
const route = useRoute()

const uploadFormUrl = 'http://rxeltyi.beget.tech/api/admin/form-upload'
const b2UploadedKey = ref<string | null>(null)
const b2UploadedName = ref<string | null>(null)
const b2UploadError = ref<string | null>(null)
const settingUpCors = ref(false)
const submitError = ref<string | null>(null)

// Шаг C становится доступен только когда заполнены основные поля
const stepReady = computed(() => {
  return form.value.name.length > 0 && imgFile.value !== null
})

// Восстанавливаем форму из sessionStorage
const saved = sessionStorage.getItem('admin_form_data')
const restoredForm = saved ? JSON.parse(saved) : null

if (route?.query?.b2_key) {
  b2UploadedKey.value = route.query.b2_key as string
  b2UploadedName.value = route.query.b2_name as string || 'installer.exe'
  window.history.replaceState({}, '', window.location.pathname)
  if (restoredForm) {
    form.value.name = restoredForm.name || ''
    form.value.description = restoredForm.description || ''
    form.value.price = restoredForm.price || 0
    form.value.category_id = restoredForm.category_id || ''
    form.value.tag_ids = restoredForm.tag_ids || []
  }
  toast.success('✅ Файл загружен в B2! Нажми "Готово: Добавить в каталог".')
}

const confirmModal = ref({ show: false, title: '', message: '', onConfirm: () => {} })
const askConfirm = (title: string, message: string, fn: () => void) => { confirmModal.value = { show: true, title, message, onConfirm: fn } }

const tabs = [
  { key: 'products', label: 'Товары' },
  { key: 'users',    label: 'Пользователи' },
  { key: 'quests',   label: 'Задания' },
  { key: 'achievements', label: 'Достижения' },
  { key: 'reviews',  label: 'Отзывы' },
  { key: 'news',     label: 'Новости' },
]
const activeTab = ref('products')
const switchTab = (tab: string) => { activeTab.value = tab }

const categories = ref<any[]>([]); const tags = ref<any[]>([])
const fetchCategories = async () => { try { const r=await apiGet('/api/categories'); if(r.ok) categories.value=await r.json() } catch {} }
const fetchTags = async () => { try { const r=await apiGet('/api/tags'); if(r.ok) tags.value=await r.json() } catch {} }

const products = ref<any[]>([]); const loadingProducts = ref(true)
const form = ref({
  name: restoredForm?.name || '',
  description: restoredForm?.description || '',
  price: restoredForm?.price || 0,
  category_id: restoredForm?.category_id || '',
  tag_ids: (restoredForm?.tag_ids || []) as number[]
})
const imgFile = ref<File|null>(null); const downloadFile = ref<File|null>(null)
const previewUrl = ref(''); const submitting = ref(false)
const productFilter = ref({ search:'', status:'', sort:'id_desc' })
const formatPoints = (p:number) => new Intl.NumberFormat('ru-RU',{maximumFractionDigits:0}).format(p||0)

const onFileChange = (e:Event) => { const i=e.target as HTMLInputElement; imgFile.value=i.files?.[0]??null; previewUrl.value=imgFile.value?URL.createObjectURL(imgFile.value):'' }
const onDownloadFileChange = (e:Event) => { const i=e.target as HTMLInputElement; downloadFile.value=i.files?.[0]??null }
const onImgError = (e:Event) => { (e.target as HTMLImageElement).style.display='none' }

function saveFormToSession() {
  sessionStorage.setItem('admin_form_data', JSON.stringify({
    name: form.value.name, description: form.value.description, price: form.value.price,
    category_id: form.value.category_id, tag_ids: form.value.tag_ids,
  }))
}

const loadProducts = async () => {
  loadingProducts.value=true; try { const f=productFilter.value; const p=new URLSearchParams(); if(f.search)p.set('search',f.search); if(f.status)p.set('status',f.status); if(f.sort)p.set('sort',f.sort); const r=await apiGet(`/api/admin/products?${p}`); if(r.ok) products.value=await r.json() } finally { loadingProducts.value=false }
}

async function setupB2Cors() {
  settingUpCors.value=true; try { const r=await apiPost('/api/admin/b2/setup-cors',{}); const d=await r.json(); if(r.ok) toast.success(d.message||'✅ CORS настроен!'); else toast.error(d.message||'Ошибка') } catch { toast.error('Ошибка сети') } finally { settingUpCors.value=false }
}

const submitProduct = async () => {
  submitError.value = null
  if (!imgFile.value) { toast.error('Выбери обложку.'); return }
  if (!form.value.name) { toast.error('Введи название.'); return }

  submitting.value = true
  try {
    const fd = new FormData()
    fd.append('name', form.value.name)
    fd.append('description', form.value.description)
    fd.append('price', String(form.value.price))
    if (form.value.category_id) fd.append('category_id', String(form.value.category_id))
    form.value.tag_ids.forEach(id => fd.append('tag_ids[]', String(id)))
    fd.append('img_file', imgFile.value!)

    if (b2UploadedKey.value) {
      fd.append('download_b2_key', b2UploadedKey.value)
      fd.append('download_name', b2UploadedName.value || downloadFile.value?.name || 'installer.exe')
      fd.append('download_b2_size', String(downloadFile.value?.size || 0))
    }

    const r = await apiPostForm('/api/admin/products', fd)
    const d = await r.json().catch(() => ({}))

    if (r.ok) {
      toast.success(d?.message || 'Товар добавлен!')
      form.value = { name:'', description:'', price:0, category_id:'', tag_ids:[] }
      imgFile.value = null; downloadFile.value = null; previewUrl.value = ''
      b2UploadedKey.value = null
      sessionStorage.removeItem('admin_form_data')
      const fi = document.getElementById('adm-img') as HTMLInputElement; if(fi) fi.value = ''
      const dl = document.getElementById('adm-download') as HTMLInputElement; if(dl) dl.value = ''
      await loadProducts()
    } else {
      const errors = d?.errors
      if (errors) { const first = Object.values(errors)[0] as string[]; submitError.value = Array.isArray(first) ? first[0] : String(first) }
      else submitError.value = d?.message || `Ошибка ${r.status}`
      toast.error(submitError.value)
    }
  } catch(e) { submitError.value = 'Ошибка: '+(e instanceof Error?e.message:String(e)); toast.error(submitError.value) }
  finally { submitting.value = false }
}

const deleteProduct = (id:number,name:string)=>{askConfirm('Удалить?','«'+name+'»',async()=>{const r=await apiDelete(`/api/admin/products/${id}`);if(r.ok){toast.info('Удалён.');await loadProducts()}})}
const restoreProduct = async (id:number,name:string)=>{const r=await apiPostForm(`/api/admin/products/${id}/restore`,new FormData());if(r.ok){toast.success('Восстановлен.');await loadProducts()}}

onMounted(()=>{if(isAdmin.value){loadProducts();fetchCategories();fetchTags()}})
</script>

<style scoped>
.adm-wrap{margin:0 auto;padding:0 0 32px;color:#fff}.adm-forbidden{text-align:center;padding:80px 0;color:#f87171}.adm-wrap h1{font-size:26px;margin:0 0 16px;font-family:var(--font-display)}.adm-subtitle{color:#9ca3af;font-size:13px;margin-bottom:20px}.adm-tabs{display:flex;gap:8px;margin-bottom:28px;flex-wrap:wrap}.adm-tab{padding:8px 22px;border-radius:999px;border:1px solid rgba(255,255,255,.14);background:rgba(255,255,255,.04);color:#9ca3af;cursor:pointer;font-size:14px;font-weight:600}.adm-tab--active{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.3)}.adm-filters{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap}.adm-filter-input{flex:1;min-width:200px;padding:8px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.14);background:rgba(0,0,0,.28);color:#e5e7eb;font-size:13px}.adm-filter-select{padding:8px 10px;border-radius:10px;border:1px solid rgba(255,255,255,.14);background:rgba(0,0,0,.28);color:#e5e7eb;font-size:13px;cursor:pointer}.adm-form{background:rgba(20,20,20,.72);padding:12px 26px 26px;border-radius:18px;margin-bottom:24px;border:1px solid rgba(55,65,81,.9);box-shadow:0 28px 60px rgba(15,23,42,.9)}.adm-form h2{margin:0 0 14px;font-size:18px;font-family:var(--font-display);font-weight:700}.adm-section{margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid rgba(255,255,255,.08)}.adm-section h3{color:#9ca3af;font-size:15px;margin:0 0 12px}.adm-form label{display:block;margin-top:14px;color:#9ca3af;font-size:13px}.adm-form input[type="text"],.adm-form input[type="number"],.adm-form textarea{width:100%;box-sizing:border-box;margin-top:4px;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.16);background:rgba(0,0,0,.28);color:#e5e7eb;font-family:inherit;font-size:14px}.adm-form input[type="file"]{display:block;margin-top:6px;color:#9ca3af;font-size:13px}.adm-form textarea{min-height:90px;resize:vertical}.adm-preview{margin-top:12px;border-radius:10px;overflow:hidden;max-width:280px}.adm-preview img{width:100%;max-height:160px;object-fit:cover}.adm-form button[type="submit"]{padding:12px 26px;border-radius:999px;border:none;background:#2a2a2a;color:#fff;cursor:pointer;font-size:15px;font-weight:600}.adm-form button[type="submit"]:disabled{opacity:.6;cursor:not-allowed}.adm-table-header{display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin-bottom:10px}.adm-table-header h2{font-size:18px;font-family:var(--font-display);font-weight:700;margin:0}.adm-count{font-size:13px;color:#9ca3af}.adm-loading{text-align:center;color:#9ca3af;padding:32px 0}table.adm-table{width:100%;border-collapse:collapse;font-size:14px;border-radius:14px;overflow:hidden;border:1px solid rgba(255,255,255,.1);background:rgba(20,20,20,.72)}table.adm-table thead{background:rgba(0,0,0,.22)}table.adm-table th,table.adm-table td{padding:10px 12px;text-align:left;vertical-align:middle}table.adm-table th{color:#9ca3af;font-weight:500;border-bottom:1px solid rgba(255,255,255,.08);font-size:13px}table.adm-table tbody tr{border-top:1px solid rgba(255,255,255,.06)}table.adm-table tbody tr:nth-child(odd){background:rgba(0,0,0,.12)}table.adm-table tbody tr:nth-child(even){background:rgba(0,0,0,.2)}.adm-row-deleted td{opacity:.45}.adm-thumb{width:56px;height:36px;object-fit:cover;border-radius:6px;background:#1a1a1a}.adm-badge{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600}.adm-badge-active{background:rgba(34,197,94,.12);color:#4ade80;border:1px solid rgba(34,197,94,.25)}.adm-badge-deleted{background:rgba(239,68,68,.12);color:#f87171;border:1px solid rgba(239,68,68,.25)}.adm-btn{padding:5px 14px;border-radius:999px;border:none;font-size:13px;font-weight:600;cursor:pointer}.adm-btn:disabled{opacity:.5;cursor:not-allowed}.adm-btn-danger{background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.3)}.adm-btn-restore{background:rgba(34,197,94,.12);color:#4ade80;border:1px solid rgba(34,197,94,.25)}
</style>