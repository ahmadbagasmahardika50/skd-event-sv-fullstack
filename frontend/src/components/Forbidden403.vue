<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { apiRequest, getToken } from '../services/api.js'

const emit = defineEmits(['back-home'])
const route = useRoute()

onMounted(() => {
  if (getToken()) {
    apiRequest('/security-logs/forbidden-view', {
      method: 'POST',
      body: { attempted_path: route.query.from || '/403' },
      skipAuthRedirect: true,
    }).catch(() => {})
  }
})
</script>

<template>
  <div class="min-vh-100 bg-light d-flex align-items-center justify-content-center p-3">
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 620px;">
      <div class="mb-3">
        <span class="badge rounded-pill bg-danger-subtle text-danger px-3 py-2">
          <i class="bi bi-lock-fill me-1"></i> Status: Akses Ditolak &bull; ERR_FORBIDDEN_403
        </span>
      </div>
      <h1 class="display-1 fw-bold text-warning mb-2">403</h1>
      <h4 class="fw-bold mb-2">Akses Ditolak! Area Khusus Terbatas</h4>
      <p class="text-muted mb-4">
        Halaman atau fungsi ini hanya dapat diakses oleh Panitia Penyelenggara atau SuperAdmin Sekolah Vokasi UNS.
      </p>
      <div class="bg-light rounded-3 p-3 text-start small mb-4">
        <div class="fw-bold mb-1"><i class="bi bi-shield-check text-warning me-1"></i> Informasi Hak Akses:</div>
        <ul class="mb-0 ps-3 text-muted">
          <li>Masuk menggunakan akun Panitia resmi program studi untuk mengelola event.</li>
          <li>Gunakan akun Pengguna Publik untuk mendaftar sebagai peserta seminar.</li>
        </ul>
      </div>
      <div>
        <button type="button" @click="emit('back-home')" class="btn btn-navy text-white fw-semibold px-4 py-2 rounded-3">
          <i class="bi bi-house-door me-1"></i> Kembali ke Beranda Event
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.text-navy { color: #00236F; }
.btn-navy { background-color: #00236F; }
</style>