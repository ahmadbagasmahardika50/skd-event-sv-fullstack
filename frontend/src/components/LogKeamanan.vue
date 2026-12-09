<template>
  <div class="container-fluid py-4 px-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h3 class="mb-1 fw-bold">Log Keamanan &amp; Monitoring</h3>
        <p class="text-muted mb-0 small">Audit aktivitas autentikasi, akses terlarang, pembatasan request, dan error sistem</p>
      </div>
      <div class="d-flex gap-2">
        <router-link to="/admin" class="btn btn-outline-secondary btn-sm">Kelola Event</router-link>
        <router-link to="/admin/panitia" class="btn btn-outline-secondary btn-sm">Kelola Panitia</router-link>
        <router-link to="/admin/user" class="btn btn-outline-secondary btn-sm">Kelola User</router-link>
      </div>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Total Log Tercatat</div>
            <div class="fs-4 fw-bold">{{ summary.total }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Login Gagal (401)</div>
            <div class="fs-4 fw-bold text-danger">{{ summary.login_failed }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Akses Terlarang (401/403)</div>
            <div class="fs-4 fw-bold text-warning">{{ summary.forbidden }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Rate Limit / Error</div>
            <div class="fs-4 fw-bold text-dark">{{ summary.rate_limited + summary.system_error }}</div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div class="d-flex flex-wrap gap-2">
          <select v-model="eventType" @change="loadLogs" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Jenis Kejadian</option>
            <option value="login_success">Login Berhasil (200)</option>
            <option value="login_failed">Login Gagal (401)</option>
            <option value="logout">Logout (200)</option>
            <option value="unauthorized">Tanpa Autentikasi (401)</option>
            <option value="forbidden">Akses Terlarang (403)</option>
            <option value="rate_limited">Rate Limited (429)</option>
            <option value="system_error">Error Sistem (500)</option>
          </select>
          <input
            v-model="search"
            @keyup.enter="loadLogs"
            type="text"
            class="form-control form-control-sm"
            style="width: 240px;"
            placeholder="Cari email, IP, atau endpoint..."
          />
        </div>
        <button @click="loadLogs" class="btn btn-primary btn-sm" :disabled="loading">
          {{ loading ? 'Memuat...' : 'Muat Ulang Log' }}
        </button>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Waktu</th>
              <th>Kejadian</th>
              <th>Email / User</th>
              <th>IP Address</th>
              <th>Endpoint</th>
              <th>Status</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="7" class="text-center py-4 text-muted">Memuat data log keamanan...</td>
            </tr>
            <tr v-else-if="logs.length === 0">
              <td colspan="7" class="text-center py-4 text-muted">Tidak ada data log ditemukan.</td>
            </tr>
            <tr v-for="log in logs" :key="log.id">
              <td class="text-nowrap small">{{ new Date(log.created_at).toLocaleString('id-ID') }}</td>
              <td>
                <span class="badge" :class="badgeClass(log.event_type)">{{ log.event_type }}</span>
              </td>
              <td class="small">{{ log.email || '-' }}</td>
              <td class="small font-monospace">{{ log.ip_address || '-' }}</td>
              <td class="small font-monospace">{{ log.method }} {{ log.endpoint }}</td>
              <td>
                <span class="badge" :class="log.status_code >= 400 ? 'bg-danger' : 'bg-success'">
                  {{ log.status_code }}
                </span>
              </td>
              <td class="small">{{ log.description }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { apiRequest } from '../services/api.js'

const logs = ref([])
const summary = ref({ total: 0, login_failed: 0, forbidden: 0, rate_limited: 0, system_error: 0 })
const loading = ref(false)
const eventType = ref('')
const search = ref('')

function badgeClass(type) {
  if (type === 'login_success' || type === 'logout') return 'bg-success'
  if (type === 'login_failed' || type === 'system_error') return 'bg-danger'
  if (type === 'forbidden' || type === 'unauthorized' || type === 'rate_limited') return 'bg-warning text-dark'
  return 'bg-secondary'
}

async function loadLogs() {
  loading.value = true
  try {
    const res = await apiRequest('/admin/security-logs', {
      params: { event_type: eventType.value, search: search.value }
    })
    logs.value = res?.data?.logs || []
    summary.value = res?.data?.summary || summary.value
  } finally {
    loading.value = false
  }
}

onMounted(loadLogs)
</script>