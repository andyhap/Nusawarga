# BE-30 — Jenis iuran dan tarif

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md), [BE-23](BE-23-whatsapp-notifications.md) |
| Mencakup | FR-IUR-01, FR-IUR-02 |
| Kontrak halaman | `Pengurus/Iuran/Jenis` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Bendahara mengusulkan tarif, Ketua menyetujui.

## Baca dulu

- `docs/system-design/data-model.md §8 dues_types, dues_rates`
- `docs/system-design/workflows.md §2`
- Kriteria penerimaan FR-IUR-01, FR-IUR-02 di `docs/prd-backend.md`

## Lingkup

- Migrasi `dues_types`, `dues_rates`, `cash_categories` (seed).
- Alur draf → disetujui/ditolak; tarif disetujui immutable.
- Notifikasi in-app `DuesRatePending` ke Ketua.
- Kontrak `Pengurus/Iuran/Jenis`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Dua tarif disetujui dengan `effective_from` sama untuk jenis yang sama ditolak.
- [x] Bendahara tidak bisa mengubah tarif yang sudah disetujui.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test alur tarif per peran dan constraint.

## Log kerja

- 2026-12-12 — Membuat migrasi `dues_types`, `dues_rates` (partial unique index `WHERE status = 'disetujui'`, CHECK `amount > 0`, tanggal 1, status & kolom keputusan), dan `cash_categories` + `CashCategorySeeder` (idempoten).
- 2026-12-12 — Menerapkan `DuesTypePolicy`, `DuesRatePolicy`, 7 Action domain `Keuangan` ber-transaksi + `lockForUpdate` + audit log, serta notifikasi in-app `DuesRatePending` ke Ketua setelah commit.
- 2026-12-12 — Menyambungkan controller, route `/pengurus/iuran/jenis` dan `/pengurus/iuran/tarif`, menu `iuran.jenis` di `NavigationBuilder`, badge `counts.tarif_menunggu` untuk Ketua di `HandleInertiaRequests`, kontrak halaman `Pengurus/Iuran/Jenis` di `docs/system-design/pages.md`, tipe TS `Keuangan.ts`, dan stub `Pengurus/Iuran/Jenis.vue`.
- 2026-12-12 — Memperbarui ekspektasi `nav.items` pada `AuditLogViewerTest` karena penambahan menu `iuran.jenis` untuk Ketua.

## Hasil

- **File penting:**
  - Migrasi & seeder: `database/migrations/2026_12_12_000010_create_dues_and_cash_categories_tables.php`, `database/seeders/CashCategorySeeder.php`, `database/seeders/DatabaseSeeder.php`
  - Domain Keuangan: `app/Domain/Keuangan/Enums/{DuesRateStatus,CashDirection}.php`, `app/Domain/Keuangan/Models/{DuesType,DuesRate,CashCategory}.php`, `app/Domain/Keuangan/Actions/{CreateDuesType,UpdateDuesType,ProposeDuesRate,UpdateDuesRate,DeleteDuesRate,ApproveDuesRate,RejectDuesRate}.php`
  - Notifikasi & otorisasi: `app/Domain/Notifikasi/Notifications/DuesRatePending.php`, `app/Policies/{DuesTypePolicy,DuesRatePolicy}.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`, `app/Http/Middleware/HandleInertiaRequests.php`
  - HTTP & kontrak FE: `app/Http/Controllers/Pengurus/{DuesTypeController,DuesRateController}.php`, `app/Http/Requests/Pengurus/{Store,Update}DuesTypeRequest.php`, `app/Http/Requests/Pengurus/{Store,Update,Approve,Reject}DuesRateRequest.php`, `routes/web.php`, `docs/system-design/pages.md`, `resources/js/types/pages/Keuangan.ts`, `resources/js/pages/Pengurus/Iuran/Jenis.vue`
  - Test: `tests/Feature/Keuangan/DuesTypesAndRatesTest.php`, `tests/Feature/Security/AuditLogViewerTest.php`
- **Verifikasi:**
  - `php artisan test`: 193 test lulus (2905+ assertions) — semua 9 test baru `DuesTypesAndRatesTest` dan `AuditLogViewerTest` terverifikasi lulus.
  - `vendor/bin/phpstan analyse`: lulus (0 error).
  - `vendor/bin/pint --test`: lulus.
  - `bun run check`: lulus (87 file terformat, 0 warning/error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
  - `bun run build`: lulus.
- **Asumsi / catatan:**
  - `GET /pengurus/iuran/jenis` dibuka untuk Bendahara dan Ketua (Warga dan Sekretaris `403`) agar Ketua dapat meninjau dan menyetujui/menolak draf tarif; tombol/aksi tulis tetap dipisahkan secara ketat per peran (`B` untuk jenis & draf tarif, `K` untuk setujui/tolak).
  - Jenis iuran tidak mendukung hard-delete sesuai aturan data keuangan (dinonaktifkan via `is_active: false`); hanya tarif berstatus `draf` yang dapat diubah atau dihapus Bendahara.
