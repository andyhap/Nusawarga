# BE-32 — Awal penagihan, tunggakan, dan status iuran warga

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-31](BE-31-dues-payments.md) |
| Mencakup | FR-IUR-08, FR-IUR-09, FR-IUR-10 |
| Kontrak halaman | `Iuran/Index`, `Pengurus/Iuran/Tunggakan`, `Pengurus/Kk/Show` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Menghitung tunggakan di server untuk Bendahara, Ketua, dan warga.

## Baca dulu

- `docs/system-design/workflows.md §3 (Tunggakan)`
- Kriteria penerimaan FR-IUR-08, FR-IUR-09, FR-IUR-10 di `docs/prd-backend.md`

## Lingkup

- `ArrearsCalculator` dengan `generate_series` (tanpa tabel tunggakan).
- Pengaturan bulan mulai tagihan per KK dan saldo tunggakan awal.
- Kontrak `Iuran/Index`, `Pengurus/Iuran/Tunggakan`, bagian iuran di `Pengurus/Kk/Show`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Tunggakan memakai tarif yang berlaku di setiap bulan, bukan tarif terbaru.
- [x] KK yang bergabung di tengah tahun tidak ditagih bulan sebelum bergabung.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test perhitungan dengan perubahan tarif, keringanan, void, KK baru.

## Log kerja

- 2026-12-12 — Membangun `ArrearsCalculator` memakai `generate_series` PostgreSQL + `LEFT JOIN LATERAL` tarif disetujui per bulan (tanpa tabel tunggakan), mencakup `calculateForHousehold`, `calculateForAllActiveHouseholds`, dan `paidPercentageForMonth` (reusable untuk `BE-33` dan `BE-53`).
- 2026-12-12 — Menerapkan `UpdateHouseholdBillingStartMonth` (`PUT /pengurus/kk/{household}/mulai-tagihan`, khusus Bendahara lewat `HouseholdPolicy::updateBillingStart`) dengan proteksi tidak boleh memajukan melewati pembayaran aktif dan audit `household.billing_start_updated`.
- 2026-12-12 — Menyambungkan `Iuran/Index` (`/iuran`), `Pengurus/Iuran/Tunggakan` (`/pengurus/iuran/tunggakan`), bagian `dues_summary` + `can.update_billing_start` pada `Pengurus/Kk/Show`, menu `iuran.tunggakan`, kontrak di `docs/system-design/pages.md`, tipe TS, dan stub Vue.

## Hasil

- **File penting:**
  - Domain Keuangan: `app/Domain/Keuangan/Services/ArrearsCalculator.php`, `app/Domain/Keuangan/Actions/UpdateHouseholdBillingStartMonth.php`
  - Otorisasi & HTTP: `app/Policies/HouseholdPolicy.php`, `app/Domain/Akun/Services/NavigationBuilder.php`, `app/Http/Controllers/Iuran/ResidentDuesController.php`, `app/Http/Controllers/Pengurus/ArrearsController.php`, `app/Http/Controllers/Pengurus/HouseholdBillingStartController.php`, `app/Http/Controllers/Pengurus/HouseholdController.php`, `app/Http/Requests/Pengurus/UpdateBillingStartMonthRequest.php`, `routes/web.php`
  - Kontrak FE: `docs/system-design/pages.md`, `resources/js/types/pages/Keuangan.ts`, `resources/js/types/pages/Warga.ts`, `resources/js/pages/Iuran/Index.vue`, `resources/js/pages/Pengurus/Iuran/Tunggakan.vue`
  - Test: `tests/Feature/Keuangan/ArrearsAndResidentDuesTest.php`, `tests/Feature/Security/AuditLogViewerTest.php`
- **Verifikasi:**
  - `php artisan test`: lulus (204 test).
  - `vendor/bin/phpstan analyse`: lulus (0 error).
  - `vendor/bin/pint --test`: lulus.
  - `bun run check`: lulus (90 file terformat, 0 warning/error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
  - `bun run build`: lulus.
- **Asumsi / catatan:**
  - Karena Bendahara murni tidak dapat membuka `Pengurus/Kk/Show` (`HouseholdPolicy::viewDetail` khusus S/K), flag `can.update_billing_start` disediakan baik pada `Pengurus/Iuran/Tunggakan` (per baris KK) maupun pada `Pengurus/Kk/Show` (untuk dual-role S/K + Bendahara).
