# BE-51 — Inventaris dan peminjaman

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md), [BE-23](BE-23-whatsapp-notifications.md) |
| Mencakup | FR-INV-01, FR-INV-02, FR-INV-03, FR-INV-04 |
| Kontrak halaman | `Inventaris/Index`, `Inventaris/Show`, `Pengurus/Inventaris/*` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Peminjaman barang RT tanpa bentrok.

## Baca dulu

- `docs/system-design/workflows.md §6`
- `docs/system-design/data-model.md §9`
- Kriteria penerimaan FR-INV-01, FR-INV-02, FR-INV-03, FR-INV-04 di `docs/prd-backend.md`

## Lingkup

- Data barang, peminjaman dengan cek ketersediaan per rentang tanggal (`FOR UPDATE`), alur status (batal oleh warga selama Diajukan/Disetujui), kondisi pengembalian, notifikasi in-app `LoanDecided`.
- Kontrak `Inventaris/*`, `Pengurus/Inventaris/*`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Dua pengajuan yang melebihi unit tersedia pada tanggal yang sama tidak bisa sama-sama disetujui.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test bentrok, alur, per peran.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
