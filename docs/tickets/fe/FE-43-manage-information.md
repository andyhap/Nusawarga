# FE-43 — Kelola Pengumuman, Kegiatan, dan Kontak Darurat Pengurus

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-41](FE-41-home-announcements.md), [FE-42](FE-42-events-contacts-statistics.md), [BE-41](../be/BE-41-information.md) |
| Mencakup | FE-INF-05, FR-INF-01, FR-INF-02, FR-INF-03, FR-INF-04 |
| Kontrak halaman | `Pengurus/Informasi/*` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Memungkinkan Sekretaris dan Ketua membuat, menyunting, dan menghapus pengumuman, jadwal kegiatan (beserta melihat rekap kehadiran KK), serta kontak darurat.

## Baca dulu

- `docs/prd-frontend.md` §5 (`RichTextEditor`, `FileUpload`, `ConfirmDialog`), §8.5 (`FE-INF-05`)
- `docs/system-design/routes.md` §Informasi
- `docs/system-design/pages.md` (kontrak `Pengurus/Informasi/*` dari `BE-41` — ikuti persis nama komponen halaman yang ditetapkan di sana)

## Lingkup

- **Kelola Pengumuman (`/pengurus/pengumuman…`):**
  - `DataTable` daftar pengumuman (aktif, terjadwal, kedaluwarsa, tersemat) dengan aksi buat, ubah, sematkan/lepas sematan, dan hapus (`ConfirmDialog`).
  - Form pengumuman memakai `RichTextEditor`, `FileUpload` satu gambar opsional (≤ 2 MB sesuai `upload_rules`), `Switch` sematkan di atas, tanggal terbit, dan tanggal kedaluwarsa opsional.
- **Kelola Kegiatan & Rekap Kehadiran (`/pengurus/kegiatan…`):**
  - `DataTable` kegiatan mendatang & selesai, form tambah/ubah kegiatan (judul, lokasi, waktu mulai & selesai, deskripsi), dan aksi hapus (`ConfirmDialog`).
  - Panel/halaman **Rekap Kehadiran** per kegiatan: total KK hadir, total perkiraan orang, daftar RSVP per KK, serta pintasan menuju unggah dokumentasi bila kegiatan sudah lewat (`FE-53`).
- **Kelola Kontak Darurat (`/pengurus/kontak-darurat…`):**
  - Daftar kontak darurat per kategori, dialog tambah/ubah kontak (kategori, nama, nomor telepon, alamat, urutan tampil), dan hapus (`ConfirmDialog`).

## Di luar lingkup

- Unggah galeri foto dokumentasi pasca-kegiatan (`FE-53`).

## Kriteria selesai

- [ ] Nama komponen Vue dan struktur form mengikuti kontrak `Pengurus/Informasi/*` di `pages.md` tanpa penyimpangan.
- [ ] Seluruh aksi hapus memakai `ConfirmDialog`, dan form pengumuman memakai `RichTextEditor` + `FileUpload`.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-41` untuk halaman kelola pengurus lulus.
- Uji CRUD pengumuman (dengan gambar & pin), kegiatan + lihat rekap RSVP, dan kontak darurat di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
