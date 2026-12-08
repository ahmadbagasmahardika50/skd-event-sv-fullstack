<script setup>
import { ref, watch, onMounted } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { formatDateId } from '../utils/format.js'

const daftarUser = ref([])
const kataKunci = ref('')
const loading = ref(true)
const errorMsg = ref('')

const modalDetailHapus = ref(null) // { user, affected_tickets }
const loadingDetail = ref(false)
const hapusProses = ref(false)
const errorHapus = ref('')

let filterTimer = null

async function muatUsers() {
  loading.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest('/admin/users', {
      params: { q: kataKunci.value.trim(), per_page: 50 },
    })
    daftarUser.value = res?.data || []
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat daftar akun peserta.')
  } finally {
    loading.value = false
  }
}

watch(kataKunci, () => {
  clearTimeout(filterTimer)
  filterTimer = setTimeout(muatUsers, 250)
})

async function bukaModalHapus(user) {
  errorHapus.value = ''
  loadingDetail.value = true
  modalDetailHapus.value = { user, affected_tickets: [] }
  try {
    const res = await apiRequest(`/admin/users/${user.id}`)
    modalDetailHapus.value = res?.data || { user, affected_tickets: [] }
  } catch (err) {
    errorHapus.value = extractErrorMessage(err, 'Gagal memuat rincian tiket terdampak.')
  } finally {
    loadingDetail.value = false
  }
}

async function konfirmasiHapus() {
  if (!modalDetailHapus.value?.user) return
  hapusProses.value = true
  errorHapus.value = ''
  try {
    await apiRequest(`/admin/users/${modalDetailHapus.value.user.id}`, {
      method: 'DELETE',
    })
    modalDetailHapus.value = null
    await muatUsers()
  } catch (err) {
    errorHapus.value = extractErrorMessage(err, 'Gagal menghapus akun user.')
  } finally {
    hapusProses.value = false
  }
}

onMounted(muatUsers)
</script>

<template>
  <div class="bg-light p-4 flex-grow-1">
    <div class="mb-4">
      <h4 class="fw-bold text-navy mb-1">Kelola Akun User Publik</h4>
      <p class="text-muted small mb-0">Daftar akun peserta yang terdaftar di database SV Event.</p>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
      <input v-model="kataKunci" type="search" class="form-control" placeholder="Cari nama atau email peserta..." />
    </div>

    <div v-if="errorMsg" class="alert alert-danger rounded-4 small mb-3">{{ errorMsg }}</div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <div v-if="loading" class="p-5 text-center">
        <div class="spinner-border text-primary mb-2" role="status"></div>
        <p class="text-muted small mb-0">Memuat akun peserta...</p>
      </div>

      <div v-else-if="daftarUser.length === 0" class="p-5 text-center text-muted small">
        Tidak ada akun peserta yang ditemukan.
      </div>

      <div v-else class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nama Peserta</th>
              <th>Email</th>
              <th>No. Telepon</th>
              <th>Tiket Aktif / Hadir</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="u in daftarUser" :key="u.id">
              <td class="fw-bold">{{ u.name }}</td>
              <td class="small text-muted">{{ u.email }}</td>
              <td class="small">{{ u.phone || '-' }}</td>
              <td class="fw-bold">{{ u.active_tickets_count ?? 0 }}</td>
              <td class="text-end">
                <button type="button" @click="bukaModalHapus(u)" class="btn btn-sm btn-outline-danger">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Konfirmasi Hapus User -->
    <div v-if="modalDetailHapus" class="modal d-block" style="background: rgba(0, 0, 0, 0.5);">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 p-3">
          <div class="modal-header border-0">
            <h5 class="modal-title fw-bold text-danger">Hapus Akun Peserta?</h5>
            <button type="button" class="btn-close" @click="modalDetailHapus = null"></button>
          </div>
          <div class="modal-body small">
            <div v-if="errorHapus" class="alert alert-danger py-2">{{ errorHapus }}</div>
            <div class="bg-light p-3 rounded-3 mb-3">
              <div><strong>Nama:</strong> {{ modalDetailHapus.user.name }}</div>
              <div><strong>Email:</strong> {{ modalDetailHapus.user.email }}</div>
            </div>

            <div v-if="loadingDetail" class="text-muted">Memeriksa tiket aktif terdampak...</div>
            <template v-else>
              <div v-if="modalDetailHapus.affected_tickets?.length" class="alert alert-warning mb-2">
                <div class="fw-bold mb-1">Tiket berikut akan dibatalkan otomatis &amp; kuotanya dikembalikan:</div>
                <ul class="mb-0 ps-3">
                  <li v-for="t in modalDetailHapus.affected_tickets" :key="t.ticket_no">
                    #{{ t.ticket_no }} — {{ t.event }} ({{ t.session }}, {{ formatDateId(t.start_at) }})
                  </li>
                </ul>
              </div>
              <p v-else class="text-muted mb-0">
                Akun ini tidak memiliki tiket aktif yang akan dibatalkan. Akun akan dinonaktifkan (soft delete).
              </p>
            </template>
          </div>
          <div class="modal-footer border-0">
            <button type="button" class="btn btn-light" @click="modalDetailHapus = null" :disabled="hapusProses">Batal</button>
            <button type="button" class="btn btn-danger fw-semibold" @click="konfirmasiHapus" :disabled="hapusProses || loadingDetail">
              {{ hapusProses ? 'Menghapus...' : 'Ya, Hapus Akun' }}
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
