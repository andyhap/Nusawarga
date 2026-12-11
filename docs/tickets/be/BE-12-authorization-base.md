# BE-12 — Gate, Policy dasar, dan audit log viewer

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-10](BE-10-auth-accounts.md) |
| Mencakup | FR-SEC-01 |
| Kontrak halaman | `Pengurus/Audit/Index` |
| Dikerjakan oleh | Agent |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Pola otorisasi yang dipakai semua modul, termasuk aturan 404 untuk data KK lain.

## Baca dulu

- `docs/system-design/authorization.md (seluruhnya)`
- Kriteria penerimaan FR-SEC-01 di `docs/prd-backend.md`

## Lingkup

- Helper peran di `User` (`hasRole`, `isPengurus`) dan Gate dasar.
- Pola Policy + scope query per KK yang menghasilkan 404 untuk data KK lain.
- Helper test matriks (dataset Pest per peran) yang dipakai ulang tiket modul.
- Halaman `Pengurus/Audit/Index` untuk Ketua (filter tanggal/modul/pelaku, hanya baca).

## Di luar lingkup

- Policy per modul (dibuat di tiket modul masing-masing).

## Kriteria selesai

- [x] Akses audit log oleh S/B/W ditolak.
- [x] Pencabutan peran berlaku di request berikutnya karena sesi dihapus.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test matriks untuk audit log dan contoh pola 404.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai mengerjakan BE-12 pada branch `be-12-authorization-base` setelah PR #7 (BE-11) di-merge ke `main`.
- 2026-12-12 — Menambahkan `User::belongsToHousehold`, Gate dasar (`pengurus`, `ketua`, `sekretaris`, `bendahara`, `view-audit-logs`, `view-dashboard`, `approve-dues-rate`, `approve-cash-report`, `manage-accounts`, `manage-roles`), `AuditLogPolicy`, kontrak `HouseholdOwned` + `BelongsToHouseholdScope` + `HouseholdOwnedPolicy` (404 lintas KK), `AuditLogController` + `Pengurus/Audit/Index.vue`, helper & dataset matriks peran Pest, serta test fitur lengkap. Semua pemeriksaan lulus.

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
- **File utama:**
  - `app/Models/User.php` (`belongsToHousehold`, implementasi `HouseholdOwned` + `BelongsToHouseholdScope`)
  - `app/Domain/Shared/Authorization/HouseholdOwned.php` & `app/Domain/Shared/Authorization/Concerns/BelongsToHouseholdScope.php`
  - `app/Policies/HouseholdOwnedPolicy.php` (pola `Response::denyAsNotFound()` / 404 lintas KK) & `app/Policies/AuditLogPolicy.php` (hanya baca untuk Ketua)
  - `app/Providers/AppServiceProvider.php` (registrasi `AuditLogPolicy` dan Gate dasar)
  - `app/Domain/Akun/Services/NavigationBuilder.php` (menambahkan item menu `audit` untuk Ketua)
  - `app/Http/Controllers/Pengurus/AuditLogController.php` & `routes/web.php` (`GET /pengurus/audit`, middleware `can:view-audit-logs`)
  - `resources/js/types/pages/Audit.ts` & `resources/js/pages/Pengurus/Audit/Index.vue`
  - `docs/system-design/pages.md` (kontrak §4.1c `Pengurus/Audit/Index`, status `final`)
  - `tests/Pest.php`, `tests/Datasets/Roles.php`, `tests/Feature/Security/AuthorizationBaseTest.php`, `tests/Feature/Security/AuditLogViewerTest.php`
- **Verifikasi dijalankan:**
  - `vendor/bin/phpstan analyse` — lulus (0 error)
  - `vendor/bin/pint --test` — lulus
  - `bun run types:check` (`vue-tsc --noEmit`) — lulus
  - `bun run check` — lulus (55 file terformat, 0 warning/error)
  - `bun run build` — lulus (`built in 2.45s`)
  - `php artisan test` — lulus (91 test, 825 assertion)
- **Asumsi / catatan:**
  - `Pengurus/Audit/Index` hanya untuk baca (read-only); filter mendukung `date_from`, `date_to` (zona `Asia/Makassar`), `module` (prefix sebelum `.` pada `action`), `actor` (`actor_label` / `username`), serta paginasi `per_page` (default 20, maks. 100).
  - Belum ada pengujian visual langsung di browser karena fokus tiket BE; layout 360 px (kartu) dan 1280 px (tabel) sudah disiapkan secara responsif di Vue.
