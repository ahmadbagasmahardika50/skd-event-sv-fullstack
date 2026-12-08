<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { authState, fetchMe } from '../services/auth.js'
import { formatDateId, formatEventCode, formatTimeRange } from '../utils/format.js'

const props = defineProps({
  event: Object,
  sesi: Object,
})

const emit = defineEmits(['tutup', 'konfirmasi'])
const router = useRouter()

const kategoriAktif = ref('UMUM') // 'UMUM' | 'MAHASISWA'
const prodiList = ref([])
const prodiSearch = ref('')
const prodiIdTerpilih = ref(null)
const fokusProdi = ref(false)
const nim = ref('')

const sedangKirim = ref(false)
const errorSubmit = ref('')
const tiketBerhasil = ref(null)

async function muatProdi() {
  try {
    const res = await apiRequest('/study-programs')
    prodiList.value = res?.data || []
    isiDefaultProdi()
  } catch {
    prodiList.value = []
  }
}

function isiDefaultProdi() {
  const defaults = authState.registrationDefaults
  if (defaults?.study_program_id && prodiList.value.length > 0) {
    const found = prodiList.value.find((p) => Number(p.id) === Number(defaults.study_program_id))
    if (found) {
      prodiIdTerpilih.value = found.id
      prodiSearch.value = found.name
    }
  }
}

const listProdiTersaring = computed(() => {
  const q = prodiSearch.value.trim().toLowerCase()
  if (!q) return prodiList.value
  return prodiList.value.filter((item) => item.name.toLowerCase().includes(q))
})

function pilihProdi(prodi) {
  prodiIdTerpilih.value = prodi.id
  prodiSearch.value = prodi.name
  fokusProdi.value = false
}

watch(
  () => props.sesi,
  (sesiBaru) => {
    if (sesiBaru && props.event) {
      tiketBerhasil.value = null
      errorSubmit.value = ''

      if (props.event.target_peserta === 'MAHASISWA') {
        kategoriAktif.value = 'MAHASISWA'
      } else {
        kategoriAktif.value = 'UMUM'
      }

      const defaults = authState.registrationDefaults
      nim.value = defaults?.nim || ''
      prodiIdTerpilih.value = defaults?.study_program_id || null
      prodiSearch.value = ''
      isiDefaultProdi()
    }
  },
  { immediate: true }
)

async function kirimPendaftaran() {
  errorSubmit.value = ''

  const body = { participant_type: kategoriAktif.value }
  if (kategoriAktif.value === 'MAHASISWA') {
    if (!nim.value.trim()) {
      errorSubmit.value = 'NIM wajib diisi untuk peserta Mahasiswa.'
      return
    }
    if (!prodiIdTerpilih.value) {
      const exact = prodiList.value.find(
        (p) => p.name.toLowerCase() === prodiSearch.value.trim().toLowerCase()
      )
      if (exact) {
        prodiIdTerpilih.value = exact.id
      } else {
        errorSubmit.value = 'Pilih Program Studi dari daftar yang tersedia.'
        return
      }
    }
    body.nim = nim.value.trim().toUpperCase()
    body.study_program_id = prodiIdTerpilih.value
  }

  sedangKirim.value = true
  try {
    const res = await apiRequest(`/sessions/${props.sesi.id}/registrations`, {
      method: 'POST',
      body,
    })
    tiketBerhasil.value = res?.data || null
    await fetchMe(true)
    emit('konfirmasi', tiketBerhasil.value)
  } catch (err) {
    errorSubmit.value = extractErrorMessage(err, 'Pendaftaran gagal. Silakan coba lagi.')
  } finally {
    sedangKirim.value = false
  }
}

function keHalamanTiket() {
  const id = tiketBerhasil.value?.id
  emit('tutup')
  if (id) {
    router.push(`/detailtiket/${id}`)
  } else {
    router.push('/tiketsaya')
  }
}

onMounted(muatProdi)
</script>

