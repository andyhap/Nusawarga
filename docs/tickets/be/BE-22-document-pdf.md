# BE-22 — PDF surat, pratinjau ber-watermark, dan salinan

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-21](BE-21-document-requests-flow.md) |
| Mencakup | FR-DOK-12, FR-DOK-13, FR-DOK-14 |
| Kontrak halaman | `Dokumen/Show`, `Pengurus/Dokumen/Show` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Sekretaris mencetak surat resmi; warga melihat pratinjau tidak resmi; salinan memakai nomor yang sama.

## Baca dulu

- `docs/system-design/integrations.md §3`
- `docs/system-design/workflows.md §1 (salinan, pratinjau)`
- Kriteria penerimaan FR-DOK-12, FR-DOK-13, FR-DOK-14 di `docs/prd-backend.md`

## Lingkup

- Render templat versi aktif dengan data snapshot memakai dompdf; simpan `template_id`, `printed_count`, log `cetak`/`cetak_ulang`.
- Pratinjau dengan watermark "BUKAN DOKUMEN RESMI" tanpa blok TTD, mulai status `disetujui`, tercatat di audit.
- Salinan dari surat berstatus `dicetak`/`siap_diambil`/`diambil` milik KK sendiri.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Placeholder di PDF terisi dari snapshot, bukan data warga terbaru.
- [ ] Warga tidak bisa mengunduh PDF resmi.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test cetak, cetak ulang, pratinjau sebelum/sesudah disetujui, salinan valid/invalid.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
