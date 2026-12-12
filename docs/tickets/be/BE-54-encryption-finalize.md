# BE-54 — Finalisasi enkripsi dan rotasi kunci

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-05](BE-05-private-file-store.md) |
| Mencakup | FR-SEC-02, FR-SEC-03 |
| Kontrak halaman | — |
| Dikerjakan oleh | Antigravity |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Memastikan semua data sensitif terenkripsi dan kunci bisa dirotasi.

## Baca dulu

- `docs/system-design/security.md §2–§3`
- Kriteria penerimaan FR-SEC-02, FR-SEC-03 di `docs/prd-backend.md`

## Lingkup

- Perintah rotasi `nusawarga:crypto:rotate` (re-enkripsi bertahap ke kunci baru).
- Audit seluruh kolom/file sensitif sudah memakai jalur terenkripsi.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Setelah rotasi, semua data terbaca dengan kunci baru saja.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Test rotasi dan baca ulang.

## Log kerja

- 2026-12-12 — Audit menyeluruh seluruh migrasi, model, resolver file privat, dan penggunaan `FieldEncrypter`/`PrivateFileStore`/`EncryptedImportStorage`:
  - Kolom terenkripsi DB: `households.kk_number_encrypted`, `residents.nik_encrypted`, `document_requests.applicant_snapshot` (`nik_encrypted`, `kk_number_encrypted`). Tidak ada kolom plaintext NIK/No. KK lain; akses `->nik`/`->kk_number` hanya di `CommitResidentImport` (via cast), `RevealResidentNik`, `RevealHouseholdKkNumber`, dan `ApplicantSnapshotBuilder` (re-enkripsi ke snapshot).
  - File privat terenkripsi di disk `local`: `document_attachments` (`is_encrypted = true`, modul `lampiran`), `cash_entries.receipt_path` (modul `nota`), dan file sementara `resident_import_batches` (`source_file_path`, `credential_file_path`).
  - File privat non-enkripsi (sesuai `security.md §3`): gambar pengumuman (`pengumuman`), foto pengaduan (`pengaduan`), foto dokumentasi kegiatan (`dokumentasi`).
- 2026-12-12 — Mengimplementasikan `KeyRotationService`, DTO `KeyRotationReport` & `KeyRotationTargetResult`, enum `FileRotationStatus`, metode `rotateEncryption()` di `PrivateFileStore` dan `EncryptedImportStorage`, serta perintah Artisan `nusawarga:crypto:rotate` (`--dry-run`, `--chunk=100`) dengan audit log `crypto.key_rotated` (hanya `key_id` dan ringkasan jumlah, tanpa kunci/plaintext).

## Hasil

### File penting
- `app/Domain/Shared/Crypto/KeyRotationService.php` — layanan rotasi bertahap (`chunkById`, transaksi per batch untuk kolom DB, re-enkripsi file di disk privat, dan pencatatan audit `crypto.key_rotated`).
- `app/Domain/Shared/Crypto/KeyRotationReport.php`, `KeyRotationTargetResult.php`, `FileRotationStatus.php` — model hasil rotasi.
- `app/Console/Commands/RotateCryptoKeyCommand.php` — perintah `php artisan nusawarga:crypto:rotate [--dry-run] [--chunk=100]`.
- `app/Domain/Shared/Files/PrivateFileStore.php`, `app/Domain/Warga/Services/EncryptedImportStorage.php` — penambahan `rotateEncryption(string $path, bool $dryRun = false): FileRotationStatus`.
- `tests/Feature/Security/CryptoKeyRotationTest.php` — pengujian end-to-end rotasi seluruh 6 target (kolom DB + snapshot JSONB + lampiran surat + nota kas + file impor), `--dry-run`, `--chunk=1`, idempotensi, baca ulang hanya dengan kunci baru setelah `DATA_ENCRYPTION_KEY_PREVIOUS` dihapus, kegagalan aman saat kunci lama tidak ada, validasi `--chunk`, dan laporan file hilang.

### Hasil pemeriksaan
- `php artisan test` — lulus (232 test, 4036 assertion).
- `vendor/bin/phpstan analyse` — lulus (0 error).
- `vendor/bin/pint --test` — lulus.
- `bunx vue-tsc --noEmit` — lulus.

### Asumsi & catatan
- `BLIND_INDEX_KEY` tidak dirotasi oleh `nusawarga:crypto:rotate` sesuai `docs/system-design/security.md §2`.
- Tabel `cash_entries` tetap append-only (rotasi nota kas hanya menulis ulang ciphertext file pada `receipt_path` di disk privat tanpa menyentuh baris DB).
