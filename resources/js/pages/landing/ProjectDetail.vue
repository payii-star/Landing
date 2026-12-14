<template>
  <div class="landing-wrapper">
    <ParticleBackground />

    <div class="g-orb g-orb-1"></div>
    <div class="g-orb g-orb-2"></div>
    <div class="g-orb g-orb-3"></div>

    <LandingNavbar />

    <main class="detail-wrap container-xxl">
      <section v-if="loading" class="detail-card text-center">
        <h2 class="detail-title">Memuat project...</h2>
      </section>

      <section v-else-if="fetchFailed" class="detail-card text-center">
        <h2 class="detail-title">Gagal memuat data</h2>
        <p class="detail-desc">Tidak bisa terhubung ke server. Coba lagi sebentar.</p>
        <button type="button" class="detail-btn" @click="loadProject">Coba Lagi</button>
      </section>

      <section v-else-if="notFound" class="detail-card text-center">
        <h2 class="detail-title">Project tidak ditemukan</h2>
        <p class="detail-desc">Slug project tidak valid atau data sudah dihapus.</p>
        <router-link to="/projects" class="detail-btn">Kembali ke Projects</router-link>
      </section>

      <section v-else-if="project" class="detail-card">
        <div class="detail-media">
          <img
            v-if="imageUrl"
            :src="imageUrl"
            :alt="project.title"
            class="detail-image"
            @error="onImageError"
          />

          <div
            v-else
            class="detail-image detail-image-placeholder"
          >
            {{ project.title }}
          </div>
        </div>

        <div class="detail-body">
          <p class="detail-tag">Project Detail</p>
          <h1 class="detail-title">{{ project.title }}</h1>

          <p v-if="project.client_name" class="detail-client">
            <i class="fa-solid fa-building me-2"></i>
            {{ project.client_name }}
          </p>

          <p class="detail-desc">{{ project.description || "Belum ada deskripsi project." }}</p>

          <div class="d-flex flex-wrap gap-3 align-items-center mt-4">
            <span class="badge badge-light-info">
              {{ platformLabel }}
            </span>

            <span class="badge" :class="isFeatured ? 'badge-light-success' : 'badge-light-secondary'">
              {{ isFeatured ? "Featured" : "Regular" }}
            </span>

            <span class="text-muted">Urutan: {{ orderValue }}</span>
          </div>

          <div class="d-flex flex-wrap gap-3 align-items-center mt-4">
            <a
              v-if="projectUrl"
              :href="projectUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="detail-btn"
            >
              Kunjungi Website
              <i class="fa-solid fa-arrow-up-right-from-square ms-2"></i>
            </a>

            <button
              type="button"
              class="detail-btn-outline"
              @click="copyLink"
            >
              <i :class="['fa-solid', copied ? 'fa-check' : 'fa-link']" class="me-2"></i>
              {{ copied ? "Link disalin" : "Salin Link" }}
            </button>
          </div>

          <!-- ═══════════════════════════════════════════════════════
               GALERI FOTO — cinematic interactive slider
               (jumlah gambar dinamis, tidak di-hardcode)
          ═══════════════════════════════════════════════════════ -->
          <div
            v-if="displayImages.length"
            ref="galleryRevealEl"
            class="detail-gallery gallery-reveal mt-5"
          >
            <div class="detail-gallery-head">
              <p class="detail-gallery-label">Galeri</p>
              <p v-if="displayImages.length > 1" class="gallery-counter">
                {{ pad(activeIndex + 1) }}<span class="gallery-counter-sep">/</span>{{ pad(displayImages.length) }}
              </p>
            </div>

            <div class="gallery-stage-wrap">
              <div
                ref="stageEl"
                class="gallery-stage"
                :class="{ 'is-dragging': isDragging, 'is-single': displayImages.length === 1 }"
                @pointerdown="onPointerDown"
                @pointermove="onPointerMove"
                @pointerup="onPointerUp"
                @pointercancel="onPointerUp"
                @pointerleave="onStagePointerLeave"
              >
                <div
                  v-for="(img, i) in displayImages"
                  :key="img.originalIndex"
                  class="gallery-slide"
                  :class="{ 'is-active': i === activeIndex }"
                  :style="slideStyle(i)"
                  role="button"
                  :aria-label="`Lihat foto ${i + 1} dari ${displayImages.length}`"
                  @click="onSlideClick(i, $event)"
                >
                  <img
                    :src="img.url"
                    :alt="`${project.title} - foto ${i + 1}`"
                    draggable="false"
                    :style="i === activeIndex ? parallaxStyle : null"
                    @mousemove="i === activeIndex && !isDragging ? onImageParallax($event) : null"
                    @mouseleave="i === activeIndex ? resetImageParallax() : null"
                    @error="onGalleryImageError(img.originalIndex)"
                  />
                </div>
              </div>

              <button
                v-if="displayImages.length > 1"
                type="button"
                class="gallery-arrow gallery-arrow-prev"
                :disabled="activeIndex === 0"
                @click="goTo(activeIndex - 1)"
                aria-label="Foto sebelumnya"
              >
                <i class="fa-solid fa-chevron-left"></i>
              </button>

              <button
                v-if="displayImages.length > 1"
                type="button"
                class="gallery-arrow gallery-arrow-next"
                :disabled="activeIndex === displayImages.length - 1"
                @click="goTo(activeIndex + 1)"
                aria-label="Foto berikutnya"
              >
                <i class="fa-solid fa-chevron-right"></i>
              </button>
            </div>
          </div>

          <!-- ═══════════════════════════════════════════════════════
               PROJECT SEBELUMNYA / BERIKUTNYA
               Urutan mengikuti landingStore.projects (field "urutan"),
               sama seperti urutan tampil di halaman /projects.
          ═══════════════════════════════════════════════════════ -->
          <div
            v-if="prevProject || nextProject"
            class="detail-pagenav mt-5"
          >
            <router-link
              v-if="prevProject"
              :to="`/projects/${prevProject.slug}`"
              class="pagenav-link pagenav-prev"
            >
              <i class="fa-solid fa-arrow-left"></i>
              <span class="pagenav-text">
                <span class="pagenav-label">Sebelumnya</span>
                <span class="pagenav-title">{{ prevProject.title }}</span>
              </span>
            </router-link>
            <span v-else class="pagenav-spacer"></span>

            <router-link
              v-if="nextProject"
              :to="`/projects/${nextProject.slug}`"
              class="pagenav-link pagenav-next"
            >
              <span class="pagenav-text">
                <span class="pagenav-label">Berikutnya</span>
                <span class="pagenav-title">{{ nextProject.title }}</span>
              </span>
              <i class="fa-solid fa-arrow-right"></i>
            </router-link>
            <span v-else class="pagenav-spacer"></span>
          </div>
        </div>
      </section>
    </main>

    <!-- ═══════════════════════════════════════════════════════════
         LIGHTBOX GALERI — smooth expand dari posisi gambar di gallery
    ═══════════════════════════════════════════════════════════ -->
    <div
      v-if="lightboxIndex !== null"
      class="lightbox-overlay"
      :class="{ 'is-open': lightboxVisible }"
      @click.self="closeLightbox"
    >
      <button type="button" class="lightbox-close" @click="closeLightbox" aria-label="Tutup">
        <i class="fa-solid fa-xmark"></i>
      </button>

      <button
        v-if="displayImages.length > 1"
        type="button"
        class="lightbox-nav lightbox-prev"
        :disabled="lightboxIndex === 0"
        @click.stop="lightboxPrev"
        aria-label="Foto sebelumnya"
      >
        <i class="fa-solid fa-chevron-left"></i>
      </button>

      <div
        class="lightbox-image-wrap"
        @touchstart.passive="onLightboxTouchStart"
        @touchend.passive="onLightboxTouchEnd"
      >
        <img
          :src="displayImages[lightboxIndex].url"
          :alt="`${project?.title} - foto ${lightboxIndex + 1}`"
          class="lightbox-image"
          :style="lightboxImageStyle"
        />
      </div>

      <button
        v-if="displayImages.length > 1"
        type="button"
        class="lightbox-nav lightbox-next"
        :disabled="lightboxIndex === displayImages.length - 1"
        @click.stop="lightboxNext"
        aria-label="Foto berikutnya"
      >
        <i class="fa-solid fa-chevron-right"></i>
      </button>

      <div v-if="displayImages.length > 1" class="lightbox-counter">
        {{ pad(lightboxIndex + 1) }} / {{ pad(displayImages.length) }}
      </div>
    </div>

    <LandingFooter />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from "vue";
