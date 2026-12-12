# BE-02 — Docker Compose lokal + .env.example

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-01](BE-01-scaffold-laravel.md) |
| Mencakup | NFR-10 |
| Kontrak halaman | — |
| Dikerjakan oleh | Andy Hikmal Parakkasi |
| Mulai / selesai | 2026-12-11 / 2026-12-11 |

## Tujuan

Lingkungan lokal yang sama bentuknya dengan staging/production.

## Baca dulu

- `docs/system-design/operations.md §1–§3, §5`
- `docs/prd-backend.md` §5 (NFR)

## Lingkup

- `compose.yaml` dengan service `app` (PHP 8.4-FPM + ekstensi di operations.md), `web` (Nginx), `queue`, `scheduler`, `db` (postgres:17).
- Dockerfile multi-stage: build aset dengan Bun, image akhir tanpa Bun dan tanpa dev dependency untuk production.
- Inisialisasi DB (service `db`, untuk anggota tim yang tidak memakai server infra): tiga role sesuai `operations.md` §3, database `nusawarga` dan `nusawarga_test`, ekstensi `citext` dan `pg_trgm`.
- Port Postgres hanya terbuka ke localhost.
- `.env.example` lengkap dengan semua variabel di operations.md §5 (nilai palsu).

## Di luar lingkup

- Compose staging/production dan TLS (BE-60).

## Kriteria selesai

- [x] `docker compose up -d` lalu `docker compose exec app php artisan migrate` berhasil.
- [x] Aplikasi terbuka di `http://localhost` dan `GET /up` mengembalikan 200.
- [x] Container `app` berjalan sebagai user non-root.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Tidak ada test otomatis; langkah verifikasi manual dicatat di Hasil.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

- 2026-12-11 — Mulai. Workstation ini tidak punya Docker; atas arahan pengguna, verifikasi `docker compose` ditunda ke anggota tim yang punya Docker (lihat Hasil).
- 2026-12-11 — Satu `Dockerfile` dengan target `app` (PHP-FPM, user `www-data`) dan `web` (Nginx + isi `public/`), sehingga Nginx tidak butuh bind mount kode. Tahap `assets` berbasis tahap `vendor` karena plugin Wayfinder menjalankan `php artisan` saat `bun run build`.
- 2026-12-11 — Compose lokal memakai image yang sama bentuknya dengan production (kode di dalam image, tanpa bind mount). Mengubah kode berarti `docker compose up -d --build`. Hot reload Vite tetap lewat `composer run dev` di host.
- 2026-12-11 — Kriteria menulis `docker compose exec app php artisan migrate`, tetapi koneksi default memakai `nusawarga_app` yang tidak punya hak DDL. Perintah yang benar: `docker compose exec app php artisan migrate --database=pgsql_migrate` (sesuai AGENTS.md §7.4).
- 2026-12-11 — Skrip init DB meniru konfigurasi role di server infra (diperiksa read-only: owner database, `CONNECT` dicabut dari `PUBLIC`, `migrate` anggota owner dengan `INHERIT FALSE, SET TRUE` + `SET role` per database, default privileges tabel `arwd` dan sequence `rU` untuk `app`).
- 2026-12-11 — Port Nginx dan PostgreSQL di-bind ke `127.0.0.1` saja.
- 2026-12-11 — Pengguna memindahkan tiket ke `done` dengan **verifikasi Docker ditunda ke BE-60** (belum ada Docker di tim; Docker dipasang saat VPS tersedia). Tiga kriteria pertama sengaja tetap tidak dicentang. Tindak lanjut: P-01 di `PROGRESS.md` bagian Perbaikan.
- 2026-12-12 — P-01: verifikasi Docker dijalankan di workstation dengan Docker Engine 29.10.2 rootless + Compose v5.8.1, dari clone terpisah (agar `.env` dev server tidak tertimpa) dengan `.env` dari `.env.example`, password lokal acak, `APP_PORT=8080` dan `FORWARD_DB_PORT=55432` (Docker rootless tidak bisa bind port < 1024). Semua langkah 1–8 di Hasil lulus tanpa perubahan kode. Tiga kriteria pertama dicentang. Hasil rinci di bagian "Verifikasi Docker (P-01)".
- 2026-12-12 — Catatan P-01: sebelum migrate pertama, `queue` restart berulang (tabel `cache` belum ada) lalu stabil sendiri setelah migrate berkat `restart: unless-stopped`. Ini urutan wajar, bukan bug; tidak diubah.
- 2026-12-12 — Pengguna menyetujui P-01 sebagai `done`; seluruh kriteria BE-02 kini terverifikasi.

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->

**File baru/berubah**
- `Dockerfile` — tahap `php-base` (PHP 8.4-FPM + `pdo_pgsql intl gd zip bcmath opcache`), `vendor` (`composer install --no-dev`), `assets` (Bun 1.4.5, `bun install --frozen-lockfile`, `bun run build`), `app` (tanpa Bun/Composer/dev dependency, `USER www-data`), `web` (`nginx:1.28-alpine`).
- `compose.yaml` — service `app`, `web`, `queue`, `scheduler`, `db` (`postgres:17`); volume `pgdata`, `storage`, `logs`.
- `docker/nginx/default.conf`, `docker/php/php.ini`, `docker/postgres/initdb/10-nusawarga.sh`, `.dockerignore`.
- `.env.example` — variabel operations.md §5 (kunci enkripsi, `WHATSAPP_*`, `BACKUP_ARCHIVE_PASSWORD`, `R2_*`) dan variabel khusus Compose (`DB_SUPERUSER_PASSWORD`, `APP_PORT`, `FORWARD_DB_PORT`), semua bernilai palsu/kosong.
- `AGENTS.md` §7.4, `docs/system-design/operations.md` §2.

