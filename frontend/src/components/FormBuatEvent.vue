<script setup>
import { ref, computed } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { authState } from '../services/auth.js'
import { toApiDateTime, toLocalDateTimeInput } from '../utils/format.js'

const emit = defineEmits(['cancel', 'publish'])

const now = new Date()
const defaultOpen = toLocalDateTimeInput(now.toISOString())
const defaultClose = toLocalDateTimeInput(new Date(now.getTime() + 7 * 86400000).toISOString())
const defaultSessionStart = toLocalDateTimeInput(new Date(now.getTime() + 10 * 86400000).toISOString())
const defaultSessionEnd = toLocalDateTimeInput(new Date(now.getTime() + 10 * 86400000 + 3 * 3600000).toISOString())

const namaEvent = ref('')
const penyelenggara = ref(authState.user?.name || '')
const deskripsi = ref('')
const lokasi = ref('')
const targetPeserta = ref('SEMUA')
const tanggalBuka = ref(defaultOpen)
const tanggalTutup = ref(defaultClose)
const posterFile = ref(null)
const posterPreview = ref('')
const documentFile = ref(null)

const pernahSubmit = ref(false)
const sedangSimpan = ref(false)
const errorServer = ref('')

const daftarSesi = ref([
  { id: 1, name: 'Sesi Utama Seminar', start_at: defaultSessionStart, end_at: defaultSessionEnd, quota_total: 100 },
])

const totalKuota = computed(() =>
  daftarSesi.value.reduce((total, s) => total + (Number(s.quota_total) || 0), 0)
)

function onPosterChange(e) {
  const file = e.target.files?.[0] || null
  posterFile.value = file
  if (file) {
    posterPreview.value = URL.createObjectURL(file)
  } else {
    posterPreview.value = ''
  }
}

function onDocumentChange(e) {
  documentFile.value = e.target.files?.[0] || null
}

function tambahSesi() {
  daftarSesi.value.push({
    id: Date.now(),
    name: '',
    start_at: defaultSessionStart,
    end_at: defaultSessionEnd,
    quota_total: 50,
  })
}

function hapusSesi(id) {
  if (daftarSesi.value.length > 1) {
    daftarSesi.value = daftarSesi.value.filter((s) => s.id !== id)
  }
}

async function terbitkanEvent() {
  pernahSubmit.value = true
  errorServer.value = ''

  if (
    !namaEvent.value.trim() ||
    !penyelenggara.value.trim() ||
    !lokasi.value.trim() ||
    !tanggalBuka.value ||
    !tanggalTutup.value ||
    !posterFile.value
  ) {
    errorServer.value = 'Lengkapi seluruh kolom wajib termasuk poster banner.'
    return
  }

  const adaSesiInvalid = daftarSesi.value.some(
    (s) => !s.name.trim() || !s.start_at || !s.end_at || Number(s.quota_total) < 1
  )
  if (adaSesiInvalid) {
    errorServer.value = 'Periksa kembali nama, waktu mulai/selesai, dan kuota pada setiap sesi.'
    return
  }

  const formData = new FormData()
  formData.append('name', namaEvent.value.trim())
  formData.append('organizer_name', penyelenggara.value.trim())
  formData.append('description', deskripsi.value.trim())
  formData.append('venue', lokasi.value.trim())
  formData.append('target_peserta', targetPeserta.value)
  formData.append('registration_open_at', toApiDateTime(tanggalBuka.value))
  formData.append('registration_close_at', toApiDateTime(tanggalTutup.value))
  formData.append('poster', posterFile.value)

  if (documentFile.value) {
    formData.append('document', documentFile.value)
  }

  daftarSesi.value.forEach((sesi, index) => {
    formData.append(`sessions[${index}][name]`, sesi.name.trim())
    formData.append(`sessions[${index}][start_at]`, toApiDateTime(sesi.start_at))
    formData.append(`sessions[${index}][end_at]`, toApiDateTime(sesi.end_at))
    formData.append(`sessions[${index}][quota_total]`, String(sesi.quota_total))
  })

  sedangSimpan.value = true
  try {
    const res = await apiRequest('/panitia/events', {
      method: 'POST',
      body: formData,
    })
    emit('publish', res?.data)
  } catch (err) {
    errorServer.value = extractErrorMessage(err, 'Gagal menerbitkan event.')
  } finally {
    sedangSimpan.value = false
  }
}
</script>

