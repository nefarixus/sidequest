<template>
  <div>
    <!-- ===== Главный hero-слайдер (slider 1) ===== -->
    <div class="header" ref="heroHeader">
      <div class="main-header">
        <div
          class="slider hero-slider"
          ref="heroSlider"
          :style="{ '--hero-count': HERO_TOTAL }"
        >
          <div
            class="slide"
            style="background-image: url('/images/LandscapeArcGlyphCoverArt.jpg'); filter: brightness(1.12) contrast(1.04) saturate(1.08);"
          >
            <a href="#">
              <div class="banner-card">
                <p class="card-title">ArcGlyph</p>
                <p class="card-desc">ArcGlyph это утилита смешанной реальности для любых задач: призывайте круги, счетчики, таймеры и процедурных существ в своем пространстве.</p>
                <p class="find-out-more">Узнать больше</p>
              </div>
            </a>
          </div>
          <div
            class="slide"
            style="background-image: url('/images/app-image-override.png'); filter: brightness(1.12) contrast(1.04) saturate(1.08);"
          >
            <a href="#">
              <div class="banner-card">
                <p class="card-title">FortiCasa</p>
                <p class="card-desc">Погрузитесь в уникальное стратегическое оборонное приключение с FortiCasa: ВР робот дефенс для Oculus Quest!</p>
                <p class="find-out-more">Узнать больше</p>
              </div>
            </a>
          </div>
          <div
            class="slide"
            style="background-image: url('/images/app-image-override (1).png'); filter: brightness(1.12) contrast(1.04) saturate(1.08);"
          >
            <a href="#">
              <div class="banner-card">
                <p class="card-title">Metacity Patrol</p>
                <p class="card-desc">Исследуйте и защищайте районы Metacity в свободной приключенческой киберпанк-песочнице.</p>
                <p class="find-out-more">Узнать больше</p>
              </div>
            </a>
          </div>
        </div>
      </div>
      <button class="prev" @click="moveHeroSlide(-1)">&#10094;</button>
      <button class="next" @click="moveHeroSlide(1)">&#10095;</button>
      <nav class="hero-dots" aria-label="Слайды баннера">
        <button
          v-for="i in HERO_TOTAL"
          :key="i"
          type="button"
          class="hero-dot"
          :class="{ 'hero-dot--active': heroSlideIndex === i - 1 }"
          :aria-label="`Слайд ${i}`"
          :aria-current="heroSlideIndex === i - 1 ? 'true' : undefined"
          @click="goToHeroSlide(i - 1)"
        />
      </nav>
    </div>

    <!-- ===== Каталог продуктов (slider 2, 6 per view) ===== -->
    <div class="under-header">
      <div class="second-header">
        <div class="main-second-header">
          <div class="slider2" ref="catalogSlider">
            <div v-if="loading" class="slide2" style="padding: 32px 0; text-align:center;">Загрузка...</div>
            <div v-else-if="products.length === 0" class="slide2" style="padding: 32px 0; text-align:center;">Нет доступных приложений</div>
            <template v-else>
              <div v-for="product in products" :key="product.id" class="slide2">
                <article class="catalog-card">
                  <div class="catalog-card__media-wrap">
                    <button
                      v-if="isLoggedIn"
                      type="button"
                      class="catalog-card__fav-btn"
                      :class="{ 'catalog-card__fav-btn--active': isFav(product.id) }"
                      @click.prevent="toggleFav(product.id)"
                      :title="isFav(product.id) ? 'Удалить из избранного' : 'Добавить в избранное'"
                    >
                      <svg viewBox="0 0 24 24" fill="currentColor" stroke="#fbbf24" stroke-width="1.5">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                      </svg>
                    </button>
                    <RouterLink :to="`/product/${product.id}`" class="catalog-card__link">
                      <div class="catalog-card__media">
                        <img :src="imgSrc(product.img)" :alt="product.name" loading="lazy">
                      </div>
                      <div class="catalog-card__divider"></div>
                      <div class="catalog-card__body">
                        <h3 class="catalog-card__title">{{ product.name }}</h3>
                        <div class="catalog-card__price-row">
                          <span class="catalog-card__price-pill">{{ getPointsLabel(product.price) }}</span>
                        </div>
                        <p v-if="product.description" class="catalog-card__excerpt">{{ getExcerpt(product.description) }}</p>
                        <p v-else class="catalog-card__excerpt catalog-card__excerpt--placeholder">Описание появится в карточке товара</p>
                      </div>
                    </RouterLink>
                  </div>
                  <div class="catalog-card__footer">
                    <RouterLink
                      v-if="isLoggedIn && isInLibrary(product.id)"
                      :to="`/library`"
                      class="checkout-link in-library-link"
                    >В библиотеке</RouterLink>
                    <RouterLink
                      v-else
                      :to="`/checkout/${product.id}`"
                      class="checkout-link"
                    >Получить</RouterLink>
                  </div>
                </article>
              </div>
            </template>
            <!-- Последняя карточка -->
            <div v-if="!loading && products.length > 0" class="slide2">
              <a href="#">
                <div class="banner-card-more">
                  <p class="card-desc-more">Хочешь больше?</p>
                  <p class="button-more">Начни искать</p>
                </div>
              </a>
            </div>
          </div>
          <button class="prev2" @click="moveCatalogSlide(-1)">&#10094;</button>
          <button class="next2" @click="moveCatalogSlide(1)">&#10095;</button>
        </div>
      </div>
    </div>

    <!-- ===== Карточки меню ===== -->
    <div class="card-menu">
      <a href="#" class="card-menu-card1">
        <div>
          <img src="https://cdn.sidequestvr.com/file/2467806/left-large.png" alt="img-card1">
          <p class="menu-card-text">Лучшее <br><span>ААА ВР Названия!</span></p>
        </div>
      </a>
      <a href="#" class="card-menu-card2">
        <div>
          <p class="menu-card-text2">Скидки и <br><span>Распродажа</span></p>
          <img src="https://cdn.sidequestvr.com/file/2467809/sale-large.png" alt="img-card2">
        </div>
      </a>
      <a href="#" class="card-menu-card3">
        <div>
          <p class="menu-card-text2">Самые <br><span>странные ВР игры!</span></p>
          <img src="https://cdn.sidequestvr.com/file/2467812/weirdest-large.png" alt="img-card3">
        </div>
      </a>
      <a href="#" class="card-menu-card4">
        <div>
          <img src="https://cdn.sidequestvr.com/file/2467815/right-large.png" alt="img-card4">
          <p class="menu-card-text">Лучшее <br><span>Замиксуй реальность</span></p>
        </div>
      </a>
    </div>

    <!-- ===== Топ-слайдер (slider 4, 2 per view) ===== -->
    <div class="tops-div">
      <div class="slider4" ref="topsSlider">
        <a href="#" class="slide4">
          <div class="tops-card-inside1">
            <div class="block">
              <p class="top-card-title">Топ <span>хоррор</span> игр</p>
              <p class="top-card-desc">Наша выборка пяти наистрашнейших игр этой недели...</p>
              <p class="slide-button">Напугай меня</p>
            </div>
            <img src="/images/char.png-600.png" alt="1st top">
          </div>
        </a>
        <a href="#" class="slide4">
          <div class="tops-card-inside2">
            <div class="block">
              <p class="top-card-title">Топ 5 <span>кастомных домов</span></p>
              <p class="top-card-desc">Хотите как можно скорее оказаться в каком-нибудь уникальном месте <br>в VR?</p>
              <p class="slide-button">Посмотреть</p>
            </div>
            <img src="/images/char-big.png-600.png" alt="2nd top">
          </div>
        </a>
        <a href="#" class="slide4">
          <div class="tops-card-inside3">
            <div class="block">
              <p class="top-card-title">Топ 5 СайдКвест <span>Эксклюзивов</span></p>
              <p class="top-card-desc">Найди это только на нашей платформе!</p>
              <p class="slide-button">Посмотреть</p>
            </div>
            <img src="/images/mario-trend.png-600.png" alt="3rd top">
          </div>
        </a>
        <a href="#" class="slide4">
          <div class="tops-card-inside4">
            <div class="block">
              <p class="top-card-title">Топ 5 <span>фитнесс приложений</span></p>
              <p class="top-card-desc">Занимаетесь спортом в виртуальной реальности? Вот несколько <br>интересных занятий...</p>
              <p class="slide-button">Посмотреть</p>
            </div>
            <img src="/images/trend-fitness.png-600.png" alt="4th top">
          </div>
        </a>
      </div>
      <button class="prev4" @click="moveTopsSlide(-1)">&#10094;</button>
      <button class="next4" @click="moveTopsSlide(1)">&#10095;</button>
    </div>

    <!-- ===== Топ мастхевов ===== -->
    <div class="top-must-plays">
      <img src="https://cdn.sidequestvr.com/file/2298807/batman-left-v4.png" alt="" class="joker-img">
      <img src="https://cdn.sidequestvr.com/file/2298808/right.png" alt="" class="zombie-img">
      <p class="top-title"><span>Топ</span> Мастхевов!</p>
      <div class="top-must-plays-grid">
        <a href="#" class="top-grid1">
          <div class="top-grid-text-container1">
            <p class="text1">Бэтмен: Тени Аркхэма</p>
            <p class="text2">Платно</p>
          </div>
        </a>
        <a href="#" class="top-grid2">
          <img src="https://cdn.sidequestvr.com/file/2491141/39031485_1160489718016281_3050468458242801597_n.jpg" alt="">
          <div class="top-grid-text-container">
            <p class="text1">BONELAB</p>
            <p class="text2">Платно</p>
          </div>
        </a>
        <a href="#" class="top-grid3">
          <img src="https://cdn.sidequestvr.com/file/2490798/39031497_875215037171957_3000930639070807095_n.jpg" alt="">
          <div class="top-grid-text-container">
            <p class="text1">Assassin's Creed® Nexus</p>
            <p class="text2">Платно</p>
          </div>
        </a>
      </div>
      <a class="link" href="#">Покажите мне больше!</a>
    </div>

    <!-- ===== Последний контейнер (slider 5, 4 per view, scroll by 3) ===== -->
    <div class="last-container">
      <div class="last-container-banner">
        <img src="https://cdn.sidequestvr.com/file/2489194/star-wars-beyond-victory-ilm-meta-immersive-copy.jpg" alt="">
        <p class="article-text">Добро пожаловать в СайдКвест! Ознакомьтесь с нашими</p>
        <p class="article-title">Статья — Star Wars: Beyond Victory — раскрыты режим игры и дата выхода</p>
        <p class="article-who-time">от Татьяна СайдКвест --- 11 сентября 2025 г.</p>
        <a href="#" class="article-link">Прочитать статью</a>
      </div>
      <div class="fifth-slider">
        <div class="last-container-slider" ref="lastSlider">
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
          <a href="#" class="slide5">
            <div class="tops-card-inside5"><div class="block"><p class="top-card-title5"><span>Все приложения конец</span></p></div><img src="https://cdn.sidequestvr.com/file/2480138/all.png-220.png" alt="slide"></div>
          </a>
        </div>
        <button
          class="prev5"
          @click="moveLastSlide(-1)"
          :disabled="prev5Disabled"
          :style="{ opacity: prev5Disabled ? '0.45' : '1', cursor: prev5Disabled ? 'not-allowed' : 'pointer' }"
        >&#10094;</button>
        <button
          class="next5"
          @click="moveLastSlide(1)"
          :disabled="next5Disabled"
          :style="{ opacity: next5Disabled ? '0.45' : '1', cursor: next5Disabled ? 'not-allowed' : 'pointer' }"
        >&#10095;</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { apiPost, apiGet } from '../utils/api';
