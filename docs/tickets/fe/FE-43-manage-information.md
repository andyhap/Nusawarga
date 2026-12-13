# FE-43 — Kelola Pengumuman, Kegiatan, dan Kontak Darurat Pengurus

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-41](FE-41-home-announcements.md), [FE-42](FE-42-events-contacts-statistics.md), [BE-41](../be/BE-41-information.md) |
| Mencakup | FE-INF-05, FR-INF-01, FR-INF-02, FR-INF-03, FR-INF-04 |
| Kontrak halaman | `Pengurus/Informasi/*` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan Sekretaris dan Ketua membuat, menyunting, dan menghapus pengumuman, jadwal kegiatan (beserta melihat rekap kehadiran KK), serta kontak darurat.

## Baca dulu

- `docs/prd-frontend.md` §5 (`RichTextEditor`, `FileUpload`, `ConfirmDialog`), §8.5 (`FE-INF-05`)
- `docs/system-design/routes.md` §Informasi
- `docs/system-design/pages.md` (kontrak `Pengurus/Informasi/*` dari `BE-41` — ikuti persis nama komponen halaman yang ditetapkan di sana)

## Lingkup

- **Kelola Pengumuman (`/pengurus/pengumuman…`):**
  - `DataTable` daftar pengumuman (aktif, terjadwal, kedaluwarsa, tersemat) dengan aksi buat, ubah, sematkan/lepas sematan, dan hapus (`ConfirmDialog`).
  - Form pengumuman memakai `RichTextEditor`, `FileUpload` satu gambar opsional (≤ 2 MB sesuai `upload_rules`), `Switch` sematkan di atas, tanggal terbit, dan tanggal kedaluwarsa opsional.
- **Kelola Kegiatan & Rekap Kehadiran (`/pengurus/kegiatan…`):**
  - `DataTable` kegiatan mendatang & selesai, form tambah/ubah kegiatan (judul, lokasi, waktu mulai & selesai, deskripsi), dan aksi hapus (`ConfirmDialog`).
  - Panel/halaman **Rekap Kehadiran** per kegiatan: total KK hadir, total perkiraan orang, daftar RSVP per KK, serta pintasan menuju unggah dokumentasi bila kegiatan sudah lewat (`FE-53`).
- **Kelola Kontak Darurat (`/pengurus/kontak-darurat…`):**
  - Daftar kontak darurat per kategori, dialog tambah/ubah kontak (kategori, nama, nomor telepon, alamat, urutan tampil), dan hapus (`ConfirmDialog`).

## Di luar lingkup

- Unggah galeri foto dokumentasi pasca-kegiatan (`FE-53`).

## Kriteria selesai

- [x] Nama komponen Vue dan struktur form mengikuti kontrak `Pengurus/Informasi/*` di `pages.md` tanpa penyimpangan.
- [x] Seluruh aksi hapus memakai `ConfirmDialog`, dan form pengumuman memakai `RichTextEditor` + `FileUpload`.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-41` untuk halaman kelola pengurus lulus.
- Uji CRUD pengumuman (dengan gambar & pin), kegiatan + lihat rekap RSVP, dan kontak darurat di 360 px & 1280 px.

## Log kerja

- 2026-12-13: Mengimplementasikan keempat halaman `Pengurus/Informasi/{Pengumuman,Kegiatan,KegiatanKehadiran,KontakDarurat}.vue` sesuai kontrak `docs/system-design/pages.md`, `resources/js/types/pages/Informasi.ts`, dan validasi FormRequest backend, dengan navigasi antar-tab modul informasi, dialog tambah/ubah responsif, konfirmasi hapus `ConfirmDialog`, serta upload multipart `_method: 'put'` untuk ubah pengumuman.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File penting:
  - `resources/js/pages/Pengurus/Informasi/Pengumuman.vue`
  - `resources/js/pages/Pengurus/Informasi/Kegiatan.vue`
  - `resources/js/pages/Pengurus/Informasi/KegiatanKehadiran.vue`
  - `resources/js/pages/Pengurus/Informasi/KontakDarurat.vue`
- Pemeriksaan yang dijalankan:
  - `bun run check`, `vue-tsc --noEmit`, `vp build` (6,15 detik), Pint, PHPStan (0 error), serta `php artisan test` Batch 3 (45/45 tests, 1007 assertions): lulus.
- Sisa pekerjaan: uji visual & interaksi browser pada lebar 360 px dan 1280 px saat `review`.
