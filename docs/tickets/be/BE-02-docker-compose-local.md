# BE-02 — Docker Compose lokal + .env.example

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-01](BE-01-scaffold-laravel.md) |
| Mencakup | NFR-10 |
| Kontrak halaman | — |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] `docker compose up -d` lalu `docker compose exec app php artisan migrate` berhasil.
- [ ] Aplikasi terbuka di `http://localhost` dan `GET /up` mengembalikan 200.
- [ ] Container `app` berjalan sebagai user non-root.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Tidak ada test otomatis; langkah verifikasi manual dicatat di Hasil.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
