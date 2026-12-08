<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { formatDateId, formatTimeRange } from '../utils/format.js'

const route = useRoute()
const router = useRouter()

const tiket = ref(null)
const loading = ref(true)
const errorMsg = ref('')
const modalBatal = ref(false)
const batalProses = ref(false)
const errorBatal = ref('')

async function muatDetailTiket() {
  loading.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest(`/registrations/${route.params.id}`)
    tiket.value = res?.data || null
  } catch (err) {
    if (err?.status === 403) {
      router.replace('/403')
      return
    }
    if (err?.status === 404) {
      router.replace('/not-found')
      return
    }
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat detail E-Pass.')
  } finally {
    loading.value = false
  }
}

const inisialNama = computed(() => {
  const nama = tiket.value?.participant?.name?.trim()
  if (!nama) return 'SV'
  const kata = nama.split(/\s+/)
  if (kata.length === 1) return kata[0].substring(0, 2).toUpperCase()
  return (kata[0][0] + kata[1][0]).toUpperCase()
})

async function eksekusiBatal() {
  errorBatal.value = ''
  batalProses.value = true
  try {
    await apiRequest(`/registrations/${tiket.value.id}/cancel`, {
      method: 'POST',
    })
    modalBatal.value = false
    router.push('/tiketsaya')
  } catch (err) {
    errorBatal.value = extractErrorMessage(err, 'Gagal membatalkan tiket.')
  } finally {
    batalProses.value = false
  }
}

onMounted(muatDetailTiket)
</script>

