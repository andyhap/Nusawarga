# FE-30 — Jenis Iuran dan Persetujuan Tarif

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-30](../be/BE-30-dues-types-rates.md) |
| Mencakup | FE-IUR-04, FR-IUR-01, FR-IUR-02 |
| Kontrak halaman | `Pengurus/Iuran/Jenis` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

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

- [x] Seluruh nominal memakai `Money` / `MoneyInput` dan bulan memakai `MonthLabel`.
- [x] Tarif `disetujui` tidak pernah menampilkan tombol edit/hapus, dan aksi Setujui/Tolak murni mengikuti `can.*` dengan `ConfirmDialog`.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(`bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` 243/243 lulus; verifikasi visual browser 360 px & 1280 px menyusul saat review)*

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-30` lulus.
- Uji tambah jenis iuran, ajukan draf tarif sebagai Bendahara, dan setujui/tolak sebagai Ketua di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan `resources/js/pages/Pengurus/Iuran/Jenis.vue` (`FE-IUR-04`) tanpa pembungkus `<AppLayout>` (memakai persistent layout dari `app.ts`): header dengan `<MonthLabel :value="props.current_month" />`, tombol **Tambah Jenis Iuran** dan **Ajukan Tarif Baru** sesuai `props.can.*`, banner amber saat `props.pending_rates_total > 0`, `<EmptyState>`, kartu per jenis iuran dengan status aktif/nonaktif dan kotak `current_rate`, dialog tambah/ubah jenis iuran (`Switch` `is_active`), daftar riwayat & usulan tarif responsif (kartu `md:hidden` + tabel `hidden md:block`) dengan `Money`, `MonthLabel`, `StatusBadge`, `DateLabel`, dialog ajukan/ubah draf tarif (`MoneyInput` + `<Input type="month">` + `focusFirstError`), serta `<ConfirmDialog>` untuk Hapus Draf, Setujui, dan Tolak (`decision_note` wajib) murni mengikuti `rate.can.*`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- **File berubah:** `resources/js/pages/Pengurus/Iuran/Jenis.vue`, `docs/tickets/fe/FE-30-dues-types-rates.md`.
- **Pemeriksaan dijalankan:** `bun run check` (lulus), `bun run types:check` (`vue-tsc --noEmit`, lulus), `bun run build` (`vp build` 4,39 detik, lulus), `php artisan test` (243/243 tests, 4087 assertions lulus termasuk `DuesTypesAndRatesTest`), serta pemindaian statis nol em dash, nol `dark:`, nol `v-html`, nol `localStorage`/`console.log`, dan nol `<AppLayout>`.
- **Sisa pekerjaan:** Uji visual/interaktif di browser pada lebar 360 px & 1280 px saat review.
