# FE-12 — Peran Pengurus, Serah Terima Ketua, dan Audit Log

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-11](FE-11-account-management.md), [BE-11](../be/BE-11-roles-ketua.md), [BE-12](../be/BE-12-authorization-base.md) |
| Mencakup | FE-AUTH-05, FE-AUTH-06, FR-AUTH-08, FR-AUTH-09, FR-SEC-04 |
| Kontrak halaman | `Pengurus/Akun/Index` (bagian peran), `Pengurus/Audit/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE-11/12 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan Ketua RT menetapkan/mencabut peran Sekretaris dan Bendahara, melakukan serah terima jabatan Ketua dengan aman, serta memeriksa jejak audit di `/pengurus/audit`.

## Baca dulu

- `docs/prd-frontend.md` §5 (`ConfirmDialog`, `DataTable`), §8.1 (`FE-AUTH-05`, `FE-AUTH-06`)
- `docs/system-design/authorization.md` §2 (Akun & peran)
- `docs/system-design/pages.md` (§4.1b, §4.1c — status `final` dari `BE-11` dan `BE-12`)
- `resources/js/pages/Pengurus/Akun/Index.vue`, `resources/js/pages/Pengurus/Audit/Index.vue` (versi fungsional awal dari `BE-11`/`BE-12`)

## Lingkup

- **Tab Peran Pengurus (`FE-AUTH-05` di `Pengurus/Akun/Index.vue`):**
  - Tampilkan tab "Akun Warga" dan "Peran Pengurus" (tab Peran hanya muncul bila flag izin dari kontrak `BE-11` mengizinkan).
  - Antarmuka penetapan dan pencabutan peran `sekretaris` dan `bendahara` (`PUT /pengurus/peran/{user}`) disertai informasi bahwa pemberian peran pengurus akan mewajibkan akun target mengganti kata sandi (minimal 8 karakter) dan pencabutan peran akan mencabut sesi aktifnya.
  - Bagian & dialog **Serah Terima Ketua RT** (`POST /pengurus/peran/serah-ketua`): pilih akun tujuan, peringatan jelas bahwa peran Ketua Anda langsung berpindah dalam satu transaksi, dan `ConfirmDialog` dengan `confirmTextMatch` yang mewajibkan mengetik persis `username` calon Ketua baru sebelum tombol kirim aktif.
- **Audit Log (`FE-AUTH-06` di `resources/js/pages/Pengurus/Audit/Index.vue`):**
  - Halaman hanya-baca dengan `DataTable` (kartu di HP, tabel di desktop) menampilkan waktu (`DateLabel`), pelaku, aksi, objek, serta tombol/panel lipat untuk melihat ringkasan perubahan `before`/`after` (yang sudah termasking dari server).
  - Filter rentang tanggal, modul/aksi, dan pelaku lewat query string.
- Sinkronkan tipe TypeScript di `resources/js/types/pages/Akun.ts` dan `Audit.ts` dengan `pages.md`.

## Di luar lingkup

- Pengalihan akun kepala keluarga karena mutasi (`FE-15`).

## Kriteria selesai

- [x] Tombol Serah Terima Ketua tidak bisa dikirim sebelum pengguna mengetik ulang `username` calon Ketua dengan tepat.
- [x] Semua kontrol kelola peran mengikuti flag `can.*` dari server.
- [x] Halaman Audit Log bersifat murni baca, menampilkan filter dan paginasi tanpa error, serta nyaman dibaca di 360 px maupun 1280 px. *(inspeksi kode & test BE lulus; uji visual interaktif browser 360 px & 1280 px belum dijalankan)*
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan feature test `assertInertia` dari `BE-11` dan `BE-12` tetap lulus.
- Uji manual alur penetapan peran, validasi ketik username serah terima Ketua, dan filter Audit Log di 360 px & 1280 px.

## Log kerja

- 2026-12-13: Melengkapi tab **Peran Pengurus** pada `resources/js/pages/Pengurus/Akun/Index.vue` (tampil hanya bila `can.handover_ketua || accounts.data.some((a) => a.can.manage_roles)`), lengkap dengan informasi aturan peran, daftar akun yang memiliki `can.manage_roles` dengan `ConfirmDialog` untuk penetapan/pencabutan `assignable_roles`, serta bagian Serah Terima Jabatan Ketua RT (`can.handover_ketua`) dengan `ConfirmDialog` wajib ketik ulang `username` target.
- 2026-12-13: Merancang ulang `resources/js/pages/Pengurus/Audit/Index.vue` menjadi halaman murni baca berbasis `DataTable` (kartu mobile 360 px dan tabel desktop), filter tanggal/modul/pelaku lewat query string (sentinel non-kosong untuk opsi "Semua modul" pada `Select`), `DateLabel`, fallback `'Sistem'` / `'-'`, dan `<details>` JSON `before`/`after` yang aman terhadap lebar 360 px (`overflow-x-auto break-all whitespace-pre-wrap`). Memverifikasi `Akun.ts` dan `Audit.ts` sudah sinkron dengan `pages.md` §4.1b dan §4.1c.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- **File penting:** `resources/js/pages/Pengurus/Akun/Index.vue`, `resources/js/pages/Pengurus/Audit/Index.vue`, `resources/js/types/pages/Akun.ts`, `resources/js/types/pages/Audit.ts`.
- **Perintah cek:** `bun run check`, `bun run types:check`, `bun run build` (`vp build` 3.53s), `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` (0 error), dan seluruh `php artisan test` (243 tests, 4087 assertions, termasuk `RoleManagementTest` & `AuditLogViewerTest`) lulus pasca edit final.
- **Asumsi:** Daftar kandidat serah terima Ketua dan daftar kelola peran membaca `accounts.data` (terpaginasi 20 per halaman) sesuai kontrak `PengurusAkunIndexProps`; kontrol paginasi dan pintasan reset filter disediakan di tab Peran bila diperlukan. Akun nonaktif menampilkan petunjuk aktivasi dan menonaktifkan tombol penetapan peran baru di UI sejalan dengan aturan `AssignRole`.
- **Sisa pekerjaan:** Uji manual interaktif di browser pada lebar 360 px dan 1280 px untuk alur penetapan peran, serah terima Ketua, dan filter Audit Log.
