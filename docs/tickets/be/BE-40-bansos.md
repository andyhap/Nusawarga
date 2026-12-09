# BE-40 — Program dan kelayakan bansos

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-BNS-01, FR-BNS-02, FR-BNS-03, FR-BNS-04, FR-BNS-05 |
| Kontrak halaman | `Pengurus/Bansos/Program`, `Pengurus/Bansos/Kelayakan` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Sekretaris dan Ketua mencatat kelayakan KK per program.

## Baca dulu

- `docs/system-design/data-model.md §6`
- `docs/system-design/authorization.md Bansos`
- Kriteria penerimaan FR-BNS-01, FR-BNS-02, FR-BNS-03, FR-BNS-04, FR-BNS-05 di `docs/prd-backend.md`

## Lingkup

- Migrasi tabel bansos, CRUD program + kriteria, status per KK + checklist, laporan PDF.
- Kontrak `Pengurus/Bansos/Program`, `Pengurus/Bansos/Kelayakan`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Bendahara dan warga tidak punya akses sama sekali (404/403 sesuai pola).
- [ ] Tidak ada penentuan penerima otomatis.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test per peran, status, laporan.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
