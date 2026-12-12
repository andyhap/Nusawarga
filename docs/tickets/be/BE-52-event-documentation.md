# BE-52 — Arsip dokumentasi kegiatan

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-41](BE-41-information.md), [BE-05](BE-05-private-file-store.md) |
| Mencakup | FR-INF-06 |
| Kontrak halaman | `Kegiatan/Show` |
| Dikerjakan oleh | Antigravity |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Galeri foto per kegiatan.

## Baca dulu

- `docs/system-design/data-model.md event_documentations`
- Kriteria penerimaan FR-INF-06 di `docs/prd-backend.md`

## Lingkup

- Untuk kegiatan yang sudah lewat: catatan + maks. 10 foto (≤ 5 MB sebelum resize) oleh S/K, tampil untuk semua; bagian galeri di kontrak `Kegiatan/Show`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Foto di-resize dan disajikan lewat route berotorisasi.
- [x] Unggah untuk kegiatan yang belum lewat ditolak.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test unggah per peran dan tampilan.

## Log kerja

- 2026-12-12 — Mengambil `BE-52` di branch `be-52-event-documentation` setelah PR #25 (`BE-51`) di-merge ke `main`. Menambahkan migrasi `event_documentations` (unique `event_id`) & `event_documentation_photos`, model + relasi, `EventDocumentationPhotoResolver` untuk `/files/dokumentasi/{public_id}`, `UpsertEventDocumentation` (cek kegiatan selesai, batas total maks. 10 foto, resize maks. 1600 px + strip EXIF via `PrivateFileUploadOptions::eventPhoto()`, dukungan `remove_photo_ids`, audit `event_documentation.created`/`updated`), pembersihan file dokumentasi saat `DeleteEvent`, pembaruan `Kegiatan/Show` (`documentation`, `upload_rules`, `can.manage_documentation`), kontrak `pages.md`, tipe TS, dan test fitur `EventDocumentationTest`.

## Hasil

- File penting:
  - `database/migrations/2026_12_12_000014_create_event_documentations_tables.php`
  - `app/Domain/Informasi/Models/EventDocumentation.php`, `EventDocumentationPhoto.php`, `Event.php`
  - `app/Domain/Informasi/Services/EventDocumentationPhotoResolver.php`, `app/Providers/AppServiceProvider.php`
  - `app/Domain/Informasi/Actions/UpsertEventDocumentation.php`, `DeleteEvent.php`
  - `app/Policies/EventPolicy.php`, `app/Http/Requests/Pengurus/UpsertEventDocumentationRequest.php`
  - `app/Http/Controllers/Pengurus/EventDocumentationController.php`, `app/Http/Controllers/Informasi/EventController.php`
  - `routes/web.php`, `docs/system-design/pages.md`, `resources/js/types/pages/Informasi.ts`, `resources/js/pages/Kegiatan/Show.vue`
  - `tests/Feature/Informasi/EventDocumentationTest.php`
- Verifikasi:
  - `php artisan test`: 225 lulus (3828 assertions), termasuk `EventDocumentationTest` (10 kasus lulus).
  - `vendor/bin/pint --test`: passed.
  - `vendor/bin/phpstan analyse`: passed (0 error).
  - `bun run check`, `bun run types:check` (`vue-tsc --noEmit`), `bun run build`: passed.
- Asumsi / catatan:
  - Satu kegiatan memiliki maksimal satu arsip `event_documentations` (`UNIQUE event_id`) yang dibuat/diperbarui melalui `POST /pengurus/kegiatan/{event}/dokumentasi`, termasuk opsi `remove_photo_ids` untuk menghapus foto tertentu.
  - Tampilan galeri penuh & dialog unggah dikerjakan di `FE-53`.
