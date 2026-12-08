<script setup>
import { ref, computed, onMounted } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { resolvePosterUrl, toApiDateTime, toLocalDateTimeInput } from '../utils/format.js'

const props = defineProps({
  eventId: {
    type: [Number, String],
    required: true,
  },
})

const emit = defineEmits(['cancel', 'save'])

const loading = ref(true)
const sedangSimpan = ref(false)
const errorServer = ref('')
const pernahSubmit = ref(false)

const namaEvent = ref('')
const penyelenggara = ref('')
const deskripsi = ref('')
const lokasi = ref('')
const targetPeserta = ref('SEMUA')
const statusAwal = ref('dibuka')
const statusEvent = ref('dibuka')
const tanggalBuka = ref('')
const tanggalTutup = ref('')
const posterLama = ref('')
const posterBaru = ref(null)
const posterPreview = ref('')
const daftarSesi = ref([])

async function muatEventDetail() {
  loading.value = true
  errorServer.value = ''
  try {
    const res = await apiRequest(`/panitia/events/${props.eventId}`)
    const data = res?.data
    if (!data) return
    namaEvent.value = data.name || ''
    penyelenggara.value = data.organizer || ''
    deskripsi.value = data.description || ''
    lokasi.value = data.venue || ''
    targetPeserta.value = data.target_peserta || 'SEMUA'
    statusAwal.value = data.status || 'dibuka'
    statusEvent.value = data.status || 'dibuka'
    tanggalBuka.value = toLocalDateTimeInput(data.registration_open_at)
    tanggalTutup.value = toLocalDateTimeInput(data.registration_close_at)
    posterLama.value = resolvePosterUrl(data.poster_url)
    daftarSesi.value = (data.sessions || []).map((s) => ({
      key: s.id,
      id: s.id,
      name: s.name,
      start_at: toLocalDateTimeInput(s.start_at),
      end_at: toLocalDateTimeInput(s.end_at),
      quota_total: s.quota_total,
    }))
  } catch (err) {
    errorServer.value = extractErrorMessage(err, 'Gagal memuat detail event.')
  } finally {
    loading.value = false
  }
}

const totalKapasitas = computed(() =>
  daftarSesi.value.reduce((total, sesi) => total + (Number(sesi.quota_total) || 0), 0)
)

const errorTanggal = computed(() => {
  if (!tanggalBuka.value || !tanggalTutup.value) return false
  return tanggalTutup.value <= tanggalBuka.value
})

function onPosterChange(e) {
  const file = e.target.files?.[0] || null
  posterBaru.value = file
  posterPreview.value = file ? URL.createObjectURL(file) : ''
}

function tambahSesi() {
  daftarSesi.value.push({
    key: `new-${Date.now()}`,
    id: null,
    name: '',
    start_at: tanggalTutup.value || toLocalDateTimeInput(new Date().toISOString()),
    end_at: tanggalTutup.value || toLocalDateTimeInput(new Date().toISOString()),
    quota_total: 50,
  })
}

function hapusSesi(key) {
  if (daftarSesi.value.length > 1) {
    daftarSesi.value = daftarSesi.value.filter((item) => item.key !== key)
  }
}

async function simpanPerubahan() {
  pernahSubmit.value = true
  errorServer.value = ''

  const adaSesiKosong = daftarSesi.value.some(
    (s) => !s.name.trim() || !s.start_at || !s.end_at || Number(s.quota_total) <= 0
  )

  if (!namaEvent.value.trim() || !penyelenggara.value.trim() || !lokasi.value.trim() || errorTanggal.value || adaSesiKosong) {
    errorServer.value = 'Periksa kembali isian yang masih kosong atau belum valid.'
    return
  }

  const formData = new FormData()
  formData.append('_method', 'PUT')
  formData.append('name', namaEvent.value.trim())
  formData.append('organizer_name', penyelenggara.value.trim())
  formData.append('description', deskripsi.value.trim())
  formData.append('venue', lokasi.value.trim())
  formData.append('target_peserta', targetPeserta.value)
  formData.append('registration_open_at', toApiDateTime(tanggalBuka.value))
  formData.append('registration_close_at', toApiDateTime(tanggalTutup.value))

  if (posterBaru.value) {
    formData.append('poster', posterBaru.value)
  }

  daftarSesi.value.forEach((sesi, index) => {
    if (sesi.id) {
      formData.append(`sessions[${index}][id]`, String(sesi.id))
    }
    formData.append(`sessions[${index}][name]`, sesi.name.trim())
    formData.append(`sessions[${index}][start_at]`, toApiDateTime(sesi.start_at))
    formData.append(`sessions[${index}][end_at]`, toApiDateTime(sesi.end_at))
    formData.append(`sessions[${index}][quota_total]`, String(sesi.quota_total))
  })

  sedangSimpan.value = true
  try {
    const res = await apiRequest(`/panitia/events/${props.eventId}`, {
      method: 'POST',
      body: formData,
    })

    if (statusEvent.value !== statusAwal.value) {
      await apiRequest(`/panitia/events/${props.eventId}/status`, {
        method: 'PATCH',
        body: { status: statusEvent.value },
      })
    }

    emit('save', res?.data)
  } catch (err) {
    errorServer.value = extractErrorMessage(err, 'Gagal menyimpan perubahan event.')
  } finally {
    sedangSimpan.value = false
  }
}

onMounted(muatEventDetail)
</script>

