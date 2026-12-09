# BE-52 — Arsip dokumentasi kegiatan

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-41](BE-41-information.md), [BE-05](BE-05-private-file-store.md) |
| Mencakup | FR-INF-06 |
| Kontrak halaman | `Kegiatan/Show` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Galeri foto per kegiatan.

## Baca dulu

- `docs/system-design/data-model.md event_documentations`
- Kriteria penerimaan FR-INF-06 di `docs/prd-backend.md`

## Lingkup

- Untuk kegiatan yang sudah lewat: catatan + maks. 10 foto (≤ 5 MB sebelum resize) oleh S/K, tampil untuk semua; bagian galeri di kontrak `Kegiatan/Show`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Foto di-resize dan disajikan lewat route berotorisasi.
- [ ] Unggah untuk kegiatan yang belum lewat ditolak.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test unggah per peran dan tampilan.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
