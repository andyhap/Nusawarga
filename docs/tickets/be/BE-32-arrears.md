# BE-32 — Awal penagihan, tunggakan, dan status iuran warga

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-31](BE-31-dues-payments.md) |
| Mencakup | FR-IUR-08, FR-IUR-09, FR-IUR-10 |
| Kontrak halaman | `Iuran/Index`, `Pengurus/Iuran/Tunggakan`, `Pengurus/Kk/Show` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Menghitung tunggakan di server untuk Bendahara, Ketua, dan warga.

## Baca dulu

- `docs/system-design/workflows.md §3 (Tunggakan)`
- Kriteria penerimaan FR-IUR-08, FR-IUR-09, FR-IUR-10 di `docs/prd-backend.md`

## Lingkup

- `ArrearsCalculator` dengan `generate_series` (tanpa tabel tunggakan).
- Pengaturan bulan mulai tagihan per KK dan saldo tunggakan awal.
- Kontrak `Iuran/Index`, `Pengurus/Iuran/Tunggakan`, bagian iuran di `Pengurus/Kk/Show`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Tunggakan memakai tarif yang berlaku di setiap bulan, bukan tarif terbaru.
- [ ] KK yang bergabung di tengah tahun tidak ditagih bulan sebelum bergabung.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test perhitungan dengan perubahan tarif, keringanan, void, KK baru.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