import { useRoute } from "vue-router";
import { useLandingStore } from "@/stores/landing";
import { getBackendOrigin } from "@/core/helpers/api";
import LandingNavbar from "@/components/LandingNavbar.vue";
import LandingFooter from "@/components/LandingFooter.vue";
import ParticleBackground from "@/components/ParticleBackground.vue";

const route = useRoute();
const landingStore = useLandingStore();

const loading = ref(true);
const notFound = ref(false);
const fetchFailed = ref(false);

const fallbackImage = "https://placehold.co/1000x560?text=No+Image";

/*
|--------------------------------------------------------------------------
| PROJECT
|--------------------------------------------------------------------------
| Data project TIDAK di-fetch lewat endpoint terpisah (endpoint lama
| /api/front/projects/:slug tidak pernah ada di backend, makanya selalu
| "Project tidak ditemukan"). Sekarang kita ambil dari data yang sudah
| tersedia di landingStore.projects (hasil fetchProjects()), sama seperti
| yang dipakai di halaman /projects.
|--------------------------------------------------------------------------
*/
const project = computed(() =>
  landingStore.projects.find(
    (item) => item.slug === route.params.slug
  ) || null
);

/*
|--------------------------------------------------------------------------
| IMAGE
|--------------------------------------------------------------------------
| Sama seperti logic di ProjectsPage.vue: backend mengirim path relatif
| ("landing/projects/xxxx.jpg") lewat disk "public", jadi perlu dibentuk
| jadi URL lengkap ke storage E-pkl.
|--------------------------------------------------------------------------
*/
const BACKEND_ORIGIN = getBackendOrigin();

