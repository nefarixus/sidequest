<template>
  <main class="profile-page">
    <div v-if="loading" class="profile-container profile-container--plain">
      <p class="profile-state-msg">Загрузка...</p>
    </div>

    <div v-else-if="!isLoggedIn" class="profile-container profile-container--plain">
      <p class="profile-state-msg">
        Пожалуйста, <RouterLink to="/login" class="nav-text">войдите</RouterLink>, чтобы просмотреть профиль.
      </p>
    </div>

    <div v-else class="profile-container">
    <!-- Шапка профиля -->
    <div class="profile-header" :class="equippedFrame?.accessory?.slug || ''" style="position:relative">
      <div class="profile-avatar-wrapper" @click="avatarInputRef?.click()">
        <template v-if="user.avatar_url">
          <img :src="imgSrc(user.avatar_url)" alt="Avatar" class="profile-avatar-img">
          <div v-if="equippedOverlay?.accessory?.image_url" class="profile-avatar-overlay">
            <img :src="imgSrc(equippedOverlay.accessory.image_url)" alt="" />
          </div>
        </template>
        <template v-else>
          <div class="profile-avatar">{{ userInitial }}</div>
        </template>
      </div>
      <input ref="avatarInputRef" type="file" accept="image/*" @change="onAvatarChange" style="display:none">
      <div class="profile-info">
        <div class="profile-name-row">
          <h1>{{ user.login }}</h1>
          <div v-if="equippedIcon?.accessory?.image_url" class="profile-icon">
            <img :src="imgSrc(equippedIcon.accessory.image_url)" alt="" />
          </div>
        </div>
        <div v-if="equippedTitle?.accessory" class="profile-title">
          {{ equippedTitle.accessory.name }}
        </div>
        <div class="profile-level-badge" v-else>
          <strong>Уровень {{ user.level || 1 }}</strong>
        </div>
        <div class="profile-tagline" v-if="user.bio">{{ user.bio }}</div>
        <div class="profile-tagline" v-else>Личная библиотека VR-приложений</div>
        <div class="profile-stats">
          <div class="profile-stat-card">
            <span class="profile-stat-label">В библиотеке</span>
            <span class="profile-stat-value">{{ library.length }}</span>
          </div>
          <div class="profile-stat-card">
            <span class="profile-stat-label">Отзывов</span>
            <span class="profile-stat-value">{{ user.reviews_count || 0 }}</span>
          </div>
          <div class="profile-stat-card">
            <span class="profile-stat-label">Баллы</span>
            <span class="profile-stat-value">{{ formatPoints(user.points_balance || 0) }}</span>
          </div>
          <div class="profile-stat-card">
            <span class="profile-stat-label">Опыт</span>
            <span class="profile-stat-value">{{ formatPoints(user.experience || 0) }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Редактирование профиля -->
    <div class="profile-edit-section">
      <h3>Редактировать профиль</h3>
      <div class="profile-edit-form">
        <div class="form-group">
          <label for="edit-login">Логин</label>
          <input id="edit-login" v-model="editForm.login" type="text" maxlength="255">
        </div>
        <div class="form-group">
          <label for="edit-bio">О себе</label>
          <textarea id="edit-bio" v-model="editForm.bio" rows="3" maxlength="1000" placeholder="Расскажите о себе..."></textarea>
        </div>
        <button class="profile-save-btn" @click="saveProfile" :disabled="savingProfile">
          {{ savingProfile ? 'Сохранение...' : 'Сохранить' }}
        </button>
        <p v-if="saveMessage" class="profile-save-msg" :class="{ 'profile-save-msg--ok': saveOk }">{{ saveMessage }}</p>
      </div>
    </div>

    <!-- Аксессуары -->
    <div class="profile-section-header">
      <h2>Аксессуары</h2>
      <RouterLink to="/profile/accessories" class="accessories-link">Управлять</RouterLink>
    </div>

    <div v-if="owned.length === 0" class="empty">
      У вас пока нет аксессуаров. 
      <RouterLink to="/accessories" class="nav-text">Купите</RouterLink> в магазине!
    </div>

    <div v-else class="owned-accessories">
      <div v-for="acc in owned" :key="acc.id" class="owned-item">
        <div v-if="acc.type !== 'title'" class="owned-image">
          <img :src="getAccessoryImage(acc)" :alt="acc.name" />
        </div>
        <div class="owned-info">
          <h4>{{ acc.name }}</h4>
          <span class="owned-type">{{ getSlotLabel(acc.type) }}</span>
          <button
            v-if="!isEquipped(acc)"
            @click="equipAccessory(acc)"
            class="equip-btn"
          >
            Активировать
          </button>
          <span v-else class="equipped-badge">Активировано</span>
        </div>
      </div>
    </div>

    <!-- История заказов -->
    <div class="profile-section-header">
      <h2>История заказов</h2>
    </div>

    <div v-if="orders.length === 0" class="empty">У вас пока нет заказов.</div>

    <div v-else class="orders-list">
      <div v-for="order in orders" :key="order.id" class="order-card">
        <div class="order-card__header">
          <span class="order-card__id">Заказ #{{ order.id }}</span>
          <span class="order-card__date">{{ order.created_at }}</span>
          <span class="order-card__status" :class="`order-card__status--${order.status}`">{{ order.status === 'paid_points' ? 'Оплачено баллами' : order.status }}</span>
        </div>
        <div class="order-card__items">
          <div v-for="item in order.items" :key="item.product_id" class="order-card__item">
            <img v-if="item.product_img" :src="imgSrc(item.product_img)" :alt="item.product_name" class="order-card__item-img">
            <span class="order-card__item-name">{{ item.product_name }}</span>
            <span class="order-card__item-price">{{ formatPoints(item.points_spent) }} баллов</span>
          </div>
        </div>
        <div class="order-card__total">
          Итого: <strong>{{ formatPoints(order.total) }} баллов</strong>
        </div>
      </div>
    </div>

    </div>