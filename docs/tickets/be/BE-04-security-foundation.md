# BE-04 — Enkripsi field, blind index, audit log, header keamanan

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-03](BE-03-quality-ci.md) |
| Mencakup | FR-SEC-02, FR-SEC-04, NFR-05, NFR-06 |
| Kontrak halaman | — |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Nilai terenkripsi berbeda setiap kali (IV acak) tetapi blind index sama untuk input sama.
- [ ] Ciphertext dengan kunci lama tetap terbaca saat kunci baru aktif.
- [ ] UPDATE/DELETE pada `audit_logs` gagal di level DB.
- [ ] Respons memuat header CSP, X-Frame-Options, Referrer-Policy, dan HSTS (production).
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Unit test FieldEncrypter/BlindIndex, test trigger audit_logs, test header.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
