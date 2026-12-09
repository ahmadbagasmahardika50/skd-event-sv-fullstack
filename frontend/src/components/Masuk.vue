<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { loginAccount, verifyOtpAccount, resendOtpAccount, homeRouteForRole } from '../services/auth.js'
import { extractErrorMessage } from '../services/api.js'

const router = useRouter()
const route = useRoute()

const email = ref('')
const kataSandi = ref('')
const ingatSesi = ref(true)
const lihatSandi = ref(false)
const loginGagal = ref('')
const sedangMasuk = ref(false)
const notifRegistrasi = ref(false)

const otpStep = ref(false)
const otpEmail = ref('')
const otpCode = ref('')
const otpInfo = ref('')
const sedangResend = ref(false)
const remainingSeconds = ref(0)
let countdownTimer = null

const formattedCountdown = computed(() => {
  const m = String(Math.floor(remainingSeconds.value / 60)).padStart(2, '0')
  const s = String(remainingSeconds.value % 60).padStart(2, '0')
  return `${m}:${s}`
})

function startCountdown(seconds = 300) {
  if (countdownTimer) clearInterval(countdownTimer)
  remainingSeconds.value = seconds
  countdownTimer = setInterval(() => {
    if (remainingSeconds.value > 0) remainingSeconds.value -= 1
    else clearInterval(countdownTimer)
  }, 1000)
}

onUnmounted(() => { if (countdownTimer) clearInterval(countdownTimer) })

onMounted(() => {
  if (route.query.sukses === '1') {
    notifRegistrasi.value = true
    const cleanQuery = { ...route.query }
    delete cleanQuery.sukses
    router.replace({ query: cleanQuery })
    setTimeout(() => { notifRegistrasi.value = false }, 5000)
  }
})

function arahkanSetelahLogin(user) {
  const redirectPath = typeof route.query.redirect === 'string' ? route.query.redirect : ''
  if (redirectPath && user?.role === 'peserta') router.push(redirectPath)
  else router.push(homeRouteForRole(user?.role))
}

async function masukAkun() {
  loginGagal.value = ''
  if (!email.value.trim() || !kataSandi.value) {
    loginGagal.value = 'Alamat email dan kata sandi wajib diisi.'
    return
  }
  sedangMasuk.value = true
  try {
    const result = await loginAccount({ email: email.value.trim(), password: kataSandi.value, remember: ingatSesi.value })
    if (result?.requiresOtp) {
      otpStep.value = true
      otpEmail.value = result.email
      otpCode.value = ''
      otpInfo.value = result.message || 'Kode OTP 6 digit telah dikirim ke email Anda.'
      startCountdown(result.expiresInSeconds)
      return
    }
    arahkanSetelahLogin(result)
  } catch (err) {
    loginGagal.value = extractErrorMessage(err, 'Email atau kata sandi salah. Silakan periksa kembali akun Anda.')
  } finally {
    sedangMasuk.value = false
  }
}

async function verifikasiOtp() {
  loginGagal.value = ''
  const cleanOtp = otpCode.value.replace(/\D/g, '').slice(0, 6)
  if (cleanOtp.length !== 6) {
    loginGagal.value = 'Masukkan 6 digit kode OTP yang dikirim ke email Anda.'
    return
  }
  sedangMasuk.value = true
  try {
    const user = await verifyOtpAccount({ email: otpEmail.value, otp: cleanOtp, remember: ingatSesi.value })
    arahkanSetelahLogin(user)
  } catch (err) {
    loginGagal.value = extractErrorMessage(err, 'Kode OTP tidak valid atau telah kedaluwarsa.')
  } finally {
    sedangMasuk.value = false
  }
}

async function kirimUlangOtp() {
  loginGagal.value = ''
  sedangResend.value = true
  try {
    const data = await resendOtpAccount({ email: otpEmail.value })
    otpCode.value = ''
    otpInfo.value = data?.message || 'Kode OTP baru telah dikirim ke email Anda.'
    startCountdown(data?.expires_in_seconds || 300)
  } catch (err) {
    loginGagal.value = extractErrorMessage(err, 'Gagal mengirim ulang kode OTP. Coba beberapa saat lagi.')
  } finally {
    sedangResend.value = false
  }
}

function kembaliKeLogin() {
  otpStep.value = false
  otpCode.value = ''
  otpInfo.value = ''
  loginGagal.value = ''
  if (countdownTimer) clearInterval(countdownTimer)
}
</script>

