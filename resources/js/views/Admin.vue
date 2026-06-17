<template>
  <main class="adm-page">
    <div class="adm-wrap">
    <div v-if="!isAdmin" class="adm-forbidden"><p>Доступ запрещён. Эта страница только для администраторов.</p></div>
    <template v-else>
      <h1 style="margin:0 0 8px">Панель администратора</h1>
      <div class="adm-tabs">
        <button v-for="tab in tabs" :key="tab.key" class="adm-tab" :class="{ 'adm-tab--active': activeTab === tab.key }" @click="switchTab(tab.key)">{{ tab.label }}</button>
      </div>

      <!-- ============= ТОВАРЫ ============= -->
      <div v-if="activeTab === 'products'">
        <p class="adm-subtitle">Добавление товаров в каталог.</p>
        <div class="adm-form">
          <h2>{{ updateProductId ? 'Обновление товара #' + updateProductId : 'Новый товар' }}</h2>
          <form @submit.prevent="submitProduct">
            <!-- Поля только для нового товара -->
            <template v-if="!updateProductId">
              <label>Название</label><input v-model="form.name" type="text" maxlength="255" required placeholder="Название игры">
              <label>Стоимость (баллы)</label><input v-model.number="form.price" type="number" min="0" step="1" required>
              <label>Категория</label><select v-model="form.category_id" class="adm-filter-select" style="width:100%;margin-top:4px;"><option value="">Без категории</option><option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option></select>
              <label>Теги</label><select v-model="form.tag_ids" multiple class="adm-filter-select" style="width:100%;margin-top:4px;min-height:80px;"><option v-for="tag in tags" :key="tag.id" :value="tag.id">{{ tag.name }}</option></select>
            </template>
            
            <!-- Общие поля для нового и обновляемого товара -->
            <label>Обложка (изображение)</label>
            <div class="media-uploader" :class="{ 'has-file': imgFile || currentProductImg }" style="border:2px dashed rgba(255,255,255,.2);border-radius:12px;background:rgba(0,0,0,.2);cursor:pointer;margin-top:4px">
              <input ref="productMediaInputRef" type="file" accept="image/png,image/jpeg,image/gif,.png,.jpg,.jpeg,.gif" @change="onFileChange" :required="!updateProductId && !currentProductImg" hidden />
              <div v-if="previewUrl || (updateProductId && currentProductImg && !imgFile)" class="media-preview" style="position:relative;width:100%;height:200px;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.3);border-radius:8px;overflow:hidden">
                <img :src="previewUrl || imgSrc(currentProductImg)" alt="Preview" style="max-width:100%;max-height:100%;object-fit:contain" />
                <button type="button" @click.stop="removeProductMedia" class="remove-media-btn" style="position:absolute;top:8px;right:8px;width:32px;height:32px;border-radius:50%;background:rgba(220,38,38,.9);color:#fff;border:none;font-size:18px;cursor:pointer" title="Удалить файл">&#10005;</button>
              </div>
              <div v-else class="media-upload-placeholder" @click="productMediaInputRef?.click()" style="padding:40px 20px;display:flex;align-items:center;gap:20px;text-align:center">
                <div class="upload-icon" style="font-size:48px;color:#7c3aed;opacity:.6">&#8681;</div>
                <div class="upload-text">
                  <span class="upload-title" style="display:block;font-size:15px;font-weight:600;color:#d1d5db;margin-bottom:4px">Нажмите или перетащите файл</span>
                  <span class="upload-desc" style="display:block;font-size:12px;color:#9ca3af">PNG, JPG, GIF (до 5 МБ)</span>
                </div>
              </div>
            </div>
            <label>Описание</label><textarea v-model="form.description" placeholder="Необязательно"></textarea>
            <label>Установщик (exe, zip, rar, 7z)</label>
            <button type="button" @click="openUploadPopup" :disabled="!!downloadFileKey || isUploadingFile" style="display:inline-block;padding:10px 24px;font-size:15px;background:rgba(34,197,94,.12);color:#4ade80;border:1px solid rgba(34,197,94,.25);border-radius:999px;font-weight:600;cursor:pointer;opacity:isUploadingFile ? .6 : 1">
              {{ isUploadingFile ? 'Загрузка...' : (downloadFileKey ? 'Установщик загружен' : 'Загрузить установщик') }}
            </button>
            <button v-if="isUploadingFile" type="button" @click="isUploadingFile = false" style="display:inline-block;padding:10px 24px;font-size:15px;background:rgba(239,68,68,.12);color:#f87171;border:1px solid rgba(239,68,68,.25);border-radius:999px;font-weight:600;cursor:pointer;margin-left:8px">
              Отменить
            </button>
            <div v-if="isUploadingFile && uploadProgress === 0" style="margin-top:8px;display:flex;align-items:center;gap:8px;color:#9ca3af;font-size:13px">
              <svg class="adm-spinner" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-opacity=".3"/><path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
              Подготовка к загрузке...
            </div>
            <div v-if="isUploadingFile && uploadProgress > 0" style="margin-top:12px">
              <div style="display:flex;justify-content:space-between;margin-bottom:6px;font-size:13px;color:#9ca3af">
                <span>Загрузка установщика...</span>
                <span style="color:#4ade80;font-weight:600">{{ uploadProgress }}%</span>
              </div>
              <div style="width:100%;height:6px;background:rgba(0,0,0,.28);border-radius:4px;overflow:hidden">
                <div style="height:100%;background:linear-gradient(90deg, #4ade80 0%, #22c55e 100%);border-radius:4px;transition:width 0.3s ease" :style="{width: uploadProgress + '%'}"></div>
              </div>
            </div>
            <div v-else-if="downloadFileKey" style="margin-top:8px;font-size:13px;color:#4ade80">Готово: {{ downloadFileName }}</div>
            <div v-if="currentDownloadName" style="margin-top:8px;font-size:13px;color:#9ca3af">Текущий установщик: {{ currentDownloadName }}</div>
            <button type="submit" :disabled="submitting || (!updateProductId && !downloadFileKey)" style="margin-top:16px">{{ submitting ? (updateProductId ? 'Обновление...' : 'Добавление...') : (updateProductId ? 'Обновить товар' : 'Добавить в каталог') }}</button>
            <button v-if="updateProductId" type="button" @click="cancelUpdate" style="margin-top:16px;margin-left:10px;background:transparent;border:1px solid rgba(255,255,255,.2);color:#9ca3af;padding:10px 24px;border-radius:999px;cursor:pointer">Отмена</button>
            <div v-if="submitError" style="margin-top:8px;color:#f87171;font-size:13px">{{ submitError }}</div>
          </form>
        </div>
        <div class="adm-filters">
          <input v-model="productFilter.search" type="text" placeholder="Поиск..." class="adm-filter-input" @input="loadProducts">
          <select v-model="productFilter.status" class="adm-filter-select" @change="loadProducts"><option value="">Все</option><option value="active">Активные</option><option value="deleted">Удалённые</option></select>
          <select v-model="productFilter.sort" class="adm-filter-select" @change="loadProducts"><option value="id_desc">По умолчанию</option><option value="name_asc">А-Я</option><option value="price_asc">Цена ↑</option><option value="price_desc">Цена ↓</option></select>
        </div>
        <div class="adm-table-header"><h2>Товары</h2><span class="adm-count">{{ (products||[]).filter(p=>!p?.deleted_at).length }} активных · {{ (products||[]).filter(p=>p?.deleted_at).length }} удалённых</span></div>
        <div v-if="loadingProducts" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table"><thead><tr><th>ID</th><th>Обложка</th><th>Название</th><th>Баллы</th><th>Статус</th><th>Действия</th></tr></thead>
          <tbody><tr v-for="p in (products||[])" :key="p?.id" :class="{'adm-row-deleted':p?.deleted_at}"><td>{{ p?.id }}</td><td><img :src="imgSrc(p?.img)" class="adm-thumb" @error="onImgError"></td><td>{{ p?.name }}</td><td>{{ (p?.price||0)>0 ? formatPoints(p?.price)+' баллов' : 'Бесплатно' }}</td><td><span :class="p?.deleted_at?'adm-badge-deleted':'adm-badge-active'" class="adm-badge">{{ p?.deleted_at?'Удалён':'Активен' }}</span></td><td>
                <button v-if="!p.deleted_at" class="adm-btn adm-btn-danger" @click="deleteProduct(p.id, p.name)" :disabled="actionId === p.id" style="margin-right:8px">
                  {{ actionId === p.id ? 'Удаление...' : 'Удалить' }}
                </button>
                <button v-if="!p.deleted_at" class="adm-btn adm-btn-success" @click="openUpdateProduct(p)" :disabled="actionId === p.id">
                  {{ actionId === p.id ? 'Обновление...' : 'Обновить' }}
                </button>
                <button v-else class="adm-btn adm-btn-restore" @click="restoreProduct(p.id, p.name)" :disabled="actionId === p.id">
                  {{ actionId === p.id ? 'Восстановление...' : 'Восстановить' }}
                </button>
              </td></tr></tbody>
        </table>
        <!-- Пагинация товаров -->
        <div v-if="productPagination.last_page > 1" style="margin-top:20px;display:flex;align-items:center;justify-content:center;gap:8px">
          <button @click="goToPage(productPagination.current_page - 1)" :disabled="productPagination.current_page <= 1" 
            style="padding:8px 16px;border-radius:8px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.05);color:#fff;cursor:pointer;opacity:productPagination.current_page <= 1 ? .5 : 1">
            ← Назад
          </button>
          <span style="color:#9ca3af;font-size:14px">
            Стр. {{ productPagination.current_page }} из {{ productPagination.last_page }} (всего: {{ productPagination.total }})
          </span>
          <button @click="goToPage(productPagination.current_page + 1)" :disabled="productPagination.current_page >= productPagination.last_page"
            style="padding:8px 16px;border-radius:8px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.05);color:#fff;cursor:pointer;opacity:productPagination.current_page >= productPagination.last_page ? .5 : 1">
            Вперёд →
          </button>
        </div>
      </div>

      <!-- ============= ПОЛЬЗОВАТЕЛИ ============= -->
      <div v-if="activeTab === 'users'">
        <p class="adm-subtitle">Управление пользователями.</p>
        <div class="adm-filters">
          <input v-model="userFilter.search" type="text" placeholder="Поиск..." class="adm-filter-input" @input="loadUsers">
          <select v-model="userFilter.role" class="adm-filter-select" @change="loadUsers"><option value="">Все</option><option value="user">Пользователь</option><option value="admin">Админ</option></select>
          <select v-model="userFilter.sort" class="adm-filter-select" @change="loadUsers"><option value="id_desc">По умолчанию</option><option value="login_asc">А-Я</option><option value="login_desc">Я-А</option></select>
        </div>
        <div v-if="loadingUsers" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table"><thead><tr><th>ID</th><th>Логин</th><th>Email</th><th>Роль</th><th>В библиотеке</th><th>Действия</th></tr></thead>
          <tbody><tr v-for="u in (users||[])" :key="u?.id"><td>{{ u?.id }}</td><td><strong>{{ u?.login }}</strong></td><td class="adm-filename">{{ u?.email }}</td><td><select class="adm-role-select" :value="u?.role" @change="changeUserRole(u?.id,u?.login,($event.target as HTMLSelectElement)?.value)"><option value="user">user</option><option value="admin">admin</option></select></td><td>{{ u?.library_count||0 }}</td><td>
                <button class="adm-btn adm-btn-danger" @click="deleteUser(u.id, u.login)" :disabled="actionUserId === u.id">
                  {{ actionUserId === u.id ? 'Удаление...' : 'Удалить' }}
                </button>
              </td>
          </tr></tbody>
        </table>
      </div>

      <!-- ============= ЗАДАНИЯ ============= -->
      <div v-if="activeTab === 'quests'">
        <p class="adm-subtitle">Ежедневные задания.</p>
        <div class="adm-form"><h2>Новое задание</h2><form @submit.prevent="submitQuest">
          <label>Код метрики</label><select v-model="questForm.code" class="adm-filter-select" style="width:100%;margin-top:4px;" required>
            <option value="" disabled>Выберите метрику</option>
            <option v-for="m in gamificationMetricsWithLabels" :key="m.value" :value="m.value">{{ m.label }} ({{ m.value }})</option>
          </select>
          <label>Название</label><input v-model="questForm.title" type="text" required>
          <label>Описание</label><input v-model="questForm.description" type="text" required>
          <label>Метрика</label><select v-model="questForm.metric" class="adm-filter-select" style="width:100%;margin-top:4px;" required>
            <option v-for="m in gamificationMetricsWithLabels" :key="m.value" :value="m.value">{{ m.label }} ({{ m.value }})</option>
          </select>
          <label>Цель</label><input v-model.number="questForm.target" type="number" min="1" required>
          <label>Награда</label><input v-model.number="questForm.reward_points" type="number" min="0" required>
          <button type="submit" :disabled="questSubmitting">{{ questSubmitting?'...':'Создать' }}</button></form></div>
        <div v-if="loadingQuests" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table"><thead><tr><th>ID</th><th>Код</th><th>Название</th><th>Метрика</th><th>Цель</th><th>Баллы</th><th></th></tr></thead>
          <tbody><tr v-for="q in (dailyQuests||[])" :key="q?.id"><td>{{ q.id }}</td><td class="adm-filename">{{ q.code }}</td><td>{{ q.title }}</td><td>{{ q.metric }}</td><td>{{ q.target }}</td><td>{{ q.reward_points }}</td><td><button class="adm-btn adm-btn-danger" @click="deleteQuest(q.id)" :disabled="questDeleteId === q.id">{{ questDeleteId === q.id ? 'Удаление...' : 'Удал.' }}</button></td></tr></tbody>
        </table>
      </div>

      <!-- ============= ДОСТИЖЕНИЯ ============= -->
      <div v-if="activeTab === 'achievements'">
        <p class="adm-subtitle">Достижения.</p>
        <div class="adm-form"><h2>Новое достижение</h2><form @submit.prevent="submitAchievement">
          <label>Код метрики</label><select v-model="achievementForm.code" class="adm-filter-select" style="width:100%;margin-top:4px;" required>
            <option value="" disabled>Выберите метрику</option>
            <option v-for="m in gamificationMetricsWithLabels" :key="m.value" :value="m.value">{{ m.label }} ({{ m.value }})</option>
          </select>
          <label>Название</label><input v-model="achievementForm.title" type="text" required>
          <label>Описание</label><input v-model="achievementForm.description" type="text" required>
          <label>Метрика</label><select v-model="achievementForm.metric" class="adm-filter-select" style="width:100%;margin-top:4px;" required>
            <option v-for="m in gamificationMetricsWithLabels" :key="m.value" :value="m.value">{{ m.label }} ({{ m.value }})</option>
          </select>
          <label>Цель</label><input v-model.number="achievementForm.target" type="number" min="1" required>
          <label>Награда</label><input v-model.number="achievementForm.reward_points" type="number" min="0" required>
          <label>Бонусная игра (ID)</label><input v-model.number="achievementForm.reward_product_id" type="number" min="0" placeholder="0 = без игры">
          <button type="submit" :disabled="achievementSubmitting">{{ achievementSubmitting?'...':'Создать' }}</button></form></div>
        <div v-if="loadingAchievements" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table"><thead><tr><th>ID</th><th>Код</th><th>Название</th><th>Метрика</th><th>Цель</th><th>Баллы</th><th></th></tr></thead>
          <tbody><tr v-for="a in (achievementsAdmin||[])" :key="a?.id"><td>{{ a.id }}</td><td class="adm-filename">{{ a.code }}</td><td>{{ a.title }}</td><td>{{ a.metric }}</td><td>{{ a.target }}</td><td>{{ a.reward_points }}</td><td><button class="adm-btn adm-btn-danger" @click="deleteAchievement(a.id)" :disabled="achievementDeleteId === a.id">{{ achievementDeleteId === a.id ? 'Удаление...' : 'Удал.' }}</button></td></tr></tbody>
        </table>
      </div>

      <!-- ============= ОТЗЫВЫ ============= -->
      <div v-if="activeTab === 'reviews'">
        <p class="adm-subtitle">Модерация отзывов.</p>
        <div class="adm-filters">
          <input v-model="reviewFilter.search" type="text" placeholder="Поиск..." class="adm-filter-input" @input="loadReviews">
          <select v-model="reviewFilter.status" class="adm-filter-select" @change="loadReviews"><option value="">Все</option><option value="pending">На модерации</option><option value="approved">Одобрены</option><option value="rejected">Отклонены</option></select>
          <select v-model="reviewFilter.rating" class="adm-filter-select" @change="loadReviews"><option value="">Любой</option><option value="5">5★</option><option value="4">4★</option><option value="3">3★</option><option value="2">2★</option><option value="1">1★</option></select>
        </div>
        <div v-if="loadingReviews" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table"><thead><tr><th>ID</th><th>Товар</th><th>Автор</th><th>Оценка</th><th>Текст</th><th>Статус</th><th>Действия</th></tr></thead>
          <tbody><tr v-for="r in (reviews||[])" :key="r?.id"><td>{{ r?.id }}</td><td class="adm-filename">{{ r?.product_name }}</td><td>{{ r?.user_login }}</td><td>{{ '★'.repeat(r?.rating||0) }}</td><td class="adm-review-body">{{ excerpt(r?.body||'') }}</td><td><select class="adm-role-select" :value="r?.status" @change="changeReviewStatus(r?.id,($event.target as HTMLSelectElement)?.value)"><option value="pending">pending</option><option value="approved">approved</option><option value="rejected">rejected</option></select></td><td>
                <button class="adm-btn adm-btn-danger" @click="deleteReview(r.id)" :disabled="deletingReview === r.id">
                  {{ deletingReview === r.id ? 'Удаление...' : 'Удалить' }}
                </button>
              </td></tr></tbody>
        </table>
      </div>

      <!-- ============= НОВОСТИ ============= -->
      <div v-if="activeTab === 'news'">
        <p class="adm-subtitle">Создание и управление новостями.</p>
        <div class="adm-form"><h2>{{ updateNewsId ? 'Обновление новости #' + updateNewsId : 'Новая новость' }}</h2>
          <form @submit.prevent="updateNewsId ? submitUpdateNews() : submitNews()">
            <label>Заголовок</label><input v-model="newsForm.title" type="text" maxlength="255" required placeholder="Заголовок новости">
            <label>Текст</label><textarea v-model="newsForm.body" required placeholder="Содержание..." style="min-height:160px"></textarea>
            <label>Обложка</label>
            <div class="media-uploader" :class="{ 'has-file': newsImgFile }" style="border:2px dashed rgba(255,255,255,.2);border-radius:12px;background:rgba(0,0,0,.2);cursor:pointer;margin-top:4px">
              <input ref="newsMediaInputRef" type="file" accept="image/png,image/jpeg,image/gif,.png,.jpg,.jpeg,.gif" @change="onNewsFileChange" hidden />
              <div v-if="newsPreviewUrl" class="media-preview" style="position:relative;width:100%;height:200px;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.3);border-radius:8px;overflow:hidden">
                <img :src="newsPreviewUrl" alt="Preview" style="max-width:100%;max-height:100%;object-fit:contain" />
                <button type="button" @click.stop="removeNewsMedia" class="remove-media-btn" style="position:absolute;top:8px;right:8px;width:32px;height:32px;border-radius:50%;background:rgba(220,38,38,.9);color:#fff;border:none;font-size:18px;cursor:pointer" title="Удалить файл">&#10005;</button>
              </div>
              <div v-else class="media-upload-placeholder" @click="newsMediaInputRef?.click()" style="padding:40px 20px;display:flex;align-items:center;gap:20px;text-align:center">
                <div class="upload-icon" style="font-size:48px;color:#7c3aed;opacity:.6">&#8681;</div>
                <div class="upload-text">
                  <span class="upload-title" style="display:block;font-size:15px;font-weight:600;color:#d1d5db;margin-bottom:4px">Нажмите или перетащите файл</span>
                  <span class="upload-desc" style="display:block;font-size:12px;color:#9ca3af">PNG, JPG, GIF (до 5 МБ)</span>
                </div>
              </div>
            </div>
            <label style="flex-direction:row;align-items:center;gap:10px;margin-top:16px;cursor:pointer"><input type="checkbox" v-model="newsForm.is_published" style="width:16px;height:16px;"><span>Опубликовать сразу</span></label>
            <button type="submit" :disabled="newsSubmitting">{{ newsSubmitting?'Сохранение...':(updateNewsId ? 'Обновить новость' : 'Сохранить новость') }}</button>
            <button v-if="updateNewsId" type="button" @click="cancelEditNews" style="margin-left:10px;background:transparent;border:1px solid rgba(255,255,255,.2);color:#9ca3af;padding:10px 24px;border-radius:999px;cursor:pointer">Отмена</button>
          </form>
        </div>
        <div class="adm-table-header"><h2>Новости</h2><span class="adm-count">{{ (newsList||[]).length }} записей</span></div>
        <div v-if="loadingNews" class="adm-loading">Загрузка...</div>
        <table v-else class="adm-table"><thead><tr><th>ID</th><th>Заголовок</th><th>Автор</th><th>Статус</th><th>Действия</th></tr></thead>
          <tbody><tr v-for="n in (newsList||[])" :key="n?.id"><td>{{ n?.id }}</td><td>{{ n?.title }}</td><td>{{ n?.author }}</td><td><span :class="n?.is_published?'adm-badge-active':'adm-badge-deleted'" class="adm-badge">{{ n?.is_published?'Опубликована':'Черновик' }}</span></td><td style="display:flex;gap:6px;flex-wrap:wrap">
                <button class="adm-btn" :class="n.is_published ? 'adm-btn-danger' : 'adm-btn-success'"
                  @click="toggleNews(n.id, n.is_published)" :disabled="actionNewsIdToggle === n.id">
                  {{ actionNewsIdToggle === n.id ? 'Обработка...' : (n.is_published ? 'Снять' : 'Опубликовать') }}
                </button>
                <button class="adm-btn adm-btn-success" @click="editNews(n)" :disabled="actionNewsIdEdit === n.id" style="margin-right:4px">
                  {{ actionNewsIdEdit === n.id ? '...' : 'Ред.' }}
                </button>
                <button class="adm-btn adm-btn-danger" @click="deleteNews(n.id, n.title)" :disabled="actionNewsIdDelete === n.id">
                  {{ actionNewsIdDelete === n.id ? 'Удаление...' : 'Удалить' }}
                </button>
              </td></tr></tbody>
        </table>
      </div>

      <!-- ============= АКСЕССУАРЫ ============= -->
      <div v-if="activeTab === 'accessories'">
        <p class="adm-subtitle">Управление аксессуарами.</p>
        <div style="text-align:center;padding:40px 20px">
          <p style="color:#9ca3af;margin-bottom:20px">Для управления аксессуарами перейдите на специальную страницу:</p>
          <a href="/admin/accessories" target="_blank" class="adm-btn adm-btn-success" style="display:inline-block;padding:12px 24px;font-size:15px">
            Перейти к аксессуарам
          </a>
        </div>
      </div>
    </template>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh'
