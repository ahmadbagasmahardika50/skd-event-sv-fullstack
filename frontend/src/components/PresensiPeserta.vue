<script setup>
import { ref, watch, onMounted, nextTick } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { formatTimeOnly } from '../utils/format.js'

const props = defineProps({
  eventId: { type: [Number, String], required: true },
  eventTitle: { type: String, default: '' },
})

const emit = defineEmits(['back'])

const kataKunci = ref('')
const filterSesi = ref('')
const filterProdi = ref('')
const filterStatus = ref('')
const currentPage = ref(1)

const daftarPeserta = ref([])
const perSessionSummary = ref([])
const summaryStats = ref({ total_active: 0, hadir: 0 })
const paginationMeta = ref({ current_page: 1, last_page: 1, total: 0 })
const prodiList = ref([])

const loading = ref(true)
const errorMsg = ref('')
const togglingId = ref(null)
const printData = ref(null)
const printing = ref(false)

let filterTimer = null

async function muatProdi() {
  try {
    const res = await apiRequest('/study-programs')
    prodiList.value = res?.data || []
  } catch {
    prodiList.value = []
  }
}

async function muatPeserta(page = currentPage.value) {
  loading.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest(`/events/${props.eventId}/participants`, {
      params: {
        q: kataKunci.value.trim(),
        session_id: filterSesi.value,
        study_program_id: filterProdi.value,
        status: filterStatus.value,
        page,
        per_page: 20,
      },
    })
    daftarPeserta.value = res?.data || []
    perSessionSummary.value = res?.summary?.per_session || []
    summaryStats.value = {
      total_active: res?.summary?.total_active ?? 0,
      hadir: res?.summary?.hadir ?? 0,
    }
    paginationMeta.value = res?.meta || { current_page: 1, last_page: 1, total: daftarPeserta.value.length }
    currentPage.value = paginationMeta.value.current_page || 1
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat daftar peserta.')
  } finally {
    loading.value = false
  }
}

watch([kataKunci, filterSesi, filterProdi, filterStatus], () => {
  clearTimeout(filterTimer)
  filterTimer = setTimeout(() => {
    currentPage.value = 1
    muatPeserta(1)
  }, 250)
})

async function ubahKehadiran(peserta) {
  errorMsg.value = ''
  togglingId.value = peserta.id
  const sudahHadir = peserta.status === 'hadir'
  try {
    await apiRequest(`/events/${props.eventId}/participants/${peserta.id}/attendance`, {
      method: sudahHadir ? 'DELETE' : 'POST',
    })
    await muatPeserta(currentPage.value)
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal memperbarui status kehadiran.')
  } finally {
    togglingId.value = null
  }
}

async function cetakLembarPresensi() {
  printing.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest(`/events/${props.eventId}/participants/print`, {
      params: {
        q: kataKunci.value.trim(),
        session_id: filterSesi.value,
        study_program_id: filterProdi.value,
        status: filterStatus.value,
      },
    })
    printData.value = res?.data || null
    await nextTick()
    window.print()
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal menyiapkan lembar presensi.')
  } finally {
    printing.value = false
  }
}

onMounted(() => {
  muatProdi()
  muatPeserta(1)
})
</script>

