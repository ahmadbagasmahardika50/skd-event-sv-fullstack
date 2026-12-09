<script setup>
import { computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import Navbar from './components/Navbar.vue'
import Footer from './components/Footer.vue'
import NavbarAdmin from './components/NavbarAdmin.vue'
import SidebarAdmin from './components/SidebarAdmin.vue'
import { authState, fetchMe, logoutAccount } from './services/auth.js'
import { getToken } from './services/api.js'

const route = useRoute()
const router = useRouter()

const IDLE_LIMIT_MS = 15 * 60 * 1000 // 15 menit
let idleTimer = null

function resetIdleTimer() {
  if (idleTimer) clearTimeout(idleTimer)
  if (!authState.user) return

  idleTimer = setTimeout(async () => {
    await logoutAccount()
    router.push({ path: '/masuk', query: { reason: 'timeout' } })
  }, IDLE_LIMIT_MS)
}

const isAdmin = computed(() => route.path.startsWith('/admin'))
const isPanitia = computed(() => route.path.startsWith('/panitia'))

const activeMenu = computed(() => {
  if (route.path === '/admin/panitia') return 'panitia'
  if (route.path === '/admin/user') return 'user'
  return 'event'
})

function pindahMenuAdmin(menu) {
  if (menu === 'panitia') router.push('/admin/panitia')
  else if (menu === 'user') router.push('/admin/user')
  else router.push('/admin')
}

async function handleLogout() {
  await logoutAccount()
  router.push('/masuk')
}

onMounted(() => {
  if (getToken() && !authState.initialized) {
    fetchMe()
  }

  ;['mousemove', 'keydown', 'click', 'scroll'].forEach((evt) =>
    window.addEventListener(evt, resetIdleTimer, { passive: true })
  )
  resetIdleTimer()
})

onUnmounted(() => {
  if (idleTimer) clearTimeout(idleTimer)
  ;['mousemove', 'keydown', 'click', 'scroll'].forEach((evt) =>
    window.removeEventListener(evt, resetIdleTimer)
  )
})
</script>

<template>
  <!-- Layout Panel Panitia -->
  <div v-if="isPanitia" class="d-flex flex-column min-vh-100">
    <NavbarAdmin role="panitia" :user="authState.user" @logout="handleLogout" />
    <main class="d-flex flex-grow-1">
      <RouterView />
    </main>
  </div>

  <!-- Layout Panel Superadmin -->
  <div v-else-if="isAdmin" class="d-flex flex-column min-vh-100">
    <NavbarAdmin role="superadmin" :user="authState.user" @logout="handleLogout" />
    <div class="d-flex flex-column flex-lg-row flex-grow-1">
      <SidebarAdmin :active-menu="activeMenu" @select-menu="pindahMenuAdmin" />
      <main class="d-flex flex-grow-1">
        <RouterView />
      </main>
    </div>
  </div>

  <!-- Layout Halaman User / Publik -->
  <div v-else class="d-flex flex-column min-vh-100">
    <Navbar v-if="!route.meta.tanpaNavbar" />

    <main class="flex-grow-1">
      <RouterView
        @back-home="router.push('/')"
        @search-suggestion="router.push('/')"
      />
    </main>

    <Footer v-if="!route.meta.tanpaFooter" />
  </div>
</template>