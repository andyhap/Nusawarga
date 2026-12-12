# BE-51 — Inventaris dan peminjaman

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md), [BE-23](BE-23-whatsapp-notifications.md) |
| Mencakup | FR-INV-01, FR-INV-02, FR-INV-03, FR-INV-04 |
| Kontrak halaman | `Inventaris/Index`, `Inventaris/Show`, `Pengurus/Inventaris/*` |
| Dikerjakan oleh | Antigravity |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Peminjaman barang RT tanpa bentrok.

## Baca dulu

- `docs/system-design/workflows.md §6`
- `docs/system-design/data-model.md §9`
- Kriteria penerimaan FR-INV-01, FR-INV-02, FR-INV-03, FR-INV-04 di `docs/prd-backend.md`

## Lingkup

- Data barang, peminjaman dengan cek ketersediaan per rentang tanggal (`FOR UPDATE`), alur status (batal oleh warga selama Diajukan/Disetujui), kondisi pengembalian, notifikasi in-app `LoanDecided`.
- Kontrak `Inventaris/*`, `Pengurus/Inventaris/*`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Dua pengajuan yang melebihi unit tersedia pada tanggal yang sama tidak bisa sama-sama disetujui.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test bentrok, alur, per peran.

## Log kerja

- 2026-12-12 — Membuat migrasi `inventory_items` & `inventory_loans` dengan constraint PostgreSQL (`total_units > 0`, `quantity > 0`, `end_date >= start_date`, status & kondisi).
- 2026-12-12 — Mengimplementasikan `InventoryAvailabilityService`, 8 Action domain `Inventaris` dengan row lock `FOR UPDATE` pada `inventory_items` saat pengajuan, persetujuan, dan pengembalian, `InventoryItemPolicy` & `InventoryLoanPolicy` (404 lintas KK), serta notifikasi in-app `LoanDecided` (tanpa WA).
- 2026-12-12 — Mengimplementasikan controller warga (`/inventaris`, `/peminjaman`) dan pengurus (`/pengurus/inventaris`, `/pengurus/peminjaman/*`), menambahkan menu `'inventaris.kelola'` di `NavigationBuilder` dan badge `counts.peminjaman_menunggu` di `HandleInertiaRequests`, menulis kontrak 3 halaman di `docs/system-design/pages.md` + tipe TS & stub Vue.
- 2026-12-12 — Menulis feature test `tests/Feature/Inventaris/InventoryTest.php` (bentrok, alur penuh, batal warga & pengurus, tolak, isolasi 404 lintas KK, matriks peran, `assertInertia`) dan menjalankan seluruh verifikasi.

## Hasil

- **File penting:**
  - Migrasi: `database/migrations/2026_12_12_000013_create_inventory_tables.php`
  - Domain: `app/Domain/Inventaris/{Enums,Models,Services,Actions}/*`, `app/Domain/Notifikasi/Notifications/LoanDecided.php`
  - Policy & wiring: `app/Policies/InventoryItemPolicy.php`, `app/Policies/InventoryLoanPolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `routes/web.php`
  - Controller & FormRequest: `app/Http/Controllers/{Inventaris,Pengurus}/Inventory*Controller.php`, `app/Http/Requests/{Inventaris,Pengurus}/*Inventory*Request.php`
  - Kontrak & stub FE: `docs/system-design/pages.md`, `resources/js/types/pages/Inventaris.ts`, `resources/js/pages/Inventaris/{Index,Show}.vue`, `resources/js/pages/Pengurus/Inventaris/Index.vue`
  - Test: `tests/Feature/Inventaris/InventoryTest.php`
- **Hasil cek:**
  - `php artisan test` — lulus (215 test, 3689 assertion)
  - `vendor/bin/pint --test` — lulus
  - `vendor/bin/phpstan analyse` — lulus (0 error)
  - `bun run check`, `bun run types:check`, `bun run build` — lulus
- **Asumsi / catatan:**
  - Pengecekan bentrok mengikuti `data-model.md §9` & `FR-INV-03`: `SUM(quantity)` atas pinjaman berstatus `disetujui`/`dipinjam` yang tanggalnya beririsan (`start_date <= end_date_req AND end_date >= start_date_req`) dengan `FOR UPDATE` pada `inventory_items`.
  - Pengembalian mendukung opsi `update_item_condition` (boolean) agar pengurus dapat langsung memperbarui kondisi barang master bila kondisi memburuk.
