<script setup>
import { getAssetPath, getIllustrationsPath } from "@/core/helpers/assets";
import { defineComponent, onMounted } from "vue";
import LayoutService from "@/core/services/LayoutService";
import { useBodyStore } from "@/stores/body";
import { themeMode } from "@/layouts/default-layout/config/helper";

const storeBody = useBodyStore();

const bgImage =
    themeMode.value !== "dark"
        ? getAssetPath("media/auth/bg1.jpg")
        : getAssetPath("media/auth/bg1-dark.jpg");

onMounted(() => {
    LayoutService.emptyElementClassesAndAttributes(document.body);

    storeBody.addBodyClassname("bg-body");
    storeBody.addBodyAttribute({
        qualifiedName: "style",
        value: `background-image: url("${bgImage}")`,
    });
});
</script>

<template>
    <div class="d-flex flex-column flex-center flex-column-fluid">
        <!--begin::Content-->
        <div class="d-flex flex-column flex-center text-center p-10">
            <!--begin::Wrapper-->
            <div class="card card-flush w-lg-650px py-5">
                <div class="card-body py-15 py-lg-20">
                    <!--begin::Code-->
                    <div class="nf-code" aria-hidden="true">404</div>
                    <!--end::Code-->

                    <!--begin::Title-->
                    <h1 class="fw-bolder fs-1 text-gray-900 mb-3">
                        Halaman tidak ditemukan
                    </h1>
                    <!--end::Title-->

                    <!--begin::Text-->
                    <div class="fw-semibold fs-6 text-gray-500 mb-9 nf-text">
                        Alamat yang kamu buka tidak ada, sudah dipindahkan, atau
                        kamu tidak memiliki akses ke halaman ini.
                    </div>
                    <!--end::Text-->

                    <!--begin::Links-->
                    <div class="d-flex flex-center flex-wrap gap-3">
                        <router-link to="/" class="btn btn-sm btn-primary">
                            Kembali ke Beranda
                        </router-link>
                        <router-link
                            to="/projects"
                            class="btn btn-sm btn-light-primary"
                        >
                            Lihat Projects
                        </router-link>
                    </div>
                    <!--end::Links-->
                </div>
            </div>
            <!--end::Wrapper-->
        </div>
        <!--end::Content-->
    </div>
</template>

<style scoped>
.nf-code {
    font-size: clamp(5rem, 16vw, 8.5rem);
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.04em;
    margin-bottom: 1.25rem;
    background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    filter: drop-shadow(0 0 24px rgba(59, 130, 246, 0.3));
    user-select: none;
}

.nf-text {
    max-width: 420px;
    margin-left: auto;
    margin-right: auto;
    line-height: 1.7;
}
</style>