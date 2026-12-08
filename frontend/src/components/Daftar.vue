<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { registerAccount } from '../services/auth.js'
import { extractErrorMessage } from '../services/api.js'

const router = useRouter()

const namaLengkap = ref('')
const email = ref('')
const noHp = ref('')
const kataSandi = ref('')
const konfirmasiSandi = ref('')
const setuju = ref(false)
const pernahSubmit = ref(false)
const lihatSandi = ref(false)
const lihatKonfirmasi = ref(false)
const sedangDaftar = ref(false)
const errorServer = ref('')

const errorFormatEmail = computed(() => {
  const val = email.value.trim().toLowerCase()
  if (!val) return false
  return !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)
})

const errorKompleksitasSandi = computed(() => {
  if (!pernahSubmit.value && kataSandi.value.length === 0) return false
  const val = kataSandi.value
  return val.length < 8 || !/[A-Z]/.test(val) || !/[0-9]/.test(val) || !/[^A-Za-z0-9]/.test(val)
})

const errorKonfirmasiSandi = computed(() => {
  if (!pernahSubmit.value && konfirmasiSandi.value.length === 0) return false
  return konfirmasiSandi.value !== kataSandi.value
})

async function buatAkun() {
  pernahSubmit.value = true
  errorServer.value = ''

  if (
    !namaLengkap.value.trim() ||
    !email.value.trim() ||
    !noHp.value.trim() ||
    noHp.value.trim().length < 9 ||
    errorFormatEmail.value ||
    errorKompleksitasSandi.value ||
    errorKonfirmasiSandi.value ||
    !setuju.value
  ) {
    return
  }

  sedangDaftar.value = true
  try {
    await registerAccount({
      name: namaLengkap.value.trim(),
      email: email.value.trim().toLowerCase(),
      phone: noHp.value.trim(),
      password: kataSandi.value,
      password_confirmation: konfirmasiSandi.value,
    })

    router.push({ path: '/masuk', query: { sukses: '1' } })
  } catch (err) {
    errorServer.value = extractErrorMessage(err, 'Gagal mendaftarkan akun. Periksa kembali isian Anda.')
  } finally {
    sedangDaftar.value = false
  }
}
</script>

