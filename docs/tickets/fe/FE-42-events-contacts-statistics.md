# FE-42 — Kegiatan + RSVP, Kontak Darurat, dan Statistik Penduduk

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-41](../be/BE-41-information.md) |
| Mencakup | FE-INF-03, FE-INF-04, FE-WRG-08, FR-INF-02, FR-INF-03, FR-INF-04, FR-INF-05 |
| Kontrak halaman | `Kegiatan/Index`, `Kegiatan/Show`, `KontakDarurat/Index`, `Statistik/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menyediakan halaman kegiatan warga dengan kalender bulan ringan dan konfirmasi kehadiran (RSVP), direktori kontak darurat satu-ketuk, serta visualisasi statistik penduduk ringan tanpa pustaka tambahan.

## Baca dulu

- `docs/prd-frontend.md` §3 (komponen ringan tanpa library baru), §8.2 (`FE-WRG-08`), §8.5 (`FE-INF-03`, `FE-INF-04`)
- `docs/decisions.md` (entri 2026-12-12)
- `docs/system-design/pages.md` (kontrak `Kegiatan/*`, `KontakDarurat/Index`, `Statistik/Index` dari `BE-41`)

## Lingkup

- **`resources/js/pages/Kegiatan/Index.vue` & `Kegiatan/Show.vue` (`FE-INF-03`):**
  - Toggle tampilan **Daftar** dan **Kalender Bulan** (grid kalender bulan HTML/Tailwind ringan tanpa paket eksternal, navigasi bulan sebelumnya/berikutnya, penanda titik `#047857` pada tanggal yang memiliki kegiatan).
  - Halaman detail menampilkan waktu mulai–selesai (`DateLabel`), lokasi, deskripsi, serta kartu **Konfirmasi Kehadiran KK** (`PUT /kegiatan/{kegiatan}/kehadiran`): pilihan Hadir / Tidak Hadir dan jumlah orang (1 s.d. batas `max_headcount` dari props). Saat kegiatan sudah dimulai (`can.rsvp === false`), tampilkan status RSVP terakhir dalam keadaan terkunci.
  - Siapkan ruang bagian bawah `Kegiatan/Show.vue` untuk galeri dokumentasi kegiatan (`FE-53`).
- **`resources/js/pages/KontakDarurat/Index.vue` (`FE-INF-04`):**
  - Filter pill kategori (`semua`, `puskesmas`, `damkar`, `polisi`, `ambulans`, `lainnya`).
  - Kartu kontak bersih dengan nama, kategori, alamat, serta tombol besar ramah sentuh **Telepon** (`tel:...`) dan **WhatsApp** (`https://wa.me/...` bila nomor seluler/tersedia).
- **`resources/js/pages/Statistik/Index.vue` (`FE-WRG-08`):**
  - Kartu metrik utama (Jumlah KK Aktif, Jumlah Jiwa Aktif, Tetap vs Pendatang) bergaya bersih dengan angka aksen `#047857`.
  - Komponen grafik batang horizontal ringan berbasis HTML/Tailwind/SVG (dapat dipakai ulang di Dashboard Ketua `FE-54`) untuk komposisi jenis kelamin dan kelompok umur; kategori yang disupresi privasi dari server ditampilkan jelas sebagai `< 3` tanpa mengarang angka.

## Di luar lingkup

- Galeri foto dokumentasi kegiatan (`FE-53`).
- Halaman kelola pengumuman/kegiatan/kontak untuk pengurus (`FE-43`).

## Kriteria selesai

- [x] `package.json` dan `bun.lock` tidak berubah (kalender dan grafik batang dibuat murni dengan Vue + Tailwind/SVG).
- [x] Form RSVP menghormati `can.rsvp` dan batas jumlah anggota aktif KK; sel statistik tersupresi tampil `< 3`.
- [x] Tombol `tel:` dan `https://wa.me/` aman (hanya skema dan digit nomor yang tervalidasi) serta nyaman disentuh di 360 px.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-41` lulus.
- Uji mode Daftar vs Kalender kegiatan, kirim/ubah RSVP, filter Kontak Darurat, dan tampilan `< 3` pada Statistik di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan `resources/js/components/shared/StatBarChart.vue`, `resources/js/pages/Kegiatan/Index.vue`, `resources/js/pages/Kegiatan/Show.vue`, `resources/js/pages/KontakDarurat/Index.vue`, dan `resources/js/pages/Statistik/Index.vue` sesuai kontrak `docs/system-design/pages.md`, `FE-INF-03`, `FE-INF-04`, `FE-WRG-08`, dan aturan antislop (tanpa menambah dependency dan tanpa mengedit `shared/index.ts`).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File dibuat / diubah:
  - `resources/js/components/shared/StatBarChart.vue` (komponen grafik batang horizontal murni Vue + Tailwind untuk `FE-42` dan siap dipakai ulang `FE-54`; menghitung skala hanya dari item tidak disupresi, menampilkan batang putus-putus netral + teks `<3` dari `item.display` + badge `Disamarkan` untuk `is_suppressed`).
  - `resources/js/pages/Kegiatan/Index.vue` (toggle Daftar / Kalender Bulan `min-h-11`, filter cakupan `mendatang`/`selesai`/`semua`, grid kalender 7 kolom `Sen`-`Min` murni Vue+Tailwind dengan navigasi bulan `GET /kegiatan?month=...`, titik hijau `#047857`, dan panel agenda tanggal terpilih).
  - `resources/js/pages/Kegiatan/Show.vue` (detail kegiatan, tombol rekap pengurus saat `can.view_recap`, form RSVP `PUT /kegiatan/{event}/kehadiran` saat `can.rsvp` dengan Hadir/Tidak Hadir + jumlah `1..max_headcount`, tampilan terkunci saat `!can.rsvp`, serta ruang `#event-documentation` untuk `FE-53`).
  - `resources/js/pages/KontakDarurat/Index.vue` (filter kategori via query `?category=...`, kartu kontak dengan nomor mono, tombol `min-h-11` Telepon & WhatsApp dengan validasi ketat `startsWith('tel:')` / `/^tel:[0-9+]+$/` dan `startsWith('https://wa.me/')` / `/^https:\/\/wa\.me\/[0-9]+$/`).
  - `resources/js/pages/Statistik/Index.vue` (3 kartu metrik utama KK aktif, jiwa aktif, dan status kependudukan; catatan privasi `suppression_threshold`; `<DateLabel>` `generated_at`; serta dua `<StatBarChart>` untuk jenis kelamin dan kelompok umur).
- Pemeriksaan yang dijalankan:
  - `bun run check`, `vue-tsc --noEmit`, `vp build` (6,15 detik), Pint, dan PHPStan (0 error): lulus.
  - `php artisan test --filter="...Event|EmergencyContact|Statistics..."`: 45/45 Batch 3 tests (1007 assertions) lulus; audit statis bersih (`package.json`/`bun.lock` utuh).
- Belum dijalankan / sisa pekerjaan:
  - Uji visual/sentuh browser pada lebar 360 px dan 1280 px saat `review`.