import { imgSrc } from '../utils/images';
import { useAuth } from '../stores/auth';
import { useFavorites } from '../stores/favorites';
import { useAutoRefresh, RefreshPresets } from '../composables/useAutoRefresh';
import { hasBearerToken } from '../utils/authToken';

const { isFav, toggle: toggleFav } = useFavorites();

// ===================== Data =====================
const products = ref<any[]>([]);
const loading = ref(true);
const userLibrary = ref<number[]>([]);
const addingToLibrary = ref<Record<number, boolean>>({});
const { isLoggedIn } = useAuth();
const router = useRouter();

// ===================== Кеш продуктов =====================
const PRODUCTS_CACHE_KEY = 'sq_products_cache';
const PRODUCTS_CACHE_TTL = 5 * 60 * 1000; // 5 минут

const loadProductsFromCache = (): any[] | null => {
  try {
    const raw = localStorage.getItem(PRODUCTS_CACHE_KEY);
    if (!raw) return null;
    const { data, ts } = JSON.parse(raw);
    if (Date.now() - ts > PRODUCTS_CACHE_TTL) return null;
    return data;
  } catch {
    return null;
  }
};

const saveProductsToCache = (data: any[]) => {
  try {
    localStorage.setItem(PRODUCTS_CACHE_KEY, JSON.stringify({ data, ts: Date.now() }));
  } catch {}
};

