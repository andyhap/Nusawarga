# FE-11 — Kelola Akun Warga oleh Pengurus

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-10](../be/BE-10-auth-accounts.md) |
| Mencakup | FE-AUTH-04, FR-AUTH-03, FR-AUTH-04, FR-AUTH-11 |
| Kontrak halaman | `Pengurus/Akun/Index` bagian akun (`docs/system-design/pages.md` §4.1b — status `final` untuk bagian akun) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Seluruh tombol aksi hanya muncul berdasarkan `can.create` dan `account.can.*` (tanpa mengecek peran di sisi klien).
- [ ] Reset sandi dan penonaktifan akun wajib melewati `ConfirmDialog`.
- [ ] Sandi sementara dari `flash.secret` tampil di dialog sekali-tampil dengan tombol salin yang berfungsi.
- [ ] Pencarian `q`, filter `status`, dan paginasi bekerja mulus di 360 px (daftar kartu) dan 1280 px (tabel).
- [ ] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test --filter=AccountManagementTest` lulus.

## Test / verifikasi wajib

- Jalankan `php artisan test --filter=AccountManagementTest`.
- Uji alur buat akun, ubah username, reset sandi (salin secret), filter status, dan nonaktifkan akun di 360 px dan 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
