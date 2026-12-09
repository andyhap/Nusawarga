# BE-41 — Pengumuman, kegiatan, kontak darurat, statistik

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-INF-01, FR-INF-02, FR-INF-03, FR-INF-04, FR-INF-05 |
| Kontrak halaman | `Beranda`, `Pengumuman/Show`, `Kegiatan/Index`, `Kegiatan/Show`, `KontakDarurat/Index`, `Statistik/Index`, `Pengurus/Informasi/*` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Informasi untuk semua warga.

## Baca dulu

- `docs/system-design/data-model.md §7`
- `docs/system-design/security.md §4`
- Kriteria penerimaan FR-INF-01, FR-INF-02, FR-INF-03, FR-INF-04, FR-INF-05 di `docs/prd-backend.md`

## Lingkup

- Pengumuman (gambar opsional, sematkan, kedaluwarsa, HTML disanitasi).
- Kegiatan + RSVP per KK dengan jumlah orang, tertutup saat mulai.
- Kontak darurat.
- Statistik agregat dengan sel < 3 disembunyikan.
- Kontrak `Beranda`, `Pengumuman/Show`, `Kegiatan/*`, `KontakDarurat/Index`, `Statistik/Index`, `Pengurus/Informasi/*`.

## Di luar lingkup

- Arsip dokumentasi (BE-52).

## Kriteria selesai

- [ ] RSVP setelah kegiatan dimulai ditolak.
- [ ] Statistik tidak pernah menampilkan angka 1 atau 2 per sel.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test CRUD per peran, RSVP, sanitasi, suppression statistik.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
