# BE-04 — Enkripsi field, blind index, audit log, header keamanan

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-03](BE-03-quality-ci.md) |
| Mencakup | FR-SEC-02, FR-SEC-04, NFR-05, NFR-06 |
| Kontrak halaman | — |
| Dikerjakan oleh | Andy Hikmal Parakkasi |
| Mulai / selesai | 2026-12-11 / 2026-12-11 |

## Tujuan

Primitif keamanan yang dipakai semua modul.

## Baca dulu

- `docs/system-design/security.md §2, §5, §6, §7`
- `docs/system-design/data-model.md §10 audit_logs`
- Kriteria penerimaan FR-SEC-02, FR-SEC-04, NFR-05, NFR-06 di `docs/prd-backend.md`

## Lingkup

- `FieldEncrypter` (AES-256-GCM, format `v1:<key_id>:<base64>`, dukung `DATA_ENCRYPTION_KEY_PREVIOUS` untuk dekripsi).
- `BlindIndex` (HMAC-SHA256 dengan `BLIND_INDEX_KEY`, normalisasi digit saja).
- Cast `EncryptedWithBlindIndex` yang mengisi kolom terenkripsi, kolom hash, dan `last4`.
- Perintah `nusawarga:crypto:generate-keys` (mencetak kunci, tidak menulis file).
- Tabel `audit_logs` + trigger yang menolak UPDATE/DELETE, `AuditLogger` dengan masking before/after. Migrasi yang sama menjalankan `REVOKE UPDATE, DELETE ON audit_logs FROM nusawarga_app` (migrasi berjalan sebagai owner lewat `pgsql_migrate`).
- Middleware `SecurityHeaders` sesuai security.md §6; error production tanpa stack trace.
- Konfigurasi log agar NIK/No. KK/sandi tidak tercatat.

## Di luar lingkup

- Enkripsi lampiran (BE-05, BE-54).
- Grant DB per role (BE-60).

## Kriteria selesai

- [x] Nilai terenkripsi berbeda setiap kali (IV acak) tetapi blind index sama untuk input sama.
- [x] Ciphertext dengan kunci lama tetap terbaca saat kunci baru aktif.
- [x] UPDATE/DELETE pada `audit_logs` gagal di level DB.
- [x] Respons memuat header CSP, X-Frame-Options, Referrer-Policy, dan HSTS (production).
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Unit test FieldEncrypter/BlindIndex, test trigger audit_logs, test header.

## Log kerja

- 2026-12-11 — Branch `be-04-security-foundation` disiapkan di atas `origin/main` (setelah PR #3 BE-03 di-merge).
- 2026-12-11 — `FieldEncrypter` memakai `openssl_encrypt/decrypt` AES-256-GCM langsung dengan IV 12 byte, tag 16 byte, dan AAD `v1:<key_id>` agar format simpan persis `v1:<key_id>:<base64(iv‖ciphertext‖tag)>` serta mendukung beberapa kunci lama dipisahkan koma di `DATA_ENCRYPTION_KEY_PREVIOUS`.
- 2026-12-11 — Cast `EncryptedWithBlindIndex` mendukung pemasangan pada kolom `<prefix>_encrypted` maupun atribut virtual `<prefix>` sekaligus mengisi `<prefix>_encrypted`, `<prefix>_bidx`, dan `<prefix>_last4`.
- 2026-12-11 — Migrasi `audit_logs` menambahkan kolom `ip` bertipe `inet` PostgreSQL, trigger `BEFORE UPDATE OR DELETE`, serta `REVOKE UPDATE, DELETE ON TABLE audit_logs FROM nusawarga_app` (dengan cek keberadaan role).
- 2026-12-11 — Middleware `SecurityHeaders` dipasang global di `bootstrap/app.php` (CSP menyesuaikan origin Vite HMR khusus saat `local` + `Vite::isRunningHot()`); log redaction dipasang lewat `CustomizeLogRedaction` + `RedactSensitiveDataProcessor` di `config/logging.php`.

## Hasil

- **File penting yang berubah / ditambahkan:**
  - `config/nusawarga.php`, `app/Providers/AppServiceProvider.php`, `phpunit.xml`
  - `app/Domain/Shared/Crypto/FieldEncrypter.php`, `BlindIndex.php`, `EncryptedWithBlindIndex.php`
  - `app/Console/Commands/GenerateCryptoKeysCommand.php`
  - `database/migrations/2026_12_11_000001_create_audit_logs_table.php`
  - `app/Domain/Shared/Audit/AuditLog.php`, `AuditLogger.php`, `HasSensitiveAuditFields.php`
  - `app/Http/Middleware/SecurityHeaders.php`, `bootstrap/app.php`
  - `app/Logging/RedactSensitiveDataProcessor.php`, `CustomizeLogRedaction.php`, `config/logging.php`
  - Test: `tests/Unit/Crypto/FieldEncrypterTest.php`, `BlindIndexTest.php`, `tests/Feature/Security/EncryptedWithBlindIndexCastTest.php`, `GenerateCryptoKeysCommandTest.php`, `AuditLogsTest.php`, `SecurityHeadersAndLoggingTest.php`
- **Cek yang dijalankan:**
  - `php artisan test` — lulus (48 test, 45 passed, 3 skipped bawaan Fortify, 188 assertions)
  - `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` — lulus (0 errors, level 7)
  - `vendor/bin/pint --test` — lulus
  - `bunx vue-tsc --noEmit` — lulus
  - `bun run check` — lulus (55 file terformat, 0 warning/error)
  - `bun run build` — lulus
- **Asumsi / catatan:**
  - `phpunit.xml` memakai kunci dummy jelas (`test-data-encryption-key-32bytes` / `test-blind-index-hmac-key-32byte`) untuk lingkungan test.
  - Event listener audit auth (`Login`, `Logout`, `Failed`) akan dipasang di BE-10 bersama alur autentikasi.
