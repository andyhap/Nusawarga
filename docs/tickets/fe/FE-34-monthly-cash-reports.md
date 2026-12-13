# FE-34 — Laporan Kas Bulanan Pengurus dan Warga

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-33](FE-33-cash-book.md), [BE-33](../be/BE-33-cash-book-reports.md) |
| Mencakup | FE-KAS-02, FE-KAS-03, FR-KAS-04, FR-KAS-05, FR-KAS-06 |
| Kontrak halaman | `Pengurus/LaporanKas/Index`, `LaporanKas/Index`, `LaporanKas/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan Bendahara mengajukan laporan kas bulanan (mengunci bulan terkait), Ketua menyetujui atau menolaknya, serta seluruh warga membaca laporan kas yang sudah terbit secara transparan.

## Baca dulu

- `docs/prd-frontend.md` §5 (`ConfirmDialog`, `Money`, `MonthLabel`), §7, §8.4 (`FE-KAS-02`, `FE-KAS-03`)
- `docs/system-design/workflows.md` §4
- `docs/system-design/pages.md` (kontrak laporan kas dari `BE-33`)

## Lingkup

- **`resources/js/pages/Pengurus/LaporanKas/Index.vue` (`FE-KAS-02`):**
  - Daftar periode bulan beserta `StatusBadge` (`diajukan` Menunggu Persetujuan, `terbit` Terbit, `ditolak` Ditolak, atau belum diajukan), pratinjau angka snapshot, dan catatan penolakan bila ada.
  - Tombol **Ajukan Laporan** (`POST /pengurus/laporan-kas/{bulan}/ajukan`, mengikuti `can.submit`) dengan `ConfirmDialog` yang memperingatkan tegas bahwa bulan tersebut akan langsung **terkunci** dari entri kas baru.
  - Tombol **Setujui & Terbitkan** serta **Tolak** (catatan wajib di `ConfirmDialog`) untuk Ketua RT (`can.approve` / `can.reject`), menyinkronkan badge `counts.laporan_kas_menunggu`.
- **`resources/js/pages/LaporanKas/Index.vue` & `LaporanKas/Show.vue` (`FE-KAS-03`):**
  - Daftar laporan bulanan berstatus `terbit` yang nyaman dijelajahi warga di HP.
  - Halaman detail bulan menampilkan 4 kartu metrik bersih (Saldo Awal, Total Pemasukan, Total Pengeluaran, Saldo Akhir dengan aksen `#047857`) + kartu **% KK Lunas** bulan tersebut, diikuti rincian masuk/keluar per pos dan kategori tanpa menampilkan identitas tunggakan KK mana pun.

## Di luar lingkup

- Entri kas harian (`FE-33`).

## Kriteria selesai

- [x] Pengajuan laporan kas menampilkan konfirmasi penguncian bulan, dan penolakan Ketua mewajibkan catatan.
- [x] Halaman laporan warga tidak memuat identitas KK mana pun dan tampil bersih di 360 px maupun 1280 px.
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-33` untuk seluruh halaman laporan kas lulus.
- Uji alur ajukan → tolak → ajukan ulang → setujui → lihat sebagai warga di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan `resources/js/pages/Pengurus/LaporanKas/Index.vue`, `resources/js/pages/LaporanKas/Index.vue`, dan `resources/js/pages/LaporanKas/Show.vue` sesuai kontrak `PengurusLaporanKasIndexProps`, `LaporanKasIndexProps`, dan `LaporanKasShowProps` (tanpa identitas KK di halaman warga, konfirmasi penguncian bulan pada ajukan/ajukan ulang, serta alasan penolakan wajib di `ConfirmDialog`).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File diubah: `resources/js/pages/Pengurus/LaporanKas/Index.vue`, `resources/js/pages/LaporanKas/Index.vue`, `resources/js/pages/LaporanKas/Show.vue`.
- Pemeriksaan yang dijalankan:
  - `bun run check` (`vp check`, 108 berkas): lulus (0 warning, 0 error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - `bun run build` (`vp build`): lulus (6,15 detik).
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse`: lulus (0 error).
  - `php artisan test --filter="...CashReport..."`: 45/45 Batch 3 tests (1007 assertions) lulus.
  - Audit statis antislop: bersih.
- Catatan: dari sisi kode, halaman warga tidak menampilkan identitas/tunggakan KK mana pun dan sudah disusun responsif (`lg:hidden` / `lg:block`, `min-h-11`); verifikasi visual langsung di browser (360 px & 1280 px) menunggu tahap `review`.
