# SV Event Fullstack (Vue 3 + Laravel API)

Proyek terpadu **SV Event** yang menggabungkan frontend (`frontend/`) dan backend (`backend/`) dalam satu folder kerja. Seluruh data akun, event, sesi, pendaftaran tiket, presensi, dan admin diambil langsung dari database backend.

## Struktur Folder

- `backend/` — Laravel 13 REST API + Sanctum + SQLite (`database/database.sqlite`)
- `frontend/` — Vue 3 + Vite + Bootstrap 5 (terhubung ke `/api` melalui Vite proxy ke `http://127.0.0.1:8000`)
- `dev.mjs` — Skrip untuk menjalankan backend dan frontend secara bersamaan

## Cara Menjalankan

Dari folder utama (`sv-event-fullstack`):

```bash
npm run dev
```

Lalu buka browser ke: **http://localhost:5173**

Perintah lainnya:
- `npm run test` — Menjalankan 24 pengujian backend (`php artisan test`)
- `npm run build` — Build produksi frontend

## Akun Contoh dari Database Seeder Backend

Kata sandi semua akun contoh: `password`

| Peran | Email |
|---|---|
| SuperAdmin (BEM SV) | `admin@svevent.test` |
| Panitia D3 TI | `panitia.d3ti@svevent.test` |
| Panitia HIMADEPSI | `panitia.himadepsi@svevent.test` |
| Peserta 1 | `budi@svevent.test` |
| Peserta 2 | `siti@svevent.test` |
