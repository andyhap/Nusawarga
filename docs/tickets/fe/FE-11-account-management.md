# FE-11 — Kelola Akun Warga oleh Pengurus

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-10](../be/BE-10-auth-accounts.md) |
| Mencakup | FE-AUTH-04, FR-AUTH-03, FR-AUTH-04, FR-AUTH-11 |
| Kontrak halaman | `Pengurus/Akun/Index` bagian akun (`docs/system-design/pages.md` §4.1b — status `final` untuk bagian akun) |
| Dikerjakan oleh | Agent FE-11/12 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menyempurnakan halaman `/pengurus/akun` menjadi antarmuka kelola akun yang lengkap dan ramah HP: pencarian & filter, buat akun, ubah username, konfirmasi nonaktif/reset sandi, serta dialog sekali-tampil untuk sandi sementara.

## Baca dulu

- `docs/prd-frontend.md` §5, §6, §8.1 (`FE-AUTH-04`), §9
- `docs/system-design/pages.md` §4.1b (`Pengurus/Akun/Index`)
- `resources/js/pages/Pengurus/Akun/Index.vue`, `resources/js/types/pages/Akun.ts`

## Lingkup

- Ganti tabel mentah di `resources/js/pages/Pengurus/Akun/Index.vue` dengan `DataTable` (kartu di HP 360 px, tabel di desktop 1280 px) lengkap dengan paginasi `accounts`, pencarian `filters.q`, dan filter `filters.status` (`semua` / `aktif` / `nonaktif`) lewat query string.
- Tampilkan `display_name`, `username`, badge peran (`warga`, `sekretaris`, `bendahara`, `ketua`), status aktif/nonaktif + penanda wajib ganti sandi, serta waktu login terakhir (`DateLabel`).
- Dialog / panel **Buat Akun Baru** (tampil hanya bila `can.create === true`).
- Dialog **Ubah Username** (tampil bila `account.can.update === true`, mengirim `PATCH /pengurus/akun/{user}` dengan `username`).
- Gunakan `ConfirmDialog` untuk aksi **Reset Kata Sandi** (`account.can.reset_password`) dan **Nonaktifkan / Aktifkan Akun** (`account.can.deactivate` / `account.can.update`), menjelaskan dampaknya (semua sesi akun tersebut langsung dicabut).
- **Dialog Sandi Sementara Sekali Tampil:** saat `page.props.flash.secret` terisi setelah buat akun atau reset sandi, buka dialog menonjol berisi sandi sementara dengan tombol **Salin Sandi** (umpan balik "Tersalin") dan peringatan bahwa sandi ini tidak akan ditampilkan lagi setelah dialog ditutup. Pastikan nilai `secret` tidak disimpan ke `localStorage`/`sessionStorage`.
- Siapkan struktur halaman agar mudah diberi tab **Peran Pengurus** saat `FE-12` dikerjakan.

## Di luar lingkup

- Tab Peran Pengurus, serah terima Ketua, dan halaman Audit Log (`FE-12`).

## Kriteria selesai

- [x] Seluruh tombol aksi hanya muncul berdasarkan `can.create` dan `account.can.*` (tanpa mengecek peran di sisi klien).
- [x] Reset sandi dan penonaktifan akun wajib melewati `ConfirmDialog`.
- [x] Sandi sementara dari `flash.secret` tampil di dialog sekali-tampil dengan tombol salin yang berfungsi.
- [x] Pencarian `q`, filter `status`, dan paginasi bekerja mulus di 360 px (daftar kartu) dan 1280 px (tabel). *(inspeksi kode `DataTable` terpenuhi; uji visual interaktif browser 360 px & 1280 px belum dijalankan)*
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test --filter=AccountManagementTest` lulus.

## Test / verifikasi wajib

- Jalankan `php artisan test --filter=AccountManagementTest`.
- Uji alur buat akun, ubah username, reset sandi (salin secret), filter status, dan nonaktifkan akun di 360 px dan 1280 px.

## Log kerja

- 2026-12-13: Mengganti tabel awal di `resources/js/pages/Pengurus/Akun/Index.vue` dengan `DataTable` responsif (kartu di layar kecil dan tabel di desktop), filter pencarian `q` + status (`semua`/`aktif`/`nonaktif`), tombol `Buat Akun` + dialog `FormField`/`focusFirstError` (`can.create`), dialog `Ubah Username` (`row.can.update`), `ConfirmDialog` untuk `Reset Sandi` (`row.can.reset_password`) dan `Nonaktifkan`/`Aktifkan` (`row.is_active ? row.can.deactivate : row.can.update`), serta `<SecretRevealDialog />` untuk menampilkan `flash.secret` satu kali.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- **File penting:** `resources/js/pages/Pengurus/Akun/Index.vue` (berbagi halaman dengan `FE-12`), `resources/js/types/pages/Akun.ts` (sudah sinkron dengan kontrak `pages.md` §4.1b).
- **Perintah cek:** `bun run check`, `bun run types:check`, `bun run build` (`vp build` 3.53s), `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` (0 error), dan seluruh `php artisan test` (243 tests, 4087 assertions, termasuk `AccountManagementTest`) lulus pasca edit final.
- **Asumsi:** Jika seluruh aksi pada baris bernilai `false` (misalnya Sekretaris melihat akun Ketua RT), sel aksi menampilkan `'-'` dan kartu HP menyembunyikan area tombol aksi.
- **Sisa pekerjaan:** Verifikasi manual interaktif di browser pada lebar 360 px dan 1280 px (alur buat akun, ubah username, reset sandi + salin secret, filter status, dan nonaktifkan akun).
