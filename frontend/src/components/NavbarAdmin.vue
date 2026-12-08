<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  role: {
    type: String,
    default: 'superadmin' // 'superadmin' | 'panitia'
  },
  user: {
    type: Object,
    default: null
  }
})

const emit = defineEmits(['logout'])
const showModalLogout = ref(false)

const inisial = computed(() => {
  const name = props.user?.name?.trim()
  if (!name) return props.role === 'superadmin' ? 'AD' : 'PN'
  const parts = name.split(/\s+/)
  if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase()
  return (parts[0][0] + parts[1][0]).toUpperCase()
})

const labelAkun = computed(() => {
  if (props.user?.name) {
    return props.role === 'superadmin' ? `SUPERADMIN • ${props.user.name}` : props.user.name
  }
  return props.role === 'superadmin' ? 'SUPERADMIN' : 'PANITIA'
})

function konfirmasiLogout() {
  showModalLogout.value = false
  emit('logout')
}
</script>

<template>
  <nav class="navbar bg-white border-bottom px-3 px-lg-4 py-3 sticky-top">
    <div class="container-fluid">
      <!-- Logo Kiri -->
      <RouterLink to="/" class="d-flex align-items-center gap-2 text-decoration-none">
        <img
          src="../assets/logoawal.png"
          alt="Logo SV Event"
          style="height: 38px; width: auto; object-fit: contain;"
        />
        <div>
          <div class="fw-bold text-navy lh-1">SV Event Panel</div>
          <small class="text-muted">Sekolah Vokasi UNS</small>
        </div>
      </RouterLink>

      <!-- Info Akun & Tombol Logout Kanan -->
      <div class="d-flex align-items-center gap-3">
        <component
          :is="props.role === 'panitia' ? 'div' : 'RouterLink'"
          :to="props.role === 'panitia' ? undefined : '/pengaturanakun'"
          class="d-flex align-items-center gap-2 text-decoration-none"
          :title="props.role === 'panitia' ? undefined : 'Pengaturan Akun'"
        >
          <span class="avatar-inisial rounded-circle bg-navy text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0">
            {{ inisial }}
          </span>
          <div class="text-start d-none d-sm-block">
            <div class="small fw-bold text-navy lh-1">
              {{ labelAkun }}
            </div>
            <small class="text-muted">{{ props.user?.email || 'Sekolah Vokasi UNS' }}</small>
          </div>
        </component>

        <button
          type="button"
          @click="showModalLogout = true"
          class="btn btn-outline-danger btn-sm rounded-3"
          title="Keluar"
        >
          <i class="bi bi-box-arrow-right"></i>
        </button>
      </div>
    </div>
  </nav>

  <!-- Modal Konfirmasi Logout -->
  <div v-if="showModalLogout" class="modal d-block" style="background: rgba(0, 0, 0, 0.5);">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 p-3 shadow">
        <div class="modal-header border-0 pb-1">
          <h5 class="modal-title fw-bold text-navy">
            {{ props.role === 'superadmin' ? 'Keluar dari Panel SuperAdmin?' : 'Keluar dari Panel Panitia?' }}
          </h5>
          <button type="button" class="btn-close" @click="showModalLogout = false"></button>
        </div>

        <div class="modal-body text-muted small">
          <template v-if="props.role === 'superadmin'">
            Sesi akun <strong>{{ props.user?.name || 'SUPERADMIN' }}</strong> Sekolah Vokasi UNS akan diakhiri. Anda harus masuk kembali menggunakan email dan kata sandi administrator untuk mengelola sistem.
          </template>
          <template v-else>
            Sesi akun <strong>{{ props.user?.name || 'PANITIA' }}</strong> Sekolah Vokasi UNS akan diakhiri. Anda harus masuk kembali menggunakan email dan kata sandi panitia untuk mengelola event.
          </template>
        </div>

        <div class="modal-footer border-0 pt-1">
          <button type="button" class="btn btn-light fw-semibold" @click="showModalLogout = false">
            Batal
          </button>
          <button type="button" class="btn btn-danger fw-semibold" @click="konfirmasiLogout">
            <i class="bi bi-box-arrow-right me-1"></i> Ya, Keluar
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.bg-navy {
  background-color: #00236F;
}
.text-navy {
  color: #00236F;
}
.avatar-inisial {
  width: 36px;
  height: 36px;
  font-size: 0.8rem;
  line-height: 1;
}
</style>
