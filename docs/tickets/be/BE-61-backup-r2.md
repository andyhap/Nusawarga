# BE-61 — Backup harian terenkripsi ke Cloudflare R2

| Field | Nilai |
|---|---|
| Status | `blocked` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-60](BE-60-deploy-vps.md) |
| Mencakup | FR-SEC-05 |
| Kontrak halaman | — |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |
| Alasan blocked | Bucket dan token R2 belum dibuat; menunggu BE-60. |

## Tujuan

Data bisa dipulihkan bila VPS rusak.

## Baca dulu

- `docs/system-design/operations.md §6–§7`
- Kriteria penerimaan FR-SEC-05 di `docs/prd-backend.md`

## Lingkup

- spatie/laravel-backup + disk s3 ke R2, arsip terenkripsi, jadwal, retensi, monitor, notifikasi gagal.
- Token R2 hanya untuk bucket backup.
- Uji pemulihan di staging dan dokumentasikan langkahnya.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Arsip di R2 tidak bisa dibuka tanpa `BACKUP_ARCHIVE_PASSWORD`.
- [ ] Uji pemulihan berhasil dan tercatat (tanggal, durasi, hasil).
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Verifikasi manual dicatat di Hasil.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
