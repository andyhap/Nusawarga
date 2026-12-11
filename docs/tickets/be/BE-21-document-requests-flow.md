# BE-21 — Pengajuan dan alur status surat

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-20](BE-20-document-types-templates.md), [BE-05](BE-05-private-file-store.md) |
| Mencakup | FR-DOK-06, FR-DOK-07, FR-DOK-08, FR-DOK-09, FR-DOK-10, FR-DOK-11, FR-DOK-15, FR-DOK-16 |
| Kontrak halaman | `Dokumen/Index`, `Dokumen/Create`, `Dokumen/Show`, `Pengurus/Dokumen/Index`, `Pengurus/Dokumen/Show` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Inti modul surat: dari pengajuan warga sampai disetujui Ketua dengan nomor surat.

## Baca dulu

- `docs/system-design/workflows.md §1`
- `docs/system-design/data-model.md document_requests…document_attachments`
- `docs/system-design/authorization.md Administrasi dokumen`
- Kriteria penerimaan FR-DOK-06, FR-DOK-07, FR-DOK-08, FR-DOK-09, FR-DOK-10, FR-DOK-11, FR-DOK-15, FR-DOK-16 di `docs/prd-backend.md`

## Lingkup

- Migrasi `document_requests`, `letter_number_counters`, `document_request_logs`, `document_attachments`.
- Satu Action per transisi (workflows.md §1), cek status asal + izin, log, audit.
- Nomor surat dibuat saat Ketua menyetujui dengan `SELECT … FOR UPDATE`, reset tahunan.
- `applicant_snapshot` dibekukan saat disetujui.
- Lampiran lewat PrivateFileStore (terenkripsi).
- Event status untuk notifikasi (dipakai BE-23).
- Kontrak `Dokumen/Index`, `Dokumen/Create`, `Dokumen/Show`, `Pengurus/Dokumen/Index`, `Pengurus/Dokumen/Show`.

## Di luar lingkup

- PDF, pratinjau, salinan (BE-22).
- Pengiriman WA (BE-23).

## Kriteria selesai

- [x] Transisi yang tidak ada di state machine ditolak.
- [x] Dua persetujuan bersamaan tidak menghasilkan nomor ganda (constraint unik + lock).
- [x] Alasan wajib untuk tolak dan perlu perbaikan.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test setiap transisi valid/invalid per peran, nomor surat paralel, reset tahun, kepemilikan 404, `assertInertia`.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai pengerjaan BE-21 di branch `be-21-document-requests-flow` setelah PR #14 (BE-20) di-merge ke `main`.
- 2026-12-12 — Selesai implementasi migrasi `document_requests`, `letter_number_counters`, `document_request_logs`, `document_attachments`, 10 Action state machine ber-`lockForUpdate` dan ber-audit, `LetterNumberGenerator` (`SELECT ... FOR UPDATE`, reset tahunan), `ApplicantSnapshotBuilder` (NIK/No. KK terenkripsi `FieldEncrypter`), lampiran terenkripsi lewat `PrivateFileStore` & `DocumentAttachmentResolver` (`/files/lampiran/{id}`), event `DocumentRequestStatusChanged` (`afterCommit`), `DocumentRequestPolicy` (isolasi 404 lintas KK + RBAC per tahap), controller/FormRequest/route, navigasi `surat.antrian` & badge `counts.surat_perlu_tindakan`, kontrak 5 halaman di `pages.md` (`final`), 5 halaman Vue + tipe TS, serta 8 test Pest menyeluruh.

## Hasil

### File penting
- Migrasi: `database/migrations/2026_12_12_000006_create_document_requests_tables.php`
- Domain Dokumen:
  - Enums: `app/Domain/Dokumen/Enums/{DocumentRequestStatus,DocumentRequestKind,DocumentRequestLogAction}.php`
  - Models: `app/Domain/Dokumen/Models/{DocumentRequest,LetterNumberCounter,DocumentRequestLog,DocumentAttachment}.php`
  - Events: `app/Domain/Dokumen/Events/DocumentRequestStatusChanged.php`
  - Services: `app/Domain/Dokumen/Services/{DocumentFieldValidator,ApplicantSnapshotBuilder,LetterNumberGenerator,GeneratedLetterNumber,DocumentAttachmentResolver,DocumentRequestPresenter}.php`
  - Actions: `app/Domain/Dokumen/Actions/{Submit,Resubmit,Cancel,Verify,RequestDocumentRevision,Reject,Approve,MarkDocumentReadyForPickup,MarkDocumentPickedUp,MarkDocumentForwardedToRw}*.php`
- Otorisasi, Shared, HTTP & Route: `app/Policies/DocumentRequestPolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Shared/Settings/AppSettings.php`, `app/Domain/Akun/Services/NavigationBuilder.php` (`surat.antrian`), `app/Http/Middleware/HandleInertiaRequests.php` (`counts.surat_perlu_tindakan`), `routes/web.php`, `app/Http/Controllers/Dokumen/DocumentRequestController.php`, `app/Http/Controllers/Pengurus/DocumentRequestController.php`, `app/Http/Requests/Dokumen/*`, `app/Http/Requests/Pengurus/DocumentRequest*Request.php`
- Kontrak & Frontend: `docs/system-design/pages.md`, `resources/js/types/pages/Dokumen.ts`, `resources/js/pages/Dokumen/{Index,Create,Show}.vue`, `resources/js/pages/Pengurus/Dokumen/{Index,Show}.vue`
- Test: `tests/Feature/Dokumen/DocumentRequestFlowTest.php`, `tests/Feature/Akun/AccountManagementTest.php`, `tests/Feature/Security/AuditLogViewerTest.php`

### Verifikasi
- `vendor/bin/pint --test` — lulus.
- `vendor/bin/phpstan analyse` — lulus (0 error).
- `bun run check` — lulus (69 file terformat, 0 warning/error lint).
- `bun run types:check` (`vue-tsc --noEmit`) — lulus.
- `bun run build` — lulus.
- `php artisan test` — lulus (159 test, 2066 assertion).

### Asumsi & catatan
- Aksi cetak PDF (`disetujui -> dicetak`), pratinjau warga ber-watermark, dan pembuatan pengajuan salinan (`POST /surat/{pengajuan}/salinan`) berada di lingkup `BE-22`, sehingga flag `can.print`, `can.preview`, dan `can.request_copy` dikembalikan `false` pada `BE-21` sampai `BE-22` aktif. Namun `ApproveDocumentRequest` sudah mendukung penyalinan nomor surat & `applicant_snapshot` untuk `kind = salinan`.
- `counts.surat_perlu_tindakan` menghitung status `diajukan`, `disetujui`, dan `dicetak` untuk Sekretaris, serta `diverifikasi` untuk Ketua RT (digabung bila memiliki kedua peran).
