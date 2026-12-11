# BE-16 — Impor data awal dari Excel/CSV

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-WRG-09, FR-AUTH-03 |
| Kontrak halaman | `Pengurus/Impor/Index` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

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

- [x] Satu baris error membatalkan commit seluruhnya.
- [x] Token kredensial tidak bisa dipakai dua kali dan kedaluwarsa (dibersihkan scheduler).
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test file valid, file dengan baris error, NIK ganda di file dan di DB, unduh kredensial dua kali.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai pengerjaan BE-16 di branch `be-16-import-excel` setelah PR #11 (BE-15) di-merge ke `main` dan pengguna menyetujui instalasi `openspout/openspout` (`v5.16.0`) serta status `done` untuk BE-15.
- 2026-12-12 — Selesai implementasi migrasi `resident_import_batches`, pembacaan streaming `.xlsx`/`.csv` via `openspout`, validasi dry-run (`ValidateResidentImport`), commit transaksional satu transaksi (`CommitResidentImport`), penyimpanan file staging & kredensial terenkripsi dengan `FieldEncrypter` (`EncryptedImportStorage`), unduhan kredensial sekali pakai + 30 menit (`DownloadImportCredentials`), pembersihan scheduler (`nusawarga:imports:cleanup`), kontrak `Pengurus/Impor/Index` (`final`), halaman Vue, dan feature test Pest.

## Hasil

### File penting
- Dependensi: `composer.json`, `composer.lock` (`openspout/openspout` v5.16.0)
- Migrasi: `database/migrations/2026_12_12_000004_create_resident_import_batches_table.php`
- Domain Warga: `app/Domain/Warga/Enums/ResidentImportBatchStatus.php`, `app/Domain/Warga/Models/ResidentImportBatch.php`, `app/Domain/Warga/Services/ResidentImportSchema.php`, `app/Domain/Warga/Services/EncryptedImportStorage.php`, `app/Domain/Warga/Services/ResidentImportFileReader.php`, `app/Domain/Warga/Services/ResidentImportValidator.php`, `app/Domain/Warga/Services/ResidentImportValidationResult.php`, `app/Domain/Warga/Services/ValidatedImportHousehold.php`, `app/Domain/Warga/Services/ValidatedImportMember.php`, `app/Domain/Warga/Services/ResidentImportWorkbookWriter.php`
- Actions & Console: `app/Domain/Warga/Actions/ValidateResidentImport.php`, `app/Domain/Warga/Actions/ValidatedResidentImport.php`, `app/Domain/Warga/Actions/CommitResidentImport.php`, `app/Domain/Warga/Actions/CommittedResidentImport.php`, `app/Domain/Warga/Actions/DownloadImportCredentials.php`, `app/Domain/Warga/Actions/CleanupExpiredImports.php`, `app/Console/Commands/CleanupExpiredImportsCommand.php`, `routes/console.php`
- Otorisasi, HTTP & Route: `app/Providers/AppServiceProvider.php` (`import-residents`), `app/Domain/Akun/Services/NavigationBuilder.php` (`warga.impor`), `routes/web.php`, `app/Http/Controllers/Pengurus/ResidentImportController.php`, `app/Http/Requests/Pengurus/ValidateResidentImportRequest.php`, `app/Http/Requests/Pengurus/CommitResidentImportRequest.php`
- Frontend & kontrak: `docs/system-design/pages.md`, `resources/js/types/pages/Warga.ts`, `resources/js/pages/Pengurus/Impor/Index.vue`
- Test: `tests/Feature/Warga/ResidentImportTest.php`, `tests/Feature/Akun/AccountManagementTest.php`

### Verifikasi
- `vendor/bin/pint --test` — lulus.
- `vendor/bin/phpstan analyse` — lulus (0 error).
- `bun run check` — lulus (61 file terformat, 0 warning/error lint).
- `bun run types:check` (`vue-tsc --noEmit`) — lulus.
- `bun run build` — lulus.
- `php artisan test` — lulus (139 test, 1565 assertion).

### Asumsi & catatan
- Kolom templat memakai `tempat_lahir` dan `tanggal_lahir` terpisah (`YYYY-MM-DD`) agar tidak ambigu saat parsing; kolom alamat wilayah (RT 066, RW 001, Sangatta Utara, Kutai Timur, Kalimantan Timur, 75611) diisi nilai default RT 66 dan dapat diubah kemudian.
- CSV mendukung pemisah koma (`,`) maupun titik koma (`;`) secara otomatis.
- Bila `username` pada templat kosong, sistem membuatkan username unik otomatis dari nama kepala keluarga.
- File sumber hasil validasi Tahap 1 ikut disimpan terenkripsi sementara (`FieldEncrypter`, kedaluwarsa 30 menit) dan langsung dihapus setelah commit atau oleh scheduler `nusawarga:imports:cleanup`.
