# FE-51 — Katalog Inventaris dan Peminjaman Warga

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-51](../be/BE-51-inventory.md) |
| Mencakup | FE-INV-01, FR-INV-01, FR-INV-02, FR-INV-03, FR-INV-04 |
| Kontrak halaman | `Inventaris/Index`, `Inventaris/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan warga memeriksa barang inventaris RT beserta ketersediaannya per tanggal, mengajukan peminjaman gratis, serta membatalkan peminjaman yang belum diambil.

## Baca dulu

- `docs/prd-frontend.md` §7 (status Peminjaman & Kondisi barang), §8.6 (`FE-INV-01`)
- `docs/system-design/workflows.md` §6
- `docs/system-design/pages.md` (kontrak `Inventaris/Index` & `Inventaris/Show` dari `BE-51`)

## Lingkup

- **`resources/js/pages/Inventaris/Index.vue` & `Inventaris/Show.vue` (`FE-INV-01`):**
  - Tab/bagian **Katalog Barang** dan **Peminjaman Saya**.
  - Kartu barang menampilkan nama, deskripsi, total unit, `StatusBadge` kondisi (`baik`, `rusak_ringan`, `rusak_berat`), serta ketersediaan unit berdasarkan filter tanggal dari query/props server.
  - Halaman detail barang menampilkan jadwal terpakai / sisa unit tersedia per rentang tanggal dari server dan form **Ajukan Peminjaman** (`POST /peminjaman`: tanggal mulai, tanggal selesai, jumlah unit, keperluan; menampilkan pesan error server bila stok pada tanggal tersebut tidak mencukupi).
  - Daftar **Peminjaman Saya** menampilkan barang, rentang tanggal, jumlah, `StatusBadge` status, catatan keputusan pengurus, serta tombol **Batalkan** (`POST /peminjaman/{pinjam}/batal` via `ConfirmDialog`) selama `loan.can.cancel === true` (`diajukan` atau `disetujui` sebelum dipinjam).
- Tipe TypeScript halaman di `resources/js/types/pages/Inventaris.ts`.

## Di luar lingkup

- Kelola master barang dan pemrosesan antrian peminjaman oleh pengurus (`FE-52`).

## Kriteria selesai

- [x] Ketersediaan unit ditampilkan dari data server tanpa mengandalkan validasi stok semata di klien; error bentrok jadwal tampil ramah.
- [x] Tombol Batalkan hanya muncul saat `loan.can.cancel === true` dan melewati `ConfirmDialog`.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-51` untuk layar warga lulus.
- Uji cek tanggal ketersediaan, ajukan pinjam, error bentrok unit, dan batalkan peminjaman di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->
- 2026-12-13: Implementasi penuh `Inventaris/Index.vue` (tab Katalog Barang dengan filter `q` dan rentang tanggal `start_date`/`end_date`, kartu katalog responsif + paginasi, tab Peminjaman Saya dengan `DataTable` + `ConfirmDialog` pembatalan berbasis `loan.can.cancel`) dan `Inventaris/Show.vue` (ringkasan unit dari server, cek ketersediaan tanggal, daftar jadwal terpakai tanpa identitas peminjam, serta form `POST /peminjaman` tanpa penguncian stok di klien dan penanganan error server via `focusFirstError`).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
- File diubah: `resources/js/pages/Inventaris/Index.vue`, `resources/js/pages/Inventaris/Show.vue`.
- Verifikasi dijalankan:
  - `bun run check` (`vp check`, 108 berkas): lulus (0 warning, 0 lint error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - `bun run build` (`vp build`): lulus (6,04 detik).
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse`: lulus (0 error).
  - `php artisan test`: lulus penuh (**243/243 tests**, 4087 assertions, termasuk `BE-51` Inventaris).
  - Audit statis antislop: bersih.
- Sisa pekerjaan: uji visual/interaksi di viewport 360 px dan 1280 px saat `review` / `FE-60`.