<template>
    <div class="bg-light py-4 py-lg-5 min-vh-100">
        <div class="toast show position-fixed top-0 end-0 m-3 m-lg-5 border-0 shadow rounded-4 bg-white p-4" v-if="notifRegistrasi" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex align-items-stretch gap-2">
                <div class="bg-warning rounded-pill flex-shrink-0" style="width: 4px;"></div>
                <i class="bi bi-check-circle-fill text-warning fs-5"></i>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <span class="awal fw-bold">Registrasi Berhasil!</span>
                        <button type="button" class="btn-close ms-auto" @click="notifRegistrasi = false" aria-label="Close"></button>
                    </div>
                    <p class="text-muted mb-0 mt-1">
                        Akun berhasil dibuat! Silahkan masuk untuk melanjutkan
                    </p>
                </div>
            </div>
        </div>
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
                <div class="col-lg-7 bg-white p-4 p-lg-5 d-flex align-items-center justify-content-center">
                    <div class="w-100">
                        <template v-if="!otpStep">
                        <h2 class="fw-bold">Selamat Datang Kembali</h2>
                        <p class="lh-base text-muted mb-4">Silahkan masuk menggunakan email dan kata sandi Anda.</p>
                        <div v-if="loginGagal" class="bg-danger-subtle rounded-3 my-3 p-3 d-flex justify-content-between align-items-start gap-2">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-exclamation-circle fs-5 lh-1 text-danger"></i>
                                <div>
                                    <p class="fw-bold mb-1 small text-danger">Autentikasi Belum Berhasil</p>
                                    <p class="mb-0 small text-danger">{{ loginGagal }}</p>
                                </div>
                            </div>
                            <button type="button" @click="loginGagal = ''" class="btn border-0 text-danger p-0 lh-1">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <form @submit.prevent="masukAkun" novalidate>
                            <div class="mb-3">
                                <label for="loginEmail" class="form-label fw-bold">Alamat Email</label>
                                <input type="email" v-model="email" class="form-control" id="loginEmail" placeholder="name@example.com">
                            </div>
                            <div class="mb-3">
                                <label for="loginPassword" class="form-label fw-bold">Kata Sandi</label>
                                <div class="input-group">
                                    <input :type="lihatSandi ? 'text' : 'password'" v-model="kataSandi" class="form-control border-end-0" id="loginPassword" placeholder="Masukkan Kata Sandi">
                                    <button type="button" @click="lihatSandi = !lihatSandi" class="input-group-text bg-white border-start-0 text-muted">
                                        <i :class="lihatSandi ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="mb-0 form-check">
                                    <input type="checkbox" v-model="ingatSesi" class="form-check-input" id="rememberSession">
                                    <label class="form-check-label" for="rememberSession">Ingat sesi saya</label>
                                </div>
                                <RouterLink to="/sandi" class="btn btn-link fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 p-0">
                                    <span class="lupa">Lupa kata sandi?</span>
                                </RouterLink>
                            </div>
                            <button type="submit" :disabled="sedangMasuk" class="btn btn-submit my-4 w-100 d-flex justify-content-center align-items-center gap-2 py-2">
                                <i class="bi bi-box-arrow-in-right text-white fs-5"></i>
                                <span class="text-white fw-bold">{{ sedangMasuk ? 'Memproses...' : 'Masuk Sekarang' }}</span>
                            </button>
                            <div class="d-flex align-items-center justify-content-center flex-wrap gap-2 my-3 fw-semibold">
                                <span>Belum punya akun SV Event?</span>
                                <RouterLink to="/daftar" class="btn btn-link fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 p-0">
                                    <span>Daftar Sekarang</span>
                                    <i class="bi bi-arrow-right d-flex lh-1 posisi-panah"></i>
                                </RouterLink>
                            </div>
                        </form>
                        </template>
                        <template v-else>
                            <h2 class="fw-bold">Verifikasi Kode OTP</h2>
                            <p class="lh-base text-muted mb-3">Masukkan 6 digit kode verifikasi yang dikirim ke <strong>{{ otpEmail }}</strong>.</p>
                            <div class="alert alert-primary d-flex align-items-center justify-content-between py-2 px-3 rounded-3 small mb-3">
                                <span><i class="bi bi-envelope-check me-2"></i>{{ otpInfo }}</span>
                                <span class="badge bg-dark ms-2">{{ remainingSeconds > 0 ? formattedCountdown : 'Kedaluwarsa' }}</span>
                            </div>
                            <div v-if="loginGagal" class="bg-danger-subtle rounded-3 my-3 p-3 d-flex justify-content-between align-items-start gap-2">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="bi bi-exclamation-circle fs-5 lh-1 text-danger"></i>
                                    <div>
                                        <p class="fw-bold mb-1 small text-danger">Verifikasi OTP Gagal</p>
                                        <p class="mb-0 small text-danger">{{ loginGagal }}</p>
                                    </div>
                                </div>
                                <button type="button" @click="loginGagal = ''" class="btn border-0 text-danger p-0 lh-1"><i class="bi bi-x-lg"></i></button>
                            </div>
                            <form @submit.prevent="verifikasiOtp" novalidate>
                                <div class="mb-3">
                                    <label for="otpInput" class="form-label fw-bold">Kode OTP (6 Digit)</label>
                                    <input type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" v-model="otpCode" @input="otpCode = otpCode.replace(/\D/g, '').slice(0, 6)" class="form-control form-control-lg text-center fw-bold" style="letter-spacing: 0.45em;" id="otpInput" placeholder="000000">
                                </div>
                                <button type="submit" :disabled="sedangMasuk" class="btn btn-submit my-3 w-100 d-flex justify-content-center align-items-center gap-2 py-2">
                                    <i class="bi bi-shield-check text-white fs-5"></i>
                                    <span class="text-white fw-bold">{{ sedangMasuk ? 'Memverifikasi...' : 'Verifikasi & Masuk' }}</span>
                                </button>
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 small fw-semibold">
                                    <button type="button" @click="kirimUlangOtp" :disabled="sedangResend" class="btn btn-link p-0 text-decoration-none fw-semibold">{{ sedangResend ? 'Mengirim ulang...' : 'Kirim Ulang OTP' }}</button>
                                    <button type="button" @click="kembaliKeLogin" class="btn btn-link p-0 text-decoration-none text-muted fw-semibold">Ganti Email / Kembali</button>
                                </div>
                            </form>
                        </template>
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
    .btn-submit {
        background-color: #1E3A8A !important;
        border-radius: 10px;
    }
    .posisi-panah {
        transform: translateY(1px);
    }
    .btn-link {
        color: #855300;
    }
    .btn-link:hover,
    .btn-link:focus,
    .btn-link:active {
        color: #5c3900 !important;
    }
    .toast {
        width: 280px;
        z-index: 1055;
    }
    .awal {
        color: #00236F;
    }
    .lupa {
        color: #00236F;
    }
</style>
