# FE-10 — Login dan Ganti Kata Sandi (termasuk mode paksa)

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-04](FE-04-shared-interactive-components.md), [BE-10](../be/BE-10-auth-accounts.md) |
| Mencakup | FE-AUTH-01, FE-AUTH-02, FR-AUTH-01, FR-AUTH-02, FR-AUTH-05, FR-AUTH-07 |
| Kontrak halaman | `Auth/Login`, `Akun/KataSandi` (`docs/system-design/pages.md` §4.1, §4.1a — status `final`) |
| Dikerjakan oleh | Agent FE-10 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menyempurnakan layar Login dan Ganti Kata Sandi (yang sudah memiliki versi fungsional awal dari `BE-10`) agar mengikuti desain bersih Nusawarga, komponen `FormField`, fokus error otomatis, dan mode paksa tanpa navigasi.

## Baca dulu

- `docs/prd-frontend.md` §3, §4.3, §8.1 (`FE-AUTH-01`, `FE-AUTH-02`), §9
- `docs/system-design/pages.md` §4.1 (`Auth/Login`), §4.1a (`Akun/KataSandi`)
- `resources/js/pages/Auth/Login.vue`, `resources/js/pages/Akun/KataSandi.vue`

## Lingkup

- **`Auth/Login.vue` (`FE-AUTH-01`):**
  - Tata ulang di dalam `AuthLayout` baru: kartu `#FFFFFF` bersih, input username & `PasswordInput` dengan `FormField` dan target sentuh ≥ 44 px, tanpa checkbox "Ingat saya" dan tanpa tautan lupa sandi mandiri (tambahkan teks bantuan singkat: hubungi Sekretaris RT bila lupa kata sandi).
  - Tampilkan banner info/peringatan bersih untuk `props.status` (mis. "Sesi berakhir, silakan masuk lagi") tanpa class `dark:*`.
  - Tangani error kredensial umum (`errors.username`) maupun pembatasan percobaan HTTP 429 dengan jelas dan fokus otomatis ke field bermasalah.
- **`Akun/KataSandi.vue` (`FE-AUTH-02`):**
  - Bungkus form dalam kartu `#FFFFFF` membulat di atas `#F1F5F9` memakai `FormField` untuk kata sandi lama, baru, dan konfirmasi.
  - Tampilkan aturan panjang kata sandi secara ramah dari props (`min_password_length` karakter, maks `max_password_bytes` byte).
  - Saat `must_change_password === true`, tampilkan pemberitahuan jelas bahwa sandi sementara wajib diganti sebelum membuka menu lain, dan pastikan `AppLayout` berjalan dalam mode paksa (tanpa bar bawah, sidebar, maupun lonceng notifikasi).

## Di luar lingkup

- Kelola akun warga oleh pengurus (`FE-11`).

## Kriteria selesai

- [x] Tidak ada tombol "Ingat saya", registrasi, atau reset via email di layar Login.
- [x] Saat `must_change_password === true`, pengguna hanya melihat form Ganti Kata Sandi dan tombol Keluar.
- [x] Tombol kirim nonaktif saat proses, nilai input non-rahasia tidak hilang saat gagal validasi, dan fokus berpindah ke field error pertama.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(cek lint, typecheck, build, dan 243 Pest tests lulus; uji visual interaktif browser 360 px & 1280 px belum dijalankan)*

## Test / verifikasi wajib

- Jalankan `php artisan test --filter=AuthenticationTest` dan `php artisan test --filter=PasswordAndSessionTest` untuk memastikan `assertInertia` kontrak `BE-10` tetap hijau.
- Uji visual di 360 px dan 1280 px untuk kondisi normal, error login, sesi habis, dan `must_change_password`.

## Log kerja

- 2026-12-13: Memperbarui `resources/js/pages/Auth/Login.vue` (`FE-AUTH-01`) menggunakan `useForm`, `FormField`, `PasswordInput`, banner `status` (`role="status"`), fokus otomatis ke field error pertama lewat `focusFirstError`, penanganan HTTP 429 via `onHttpException` agar pesan rate limit tampil di `errors.username` tanpa dialog raw Inertia, placeholder format netral (`Masukkan username akun KK`), serta catatan bantuan menghubungi Sekretaris RT.
- 2026-12-13: Memperbarui `resources/js/pages/Akun/KataSandi.vue` (`FE-AUTH-02`) dengan kartu `#FFFFFF` (`rounded-2xl border-slate-200`), banner peringatan mode paksa (`role="alert"` saat `must_change_password === true`) yang selaras dengan mode header minimal di `AppLayout.vue`, informasi aturan panjang dari props (`min_password_length` & `max_password_bytes`), serta tiga field `FormField` + `PasswordInput` dengan target sentuh >= 44 px dan `focusFirstError`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- Berkas diubah:
  - `resources/js/pages/Auth/Login.vue`
  - `resources/js/pages/Akun/KataSandi.vue`
  - `docs/tickets/fe/FE-10-login-password.md`
- Cek yang sudah dijalankan:
  - `bunx vp check resources/js/pages/Auth/Login.vue resources/js/pages/Akun/KataSandi.vue`: lulus (format & lint tanpa peringatan).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
- Verifikasi koordinator pasca Wave 3:
  - `bun run check` (107 file terformat, 0 lint warning/error pada 100 file), `bun run types:check` (`vue-tsc --noEmit`), dan `bun run build` lulus (`vp build` 3.53s).
  - `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` (0 error), dan `php artisan test` (243 tests, 243 passed, 4087 assertions, termasuk `AuthenticationTest` & `PasswordAndSessionTest`) lulus.
- Belum dijalankan: uji visual interaktif browser pada lebar 360 px dan 1280 px (kondisi normal, error login, sesi berakhir, dan `must_change_password`).
