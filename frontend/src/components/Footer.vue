<script setup>
import { computed } from 'vue'
import { authState } from '../services/auth.js'

const userAktif = computed(() => authState.user)
</script>

<template>
    <footer class="bg-light py-4 mt-5 border-top">
        <div class="container">
            <div class="row justify-content-between mb-5 gy-4">
                <div class="col-lg-5">
                    <h5 class="fw-bold">SV Event</h5>
                    <p class="text-muted small mb-2">
                        Platform resmi pendaftaran dan pengelolaan tiket kegiatan mahasiswa, seminar,
                        pelatihan, serta festival kemahasiswaan di lingkungan Sekolah Vokasi Universitas Sebelas Maret.
                    </p>
                    <p class="text-muted mb-0 small">
                        <i class="bi bi-geo-alt-fill me-1 text-navy"></i>
                        Jl. Kolonel Sutarto 150K, Jebres, Kec. Jebres, Kota Surakarta, Jawa Tengah 57126
                    </p>
                </div>

                <div class="col-6 col-lg-3">
                    <h5 class="fw-bold">Navigasi</h5>
                    <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small">
                        <li>
                            <RouterLink to="/" class="footer-link">Daftar Event</RouterLink>
                        </li>
                        <li v-if="!userAktif || userAktif.role === 'peserta'">
                            <RouterLink to="/tiketsaya" class="footer-link">Tiket Saya</RouterLink>
                        </li>
                        <li v-if="userAktif && userAktif.role !== 'panitia'">
                            <RouterLink to="/pengaturanakun" class="footer-link">Pengaturan Akun</RouterLink>
                        </li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3">
                    <h5 class="fw-bold">Akses &amp; Informasi</h5>
                    <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small">
                        <template v-if="!userAktif">
                            <li>
                                <RouterLink to="/masuk" class="footer-link">Masuk Akun</RouterLink>
                            </li>
                            <li>
                                <RouterLink to="/daftar" class="footer-link">Daftar Peserta Baru</RouterLink>
                            </li>
                        </template>
                        <li v-else-if="userAktif.role === 'panitia'">
                            <RouterLink to="/panitia" class="footer-link">Panel Panitia</RouterLink>
                        </li>
                        <li v-else-if="userAktif.role === 'super_admin'">
                            <RouterLink to="/admin" class="footer-link">Panel SuperAdmin</RouterLink>
                        </li>
                        <li class="text-muted">
                            <i class="bi bi-envelope me-1"></i> panitia@svevent.uns.ac.id
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>
</template>

<style scoped>
h5,
.text-navy {
    color: #00236F;
}

.footer-link {
    color: #475569;
    text-decoration: none;
    transition: color 0.2s ease;
}

.footer-link:hover {
    color: #00236F;
    text-decoration: underline;
}
</style>
