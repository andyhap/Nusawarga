# BE-01 — Scaffold Laravel 13 + Inertia 3 + Vue TS

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | — |
| Mencakup | NFR-01, NFR-11, NFR-12 |
| Kontrak halaman | `Error` |
| Dikerjakan oleh | Claude (agen) |
| Mulai / selesai | 2026-12-09 / 2026-12-09 |

## Tujuan

Menyiapkan aplikasi Laravel dasar yang menjadi titik awal semua tiket lain.

## Baca dulu

- `docs/system-design/README.md §1–§3`
- `AGENTS.md §5`
- `docs/system-design/authentication.md §1`
- `docs/prd-backend.md` §5 (NFR)

## Lingkup

- Buat aplikasi dari starter kit resmi Laravel Vue (Laravel 13, Inertia 3, Vue 3, TypeScript) di root repo.
- Pakai Bun untuk aset: `bun.lock` dibuat, tidak ada `package-lock.json`.
- Koneksi default PostgreSQL (`DB_CONNECTION=pgsql`), `APP_TIMEZONE=Asia/Makassar` untuk tampilan, DB menyimpan UTC, `APP_LOCALE=id`.
- Hapus fitur starter kit yang bertentangan dengan desain: registrasi publik, reset sandi via email, verifikasi email, halaman welcome. Login sementara boleh tetap memakai email sampai BE-10.
- Tambah `lang/id` untuk pesan validasi dasar.
- Halaman `Error` Inertia untuk 403/404/419/500/503 (kontrak `Error` di pages.md).
- Isi `.env.example` hanya dengan placeholder palsu.
- Perbarui tabel perintah di AGENTS.md §7.4 bila ada yang berbeda.

## Di luar lingkup

- Docker Compose (BE-02).
- Pest/Larastan/CI (BE-03).
- Login username (BE-10).

## Kriteria selesai

- [x] Halaman login dirender: feature test `GET /login` → `auth/Login`, dan `php artisan serve` → `GET /login` 200 dengan sesi database (belum dicek visual di browser).
- [x] Route registrasi, forgot-password, dan verify-email tidak ada (`php artisan route:list`).
- [x] `bun run build` dan `bunx vue-tsc --noEmit` lulus.
- [x] Versi PHP lokal dicatat di Hasil. Bila composer menolak karena PHP < 8.4, berhenti dan laporkan (AGENTS.md §5).
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test bawaan starter kit yang masih relevan tetap lulus; test untuk fitur yang dihapus ikut dihapus.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

- 2026-12-09 — Starter kit `laravel/vue-starter-kit:dev-main` (Laravel 13.46, Inertia 3.8, Fortify, Wayfinder, vite-plus) dibuat dengan `composer create-project --no-scripts`, lalu fitur dipangkas lewat `php artisan install:features` dengan jawaban `password-confirmation` saja: registrasi, verifikasi email, 2FA, dan passkey dihapus.
- 2026-12-09 — Reset sandi via email (Fortify `resetPasswords`), halaman `Welcome`, dan middleware `verified` dihapus manual. `/` sementara redirect ke `/dashboard` (Beranda dibuat di BE-41).
- 2026-12-09 — Keputusan kecil: fitur *password confirmation* starter kit dipertahankan (kontrol keamanan bawaan, tidak bertentangan dengan desain).
- 2026-12-09 — Formatter `vp check --fix` ikut memformat ulang semua `.md`; perubahan docs dikembalikan dan `**/*.md` dikecualikan di `vite.config.ts`.
- 2026-12-09 — Hambatan: tidak ada server PostgreSQL lokal (hanya client `psql`) dan Docker belum terpasang, jadi test yang memakai database belum bisa dijalankan.
- 2026-12-09 — Hambatan selesai: pengguna menyiapkan PostgreSQL di server infra (Tailscale) dengan tiga role. Ditambah koneksi `pgsql_migrate` untuk migrasi dan test; `.env` lokal diisi dari `~/.config/nusawarga/db.env` (tidak di-commit). Migrasi bawaan dijalankan di `nusawarga`; role app terbukti tidak bisa DDL.

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->

**File penting:** seluruh scaffold Laravel di root repo; `bootstrap/app.php` (halaman Error + 419), `resources/js/pages/Error.vue`, `config/app.php` (zona waktu `Asia/Makassar`, locale `id`), `config/database.php` (default `pgsql`, zona waktu sesi DB), `lang/id/*`, `.env.example`, `phpunit.xml` (PostgreSQL `nusawarga_test`), `composer.json` (skrip memakai Bun), `vite.config.ts`, `bun.lock`, `tests/Feature/ErrorPageTest.php`, `AGENTS.md` §7.4, `pages.md` (kontrak `Error`).

**Versi:** PHP 8.4.28 (lokal), Laravel 13.46.0, Inertia Laravel 3.8.0, Bun 1.4.5.

**Cek yang dijalankan:**
- `bun run build` → lulus.
- `bun run types:check` (vue-tsc) → lulus.
- `bun run check` → lulus (54 file terformat, 0 lint error).
- `vendor/bin/pint --test` → lulus.
- `vendor/bin/phpstan analyse` → lulus, 0 error.
- `php artisan route:list` → tidak ada route register, forgot/reset password, atau verify email.
- `php artisan test --filter=ErrorPageTest` → 4 test lulus.

- `php artisan test` (seluruh suite, `nusawarga_test` di server infra) → 27 test: 24 lulus, 3 di-skip (test untuk fitur Fortify yang sengaja dimatikan).
- `php artisan migrate --database=pgsql_migrate` di `nusawarga` → 3 migrasi bawaan berhasil; tabel dimiliki `nusawarga_owner`; `CREATE TABLE` lewat `nusawarga_app` ditolak.
- `php artisan serve` → `GET /login` 200, `GET /up` 200.

**Catatan:** server infra memakai PostgreSQL 17; target CI/VPS ikut dinaikkan ke 17 (lihat `decisions.md`).

**Sisa untuk tiket lain:** sisa fitur starter kit yang bertentangan dengan desain (ubah/hapus profil, login email, remember me) sudah dicatat di lingkup BE-10. Halaman Appearance (mode gelap) diurus FE-01.
