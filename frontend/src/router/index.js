import { createRouter, createWebHistory } from 'vue-router'
import { authState, fetchMe } from '../services/auth.js'
import { getToken } from '../services/api.js'

// === Halaman User ===
import Beranda1 from '../components/Beranda1.vue'
import Daftar from '../components/Daftar.vue'
import Masuk from '../components/Masuk.vue'
import Sandi from '../components/Sandi.vue'
import PengaturanAkun from '../components/PengaturanAkun.vue'
import DetailEvent from '../components/DetailEvent.vue'
import HalamanTiket from '../components/HalamanTiket.vue'
import LihatDetailTiket from '../components/LihatDetailTiket.vue'

// === Halaman Panitia, Superadmin & Error ===
import DashboardPanitia from '../components/DashboardPanitia.vue'
import KelolaEvent from '../components/KelolaEvent.vue'
import KelolaAkunPanitia from '../components/KelolaAkunPanitia.vue'
import KelolaAkunUser from '../components/KelolaAkunUser.vue'
import LogKeamanan from '../components/LogKeamanan.vue'
import Forbidden403 from '../components/Forbidden403.vue'
import NotFound404 from '../components/NotFound404.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    // Rute User & Publik
    { path: '/', name: 'beranda', component: Beranda1 },
    { path: '/masuk', name: 'masuk', component: Masuk, meta: { tanpaNavbar: true, tanpaFooter: true, guestOnly: true } },
    { path: '/daftar', name: 'daftar', component: Daftar, meta: { tanpaNavbar: true, tanpaFooter: true, guestOnly: true } },
    { path: '/sandi', name: 'sandi', component: Sandi, meta: { tanpaNavbar: true, tanpaFooter: true } },
    { path: '/pengaturanakun', name: 'pengaturanakun', component: PengaturanAkun, meta: { tanpaNavbar: true, requiresAuth: true } },
    { path: '/detailevent/:id', name: 'detailevent', component: DetailEvent },
    { path: '/tiketsaya', name: 'tiketsaya', component: HalamanTiket, meta: { requiresAuth: true, roles: ['peserta'] } },
    { path: '/detailtiket/:id', name: 'detailtiket', component: LihatDetailTiket, meta: { requiresAuth: true, roles: ['peserta'] } },

    // Rute Panel Panitia & Superadmin
    { path: '/panitia', name: 'panitia', component: DashboardPanitia, meta: { tanpaNavbar: true, tanpaFooter: true, requiresAuth: true, roles: ['panitia'] } },
    { path: '/admin', name: 'admin-event', component: KelolaEvent, meta: { tanpaNavbar: true, tanpaFooter: true, requiresAuth: true, roles: ['super_admin'] } },
    { path: '/admin/panitia', name: 'admin-panitia', component: KelolaAkunPanitia, meta: { tanpaNavbar: true, tanpaFooter: true, requiresAuth: true, roles: ['super_admin'] } },
    { path: '/admin/user', name: 'admin-user', component: KelolaAkunUser, meta: { tanpaNavbar: true, tanpaFooter: true, requiresAuth: true, roles: ['super_admin'] } },
    { path: '/admin/logs', name: 'admin-logs', component: LogKeamanan, meta: { tanpaNavbar: true, tanpaFooter: true, requiresAuth: true, roles: ['super_admin'] } },

    // Rute Halaman Status / Error
    { path: '/403', name: 'forbidden', component: Forbidden403, meta: { tanpaNavbar: true, tanpaFooter: true } },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFound404, meta: { tanpaNavbar: true, tanpaFooter: true } }
  ]
})

router.beforeEach(async (to) => {
  if (!authState.initialized && getToken()) {
    await fetchMe()
  } else if (!authState.initialized) {
    authState.initialized = true
  }

  const user = authState.user

  if (to.meta.requiresAuth && !user) {
    return { path: '/masuk', query: { redirect: to.fullPath } }
  }

  if (to.meta.roles && user && !to.meta.roles.includes(user.role)) {
    return { path: '/403', query: { from: to.fullPath } }
  }

  if (to.meta.guestOnly && user) {
    if (user.role === 'super_admin') return { path: '/admin' }
    if (user.role === 'panitia') return { path: '/panitia' }
    return { path: '/' }
  }

  return true
})

export default router