# BE-13 — Data KK dan anggota

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md) |
| Mencakup | FR-WRG-01, FR-WRG-02, FR-WRG-03, FR-WRG-04, FR-WRG-05, FR-WRG-08, FR-WRG-10 |
| Kontrak halaman | `Keluarga/Show`, `Pengurus/Kk/Index`, `Pengurus/Kk/Show` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Sekretaris mengelola KK dan anggota; warga melihat KK sendiri.

## Baca dulu

- `docs/system-design/data-model.md §3`
- `docs/system-design/authorization.md Basis data warga`
- `docs/system-design/security.md §2`
- Kriteria penerimaan FR-WRG-01, FR-WRG-02, FR-WRG-03, FR-WRG-04, FR-WRG-05, FR-WRG-08, FR-WRG-10 di `docs/prd-backend.md`

## Lingkup

- Migrasi `households`, `residents` (NIK/No. KK lewat cast terenkripsi + blind index unik, partial unique satu kepala keluarga aktif).
- Pembuatan KK sekaligus akun KK (`CreateHouseholdAccount`).
- Pencarian pengurus: nama (pg_trgm) dan alamat lewat GET; NIK/No. KK lengkap lewat `POST /pengurus/kk/cari-identitas` (blind index), sehingga nomor identitas tidak pernah masuk URL atau log akses.
- Route `buka-nik` dengan audit baca sensitif.
- Daftar ringkas untuk Bendahara (nama kepala + alamat saja).
- Kontrak `Keluarga/Show`, `Pengurus/Kk/Index`, `Pengurus/Kk/Show`.

## Di luar lingkup

- Mutasi dan pengalihan akun (BE-14).
- Pengajuan perubahan (BE-15).

## Kriteria selesai

- [ ] NIK ganda ditolak di seluruh basis data, termasuk lintas KK.
- [ ] Props tidak pernah memuat NIK/No. KK utuh kecuali respons `buka-nik`.
- [ ] Warga hanya melihat KK sendiri; KK lain 404.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test CRUD per peran, NIK ganda, satu kepala aktif, masking di props, pencarian blind index lewat POST (GET dengan NIK ditolak/tidak didukung).

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
