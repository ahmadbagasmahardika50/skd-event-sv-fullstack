<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { authState, logoutAccount } from '../services/auth.js'

const route = useRoute()
const router = useRouter()
const modalKeluar = ref(false)
const menuAkun = ref(false)
const keluarProses = ref(false)

const userAktif = computed(() => authState.user)

const inisialUser = computed(() => {
  const name = userAktif.value?.name?.trim()
  if (!name) return 'US'
  const parts = name.split(/\s+/)
  if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase()
  return (parts[0][0] + parts[1][0]).toUpperCase()
})

function bukaModalKeluar() {
  menuAkun.value = false
  modalKeluar.value = true
}

async function logout() {
  keluarProses.value = true
  try {
    await logoutAccount()
  } finally {
    keluarProses.value = false
    modalKeluar.value = false
    router.push('/')
  }
}

watch(() => route.fullPath, () => {
  menuAkun.value = false
})
</script>

<template>
    <nav class="navbar navbar-expand-lg navbar-light navbar-transparan border-bottom sticky-top py-2 shadow-sm">
        <div class="container-fluid position-relative px-3 px-lg-4">
            <RouterLink to="/" class="d-flex align-items-center text-decoration-none gap-2">
                <img src="../assets/logoawal.png" alt="Logo" width="54" />
                <div>
                    <h5 class="primary fw-bold mb-0 lh-1">SV Event</h5>
                    <span class="text-muted" style="font-size: 12px;">Sekolah Vokasi UNS</span>
                </div>
            </RouterLink>
            <button
                class="navbar-toggler border-0 shadow-none"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent"
                aria-controls="navbarSupportedContent"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav nav-tengah mb-2 mb-lg-0 gap-2">
                    <li class="nav-item">
                        <RouterLink to="/" class="nav-link px-3" :class="{ 'menu-aktif border border-white border-2 shadow-sm': route.path === '/' || route.path.includes('event') }">
                            Event
                        </RouterLink>
                    </li>
                    <li class="nav-item" v-if="!userAktif || userAktif.role === 'peserta'">
                        <RouterLink to="/tiketsaya" class="nav-link px-3" :class="{ 'menu-aktif border border-white border-2 shadow-sm': route.path.includes('tiket') }">
                            Tiket Saya
                        </RouterLink>
                    </li>
                    <li class="nav-item" v-if="userAktif?.role === 'panitia'">
                        <RouterLink to="/panitia" class="nav-link px-3">
                            Panel Panitia
                        </RouterLink>
                    </li>
                    <li class="nav-item" v-if="userAktif?.role === 'super_admin'">
                        <RouterLink to="/admin" class="nav-link px-3">
                            Panel SuperAdmin
                        </RouterLink>
                    </li>
                </ul>

                <div class="ms-auto">
                    <div v-if="userAktif" class="d-flex align-items-center gap-2 position-relative">
                        <div @click="menuAkun = !menuAkun" role="button" class="d-flex align-items-center gap-2 text-decoration-none text-black mb-0">
                            <span class="avatar-inisial rounded-circle text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                {{ inisialUser }}
                            </span>
                            <span class="fw-semibold small">{{ userAktif.name }}</span>
                        </div>

                        <div v-if="menuAkun" class="dropdown-akun bg-white rounded-3 shadow border">
                            <div class="d-flex align-items-start justify-content-between p-3 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-inisial rounded-circle text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                        {{ inisialUser }}
                                    </span>
                                    <div>
                                        <h6 class="fw-bold text-dark mb-0">{{ userAktif.name }}</h6>
                                        <span class="text-muted small">{{ userAktif.email }}</span>
                                    </div>
                                </div>
                                <button type="button" @click="menuAkun = false" class="btn-close small"></button>
                            </div>
                            <div v-if="userAktif.role !== 'panitia'" class="p-2">
                                <RouterLink to="/pengaturanakun" @click="menuAkun = false" class="menu-item-akun d-flex align-items-center justify-content-between p-2 rounded-3 text-decoration-none">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="kotak-ikon-user rounded-3 d-flex align-items-center justify-content-center">
                                            <i class="bi bi-person fs-5"></i>
                                        </div>
                                        <div>
                                            <p class="fw-bold text-dark mb-0 small">Profil &amp; Pengaturan Akun</p>
                                            <span class="text-muted" style="font-size: 12px;">Edit nama, telepon, dan kata sandi</span>
                                        </div>
                                    </div>
                                    <i class="bi bi-chevron-right text-muted small"></i>
                                </RouterLink>
                            </div>
                            <div class="p-2" :class="{ 'border-top mt-1': userAktif.role !== 'panitia' }">
                                <button type="button" @click="bukaModalKeluar" class="btn w-100 d-flex align-items-center gap-2 text-danger fw-semibold small py-2 text-start">
                                    <i class="bi bi-box-arrow-right fs-6"></i>
                                    <span class="fw-bold">Keluar (Logout)</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div v-else>
                        <RouterLink to="/masuk" class="btn btn-sm btn-light mx-1 px-3 py-1" role="button">Masuk</RouterLink>
                        <RouterLink to="/daftar" class="btn btn-sm btn-warning mx-1 px-3 py-1" role="button">Daftar</RouterLink>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div v-if="modalKeluar" class="modal d-block modal-blur" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="ikon-keluar mx-auto rounded-circle d-flex align-items-center justify-content-center my-4">
                    <i class="bi bi-box-arrow-right text-danger fs-5 ps-1"></i>
                </div>
                <h5 class="text-black d-flex align-items-center justify-content-center">Keluar dari Akun SV Event?</h5>
                <span class="text-center text-muted mb-4">Sesi Anda saat ini akan diakhiri. Anda harus masuk
                    <br>kembali menggunakan email dan kata sandi untuk
                    <br>kembali mengakses website.
                </span>
                <div class="d-flex align-items-center justify-content-center px-4 mb-4 gap-3">
                    <button class="btn btn-light w-50 rounded-3" @click="modalKeluar = false" type="button" :disabled="keluarProses">
                        <span class="text-muted fw-semibold">Batal</span>
                    </button>
                    <button class="btn btn-danger d-flex align-items-center justify-content-center gap-2 w-50 rounded-3" @click="logout" type="button" :disabled="keluarProses">
                        <i class="bi bi-box-arrow-right"></i>
                        <span class="fw-semibold">{{ keluarProses ? 'Keluar...' : 'Ya, Keluar' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.btn.btn-warning {
    background-color: rgb(254, 166, 25);
}
h5 {
    color: rgb(0, 0, 95);
}
.nav-link {
    border-radius: 10px;
    font-weight: 500;
    color: #1E293B;
    transition: all 0.25s ease;
}
.nav-link:hover,
.menu-aktif {
    background-color: #E5EEFF !important;
    color: #00236F !important;
}
.btn.btn-light, .btn.btn-warning {
    border-radius: 10px;
    font-weight: 500;
}
.avatar-inisial {
    width: 36px;
    height: 36px;
    background-color: #00236F;
    font-size: 0.8rem;
    line-height: 1;
}
.kotak-ikon-user {
    width: 36px;
    height: 36px;
    background-color: #E5EEFF;
    color: #00236F;
}
.ikon-keluar {
    background-color: #FEF2F2;
    width: 50px;
    height: 50px;
}
.modal-blur {
    background-color: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
}
.dropdown-akun {
    position: absolute;
    top: 48px;
    right: 0;
    width: 320px;
    z-index: 1030;
}
.menu-item-akun:hover {
    background-color: #F8FAFC;
}
@media (min-width: 992px) {
    .nav-tengah {
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
    }
}
.navbar-transparan {
    background-color: rgba(255, 255, 255, 0.97);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    z-index: 1030;
}
</style>
