# FE-41 — Beranda Warga dan Detail Pengumuman

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [BE-41](../be/BE-41-information.md) |
| Mencakup | FE-INF-01, FE-INF-02, FR-INF-01, NFR-FE-05, NFR-FE-08 |
| Kontrak halaman | `Beranda`, `Pengumuman/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Menghadirkan halaman Beranda `/` yang informatif dan hangat bagi warga (ringkasan pribadi + pengumuman RT) serta halaman baca detail pengumuman yang aman dan ringan di HP.

## Baca dulu

- `docs/prd-frontend.md` §3, §5 (`SafeHtml`), §8.5 (`FE-INF-01`, `FE-INF-02`), §9 (`NFR-FE-05`, `NFR-FE-08`)
- `docs/system-design/pages.md` (kontrak `Beranda` & `Pengumuman/Show` dari `BE-41`)

## Lingkup

- **`resources/js/pages/Beranda.vue` (`FE-INF-01`, route `/`):**
  - Sapaan ringkas dengan nama pengguna & label RT 66.
  - Deretan kartu ringkasan pribadi dari props server (hanya merender kartu yang datanya dikirim: pengajuan surat yang menunggu perbaikan/siap diambil, ringkasan status iuran KK, dan kegiatan terdekat) dengan tautan cepat ke halaman terkait.
  - Daftar **Pengumuman RT**: kartu pengumuman yang disematkan (`is_pinned`) ditonjolkan di urutan paling atas dengan badge hijau lembut "Disematkan", diikuti pengumuman terbaru yang masih aktif (`Paginated`), thumbnail gambar `loading="lazy"` bila ada, tanggal terbit (`DateLabel`), dan `EmptyState` bila belum ada pengumuman.
  - Bersihkan `resources/js/pages/Dashboard.vue` placeholder starter kit bila route `/dashboard` sudah digantikan `/` oleh `BE-41`.
- **`resources/js/pages/Pengumuman/Show.vue` (`FE-INF-02`, route `/pengumuman/{id}`):**
  - Kartu artikel bersih (`#FFFFFF`), judul, tanggal terbit, penanda sematan, gambar utama (`loading="lazy"`, proporsional tanpa menggeser layout), isi HTML yang dirender eksklusif lewat `SafeHtml`, dan tombol kembali ke Beranda.
- Tipe TypeScript halaman di `resources/js/types/pages/Informasi.ts`.

## Di luar lingkup

- Kalender kegiatan, kontak darurat, dan statistik penduduk (`FE-42`).
- Halaman CRUD informasi pengurus (`FE-43`).

## Kriteria selesai

- [ ] Konten HTML pengumuman hanya dirender melalui `SafeHtml`, dan semua gambar memakai `loading="lazy"`.
- [ ] Tidak ada lagi halaman placeholder `Dashboard.vue` starter kit yang membingungkan dengan Dashboard Ketua (`/pengurus/dashboard`).
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-41` untuk `Beranda` dan `Pengumuman/Show` lulus.
- Uji tampilan Beranda (dengan/tanpa pengumuman tersemat & gambar) serta detail pengumuman di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