// ===================== Slider refs =====================
const heroHeader    = ref<HTMLElement | null>(null);
const heroSlider    = ref<HTMLElement | null>(null);
const catalogSlider = ref<HTMLElement | null>(null);
const topsSlider    = ref<HTMLElement | null>(null);
const lastSlider    = ref<HTMLElement | null>(null);

// ===================== Slider 1: Hero =====================
const HERO_TOTAL = 3;
/** Интервал автопрокрутки (без паузы по hover — не сбивает ожидание) */
const HERO_AUTOPLAY_MS = 4200;
const heroSlideIndex = ref(0);
let heroAutoplayTimer: ReturnType<typeof setInterval> | null = null;

const heroImages = [
  '/images/LandscapeArcGlyphCoverArt.jpg',
  '/images/app-image-override.png',
  '/images/app-image-override (1).png',
];

const showHeroSlide = (index: number) => {
  if (index >= HERO_TOTAL) heroSlideIndex.value = 0;
  else if (index < 0) heroSlideIndex.value = HERO_TOTAL - 1;
  else heroSlideIndex.value = index;

  const headerEl = heroHeader.value;
  const sliderEl = heroSlider.value;
  if (!sliderEl) return;

  const offsetPct = (heroSlideIndex.value * 100) / HERO_TOTAL;
  sliderEl.style.transform = `translate3d(-${offsetPct}%, 0, 0)`;

  if (headerEl) {
    headerEl.classList.add('fade-out');
    window.setTimeout(() => {
      headerEl.style.backgroundImage = `url('${heroImages[heroSlideIndex.value]}')`;
      window.setTimeout(() => headerEl.classList.remove('fade-out'), 220);
    }, 160);
  }
};