import { useRoute } from 'vue-router'
import { apiGet, apiPost, apiPostForm, apiDelete, apiPut, apiPutForm, invalidateGetCache } from '../utils/api'
import { imgSrc } from '../utils/images'
import { useAuth } from '../stores/auth'
import { useToast } from '../stores/toast'
import Modal from '../components/Modal.vue'

const { isAdmin } = useAuth()
const toast = useToast()
const route = useRoute()

const submitError = ref<string | null>(null)
const confirmModal = ref({ show: false, title: '', message: '', onConfirm: () => {} })
const askConfirm = (title: string, message: string, fn: () => void) => {
  confirmModal.value.show = true
  confirmModal.value.title = title
  confirmModal.value.message = message
  confirmModal.value.onConfirm = fn
}

const downloadFileKey = ref<string | null>(null)
const downloadFileName = ref<string | null>(null)
const uploadPopup = ref<Window | null>(null)
const isUploadingFile = ref(false)
const uploadProgress = ref(0)

const openUploadPopup = () => {
  isUploadingFile.value = true
  uploadPopup.value = window.open(
    'http://jssksj8a.beget.tech/api/admin/form-upload',
    'uploadPopup',
    'width=500,height=500,top=100,left=100'
  )
  
  // Сбросить статус загрузки через 30 секунд, если popup закрыт без результата
  setTimeout(() => {
    if (uploadPopup.value && uploadPopup.value.closed) {
      isUploadingFile.value = false
    }
  }, 30000)
}

