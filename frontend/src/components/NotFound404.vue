<script setup>
const emit = defineEmits(['back-home', 'search-suggestion'])
</script>

<template>
  <div class="min-vh-100 bg-light d-flex align-items-center justify-content-center p-3">
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 620px;">
      <div class="mb-3">
        <span class="badge rounded-pill bg-primary-subtle text-navy px-3 py-2">
          <i class="bi bi-search me-1"></i> Status: Halaman Kosong &bull; ERR_PAGE_NOT_FOUND
        </span>
      </div>
      <h1 class="display-1 fw-bold text-navy mb-2">404</h1>
      <h4 class="fw-bold mb-2">Waduh! Halaman Tidak Ditemukan</h4>
      <p class="text-muted mb-4">
        Tautan agenda yang Anda tuju mungkin sudah kedaluwarsa, dihapus oleh panitia, atau alamat URL salah ketik.
      </p>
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