const imageUrl = computed(() => {
  if (!project.value) return "";

  const thumbnail = Array.isArray(project.value.thumbnail)
    ? project.value.thumbnail[0]
    : project.value.thumbnail || project.value.image;

  if (!thumbnail) return "";

  const image = String(thumbnail).trim();

  if (!image) return "";

  if (
    image.startsWith("http://") ||
    image.startsWith("https://") ||
    image.startsWith("//")
  ) {
    return image;
  }

  let path = image.replace(/^\/+/, "");
  path = path.replace(/^storage\//, "");

  return `${BACKEND_ORIGIN}/storage/${path}`;
});

function onImageError(event) {
  event.target.src = fallbackImage;
}

/*
|--------------------------------------------------------------------------
| FIELD ALIAS
|--------------------------------------------------------------------------
| API kadang mengirim nama field berbeda (url/link_project,
| is_featured/featured, urutan/order) tergantung endpoint. Ditangani
| di sini biar konsisten dengan yang dipakai di ProjectsPage.vue.
|--------------------------------------------------------------------------
*/
const projectUrl = computed(
  () => project.value?.url || project.value?.link_project || ""
);

const isFeatured = computed(() =>
  Boolean(project.value?.is_featured ?? project.value?.featured)
);

const orderValue = computed(
  () => project.value?.urutan ?? project.value?.order ?? "-"
);

const platformLabel = computed(() => {
  const category = project.value?.category;

  if (category === "mobile") return "Mobile App";
  if (category === "web") return "Web App";

  return "Web App";
});

/*
|--------------------------------------------------------------------------
| SALIN LINK
|--------------------------------------------------------------------------
*/
const copied = ref(false);
let copiedTimer = null;

async function copyLink() {
  const url = window.location.href;

  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(url);
    } else {
      // fallback untuk browser/konteks yang tidak izinkan Clipboard API
      const el = document.createElement("textarea");
      el.value = url;
      el.style.position = "fixed";
      el.style.opacity = "0";
      document.body.appendChild(el);
      el.select();
      document.execCommand("copy");
      document.body.removeChild(el);
    }

    copied.value = true;
    clearTimeout(copiedTimer);
    copiedTimer = setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch (err) {
    console.error("Gagal menyalin link:", err);
  }
}

/*
|--------------------------------------------------------------------------
| PROJECT SEBELUMNYA / BERIKUTNYA
|--------------------------------------------------------------------------
| Urutan mengikuti field "urutan" (sama seperti urutan drag-and-drop
| di dashboard), persis urutan tampil di grid /projects.
|--------------------------------------------------------------------------
*/
const orderedProjects = computed(() =>
  [...landingStore.projects].sort((a, b) => {
    const ua = a.urutan ?? a.order ?? 0;
    const ub = b.urutan ?? b.order ?? 0;
    return ua - ub;
  })
);

const currentIndex = computed(() =>
  orderedProjects.value.findIndex((item) => item.slug === route.params.slug)
);

const prevProject = computed(() => {
  const i = currentIndex.value;
  return i > 0 ? orderedProjects.value[i - 1] : null;
});

const nextProject = computed(() => {
  const i = currentIndex.value;
  return i !== -1 && i < orderedProjects.value.length - 1
    ? orderedProjects.value[i + 1]
    : null;
});

