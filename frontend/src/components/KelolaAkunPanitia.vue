<script setup>
import { ref, watch, onMounted } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'

const daftarPanitia = ref([])
const kataKunci = ref('')
const loading = ref(true)
const errorMsg = ref('')

const modalTambah = ref(false)
const namaBaru = ref('')
const emailBaru = ref('')
const sandiBaru = ref('')
const konfirmasiSandi = ref('')
const lihatSandi = ref(false)
const lihatKonfirmasi = ref(false)
const tambahProses = ref(false)
const errorTambah = ref('')

const panitiaHapus = ref(null)
const hapusProses = ref(false)
const errorHapus = ref('')

let filterTimer = null

async function muatPanitia() {
  loading.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest('/admin/panitia', {
      params: { q: kataKunci.value.trim(), per_page: 50 },
    })
    daftarPanitia.value = res?.data || []
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat daftar akun panitia.')
  } finally {
    loading.value = false
  }
}

watch(kataKunci, () => {
  clearTimeout(filterTimer)
  filterTimer = setTimeout(muatPanitia, 250)
})

function bukaModalTambah() {
  namaBaru.value = ''
  emailBaru.value = ''
  sandiBaru.value = ''
  konfirmasiSandi.value = ''
  lihatSandi.value = false
  lihatKonfirmasi.value = false
  errorTambah.value = ''
  modalTambah.value = true
}

async function simpanPanitia() {
  errorTambah.value = ''
  if (!namaBaru.value.trim() || !emailBaru.value.trim() || !sandiBaru.value || !konfirmasiSandi.value) {
    errorTambah.value = 'Semua kolom wajib diisi.'
    return
  }
  if (
    sandiBaru.value.length < 8 ||
    !/[A-Z]/.test(sandiBaru.value) ||
    !/[0-9]/.test(sandiBaru.value) ||
    !/[^A-Za-z0-9]/.test(sandiBaru.value)
  ) {
    errorTambah.value = 'Kata sandi minimal 8 karakter dan mengandung huruf kapital, angka, serta simbol.'
    return
  }
  if (sandiBaru.value !== konfirmasiSandi.value) {
    errorTambah.value = 'Konfirmasi kata sandi baru belum cocok.'
    return
  }

  tambahProses.value = true
  try {
    await apiRequest('/admin/panitia', {
      method: 'POST',
      body: {
        name: namaBaru.value.trim(),
        email: emailBaru.value.trim().toLowerCase(),
        password: sandiBaru.value,
        password_confirmation: konfirmasiSandi.value,
      },
    })
    modalTambah.value = false
    await muatPanitia()
  } catch (err) {
    errorTambah.value = extractErrorMessage(err, 'Gagal menambahkan akun panitia.')
  } finally {
    tambahProses.value = false
  }
}

function bukaModalHapus(panitia) {
  panitiaHapus.value = panitia
  errorHapus.value = ''
}

async function konfirmasiHapus() {
  if (!panitiaHapus.value) return
  hapusProses.value = true
  errorHapus.value = ''
  try {
    await apiRequest(`/admin/panitia/${panitiaHapus.value.id}`, {
      method: 'DELETE',
    })
    panitiaHapus.value = null
    await muatPanitia()
  } catch (err) {
    errorHapus.value = extractErrorMessage(err, 'Gagal menghapus akun panitia.')
  } finally {
    hapusProses.value = false
  }
}

onMounted(muatPanitia)
</script>

