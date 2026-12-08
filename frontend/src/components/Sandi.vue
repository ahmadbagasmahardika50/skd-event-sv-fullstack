<script setup>
// Fitur reset sandi mandiri belum disediakan backend; arahkan pengguna untuk menghubungi Admin BEM SV
</script>

<template>
    <div class="bg-light py-5 min-vh-100 d-flex align-items-center">
        <div class="container">
            <div class="row g-0 rounded-4 overflow-hidden shadow-sm">
                <div class="col-lg-5 text-white p-4 p-lg-5">
                    <div class="d-flex align-items-center gap-3">
                        <RouterLink to="/" class="btn btn-light btn-lg fw-bold text-decoration-none">SV</RouterLink>
                        <div>
                            <h5 class="fw-bold mb-0 lh-1 text-white">SV Event</h5>
                            <span class="small text-white-50 lh-1 mt-1">SEKOLAH VOKASI UNS</span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-badge my-3">
                        <p class="mb-0 fw-semibold text-white-50">Portal Autentifikasi Terpadu</p>
                    </button>
                    <img src="../assets/fotologin.jpg" alt="Logo" class="img-fluid w-100 rounded-4" />
                    <h2 class="fw-bold text-white my-4">Satu Akun untuk Semua Agenda Sekolah Vokasi UNS</h2>
                </div>
                <div class="col-lg-7 bg-white p-4 p-lg-5 d-flex align-items-center justify-content-center">
                    <div class="luar w-100">
                        <RouterLink to="/masuk" class="btn btn-link fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 p-0">
                            <i class="bi bi-arrow-left d-flex lh-1 posisi-panah"></i>
                            <span>Kembali ke Halaman Login</span>
                        </RouterLink>
                        <h2 class="fw-bold mt-4">Lupa Kata Sandi?</h2>
                        <p class="text-muted">
                            Untuk keamanan akun SV Event yang terhubung dengan database pusat, pemulihan kata sandi yang terlupa ditangani oleh administrator kampus.
                        </p>
                        <div class="btn-minimal rounded-3 p-3 my-4 d-flex align-items-start gap-3">
                            <i class="bi bi-info-circle fs-4 text-primary mt-1"></i>
                            <div class="small">
                                <div class="fw-bold text-dark mb-1">Hubungi Admin BEM SV</div>
                                <div class="text-muted">
                                    Silakan hubungi <strong>Admin BEM Sekolah Vokasi UNS</strong> dengan menyertakan nama lengkap dan alamat email terdaftar untuk bantuan pemulihan akun.
                                </div>
                            </div>
                        </div>
                        <RouterLink to="/masuk" class="btn btn-primary w-100 d-flex align-items-center justify-content-center gap-2 py-2 rounded-3">
                            <i class="bi bi-box-arrow-in-right fs-5"></i>
                            <span class="fw-semibold">Kembali ke Halaman Login</span>
                        </RouterLink>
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
    .btn-light {
        background-color: white;
    }
    .btn-badge {
        background-color: #122c6c !important;
        border-radius: 25px;
    }
    .posisi-panah {
        transform: translateY(1px);
    }
    .btn-link {
        color: #1E3A8A;
    }
    .luar {
        max-width: 460px;
    }
    .btn-minimal {
        background-color: #EFF4FF;
    }
</style>