/*
|--------------------------------------------------------------------------
| JUDUL TAB
|--------------------------------------------------------------------------
*/
const DEFAULT_TITLE = "Mcflyon Teknologi Indonesia";

function updatePageTitle() {
  document.title = project.value
    ? `${project.value.title} - Mcflyon`
    : DEFAULT_TITLE;
}

/*
|--------------------------------------------------------------------------
| GALERI FOTO
|--------------------------------------------------------------------------
| Backend (E-pkl) mengirim field "gallery" berupa array path gambar
| (maks 6 foto, divalidasi di sisi admin/backend). Path relatif diresolve
| ke storage E-pkl sama seperti thumbnail utama. Kalau field belum ada
| di API (belum dikerjakan backend), galeri otomatis tidak tampil.
|--------------------------------------------------------------------------
*/
const MAX_GALLERY_IMAGES = 6;

function resolveImagePath(rawPath) {
  if (!rawPath) return "";

  const image = String(rawPath).trim();

  if (!image) return "";

  if (
    image.startsWith("http://") ||
    image.startsWith("https://") ||
    image.startsWith("//")
  ) {
    return image;
  }

  let path = image.replace(/^\/+/, "");
  path = path.replace(/^storage\//, "");

  return `${BACKEND_ORIGIN}/storage/${path}`;
}

const galleryImages = computed(() => {
  const raw = project.value?.gallery;

  if (!Array.isArray(raw)) return [];

  return raw
    .slice(0, MAX_GALLERY_IMAGES)
    .map((item) => {
      // item bisa berupa string path langsung, atau object { path/url/image }
      const path =
        typeof item === "string"
          ? item
          : item?.path || item?.url || item?.image || "";

      return resolveImagePath(path);
    })
    .filter(Boolean);
});

/*
|--------------------------------------------------------------------------
| GALERI — cinematic interactive slider
|--------------------------------------------------------------------------
| Semua nilai (jumlah slide, posisi, counter) dihitung dinamis dari
| displayImages.length. Tidak ada angka gambar yang di-hardcode.
| Gambar yang gagal dimuat difilter lewat erroredGalleryIndices, bukan
| dihapus langsung dari DOM, supaya index slider tetap konsisten.
|--------------------------------------------------------------------------
*/
const erroredGalleryIndices = ref(new Set());

const displayImages = computed(() =>
  galleryImages.value
    .map((url, originalIndex) => ({ url, originalIndex }))
    .filter((item) => !erroredGalleryIndices.value.has(item.originalIndex))
);

function onGalleryImageError(originalIndex) {
  erroredGalleryIndices.value = new Set(erroredGalleryIndices.value).add(originalIndex);
}

function pad(n) {
  return String(n).padStart(2, "0");
}

const activeIndex = ref(0);

watch(displayImages, (list) => {
  if (activeIndex.value > list.length - 1) {
    activeIndex.value = Math.max(0, list.length - 1);
  }
});

function goTo(index) {
  const max = displayImages.value.length - 1;
  if (max < 0) return;
  activeIndex.value = Math.min(Math.max(index, 0), max);
}

// ── Stage sizing (dipakai untuk menghitung jarak antar slide) ──────

const stageEl = ref(null);
const stageWidth = ref(0);
const isMobile = ref(typeof window !== "undefined" ? window.innerWidth <= 640 : false);
let resizeObserver = null;

function measureStage() {
  if (stageEl.value) stageWidth.value = stageEl.value.offsetWidth;
  isMobile.value = window.innerWidth <= 640;
}

function slideStep() {
  const ratio = isMobile.value ? 0.86 : 0.62;
  return (stageWidth.value || 1) * ratio;
}

// ── Posisi & transform tiap slide (coverflow-style, jumlah dinamis) ─

function slideStyle(i) {
  const step = slideStep();
  const dragProgress = isDragging.value && step ? dragDeltaPx.value / step : 0;
  const diff = i - activeIndex.value + dragProgress;
  const absDiff = Math.abs(diff);

  if (absDiff > 2.4) {
    return {
      opacity: 0,
      transform: `translate3d(${diff > 0 ? "160%" : "-160%"}, 0, 0)`,
      pointerEvents: "none",
    };
  }

  const translateX = diff * step;
  const scale = Math.max(0.68, 1 - absDiff * 0.18);
  const opacity = Math.max(0, 1 - absDiff * 0.55);
  const depth = Math.min(absDiff, 1) * 16;

  return {
    transform: `translate3d(${translateX}px, ${depth}px, 0) scale(${scale})`,
    opacity,
    zIndex: 50 - Math.round(absDiff * 10),
    transition: isDragging.value
      ? "none"
      : "transform 0.65s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.65s ease",
  };
}

// ── Drag / swipe (mouse & touch lewat Pointer Events) ───────────────

const isDragging = ref(false);
const dragDeltaPx = ref(0);
let pointerId = null;
let dragStartX = 0;
let lastMoveX = 0;
let lastMoveTime = 0;
let lastVelocity = 0;
let dragDistance = 0;
let suppressClick = false;

function onPointerDown(e) {
  if (displayImages.value.length < 2) return;
  isDragging.value = true;
  pointerId = e.pointerId;
  dragStartX = e.clientX;
  dragDeltaPx.value = 0;
  dragDistance = 0;
  lastMoveX = e.clientX;
  lastMoveTime = performance.now();
  lastVelocity = 0;
  stageEl.value?.setPointerCapture?.(pointerId);
}

function onPointerMove(e) {
  if (!isDragging.value || e.pointerId !== pointerId) return;
  const dx = e.clientX - dragStartX;
  dragDeltaPx.value = -dx;
  dragDistance = Math.abs(dx);

  const now = performance.now();
  const dt = now - lastMoveTime;
  if (dt > 0) lastVelocity = (e.clientX - lastMoveX) / dt;
  lastMoveX = e.clientX;
  lastMoveTime = now;
}

function endDrag() {
  if (!isDragging.value) return;
  isDragging.value = false;

  const step = slideStep();
  const progress = step ? dragDeltaPx.value / step : 0;
  const velocityThreshold = 0.35;
  let moveBy = 0;

  if (Math.abs(lastVelocity) > velocityThreshold) {
    moveBy = lastVelocity < 0 ? 1 : -1;
  } else if (Math.abs(progress) > 0.28) {
    moveBy = progress > 0 ? 1 : -1;
  }

  dragDeltaPx.value = 0;

  if (dragDistance > 6) {
    suppressClick = true;
    setTimeout(() => (suppressClick = false), 60);
  }

  if (moveBy !== 0) goTo(activeIndex.value + moveBy);
}

function onPointerUp(e) {
  endDrag();
}

function onStagePointerLeave() {
  if (isDragging.value) endDrag();
}

function onSlideClick(i, event) {
  if (suppressClick) return;

  if (i !== activeIndex.value) {
    goTo(i);
    return;
  }

  const imgEl = event.currentTarget.querySelector("img");
  openLightbox(i, imgEl);
}

// ── Subtle cursor parallax pada gambar aktif ────────────────────────

const parallaxStyle = ref({});

function onImageParallax(e) {
  const rect = e.currentTarget.getBoundingClientRect();
  const relX = (e.clientX - rect.left) / rect.width - 0.5;
  const relY = (e.clientY - rect.top) / rect.height - 0.5;
  const maxShift = 10;

  parallaxStyle.value = {
    transform: `scale(1.035) translate3d(${-relX * maxShift * 2}px, ${-relY * maxShift}px, 0)`,
    transition: "transform 0.15s ease-out",
  };
}

function resetImageParallax() {
  parallaxStyle.value = {
    transform: "scale(1) translate3d(0, 0, 0)",
    transition: "transform 0.4s cubic-bezier(0.22, 1, 0.36, 1)",
  };
}

// ── Scroll reveal saat GALERI masuk viewport ────────────────────────

const galleryRevealEl = ref(null);
let galleryRevealObserver = null;

function setupGalleryRevealObserver() {
  if (!galleryRevealEl.value || galleryRevealObserver) return;

  if (typeof IntersectionObserver === "undefined") {
    galleryRevealEl.value.classList.add("is-visible");
    return;
  }

  galleryRevealObserver = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          galleryRevealObserver.disconnect();
        }
      });
    },
    { threshold: 0.15 }
  );

  galleryRevealObserver.observe(galleryRevealEl.value);
}