<template>
  <div class="bg-light p-4 flex-grow-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <h4 class="fw-bold text-navy mb-1">Kelola Akun Panitia</h4>
        <p class="text-muted small mb-0">Atur akun pengelola event tiap himpunan atau program studi.</p>
      </div>
      <button type="button" @click="bukaModalTambah" class="btn btn-navy text-white fw-semibold rounded-3">
        <i class="bi bi-person-plus me-1"></i> Tambah Akun Panitia
      </button>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
      <input v-model="kataKunci" type="search" class="form-control" placeholder="Cari nama panitia atau email..." />
    </div>

    <div v-if="errorMsg" class="alert alert-danger rounded-4 small mb-3">{{ errorMsg }}</div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <div v-if="loading" class="p-5 text-center">
        <div class="spinner-border text-primary mb-2" role="status"></div>
        <p class="text-muted small mb-0">Memuat akun panitia...</p>
      </div>

      <div v-else-if="daftarPanitia.length === 0" class="p-5 text-center text-muted small">
        Belum ada akun panitia yang ditemukan.
      </div>

      <div v-else class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nama Akun / Penyelenggara</th>
              <th>Email</th>
              <th>Event Dibuka</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in daftarPanitia" :key="p.id">
              <td class="fw-bold">{{ p.name }}</td>
              <td class="small text-muted">{{ p.email }}</td>
              <td>
                <span class="badge rounded-pill" :class="(p.open_events_count ?? 0) > 0 ? 'bg-primary-subtle text-navy' : 'bg-secondary-subtle text-secondary'">
                  {{ p.open_events_count ?? 0 }} Event Aktif
                </span>
              </td>
              <td class="text-end">
                <button type="button" @click="bukaModalHapus(p)" class="btn btn-sm btn-outline-danger">
                  <i class="bi bi-trash me-1"></i> Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Tambah Panitia -->
    <div v-if="modalTambah" class="modal d-block" style="background: rgba(0, 0, 0, 0.5);">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 p-3">
          <div class="modal-header border-0">
            <h5 class="modal-title fw-bold text-navy">Tambah Akun Panitia Baru</h5>
            <button type="button" class="btn-close" @click="modalTambah = false"></button>
          </div>
          <form @submit.prevent="simpanPanitia">
            <div class="modal-body">
              <div v-if="errorTambah" class="alert alert-danger small py-2 rounded-3">{{ errorTambah }}</div>
              <div class="mb-3">
                <label class="form-label fw-bold">Nama Organisasi / Panitia *</label>
                <input v-model="namaBaru" type="text" class="form-control" placeholder="Contoh: Panitia D4 STARTIKA" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-bold">Email Resmi *</label>
                <input v-model="emailBaru" type="email" class="form-control" placeholder="panitia@gmail.com" required />
              </div>
              <div class="mb-3">
                <label for="inputSandiPanitia" class="form-label fw-bold">Kata Sandi *</label>
                <div class="input-group">
                  <input
                    v-model="sandiBaru"
                    :type="lihatSandi ? 'text' : 'password'"
                    class="form-control border-end-0"
                    id="inputSandiPanitia"
                    placeholder="Contoh: SandiBaru#123"
                    required
                  />
                  <button class="input-group-text bg-white border-start-0 text-muted" type="button" @click="lihatSandi = !lihatSandi">
                    <i :class="lihatSandi ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                  </button>
                </div>
              </div>
              <div class="mb-3">
                <label for="inputKonfirmasiPanitia" class="form-label fw-bold">Konfirmasi Kata Sandi *</label>
                <div class="input-group">
                  <input
                    v-model="konfirmasiSandi"
                    :type="lihatKonfirmasi ? 'text' : 'password'"
                    class="form-control border-end-0"
                    id="inputKonfirmasiPanitia"
                    placeholder="Konfirmasi Kata Sandi"
                    required
                  />
                  <button class="input-group-text bg-white border-start-0 text-muted" type="button" @click="lihatKonfirmasi = !lihatKonfirmasi">
                    <i :class="lihatKonfirmasi ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                  </button>
                </div>
              </div>
              <button type="button" class="btn-minimal d-flex align-items-center rounded-2 gap-3 py-2 px-3 border-0 w-100 text-start">
                <i class="bi bi-info-circle fs-5 text-primary"></i>
                <span class="text-muted small">Minimal 8 karakter, mengandung huruf kapital, angka, dan simbol</span>
              </button>
            </div>
            <div class="modal-footer border-0">
              <button type="button" class="btn btn-light" @click="modalTambah = false" :disabled="tambahProses">Batal</button>
              <button type="submit" class="btn btn-navy text-white fw-semibold" :disabled="tambahProses">
                {{ tambahProses ? 'Menyimpan...' : 'Simpan Akun' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal Hapus Panitia -->
    <div v-if="panitiaHapus" class="modal d-block" style="background: rgba(0, 0, 0, 0.5);">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 p-3">
          <div class="modal-header border-0">
            <h5 class="modal-title fw-bold text-danger">Hapus Akun Panitia?</h5>
            <button type="button" class="btn-close" @click="panitiaHapus = null"></button>
          </div>
          <div class="modal-body small">
            <div v-if="errorHapus" class="alert alert-danger py-2">{{ errorHapus }}</div>
            <p class="mb-2">
              Akun <strong>{{ panitiaHapus.name }}</strong> ({{ panitiaHapus.email }}) tidak akan bisa login lagi.
            </p>
            <p class="text-muted mb-0">
              Penghapusan ditolak jika akun masih memiliki event berstatus Dibuka.
            </p>
          </div>
          <div class="modal-footer border-0">
            <button type="button" class="btn btn-light" @click="panitiaHapus = null" :disabled="hapusProses">Batal</button>
            <button type="button" class="btn btn-danger fw-semibold" @click="konfirmasiHapus" :disabled="hapusProses">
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
.btn-navy { background-color: #00236F; }

/* Sembunyikan ikon mata bawaan Edge/Chrome agar tidak dobel */
input[type="password"]::-ms-reveal,
input[type="password"]::-ms-clear {
  display: none;
}
</style>