<template>
    <div v-if="sesi && event" class="modal d-block modal-blur" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 shadow p-2">
                <template v-if="!tiketBerhasil">
                    <div class="modal-header bg-light border-0">
                        <div class="d-flex align-items-center gap-3">
                            <div class="warna-bg-icon rounded-4 border-0 d-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="bi bi-bag-check text-white fs-5"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold lh-1 mb-0 text-biru">Konfirmasi Pendaftaran Event</h5>
                                <span class="text-muted small lh-1">Pastikan rincian data Anda sudah sesuai sebelum melanjutkan pendaftaran</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close" aria-label="Close" @click="emit('tutup')"></button>
                    </div>
                    <form @submit.prevent="kirimPendaftaran">
                        <div class="container py-3">
                            <div v-if="errorSubmit" class="alert alert-danger rounded-3 py-2 small mb-3">
                                <i class="bi bi-exclamation-circle me-1"></i>{{ errorSubmit }}
                            </div>

                            <div class="bg-light rounded-3 d-flex align-items-center gap-1 p-1 mb-3">
                                <button v-if="event.target_peserta === 'SEMUA'" type="button" class="btn flex-fill fw-semibold rounded-3 border-0 py-2" :class="kategoriAktif === 'UMUM' ? 'bg-utama text-white' : 'text-utama'" @click="kategoriAktif = 'UMUM'">
                                    Umum
                                </button>
                                <button type="button" class="btn flex-fill fw-semibold rounded-3 border-0 py-2" :class="kategoriAktif === 'MAHASISWA' ? 'bg-utama text-white' : 'text-utama'" @click="kategoriAktif = 'MAHASISWA'">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <i class="bi bi-mortarboard-fill text-warning"></i>
                                        <span>Mahasiswa</span>
                                    </div>
                                </button>
                            </div>
                            <div class="rounded-4 border-0 bg-light py-3 px-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-record-fill text-warning"></i>
                                        <span class="fw-bold text-biru">RINCIAN AGENDA TERPILIH</span>
                                    </div>
                                    <span class="small text-muted">{{ formatEventCode(event.id) }}</span>
                                </div>
                                <h5 class="fw-bold py-2">{{ event.name }}</h5>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-view-stacked text-warning"></i>
                                    <span class="fw-semibold text-biru">{{ sesi.name }} ({{ formatTimeRange(sesi.start_at, sesi.end_at) }})</span>
                                </div>
                                <div class="row g-2 mt-1">
                                    <div class="col-lg-6">
                                        <div class="warna-card border-0 rounded-3 gap-2 d-flex align-items-center py-2 px-3">
                                            <i class="bi bi-calendar fw-5 text-biru"></i>
                                            <span class="fw-semibold">{{ formatDateId(sesi.start_at) }}</span>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="warna-card border-0 rounded-3 gap-2 d-flex align-items-center py-2 px-3">
                                            <i class="bi bi-geo-alt-fill fw-5 text-biru"></i>
                                            <span class="fw-semibold">{{ event.venue }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 py-3">
                                <i class="bi bi-person-vcard-fill fs-5 text-biru"></i>
                                <span class="fw-bold mb-1">Data Peserta</span>
                            </div>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label small text-muted mb-1">Nama Lengkap</label>
                                    <input :value="authState.user?.name || ''" type="text" class="form-control bg-card border-0 py-2 text-muted" disabled />
                                </div>
                                <div v-if="kategoriAktif === 'UMUM'" class="col-md-6">
                                    <label class="form-label small text-muted mb-1">Nomor WhatsApp / HP</label>
                                    <input :value="authState.user?.phone || '-'" type="tel" class="form-control bg-card border-0 py-2 text-muted" disabled />
                                </div>
                                <template v-else>
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted mb-1">Email</label>
                                        <input :value="authState.user?.email || ''" type="email" class="form-control bg-card border-0 py-2 text-muted" disabled />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">
                                            Program Studi <span class="text-danger">*</span>
                                        </label>
                                        <div class="position-relative">
                                            <input
                                              v-model="prodiSearch"
                                              @input="prodiIdTerpilih = null"
                                              @focus="fokusProdi = true"
                                              @blur="fokusProdi = false"
                                              class="form-control kotak-select py-2 pe-4"
                                              :class="prodiIdTerpilih ? 'input-terisi' : 'input-wajib'"
                                              placeholder="Pilih Program Studi"
                                              required
                                            />
                                            <i class="bi bi-chevron-down position-absolute top-50 end-0 translate-middle-y me-3 text-muted small pe-none"></i>
                                            <ul v-if="fokusProdi && listProdiTersaring.length" @mousedown.prevent class="list-group daftar-pilihan shadow-sm mt-1">
                                                <li v-for="prodi in listProdiTersaring" :key="prodi.id" @click="pilihProdi(prodi)" class="list-group-item list-group-item-action small">
                                                    {{ prodi.name }}
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">
                                            Nomor Induk Mahasiswa (NIM) <span class="text-danger">*</span>
                                        </label>
                                        <input
                                          v-model="nim"
                                          type="text"
                                          class="form-control py-2"
                                          :class="nim.trim() ? 'input-terisi' : 'input-wajib'"
                                          placeholder="Contoh: V3425046"
                                          required
                                        />
                                    </div>
                                </template>
                            </div>
                            <div class="border-0 rounded-3 bg-light py-2 px-4">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-info-circle fs-5 text-biru"></i>
                                    <span class="fw-bold text-biru">Catatan Ketentuan Tiket</span>
                                </div>
                                <p class="text-muted mb-1 small">
                                    Satu akun hanya dapat memiliki maksimal satu tiket aktif per event. ID tiket nomor urut akan diterbitkan otomatis setelah konfirmasi.
                                </p>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-0 mt-3">
                            <button type="button" class="rounded-3 border-0 bg-card py-2 px-3 fw-bold flex-fill flex-sm-grow-0" @click="emit('tutup')" :disabled="sedangKirim">Batal</button>
                            <button type="submit" class="rounded-3 border-0 bg-daftar py-2 px-3 fw-bold flex-fill flex-sm-grow-0" :disabled="sedangKirim">
                                {{ sedangKirim ? 'Memproses...' : 'Daftar Sekarang' }}
                            </button>
                        </div>
                    </form>
                </template>
                <div v-else class="p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="small fw-bold text-muted">TIKET AKTIF</span>
                        <div class="bg-terbit rounded-5 border-0 py-1 px-2">
                            <span class="fw-bold">Tiket Diterbitkan</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-center mt-5 mb-3">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center ceck">
                            <i class="bi bi-check-circle-fill fs-2"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-center">
                        <h3 class="fw-bold text-biru">Pendaftaran Berhasil!</h3>
                    </div>
                    <p class="text-muted text-center mx-auto mb-4 text-tengah">
                        Selamat! ID tiketmu <span class="fw-bold text-biru">{{ tiketBerhasil.ticket_label }}</span> telah aktif.
                        Silakan tunjukkan ID tiket tersebut kepada panitia saat presensi di {{ event.venue }}.
                    </p>
                    <div class="rounded-4 border-0 warna-card py-3 px-4 text-biru">
                        <h5 class="fw-bold mb-1 lh-1">{{ tiketBerhasil.event?.name || event.name }}</h5>
                        <span class="text-muted fw-semibold lh-1">{{ tiketBerhasil.participant?.name }} &bull; {{ tiketBerhasil.session?.name }}</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-center gap-3 my-3">
                        <button type="button" class="btn bg-utama d-flex align-items-center gap-2" @click="keHalamanTiket">
                            <i class="bi bi-ticket-perforated text-white fs-5 mb-0"></i>
                            <span class="fw-bold text-white">Lihat E-Pass</span>
                        </button>
                        <button type="button" class="btn btn-tutup d-flex align-items-center justify-content-center" @click="emit('tutup')">
                            <span class="fw-bold">Tutup</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
    .warna-bg-icon {
        background-color: #00236F;
        width: 44px;
        height: 44px;
    }
    .text-biru {
        color: #00236F;
    }
    .bg-utama,
    .bg-utama:hover,
    .bg-utama:active,
    .bg-utama:focus {
        background-color: #00236F;
    }
    .warna-card {
        background-color: #EFF4FF;
    }
    .daftar-pilihan {
        position: absolute;
        left: 0;
        width: 100%;
        max-height: 180px;
        overflow-y: auto;
        z-index: 1050;
    }
    .bg-card {
        background-color: #e1e8f8;
    }
    .bg-daftar {
        background-color: #FEA619;
        color: #684000;
    }
    .modal-blur {
        background-color: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
    }
    .bg-terbit {
        background-color: #6FFBBE;
        color: #002113;
    }
    .ceck {
        background-color: #6FFBBE;
        color: #004A31;
        width: 60px;
        height: 60px;
    }
    .text-tengah {
        max-width: 420px;
    }
    .btn-tutup,
    .btn-tutup:hover,
    .btn-tutup:focus,
    .btn-tutup:active {
        width: 100px;
        height: 45px;
        background-color: #EFF4FF;
    }
    .kotak-select {
    cursor: pointer;
    }
    .kotak-select:focus {
        cursor: text;
    }
</style>
