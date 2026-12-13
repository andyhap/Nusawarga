# FE-17 — Impor Data Awal Warga Tiga Langkah

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-16](../be/BE-16-import-excel.md) |
| Mencakup | FE-WRG-07, FR-WRG-09, FR-AUTH-03 |
| Kontrak halaman | `Pengurus/Impor/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menyediakan alur impor Excel/CSV tiga langkah yang aman bagi Sekretaris: unggah & validasi dry-run per baris, commit transaksi saat bebas error, dan unduh file kredensial sekali pakai.

## Baca dulu

- `docs/prd-frontend.md` §4.3 (peringatan sebelum meninggalkan halaman panjang), §8.2 (`FE-WRG-07`)
- `docs/system-design/integrations.md` §4 (aturan impor & batas 30 menit unduh kredensial)
- `docs/system-design/pages.md` (§4.2e `Pengurus/Impor/Index` — status `final` di `BE-16`)
- `resources/js/pages/Pengurus/Impor/Index.vue` (versi fungsional awal dari `BE-16`)

## Lingkup

- Buat `resources/js/pages/Pengurus/Impor/Index.vue` (`FE-WRG-07`) dengan indikator 3 langkah yang bersih:
  - **Langkah 1 — Unggah Berkas:** tombol unduh templat `.xlsx` resmi, petunjuk ringkas aturan kolom (1 baris = 1 anggota, tepat 1 kepala keluarga per KK, maks 5 MB / 5.000 baris), dan `FileUpload` untuk mengirim ke `POST /pengurus/impor/validasi`.
  - **Langkah 2 — Hasil Validasi (Dry Run):** kartu ringkasan jumlah KK, jumlah anggota, dan jumlah baris bermasalah; daftar/tabel kesalahan per nomor baris dengan sorotan merah jelas. Tombol lanjut ke Commit **nonaktif** selama masih ada 1 pun error (disediakan tombol "Unggah Ulang Perbaikan").
  - **Langkah 3 — Commit & Unduh Kredensial:** `ConfirmDialog` sebelum menjalankan `POST /pengurus/impor/commit`; setelah selesai, tampilkan kartu sukses menonjol dengan tombol unduh `GET /pengurus/impor/{token}/kredensial` serta peringatan tegas bahwa berkas kredensial (username & sandi sementara) **hanya dapat diunduh satu kali dalam 30 menit**.
- Pasang penjaga navigasi (`beforeunload` + Inertia `router.on('before')`) saat pengguna berada di Langkah 2 (siap commit) atau Langkah 3 (kredensial belum diunduh) agar tidak kehilangan sesi/tautan secara tidak sengaja.

## Di luar lingkup

- Pembuatan akun satuan (`FE-11`, `FE-14`).

## Kriteria selesai

- [x] Tombol Commit terkunci bila hasil validasi memuat error, dan baris bermasalah mudah ditemukan di HP maupun laptop. *(terverifikasi secara kode; uji visual interaktif browser menyusul)*
- [x] Peringatan unduh kredensial sekali pakai tampil jelas beserta penjaga sebelum meninggalkan halaman ketika kredensial belum diunduh.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(`bun run check`, `bun run types:check`, `bun run build`, dan test Pest Wave A termasuk `ResidentImport` lulus; suite penuh & uji visual browser 360 px / 1280 px menyusul)*

## Test / verifikasi wajib

- Pastikan test `assertInertia` `BE-16` lulus.
- Uji tampilan Langkah 1, Langkah 2 (kondisi ada error vs 0 error), dan Langkah 3 di 360 px & 1280 px.

## Log kerja

- 2026-12-13: Membangun ulang `resources/js/pages/Pengurus/Impor/Index.vue` menjadi alur impor tiga langkah (`Unggah Berkas`, `Validasi (Dry Run)`, `Commit & Unduh Kredensial`) di dalam persistent `AppLayout` tanpa wrapper layout ganda. Memakai `FileUpload`, `ConfirmDialog`, `DateLabel`, `EmptyState`, dan `Table` dengan kartu responsif untuk daftar kesalahan per baris dan riwayat impor terakhir pada layar kecil, mengunci tombol commit bila ada error atau `batch_public_id` kosong, serta memasang penjaga navigasi `beforeunload` dan Inertia `router.on('before')` (mengecualikan `/pengurus/impor/commit` dan `/logout`, dibersihkan pada `onBeforeUnmount`).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File berubah:
  - `resources/js/pages/Pengurus/Impor/Index.vue`
  - `docs/tickets/fe/FE-17-import-households.md`
- Pemeriksaan yang sudah dijalankan:
  - `bunx vp check --fix resources/js/pages/Pengurus/Impor/Index.vue && bunx vp check resources/js/pages/Pengurus/Impor/Index.vue`: lulus (0 warning, 0 lint error, format valid).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
- Belum dijalankan / sisa verifikasi:
  - `bun run build`, `php artisan test` (termasuk test `BE-16` `ResidentImportTest`), dan uji visual interaktif browser pada lebar 360 px dan 1280 px untuk Langkah 1, Langkah 2 (error vs bersih), Langkah 3, serta penjaga navigasi.
