# BE-05 — Penyimpanan file privat dan unduhan berotorisasi

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-04](BE-04-security-foundation.md) |
| Mencakup | NFR-07, NFR-03 |
| Kontrak halaman | — |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Satu jalur aman untuk semua unggahan (lampiran, foto bukti, foto pengaduan, gambar pengumuman).

## Baca dulu

- `docs/system-design/security.md §3`
- `docs/prd-backend.md` §5 (NFR)

## Lingkup

- `PrivateFileStore`: deteksi MIME dari isi, batas ukuran, nama acak, simpan di `storage/app/private`, sha256, enkripsi opsional dengan FieldEncrypter.
- Resize gambar ke sisi terpanjang 1600 px dan buang metadata EXIF.
- Controller unduh generik yang memanggil Policy pemilik file; header `Content-Disposition` aman dan `X-Content-Type-Options: nosniff`.

## Di luar lingkup

- Model lampiran per modul (dibuat di tiket modul).

## Kriteria selesai

- [ ] File `.php` yang diganti nama menjadi `.jpg` ditolak.
- [ ] File tidak dapat diakses lewat URL publik.
- [ ] File terenkripsi di disk tidak sama dengan plaintext, dan unduhan mengembalikan plaintext.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Feature test unggah valid/invalid dan unduh oleh pemilik vs bukan pemilik (404).

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
