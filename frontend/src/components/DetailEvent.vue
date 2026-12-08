<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { authState } from '../services/auth.js'
import { EVENT_UI_DEFAULTS } from '../utils/constants.js'
import { formatDateId, formatDateRange, formatTimeRange, resolvePosterUrl } from '../utils/format.js'
import ModalDaftarEvent from '../components/ModalDaftarEvent.vue'

const route = useRoute()
const router = useRouter()

const event = ref(null)
const loading = ref(true)
const errorMsg = ref('')
const sesiDipilih = ref(null)
const modalLogin = ref(false)
const infoPeran = ref('')

async function muatDetailEvent() {
  loading.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest(`/events/${route.params.id}`)
    event.value = res?.data || null
  } catch (err) {
    if (err?.status === 404) {
      router.replace('/not-found')
      return
    }
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat detail event.')
  } finally {
    loading.value = false
  }
}

const isRegistrationWindowOpen = computed(() => {
  if (!event.value || event.value.status !== 'dibuka') return false
  const now = Date.now()
  const openAt = new Date(event.value.registration_open_at).getTime()
  const closeAt = new Date(event.value.registration_close_at).getTime()
  return now >= openAt && now <= closeAt
})

function statusSesiLabel(sesi) {
  if (!isRegistrationWindowOpen.value || sesi.has_started) return 'Pendaftaran Ditutup'
  if (sesi.is_full || sesi.quota_remaining <= 0) return 'Kuota Penuh'
  return 'Pendaftaran Aktif'
}

function sesiBisaDaftar(sesi) {
  return isRegistrationWindowOpen.value && Boolean(sesi.is_open) && sesi.quota_remaining > 0
}

function pilihSesi(sesi) {
  infoPeran.value = ''
  if (!authState.user) {
    modalLogin.value = true
    return
  }
  if (authState.user.role !== 'peserta') {
    infoPeran.value = 'Pendaftaran event hanya tersedia untuk akun Peserta.'
    return
  }
  sesiDipilih.value = sesi
}

function keHalamanMasuk() {
  modalLogin.value = false
  router.push({ path: '/masuk', query: { redirect: route.fullPath } })
}

async function simpanPendaftaran() {
  await muatDetailEvent()
}

function hitungPersenKuota(tersisa, total) {
  if (!total) return 0
  const terisi = Math.max(0, total - tersisa)
  return Math.min(100, Math.round((terisi / total) * 100))
}

function warnaKuota(tersisa, total) {
  if (tersisa <= 0) return 'bg-danger'
  const persenTerisi = hitungPersenKuota(tersisa, total)
  if (persenTerisi >= 80) return 'bg-danger'
  if (persenTerisi >= 50) return 'bg-warning'
  return 'bg-success'
}

const deskripsiParagraf = computed(() => {
  const raw = event.value?.description || ''
  if (!raw.trim()) return ['Belum ada deskripsi tambahan dari penyelenggara.']
  return raw.split(/\r?\n/).filter((line) => line.trim() !== '')
})

onMounted(muatDetailEvent)
watch(() => route.params.id, muatDetailEvent)
</script>

