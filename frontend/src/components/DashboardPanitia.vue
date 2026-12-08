<script setup>
import { ref, computed, onMounted } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { authState } from '../services/auth.js'
import { formatDateRange, resolvePosterUrl } from '../utils/format.js'
import PresensiPeserta from './PresensiPeserta.vue'
import FormBuatEvent from './FormBuatEvent.vue'
import FormEditEvent from './FormEditEvent.vue'

const daftarEvent = ref([])
const loading = ref(true)
const errorMsg = ref('')
const tabAktif = ref('semua')
const eventPresensi = ref(null)
const eventEditId = ref(null)
const modeBuatEvent = ref(false)

// State Modal Hapus
const eventHapus = ref(null)
const setujuHapus = ref(false)
const hapusProses = ref(false)
const errorHapus = ref('')

async function muatEventPanitia() {
  loading.value = true
  errorMsg.value = ''
  try {
    const res = await apiRequest('/panitia/events', {
      params: { per_page: 50 },
    })
    daftarEvent.value = res?.data || []
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat daftar event panitia.')
    daftarEvent.value = []
  } finally {
    loading.value = false
  }
}

const eventTersaring = computed(() => {
  if (tabAktif.value === 'dibuka') return daftarEvent.value.filter((e) => e.status === 'dibuka')
  if (tabAktif.value === 'ditutup') return daftarEvent.value.filter((e) => e.status === 'ditutup')
  return daftarEvent.value
})

function hitungPersen(terisi, kapasitas) {
  return kapasitas ? Math.min(100, Math.round((terisi / kapasitas) * 100)) : 0
}

function terisiCount(item) {
  if (item.registrations_count !== undefined && item.registrations_count !== null) {
    return item.registrations_count
  }
  const total = item.quota_total ?? 0
  const sisa = item.quota_remaining ?? 0
  return Math.max(0, total - sisa)
}

function warnaKuota(terisi, kapasitas) {
  const persen = hitungPersen(terisi, kapasitas)
  if (persen >= 80) return 'bg-danger'
  if (persen >= 50) return 'bg-warning'
  return 'bg-success'
}

function bukaModalHapus(event) {
  eventHapus.value = event
  setujuHapus.value = false
  errorHapus.value = ''
}

async function konfirmasiHapus() {
  if (!eventHapus.value || !setujuHapus.value) return
  hapusProses.value = true
  errorHapus.value = ''
  try {
    await apiRequest(`/panitia/events/${eventHapus.value.id}`, {
      method: 'DELETE',
    })
    eventHapus.value = null
    await muatEventPanitia()
  } catch (err) {
    errorHapus.value = extractErrorMessage(err, 'Gagal menghapus event.')
  } finally {
    hapusProses.value = false
  }
}

async function tambahEventBaru() {
  modeBuatEvent.value = false
  await muatEventPanitia()
}

async function simpanEditEvent() {
  eventEditId.value = null
  await muatEventPanitia()
}

onMounted(muatEventPanitia)
</script>

