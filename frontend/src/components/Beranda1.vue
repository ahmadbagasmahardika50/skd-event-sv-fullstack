<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { apiRequest, extractErrorMessage } from '../services/api.js'
import { formatDateRange, resolvePosterUrl } from '../utils/format.js'

const kataKunci = ref('')
const prodiTerpilih = ref('')
const kategoriTerpilih = ref('')
const tanggalTerpilih = ref('')

const semuaEvent = ref([])
const daftarProdiApi = ref([])
const loading = ref(true)
const errorMsg = ref('')

const fokusProdi = ref(false)
const fokusKategori = ref(false)
const daftarKategori = ['Mahasiswa', 'Umum']

let filterTimer = null

async function muatProdi() {
  try {
    const res = await apiRequest('/study-programs')
    daftarProdiApi.value = (res?.data || []).map((p) => p.name)
  } catch {
    daftarProdiApi.value = []
  }
}

async function muatEvent() {
  loading.value = true
  errorMsg.value = ''
  try {
    const targetParam =
      kategoriTerpilih.value === 'Mahasiswa'
        ? 'MAHASISWA'
        : kategoriTerpilih.value === 'Umum'
          ? 'SEMUA'
          : ''

    const res = await apiRequest('/events', {
      params: {
        q: kataKunci.value.trim(),
        organizer: prodiTerpilih.value.trim(),
        target_peserta: targetParam,
        date: tanggalTerpilih.value,
        per_page: 50,
      },
    })
    semuaEvent.value = res?.data || []
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Gagal memuat daftar event.')
    semuaEvent.value = []
  } finally {
    loading.value = false
  }
}

watch([kataKunci, prodiTerpilih, kategoriTerpilih, tanggalTerpilih], () => {
  clearTimeout(filterTimer)
  filterTimer = setTimeout(() => {
    muatEvent()
  }, 250)
})

function jalankanPencarian() {
  clearTimeout(filterTimer)
  muatEvent()
  const target = document.getElementById('daftar-agenda')
  if (target) {
    target.scrollIntoView({ behavior: 'smooth' })
  }
}

function resetFilter() {
  kataKunci.value = ''
  prodiTerpilih.value = ''
  kategoriTerpilih.value = ''
  tanggalTerpilih.value = ''
}

function kategoriBadges(targetPeserta) {
  return targetPeserta === 'MAHASISWA' ? ['Mahasiswa'] : ['Mahasiswa', 'Umum']
}

function hitungPersenKuota(tersisa, total) {
  if (!total) return 0
  const terisi = Math.max(0, total - tersisa)
  return Math.min(100, Math.round((terisi / total) * 100))
}

function warnaKuota(tersisa, total) {
  if (tersisa <= 0) return 'bg-danger'
  const persenTerisi = hitungPersenKuota(tersisa, total)
  if (persenTerisi >= 80) return 'bg-danger'
  if (persenTerisi >= 50) return 'bg-warning'
  return 'bg-success'
}

const agendaMendatang = computed(() =>
  semuaEvent.value.filter((item) => item.status === 'dibuka')
)

const riwayatAgenda = computed(() =>
  semuaEvent.value.filter((item) => item.status === 'ditutup')
)

const listProdiTersaring = computed(() => {
  const q = prodiTerpilih.value.trim().toLowerCase()
  const merged = Array.from(
    new Set([...daftarProdiApi.value, ...semuaEvent.value.map((e) => e.organizer).filter(Boolean)])
  )
  return merged.filter((p) => p.toLowerCase().includes(q))
})

const listKategoriTersaring = computed(() =>
  daftarKategori.filter((k) => k.toLowerCase().includes(kategoriTerpilih.value.trim().toLowerCase()))
)

onMounted(() => {
  muatProdi()
  muatEvent()
})
</script>

