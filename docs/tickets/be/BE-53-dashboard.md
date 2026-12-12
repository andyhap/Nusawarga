# BE-53 — Dashboard Ketua

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-21](BE-21-document-requests-flow.md), [BE-33](BE-33-cash-book-reports.md), [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-DSB-01, FR-DSB-02, FR-DSB-03 |
| Kontrak halaman | `Pengurus/Dashboard` |
| Dikerjakan oleh | Antigravity |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Ringkasan untuk Ketua tanpa logika hitung ganda.

## Baca dulu

- `docs/system-design/README.md §2 (aturan lapisan)`
- Kriteria penerimaan FR-DSB-01, FR-DSB-02, FR-DSB-03 di `docs/prd-backend.md`

## Lingkup

- Dashboard hanya memanggil Service modul asal (surat, kas, tunggakan, statistik).
- Kontrak `Pengurus/Dashboard`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Angka di dashboard sama dengan angka di halaman modul asal untuk data yang sama.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test konsistensi angka dan akses hanya Ketua.

## Log kerja

- 2026-12-12 — Mulai mengerjakan BE-53 di branch `be-53-dashboard` setelah PR #26 (BE-52) di-merge ke `main`.
- 2026-12-12 — Mengekstrak `DocumentRequestSummaryService` (dipakai bersama `Pengurus/DocumentRequestController` & `Pengurus/DashboardController`) dan menambahkan `CashBalanceService::pendingApprovals()` agar Dashboard 100% hanya memanggil service modul asal tanpa query/logika hitung ganda.
- 2026-12-12 — Menambahkan route `GET /pengurus/dashboard` (`can:view-dashboard`), `DashboardController`, item menu `'dashboard'` di `NavigationBuilder`, kontrak `Pengurus/Dashboard` di `docs/system-design/pages.md`, tipe `Dashboard.ts`, stub `Pengurus/Dashboard.vue`, dan feature test `KetuaDashboardTest`.

## Hasil

- **File penting yang berubah:**
  - `app/Domain/Dokumen/Services/DocumentRequestSummaryService.php` (baru — sumber tunggal rekap status pengajuan surat untuk antrian pengurus & dashboard Ketua)
  - `app/Http/Controllers/Pengurus/DocumentRequestController.php` (memakai `DocumentRequestSummaryService`)
  - `app/Domain/Keuangan/Services/CashBalanceService.php` (menambah `pendingApprovals()` untuk draf tarif & laporan kas diajukan)
  - `app/Http/Controllers/Pengurus/DashboardController.php` (baru — memanggil `DocumentRequestSummaryService`, `CashBalanceService`, `ArrearsCalculator`, `PopulationStatisticsService`)
  - `app/Domain/Akun/Services/NavigationBuilder.php` (menambah `'dashboard'` saat `$user->can('view-dashboard')`)
  - `routes/web.php` (route `GET /pengurus/dashboard` dengan middleware `can:view-dashboard`)
  - `docs/system-design/pages.md` (kontrak `Pengurus/Dashboard` §4.2zk & status `final`)
  - `resources/js/types/pages/Dashboard.ts` & `resources/js/pages/Pengurus/Dashboard.vue`
  - `tests/Feature/Dashboard/KetuaDashboardTest.php` & `tests/Feature/Security/AuditLogViewerTest.php`
- **Verifikasi:**
  - `php artisan test`: lulus (228 test, 3978 assertion)
  - `vendor/bin/phpstan analyse`: lulus (0 error)
  - `vendor/bin/pint --test`: lulus
  - `bun run check`: lulus (104 file terformat, 0 warning/error lint)
  - `bun run types:check`: lulus
  - `bun run build`: lulus
- **Asumsi / sisa pekerjaan:**
  - Tampilan visual penuh Dashboard Ketua (kartu KPI, tautan cepat persetujuan, dan grafik statistik) menjadi lingkup `FE-54`.
