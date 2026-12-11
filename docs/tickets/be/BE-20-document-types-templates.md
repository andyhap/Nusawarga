# BE-20 — Jenis surat, field, templat, format nomor

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md) |
| Mencakup | FR-DOK-01, FR-DOK-02, FR-DOK-03, FR-DOK-04, FR-DOK-05, FR-DOK-17 |
| Kontrak halaman | `Pengurus/JenisSurat/Index`, `Pengurus/JenisSurat/Edit` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Sekretaris dan Ketua bisa mendefinisikan jenis surat tanpa ubah kode.

## Baca dulu

- `docs/system-design/data-model.md §4`
- `docs/system-design/security.md §4`
- `docs/system-design/integrations.md §3`
- Kriteria penerimaan FR-DOK-01, FR-DOK-02, FR-DOK-03, FR-DOK-04, FR-DOK-05, FR-DOK-17 di `docs/prd-backend.md`

## Lingkup

- Migrasi `document_types`, `document_type_fields`, `document_templates` (immutable, berversi), `app_settings`.
- Sanitasi templat dengan HTMLPurifier (allowlist di security.md §4) dan validasi placeholder yang dikenal.
- Format nomor surat dengan token, pratinjau contoh.
- Seeder lima jenis surat awal dengan isi placeholder sementara (isi resmi masih terbuka).
- `app_settings` awal: format nomor surat, nama RT/RW, alamat kop, dan `pickup_instructions` (teks jam/lokasi pengambilan surat yang dipakai pesan WA dan halaman warga).

## Di luar lingkup

- Pengajuan dan PDF (BE-21, BE-22).

## Kriteria selesai

- [x] Menyimpan templat membuat versi baru; versi lama tidak berubah.
- [x] Script/iframe/atribut event di templat dibuang.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test sanitasi, versi, placeholder tak dikenal, izin S/K vs B/W.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai pengerjaan BE-20 di branch `be-20-document-types-templates` setelah PR #12 (BE-16) dan PR #13 (docs FE) di-merge ke `main`. Pengguna menyetujui instalasi `ezyang/htmlpurifier` (`v4.19.1`) dan status `done` untuk BE-16.
- 2026-12-12 — Selesai implementasi migrasi `document_types`, `document_type_fields`, `document_templates` (immutable + trigger PostgreSQL), `app_settings`, service `HtmlSanitizer`, `AppSettings`, `TemplatePlaceholderRegistry`, `TemplateRenderer`, `LetterNumberFormatter`, 6 Action ber-audit, `DocumentTypePolicy`, seeder 5 jenis surat awal (`DocumentTypeSeeder`), controller/FormRequest/route, halaman Vue `Pengurus/JenisSurat/Index` & `Edit`, kontrak `pages.md` (`final`), dan 12 test Pest.

## Hasil

### File penting
- Dependensi: `composer.json`, `composer.lock` (`ezyang/htmlpurifier` v4.19.1)
- Migrasi & Seeder: `database/migrations/2026_12_12_000005_create_document_types_templates_and_app_settings_tables.php`, `database/seeders/DocumentTypeSeeder.php`, `database/seeders/DatabaseSeeder.php`
- Domain Shared: `app/Domain/Shared/Html/HtmlSanitizer.php`, `app/Domain/Shared/Models/AppSetting.php`, `app/Domain/Shared/Settings/AppSettings.php`
- Domain Dokumen: `app/Domain/Dokumen/Enums/AttachmentPolicy.php`, `app/Domain/Dokumen/Enums/DocumentFieldInputType.php`, `app/Domain/Dokumen/Models/DocumentType.php`, `app/Domain/Dokumen/Models/DocumentTypeField.php`, `app/Domain/Dokumen/Models/DocumentTemplate.php`, `app/Domain/Dokumen/Services/TemplatePlaceholderRegistry.php`, `app/Domain/Dokumen/Services/TemplateRenderer.php`, `app/Domain/Dokumen/Services/LetterNumberFormatter.php`
- Actions: `CreateDocumentType`, `UpdateDocumentType`, `ToggleDocumentTypeStatus`, `SyncDocumentTypeFields`, `SaveDocumentTemplate`, `UpdateDocumentSettings`
- Otorisasi, HTTP & Route: `app/Policies/DocumentTypePolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php` (`surat.jenis`), `routes/web.php`, `app/Http/Controllers/Pengurus/DocumentTypeController.php`, `app/Http/Controllers/Pengurus/DocumentSettingController.php`, `app/Http/Requests/Pengurus/{Store,Update,Toggle}DocumentType*`, `SyncDocumentTypeFieldsRequest`, `StoreDocumentTemplateRequest`, `UpdateDocumentSettingsRequest`
- Frontend & kontrak: `docs/system-design/pages.md`, `resources/js/types/pages/Dokumen.ts`, `resources/js/pages/Pengurus/JenisSurat/Index.vue`, `resources/js/pages/Pengurus/JenisSurat/Edit.vue`
- Test: `tests/Feature/Dokumen/DocumentTypeTemplateTest.php`, `tests/Feature/Akun/AccountManagementTest.php`, `tests/Feature/Security/AuditLogViewerTest.php`

### Verifikasi
- `vendor/bin/pint --test` — lulus.
- `vendor/bin/phpstan analyse` — lulus (0 error).
- `bun run check` — lulus (64 file terformat, 0 warning/error lint).
- `bun run types:check` (`vue-tsc --noEmit`) — lulus.
- `bun run build` — lulus.
- `php artisan test` — lulus (151 test, 1809 assertion).

### Asumsi & catatan
- Memakai `ezyang/htmlpurifier` langsung melalui `App\Domain\Shared\Html\HtmlSanitizer` (allowlist `security.md` §4) agar ringan, kompatibel penuh dengan Laravel 13, dan siap dipakai ulang oleh modul Pengumuman (`BE-41`).
- `document_templates` dijaga immutable baik di level Eloquent (`updating`/`deleting` melempar `LogicException`) maupun trigger PostgreSQL (`BEFORE UPDATE OR DELETE`).
- Penghapusan field dinamis ditolak (422) apabila placeholder `{{field.<key>}}` miliknya masih dipakai di templat aktif.
- Isi 5 templat awal di `DocumentTypeSeeder` memakai redaksi sementara karena isi resmi kop & templat masih terbuka (PRD §8 #4).