const stopHeroAutoplay = () => {
  if (heroAutoplayTimer) {
    clearInterval(heroAutoplayTimer);
    heroAutoplayTimer = null;
  }
};

const startHeroAutoplay = () => {
  stopHeroAutoplay();
  heroAutoplayTimer = window.setInterval(() => {
    showHeroSlide(heroSlideIndex.value + 1);
  }, HERO_AUTOPLAY_MS);
};

const moveHeroSlide = (dir: number) => {
  showHeroSlide(heroSlideIndex.value + dir);
  startHeroAutoplay();
};

const goToHeroSlide = (i: number) => {
  showHeroSlide(i);
  startHeroAutoplay();
};

// ===================== Slider 2: Catalog =====================
const slidesPerView2 = ref(6);
let catalogPageIndex = 0;

const resolveSlidesPerView2 = () => {
  const w = window.innerWidth;
  if (w <= 900) return 3;
  if (w <= 1199) return 4;
  return 6;
};

const applyCatalogSlidesPerView = () => {
  slidesPerView2.value = resolveSlidesPerView2();
  document.documentElement.style.setProperty(
    '--catalog-slides-per-view',
    String(slidesPerView2.value),
  );
  catalogPageIndex = 0;
  if (catalogSlider.value) {
    catalogSlider.value.style.transform = 'translateX(0%)';
  }
};

const moveCatalogSlide = (dir: number) => {
  if (!catalogSlider.value) return;
  const perView = slidesPerView2.value;
  const slides = catalogSlider.value.querySelectorAll('.slide2');
  const totalPages = Math.ceil(slides.length / perView);
  catalogPageIndex = Math.max(0, Math.min(catalogPageIndex + dir, totalPages - 1));
  catalogSlider.value.style.transform = `translateX(-${catalogPageIndex * 100}%)`;
};