watch(
  () => displayImages.value.length > 0,
  async (hasImages) => {
    if (!hasImages) return;
    await nextTick();
    measureStage();
    setupGalleryRevealObserver();
  },
  { immediate: true }
);

onMounted(() => {
  measureStage();
  if (typeof ResizeObserver !== "undefined" && stageEl.value) {
    resizeObserver = new ResizeObserver(measureStage);
    resizeObserver.observe(stageEl.value);
  }
  window.addEventListener("resize", measureStage);
});

onUnmounted(() => {
  resizeObserver?.disconnect();
  galleryRevealObserver?.disconnect();
  window.removeEventListener("resize", measureStage);
  window.removeEventListener("keydown", onLightboxKeydown);
  document.body.style.overflow = "";
  clearTimeout(copiedTimer);
  document.title = DEFAULT_TITLE;
});

// ── LIGHTBOX (fullscreen viewer) ─────────────────────────────────────

const lightboxIndex = ref(null);
const lightboxVisible = ref(false);
const lightboxOrigin = ref({ x: 0, y: 0, scale: 0.85 });
let lbTouchStartX = 0;

function openLightbox(index, sourceEl) {
  lightboxIndex.value = index;
  lightboxVisible.value = false;

  if (sourceEl) {
    const rect = sourceEl.getBoundingClientRect();
    lightboxOrigin.value = {
      x: rect.left + rect.width / 2 - window.innerWidth / 2,
      y: rect.top + rect.height / 2 - window.innerHeight / 2,
      scale: Math.min(1, Math.max(0.2, rect.width / (window.innerWidth * 0.9))),
    };
  } else {
    lightboxOrigin.value = { x: 0, y: 0, scale: 0.85 };
  }

  document.body.style.overflow = "hidden";
  window.addEventListener("keydown", onLightboxKeydown);

  nextTick(() => {
    requestAnimationFrame(() => {
      lightboxVisible.value = true;
    });
  });
}