const onUploadMessage = (event: MessageEvent) => {
  // Принимаем сообщение от popup (Beget на http)
  if (event.data && event.data.progress !== undefined) {
    // Обновление прогресса
    uploadProgress.value = event.data.progress
    if (event.data.progress >= 100) {
      isUploadingFile.value = false
    }
  }
  isUploadingFile.value = false
  if (event.data && event.data.key) {
    downloadFileKey.value = event.data.key
    downloadFileName.value = event.data.name || 'installer.exe'
    uploadProgress.value = 0
    toast.success('Установщик загружен: ' + downloadFileName.value)
    if (uploadPopup.value && !uploadPopup.value.closed) {
      uploadPopup.value.close()
    }
  } else if (event.data && event.data.error) {
    toast.error('Ошибка загрузки: ' + event.data.error)
    uploadProgress.value = 0
    if (uploadPopup.value && !uploadPopup.value.closed) {
      uploadPopup.value.close()
    }
  }
}

const formatFileSize = (bytes: number) => {
  if (bytes === 0) return '0 B'
  const k = 1024
  const sizes = ['B', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

const tabs = [
  { key: 'products', label: 'Товары' },
  { key: 'users',    label: 'Пользователи' },
  { key: 'quests',   label: 'Задания' },
  { key: 'achievements', label: 'Достижения' },
  { key: 'reviews',  label: 'Отзывы' },
  { key: 'news',     label: 'Новости' },
  { key: 'accessories', label: 'Аксессуары' },
]

// Восстанавливаем последнюю активную вкладку из sessionStorage
const savedTab = sessionStorage.getItem('adminActiveTab')
const activeTab = ref(savedTab || 'products')

function switchTab(tab: string) {
  activeTab.value = tab
  sessionStorage.setItem('adminActiveTab', tab)
  if (tab === 'products' && !products.value?.length) { loadProducts(); fetchCategories(); fetchTags() }
  if (tab === 'users' && !users.value?.length) loadUsers()
  if (tab === 'quests' && !dailyQuests.value?.length) { loadDailyQuests(); loadGamificationMetricsWithLabels() }
  if (tab === 'achievements' && !achievementsAdmin.value?.length) { loadAchievementsAdmin(); loadGamificationMetricsWithLabels() }
  if (tab === 'reviews' && !reviews.value?.length) loadReviews()
  if (tab === 'news' && !newsList.value?.length) loadNews()
}

// Устаревшая двухшаговая загрузка через b2_key удалена.
// Теперь установщик загружается прямо в форме создания товара.

// ---- Categories & Tags ----
const categories = ref<any[]>([]); const tags = ref<any[]>([])
const fetchCategories = async () => { try { const r=await apiGet('/api/categories'); if(r.ok) categories.value=await r.json() } catch {} }
const fetchTags = async () => { try { const r=await apiGet('/api/tags'); if(r.ok) tags.value=await r.json() } catch {} }

// ---- Products ----
const products = ref<any[]>([]); const loadingProducts = ref(true)
const productPagination = ref({ current_page: 1, last_page: 1, per_page: 20, total: 0 })
const actionId = ref<number|null>(null)  // Track currently processing item
const updateProductId = ref<number|null>(null)  // For edit mode
const currentProductImg = ref<string|null>(null)
const currentDownloadName = ref<string|null>(null)
const form = ref({ name:'', description:'', price:0, category_id:'', tag_ids:[] as number[] })
const imgFile = ref<File|null>(null); const previewUrl = ref(''); const submitting = ref(false)
const productFilter = ref({ search:'', status:'', sort:'id_desc', page: 1 })
const formatPoints = (p:number) => new Intl.NumberFormat('ru-RU',{maximumFractionDigits:0}).format(p||0)

const productMediaInputRef = ref<HTMLInputElement | null>(null)
const onFileChange = (e:Event) => { 
  const i = e.target as HTMLInputElement
  // Очищаем старый blob URL перед созданием нового
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
  }
  imgFile.value = i.files?.[0] ?? null
  previewUrl.value = imgFile.value ? URL.createObjectURL(imgFile.value) : ''
}
const removeProductMedia = () => {
  imgFile.value = null
  if (previewUrl.value) { URL.revokeObjectURL(previewUrl.value); previewUrl.value = '' }
  if (productMediaInputRef.value) productMediaInputRef.value.value = ''
}
const onImgError = (e:Event) => { (e.target as HTMLImageElement).style.display='none' }

const openUpdateProduct = async (p: any) => {
  // Загружаем полные данные продукта с категориями и тегами
  try {
    const r = await apiGet(`/api/admin/products/${p.id}`)
    if (!r.ok) {
      toast.error('Не удалось загрузить данные товара.')
      return
    }
    const data = await r.json()
    
    updateProductId.value = data.id
    currentProductImg.value = data.img || null
    currentDownloadName.value = data.download_name || null
    form.value = {
      name: data.name || '',
      description: data.description || '',
      price: data.price || 0,
      category_id: data.category_id?.toString() || '',
      tag_ids: data.tag_ids || []
    }
  } catch (e) {
    toast.error('Ошибка при загрузке данных товара: ' + (e as Error).message)
    return
  }
  
  // Clear file uploads for update
  imgFile.value = null
  previewUrl.value = ''
  downloadFileKey.value = null
  downloadFileName.value = null
  submitError.value = null
  // Scroll to form
  setTimeout(() => {
    const formEl = document.querySelector('.adm-form')
    if (formEl) formEl.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }, 100)
}

const cancelUpdate = () => {
  updateProductId.value = null
  currentProductImg.value = null
  currentDownloadName.value = null
  form.value = { name:'', description:'', price:0, category_id:'', tag_ids:[] }
  imgFile.value = null
  previewUrl.value = ''
  downloadFileKey.value = null
  downloadFileName.value = null
  submitError.value = null
}

const loadProducts = async () => {
  loadingProducts.value=true; try { 
    const f = productFilter.value
    const p = new URLSearchParams()
    if(f.search) p.set('search', f.search)
    if(f.status) p.set('status', f.status)
    if(f.sort) p.set('sort', f.sort)
    if(f.page) p.set('page', String(f.page))
    
    const r = await apiGet(`/api/admin/products?${p}`)
    if(r.ok) {
      const data = await r.json()
      products.value = data.data || []
      productPagination.value = {
        current_page: data.current_page || 1,
        last_page: data.last_page || 1,
        per_page: data.per_page || 20,
        total: data.total || 0
      }
    }
  } finally {
    loadingProducts.value=false 
  }
}

const goToPage = (page: number) => {
  if (page < 1 || page > productPagination.value.last_page) return
  productFilter.value.page = page
  loadProducts()
}

const submitProduct = async () => {
  submitError.value = null
  if (!updateProductId.value && !imgFile.value) { toast.error('Выберите обложку.'); return }
  if (!updateProductId.value && !downloadFileKey.value) { toast.error('Сначала загрузите установщик.'); return }
  submitting.value = true
  try {
    const fd = new FormData()
    // Для нового товара — все поля, для обновления — только описание и архив
    if (!updateProductId.value) {
      fd.append('name', form.value.name)
      fd.append('price', String(form.value.price))
      if (form.value.category_id) fd.append('category_id', String(form.value.category_id))
      // Теги только для нового товара
      if (form.value.tag_ids.length > 0) {
        form.value.tag_ids.forEach(id => fd.append('tag_ids[]', String(id)))
      }
      // Обложка обязательна только для нового товара
      if (imgFile.value) fd.append('img_file', imgFile.value!)
      // Описание для нового товара
      if (form.value.description) fd.append('description', form.value.description)
    } else {
      // При обновлении — описание и архив
      if (form.value.description) fd.append('description', form.value.description)
    }
    
    // Only upload new files if provided
    if (imgFile.value) fd.append('img_file', imgFile.value!)
    if (downloadFileKey.value) {
      fd.append('download_b2_key', downloadFileKey.value)
      fd.append('download_name', downloadFileName.value ?? 'installer.exe')
    }
    
    const url = updateProductId.value 
      ? `/api/admin/products/${updateProductId.value}` 
      : '/api/admin/products'
    
    const r = updateProductId.value 
      ? await apiPutForm(url, fd)
      : await apiPostForm(url, fd)
      
    const d = await r.json().catch(() => ({}))
    if (r.ok) {
      toast.success(d?.message || (updateProductId.value ? 'Товар обновлён!' : 'Товар добавлен!'))
      form.value = { name:'', description:'', price:0, category_id:'', tag_ids:[] }
      imgFile.value = null; previewUrl.value = ''
      downloadFileKey.value = null; downloadFileName.value = null
      updateProductId.value = null
      currentProductImg.value = null
      currentDownloadName.value = null
      invalidateGetCache(); await loadProducts()
    } else {
      const errors = d?.errors
      if (errors) { const first = Object.values(errors)[0] as string[]; submitError.value = Array.isArray(first)?first[0]:String(first) }
      else submitError.value = d?.message || `Ошибка ${r.status}`
      toast.error(submitError.value)
    }
  } catch(e) { submitError.value = 'Ошибка: '+(e instanceof Error?e.message:String(e)); toast.error(submitError.value) }
  finally { submitting.value = false }
}

async function deleteProduct(id:number, name:string) {
  askConfirm('Удалить?', '«'+name+'»', async()=>{
    actionId.value = id
    try {
      const r = await apiDelete(`/api/admin/products/${id}`)
      if(r.ok) {
        toast.info('Удалён.')
        await loadProducts()
        invalidateGetCache()
      } else {
        const data = await r.json().catch(() => ({}))
        toast.error(data?.message || 'Ошибка при удалении продукта')
      }
    } catch(error) {
      toast.error('Ошибка при удалении продукта')
    } finally {
      actionId.value = null
    }
  })
}

async function restoreProduct(id:number, name:string) {
  actionId.value = id
  try {
    const r = await apiPostForm(`/api/admin/products/${id}/restore`, new FormData())
    if(r.ok) {
      toast.success('Восстановлен.')
      await loadProducts()
      invalidateGetCache()
    } else {
      const data = await r.json().catch(() => ({}))
      toast.error(data?.message || 'Ошибка при восстановлении продукта')
    }
  } catch(error) {
    toast.error('Ошибка при восстановлении продукта')
  } finally {
    actionId.value = null
  }
}

// ---- Users ----
const users=ref<any[]>([]); const loadingUsers=ref(false); const userFilter=ref({search:'',role:'',sort:'id_desc'}); const actionUserId = ref<number|null>(null)
async function loadUsers(){loadingUsers.value=true;try{const f=userFilter.value;const p=new URLSearchParams();if(f.search)p.set('search',f.search);if(f.role)p.set('role',f.role);if(f.sort)p.set('sort',f.sort);const r=await apiGet(`/api/admin/users?${p}`);if(r.ok)users.value=await r.json()}finally{loadingUsers.value=false}}
async function changeUserRole(id:number,login:string,role:string){try{const fd=new FormData();fd.append('role',role);const r=await apiPostForm(`/api/admin/users/${id}/role`,fd);if(!r.ok){const d=await r.json();toast.error(d?.message||'Ошибка')}else{toast.success('Роль «'+login+'» изменена.');await loadUsers();invalidateGetCache()}}catch{toast.error('Ошибка')}}
async function deleteUser(id:number,login:string){
  askConfirm('Удалить?','«'+login+'»',async()=>{
    actionUserId.value = id
    try {
      const r=await apiDelete(`/api/admin/users/${id}`)
      if(r.ok){
        toast.info('Удалён.')
        await loadUsers()
        invalidateGetCache()
      } else {
        const data = await r.json().catch(() => ({}))
        toast.error(data?.message || 'Ошибка при удалении пользователя')
      }
    } catch(error) {
      toast.error('Ошибка при удалении пользователя')
    } finally {
      actionUserId.value = null
    }
  })
}

// ---- Gamification ----
const gamificationMetrics=ref<string[]>([]); const gamificationMetricsWithLabels=ref<any[]>([]); const dailyQuests=ref<any[]>([]); const achievementsAdmin=ref<any[]>([]); const loadingQuests=ref(false); const loadingAchievements=ref(false)
const questSubmitting=ref(false); const achievementSubmitting=ref(false)
const questForm=ref({code:'',title:'',description:'',metric:'library_today',target:1,reward_points:50,is_active:true})
const achievementForm=ref({code:'',title:'',description:'',metric:'library_count',target:1,reward_points:100,reward_product_id:null as number|null,is_active:true})
const questDeleteId=ref<number|null>(null); const achievementDeleteId=ref<number|null>(null)
const loadGamificationMetrics=async()=>{try{const r=await apiGet('/api/admin/gamification/metrics');if(r.ok)gamificationMetrics.value=await r.json()}catch{}}
const loadGamificationMetricsWithLabels=async()=>{try{const r=await apiGet('/api/admin/gamification/metrics-with-labels');if(r.ok)gamificationMetricsWithLabels.value=await r.json()}catch{}}
const loadDailyQuests=async()=>{loadingQuests.value=true;try{const r=await apiGet('/api/admin/daily-quests');if(r.ok)dailyQuests.value=await r.json()}finally{loadingQuests.value=false}}
const loadAchievementsAdmin=async()=>{loadingAchievements.value=true;try{const r=await apiGet('/api/admin/achievements');if(r.ok)achievementsAdmin.value=await r.json()}finally{loadingAchievements.value=false}}
const submitQuest=async()=>{questSubmitting.value=true;try{const p={...questForm.value};const r=await apiPost('/api/admin/daily-quests',p);const d=await r.json();if(r.ok){toast.success(d.message||'Сохранено');questForm.value={code:'',title:'',description:'',metric:'library_today',target:1,reward_points:50,is_active:true};await loadDailyQuests();invalidateGetCache()}else toast.error(d.message||'Ошибка')}catch{toast.error('Ошибка')}finally{questSubmitting.value=false}}
async function deleteQuest(id:number){
  askConfirm('Удалить задание?','',async()=>{
    questDeleteId.value = id
    try {
      const r=await apiDelete(`/api/admin/daily-quests/${id}`)
      if(r.ok){
        toast.info('Удалено')
        await loadDailyQuests()
        invalidateGetCache()
      } else {
        const data = await r.json().catch(() => ({}))
        toast.error(data?.message || 'Ошибка при удалении задания')
      }
    } catch(error) {
      toast.error('Ошибка при удалении задания')
    } finally {
      questDeleteId.value = null
    }
  })
}
const submitAchievement=async()=>{achievementSubmitting.value=true;try{const p={...achievementForm.value,reward_product_id:achievementForm.value.reward_product_id||null};const r=await apiPost('/api/admin/achievements',p);const d=await r.json();if(r.ok){toast.success(d.message||'Сохранено');achievementForm.value={code:'',title:'',description:'',metric:'library_count',target:1,reward_points:100,reward_product_id:null,is_active:true};await loadAchievementsAdmin();invalidateGetCache()}else toast.error(d.message||'Ошибка')}catch{toast.error('Ошибка')}finally{achievementSubmitting.value=false}}
async function deleteAchievement(id:number){
  askConfirm('Удалить достижение?','',async()=>{
    achievementDeleteId.value = id
    try {
      const r=await apiDelete(`/api/admin/achievements/${id}`)
      if(r.ok){
        toast.info('Удалено')
        await loadAchievementsAdmin()
        invalidateGetCache()
      } else {
        const data = await r.json().catch(() => ({}))
        toast.error(data?.message || 'Ошибка при удалении достижения')
      }
    } catch(error) {
      toast.error('Ошибка при удалении достижения')
    } finally {
      achievementDeleteId.value = null
    }
  })
}

// ---- Reviews ----
const reviews=ref<any[]>([]); const loadingReviews=ref(false); const reviewFilter=ref({search:'',status:'',rating:''})
const loadReviews=async()=>{loadingReviews.value=true;try{const f=reviewFilter.value;const p=new URLSearchParams();if(f.search)p.set('search',f.search);if(f.status)p.set('status',f.status);if(f.rating)p.set('rating',f.rating);const r=await apiGet(`/api/admin/reviews?${p}`);if(r.ok)reviews.value=await r.json()}finally{loadingReviews.value=false}}
const changeReviewStatus=async(id:number,status:string)=>{try{const fd=new FormData();fd.append('status',status);const r=await apiPostForm(`/api/admin/reviews/${id}/status`,fd);if(!r.ok){const d=await r.json();toast.error(d?.message||'Ошибка')}else{toast.success('Статус #'+id+' обновлён.');await loadReviews();invalidateGetCache()}}catch{toast.error('Ошибка')}}
const deletingReview = ref<number|null>(null)  // Track currently deleting review
async function deleteReview(id:number){
  deletingReview.value = id
  try {
    const r = await apiDelete(`/api/admin/reviews/${id}`)
    if(r.ok){
      toast.info('Удалён.')
      await loadReviews()
      invalidateGetCache()
    } else {
      const data = await r.json().catch(() => ({}))
      toast.error(data?.message || 'Ошибка при удалении отзыва')
    }
  } catch (error) {
    toast.error('Ошибка при удалении отзыва')
  } finally {
    deletingReview.value = null
  }
}
const excerpt=(s:string)=>(s||'').length>80?(s||'').slice(0,80)+'…':(s||'')

// ---- News ----
const newsList=ref<any[]>([]); const loadingNews=ref(false); const actionNewsIdToggle=ref<number|null>(null); const actionNewsIdDelete=ref<number|null>(null); const actionNewsIdEdit=ref<number|null>(null)
const newsForm=ref({title:'',body:'',is_published:false}); const newsImgFile=ref<File|null>(null); const newsPreviewUrl=ref(''); const newsSubmitting=ref(false)
const updateNewsId = ref<number|null>(null)
const newsMediaInputRef = ref<HTMLInputElement | null>(null)
const onNewsFileChange=(e:Event)=>{const i=e.target as HTMLInputElement;newsImgFile.value=i.files?.[0]??null;newsPreviewUrl.value=newsImgFile.value?URL.createObjectURL(newsImgFile.value):''}
const removeNewsMedia = () => {
  newsImgFile.value = null
  if (newsPreviewUrl.value) { URL.revokeObjectURL(newsPreviewUrl.value); newsPreviewUrl.value = '' }
  if (newsMediaInputRef.value) newsMediaInputRef.value.value = ''
}
const loadNews=async()=>{loadingNews.value=true;try{const r=await apiGet('/api/admin/news');if(r.ok)newsList.value=await r.json()}finally{loadingNews.value=false}}
const submitNews=async()=>{newsSubmitting.value=true;try{const fd=new FormData();fd.append('title',newsForm.value.title);fd.append('body',newsForm.value.body);fd.append('is_published',newsForm.value.is_published?'1':'0');if(newsImgFile.value)fd.append('img_file',newsImgFile.value);const r=await apiPostForm('/api/admin/news',fd);const d=await r.json();if(r.ok){toast.success(d?.message||'Сохранено!');newsForm.value={title:'',body:'',is_published:false};newsImgFile.value=null;newsPreviewUrl.value='';await loadNews();invalidateGetCache()}else{if(d?.errors){const first=Object.values(d.errors)[0] as string[];toast.error(Array.isArray(first)?first[0]:String(first))}else toast.error(d?.message||'Ошибка')}}catch{toast.error('Ошибка сети')}finally{newsSubmitting.value=false}}

const editNews = (n: any) => {
  updateNewsId.value = n.id
  newsForm.value = { title: n.title, body: n.body || '', is_published: n.is_published }
  newsImgFile.value = null
  if (newsPreviewUrl.value) { URL.revokeObjectURL(newsPreviewUrl.value); newsPreviewUrl.value = '' }
  // Показываем текущее изображение, если есть
  if (n.img) {
    newsPreviewUrl.value = imgSrc(n.img)
  }
}

const cancelEditNews = () => {
  updateNewsId.value = null
  newsForm.value = { title: '', body: '', is_published: false }
  newsImgFile.value = null
  if (newsPreviewUrl.value) { URL.revokeObjectURL(newsPreviewUrl.value); newsPreviewUrl.value = '' }
}

const submitUpdateNews = async () => {
  if (!updateNewsId.value) return
  newsSubmitting.value = true
  try {
    const fd = new FormData()
    fd.append('title', newsForm.value.title)
    fd.append('body', newsForm.value.body)
    fd.append('is_published', newsForm.value.is_published ? '1' : '0')
    if (newsImgFile.value) fd.append('img_file', newsImgFile.value)
    fd.append('_method', 'PUT')
    const r = await apiPostForm(`/api/admin/news/${updateNewsId.value}`, fd)
    const d = await r.json()
    if (r.ok) {
      toast.success(d?.message || 'Новость обновлена!')
      cancelEditNews()
      await loadNews()
      invalidateGetCache()
    } else {
      toast.error(d?.message || 'Ошибка при обновлении новости')
    }
  } catch { toast.error('Ошибка сети') }
  finally { newsSubmitting.value = false }
}
async function toggleNews(id:number){
  actionNewsIdToggle.value = id
  try {
    const r=await apiPostForm(`/api/admin/news/${id}/toggle`,new FormData())
    if(r.ok){
      await loadNews()
      invalidateGetCache()
    } else {
      const data = await r.json().catch(() => ({}))
      toast.error(data?.message || 'Ошибка при переключении новости')
    }
  } catch(error) {
    toast.error('Ошибка при переключении новости')
  } finally {
    actionNewsIdToggle.value = null
  }
}
async function deleteNews(id:number,title:string){
  askConfirm('Удалить?','«'+title+'»',async()=>{
    actionNewsIdDelete.value = id
    try {
      const r=await apiDelete(`/api/admin/news/${id}`)
      if(r.ok){
        toast.info('Удалена.')
        await loadNews()
        invalidateGetCache()
      } else {
        const data = await r.json().catch(() => ({}))
        toast.error(data?.message || 'Ошибка при удалении новости')
      }
    } catch(error) {
      toast.error('Ошибка при удалении новости')
    } finally {
      actionNewsIdDelete.value = null
    }
  })
}

const refreshActiveAdminTab = () => {
  if (!isAdmin.value || submitting.value || isUploadingFile.value) return;
  const tab = activeTab.value;
  if (tab === 'products') { loadProducts(); fetchCategories(); fetchTags(); }
  else if (tab === 'users') { loadUsers(); }
  else if (tab === 'quests') { loadDailyQuests(); loadGamificationMetricsWithLabels(); }
  else if (tab === 'achievements') { loadAchievementsAdmin(); loadGamificationMetricsWithLabels(); }
  else if (tab === 'reviews') { loadReviews(); }
  else if (tab === 'news') { loadNews(); }
};

onMounted(()=>{
  window.addEventListener('message', onUploadMessage)
  if(!isAdmin.value) return;
  refreshActiveAdminTab();
});

useAutoRefresh(refreshActiveAdminTab, {
  ...RefreshPresets.admin,
  enabled: () => isAdmin.value && !submitting.value && !isUploadingFile.value,
});

onUnmounted(() => {
  // Очищаем blob URL при размонтировании
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = ''
  }
  if (newsPreviewUrl.value) {
    URL.revokeObjectURL(newsPreviewUrl.value)
    newsPreviewUrl.value = ''
  }
})
</script>

