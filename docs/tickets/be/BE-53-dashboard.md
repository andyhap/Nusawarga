# BE-53 — Dashboard Ketua

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-21](BE-21-document-requests-flow.md), [BE-33](BE-33-cash-book-reports.md), [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-DSB-01, FR-DSB-02, FR-DSB-03 |
| Kontrak halaman | `Pengurus/Dashboard` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Ringkasan untuk Ketua tanpa logika hitung ganda.

## Baca dulu

- `docs/system-design/README.md §2 (aturan lapisan)`
- Kriteria penerimaan FR-DSB-01, FR-DSB-02, FR-DSB-03 di `docs/prd-backend.md`

## Lingkup

- Dashboard hanya memanggil Service modul asal (surat, kas, tunggakan, statistik).
- Kontrak `Pengurus/Dashboard`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Angka di dashboard sama dengan angka di halaman modul asal untuk data yang sama.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test konsistensi angka dan akses hanya Ketua.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
