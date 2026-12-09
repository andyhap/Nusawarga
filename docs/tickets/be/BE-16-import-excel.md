# BE-16 — Impor data awal dari Excel/CSV

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-WRG-09, FR-AUTH-03 |
| Kontrak halaman | `Pengurus/Impor/Index` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Memasukkan data warga awal secara massal dengan aman.

## Baca dulu

- `docs/system-design/integrations.md §4`
- Kriteria penerimaan FR-WRG-09, FR-AUTH-03 di `docs/prd-backend.md`

## Lingkup

- Tahap 1 validasi per baris tanpa menulis data; tahap 2 commit dalam satu transaksi.
- Buat akun KK beserta sandi sementara; file kredensial diunduh sekali lewat token, lalu dihapus.
- Template contoh dengan data palsu.
- File kredensial disimpan terenkripsi (FieldEncrypter) selama menunggu diunduh.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Satu baris error membatalkan commit seluruhnya.
- [ ] Token kredensial tidak bisa dipakai dua kali dan kedaluwarsa (dibersihkan scheduler).
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test file valid, file dengan baris error, NIK ganda di file dan di DB, unduh kredensial dua kali.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