function closeLightbox() {
  lightboxVisible.value = false;
  document.body.style.overflow = "";
  window.removeEventListener("keydown", onLightboxKeydown);

  setTimeout(() => {
    lightboxIndex.value = null;
  }, 300);
}

function lightboxNext() {
  if (lightboxIndex.value === null) return;
  if (lightboxIndex.value < displayImages.value.length - 1) lightboxIndex.value += 1;
}

function lightboxPrev() {
  if (lightboxIndex.value === null) return;
  if (lightboxIndex.value > 0) lightboxIndex.value -= 1;
}

function onLightboxKeydown(e) {
  if (e.key === "Escape") closeLightbox();
  else if (e.key === "ArrowRight") lightboxNext();
  else if (e.key === "ArrowLeft") lightboxPrev();
}

function onLightboxTouchStart(e) {
  lbTouchStartX = e.changedTouches[0].clientX;
}

function onLightboxTouchEnd(e) {
  const dx = e.changedTouches[0].clientX - lbTouchStartX;
  if (Math.abs(dx) > 40) {
    if (dx < 0) lightboxNext();
    else lightboxPrev();
  }
}

const lightboxImageStyle = computed(() => {
  if (!lightboxVisible.value) {
    const { x, y, scale } = lightboxOrigin.value;
    return {
      transform: `translate3d(${x}px, ${y}px, 0) scale(${scale})`,
      opacity: 0.4,
      transition: "none",
    };
  }

  return {
    transform: "translate3d(0, 0, 0) scale(1)",
    opacity: 1,
    transition: "transform 0.55s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.4s ease",
  };
});

/*
|--------------------------------------------------------------------------
| LOAD
|--------------------------------------------------------------------------
*/
async function loadProject() {
  loading.value = true;
  notFound.value = false;
  fetchFailed.value = false;

  // Kalau data belum ada di store (misal user buka link detail
  // langsung tanpa lewat halaman /projects dulu), fetch dulu.
  if (landingStore.projects.length === 0) {
    await landingStore.fetchProjects();
  }

  if (landingStore.projects.length === 0) {
    // fetchProjects() sudah pernah dicoba tapi tetap kosong
    // -> kemungkinan besar server/API sedang bermasalah.
    fetchFailed.value = true;
  } else if (!project.value) {
    notFound.value = true;
  }

  loading.value = false;
  updatePageTitle();
}

onMounted(loadProject);

watch(
  () => route.params.slug,
  () => {
    loadProject();
  }
);
</script>

<style scoped>
.landing-wrapper {
  position: relative;
  width: 100%;
  min-height: 100vh;
  background-color: transparent;
  overflow-x: hidden;
  color: #f8fafc;
}

