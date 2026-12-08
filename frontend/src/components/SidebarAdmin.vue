<script setup>
defineProps({
  activeMenu: { type: String, default: 'event' }
})

const emit = defineEmits(['select-menu'])

const menuList = [
  { id: 'event', label: 'Kelola Event', icon: 'bi-calendar-event' },
  { id: 'panitia', label: 'Akun Panitia', icon: 'bi-person-badge' },
  { id: 'user', label: 'Akun User', icon: 'bi-people' }
]
</script>

<template>
  <aside class="bg-white border-end p-3" style="min-width: 240px;">
    <small class="text-uppercase text-muted fw-bold d-block px-2 mb-2">Menu Superadmin</small>
    <div class="d-flex flex-lg-column gap-2">
      <button
        v-for="menu in menuList"
        :key="menu.id"
        type="button"
        @click="emit('select-menu', menu.id)"
        class="btn text-start d-flex align-items-center gap-2 rounded-3 fw-semibold"
        :class="activeMenu === menu.id ? 'btn-navy text-white' : 'btn-light text-dark'"
      >
        <i :class="['bi', menu.icon]"></i>
        <span>{{ menu.label }}</span>
      </button>
    </div>
  </aside>
</template>

<style scoped>
.btn-navy {
  background-color: #00236F;
}
</style>