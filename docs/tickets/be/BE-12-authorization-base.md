# BE-12 — Gate, Policy dasar, dan audit log viewer

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-10](BE-10-auth-accounts.md) |
| Mencakup | FR-SEC-01 |
| Kontrak halaman | `Pengurus/Audit/Index` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Pola otorisasi yang dipakai semua modul, termasuk aturan 404 untuk data KK lain.

## Baca dulu

- `docs/system-design/authorization.md (seluruhnya)`
- Kriteria penerimaan FR-SEC-01 di `docs/prd-backend.md`

## Lingkup

- Helper peran di `User` (`hasRole`, `isPengurus`) dan Gate dasar.
- Pola Policy + scope query per KK yang menghasilkan 404 untuk data KK lain.
- Helper test matriks (dataset Pest per peran) yang dipakai ulang tiket modul.
- Halaman `Pengurus/Audit/Index` untuk Ketua (filter tanggal/modul/pelaku, hanya baca).

## Di luar lingkup

- Policy per modul (dibuat di tiket modul masing-masing).

## Kriteria selesai

- [ ] Akses audit log oleh S/B/W ditolak.
- [ ] Pencabutan peran berlaku di request berikutnya karena sesi dihapus.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test matriks untuk audit log dan contoh pola 404.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