<style scoped>
.adm-wrap{margin:0 auto;padding:0 0 32px;color:#fff}.adm-forbidden{text-align:center;padding:80px 0;color:#f87171}.adm-wrap h1{font-size:26px;font-family:var(--font-display)}.adm-subtitle{color:#9ca3af;font-size:13px;margin-bottom:20px}.adm-tabs{display:flex;gap:8px;margin-bottom:28px;flex-wrap:wrap}.adm-tab{padding:8px 22px;border-radius:999px;border:1px solid rgba(255,255,255,.14);background:rgba(255,255,255,.04);color:#9ca3af;cursor:pointer;font-size:14px;font-weight:600}.adm-tab--active{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.3)}.adm-filters{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap}.adm-filter-input{flex:1;min-width:200px;padding:8px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.14);background:rgba(0,0,0,.28);color:#e5e7eb;font-size:13px}.adm-filter-select{padding:8px 10px;border-radius:10px;border:1px solid rgba(255,255,255,.14);background:rgba(0,0,0,.45);color:#f9fafb;font-size:13px;cursor:pointer}.adm-form{background:rgba(20,20,20,.72);padding:24px 26px 26px;border-radius:18px;margin-bottom:24px;border:1px solid rgba(55,65,81,.9);box-shadow:0 28px 60px rgba(15,23,42,.9)}.adm-form h2{margin:0 0 20px;font-size:18px;font-family:var(--font-display);font-weight:700}.adm-section{margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,.08)}.adm-section h3{color:#9ca3af;font-size:15px;margin:0 0 12px}.adm-form label{display:block;margin-top:14px;color:#9ca3af;font-size:13px}.adm-form input[type="text"],.adm-form input[type="number"],.adm-form textarea{width:100%;box-sizing:border-box;margin-top:4px;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.16);background:rgba(0,0,0,.28);color:#e5e7eb;font-size:14px}.adm-form input[type="file"]{display:block;margin-top:6px;color:#9ca3af;font-size:13px}.adm-form textarea{min-height:90px;resize:vertical}.adm-preview{margin-top:12px;border-radius:10px;overflow:hidden;max-width:280px}.adm-preview img{width:100%;max-height:160px;object-fit:cover}.adm-form button[type="submit"]{padding:12px 26px;border-radius:999px;border:none;background:#2a2a2a;color:#fff;cursor:pointer;font-size:15px;font-weight:600}.adm-form button[type="submit"]:disabled{opacity:.6;cursor:not-allowed}.adm-loading{text-align:center;color:#9ca3af;padding:32px 0}table.adm-table{width:100%;border-collapse:collapse;font-size:14px;border-radius:14px;overflow:hidden;border:1px solid rgba(255,255,255,.1);background:rgba(20,20,20,.72)}table.adm-table thead{background:rgba(0,0,0,.22)}table.adm-table th,table.adm-table td{padding:10px 12px;text-align:left;vertical-align:middle}table.adm-table th{color:#9ca3af;font-weight:500;border-bottom:1px solid rgba(255,255,255,.08);font-size:13px}table.adm-table tbody tr{border-top:1px solid rgba(255,255,255,.06)}table.adm-table tbody tr:nth-child(odd){background:rgba(0,0,0,.12)}table.adm-table tbody tr:nth-child(even){background:rgba(0,0,0,.2)}.adm-row-deleted td{opacity:.45}.adm-thumb{width:56px;height:36px;object-fit:cover;border-radius:6px;background:#1a1a1a}.adm-filename{font-size:12px;color:#6b7280;max-width:200px;word-break:break-all}.adm-review-body{font-size:13px;color:#9ca3af;max-width:240px}.adm-badge{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600}.adm-badge-active{background:rgba(34,197,94,.12);color:#4ade80;border:1px solid rgba(34,197,94,.25)}.adm-badge-deleted{background:rgba(239,68,68,.12);color:#f87171;border:1px solid rgba(239,68,68,.25)}.adm-btn{padding:5px 14px;border-radius:999px;border:none;font-size:13px;font-weight:600;cursor:pointer}.adm-btn:disabled{opacity:.5;cursor:not-allowed}.adm-btn-danger{background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.3)}.adm-btn-restore{background:rgba(34,197,94,.12);color:#4ade80;border:1px solid rgba(34,197,94,.25)}.adm-btn-success{background:rgba(34,197,94,.15);color:#4ade80;border:1px solid rgba(34,197,94,.3)}.adm-role-select{padding:4px 8px;border-radius:8px;border:1px solid rgba(255,255,255,.14);background:rgba(0,0,0,.28);color:#e5e7eb;font-size:13px;cursor:pointer}
</style>

<style>
.adm-filter-select option { background: #1f2937; color: #f9fafb; }
@keyframes adm-spin { to { transform: rotate(360deg); } }
.adm-spinner { animation: adm-spin 1s linear infinite; }
.file-upload-btn {
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  padding: 10px 24px !important;
  margin-top: 4px !important;
  background: rgba(96,165,250,0.12) !important;
  color: #60a5fa !important;
  border: 1px solid rgba(96,165,250,0.25) !important;
  border-radius: 999px !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  cursor: pointer !important;
  transition: all 0.2s !important;
}
.file-upload-btn:hover {
  background: rgba(96,165,250,0.22) !important;
  transform: translateY(-1px) !important;
}
</style>