# FE-52 — Kelola Inventaris dan Antrian Peminjaman Pengurus

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-51](FE-51-resident-inventory.md), [BE-51](../be/BE-51-inventory.md) |
| Mencakup | FE-INV-02, FR-INV-01, FR-INV-03, FR-INV-04 |
| Kontrak halaman | `Pengurus/Inventaris/*` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Memungkinkan Sekretaris dan Ketua mengelola data barang inventaris RT serta memproses seluruh siklus peminjaman dari pengajuan hingga pengembalian barang.

## Baca dulu

- `docs/prd-frontend.md` §5 (`ConfirmDialog`, `DataTable`), §7, §8.6 (`FE-INV-02`)
- `docs/system-design/workflows.md` §6
- `docs/system-design/pages.md` (kontrak `Pengurus/Inventaris/*` dari `BE-51`)

## Lingkup

- **Kelola Barang (`/pengurus/inventaris…`):**
  - `DataTable` daftar barang inventaris dengan dialog/form tambah & ubah barang (nama, deskripsi, jumlah unit, kondisi `baik`/`rusak_ringan`/`rusak_berat`, status aktif/nonaktif).
- **Antrian & Siklus Peminjaman:**
  - Tab/filter status (`diajukan`, `disetujui`, `dipinjam`, `dikembalikan`, `ditolak`, `dibatalkan`) menyinkronkan badge `counts.peminjaman_menunggu`.
  - Tombol aksi per baris sesuai `loan.can.*`:
    - **Setujui** (`POST /pengurus/peminjaman/{pinjam}/setujui`, menampilkan error jelas bila stok bentrok saat disetujui).
    - **Tolak** (`POST .../tolak`, alasan wajib di `ConfirmDialog`).
    - **Batalkan** (`POST .../batal` untuk pinjaman `disetujui` yang batal diambil).
    - **Tandai Dipinjam** (`POST .../dipinjam`).
    - **Tandai Dikembalikan** (`POST .../dikembalikan`): dialog input kondisi barang saat kembali, catatan pengembalian, serta opsi memperbarui kondisi barang master bila kontrak `BE-51` menyediakannya.

## Di luar lingkup

- Katalog inventaris sisi warga (`FE-51`).

## Kriteria selesai

- [ ] Seluruh aksi transisi peminjaman mengikuti flag `can.*` dari server dan memakai dialog konfirmasi/input yang sesuai.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-51` untuk halaman pengurus lulus.
- Uji CRUD barang serta siklus Setujui → Dipinjam → Dikembalikan (dan Tolak / Batalkan) di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