<template>
  <div class="bg-light py-4 flex-grow-1">
    <div class="container d-print-none">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <button type="button" @click="emit('back')" class="btn btn-light border btn-sm rounded-3 fw-semibold">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Event
        </button>
        <button type="button" @click="cetakLembarPresensi" :disabled="printing" class="btn btn-navy text-white btn-sm rounded-3 fw-semibold px-3">
          <i class="bi bi-printer me-1"></i> {{ printing ? 'Menyiapkan...' : 'Cetak Lembar Presensi (PDF)' }}
        </button>
      </div>

      <!-- Header & Statistik Realtime -->
      <div class="row g-3 align-items-center justify-content-between mb-4">
        <div class="col-lg-6">
          <span class="badge bg-primary-subtle text-navy mb-2">CHECKLIST PRESENSI MANUAL</span>
          <h3 class="fw-bold text-navy mb-1">{{ eventTitle }}</h3>
          <p class="text-muted mb-0">
            Centang kehadiran peserta berdasarkan ID tiket dan identitas.
            Total hadir: <strong>{{ summaryStats.hadir }} / {{ summaryStats.total_active }}</strong>
          </p>
        </div>

        <div class="col-lg-6">
          <div class="row g-2 justify-content-lg-end">
            <div v-for="sesi in perSessionSummary" :key="sesi.id" class="col-6 col-md-4">
              <div class="bg-soft-blue p-3 rounded-3 text-end h-100">
                <small class="fw-bold text-navy d-block text-truncate" :title="sesi.name">{{ sesi.name }}</small>
                <span class="fs-5 fw-bold text-navy">{{ sesi.attended }}</span>
                <small class="text-muted"> / {{ sesi.registered }} Hadir</small>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="errorMsg" class="alert alert-danger rounded-4 small mb-3">
        {{ errorMsg }}
      </div>

      <!-- Filter Bar -->
      <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <div class="row g-2">
          <div class="col-md-4">
            <input
              v-model="kataKunci"
              @input="kataKunci = $event.target.value.replace(/[^0-9#]/g, '')"
              type="search"
              inputmode="numeric"
              class="form-control"
              placeholder="Cari ID Tiket (contoh: 1 atau #1)..."
            />
          </div>
          <div class="col-md-3">
            <select v-model="filterSesi" class="form-select">
              <option value="">Semua Sesi</option>
              <option v-for="sesi in perSessionSummary" :key="sesi.id" :value="sesi.id">{{ sesi.name }}</option>
            </select>
          </div>
          <div class="col-md-3">
            <select v-model="filterProdi" class="form-select">
              <option value="">Semua Prodi / Asal</option>
              <option value="umum">Umum</option>
              <option v-for="prodi in prodiList" :key="prodi.id" :value="prodi.id">{{ prodi.name }}</option>
            </select>
          </div>
          <div class="col-md-2">
            <select v-model="filterStatus" class="form-select">
              <option value="">Semua Status</option>
              <option value="hadir">Hadir</option>
              <option value="belum_hadir">Belum Hadir</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Tabel Presensi -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div v-if="loading" class="p-5 text-center">
          <div class="spinner-border text-primary mb-2" role="status"></div>
          <p class="text-muted small mb-0">Memuat daftar peserta...</p>
        </div>

        <div v-else-if="daftarPeserta.length === 0" class="p-5 text-center text-muted small">
          Belum ada peserta yang sesuai filter.
        </div>

        <div v-else class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="text-center">Hadir</th>
                <th>ID Tiket</th>
                <th>Nama Peserta</th>
                <th>NIM / Identitas</th>
                <th>Prodi / Asal</th>
                <th>Sesi</th>
                <th>Status</th>
                <th>Waktu</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in daftarPeserta" :key="p.id">
                <td class="text-center">
                  <input
                    type="checkbox"
                    class="form-check-input"
                    :checked="p.status === 'hadir'"
                    :disabled="togglingId === p.id"
                    @change="ubahKehadiran(p)"
                  />
                </td>
                <td class="fw-bold">{{ p.ticket_label }}</td>
                <td>
                  <div class="fw-bold">{{ p.participant?.name }}</div>
                  <small class="text-muted">{{ p.participant?.email }}</small>
                </td>
                <td>{{ p.participant?.identity || '-' }}</td>
                <td>
                  <span class="badge rounded-pill" :class="p.participant_type === 'UMUM' ? 'bg-warning-subtle text-dark' : 'bg-primary-subtle text-navy'">
                    {{ p.participant?.study_program || 'Umum' }}
                  </span>
                </td>
                <td class="small">{{ p.session?.name }}</td>
                <td>
                  <span class="badge rounded-pill" :class="p.status === 'hadir' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'">
                    {{ p.status === 'hadir' ? 'Hadir' : 'Belum Hadir' }}
                  </span>
                </td>
                <td class="small fw-semibold">{{ p.checked_at ? formatTimeOnly(p.checked_at) + ' WIB' : '-' }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="paginationMeta.last_page > 1" class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-top small">
          <span class="text-muted">Halaman {{ paginationMeta.current_page }} dari {{ paginationMeta.last_page }} (Total {{ paginationMeta.total }} peserta)</span>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="currentPage <= 1" @click="muatPeserta(currentPage - 1)">Sebelumnya</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="currentPage >= paginationMeta.last_page" @click="muatPeserta(currentPage + 1)">Berikutnya</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Area Cetak (@media print) -->
    <div v-if="printData" class="d-none d-print-block p-4 bg-white">
      <h4 class="fw-bold mb-1">Lembar Presensi - {{ printData.event?.name }}</h4>
      <p class="small text-muted mb-3">
        Penyelenggara: {{ printData.event?.organizer }} &bull; Total Peserta: {{ printData.total }}
      </p>
      <table class="table table-bordered table-sm">
        <thead>
          <tr>
            <th>Tiket</th>
            <th>Nama</th>
            <th>NIM / Identitas</th>
            <th>Prodi / Asal</th>
            <th>Sesi</th>
            <th>Status</th>
            <th>Paraf / Waktu</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in printData.rows" :key="row.ticket_no">
            <td>{{ row.ticket_label }}</td>
            <td>{{ row.name }}</td>
            <td>{{ row.identity || '-' }}</td>
            <td>{{ row.study_program || 'Umum' }}</td>
            <td>{{ row.session }}</td>
            <td>{{ row.status === 'hadir' ? 'Hadir' : 'Belum Hadir' }}</td>
            <td>{{ row.checked_at ? formatTimeOnly(row.checked_at) + ' WIB' : '' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.text-navy { color: #00236F; }
.btn-navy { background-color: #00236F; }
.bg-soft-blue { background-color: #E5EEFF; }
</style>
