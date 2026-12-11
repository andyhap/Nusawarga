# BE-40 — Program dan kelayakan bansos

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-BNS-01, FR-BNS-02, FR-BNS-03, FR-BNS-04, FR-BNS-05 |
| Kontrak halaman | `Pengurus/Bansos/Program`, `Pengurus/Bansos/Kelayakan` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Sekretaris dan Ketua mencatat kelayakan KK per program.

## Baca dulu

- `docs/system-design/data-model.md §6`
- `docs/system-design/authorization.md Bansos`
- Kriteria penerimaan FR-BNS-01, FR-BNS-02, FR-BNS-03, FR-BNS-04, FR-BNS-05 di `docs/prd-backend.md`

## Lingkup

- Migrasi tabel bansos, CRUD program + kriteria, status per KK + checklist, laporan PDF.
- Kontrak `Pengurus/Bansos/Program`, `Pengurus/Bansos/Kelayakan`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Bendahara dan warga tidak punya akses sama sekali (404/403 sesuai pola).
- [x] Tidak ada penentuan penerima otomatis.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test per peran, status, laporan.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai mengerjakan BE-40 di branch `be-40-bansos`. Membaca `data-model.md §6`, `authorization.md`, `routes.md`, `prd-backend.md` (FR-BNS-01..05), dan `FE-40-bansos.md`.
- 2026-12-12 — Mengimplementasikan migrasi `bansos_programs`, `bansos_criteria`, `household_bansos`, `household_bansos_criteria`, policy S/K, 3 Action transaksional ber-audit log, PDF laporan A4 landscape (No. KK selalu dimasking, `Cache-Control: private, no-store`), kontrak `pages.md`, stub Vue + tipe TS, serta test Pest.

## Hasil

- **File penting:**
  - Migrasi: `database/migrations/2026_12_12_000008_create_bansos_tables.php`
  - Domain Bansos: `app/Domain/Bansos/Enums/BansosStatus.php`, `app/Domain/Bansos/Models/{BansosProgram,BansosCriterion,HouseholdBansos,HouseholdBansosCriterion}.php`, `app/Domain/Bansos/Actions/{CreateBansosProgram,UpdateBansosProgram,UpsertHouseholdBansos}.php`, `app/Domain/Bansos/Services/BansosReportPdfRenderer.php`
  - Otorisasi & navigasi: `app/Policies/BansosProgramPolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`
  - HTTP & view PDF: `app/Http/Controllers/Pengurus/{BansosProgramController,BansosEligibilityController,BansosReportController}.php`, `app/Http/Requests/Pengurus/{StoreBansosProgramRequest,UpdateBansosProgramRequest,UpsertHouseholdBansosRequest}.php`, `routes/web.php`, `resources/views/pdf/bansos-report.blade.php`
  - Kontrak & stub FE: `docs/system-design/pages.md` (§4.2o, §4.2p, §5), `resources/js/types/pages/Bansos.ts`, `resources/js/pages/Pengurus/Bansos/{Program,Kelayakan}.vue`
  - Test: `tests/Feature/Bansos/BansosTest.php`, pembaruan `nav.items` pada `tests/Feature/Akun/AccountManagementTest.php` dan `tests/Feature/Security/AuditLogViewerTest.php`
- **Verifikasi yang dijalankan:**
  - `php artisan test` → **lulus** (176 test, 2496 assertions, termasuk 8 test baru `BansosTest`)
  - `vendor/bin/phpstan analyse` → **lulus** (0 errors)
  - `vendor/bin/pint --test` → **lulus**
  - `bun run check` → **lulus** (74 file terformat, 0 warning/error)
  - `bun run types:check` (`vue-tsc --noEmit`) → **lulus**
  - `bun run build` → **lulus**
- **Asumsi / catatan:**
  - Saat memperbarui program (`PUT /pengurus/bansos/program/{bansosProgram}`), kriteria lama yang tidak dikirim ulang dinonaktifkan (`is_active = false`) agar riwayat `household_bansos_criteria` tetap utuh tanpa hapus data.
  - Laporan PDF menampilkan No. KK dalam bentuk masking (`•••• •••• •••• 1234`) dan tanpa skor/penentuan otomatis.
  - UI lengkap `FE-BNS-01` dan `FE-BNS-02` dikerjakan di tiket `FE-40`.