<template>
  <PresensiPeserta
    v-if="eventPresensi"
    :event-id="eventPresensi.id"
    :event-title="eventPresensi.name"
    @back="eventPresensi = null; muatEventPanitia()"
  />
  <FormEditEvent
    v-else-if="eventEditId"
    :event-id="eventEditId"
    @cancel="eventEditId = null"
    @save="simpanEditEvent"
  />
  <FormBuatEvent
    v-else-if="modeBuatEvent"
    @cancel="modeBuatEvent = false"
    @publish="tambahEventBaru"
  />

  <div v-else class="bg-light py-4 flex-grow-1">
    <div class="container">
      <!-- Header -->
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h3 class="fw-bold text-navy mb-1">Event {{ authState.user?.name || 'Panitia' }}</h3>
          <p class="text-muted mb-0">Kelola daftar agenda yang dibuat oleh akun penyelenggara Anda.</p>
        </div>
        <button type="button" @click="modeBuatEvent = true" class="btn btn-amber fw-bold px-4 py-2 rounded-3">
          <i class="bi bi-plus-circle me-1"></i> Buat Event Baru
        </button>
      </div>

      <!-- Filter Tab -->
      <div class="d-flex gap-2 mb-4">
        <button type="button" @click="tabAktif = 'semua'" class="btn btn-sm rounded-3 fw-semibold" :class="tabAktif === 'semua' ? 'btn-navy text-white' : 'btn-white border'">
          Semua Event ({{ daftarEvent.length }})
        </button>
        <button type="button" @click="tabAktif = 'dibuka'" class="btn btn-sm rounded-3 fw-semibold" :class="tabAktif === 'dibuka' ? 'btn-navy text-white' : 'btn-white border'">
          Dibuka ({{ daftarEvent.filter((e) => e.status === 'dibuka').length }})
        </button>
        <button type="button" @click="tabAktif = 'ditutup'" class="btn btn-sm rounded-3 fw-semibold" :class="tabAktif === 'ditutup' ? 'btn-navy text-white' : 'btn-white border'">
          Ditutup ({{ daftarEvent.filter((e) => e.status === 'ditutup').length }})
        </button>
      </div>

      <div v-if="errorMsg" class="alert alert-danger rounded-4 mb-4">
        {{ errorMsg }}
      </div>

      <div v-if="loading" class="bg-white rounded-4 p-5 text-center border shadow-sm">
        <div class="spinner-border text-primary mb-2" role="status"></div>
        <p class="text-muted small mb-0">Memuat event panitia...</p>
      </div>

      <div v-else-if="eventTersaring.length === 0" class="bg-white rounded-4 p-5 text-center border shadow-sm">
        <p class="fw-bold text-navy mb-1">Belum ada event di kategori ini</p>
        <p class="text-muted small mb-3">Klik "Buat Event Baru" untuk menerbitkan agenda baru.</p>
      </div>

      <!-- Grid Kartu Event -->
      <div v-else class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <div v-for="item in eventTersaring" :key="item.id" class="col">
          <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
            <div
              class="banner-box p-3 text-white d-flex flex-column justify-content-between"
              :style="resolvePosterUrl(item.poster_url) ? {
                backgroundImage: `linear-gradient(to top, rgba(4, 26, 77, 0.92) 10%, rgba(4, 26, 77, 0.25) 100%), url(${resolvePosterUrl(item.poster_url)})`,
                backgroundSize: 'cover',
                backgroundPosition: 'center'
              } : {}"
            >
              <div class="text-end">
                <span class="badge rounded-pill" :class="item.status === 'dibuka' ? 'bg-success' : 'bg-secondary'">
                  {{ item.status === 'dibuka' ? 'Dibuka' : 'Ditutup' }}
                </span>
              </div>
              <small class="fw-bold">{{ item.organizer }}</small>
            </div>

            <div class="card-body p-4 d-flex flex-column justify-content-between">
              <div>
                <h5 class="fw-bold text-navy mb-2">{{ item.name }}</h5>
                <p class="small text-muted mb-1"><i class="bi bi-calendar me-2 text-navy"></i>{{ formatDateRange(item.starts_at, item.ends_at) }}</p>
                <p class="small text-muted mb-3"><i class="bi bi-geo-alt me-2 text-warning"></i>{{ item.venue }}</p>

                <div class="bg-soft-blue p-2 rounded-3 mb-3">
                  <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Kapasitas Kursi</span>
                    <span class="fw-bold text-navy">{{ terisiCount(item) }} / {{ item.quota_total ?? 0 }} ({{ hitungPersen(terisiCount(item), item.quota_total ?? 0) }}%)</span>
                  </div>
                  <div class="progress rounded-pill">
                    <div
                      class="progress-bar rounded-pill"
                      :class="warnaKuota(terisiCount(item), item.quota_total ?? 0)"
                      :style="{ width: hitungPersen(terisiCount(item), item.quota_total ?? 0) + '%' }"
                    ></div>
                  </div>
                </div>
              </div>

              <div class="d-flex gap-2">
                <button type="button" @click="eventPresensi = item" class="btn btn-navy text-white flex-grow-1 fw-semibold rounded-3">
                  <i class="bi bi-person-check me-1"></i> {{ item.status === 'dibuka' ? 'Buka Presensi' : 'Lihat Presensi' }}
                </button>
                <button type="button" @click="eventEditId = item.id" class="btn btn-light border rounded-3" title="Edit Event">
                  <i class="bi bi-gear"></i>
                </button>
                <button type="button" @click="bukaModalHapus(item)" class="btn btn-outline-danger rounded-3" title="Hapus Event">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Hapus Event -->
    <div v-if="eventHapus" class="modal d-block" style="background: rgba(0, 0, 0, 0.5);">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 p-3">
          <div class="modal-header border-0">
            <h5 class="modal-title fw-bold text-danger">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>Hapus Event?
            </h5>
            <button type="button" class="btn-close" @click="eventHapus = null"></button>
          </div>
          <div class="modal-body">
            <div v-if="errorHapus" class="alert alert-danger small py-2">{{ errorHapus }}</div>
            <div class="bg-light p-3 rounded-3 mb-3 small">
              <div><strong>Nama Event:</strong> {{ eventHapus.name }}</div>
              <div><strong>Penyelenggara:</strong> {{ eventHapus.organizer }}</div>
            </div>
            <div class="alert alert-warning small">
              Event akan disembunyikan dari katalog dan daftar Tiket Saya, sementara data riwayatnya tetap tersimpan di database.
            </div>
            <div class="form-check">
              <input id="cekHapus" v-model="setujuHapus" type="checkbox" class="form-check-input" />
              <label for="cekHapus" class="form-check-label small">Saya memahami dan menyetujui penghapusan event ini.</label>
            </div>
          </div>
          <div class="modal-footer border-0">
            <button type="button" class="btn btn-light" @click="eventHapus = null" :disabled="hapusProses">Batal</button>
            <button type="button" class="btn btn-danger fw-semibold" :disabled="!setujuHapus || hapusProses" @click="konfirmasiHapus">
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
.btn-navy { background-color: #00236F; }
.btn-amber { background-color: rgb(254, 166, 25); color: rgb(88, 60, 16); }
.bg-soft-blue { background-color: #E5EEFF; }
.banner-box {
  height: 140px;
  background: linear-gradient(120deg, #041a4d 0%, #1746a2 100%);
}
.progress {
  height: 8px;
  background-color: #CBD5E1;
  box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.12);
}
</style>
