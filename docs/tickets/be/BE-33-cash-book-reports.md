# BE-33 — Buku kas dan laporan bulanan

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-31](BE-31-dues-payments.md), [BE-23](BE-23-whatsapp-notifications.md) |
| Mencakup | FR-KAS-01, FR-KAS-02, FR-KAS-03, FR-KAS-04, FR-KAS-05, FR-KAS-06 |
| Kontrak halaman | `Pengurus/Kas/Index`, `Pengurus/LaporanKas/Index`, `LaporanKas/Index`, `LaporanKas/Show` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Buku kas yang tidak bisa diubah dan laporan bulanan yang disetujui Ketua.

## Baca dulu

- `docs/system-design/workflows.md §4`
- `docs/system-design/data-model.md cash_entries, cash_reports`
- Kriteria penerimaan FR-KAS-01, FR-KAS-02, FR-KAS-03, FR-KAS-04, FR-KAS-05, FR-KAS-06 di `docs/prd-backend.md`

## Lingkup

- Entri kas manual dengan foto bukti opsional; saldo berjalan.
- Tabel `cash_reports`, ajukan → terbit/ditolak, snapshot, kunci bulan.
- Notifikasi in-app `CashReportPending` ke Ketua dan `CashReportPublished` ke semua akun (lewat job).
- Kontrak `Pengurus/Kas/Index`, `Pengurus/LaporanKas/Index`, `LaporanKas/Index`, `LaporanKas/Show`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Laporan bulan X tidak bisa diajukan sebelum bulan X-1 terbit (kecuali bulan pertama).
- [x] Bulan terkunci menolak entri baru di level DB.
- [x] Warga hanya melihat laporan terbit.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test entri, saldo, urutan laporan, kunci bulan via trigger, per peran.

## Log kerja

- 2026-12-12 — Membangun `CashReport`, `CashReportStatus`, `CashBalanceService` (saldo total & per pos otomatis, saldo awal/berjalan, snapshot bulanan + `% KK lunas` dari `ArrearsCalculator`), serta `CashReceiptResolver` (nota terenkripsi `/files/nota/{publicId}` khusus S/B/K).
- 2026-12-12 — Menerapkan `RecordCashEntry` (manual + nota terenkripsi + pembalik manual + translasi error trigger bulan terkunci), `SubmitCashReport` (aturan urutan bulan X-1 terbit kecuali laporan pertama, pengajuan ulang bila ditolak, notifikasi `CashReportPending` ke Ketua), `ApproveCashReport` (hitung ulang snapshot, dispatch job `SendCashReportPublishedNotifications` ke queue `notifications` untuk kirim `CashReportPublished`), dan `RejectCashReport` (catatan wajib, membuka kunci bulan).
- 2026-12-12 — Menyambungkan policy (`CashEntryPolicy`, `CashReportPolicy`), menu `kas.buku` & `kas.laporan`, badge `counts.laporan_kas_menunggu`, controller & route `/pengurus/kas`, `/pengurus/laporan-kas`, `/laporan-kas`, `/laporan-kas/{bulan}`, kontrak 4 halaman di `docs/system-design/pages.md`, tipe TS `Keuangan.ts`, dan 4 stub Vue.

## Hasil

- **File penting:**
  - Domain Keuangan: `app/Domain/Keuangan/Enums/CashReportStatus.php`, `app/Domain/Keuangan/Models/CashReport.php`, `app/Domain/Keuangan/Services/{CashBalanceService,CashReceiptResolver}.php`, `app/Domain/Keuangan/Actions/{RecordCashEntry,SubmitCashReport,ApproveCashReport,RejectCashReport}.php`, `app/Domain/Keuangan/Jobs/SendCashReportPublishedNotifications.php`
  - Notifikasi & otorisasi: `app/Domain/Notifikasi/Notifications/{CashReportPending,CashReportPublished}.php`, `app/Policies/{CashEntryPolicy,CashReportPolicy}.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`, `app/Http/Middleware/HandleInertiaRequests.php`
  - HTTP & kontrak FE: `app/Http/Controllers/Pengurus/{CashBookController,CashReportController}.php`, `app/Http/Controllers/Keuangan/CashReportController.php`, `app/Http/Requests/Pengurus/{StoreCashEntryRequest,RejectCashReportRequest}.php`, `routes/web.php`, `docs/system-design/pages.md`, `resources/js/types/pages/Keuangan.ts`, `resources/js/pages/Pengurus/Kas/Index.vue`, `resources/js/pages/Pengurus/LaporanKas/Index.vue`, `resources/js/pages/LaporanKas/{Index,Show}.vue`
  - Test: `tests/Feature/Keuangan/CashBookAndReportsTest.php`, `tests/Feature/Security/AuditLogViewerTest.php`, `tests/Feature/Akun/AccountManagementTest.php`
- **Verifikasi:**
  - `php artisan test`: lulus (207 test).
  - `vendor/bin/phpstan analyse`: lulus (0 error).
  - `vendor/bin/pint --test`: lulus.
  - `bun run check`: lulus (94 file terformat, 0 warning/error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
  - `bun run build`: lulus.
- **Asumsi / catatan:**
  - Tabel `cash_reports` dan trigger bulan terkunci sudah dibuat pada migrasi BE-31 sehingga BE-33 tidak menambah migrasi baru.
  - Unduhan nota terenkripsi `/files/nota/{publicId}` memakai `PrivateFileDownloadController` (mengembalikan `404` bagi Warga agar keberadaan file privat tidak bocor).