.landing-wrapper::before {
  content: "";
  position: absolute;
  inset: 0;
  background-image: radial-gradient(#ffffff 1.5px, transparent 1.5px);
  background-size: 40px 40px;
  opacity: 0.06;
  pointer-events: none;
  z-index: 1;
}

.g-orb {
  position: fixed;
  border-radius: 50%;
  pointer-events: none;
  z-index: 0;
}

.g-orb-1 {
  width: 680px;
  height: 680px;
  top: -180px;
  left: -170px;
  background: radial-gradient(circle, rgba(59, 130, 246, 0.14) 0%, transparent 70%);
  filter: blur(80px);
}

.g-orb-2 {
  width: 560px;
  height: 560px;
  top: 320px;
  right: -130px;
  background: radial-gradient(circle, rgba(139, 92, 246, 0.1) 0%, transparent 68%);
  filter: blur(90px);
}

.g-orb-3 {
  width: 680px;
  height: 680px;
  bottom: -250px;
  left: 20%;
  background: radial-gradient(circle, rgba(14, 165, 233, 0.08) 0%, transparent 70%);
  filter: blur(100px);
}

.detail-wrap {
  position: relative;
  z-index: 2;
  padding-top: 120px;
  padding-bottom: 90px;
}

.detail-card {
  background: rgba(12, 18, 36, 0.6);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 20px;
  overflow: hidden;
  backdrop-filter: blur(10px);
}

.detail-media {
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.detail-image {
  width: 100%;
  max-height: 560px;
  object-fit: cover;
  display: block;
}

.detail-image-placeholder {
  height: 360px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.35);
  background: linear-gradient(135deg, #1d4ed8, #0f172a);
}

.detail-body {
  padding: 34px;
}

.detail-tag {
  color: #60a5fa;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  font-size: 0.8rem;
  margin-bottom: 8px;
}

.detail-title {
  font-size: clamp(1.6rem, 3.8vw, 2.5rem);
  font-weight: 700;
  margin-bottom: 14px;
  color: #e8eeff;
}

.detail-desc {
  color: #9fb0d0;
  line-height: 1.7;
  margin-bottom: 0;
}

.detail-client {
  color: #93c5fd;
  font-size: 0.95rem;
  font-weight: 600;
  margin-bottom: 14px;
}

.detail-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 0;
  border-radius: 10px;
  background: linear-gradient(135deg, #2563eb, #3b82f6);
  color: #fff;
  text-decoration: none;
  font-weight: 600;
  padding: 0.75rem 1.15rem;
}

.detail-btn-outline {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(96, 165, 250, 0.35);
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.03);
  color: #93c5fd;
  font-weight: 600;
  padding: 0.75rem 1.15rem;
  cursor: pointer;
  transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}

.detail-btn-outline:hover {
  background: rgba(59, 130, 246, 0.12);
  border-color: rgba(96, 165, 250, 0.55);
  color: #fff;
}

@media (max-width: 768px) {
  .detail-wrap {
    padding-top: 100px;
    padding-bottom: 70px;
  }

  .detail-body {
    padding: 22px;
  }
}

/* ═══════════════════════════════════════════════════════════════
   PROJECT SEBELUMNYA / BERIKUTNYA
══════════════════════════════════════════════════════════════ */

.detail-pagenav {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  padding-top: 28px;
}

.pagenav-spacer {
  display: block;
}

.pagenav-link {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 18px;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.02);
  text-decoration: none;
  color: #cbd5e1;
  transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
  min-width: 0;
}

.pagenav-link:hover {
  border-color: rgba(96, 165, 250, 0.4);
  background: rgba(59, 130, 246, 0.08);
  transform: translateY(-2px);
}

.pagenav-link i {
  color: #60a5fa;
  flex-shrink: 0;
}

.pagenav-next {
  justify-content: flex-end;
  text-align: right;
}

.pagenav-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.pagenav-label {
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #64748b;
}

.pagenav-title {
  font-size: 0.9rem;
  font-weight: 600;
  color: #e8eeff;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

@media (max-width: 640px) {
  .detail-pagenav {
    grid-template-columns: 1fr;
  }

  .pagenav-next {
    justify-content: flex-start;
    text-align: left;
    flex-direction: row-reverse;
  }
}

/* ═══════════════════════════════════════════════════════════════
   GALERI FOTO — cinematic interactive slider
══════════════════════════════════════════════════════════════ */

.gallery-reveal {
  opacity: 0;
  transform: translateY(36px) scale(0.97);
  transition:
    opacity 0.8s cubic-bezier(0.22, 1, 0.36, 1),
    transform 0.8s cubic-bezier(0.22, 1, 0.36, 1);
}

.gallery-reveal.is-visible {
  opacity: 1;
  transform: translateY(0) scale(1);
}

.detail-gallery-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  margin-bottom: 16px;
}