// ===================== Slider 4: Tops =====================
const SLIDES_PER_VIEW_4 = 2;
let topsPageIndex = 0;

const moveTopsSlide = (dir: number) => {
  if (!topsSlider.value) return;
  const slides = topsSlider.value.querySelectorAll('.slide4');
  const totalPages = Math.ceil(slides.length / SLIDES_PER_VIEW_4);
  topsPageIndex = Math.max(0, Math.min(topsPageIndex + dir, totalPages - 1));
  const offset = topsPageIndex * SLIDES_PER_VIEW_4 * (100 / SLIDES_PER_VIEW_4);
  topsSlider.value.style.transform = `translateX(-${offset}%)`;
};

// ===================== Slider 5: Last =====================
const SLIDES_PER_VIEW_5   = 4;
const SLIDES_TO_SCROLL_5  = 3;
let currentTranslate5     = 0;
const prev5Disabled = ref(true);
const next5Disabled = ref(false);

const getMaxTranslate5 = (): number => {
  if (!lastSlider.value?.parentElement) return 0;
  return Math.max(0, lastSlider.value.scrollWidth - lastSlider.value.parentElement.clientWidth);
};

const getStep5 = (): number => {
  if (!lastSlider.value) return 0;
  const first = lastSlider.value.querySelector('.slide5') as HTMLElement | null;
  if (!first) return 0;
  return Math.round(first.getBoundingClientRect().width * SLIDES_TO_SCROLL_5);
};

const renderSlider5 = () => {
  if (!lastSlider.value) return;
  const maxTranslate = getMaxTranslate5();
  currentTranslate5 = Math.max(0, Math.min(currentTranslate5, maxTranslate));
  lastSlider.value.style.transform = `translateX(-${currentTranslate5}px)`;
  prev5Disabled.value = currentTranslate5 <= 0;
  next5Disabled.value = currentTranslate5 >= maxTranslate;
};

const moveLastSlide = (dir: number) => {
  currentTranslate5 += dir * getStep5();
  renderSlider5();
};

const initSlider5 = () => {
  const slides = lastSlider.value?.querySelectorAll('.slide5') as NodeListOf<HTMLElement> | undefined;
  slides?.forEach(slide => { slide.style.maxWidth = `${100 / SLIDES_PER_VIEW_5}%`; });
  currentTranslate5 = 0;
  renderSlider5();
};

// ===================== Products =====================
const fetchProducts = async () => {
  // Сначала показываем закешированные данные — страница рендерится мгновенно
  const cached = loadProductsFromCache();
  if (cached) {
    products.value = cached;
    loading.value = false;
    await nextTick();
    if (catalogSlider.value) {
      catalogPageIndex = 0;
      catalogSlider.value.style.transform = 'translateX(0%)';
    }
  }

  // Загружаем свежие данные в фоне (небольшая пауза — меньше 502 на Beget)
  // include_library=1 — показываем все товары, даже если они в библиотеке
  await new Promise((r) => setTimeout(r, 200));
  try {
    const response = await apiGet('/api/products?include_library=1');
    if (response.ok) {
      const data = await response.json();
      products.value = data;
      saveProductsToCache(data);
      if (!cached) {
        loading.value = false;
        await nextTick();
        if (catalogSlider.value) {
          catalogPageIndex = 0;
          catalogSlider.value.style.transform = 'translateX(0%)';
        }
      }
    }
  } catch (e) {
    console.error('Failed to fetch products:', e);
    if (!cached) loading.value = false;
  }
};

// ===================== Library =====================
const fetchUserLibrary = async () => {
  if (!isLoggedIn.value || !hasBearerToken()) { userLibrary.value = []; return; }
  try {
    const response = await apiGet('/api/user/library');
    if (response.ok) {
      const data = await response.json();
      userLibrary.value = data.map((item: any) => item.id);
    }
  } catch {
    userLibrary.value = [];
  }
};

watch(isLoggedIn, (loggedIn) => {
  if (loggedIn) fetchUserLibrary();
  else userLibrary.value = [];
});

const isInLibrary = (productId: number) => userLibrary.value.includes(productId);

