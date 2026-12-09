# BE-03 — Pest, Larastan, Pint, dan GitHub Actions

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-01](BE-01-scaffold-laravel.md) |
| Mencakup | NFR-09 |
| Kontrak halaman | — |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] `php artisan test`, `vendor/bin/phpstan analyse`, `vendor/bin/pint --test` lulus lokal.
- [ ] Satu test sengaja membuktikan koneksi test adalah pgsql.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Test kecil `DatabaseIsPostgresTest`.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