<template>
    <div class="hero-banner py-5">
        <div class="container">
            <button type="button" class="btn btn-badge">
                <div class="text-white small d-flex align-items-center gap-2">
                    <i class="bi bi-patch-check fs-5"></i>
                    <p class="mb-0">PUSAT AGENDA RESMI SEKOLAH VOKASI UNS</p>
                </div>
            </button>
            <div class="text-white my-3">
                <h1 class="fw-bold">Temukan dan daftar event Sekolah Vokasi <br/>
                UNS</h1>
                <p>Wadah eksplorasi kegiatan akademik, kompetisi, dan seminar himpunan mahasiswa SV
                <br/>UNS untuk mengasah kompetensi vokasional terunggul.</p>
            </div>
            <form @submit.prevent="jalankanPencarian" class="d-flex bg-white p-2">
                <input v-model="kataKunci" class="form-control me-2" type="search" placeholder="🔍 Cari agenda seminar, workshop teknologi, atau lokasi..." aria-label="Search">
                <button class="btn btn-warning d-flex align-items-center gap-2 text-nowrap" type="submit">
                    <i class="bi bi-search"></i>
                    <span class="cari fw-bold">Cari Event</span>
                </button>
            </form>
        </div>
    </div>
    <div class="bg-inti py-5">
        <div class="container bg-white p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-sliders2 fs-5 icon mb-0"></i>
                    <p class="fw-bold mb-0">Filter Agenda Terfokus</p>
                </div>
                <button
                type="button"
                @click="resetFilter"
                class="btn btn-light d-flex align-items-center gap-2 rounded-4"
                >
                    <i class="bi bi-arrow-counterclockwise fs-5 mb-0"></i>
                    <span class="mb-1">Reset Filter</span>
                </button>
            </div>
            <div class="row g-3 my-3">
                <!-- Kolom 1 -->
                <div class="col-lg-4">
                    <p class="mb-2">Program Studi / Penyelenggara</p>
                    <div class="position-relative">
                        <input
                            v-model="prodiTerpilih"
                            @focus="fokusProdi = true"
                            @blur="fokusProdi = false"
                            class="form-control kotak-select border-0 pe-4"
                            placeholder="Semua Program Studi"
                        />
                        <i class="bi bi-chevron-down position-absolute top-50 end-0 translate-middle-y me-3 text-muted small pe-none"></i>
                        <ul v-if="fokusProdi && listProdiTersaring.length" @mousedown.prevent class="list-group daftar-pilihan shadow-sm mt-1">
                            <li
                                v-for="prodi in listProdiTersaring"
                                :key="prodi"
                                @click="prodiTerpilih = prodi; fokusProdi = false"
                                class="list-group-item list-group-item-action small"
                                style="cursor: pointer;"
                            >
                                {{ prodi }}
                            </li>
                        </ul>
                    </div>
                </div>
                <!-- Kolom 2 -->
                <div class="col-lg-4">
                    <p class="mb-2">Kategori Peserta</p>
                    <div class="position-relative">
                        <input
                            v-model="kategoriTerpilih"
                            @focus="fokusKategori = true"
                            @blur="fokusKategori = false"
                            class="form-control kotak-select border-0 pe-4"
                            placeholder="Semua Kategori"
                        />
                        <i class="bi bi-chevron-down position-absolute top-50 end-0 translate-middle-y me-3 text-muted small pe-none"></i>
                        <ul v-if="fokusKategori && listKategoriTersaring.length" @mousedown.prevent class="list-group daftar-pilihan shadow-sm mt-1">
                            <li
                                v-for="kat in listKategoriTersaring"
                                :key="kat"
                                @click="kategoriTerpilih = kat; fokusKategori = false"
                                class="list-group-item list-group-item-action small"
                                style="cursor: pointer;"
                            >
                                {{ kat }}
                            </li>
                        </ul>
                    </div>
                </div>
                <!-- Kolom 3 -->
                <div class="col-lg-4">
                    <p class="mb-2">Tanggal Pelaksanaan</p>
                    <input v-model="tanggalTerpilih" type="date" class="form-control kotak-select border-0" />
                </div>
            </div>
        </div>
    </div>
    <div class="bg-light py-5" id="daftar-agenda">
        <div class="container mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h4 class="fw-bold">Daftar Agenda Mendatang</h4>
                    <p>Menampilkan kegiatan aktif di lingkungan Sekolah Vokasi UNS</p>
                </div>
                <button type="button" class="btn-tersedia border-0 rounded-4 d-flex align-items-center justify-content-center gap-1">
                    <i class="bi bi-record-fill text-warning"></i>
                    <span class="text fw-bold">{{ agendaMendatang.length }} Event Tersedia</span>
                </button>
            </div>

            <div v-if="errorMsg" class="alert alert-danger rounded-4 mb-4">
                {{ errorMsg }}
            </div>

            <div v-if="loading" class="text-center bg-white rounded-4 p-5 border">
                <div class="spinner-border text-primary mb-2" role="status"></div>
                <p class="text-muted small mb-0">Memuat daftar event dari server...</p>
            </div>

            <div v-else-if="agendaMendatang.length === 0" class="text-center bg-white rounded-4 p-5 border">
                <p class="fw-bold mb-1">Agenda tidak ditemukan</p>
                <p class="text-muted small mb-3">Coba ganti kata kunci pencarian atau atur ulang filter di atas.</p>
                <button type="button" @click="resetFilter" class="btn btn-outline-primary btn-sm rounded-3">
                    Reset Pencarian
                </button>
            </div>

            <div v-else class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-5">
                <div class="col" v-for="event in agendaMendatang" :key="event.id">
                    <div class="card h-100 border rounded-4 shadow-sm overflow-hidden">
                        <div class="position-relative">
                            <img v-if="resolvePosterUrl(event.poster_url)" :src="resolvePosterUrl(event.poster_url)" :alt="event.name" class="w-100 foto-event" />
                            <div v-else class="w-100 foto-event bg-primary-subtle d-flex align-items-center justify-content-center text-primary">
                                <i class="bi bi-calendar-event fs-1"></i>
                            </div>
                            <span class="bg-buka rounded-5 border-0 position-absolute top-0 end-0 m-3 px-3 py-2 d-inline-flex align-items-center gap-1">
                                <i class="bi bi-record-fill text-success"></i>
                                <span class="fw-semibold">Dibuka</span>
                            </span>
                            <div class="position-absolute bottom-0 start-0 m-3 d-flex flex-wrap gap-2">
                                <span
                                v-for="(kat, index) in kategoriBadges(event.target_peserta)"
                                :key="index"
                                class="badge rounded-pill px-2 py-1 fw-semibold d-inline-flex align-items-center justify-content-center"
                                :class="kat === 'Mahasiswa' ? 'badge-mhs' : 'badge-umum'"
                                >
                                {{ kat }}
                                </span>
                            </div>
                        </div>
                        <div class="container py-3 px-3 d-flex flex-column justify-content-between flex-grow-1">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-buildings icon"></i>
                                    <span class="small fw-semibold text-muted">{{ event.organizer }}</span>
                                </div>
                                <h5 class="fw-bold py-2">{{ event.name }}</h5>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar icon"></i>
                                    <span class="text-muted fw-semibold">{{ formatDateRange(event.starts_at, event.ends_at) }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 py-2">
                                    <i class="bi bi-geo-alt text-warning"></i>
                                    <span class="text-muted fw-semibold">{{ event.venue }}</span>
                                </div>
                            </div>
                            <div>
                                <div class="btn-tersedia border-0 rounded-4 my-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="fw-semibold text-muted">Kapasitas Kursi</span>
                                        <span class="fw-bold icon">{{ event.quota_remaining ?? 0 }} dari {{ event.quota_total ?? 0 }} tersisa</span>
                                    </div>
                                    <div class="progress my-2">
                                        <div
                                            class="progress-bar rounded-pill"
                                            :class="warnaKuota(event.quota_remaining ?? 0, event.quota_total ?? 0)"
                                            :style="{ width: hitungPersenKuota(event.quota_remaining ?? 0, event.quota_total ?? 0) + '%' }"
                                        ></div>
                                    </div>
                                </div>
                                <RouterLink :to="'/detailevent/' + event.id" class="btn-detail border-0 rounded-3 text-white d-flex align-items-center justify-content-center gap-2 text-decoration-none">
                                    <span class="fw-semibold">Lihat Detail</span>
                                    <i class="bi bi-arrow-right"></i>
                                </RouterLink>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="bg-blur py-5">
        <div class="container mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h4 class="fw-bold">Daftar Riwayat Agenda</h4>
                    <p>Menampilkan kegiatan yang sudah ditutup di lingkungan Sekolah Vokasi UNS</p>
                </div>
                <div class="btn-tersedia border-0 rounded-4 text-muted d-flex align-items-center justify-content-center gap-1">
                    <i class="bi bi-record-fill"></i>
                    <span class="fw-bold">{{ riwayatAgenda.length }} Event Selesai</span>
                </div>
            </div>
            <div v-if="!loading && riwayatAgenda.length === 0" class="text-center bg-white rounded-4 p-4 border text-muted small">
                Belum ada riwayat event yang ditutup.
            </div>
            <div v-else class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-5">
                <div class="col" v-for="event in riwayatAgenda" :key="event.id">
                    <div class="card kartu-riwayat h-100 border rounded-4 shadow-sm overflow-hidden">
                        <div class="position-relative">
                            <img v-if="resolvePosterUrl(event.poster_url)" :src="resolvePosterUrl(event.poster_url)" :alt="event.name" class="w-100 foto-event" />
                            <div v-else class="w-100 foto-event bg-secondary-subtle d-flex align-items-center justify-content-center text-secondary">
                                <i class="bi bi-calendar-event fs-1"></i>
                            </div>
                            <div class="bg-light rounded-5 border-0 position-absolute top-0 end-0 m-3 px-3 py-2 d-inline-flex align-items-center gap-1">
                                <i class="bi bi-record-fill text-secondary"></i>
                                <span class="fw-semibold">Ditutup</span>
                            </div>
                            <div class="position-absolute bottom-0 start-0 m-3 d-flex flex-wrap gap-2">
                                <span
                                v-for="(kat, index) in kategoriBadges(event.target_peserta)"
                                :key="index"
                                class="badge rounded-pill px-2 py-1 fw-semibold d-inline-flex align-items-center justify-content-center"
                                :class="kat === 'Mahasiswa' ? 'badge-mhs' : 'badge-umum'"
                                >
                                {{ kat }}
                                </span>
                            </div>
                        </div>
                        <div class="container py-3 px-3">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-buildings icon"></i>
                                <span class="small fw-semibold text-muted">{{ event.organizer }}</span>
                            </div>
                            <h5 class="fw-bold py-2">{{ event.name }}</h5>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-calendar icon"></i>
                                <span class="text-muted fw-semibold">{{ formatDateRange(event.starts_at, event.ends_at) }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2 py-2">
                                <i class="bi bi-geo-alt text-warning"></i>
                                <span class="text-muted fw-semibold">{{ event.venue }}</span>
                            </div>
                            <div class="btn-tersedia border-0 rounded-4 my-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="fw-semibold text-muted">Kapasitas Kursi</span>
                                    <span class="fw-bold icon">{{ event.quota_remaining ?? 0 }} dari {{ event.quota_total ?? 0 }} tersisa</span>
                                </div>
                                <div class="progress my-2">
                                    <div class="progress-bar bg-secondary w-100"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
    .hero-banner {
        background:
        radial-gradient(circle at 90% 15%, rgba(254, 166, 25, 0.24) 0%, rgba(254, 166, 25, 0) 48%),
        linear-gradient(120deg, #041a4d 0%, #0b2f7d 55%, #1746a2 100%);
    }
    .btn-badge {
        background-color: #394d77 !important;
        border-radius: 25px;
    }
    .btn.btn-warning {
        background-color: rgb(254, 166, 25) !important;
        border-radius: 10px;
    }
    .cari {
        color: rgb(88, 60, 16) !important;
    }
    form.d-flex, .form-control {
        border-radius: 15px;
    }
    .bg-inti {
        background-color: #F8F9FF;
    }
    div.container {
        border-radius: 10px;
    }
    h5 {
    color: rgb(0, 0, 95);
    }
    .btn-tersedia {
        background-color: #E5EEFF;
        padding: 6px 14px;
        color: #444651;
    }
    .foto-event {
        height: 250px;
        object-fit: cover;
        object-position: center;
    }
    .bg-buka {
        background-color: #6FFBBE;
    }
    .badge-mhs {
        background-color: #E5EEFF;
        color: #00236F;
        height: 30px;
    }
    .badge-umum {
        background-color: #FDE68A;
        color: #78350F;
    }
    .icon {
        color: #00236F;
    }
    .progress {
        height: 10px;
    }
    .btn-detail,
    .btn-detail:hover,
    .btn-detail:focus,
    .btn-detail:active {
        background-color: #00236F;
        height: 40px;
    }
    .bg-blur {
        background-color: #EFF4FF;
    }
    .kartu-riwayat {
        opacity: 0.72;
        filter: grayscale(40%);
    }
    .kotak-select {
        background-color: #EEF3FC;
        min-height: 42px;
        cursor: pointer;
    }
    .kotak-select:focus {
        cursor: text;
    }
    .daftar-pilihan {
        position: absolute;
        width: 100%;
        max-height: 200px;
        overflow-y: auto;
        z-index: 20;
    }
    .progress {
    height: 10px;
    background-color: #CBD5E1; /* Abu-abu lebih gelap agar kontras di atas #E5EEFF */
    box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.12);
    }
  @media (max-width: 575.98px) {
    .foto-event {
        height: 175px;
    }
  }
</style>
