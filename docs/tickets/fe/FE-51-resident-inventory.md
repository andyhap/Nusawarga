# FE-51 — Katalog Inventaris dan Peminjaman Warga

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-51](../be/BE-51-inventory.md) |
| Mencakup | FE-INV-01, FR-INV-01, FR-INV-02, FR-INV-03, FR-INV-04 |
| Kontrak halaman | `Inventaris/Index`, `Inventaris/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Ketersediaan unit ditampilkan dari data server tanpa mengandalkan validasi stok semata di klien; error bentrok jadwal tampil ramah.
- [ ] Tombol Batalkan hanya muncul saat `loan.can.cancel === true` dan melewati `ConfirmDialog`.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-51` untuk layar warga lulus.
- Uji cek tanggal ketersediaan, ajukan pinjam, error bentrok unit, dan batalkan peminjaman di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
