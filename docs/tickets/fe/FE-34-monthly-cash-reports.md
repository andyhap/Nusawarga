# FE-34 — Laporan Kas Bulanan Pengurus dan Warga

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-33](FE-33-cash-book.md), [BE-33](../be/BE-33-cash-book-reports.md) |
| Mencakup | FE-KAS-02, FE-KAS-03, FR-KAS-04, FR-KAS-05, FR-KAS-06 |
| Kontrak halaman | `Pengurus/LaporanKas/Index`, `LaporanKas/Index`, `LaporanKas/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Pengajuan laporan kas menampilkan konfirmasi penguncian bulan, dan penolakan Ketua mewajibkan catatan.
- [ ] Halaman laporan warga tidak memuat identitas KK mana pun dan tampil bersih di 360 px maupun 1280 px.
- [ ] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-33` untuk seluruh halaman laporan kas lulus.
- Uji alur ajukan → tolak → ajukan ulang → setujui → lihat sebagai warga di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
