# BE-31 — Pencatatan pembayaran iuran

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-30](BE-30-dues-types-rates.md) |
| Mencakup | FR-IUR-03, FR-IUR-04, FR-IUR-05, FR-IUR-06, FR-IUR-07 |
| Kontrak halaman | `Pengurus/Iuran/Pembayaran` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Bendahara mencatat pembayaran beberapa bulan sekaligus dan otomatis masuk buku kas.

## Baca dulu

- `docs/system-design/workflows.md §3`
- `docs/system-design/data-model.md dues_payment_batches, dues_payments, cash_entries`
- Kriteria penerimaan FR-IUR-03, FR-IUR-04, FR-IUR-05, FR-IUR-06, FR-IUR-07 di `docs/prd-backend.md`

## Lingkup

- Migrasi `dues_payment_batches`, `dues_payments` (partial unique aktif, CHECK keringanan), `cash_entries` (append-only, trigger bulan terkunci).
- Action `RecordDuesPayment`, `VoidDuesPayment` (dengan entri pembalik dan pengganti opsional).
- Label audit/rekap bila Bendahara mencatat untuk KK sendiri.
- Kontrak `Pengurus/Iuran/Pembayaran`.

## Di luar lingkup

- Tunggakan (BE-32).
- Laporan bulanan (BE-33).

## Kriteria selesai

- [x] Pembayaran ganda untuk bulan yang sama ditolak dengan pesan menyebut bulannya; seluruh transaksi gagal.
- [x] Keringanan bernominal 0 dengan catatan wajib dan tanpa entri kas.
- [x] Void membuat entri kas pembalik; entri asli tidak berubah.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test multi-bulan, ganda, keringanan, void + pengganti, bulan terkunci, per peran.

## Log kerja

- 2026-12-12 — Membuat migrasi `dues_payment_batches`, `dues_payments` (partial unique `WHERE status = 'aktif'`, CHECK keringanan & void), `cash_reports` (skema dasar untuk guard bulan terkunci, dipakai lanjut oleh BE-33), dan `cash_entries` (trigger append-only + `REVOKE UPDATE, DELETE` untuk `nusawarga_app` + trigger guard bulan terkunci `diajukan`/`terbit`).
- 2026-12-12 — Menerapkan `DuesPaymentPolicy`, `RecordDuesPayment` (multi-bulan/multi-jenis, snapshot tarif berlaku, 1 entri kas per jenis dalam batch, keringanan Rp 0 tanpa kas, penanda `is_self_household`), dan `VoidDuesPayment` (status `dibatalkan`, entri kas `pembalik` bertanggal hari ini, opsi pengganti dalam transaksi sama dengan `replaces_payment_id`).
- 2026-12-12 — Menyambungkan `DuesPaymentController`, route `/pengurus/iuran/pembayaran` dan `/batal`, menu `iuran.pembayaran` di `NavigationBuilder`, kontrak `Pengurus/Iuran/Pembayaran` di `docs/system-design/pages.md`, tipe TS `Keuangan.ts`, dan stub `Pengurus/Iuran/Pembayaran.vue`.

## Hasil

- **File penting:**
  - Migrasi: `database/migrations/2026_12_12_000011_create_dues_payments_and_cash_entries_tables.php`
  - Domain Keuangan: `app/Domain/Keuangan/Enums/{DuesPaymentMethod,DuesPaymentKind,DuesPaymentStatus,CashEntrySource}.php`, `app/Domain/Keuangan/Models/{DuesPaymentBatch,DuesPayment,CashEntry}.php`, `app/Domain/Keuangan/Actions/{RecordDuesPayment,VoidDuesPayment}.php`
  - Otorisasi & HTTP: `app/Policies/DuesPaymentPolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`, `app/Http/Controllers/Pengurus/DuesPaymentController.php`, `app/Http/Requests/Pengurus/{StoreDuesPaymentRequest,VoidDuesPaymentRequest}.php`, `routes/web.php`
  - Kontrak FE: `docs/system-design/pages.md`, `resources/js/types/pages/Keuangan.ts`, `resources/js/pages/Pengurus/Iuran/Pembayaran.vue`
  - Test: `tests/Feature/Keuangan/DuesPaymentsTest.php`, `tests/Feature/Security/AuditLogViewerTest.php`
- **Verifikasi:**
  - `php artisan test`: lulus (200 test, 3.082 assertions), plus re-run `DuesPaymentsTest.php` setelah cleanup PHPStan lulus.
  - `vendor/bin/phpstan analyse`: lulus (0 error).
  - `vendor/bin/pint --test`: lulus.
  - `bun run check`: lulus (88 file terformat, 0 warning/error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
  - `bun run build`: lulus.
- **Asumsi / catatan untuk tiket berikutnya:**
  - Skema tabel `cash_reports` ikut dibuat pada migrasi BE-31 agar trigger bulan terkunci `cash_entries` langsung aktif dan teruji penuh di PostgreSQL; BE-33 tidak perlu membuat ulang tabel `cash_reports` dan langsung membangun model/alur laporan bulanan di atasnya.
  - Entri pembalik void iuran memakai kolom unik `voided_dues_payment_id` (membiarkan `reverses_entry_id` unik untuk pembalik entri kas manual di BE-33) sehingga pembatalan lebih dari satu bulan dalam batch yang sama tetap berjalan bersih.