.detail-gallery-label {
  color: #60a5fa;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  font-size: 0.78rem;
  margin-bottom: 0;
}

.gallery-counter {
  color: #9fb0d0;
  font-size: 0.85rem;
  font-weight: 600;
  letter-spacing: 0.04em;
  font-variant-numeric: tabular-nums;
  margin-bottom: 0;
}

.gallery-counter-sep {
  margin: 0 4px;
  color: rgba(159, 176, 208, 0.45);
}

.gallery-stage-wrap {
  position: relative;
}

.gallery-stage {
  position: relative;
  height: 420px;
  overflow: hidden;
  touch-action: pan-y;
  cursor: grab;
  -webkit-user-select: none;
  user-select: none;
}

.gallery-stage.is-dragging {
  cursor: grabbing;
}

.gallery-stage.is-single .gallery-slide {
  cursor: zoom-in;
}

.gallery-slide {
  position: absolute;
  top: 0;
  left: 50%;
  width: 62%;
  height: 100%;
  margin-left: -31%;
  will-change: transform, opacity;
  cursor: pointer;
}

.gallery-slide img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  border-radius: 18px;
  border: 1px solid rgba(255, 255, 255, 0.08);
  box-shadow: 0 30px 70px rgba(0, 0, 0, 0.5);
  -webkit-user-drag: none;
  pointer-events: none;
}

.gallery-slide.is-active img {
  cursor: zoom-in;
  pointer-events: auto;
}

.gallery-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 46px;
  height: 46px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.15);
  background: rgba(12, 18, 36, 0.55);
  color: #fff;
  font-size: 1.05rem;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  backdrop-filter: blur(6px);
  transition: background 0.2s ease, opacity 0.2s ease, transform 0.2s ease;
  z-index: 60;
}

.gallery-arrow:hover:not(:disabled) {
  background: rgba(37, 99, 235, 0.55);
  transform: translateY(-50%) scale(1.06);
}

.gallery-arrow:disabled {
  opacity: 0.3;
  cursor: not-allowed;
}

.gallery-arrow-prev {
  left: 4px;
}

.gallery-arrow-next {
  right: 4px;
}

@media (max-width: 768px) {
  .gallery-stage {
    height: 320px;
  }
}

@media (max-width: 640px) {
  .gallery-stage {
    height: 260px;
  }

  .gallery-slide {
    width: 86%;
    margin-left: -43%;
  }

  .gallery-arrow {
    width: 38px;
    height: 38px;
    font-size: 0.9rem;
  }

  .gallery-arrow-prev {
    left: -2px;
  }

  .gallery-arrow-next {
    right: -2px;
  }
}

/* ═══════════════════════════════════════════════════════════════
   LIGHTBOX
══════════════════════════════════════════════════════════════ */

.lightbox-overlay {
  position: fixed;
  inset: 0;
  z-index: 1000;
  background: rgba(5, 8, 16, 0.92);
  backdrop-filter: blur(6px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px;
  opacity: 0;
  transition: opacity 0.35s ease;
}

.lightbox-overlay.is-open {
  opacity: 1;
}

.lightbox-image-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  max-width: 90vw;
  max-height: 85vh;
}

.lightbox-image {
  max-width: 90vw;
  max-height: 85vh;
  object-fit: contain;
  border-radius: 12px;
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
  will-change: transform, opacity;
}

.lightbox-close {
  position: absolute;
  top: 24px;
  right: 24px;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.15);
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
  font-size: 1.1rem;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background 0.2s ease;
}

.lightbox-close:hover {
  background: rgba(255, 255, 255, 0.18);
}

.lightbox-nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 48px;
  height: 48px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.15);
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
  font-size: 1.2rem;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background 0.2s ease;
}

.lightbox-nav:hover {
  background: rgba(255, 255, 255, 0.18);
}

.lightbox-prev {
  left: 24px;
}

.lightbox-next {
  right: 24px;
}

.lightbox-counter {
  position: absolute;
  bottom: 24px;
  left: 50%;
  transform: translateX(-50%);
  color: #cbd5e1;
  font-size: 0.85rem;
  background: rgba(255, 255, 255, 0.08);
  padding: 6px 14px;
  border-radius: 999px;
}

@media (max-width: 640px) {
  .lightbox-overlay {
    padding: 16px;
  }

  .lightbox-nav {
    width: 40px;
    height: 40px;
  }

  .lightbox-prev {
    left: 8px;
  }

  .lightbox-next {
    right: 8px;
  }
}
</style>