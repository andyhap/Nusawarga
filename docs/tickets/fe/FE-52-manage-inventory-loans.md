# FE-52 — Kelola Inventaris dan Antrian Peminjaman Pengurus

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-51](FE-51-resident-inventory.md), [BE-51](../be/BE-51-inventory.md) |
| Mencakup | FE-INV-02, FR-INV-01, FR-INV-03, FR-INV-04 |
| Kontrak halaman | `Pengurus/Inventaris/*` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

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

- [x] Seluruh aksi transisi peminjaman mengikuti flag `can.*` dari server dan memakai dialog konfirmasi/input yang sesuai.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-51` untuk halaman pengurus lulus.
- Uji CRUD barang serta siklus Setujui → Dipinjam → Dikembalikan (dan Tolak / Batalkan) di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->
- 2026-12-13: Implementasi penuh `Pengurus/Inventaris/Index.vue`: tab Antrian Peminjaman (`status` filter Select tanpa value kosong, `DataTable` dengan tautan peminjam ke `/pengurus/kk/{id}`, alert error bentrok stok/transisi, aksi berbasis `row.can.*` yaitu Setujui, Tolak dengan alasan wajib di `ConfirmDialog`, Batalkan, Tandai Dipinjam, serta dialog Tandai Dikembalikan lengkap dengan `return_condition`, `return_note`, dan `Switch` `update_item_condition`) serta tab Daftar Barang (pencarian `q`, tombol Tambah Barang berbasis `can.create_item`, `DataTable` + dialog Tambah/Ubah Barang `POST`/`PUT`).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
- File diubah: `resources/js/pages/Pengurus/Inventaris/Index.vue`.
- Verifikasi dijalankan:
  - `bun run check` (`vp check`, 108 berkas): lulus (0 warning, 0 lint error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - `bun run build` (`vp build`): lulus (6,04 detik).
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse`: lulus (0 error).
  - `php artisan test`: lulus penuh (**243/243 tests**, 4087 assertions, termasuk `BE-51` Pengurus Inventaris).
  - Audit statis antislop: bersih.
- Sisa pekerjaan: uji visual/interaksi di viewport 360 px dan 1280 px saat `review` / `FE-60`.
