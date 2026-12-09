# Authentication

## 1. Model akun

- **Satu akun per KK**, terikat ke `users.household_id`. Akun dipegang kepala keluarga.
- Pengurus tidak punya akun terpisah. Akun KK mereka diberi peran tambahan (`user_roles`).
- Tidak ada registrasi publik maupun peran admin di aplikasi. Fitur registrasi, email verification, dan reset via email dari starter kit Laravel **dihapus**.

## 2. Login

| Aspek | Keputusan |
|---|---|
| Identitas | `username` (citext, `^[a-z0-9._]{3,30}$`), dibuat Sekretaris |
| Mekanisme | Session guard `web` Laravel, cookie sesi `HttpOnly`, `Secure`, `SameSite=Lax` |
| CSRF | Bawaan Laravel (cookie `XSRF-TOKEN` dibaca Inertia/axios) |
| Pesan gagal | Selalu "Username atau kata sandi salah.", termasuk untuk akun nonaktif, agar username tidak bisa ditebak |
| Rate limit | `RateLimiter::for('login')`: 5 per 15 menit per `lower(username)|ip`, dan 20 per 15 menit per `ip`. Respons 429 berpesan umum. |
| Setelah login | `session()->regenerate()`, update `last_login_at`, audit `auth.login` |
| Gagal login | Audit `auth.login_failed` dengan username yang dicoba (tanpa sandi) dan IP |
| Logout | Invalidate sesi, regenerate token CSRF, audit `auth.logout` |

## 3. Kata sandi

| Aturan | Warga | Akun berperan pengurus |
|---|---|---|
| Panjang minimum | 6 | 8 |
| Panjang maksimum | 72 byte (batas bcrypt) | 72 byte |
| Komposisi | Bebas | Bebas |

- Hash memakai bcrypt dengan cost 12 (`Hash::make`).
- **Sandi sementara** dibuat server (10 karakter acak tanpa karakter ambigu), ditampilkan **sekali** ke Sekretaris/Ketua, lalu `must_change_password = true`.
- Middleware `EnsurePasswordChanged` mengalihkan semua route ke halaman ganti sandi selama flag aktif. Pengecualiannya hanya logout dan halaman ganti sandi.
- Saat akun **diberi peran pengurus**, `must_change_password` diaktifkan. Dengan begitu sandi lama yang mungkin < 8 karakter diganti sesuai aturan pengurus.
- Ganti sandi sendiri: wajib memasukkan sandi lama, lalu semua sesi lain akun itu dicabut (`Auth::logoutOtherDevices` + hapus baris `sessions`).
- **Reset oleh pengurus** (Sekretaris atau Ketua): membuat sandi sementara baru, mencabut semua sesi akun target, dan mencatat audit `account.password_reset`. Pengurus tidak dapat mereset akun Ketua kecuali dirinya sendiri sebagai Ketua. Ketua yang lupa sandi dipulihkan lewat artisan.

## 4. Sesi

| Aspek | Keputusan |
|---|---|
| Driver | `database` (`sessions`), sehingga sesi dapat dicabut per akun |
| `SESSION_LIFETIME` | 43200 menit (30 hari), batas untuk warga |
| `expire_on_close` | false |
| Pengurus | Middleware `PengurusIdleTimeout` menyimpan `last_activity_at` di sesi. Bila akun punya peran pengurus dan idle > 8 jam, sesi di-invalidate dan pengguna diarahkan ke login dengan pesan "Sesi berakhir". |
| Remember me | Tidak dipakai, karena masa 30 hari sudah dicakup oleh lifetime sesi |
| Pencabutan | Saat reset sandi, nonaktif akun, pencabutan peran, atau serah terima Ketua, semua sesi akun terkait dihapus |

## 5. Bootstrap dan pemulihan Ketua

```
php artisan nusawarga:ketua:assign {username} [--create]
```
- `--create` membuat akun baru tanpa KK (`household_id` null) dengan sandi sementara yang dicetak ke terminal. Opsi ini dipakai **sekali** saat instalasi pertama.
- Tanpa `--create`, perintah menetapkan peran Ketua ke akun yang sudah ada dan mencabut peran Ketua dari pemegang lama. Ini jalur pemulihan bila Ketua tidak bisa menyerahkan peran sendiri.
- Perintah meminta konfirmasi interaktif, berjalan dalam transaksi, mencabut sesi akun terdampak, dan mencatat audit dengan `actor_label = 'artisan'`.
- Setelah data KK diimpor, akun Ketua bootstrap dapat dihubungkan ke KK-nya lewat perintah yang sama (`--link-household={public_id}`) atau lewat UI Sekretaris.

## 6. Pembuatan dan pengalihan akun KK

- **Buat akun:** Sekretaris membuat akun saat menambah KK atau lewat impor. Username disarankan otomatis (mis. nama kepala keluarga + 2 digit) dan dapat diedit.
- **Pengalihan akun** saat kepala keluarga berganti, dalam satu transaksi:
  1. Tandai kepala lama `meninggal` atau `pindah`, lalu catat mutasi.
  2. Tetapkan anggota lain sebagai `kepala_keluarga`.
  3. Perbarui nomor WA KK.
  4. Reset sandi (sandi sementara) dan cabut semua sesi.
  5. Username boleh diganti.
  6. Catat audit `account.transferred`.

  Bila kepala lama memegang peran pengurus, peran itu **ikut dicabut** dan Ketua harus menetapkan ulang. Bila yang berganti adalah Ketua sendiri, alur ini diblokir sampai peran Ketua diserahkan atau dipulihkan lewat artisan.

## 7. Di luar cakupan versi awal

2FA/TOTP, login lewat OTP WhatsApp, reset mandiri, dan SSO.
