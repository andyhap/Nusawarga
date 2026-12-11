# BE-03 — Pest, Larastan, Pint, dan GitHub Actions

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-01](BE-01-scaffold-laravel.md) |
| Mencakup | NFR-09 |
| Kontrak halaman | — |
| Dikerjakan oleh | Andy Hikmal Parakkasi |
| Mulai / selesai | 2026-12-11 / 2026-12-11 |

## Tujuan

Semua tiket berikutnya punya alat uji dan CI yang sama.

## Baca dulu

- `docs/system-design/operations.md §8`
- `AGENTS.md §5`
- `docs/prd-backend.md` §5 (NFR)

## Lingkup

- Pasang Pest (bila belum dari starter kit), Larastan level 6, Pint.
- Test memakai database PostgreSQL terpisah (`nusawarga_test`), `RefreshDatabase`. Tidak ada SQLite di `phpunit.xml`.
- Workflow `.github/workflows/ci.yml` sesuai operations.md §8 dengan service `postgres:17` dan Bun.
- Helper test: factory user per peran (`asWarga()`, `asSekretaris()`, …) di `tests/Pest.php`.

## Di luar lingkup

- Build dan push image (BE-60).

## Kriteria selesai

- [x] `php artisan test`, `vendor/bin/phpstan analyse`, `vendor/bin/pint --test` lulus lokal.
- [x] Satu test sengaja membuktikan koneksi test adalah pgsql.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Test kecil `DatabaseIsPostgresTest`.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

- 2026-12-11 — Mulai. Pengguna mengizinkan `composer require --dev pestphp/pest pestphp/pest-plugin-laravel` (AGENTS.md §5).
- 2026-12-11 — `--with-all-dependencies` ikut menaikkan Symfony/Guzzle yang tidak terkait, jadi dibatalkan. Dipakai `composer require --no-update` lalu `composer update pestphp/pest pestphp/pest-plugin-laravel phpunit/phpunit`: hanya 12 paket baru (Pest 4.7.8 + dependensinya) dan PHPUnit turun 12.5.48 → 12.5.33 karena Pest 4.7.8 konflik dengan PHPUnit > 12.5.33.
- 2026-12-11 — Test kelas PHPUnit yang ada dari starter kit dibiarkan (Pest menjalankannya apa adanya). Test baru ditulis gaya Pest.
- 2026-12-11 — Helper per peran (`asWarga()`, `asSekretaris()`, …) **ditunda ke BE-10**: tabel `user_roles` baru dibuat di BE-10, jadi helper belum bisa dibuat tanpa mendahului desain tabel. Dicatat di log BE-10.
- 2026-12-11 — Larastan sudah level 7 sejak BE-01 (lebih ketat dari level 6 di lingkup); dibiarkan, `operations.md` §8 disesuaikan.
- 2026-12-11 — CI menyiapkan database dengan `docker/postgres/initdb/10-nusawarga.sh` (skrip BE-02), sehingga test di CI memakai model tiga role yang sama dan skrip init ikut teruji.
- 2026-12-11 — `bun run check` gagal karena format `compose.yaml` dari BE-02 → diperbaiki di sini (P-02 di PROGRESS). Isi YAML identik (dibandingkan setelah parse).

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->

**File penting**
- `composer.json`, `composer.lock` — `pestphp/pest ^4.7`, `pestphp/pest-plugin-laravel ^4.1` (dev).
- `tests/Pest.php` — `TestCase` + `RefreshDatabase` untuk test fungsi di `tests/Feature`.
- `tests/Feature/DatabaseIsPostgresTest.php` — driver `pgsql`, database `nusawarga_test`, server PostgreSQL 17, `current_user` = `nusawarga_owner`, ekstensi `citext` dan `pg_trgm`.
- `.github/workflows/ci.yml` — PR dan push ke `main`/`staging`; service `postgres:17`, PHP 8.4, Bun 1.4.5; build aset, `vue-tsc`, `bun run check`, Pint, Larastan, test.
- `compose.yaml` — hanya format (P-02).
- `AGENTS.md` §7.4, `docs/system-design/operations.md` §8, log BE-10.

**Cek yang dijalankan (lokal, 2026-12-11)**
- `php artisan test` (Pest) → 27 lulus, 3 skipped (fitur Fortify yang dimatikan), 30 total.
- `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --filter=DatabaseIsPostgres` → ketiga test gagal, sesuai harapan.
- `vendor/bin/pint --test` → lulus; `vendor/bin/phpstan analyse` → 0 error; `bunx vue-tsc --noEmit` → lulus; `bun run check` → lulus setelah P-02.
- `ci.yml` di-parse sebagai YAML. Run GitHub Actions pertama di PR #3 (commit `44ba61a`) → lulus semua langkah, termasuk skrip init DB BE-02 dan Pest di `postgres:17`.

**Asumsi / sisa**
- Helper login per peran dikerjakan di BE-10.
- Aturan merge (CI hijau + 1 review) diatur manual di pengaturan branch protection GitHub; tidak bisa lewat repo.
