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

          <a
            v-if="projectUrl"
            :href="projectUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="detail-btn mt-4"
          >
            Kunjungi Website
            <i class="fa-solid fa-arrow-up-right-from-square ms-2"></i>
          </a>

          <!-- ═══════════════════════════════════════════════════════
               GALERI FOTO (maks 6, opsional)
          ═══════════════════════════════════════════════════════ -->
          <div v-if="galleryImages.length" class="detail-gallery mt-5">
            <p class="detail-gallery-label">Galeri</p>

            <div class="detail-gallery-grid">
              <button
                v-for="(img, index) in galleryImages"
                :key="'gallery-' + index"
                type="button"
                class="detail-gallery-item"
                @click="openLightbox(index)"
              >
                <img :src="img" :alt="`${project.title} - foto ${index + 1}`" @error="onGalleryImageError($event, index)" />
              </button>
            </div>
          </div>
        </div>
      </section>
    </main>

    <!-- ═══════════════════════════════════════════════════════════
         LIGHTBOX GALERI
    ═══════════════════════════════════════════════════════════ -->
    <div
      v-if="lightboxIndex !== null"
      class="lightbox-overlay"
      @click.self="closeLightbox"
    >
      <button type="button" class="lightbox-close" @click="closeLightbox">
        <i class="fa-solid fa-xmark"></i>
      </button>

      <button
        v-if="galleryImages.length > 1"
        type="button"
        class="lightbox-nav lightbox-prev"
        @click="prevImage"
      >
        <i class="fa-solid fa-chevron-left"></i>
      </button>

      <img
        v-if="lightboxIndex !== null"
        :src="galleryImages[lightboxIndex]"
        :alt="`${project?.title} - foto ${lightboxIndex + 1}`"
        class="lightbox-image"
      />

      <button
        v-if="galleryImages.length > 1"
        type="button"
        class="lightbox-nav lightbox-next"
        @click="nextImage"
      >
        <i class="fa-solid fa-chevron-right"></i>
      </button>

      <div v-if="galleryImages.length > 1" class="lightbox-counter">
        {{ lightboxIndex + 1 }} / {{ galleryImages.length }}
      </div>
    </div>

    <LandingFooter />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from "vue";
import { useRoute } from "vue-router";
import { useLandingStore } from "@/stores/landing";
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
const BACKEND_ORIGIN = "http://192.168.112.210:8000";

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

function onGalleryImageError(event) {
  event.target.closest(".detail-gallery-item")?.remove();
}

// ── LIGHTBOX ───────────────────────────────────────────────────────

const lightboxIndex = ref(null);

function openLightbox(index) {
  lightboxIndex.value = index;
}

function closeLightbox() {
  lightboxIndex.value = null;
}

function nextImage() {
  if (lightboxIndex.value === null) return;
  lightboxIndex.value = (lightboxIndex.value + 1) % galleryImages.value.length;
}

function prevImage() {
  if (lightboxIndex.value === null) return;
  lightboxIndex.value =
    (lightboxIndex.value - 1 + galleryImages.value.length) % galleryImages.value.length;
}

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
   GALERI FOTO
══════════════════════════════════════════════════════════════ */

.detail-gallery-label {
  color: #60a5fa;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  font-size: 0.78rem;
  margin-bottom: 14px;
}

.detail-gallery-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
}

.detail-gallery-item {
  padding: 0;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 12px;
  overflow: hidden;
  background: rgba(255, 255, 255, 0.03);
  cursor: pointer;
  aspect-ratio: 4 / 3;
  transition: transform 0.25s ease, border-color 0.25s ease;
}

.detail-gallery-item:hover {
  transform: translateY(-3px);
  border-color: rgba(56, 189, 248, 0.4);
}

.detail-gallery-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

@media (max-width: 640px) {
  .detail-gallery-grid {
    grid-template-columns: repeat(2, 1fr);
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
}

.lightbox-image {
  max-width: 90vw;
  max-height: 85vh;
  object-fit: contain;
  border-radius: 12px;
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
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