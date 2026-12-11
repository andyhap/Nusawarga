# FE-30 — Jenis Iuran dan Persetujuan Tarif

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-30](../be/BE-30-dues-types-rates.md) |
| Mencakup | FE-IUR-04, FR-IUR-01, FR-IUR-02 |
| Kontrak halaman | `Pengurus/Iuran/Jenis` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Memungkinkan Bendahara mengelola jenis iuran serta mengajukan draf tarif bulanan, dan memungkinkan Ketua RT menyetujui atau menolak tarif tersebut.

## Baca dulu

- `docs/prd-frontend.md` §5 (`Money`, `MoneyInput`, `MonthLabel`, `ConfirmDialog`), §7, §8.4 (`FE-IUR-04`)
- `docs/system-design/workflows.md` §2
- `docs/system-design/pages.md` (kontrak `Pengurus/Iuran/Jenis` dari `BE-30`)

## Lingkup

- Buat `resources/js/pages/Pengurus/Iuran/Jenis.vue` (`FE-IUR-04`):
  - Daftar kartu/tabel jenis iuran (= pos kas) beserta status aktif/nonaktif dan tarif yang sedang berlaku (`Money` + `MonthLabel`).
  - Form/dialog tambah atau ubah jenis iuran (`can.*`).
  - Daftar riwayat tarif per jenis iuran (`draf`, `disetujui`, `ditolak`) lengkap dengan bulan mulai berlaku (`effective_from`), pengusul, dan catatan keputusan.
  - Form ajukan tarif baru (`POST /pengurus/iuran/tarif` memakai `MoneyInput` dan pemilih bulan `YYYY-MM`) serta ubah/hapus draf bila diizinkan `can.*`.
  - Tombol **Setujui** dan **Tolak** (dengan catatan wajib di `ConfirmDialog`) untuk Ketua RT sesuai `rate.can.*`, menyinkronkan badge `counts.tarif_menunggu`.
- Tipe TypeScript halaman di `resources/js/types/pages/Keuangan.ts`.

## Di luar lingkup

- Pencatatan pembayaran iuran dan rekap tunggakan (`FE-31`, `FE-32`).

## Kriteria selesai

- [ ] Seluruh nominal memakai `Money` / `MoneyInput` dan bulan memakai `MonthLabel`.
- [ ] Tarif `disetujui` tidak pernah menampilkan tombol edit/hapus, dan aksi Setujui/Tolak murni mengikuti `can.*` dengan `ConfirmDialog`.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-30` lulus.
- Uji tambah jenis iuran, ajukan draf tarif sebagai Bendahara, dan setujui/tolak sebagai Ketua di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
