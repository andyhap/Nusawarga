# BE-60 — Deploy staging dan production di VPS

| Field | Nilai |
|---|---|
| Status | `blocked` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-02](BE-02-docker-compose-local.md) |
| Mencakup | NFR-08, NFR-10 |
| Kontrak halaman | — |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |
| Alasan blocked | VPS dan domain belum dibeli. |

## Tujuan

Aplikasi berjalan di VPS sendiri dengan domain sendiri.

## Baca dulu

- `docs/system-design/operations.md §1–§5`
- `docs/system-design/operations.md §9`
- `docs/prd-backend.md` §5 (NFR)

## Lingkup

- Persiapan VPS (operations.md §1), Compose staging dan production terpisah, Nginx + TLS Let's Encrypt, basic auth staging.
- Tiga role DB sesuai `operations.md` §3 (`nusawarga_owner`, `nusawarga_migrate`, `nusawarga_app`) untuk staging dan production; deploy menjalankan migrasi lewat koneksi `pgsql_migrate`.
- `deploy.sh`, build/push image ke GHCR dari CI, smoke test, uptime monitor.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] `https://staging.<domain>/up` dan `https://<domain>/up` mengembalikan 200 dengan HTTPS valid.
- [ ] Rollback ke tag image sebelumnya terdokumentasi dan pernah dicoba di staging.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Verifikasi manual dicatat di Hasil.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

- 2026-12-11 — Catatan dari BE-02: stack Compose lokal belum pernah diverifikasi dengan Docker (P-01 di `PROGRESS.md`). Setelah Docker terpasang di VPS, jalankan dulu langkah verifikasi di bagian Hasil BE-02 sebelum membangun Compose staging/production.
- 2026-12-12 — P-01: Compose lokal sudah diverifikasi dengan Docker rootless di workstation (lihat Hasil BE-02). Di VPS cukup ulangi langkah singkat (`up`, migrate, `/up`) sebagai sanity check.

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
