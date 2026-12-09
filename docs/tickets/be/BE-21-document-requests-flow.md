# BE-21 — Pengajuan dan alur status surat

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-20](BE-20-document-types-templates.md), [BE-05](BE-05-private-file-store.md) |
| Mencakup | FR-DOK-06, FR-DOK-07, FR-DOK-08, FR-DOK-09, FR-DOK-10, FR-DOK-11, FR-DOK-15, FR-DOK-16 |
| Kontrak halaman | `Dokumen/Index`, `Dokumen/Create`, `Dokumen/Show`, `Pengurus/Dokumen/Index`, `Pengurus/Dokumen/Show` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Inti modul surat: dari pengajuan warga sampai disetujui Ketua dengan nomor surat.

## Baca dulu

- `docs/system-design/workflows.md §1`
- `docs/system-design/data-model.md document_requests…document_attachments`
- `docs/system-design/authorization.md Administrasi dokumen`
- Kriteria penerimaan FR-DOK-06, FR-DOK-07, FR-DOK-08, FR-DOK-09, FR-DOK-10, FR-DOK-11, FR-DOK-15, FR-DOK-16 di `docs/prd-backend.md`

## Lingkup

- Migrasi `document_requests`, `letter_number_counters`, `document_request_logs`, `document_attachments`.
- Satu Action per transisi (workflows.md §1), cek status asal + izin, log, audit.
- Nomor surat dibuat saat Ketua menyetujui dengan `SELECT … FOR UPDATE`, reset tahunan.
- `applicant_snapshot` dibekukan saat disetujui.
- Lampiran lewat PrivateFileStore (terenkripsi).
- Event status untuk notifikasi (dipakai BE-23).
- Kontrak `Dokumen/Index`, `Dokumen/Create`, `Dokumen/Show`, `Pengurus/Dokumen/Index`, `Pengurus/Dokumen/Show`.

## Di luar lingkup

- PDF, pratinjau, salinan (BE-22).
- Pengiriman WA (BE-23).

## Kriteria selesai

- [ ] Transisi yang tidak ada di state machine ditolak.
- [ ] Dua persetujuan bersamaan tidak menghasilkan nomor ganda (constraint unik + lock).
- [ ] Alasan wajib untuk tolak dan perlu perbaikan.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test setiap transisi valid/invalid per peran, nomor surat paralel, reset tahun, kepemilikan 404, `assertInertia`.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
