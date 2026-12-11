# FE-10 — Login dan Ganti Kata Sandi (termasuk mode paksa)

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-04](FE-04-shared-interactive-components.md), [BE-10](../be/BE-10-auth-accounts.md) |
| Mencakup | FE-AUTH-01, FE-AUTH-02, FR-AUTH-01, FR-AUTH-02, FR-AUTH-05, FR-AUTH-07 |
| Kontrak halaman | `Auth/Login`, `Akun/KataSandi` (`docs/system-design/pages.md` §4.1, §4.1a — status `final`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Tidak ada tombol "Ingat saya", registrasi, atau reset via email di layar Login.
- [ ] Saat `must_change_password === true`, pengguna hanya melihat form Ganti Kata Sandi dan tombol Keluar.
- [ ] Tombol kirim nonaktif saat proses, nilai input non-rahasia tidak hilang saat gagal validasi, dan fokus berpindah ke field error pertama.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Jalankan `php artisan test --filter=AuthenticationTest` dan `php artisan test --filter=PasswordAndSessionTest` untuk memastikan `assertInertia` kontrak `BE-10` tetap hijau.
- Uji visual di 360 px dan 1280 px untuk kondisi normal, error login, sesi habis, dan `must_change_password`.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
