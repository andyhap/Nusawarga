# BE-54 — Finalisasi enkripsi dan rotasi kunci

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-05](BE-05-private-file-store.md) |
| Mencakup | FR-SEC-02, FR-SEC-03 |
| Kontrak halaman | — |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Memastikan semua data sensitif terenkripsi dan kunci bisa dirotasi.

## Baca dulu

- `docs/system-design/security.md §2–§3`
- Kriteria penerimaan FR-SEC-02, FR-SEC-03 di `docs/prd-backend.md`

## Lingkup

- Perintah rotasi `nusawarga:crypto:rotate` (re-enkripsi bertahap ke kunci baru).
- Audit seluruh kolom/file sensitif sudah memakai jalur terenkripsi.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Setelah rotasi, semua data terbaca dengan kunci baru saja.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Test rotasi dan baca ulang.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