<template>
    <div class="bg-light py-4 py-lg-5 min-vh-100">
        <div class="container">
            <RouterLink to="/" class="btn btn-md d-inline-flex align-items-center gap-2 mb-3 mb-lg-4 rounded-3 fw-bold">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Beranda</span>
            </RouterLink>
            <div class="row g-0 rounded-4 overflow-hidden shadow-sm">
                <div class="col-lg-5 text-white p-4 p-lg-5">
                    <div class="d-flex align-items-center gap-3">
                        <RouterLink to="/" class="bg-white rounded-3 p-1 d-inline-flex align-items-center justify-content-center" style="width: 46px; height: 46px;">
                            <img src="../assets/logoawal.png" alt="Logo" class="img-fluid" style="max-height: 34px;" />
                        </RouterLink>
                        <div>
                            <h5 class="fw-bold mb-0 lh-1 text-white">SV Event</h5>
                            <span class="small text-white-50 lh-1 mt-1">SEKOLAH VOKASI UNS</span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-badge my-3 d-none d-lg-inline-block">
                        <p class="mb-0 fw-semibold text-white-50">Portal Autentifikasi Terpadu</p>
                    </button>
                    <img src="../assets/fotologin.jpg" alt="Logo" class="img-fluid w-100 rounded-4 d-none d-lg-block" />
                    <h2 class="fw-bold text-white mt-3 mb-0 my-lg-4 fs-5 fs-lg-2">Satu Akun untuk Semua Agenda Sekolah Vokasi UNS</h2>
                    <div class="d-none d-lg-flex align-items-start gap-3">
                        <div class="d-flex"><i class="bi bi-person-vcard text-warning fs-5"></i></div>
                        <div>
                            <h5 class="fw-semibold">E-Pass Instan</h5>
                            <p class="text-white-50">Tiket otomatis tercatat pada profil aktif dan siap digunakan saat presensi.</p>
                        </div>
                    </div>
                    <div class="d-none d-lg-flex align-items-start gap-3 mb-4">
                        <div class="d-flex"><i class="bi bi-person-fill-check text-warning fs-5"></i></div>
                        <div>
                            <h5 class="fw-semibold">Presensi Terpadu</h5>
                            <p class="text-white-50">Konfirmasi kehadiran real-time langsung ke meja operator seminar.</p>
                        </div>
                    </div>
                    <div class="d-none d-lg-flex align-items-center gap-2 small">
                        <i class="bi bi-c-circle text-white-50 fs-5"></i>
                        <p class="mb-0">2026 SV UNS</p>
                    </div>
                </div>
                <div class="col-lg-7 bg-white p-4 p-lg-5">
                    <h2 class="fw-bold">Registrasi Akun</h2>
                    <p class="lh-base text-muted mb-4">Lengkapi identitas untuk reservasi tiket kegiatan SV.</p>

                    <div v-if="errorServer" class="alert alert-danger rounded-3 py-2 small">
                        <i class="bi bi-exclamation-circle me-1"></i>{{ errorServer }}
                    </div>

                    <form @submit.prevent="buatAkun" novalidate>
                        <div class="mb-3">
                            <label for="daftarNama" class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" v-model="namaLengkap" class="form-control" :class="{'is-invalid': pernahSubmit && !namaLengkap.trim()}" id="daftarNama" placeholder="Nama Lengkap">
                            <small v-if="pernahSubmit && !namaLengkap.trim()" class="text-danger d-block mt-1">
                                <i class="bi bi-exclamation-circle me-1"></i>Nama lengkap wajib diisi
                            </small>
                        </div>
                        <div class="d-flex flex-column flex-md-row gap-md-4">
                            <div class="mb-3 w-100">
                                <label for="daftarEmail" class="form-label fw-bold">Email</label>
                                <input type="email" v-model="email" :class="{'is-invalid': errorFormatEmail || (pernahSubmit && !email.trim())}" class="form-control" id="daftarEmail" placeholder="name@example.com">
                                <small v-if="errorFormatEmail" class="text-danger d-block mt-1">
                                    <i class="bi bi-exclamation-circle me-1"></i>Email tidak valid
                                </small>
                                <small v-else-if="pernahSubmit && !email.trim()" class="text-danger d-block mt-1">
                                    <i class="bi bi-exclamation-circle me-1"></i>Email wajib diisi
                                </small>
                            </div>
                            <div class="mb-3 w-100">
                                <label for="daftarHp" class="form-label fw-bold">Nomor WhatsApp / Hp</label>
                                <input type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="15" v-model="noHp" @input="noHp = $event.target.value.replace(/\D/g, '')" :class="{'is-invalid': pernahSubmit && (!noHp.trim() || noHp.trim().length < 9)}" class="form-control" id="daftarHp" placeholder="081234567890" />
                                <small v-if="pernahSubmit && !noHp.trim()" class="text-danger d-block mt-1">
                                    <i class="bi bi-exclamation-circle me-1"></i>Nomor telepon wajib diisi
                                </small>
                                <small v-else-if="pernahSubmit && noHp.trim().length < 9" class="text-danger d-block mt-1">
                                    <i class="bi bi-exclamation-circle me-1"></i>Nomor telepon minimal 9 digit angka
                                </small>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="daftarSandi" class="form-label fw-bold">Kata Sandi</label>
                            <div class="input-group">
                                <input :type="lihatSandi ? 'text' : 'password'" class="form-control border-end-0" v-model="kataSandi" :class="{'is-invalid': errorKompleksitasSandi}" id="daftarSandi" placeholder="Contoh: Rahasia#123">
                                <button type="button" @click="lihatSandi = !lihatSandi" class="input-group-text bg-white border-start-0 text-muted" :class="{'border-danger' : errorKompleksitasSandi}">
                                    <i :class="lihatSandi ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                                </button>
                            </div>
                            <small v-if="errorKompleksitasSandi" class="text-danger">
                                <i class="bi bi-exclamation-circle me-1"></i>Minimal 8 karakter dengan huruf kapital, angka, dan simbol (mis. Rahasia#123)
                            </small>
                            <small v-else class="text-muted">Minimal 8 karakter, mengandung huruf kapital, angka, dan simbol.</small>
                        </div>
                        <div class="mb-3">
                            <label for="daftarKonfirmasi" class="form-label fw-bold">Konfirmasi Kata Sandi</label>
                            <div class="input-group">
                                <input :type="lihatKonfirmasi ? 'text' : 'password'" class="form-control border-end-0" v-model="konfirmasiSandi" :class="{'is-invalid': errorKonfirmasiSandi}" id="daftarKonfirmasi" placeholder="Ulangi Kata Sandi">
                                <button type="button" @click="lihatKonfirmasi = !lihatKonfirmasi" class="input-group-text bg-white border-start-0 text-muted" :class="{'border-danger' : errorKonfirmasiSandi}">
                                    <i :class="lihatKonfirmasi ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                                </button>
                            </div>
                            <small v-if="errorKonfirmasiSandi" class="text-danger">
                                <i class="bi bi-exclamation-circle me-1"></i>Konfirmasi kata sandi tidak cocok
                            </small>
                        </div>
                        <div class="btn-daftar p-3 rounded-3">
                            <div class="form-check text-start mb-0">
                                <input class="form-check-input" v-model="setuju" type="checkbox" id="flexCheckDefault">
                                <label class="form-check-label" for="flexCheckDefault">
                                    Saya menyetujui <b class="bold">Ketentuan Layanan</b> serta bersedia menerima pengingat jadwal kegiatan akademik dan seminar SV UNS.
                                </label>
                            </div>
                        </div>
                        <small v-if="pernahSubmit && !setuju" class="text-danger d-block mt-1">
                            <i class="bi bi-exclamation-circle me-1"></i>Centang persetujuan terlebih dahulu
                        </small>
                        <button :disabled="sedangDaftar" class="btn btn-submit my-4 w-100 d-flex justify-content-center align-items-center gap-2 py-2" type="submit">
                            <i class="bi bi-person-check fs-5"></i>
                            <span class="text fw-bold">{{ sedangDaftar ? 'Mendaftarkan...' : 'Buat Akun Sekarang' }}</span>
                        </button>
                    </form>
                    <div class="d-flex align-items-center justify-content-center flex-wrap gap-1 fw-semibold">
                        <p class="mb-0">Sudah punya akun?</p>
                        <RouterLink to="/masuk" class="btn btn-link p-0 fw-bold">Masuk di sini</RouterLink>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
    .col-lg-5 {
        background:
        radial-gradient(circle at 90% 15%, rgba(254, 166, 25, 0.24) 0%, rgba(254, 166, 25, 0) 48%),
        linear-gradient(#133478 100%);
    }
    .btn-badge {
        background-color: #122c6c !important;
        border-radius: 25px;
    }
    .btn-daftar {
        background-color: #EFF4FF;
    }
    .bold, .btn-link {
        color: #00236F;
    }
    .btn-link:hover,
    .btn-link:focus,
    .btn-link:active {
        color: #00236F !important;
    }
    .btn.btn-submit {
        background-color: rgb(254, 166, 25) !important;
        border-radius: 10px;
    }
    span.text,i.bi-person-check {
        color: rgb(88, 60, 16) !important;
    }
</style>
