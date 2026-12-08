<script setup>
import { ref, watch, onMounted } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { formatDateId, formatTimeRange } from '../utils/format.js'

const tabAktif = ref('aktif') // 'aktif' | 'selesai'
const daftarTiket = ref([])
const loading = ref(true)
const errorMsg = ref('')

async function muatTiket() {
  loading.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest('/my/registrations', {
      params: { tab: tabAktif.value },
    })
    daftarTiket.value = res?.data || []
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat daftar tiket Anda.')
    daftarTiket.value = []
  } finally {
    loading.value = false
  }
}

watch(tabAktif, muatTiket)
onMounted(muatTiket)
</script>

<template>
  <div class="bg-light py-4 min-vh-100">
        <div class="container">
            <div class="bg-tab rounded-4 p-1 d-flex align-items-center gap-1 my-2">
                <button type="button" class="btn flex-fill rounded-3 border-0 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2" :class="tabAktif === 'aktif' ? 'bg-white text-biru shadow-sm' : 'text-muted'" @click="tabAktif = 'aktif'">
                    <span class="bi bi-record-fill" :class="tabAktif === 'aktif' ? 'text-success' : 'text-secondary'"></span>
                    <span>Aktif</span>
                </button>
                <button type="button" class="btn flex-fill rounded-3 border-0 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2" :class="tabAktif === 'selesai' ? 'bg-white text-biru shadow-sm' : 'text-muted'" @click="tabAktif = 'selesai'">
                    <span class="bi bi-record-fill" :class="tabAktif === 'selesai' ? 'text-success' : 'text-secondary'"></span>
                    <span>Selesai</span>
                </button>
            </div>

            <div v-if="errorMsg" class="alert alert-danger rounded-4 mt-3">
                {{ errorMsg }}
            </div>

            <div v-if="loading" class="bg-white rounded-4 p-5 text-center border shadow-sm mt-3">
                <div class="spinner-border text-primary mb-2" role="status"></div>
                <p class="text-muted small mb-0">Memuat tiket Anda...</p>
            </div>

            <div v-else-if="daftarTiket.length === 0" class="bg-white rounded-4 p-5 text-center border shadow-sm mt-3">
                <div class="ikon-kosong rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="bi bi-ticket-perforated fs-3 text-biru"></i>
                </div>
                <h5 class="fw-bold text-biru mb-1">Belum Ada Tiket {{ tabAktif === 'aktif' ? 'Aktif' : 'Selesai' }}</h5>
                <p class="text-muted small mb-3">
                    {{ tabAktif === 'aktif' ? 'Kamu belum mendaftar ke agenda kegiatan yang sedang aktif.' : 'Belum ada riwayat event yang telah selesai kamu ikuti.' }}
                </p>
                <RouterLink v-if="tabAktif === 'aktif'" to="/" class="btn bg-utama text-white fw-semibold rounded-3 px-4 py-2 text-decoration-none">
                    Jelajahi Event
                </RouterLink>
            </div>

            <div v-else class="row row-cols-1 row-cols-lg-2 g-4 mt-1">
                <div class="col" v-for="item in daftarTiket" :key="item.id">
                    <div class="bg-white rounded-4 shadow border-0 overflow-hidden d-flex flex-column h-100">
                        <div class="header-tiket px-4 py-3 d-flex align-items-center justify-content-between text-white position-relative">
                            <div class="d-flex align-items-center gap-3 position-relative">
                                <div class="kotak-ikon bg-white rounded-3 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <i class="bi bi-ticket-perforated-fill text-biru fs-5"></i>
                                </div>
                                <div class="lh-1">
                                    <h5 class="fw-bold mb-0 lh-1">SV EVENT</h5>
                                    <span class="small lh-1">TIKET {{ item.ticket_label }}</span>
                                </div>
                            </div>
                            <div class="badge-resmi rounded-5 px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1">
                                <i class="bi bi-patch-check text-warning"></i>
                                <span>{{ item.status === 'hadir' ? 'HADIR' : 'RESMI' }}</span>
                            </div>
                        </div>
                        <div class="garis-titik position-relative"></div>
                        <div class="p-4 pt-3 flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between text-muted small mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-calendar4"></i>
                                        <span>Terdaftar {{ formatDateId(item.registered_at, { day: 'numeric', month: 'short', year: 'numeric' }) }}</span>
                                    </div>
                                    <span class="badge rounded-pill bg-primary-subtle text-biru">{{ item.ticket_label }}</span>
                                </div>
                                <div class="container bg-white px-0">
                                    <span class="small text-muted fw-semibold">NAMA KEGIATAN</span>
                                    <h3 class="fw-bold text-biru mb-2">{{ item.event?.name }}</h3>
                                    <div class="d-flex align-items-center gap-2 text-muted small mb-3">
                                        <i class="bi bi-people-fill text-warning"></i>
                                        <span>{{ item.event?.organizer }}</span>
                                    </div>
                                    <div class="d-flex align-items-start gap-2 mb-4">
                                        <i class="bi bi-megaphone-fill text-biru"></i>
                                        <div>
                                            <p class="small text-muted mb-0">Sesi Agenda</p>
                                            <p class="fw-bold small text-dark mb-0">{{ item.session?.name }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-tab rounded-4 p-3 d-flex align-items-start gap-3 mb-4">
                                    <i class="bi bi-clock text-biru fs-5"></i>
                                    <div class="small">
                                        <span class="text-muted d-block">Hari, Tanggal &amp; Waktu</span>
                                        <span class="fw-bold text-dark d-block">{{ formatDateId(item.session?.start_at) }}</span>
                                        <span class="fw-bold text-biru">{{ formatTimeRange(item.session?.start_at, item.session?.end_at) }}</span>
                                    </div>
                                </div>
                            </div>
                            <RouterLink :to="{ name: 'detailtiket', params: { id: item.id } }" class="btn bg-utama text-white w-100 rounded-3 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-ticket-perforated"></i>
                                <span>Lihat Detail</span>
                            </RouterLink>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.bg-tab {
    background-color: #EEF3FC;
}
.text-biru {
    color: #00236F !important;
}
.bg-utama,
.bg-utama:hover,
.bg-utama:active,
.bg-utama:focus {
    background-color: #00236F;
}
.ikon-kosong {
    width: 64px;
    height: 64px;
}
.header-tiket {
    background-color: #00236F;
}
.kotak-ikon {
    width: 38px;
    height: 38px;
}
.badge-resmi {
    background-color: rgba(255, 255, 255, 0.14);
}
.garis-titik {
    height: 22px;
    display: flex;
    align-items: center;
}
.garis-titik::after {
    content: '';
    width: 100%;
    border-bottom: 2px dashed #E2E8F0;
    margin: 0 18px;
}
.garis-titik::before {
    content: '';
    position: absolute;
    left: -11px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background-color: #F8F9FF;
    border-right: 1px solid #E2E8F0;
}
.garis-titik {
    background-image: radial-gradient(circle at 100% 50%, #F8F9FF 11px, transparent 12px);
}
</style>