// ===================== Helpers =====================
const getPointsLabel = (price: number) =>
  `${new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 0 }).format(price || 0)} баллов`;

const getExcerpt = (description: string) =>
  description.length > 100 ? description.substring(0, 100) + '…' : description;

// ===================== Drag / Swipe для слайдеров =====================
function setupDragSwipe(
  sliderRef: Ref<HTMLElement | null>,
  onSwipeLeft: () => void,
  onSwipeRight: () => void,
  threshold = 50
) {
  const slider = sliderRef.value;
  if (!slider) return;

  let startX = 0;
  let isDragging = false;
  let moved = false;

  const onDown = (e: MouseEvent | TouchEvent) => {
    isDragging = true;
    moved = false;
    startX = 'touches' in e ? e.touches[0].clientX : e.clientX;
    slider.style.cursor = 'grabbing';
    slider.style.userSelect = 'none';
  };

  const onMove = (e: MouseEvent | TouchEvent) => {
    if (!isDragging) return;
    const x = 'touches' in e ? e.touches[0].clientX : e.clientX;
    if (Math.abs(x - startX) > 10) moved = true;
  };

  const onUp = (e: MouseEvent | TouchEvent) => {
    if (!isDragging) return;
    isDragging = false;
    slider.style.cursor = '';
    slider.style.userSelect = '';

    const x = 'changedTouches' in e ? e.changedTouches[0].clientX : e.clientX;
    const diff = x - startX;
    if (diff > threshold) onSwipeRight();
    else if (diff < -threshold) onSwipeLeft();
  };

  const onClickCapture = (e: MouseEvent) => {
    if (moved) {
      e.preventDefault();
      e.stopPropagation();
    }
    moved = false;
  };

  slider.addEventListener('mousedown', onDown);
  slider.addEventListener('touchstart', onDown, { passive: true });
  window.addEventListener('mousemove', onMove);
  window.addEventListener('touchmove', onMove, { passive: true });
  window.addEventListener('mouseup', onUp);
  window.addEventListener('touchend', onUp);
  slider.addEventListener('click', onClickCapture, true);

  return () => {
    slider.removeEventListener('mousedown', onDown);
    slider.removeEventListener('touchstart', onDown);
    window.removeEventListener('mousemove', onMove);
    window.removeEventListener('touchmove', onMove);
    window.removeEventListener('mouseup', onUp);
    window.removeEventListener('touchend', onUp);
    slider.removeEventListener('click', onClickCapture, true);
  };
}

// ===================== Mount =====================
const onWindowResize = () => {
  applyCatalogSlidesPerView();
  renderSlider5();
};

let dragCleanups: (() => void)[] = [];

onMounted(() => {
  showHeroSlide(0);
  startHeroAutoplay();
  applyCatalogSlidesPerView();

  nextTick(() => {
    topsPageIndex = 0;
    if (topsSlider.value) topsSlider.value.style.transform = 'translateX(0%)';
    initSlider5();

    // Drag/swipe для каталога
    const c1 = setupDragSwipe(catalogSlider, () => moveCatalogSlide(1), () => moveCatalogSlide(-1));
    if (c1) dragCleanups.push(c1);
    // Drag/swipe для tops
    const c2 = setupDragSwipe(topsSlider, () => moveTopsSlide(1), () => moveTopsSlide(-1));
    if (c2) dragCleanups.push(c2);
    // Drag/swipe для last slider
    const c3 = setupDragSwipe(lastSlider, () => moveLastSlide(1), () => moveLastSlide(-1));
    if (c3) dragCleanups.push(c3);
  });

  window.addEventListener('resize', onWindowResize);

  // Запускаем ВСЁ параллельно — не ждём друг друга
  Promise.all([
    fetchProducts(),
    fetchUserLibrary(),
  ]);
});

useAutoRefresh(
  () => Promise.all([fetchProducts(), fetchUserLibrary()]),
  RefreshPresets.catalog
);

onUnmounted(() => {
  stopHeroAutoplay();
  window.removeEventListener('resize', onWindowResize);
  dragCleanups.forEach((fn) => fn());
  dragCleanups = [];
});
</script>

<style scoped>
/* All styles are handled by global style.css */
</style>