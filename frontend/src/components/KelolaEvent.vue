<script setup>
import { ref, watch, onMounted } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { formatDateRange } from '../utils/format.js'

const daftarEvent = ref([])
const summary = ref({ total: 0, dibuka: 0, ditutup: 0 })
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const currentPage = ref(1)

const kataKunci = ref('')
const filterStatus = ref('')
const loading = ref(true)
const errorMsg = ref('')

// Modal Hapus Event (wajib alasan min. 10 karakter)
const eventHapus = ref(null)
const alasanHapus = ref('')
const hapusProses = ref(false)
const errorHapus = ref('')

let filterTimer = null

async function muatEventAdmin(page = currentPage.value) {
  loading.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest('/admin/events', {
      params: {
        q: kataKunci.value.trim(),
        status: filterStatus.value,
        page,
        per_page: 10,
      },
    })
    daftarEvent.value = res?.data || []
    summary.value = res?.summary || { total: 0, dibuka: 0, ditutup: 0 }
    meta.value = res?.meta || { current_page: 1, last_page: 1, total: daftarEvent.value.length }
    currentPage.value = meta.value.current_page || 1
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat daftar event kampus.')
  } finally {
    loading.value = false
  }
}

watch([kataKunci, filterStatus], () => {
  clearTimeout(filterTimer)
  filterTimer = setTimeout(() => {
    currentPage.value = 1
    muatEventAdmin(1)
  }, 250)
})

function bukaModalHapus(event) {
  eventHapus.value = event
  alasanHapus.value = ''
  errorHapus.value = ''
}

async function konfirmasiHapus() {
  errorHapus.value = ''
  if (alasanHapus.value.trim().length < 10) {
    errorHapus.value = 'Alasan penghapusan minimal 10 karakter.'
    return
  }

  hapusProses.value = true
  try {
    await apiRequest(`/admin/events/${eventHapus.value.id}`, {
      method: 'DELETE',
      body: { reason: alasanHapus.value.trim() },
    })
    eventHapus.value = null
    await muatEventAdmin(currentPage.value)
  } catch (err) {
    errorHapus.value = extractErrorMessage(err, 'Gagal menghapus event.')
  } finally {
    hapusProses.value = false
  }
}

onMounted(() => muatEventAdmin(1))
</script>

<template>
  <div class="bg-light p-4 flex-grow-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <h4 class="fw-bold text-navy mb-1">Kelola Event Kampus</h4>
        <p class="text-muted small mb-0">Daftar seluruh agenda dari semua penyelenggara Sekolah Vokasi UNS.</p>
      </div>
      <div class="d-flex gap-2">
        <span class="badge bg-white text-navy border px-3 py-2 rounded-3">Total: {{ summary.total }}</span>
        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-3">Dibuka: {{ summary.dibuka }}</span>
        <span class="badge bg-secondary-subtle text-secondary px-3 py-2 rounded-3">Ditutup: {{ summary.ditutup }}</span>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
      <div class="row g-2">
        <div class="col-md-8">
          <input v-model="kataKunci" type="search" class="form-control" placeholder="Cari nama event atau penyelenggara..." />
        </div>
        <div class="col-md-4">
          <select v-model="filterStatus" class="form-select">
            <option value="">Semua Status</option>
            <option value="dibuka">Dibuka</option>
            <option value="ditutup">Ditutup</option>
          </select>
        </div>
      </div>
    </div>

    <div v-if="errorMsg" class="alert alert-danger rounded-4 small mb-3">{{ errorMsg }}</div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <div v-if="loading" class="p-5 text-center">
        <div class="spinner-border text-primary mb-2" role="status"></div>
        <p class="text-muted small mb-0">Memuat event kampus...</p>
      </div>

      <div v-else-if="daftarEvent.length === 0" class="p-5 text-center text-muted small">
        Tidak ada event yang ditemukan.
      </div>

      <div v-else class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nama Event</th>
              <th>Penyelenggara</th>
              <th>Tanggal</th>
              <th>Pendaftar</th>
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="e in daftarEvent" :key="e.id">
              <td>
                <div class="fw-bold text-navy">{{ e.name }}</div>
                <small class="text-muted">Akun: {{ e.owner?.name || '-' }}</small>
              </td>
              <td>{{ e.organizer }}</td>
              <td class="small">{{ formatDateRange(e.starts_at, e.ends_at) }}</td>
              <td class="small fw-semibold">{{ e.registrations_count ?? 0 }} / {{ e.quota_total ?? '-' }}</td>
              <td>
                <span class="badge rounded-pill" :class="e.status === 'dibuka' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'">
                  {{ e.status === 'dibuka' ? 'Dibuka' : 'Ditutup' }}
                </span>
              </td>
              <td class="text-end">
                <button type="button" @click="bukaModalHapus(e)" class="btn btn-sm btn-outline-danger" title="Hapus Event">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta.last_page > 1" class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-top small">
        <span class="text-muted">Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="currentPage <= 1" @click="muatEventAdmin(currentPage - 1)">Sebelumnya</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="currentPage >= meta.last_page" @click="muatEventAdmin(currentPage + 1)">Berikutnya</button>
        </div>
      </div>
    </div>

    <!-- Modal Hapus Event dengan Alasan -->
    <div v-if="eventHapus" class="modal d-block" style="background: rgba(0, 0, 0, 0.5);">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 p-3">
          <div class="modal-header border-0">
            <h5 class="modal-title fw-bold text-danger">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>Hapus Event Kampus?
            </h5>
            <button type="button" class="btn-close" @click="eventHapus = null"></button>
          </div>
          <div class="modal-body">
            <div v-if="errorHapus" class="alert alert-danger small py-2">{{ errorHapus }}</div>
            <div class="bg-light p-3 rounded-3 mb-3 small">
              <div><strong>Nama Event:</strong> {{ eventHapus.name }}</div>
              <div><strong>Penyelenggara:</strong> {{ eventHapus.organizer }}</div>
            </div>
            <p class="small text-muted">
              Event akan disembunyikan dari katalog dan daftar Tiket Saya, sementara datanya tetap tersimpan di database.
            </p>
            <div>
              <label class="form-label fw-bold small">Alasan Penghapusan * <small class="text-muted fw-normal">(min. 10 karakter)</small></label>
              <textarea v-model="alasanHapus" rows="3" class="form-control" placeholder="Contoh: Event dibatalkan oleh penyelenggara..."></textarea>
            </div>
          </div>
          <div class="modal-footer border-0">
            <button type="button" class="btn btn-light" @click="eventHapus = null" :disabled="hapusProses">Batal</button>
            <button type="button" class="btn btn-danger fw-semibold" :disabled="hapusProses" @click="konfirmasiHapus">
              {{ hapusProses ? 'Menghapus...' : 'Ya, Hapus Event' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.text-navy { color: #00236F; }
</style>
