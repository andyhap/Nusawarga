# FE-42 — Kegiatan + RSVP, Kontak Darurat, dan Statistik Penduduk

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-41](../be/BE-41-information.md) |
| Mencakup | FE-INF-03, FE-INF-04, FE-WRG-08, FR-INF-02, FR-INF-03, FR-INF-04, FR-INF-05 |
| Kontrak halaman | `Kegiatan/Index`, `Kegiatan/Show`, `KontakDarurat/Index`, `Statistik/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] `package.json` dan `bun.lock` tidak berubah (kalender dan grafik batang dibuat murni dengan Vue + Tailwind/SVG).
- [ ] Form RSVP menghormati `can.rsvp` dan batas jumlah anggota aktif KK; sel statistik tersupresi tampil `< 3`.
- [ ] Tombol `tel:` dan `https://wa.me/` aman (hanya skema dan digit nomor yang tervalidasi) serta nyaman disentuh di 360 px.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-41` lulus.
- Uji mode Daftar vs Kalender kegiatan, kirim/ubah RSVP, filter Kontak Darurat, dan tampilan `< 3` pada Statistik di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