<template>
    <div class="bg-light py-4 pb-5 min-vh-100">
        <div class="container">
            <div v-if="loading" class="bg-white rounded-4 p-5 text-center border shadow-sm">
                <div class="spinner-border text-primary mb-2" role="status"></div>
                <p class="text-muted small mb-0">Memuat E-Pass Anda...</p>
            </div>

            <div v-else-if="errorMsg" class="alert alert-danger rounded-4">
                {{ errorMsg }}
            </div>

            <div v-else-if="tiket" class="bg-white rounded-4 shadow border-0 mx-auto">
                <div class="header-epass text-white p-3 position-relative rounded-top-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-4 border-0 bg-white py-1 px-2">
                                <i class="bi bi-ticket-perforated-fill fs-5 text-biru"></i>
                            </div>
                            <div class="lh-1">
                                <h5 class="fw-bold text-white mb-0">SV EVENT</h5>
                                <span class="small text-white-50">SEKOLAH VOKASI UNS</span>
                            </div>
                        </div>
                        <button type="button" class="btn-tutup border-0 bg-transparent text-white p-1" @click="router.push('/tiketsaya')">
                            <i class="bi bi-x-lg fs-4"></i>
                        </button>
                    </div>
                    <div class="d-flex flex-column align-items-center justify-content-center mt-5 mb-5">
                        <span class="fw-semibold text-white">NOMOR ID TIKET RESMI</span>
                        <h1 class="angka-tiket fw-bold lh-1 my-2">{{ tiket.ticket_no }}</h1>
                        <span class="small text-white-50 fw-semibold">Tunjukkan nomor ini langsung saat diabsensi di meja registrasi</span>
                        <span class="badge rounded-pill mt-3 px-3 py-2" :class="tiket.status === 'hadir' ? 'bg-success' : tiket.status === 'dibatalkan' ? 'bg-danger' : 'bg-light text-biru'">
                            Status: {{ tiket.status === 'hadir' ? 'Sudah Hadir' : tiket.status === 'dibatalkan' ? 'Dibatalkan' : 'Tiket Aktif' }}
                        </span>
                    </div>
                </div>
                <div class="garis-titik position-relative"></div>
                <div class="container">
                    <div class="d-flex align-items-center gap-2 px-2 py-2 text-muted fw-semibold">
                        <i class="bi bi-calendar4"></i>
                        <span>Terdaftar {{ formatDateId(tiket.registered_at, { day: 'numeric', month: 'short', year: 'numeric' }) }}</span>
                    </div>
                    <div class="border-0 rounded-4 bg-card d-flex align-items-center gap-3 mb-4 p-4">
                        <div class="avatar-inisial rounded-circle d-flex align-items-center justify-content-center fw-bold text-biru flex-shrink-0">
                            {{ inisialNama }}
                        </div>
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h5 class="fw-bold text-dark mb-1">{{ tiket.participant?.name }}</h5>
                                <span class="badge rounded-pill badge-kategori px-3 py-1 fw-semibold mb-0">
                                    <span class="text-biru fw-bold">{{ tiket.participant_type === 'MAHASISWA' ? 'Mahasiswa' : 'Umum' }}</span>
                                </span>
                            </div>
                            <div class="d-flex flex-column align-items-start">
                                <div v-if="tiket.participant_type === 'MAHASISWA'" class="d-flex flex-column">
                                    <span class="small text-muted">NIM: {{ tiket.participant?.nim }}</span>
                                    <span class="small fw-semibold text-biru">{{ tiket.participant?.study_program }} - SV UNS</span>
                                </div>
                                <div v-else class="d-flex flex-column">
                                    <span class="small text-muted">No. WhatsApp: {{ tiket.participant?.phone || '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="container">
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <span class="label-kecil text-muted fw-semibold d-block">NAMA KEGIATAN</span>
                                <h5 class="fw-bold text-biru my-1">{{ tiket.event?.name }}</h5>
                                <div class="d-flex align-items-center gap-2 text-muted small">
                                    <i class="bi bi-people-fill text-warning"></i>
                                    <span>{{ tiket.event?.organizer }}</span>
                                </div>
                            </div>
                            <div class="col-md-6 d-flex align-items-start gap-2 pt-md-3">
                                <i class="bi bi-megaphone-fill text-biru"></i>
                                <div>
                                    <span class="small text-muted d-block">Sesi Agenda</span>
                                    <span class="fw-bold text-dark">{{ tiket.session?.name }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-card rounded-3 p-3 d-flex align-items-start gap-3 mb-3">
                        <i class="bi bi-clock text-biru fs-5"></i>
                        <div class="small">
                            <span class="text-muted d-block">Hari, Tanggal &amp; Waktu</span>
                            <span class="fw-bold text-dark d-block">{{ formatDateId(tiket.session?.start_at) }}</span>
                            <span class="fw-bold text-biru">{{ formatTimeRange(tiket.session?.start_at, tiket.session?.end_at) }}</span>
                        </div>
                    </div>
                    <div class="bg-card rounded-3 p-3 d-flex align-items-start gap-3 mb-4">
                        <i class="bi bi-geo-alt text-biru fs-5 mt-1"></i>
                        <div class="small">
                            <span class="text-muted d-block">Lokasi Pelaksanaan</span>
                            <span class="fw-bold text-dark d-block">{{ tiket.event?.venue }}</span>
                        </div>
                    </div>
                    <div class="bg-card-2 rounded-3 p-3 d-flex align-items-start gap-3 mb-4">
                        <div class="bg-warning rounded-2 d-flex align-items-center justify-content-center flex-shrink-0 px-2 py-1">
                            <i class="bi bi-info-square text-dark"></i>
                        </div>
                        <div class="small">
                            <div class="fw-bold text-coklat mb-1">Presensi Langsung</div>
                            <div class="text-coklat">
                                Sebutkan ID tiket kamu (<span class="fw-bold">{{ tiket.ticket_label }}</span>) kepada panitia saat absen di lokasi acara.
                            </div>
                        </div>
                    </div>
                    <div v-if="tiket.can_cancel" class="text-center pt-2 py-4">
                        <button type="button" class="btn btn-batal text-white fw-semibold rounded-3 px-4 py-2 d-inline-flex align-items-center gap-2" @click="modalBatal = true">
                            <i class="bi bi-x-circle"></i>
                            <span>Batalkan Pendaftaran</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-if="modalBatal && tiket" class="modal d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55);" @click.self="modalBatal = false" >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 p-4 shadow-lg">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="rounded-circle bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                    <button type="button" class="btn-close shadow-none" @click="modalBatal = false"></button>
                </div>
                <h4 class="fw-bold text-dark mb-3">Batalkan Pendaftaran?</h4>
                <div v-if="errorBatal" class="alert alert-danger small py-2 rounded-3">
                    {{ errorBatal }}
                </div>
                <div class="bg-light rounded-3 p-3 mb-3 border">
                    <div class="fw-bold text-dark mb-1">{{ tiket.event?.name }}</div>
                    <div class="small text-muted mb-1">{{ tiket.session?.name }}</div>
                    <div class="small text-muted d-flex align-items-center gap-1">
                        <i class="bi bi-clock"></i>
                        <span>{{ formatDateId(tiket.session?.start_at) }}, {{ formatTimeRange(tiket.session?.start_at, tiket.session?.end_at) }} &bull; {{ tiket.event?.venue }}</span>
                    </div>
                </div>
                <p class="small text-secondary mb-4 lh-base">
                    Kuota sesi akan dikembalikan dan ID tiket {{ tiket.ticket_label }} tidak bisa dipakai lagi.<br>
                    Kamu masih bisa mendaftar lagi selama pendaftaran dibuka dan kuota tersedia, dengan ID tiket yang baru.
                </p>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="border-0 rounded-3 px-4 py-2 fw-semibold" @click="modalBatal = false" :disabled="batalProses">
                        Kembali
                    </button>
                    <button type="button" class="btn btn-batal rounded-3 px-4 py-2 fw-semibold d-flex align-items-center gap-2" @click="eksekusiBatal" :disabled="batalProses" >
                        <i class="bi bi-trash3 text-white"></i>
                        <span class="text-white">{{ batalProses ? 'Membatalkan...' : 'Ya, Batalkan' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.header-epass {
    background-color: #00236F;
}
.text-biru {
    color: #00236F;
}
.angka-tiket {
    font-size: 4.5rem;
    color: #FEA619;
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
.bg-card {
    background-color: #EFF4FF;
}
.avatar-inisial {
    width: 56px;
    height: 56px;
    background-color: #DCE6FF;
    font-size: 1.15rem;
}
.badge {
    background-color: #DCE6FF;
}
.bg-card-2 {
    background-color: #FFF1E3;
}
.btn-batal,
.btn-batal:hover,
.btn-batal:focus,
.btn-batal:active {
    background-color: #B91C1C;
}
</style>