<template>
    <div class="bg-awal py-5 min-vh-100">
        <div class="container">
            <RouterLink to="/" class="btn-kembali rounded-3 border-0 d-flex align-items-center gap-2 text-decoration-none">
                <i class="bi bi-arrow-left fs-5 mb-0"></i>
                <span class="fw-semibold mb-1">Kembali ke Beranda</span>
            </RouterLink>

            <div v-if="loading" class="bg-white rounded-4 p-5 text-center border mt-4">
                <div class="spinner-border text-primary mb-2" role="status"></div>
                <p class="text-muted small mb-0">Memuat rincian event...</p>
            </div>

            <div v-else-if="errorMsg" class="alert alert-danger rounded-4 mt-4">
                {{ errorMsg }}
            </div>

            <template v-else-if="event">
                <p class="small text-muted mb-3 mt-4">
                    <span class="fw-semibold">Event &gt; </span><span class="text-utama fw-semibold">{{ event.name }}</span>
                </p>

                <div v-if="infoPeran" class="alert alert-warning rounded-3 small d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-exclamation-triangle me-2"></i>{{ infoPeran }}</span>
                    <button type="button" class="btn-close btn-sm" @click="infoPeran = ''"></button>
                </div>

                <div class="bg-card h-100 border-0 rounded-4 overflow-hidden">
                    <div class="position-relative">
                        <img v-if="resolvePosterUrl(event.poster_url)" :src="resolvePosterUrl(event.poster_url)" :alt="event.name" class="w-100 banner-img" />
                        <div v-else class="w-100 banner-fallback"></div>
                        <div class="overlay-banner position-absolute top-0 start-0 w-100 h-100 d-flex flex-column justify-content-end p-4 text-white">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge rounded-pill bg-white text-utama px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-mortarboard-fill"></i>
                                    <span>Mahasiswa</span>
                                </span>
                                <span v-if="event.target_peserta === 'SEMUA'" class="badge rounded-pill badge-umum px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-globe"></i>
                                    <span>Umum</span>
                                </span>
                                <span class="badge rounded-pill badge-aktif px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2">
                                    <span class="bi bi-record-fill rounded-circle" :class="isRegistrationWindowOpen ? 'text-success' : 'text-secondary'"></span>
                                    <span>{{ isRegistrationWindowOpen ? 'Pendaftaran Dibuka' : 'Pendaftaran Ditutup' }}</span>
                                </span>
                            </div>
                            <h2 class="fw-bold mb-1">{{ event.name }}</h2>
                            <div class="d-flex align-items-center gap-2 small text-white-50">
                                <i class="bi bi-building"></i>
                                <span>Diselenggarakan oleh {{ event.organizer }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="bg-strip rounded-4 p-3 mb-4">
                        <div class="row g-3">
                            <div class="col-md-6 col-lg-3">
                                <div class="bg-white rounded-3 p-3 h-100 d-flex align-items-center gap-3">
                                    <div class="btn bg-card">
                                        <i class="bi bi-calendar text-utama"></i>
                                    </div>
                                    <div>
                                        <span class="small text-muted d-block">Periode Pendaftaran</span>
                                        <span class="fw-bold small">{{ formatDateRange(event.registration_open_at, event.registration_close_at) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <div class="bg-white rounded-3 p-3 h-100 d-flex align-items-center gap-3">
                                    <div class="btn bg-card">
                                        <i class="bi bi-geo-alt text-utama"></i>
                                    </div>
                                    <div>
                                        <span class="small text-muted d-block">Lokasi Utama</span>
                                        <span class="fw-bold small">{{ event.venue }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <div class="bg-white rounded-3 p-3 h-100 d-flex align-items-center gap-3">
                                    <div class="btn bg-card">
                                        <i class="bi bi-patch-check text-utama"></i>
                                    </div>
                                    <div>
                                        <span class="small text-muted d-block">Manfaat Sertifikat</span>
                                        <span class="fw-bold small">{{ EVENT_UI_DEFAULTS.sertifikat }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <div class="bg-white rounded-3 p-3 h-100 d-flex align-items-center gap-3">
                                    <div class="btn bg-card">
                                        <i class="bi bi-people-fill text-utama"></i>
                                    </div>
                                    <div>
                                        <span class="small text-muted d-block">Target Partisipan</span>
                                        <span class="fw-bold small">{{ event.target_peserta === 'MAHASISWA' ? 'Khusus Mahasiswa' : 'Mahasiswa & Umum' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="bg-white rounded-4 p-4 border my-5 shadow">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-info-circle text-warning fs-5 mb-0"></i>
                                <h5 class="text-utama fw-bold mb-1">Tentang Acara</h5>
                            </div>
                            <p v-for="(paragraf, index) in deskripsiParagraf" :key="index" class="text-muted small my-2">{{ paragraf }}</p>
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-ticket-perforated fs-3 text-warning lh-1"></i>
                                    <h4 class="text-utama fw-bold mb-0 lh-1">Pilih Sesi Kegiatan</h4>
                                </div>
                                <span class="text-muted mb-0 mt-1">Pilih sesi yang sesuai dengan jadwal Anda</span>
                            </div>
                            <div class="rounded-5 border-0 sesi-kegiatan py-1 px-3">
                                <span class="text-muted fw-semibold small">Total {{ event.sessions?.length || 0 }} Sesi Terdaftar</span>
                            </div>
                        </div>
                        <div v-for="sesi in event.sessions" :key="sesi.id" class="bg-white rounded-4 p-4 border my-4" :class="sesiBisaDaftar(sesi) ? 'garis-aktif' : 'garis-nonaktif'">
                            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="badge rounded-5 px-3" :class="sesiBisaDaftar(sesi) ? 'badge-aktif' : 'bg-secondary-subtle text-secondary'">
                                            {{ statusSesiLabel(sesi) }}
                                        </span>
                                        <span class="badge bg-card text-utama rounded-5 px-3">
                                            {{ formatDateId(sesi.start_at, { day: 'numeric', month: 'short', year: 'numeric' }) }}
                                        </span>
                                    </div>
                                    <h5 class="fw-bold">{{ sesi.name }}</h5>
                                    <div class="d-flex flex-wrap align-items-center gap-4">
                                        <div class="d-flex align-items-center gap-2 text-muted">
                                            <i class="bi bi-clock"></i>
                                            <span>{{ formatTimeRange(sesi.start_at, sesi.end_at) }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 text-muted">
                                            <i class="bi bi-building"></i>
                                            <span>{{ event.venue }}</span>
                                        </div>
                                    </div>
                                    <div class="panjang">
                                        <div class="d-flex align-items-center justify-content-between small py-2">
                                            <span class="text-muted mb-1">Ketersediaan Kursi</span>
                                            <span class="fw-bold mb-0" :class="sesi.quota_remaining > 0 ? 'text-success' : 'text-danger'">
                                                {{ sesi.quota_remaining }} dari {{ sesi.quota_total }} tersisa
                                            </span>
                                        </div>
                                        <div class="progress rounded-pill">
                                            <div
                                                class="progress-bar rounded-pill"
                                                :class="warnaKuota(sesi.quota_remaining, sesi.quota_total)"
                                                :style="{ width: hitungPersenKuota(sesi.quota_remaining, sesi.quota_total) + '%' }"
                                            ></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-md-end d-grid d-md-block mt-2 mt-md-0">
                                    <button @click="pilihSesi(sesi)" type="button" class="btn fw-semibold px-4 py-2 my-2 rounded-3" :class="sesiBisaDaftar(sesi) ? 'btn-warning warna-text' : 'btn-light text-muted'" :disabled="!sesiBisaDaftar(sesi)">
                                        <i v-if="sesi.is_full || sesi.quota_remaining <= 0" class="bi bi-lock me-1"></i>
                                        <i v-else-if="!sesiBisaDaftar(sesi)" class="bi bi-slash-circle me-1"></i>
                                        <span class="fw-bold">
                                            {{ sesiBisaDaftar(sesi) ? 'Daftar Sesi Ini' : (sesi.is_full || sesi.quota_remaining <= 0) ? 'Kuota Penuh' : 'Pendaftaran Ditutup' }}
                                        </span>
                                        <i v-if="sesiBisaDaftar(sesi)" class="bi bi-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="bg-white rounded-4 p-4 border mt-lg-5 shadow">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-map fs-5 text-warning"></i>
                                <h5 class="text-utama fw-bold mb-1">Lokasi Penyelenggaraan</h5>
                            </div>
                            <p class="text-muted small my-2">{{ event.venue }}</p>
                        </div>
                        <div class="bg-white rounded-4 p-4 border my-4 shadow">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-question-circle fs-5 text-warning"></i>
                                <h5 class="text-utama fw-bold mb-1">Narahubung &amp; Bantuan</h5>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-3">
                                <div class="bundar rounded-circle border-0 bg-card d-flex align-items-center justify-content-center">
                                    <i class="bi bi-chat-left-text fs-5 text-utama"></i>
                                </div>
                                <div>
                                    <span class="fw-semibold d-block">{{ EVENT_UI_DEFAULTS.narahubung.nama }}</span>
                                    <span class="text-muted small">{{ EVENT_UI_DEFAULTS.narahubung.wa }} (WhatsApp)</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-3">
                                <div class="bundar rounded-circle border-0 bg-card d-flex align-items-center justify-content-center">
                                    <i class="bi bi-envelope fs-5 text-utama"></i>
                                </div>
                                <div>
                                    <span class="fw-semibold d-block">Email Panitia Pelaksana</span>
                                    <span class="text-muted small">{{ EVENT_UI_DEFAULTS.narahubung.email }}</span>
                                </div>
                            </div>
                            <div class="rounded-4 border-0 bg-card d-flex align-items-center py-2 px-3 small text-muted my-3 fw-semibold">
                                {{ EVENT_UI_DEFAULTS.tataTertib }}
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <ModalDaftarEvent :event="event" :sesi="sesiDipilih" @tutup="sesiDipilih = null" @konfirmasi="simpanPendaftaran" />

    <div v-if="modalLogin" class="modal d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55);" @click.self="modalLogin = false" >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 p-4 shadow-lg">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ikon-gembok rounded-3 bg-card d-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="bi bi-lock text-utama fs-5"></i>
                        </div>
                        <div class="lh-1">
                            <h5 class="fw-bold text-utama mb-1">Masuk untuk Mendaftar</h5>
                            <span class="small text-muted">SV Event Account Gateway</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" @click="modalLogin = false"></button>
                </div>
                <p class="small text-secondary lh-base my-4">
                    Anda harus masuk terlebih dahulu menggunakan akun SV Event untuk memvalidasi kelayakan kategori pendaftaran dan penerbitan tiket kegiatan.
                </p>
                <button type="button" class="btn btn-utama text-white fw-semibold w-100 rounded-3 py-2" @click="keHalamanMasuk" >
                    Daftar / Masuk ke Akun
                </button>
                <button type="button" class="btn btn-link text-decoration-none text-muted small fw-semibold w-100 mt-2" @click="modalLogin = false">
                    Batal dan kembali ke halaman acara
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.bg-awal {
    background-color: #F8F9FF;
}
.btn-kembali {
    color: #00236F;
    width: 200px;
    height: 30px;
}
.text-utama {
    color: #00236F !important;
}
.bg-card,
.btn-card:hover,
.btn-card:focus,
.btn-card:active {
    background-color: #EFF4FF !important;
}
.banner-img {
    max-height: 440px;
    object-fit: cover;
}
.banner-fallback {
    height: 320px;
    background: linear-gradient(120deg, #041a4d 0%, #1746a2 100%);
}
.bundar {
    width: 50px;
    height: 50px;
}
.sesi-kegiatan {
    background-color: #E5EEFF;
}
.garis-aktif {
    border-left: 5px solid #FEA619 !important;
}
.garis-nonaktif {
    border-left: 5px solid #CBD5E1 !important;
}
.badge-aktif {
    background-color: #6FFBBE;
    color: #064E3B;
}
.panjang {
    max-width: 340px;
}
.progress {
    height: 6px;
}
.warna-text,
.warna-text:hover,
.warna-text:focus,
.warna-text:active {
    color: #684000;
}
.ikon-gembok {
    width: 44px;
    height: 44px;
}
.btn-utama,
.btn-utama:hover,
.btn-utama:focus,
.btn-utama:active {
    background-color: #00236F;
}
.overlay-banner {
    background: linear-gradient(
        to top,
        rgba(0, 24, 75, 0.92) 0%,
        rgba(0, 24, 75, 0.5) 55%,
        rgba(0, 24, 75, 0.05) 100%
    );
}
.badge-umum {
    background-color: #FFDDB8;
    color: #653E00;
}
.progress {
    height: 8px;
    background-color: #CBD5E1;
    box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.12);
}
</style>