<template>
  <div class="bg-light py-4 flex-grow-1">
    <div class="container" style="max-width: 960px;">
      <button type="button" @click="emit('cancel')" class="btn btn-link text-decoration-none fw-bold p-0 mb-3 text-navy">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Event
      </button>

      <h3 class="fw-bold text-navy mb-3">Rancang &amp; Terbitkan Event Baru</h3>

      <div v-if="errorServer" class="alert alert-danger rounded-4 small">
        <i class="bi bi-exclamation-circle me-1"></i>{{ errorServer }}
      </div>

      <form @submit.prevent="terbitkanEvent" novalidate>
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
          <h5 class="fw-bold text-navy border-bottom pb-3 mb-3">1. Informasi Utama Event</h5>

          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label fw-bold">Nama Event * <small class="text-muted fw-normal">(maks. 120 karakter)</small></label>
              <input v-model="namaEvent" maxlength="120" type="text" class="form-control" placeholder="Contoh: Smart IT Festival ke-21" :class="{ 'is-invalid': pernahSubmit && !namaEvent.trim() }" />
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold">Target Peserta *</label>
              <select v-model="targetPeserta" class="form-select">
                <option value="SEMUA">Mahasiswa &amp; Umum</option>
                <option value="MAHASISWA">Khusus Mahasiswa</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Ormawa / Himpunan Penyelenggara *</label>
              <input v-model="penyelenggara" type="text" class="form-control" placeholder="Contoh: D3 Teknik Informatika & D4 STARTIKA" :class="{ 'is-invalid': pernahSubmit && !penyelenggara.trim() }" />
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Deskripsi Event</label>
              <textarea v-model="deskripsi" rows="3" class="form-control" placeholder="Jelaskan gambaran singkat kegiatan..."></textarea>
            </div>
            <div class="col-md-12">
              <label class="form-label fw-bold">Lokasi Pelaksanaan *</label>
              <input v-model="lokasi" type="text" class="form-control" placeholder="Contoh: Aula Gedung C SV UNS" :class="{ 'is-invalid': pernahSubmit && !lokasi.trim() }" />
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Waktu Buka Pendaftaran *</label>
              <input v-model="tanggalBuka" type="datetime-local" class="form-control" />
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Waktu Tutup Pendaftaran *</label>
              <input v-model="tanggalTutup" type="datetime-local" class="form-control" />
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Poster Banner * <small class="text-muted fw-normal">(PNG, JPG, WEBP maks. 5 MB)</small></label>
              <input type="file" accept=".png,.jpg,.jpeg,.webp" @change="onPosterChange" class="form-control" :class="{ 'is-invalid': pernahSubmit && !posterFile }" />
              <div v-if="posterPreview" class="mt-2">
                <img :src="posterPreview" alt="Preview Poster" class="rounded-3 border" style="max-height: 180px; object-fit: cover;" />
              </div>
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Dokumen Pendukung / Proposal <small class="text-muted fw-normal">(Opsional, PDF maks. 5 MB)</small></label>
              <input type="file" @change="onDocumentChange" class="form-control" />
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
          <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <h5 class="fw-bold text-navy mb-0">2. Pengaturan Sesi Kegiatan</h5>
            <span class="badge rounded-pill bg-primary-subtle text-navy">Total: {{ totalKuota }} Kursi</span>
          </div>

          <div v-for="(sesi, index) in daftarSesi" :key="sesi.id" class="bg-light p-3 rounded-3 border mb-3">
            <div class="d-flex justify-content-between mb-2">
              <strong class="small text-navy">Sesi #{{ index + 1 }}</strong>
              <button v-if="daftarSesi.length > 1" type="button" @click="hapusSesi(sesi.id)" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash"></i>
              </button>
            </div>
            <div class="row g-2">
              <div class="col-md-4">
                <label class="small fw-semibold">Nama Sesi *</label>
                <input v-model="sesi.name" type="text" class="form-control form-control-sm" placeholder="Nama Sesi" />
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
                <label class="small fw-semibold">Kuota *</label>
                <input v-model.number="sesi.quota_total" type="number" min="1" class="form-control form-control-sm" placeholder="Kuota" />
              </div>
            </div>
          </div>

          <button type="button" @click="tambahSesi" class="btn btn-navy text-white w-100 fw-semibold">
            <i class="bi bi-plus-circle me-1"></i> Tambah Sesi Kegiatan
          </button>
        </div>

        <div class="d-flex justify-content-between bg-white p-3 rounded-4 shadow-sm">
          <button type="button" @click="emit('cancel')" class="btn btn-light fw-semibold" :disabled="sedangSimpan">Batal</button>
          <button type="submit" class="btn btn-amber fw-bold px-4" :disabled="sedangSimpan">
            {{ sedangSimpan ? 'Menerbitkan...' : 'Publikasikan Event' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<style scoped>
.text-navy { color: #00236F; }
.btn-navy { background-color: #00236F; }
.btn-amber { background-color: rgb(254, 166, 25); color: rgb(88, 60, 16); }
</style>
