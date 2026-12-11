# BE-10 — Akun KK, login username, sandi, dan sesi

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-04](BE-04-security-foundation.md) |
| Mencakup | FR-AUTH-01, FR-AUTH-02, FR-AUTH-03, FR-AUTH-04, FR-AUTH-05, FR-AUTH-06, FR-AUTH-07, FR-AUTH-11 |
| Kontrak halaman | `Auth/Login`, `Akun/KataSandi`, `Pengurus/Akun/Index` |
| Dikerjakan oleh | Antigravity |
| Mulai / selesai | 2026-12-11 / 2026-12-11 |

## Tujuan

Pengguna bisa masuk dengan username, dan pengurus bisa membuat/mereset/menonaktifkan akun.

## Baca dulu

- `docs/system-design/authentication.md §1–§4, §6`
- `docs/system-design/data-model.md §2`
- `docs/system-design/authorization.md Akun & peran`
- `docs/system-design/pages.md §3, §4.1`
- Kriteria penerimaan FR-AUTH-01, FR-AUTH-02, FR-AUTH-03, FR-AUTH-04, FR-AUTH-05, FR-AUTH-06, FR-AUTH-07, FR-AUTH-11 di `docs/prd-backend.md`

## Lingkup

- Migrasi `users` dan `user_roles` sesuai data-model (username citext, `must_change_password`, `is_active`, partial unique satu Ketua).
- Login username dengan pesan gagal umum, rate limiter `login` dua lapis, audit login/gagal/logout.
- Kebijakan sandi 6/8 karakter dan maks 72 byte; sandi sementara 10 karakter tanpa karakter ambigu, tampil sekali via `flash.secret`.
- Middleware `EnsurePasswordChanged` dan `PengurusIdleTimeout`; driver sesi database, lifetime 43200 menit.
- Ganti sandi sendiri mencabut sesi lain; reset oleh S/K mencabut semua sesi target; S tidak bisa mereset Ketua.
- Nonaktifkan akun mencabut sesi dan login berikutnya gagal dengan pesan umum. Ketua aktif tidak bisa dinonaktifkan.
- Shared props `auth`, `nav`, `counts`, `flash` (pages.md §3).
- Tulis kontrak `Auth/Login` (final), `Akun/KataSandi`, dan bagian akun dari `Pengurus/Akun/Index`.
- Sisa starter kit yang bertentangan dengan desain (ditemukan di BE-01): halaman `settings/Profile` mengizinkan ubah nama/email dan **hapus akun sendiri** (`DELETE settings/profile`), login memakai email dengan checkbox "Remember me", dan kolom `email`/`email_verified_at` di `users`. Hapus atau ganti sesuai desain (username, tanpa hapus akun, tanpa remember me).

## Di luar lingkup

- Peran dan serah terima Ketua (BE-11).
- Pengalihan akun KK (BE-14).

## Kriteria selesai

- [x] Semua kriteria penerimaan FR-AUTH-01…07 dan 11 di prd-backend.md terpenuhi.
- [x] Percobaan ke-6 dalam 15 menit untuk username+IP yang sama mendapat 429.
- [x] Akun dengan `must_change_password` tidak bisa membuka route lain selain ganti sandi dan logout.
- [x] Akun pengurus yang idle > 8 jam dikeluarkan; akun warga tidak.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Feature test login sukses/gagal/nonaktif/throttle, ganti sandi, reset per peran (S, K, W, B), idle timeout dengan `travel()`, `assertInertia` untuk kontrak.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

- 2026-12-11 — Catatan dari BE-03: helper test per peran (`asWarga()`, `asSekretaris()`, `asBendahara()`, `asKetua()`) di `tests/Pest.php` ditunda ke tiket ini karena butuh tabel `user_roles`. Buat bersama factory user per peran.
- 2026-12-11 — `users.household_id` dibuat `unsignedBigInteger` nullable + unique dulu tanpa FK ke `households` karena tabel `households` baru dibuat di BE-13 (FK akan ditambahkan di migrasi BE-13).
- 2026-12-11 — Route Fortify dinonaktifkan lewat `Fortify::ignoreRoutes()` (tanpa mengubah `composer.json`/`composer.lock`) dan diganti controller kustom (`AuthenticatedSessionController`) untuk kendali penuh atas login username, pesan gagal umum, rate limiter dua lapis 429, dan audit log. Sisa starter kit `settings/Profile`, `DELETE settings/profile`, `email`, dan "Remember me" dihapus.
- 2026-12-11 — `User::displayName()` saat ini mengembalikan `username` dan akan diperluas untuk mengambil nama kepala keluarga saat `households`/`residents` hadir di BE-13.

## Hasil

- **Migrasi & model:** `database/migrations/2026_12_11_000002_update_users_and_create_user_roles_tables.php`, `app/Models/User.php`, `app/Domain/Akun/Enums/Role.php`, `app/Domain/Akun/Models/UserRole.php`, `database/factories/UserFactory.php`.
- **Domain & aturan:** `app/Domain/Akun/Rules/PasswordPolicy.php` (6/8 karakter, maks 72 byte), `UsernameFormat.php`, `TemporaryPasswordGenerator.php` (10 karakter tanpa karakter ambigu), `SessionRevoker.php`, `NavigationBuilder.php`, serta Actions `CreateAccount`, `ChangeOwnPassword`, `ResetAccountPassword`, `UpdateAccount`.
- **Autentikasi, middleware, & policy:** `AuthenticatedSessionController`, `PasswordController`, `AccountController`, `EnsurePasswordChanged`, `PengurusIdleTimeout`, `UserPolicy`, `HandleInertiaRequests` (shared props `app`, `auth`, `nav`, `counts`, `flash`), `AppServiceProvider` (rate limiter `login` 5/15m per username+IP & 20/15m per IP).
- **Kontrak & halaman FE:** `docs/system-design/pages.md`, `resources/js/types/shared.ts`, `resources/js/types/pages/Akun.ts`, `resources/js/pages/Auth/Login.vue`, `resources/js/pages/Akun/KataSandi.vue`, `resources/js/pages/Pengurus/Akun/Index.vue`.
- **Test & helper peran:** `tests/Pest.php` (`asWarga()`, `asSekretaris()`, `asBendahara()`, `asKetua()`), `tests/Feature/Auth/AuthenticationTest.php`, `tests/Feature/Akun/PasswordAndSessionTest.php`, `tests/Feature/Akun/AccountManagementTest.php`.
- **Hasil verifikasi:**
  - `php artisan test`: 65 passed (482 assertions, PostgreSQL `nusawarga_test`)
  - `vendor/bin/phpstan analyse`: 0 errors
  - `vendor/bin/pint --test`: passed
  - `bun run types:check` (`vue-tsc --noEmit`): passed
  - `bun run check`: 53 files formatted, 0 warnings/errors
  - `bun run build`: succeeded
- **Asumsi / sisa untuk tiket berikutnya:**
  - FK `users.household_id -> households.id` dan `display_name` dari nama kepala keluarga disambungkan di BE-13.
  - Bagian kelola peran & serah terima Ketua pada `Pengurus/Akun/Index` dilanjutkan di BE-11.