<template>
  <div class="bg-light py-4 flex-grow-1">
    <div class="container" style="max-width: 960px;">
      <button type="button" @click="emit('cancel')" class="btn btn-link text-decoration-none fw-bold p-0 mb-3 text-navy">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Event
      </button>

      <div v-if="loading" class="bg-white rounded-4 p-5 text-center shadow-sm">
        <div class="spinner-border text-primary mb-2" role="status"></div>
        <p class="text-muted small mb-0">Memuat data event...</p>
      </div>

      <form v-else @submit.prevent="simpanPerubahan" novalidate>
        <div v-if="errorServer" class="alert alert-danger rounded-4 small mb-3">
          <i class="bi bi-exclamation-circle me-1"></i>{{ errorServer }}
        </div>

        <!-- Bagian 1: Informasi Utama -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
          <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <h5 class="fw-bold text-navy mb-0">1. Informasi Utama Event</h5>
            <span class="badge rounded-pill bg-primary-subtle text-navy">Wajib Diisi</span>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label class="form-label fw-bold">Nama Event *</label>
              <input v-model="namaEvent" maxlength="120" type="text" class="form-control" :class="{ 'is-invalid': pernahSubmit && !namaEvent.trim() }" />
              <small v-if="pernahSubmit && !namaEvent.trim()" class="text-danger">Nama event wajib diisi</small>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold">Target Peserta *</label>
              <select v-model="targetPeserta" class="form-select">
                <option value="SEMUA">Mahasiswa &amp; Umum</option>
                <option value="MAHASISWA">Khusus Mahasiswa</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Ormawa / Himpunan Penyelenggara *</label>
            <input v-model="penyelenggara" type="text" class="form-control" />
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Deskripsi Event</label>
            <textarea v-model="deskripsi" rows="3" class="form-control"></textarea>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label fw-bold">Lokasi Pelaksanaan *</label>
              <input v-model="lokasi" type="text" class="form-control" :class="{ 'is-invalid': pernahSubmit && !lokasi.trim() }" />
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold">Waktu Buka *</label>
              <input v-model="tanggalBuka" type="datetime-local" class="form-control" />
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold">Waktu Tutup *</label>
              <input v-model="tanggalTutup" type="datetime-local" class="form-control" :class="{ 'is-invalid': errorTanggal }" />
              <small v-if="errorTanggal" class="text-danger">Harus setelah waktu buka</small>
            </div>
          </div>

          <div>
            <label class="form-label fw-bold">Ganti Poster Banner <small class="text-muted fw-normal">(opsional)</small></label>
            <input type="file" accept=".png,.jpg,.jpeg,.webp" @change="onPosterChange" class="form-control" />
            <div v-if="posterPreview || posterLama" class="mt-2">
              <img :src="posterPreview || posterLama" alt="Poster Event" class="rounded-3 border" style="max-height: 160px; object-fit: cover;" />
            </div>
          </div>
        </div>

        <!-- Bagian 2: Pengaturan Sesi -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
          <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <h5 class="fw-bold text-navy mb-0">2. Pengaturan Sesi Kegiatan</h5>
            <span class="badge rounded-pill bg-primary-subtle text-navy">Total: {{ totalKapasitas }} Kursi</span>
          </div>

          <div v-for="(sesi, index) in daftarSesi" :key="sesi.key" class="bg-light rounded-3 p-3 mb-3 border">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="fw-bold small text-navy">Sesi #{{ index + 1 }}</span>
              <button v-if="daftarSesi.length > 1" type="button" @click="hapusSesi(sesi.key)" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash"></i> Hapus
              </button>
            </div>

            <div class="row g-2">
              <div class="col-md-4">
                <label class="small fw-semibold">Nama Sesi *</label>
                <input v-model="sesi.name" type="text" class="form-control form-control-sm" />
              </div>
              <div class="col-md-3">
                <label class="small fw-semibold">Mulai *</label>
                <input v-model="sesi.start_at" type="datetime-local" class="form-control form-control-sm" />
              </div>
              <div class="col-md-3">
                <label class="small fw-semibold">Selesai *</label>
                <input v-model="sesi.end_at" type="datetime-local" class="form-control form-control-sm" />
              </div>
              <div class="col-md-2">
                <label class="small fw-semibold">Kuota Kursi *</label>
                <input v-model.number="sesi.quota_total" type="number" min="1" class="form-control form-control-sm" />
              </div>
            </div>
          </div>

          <button type="button" @click="tambahSesi" class="btn btn-navy w-100 fw-semibold">
            <i class="bi bi-plus-circle me-1"></i> Tambah Sesi Kegiatan Baru
          </button>
        </div>

        <!-- Bagian 3: Status Event -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
          <h5 class="fw-bold text-navy border-bottom pb-3 mb-3">3. Ubah Status Event</h5>

          <div class="form-check mb-2">
            <input id="statusBuka" v-model="statusEvent" class="form-check-input" type="radio" value="dibuka" />
            <label class="form-check-label fw-semibold" for="statusBuka">
              Dibuka (Menerima Peserta) <span class="badge bg-success-subtle text-success ms-1">Aktif</span>
            </label>
          </div>

          <div class="form-check">
            <input id="statusTutup" v-model="statusEvent" class="form-check-input" type="radio" value="ditutup" />
            <label class="form-check-label fw-semibold" for="statusTutup">
              Ditutup (Pendaftaran Dikunci) <span class="badge bg-warning-subtle text-warning ms-1">Kunci</span>
            </label>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded-4 shadow-sm">
          <button type="button" @click="emit('cancel')" class="btn btn-light fw-semibold" :disabled="sedangSimpan">Batal</button>
          <button type="submit" class="btn btn-warning fw-bold px-4" :disabled="sedangSimpan">
            {{ sedangSimpan ? 'Menyimpan...' : 'Konfirmasi Perubahan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<style scoped>
.text-navy { color: #00236F; }
.btn-navy { background-color: #00236F; color: #ffffff; }
.btn-warning { background-color: rgb(254, 166, 25); color: rgb(88, 60, 16); }
</style>
