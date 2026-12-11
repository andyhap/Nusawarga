# FE-53 — Galeri Dokumentasi Kegiatan

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-42](FE-42-events-contacts-statistics.md), [BE-52](../be/BE-52-event-documentation.md) |
| Mencakup | FE-INF-06, FR-INF-06, NFR-FE-08 |
| Kontrak halaman | `Kegiatan/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Menampilkan arsip catatan dan galeri foto dokumentasi pada kegiatan yang sudah berlalu bagi seluruh warga, serta menyediakan antarmuka unggah dokumentasi bagi Sekretaris dan Ketua.

## Baca dulu

- `docs/prd-frontend.md` §5 (`FileUpload`), §8.5 (`FE-INF-06`), §9 (`NFR-FE-08`)
- `docs/system-design/security.md` §3 (maks 10 foto, ≤ 5 MB sebelum resize)
- `docs/system-design/pages.md` (pembaruan kontrak `Kegiatan/Show` dari `BE-52`)

## Lingkup

- Lengkapi `resources/js/pages/Kegiatan/Show.vue` (`FE-INF-06`):
  - Bagian **Dokumentasi Kegiatan** untuk kegiatan yang sudah selesai: menampilkan catatan ringkas pelaksanaan dan kisi foto responsif (2 kolom di HP 360 px, 3–4 kolom di desktop 1280 px) memakai URL foto hasil resize server dan `loading="lazy"`.
  - Dialog pratinjau foto ringan (navigasi foto sebelumnya/berikutnya dan tutup dengan `Escape`, tanpa pustaka galeri eksternal).
  - Panel/dialog **Unggah / Perbarui Dokumentasi** (`POST /pengurus/kegiatan/{kegiatan}/dokumentasi`, hanya tampil bila `can.manage_documentation === true`): input catatan kegiatan, `FileUpload` hingga 10 foto sesuai `upload_rules`, serta opsi menghapus foto dokumentasi tertentu bila didukung kontrak `BE-52`.

## Di luar lingkup

- Jadwal kegiatan dan RSVP (`FE-42`).

## Kriteria selesai

- [ ] Seluruh foto galeri memakai `loading="lazy"`, proporsional tanpa merusak tata letak, dan pratinjau layar penuh dapat dioperasikan dengan sentuhan maupun keyboard (`Escape`, panah kiri/kanan).
- [ ] Form unggah hanya tampil berdasarkan `can.*` dari server dan mematuhi `upload_rules` (maks 10 foto).
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-52` lulus.
- Uji unggah multi-foto dokumentasi dan penjelajahan galeri foto di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