**Cek yang dijalankan (2026-12-11, tanpa Docker)**
- Simulasi tahap `vendor` + `assets` di direktori sementara dari file yang dilacak Git: `composer install --no-dev --no-scripts --no-autoloader` lalu `composer dump-autoload --optimize --no-dev` → berhasil; `bun install --frozen-lockfile` + `bun run build` tanpa `.env` → berhasil (Wayfinder jalan dengan vendor tanpa dev dependency).
- Boot hasil simulasi tanpa `node_modules` dan tanpa dev dependency, memakai DB dev: `GET /up` → 200, `GET /login` → 200 dengan aset `build/`.
- `compose.yaml` di-parse sebagai YAML; `sh -n` untuk skrip init → OK.
- `vendor/bin/pint --test` → lulus; `vendor/bin/phpstan analyse` → 0 error; `bunx vue-tsc --noEmit` → lulus; `php artisan test` → 24 lulus, 3 skipped (sama seperti sebelumnya).

**Langkah verifikasi Docker** — sudah dijalankan dan lulus lewat P-01 (lihat "Verifikasi Docker (P-01, 2026-12-12)" di bawah). Tetap dipakai sebagai sanity check di VPS (BE-60):
1. `cp .env.example .env`, isi `DB_PASSWORD`, `DB_MIGRATE_PASSWORD`, `DB_SUPERUSER_PASSWORD` dengan nilai lokal.
2. `docker compose build app` lalu `docker compose run --rm --no-deps app php artisan key:generate --show`, tempel hasilnya ke `APP_KEY` di `.env`.
3. `docker compose up -d`, tunggu `db` sehat (`docker compose ps`).
4. `docker compose exec app php artisan migrate --database=pgsql_migrate` → berhasil.
5. `curl -i http://localhost/up` → 200; buka `http://localhost/login`.
6. `docker compose exec app id -u` → bukan `0` (harus `33`, `www-data`).
7. `docker compose exec db psql -U postgres -d nusawarga -c '\ddp' -c '\dx'` → default privileges untuk `nusawarga_app` dan ekstensi `citext`, `pg_trgm`.
8. `docker compose logs queue scheduler` → keduanya berjalan tanpa error.

**Asumsi**
- Tag image `oven/bun:1.4.5`, `mlocati/php-extension-installer:2`, `composer:2`, `nginx:1.28-alpine`, `php:8.4-fpm-trixie` tersedia di Docker Hub (terverifikasi saat P-01, 2026-12-12).
- Font Bunny diunduh saat `bun run build`, jadi build image butuh akses internet.

**Verifikasi Docker (P-01, 2026-12-12)** — Docker Engine 29.10.2 rootless, Compose v5.8.1, `APP_PORT=8080`, `FORWARD_DB_PORT=55432`.
- `docker compose build` → berhasil; semua tag image di Asumsi tersedia dan tertarik.
- `key:generate --show` lewat `docker compose run --rm --no-deps app` → berhasil.
- `docker compose up -d` → `db` healthy, lalu `app`, `web`, `queue`, `scheduler` jalan.
- `docker compose exec app php artisan migrate --database=pgsql_migrate --force` → semua migrasi `DONE` (19 baris di `migrations`).
- `GET /up` → 200; `GET /login` → 200 dengan aset `build/`; aset `/build/assets/*.js` → 200 dengan `Cache-Control: max-age=31536000`; `/.env` → 403; `/foo.php` → 404.
- `id` di `app`, `queue`, `scheduler` → `uid=33(www-data)`. Image `app` tanpa `bun`/`composer` dan tanpa dev dependency; `storage/logs` dan `storage/app/private` bisa ditulis.
- `\ddp` → `nusawarga_app` dapat `arwd` (tabel) dan `rU` (sequence) dari `nusawarga_owner`; `\dx` → `citext`, `pg_trgm`; kedua database dimiliki `nusawarga_owner`; `nusawarga_migrate` anggota owner dengan opsi `SET` saja.
- `nusawarga_app`: `CREATE TABLE` → ditolak (`permission denied for schema public`), `SELECT` dari `migrations` → bisa, koneksi ke `nusawarga_test` → ditolak (tanpa `CONNECT`).
- Port `web` dan `db` hanya di `127.0.0.1` (`docker compose port`).
- `docker compose logs queue scheduler` → setelah migrate keduanya berjalan tanpa error (`scheduler`: "Running scheduled tasks").
- Ukuran image: `nusawarga-app:local` 916 MB, `nusawarga-web:local` 94 MB.

**Sisa pekerjaan**
- Verifikasi Docker selesai lewat P-01 (2026-12-12). Docker di VPS tetap perlu dicek ulang saat BE-60.
- Compose staging/production, TLS, dan push image ke GHCR tetap di BE-60/BE-03.
