# BE-13 — Data KK dan anggota

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md) |
| Mencakup | FR-WRG-01, FR-WRG-02, FR-WRG-03, FR-WRG-04, FR-WRG-05, FR-WRG-08, FR-WRG-10 |
| Kontrak halaman | `Keluarga/Show`, `Pengurus/Kk/Index`, `Pengurus/Kk/Show` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Sekretaris mengelola KK dan anggota; warga melihat KK sendiri.

## Baca dulu

- `docs/system-design/data-model.md §3`
- `docs/system-design/authorization.md Basis data warga`
- `docs/system-design/security.md §2`
- Kriteria penerimaan FR-WRG-01, FR-WRG-02, FR-WRG-03, FR-WRG-04, FR-WRG-05, FR-WRG-08, FR-WRG-10 di `docs/prd-backend.md`

## Lingkup

- Migrasi `households`, `residents` (NIK/No. KK lewat cast terenkripsi + blind index unik, partial unique satu kepala keluarga aktif).
- Pembuatan KK sekaligus akun KK (`CreateHouseholdAccount`).
- Pencarian pengurus: nama (pg_trgm) dan alamat lewat GET; NIK/No. KK lengkap lewat `POST /pengurus/kk/cari-identitas` (blind index), sehingga nomor identitas tidak pernah masuk URL atau log akses.
- Route `buka-nik` dengan audit baca sensitif.
- Daftar ringkas untuk Bendahara (nama kepala + alamat saja).
- Kontrak `Keluarga/Show`, `Pengurus/Kk/Index`, `Pengurus/Kk/Show`.

## Di luar lingkup

- Mutasi dan pengalihan akun (BE-14).
- Pengajuan perubahan (BE-15).

## Kriteria selesai

- [x] NIK ganda ditolak di seluruh basis data, termasuk lintas KK.
- [x] Props tidak pernah memuat NIK/No. KK utuh kecuali respons `buka-nik`.
- [x] Warga hanya melihat KK sendiri; KK lain 404.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test CRUD per peran, NIK ganda, satu kepala aktif, masking di props, pencarian blind index lewat POST (GET dengan NIK ditolak/tidak didukung).

## Log kerja

- 2026-12-12 — Sinkronisasi `main` (PR #8 BE-12), buat branch `be-13-households-residents`, tandai BE-12 `done`.
- 2026-12-12 — Membuat migrasi `households` & `residents` (termasuk FK `users.household_id`, CHECK constraints, partial unique satu kepala aktif, index GIN `pg_trgm` untuk nama dan alamat), 9 enum, model `Household` & `Resident`, factory, `User::household()` & `User::displayName()`.
- 2026-12-12 — Membuat Actions (`CreateHouseholdAccount`, `UpdateHousehold`, `CreateResident`, `UpdateResident`, `RevealResidentNik`, `RevealHouseholdKkNumber`), Policies (`HouseholdPolicy`, `ResidentPolicy`), FormRequests, dan Controllers (`Keluarga\HouseholdController`, `Pengurus\HouseholdController`, `Pengurus\ResidentController`).
- 2026-12-12 — Menambahkan route (`whereUlid` untuk `{household}` dan `{resident}`), kontrak `Keluarga/Show`, `Pengurus/Kk/Index`, `Pengurus/Kk/Show` di `docs/system-design/pages.md`, tipe TS `Warga.ts`, halaman Vue, serta feature test Pest.

## Hasil

- **File penting**:
  - Migrasi: `database/migrations/2026_12_12_000001_create_households_and_residents_tables.php`
  - Domain Warga: `app/Domain/Warga/{Enums,Models,Rules,Services,Actions}/*`
  - Policy & Provider: `app/Policies/HouseholdPolicy.php`, `app/Policies/ResidentPolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`, `app/Models/User.php`
  - HTTP: `app/Http/Controllers/Keluarga/HouseholdController.php`, `app/Http/Controllers/Pengurus/HouseholdController.php`, `app/Http/Controllers/Pengurus/ResidentController.php`, `app/Http/Requests/Pengurus/*Household*`, `app/Http/Requests/Pengurus/*Resident*`, `routes/web.php`
  - Kontrak & FE: `docs/system-design/pages.md`, `resources/js/types/pages/Warga.ts`, `resources/js/pages/Keluarga/Show.vue`, `resources/js/pages/Pengurus/Kk/Index.vue`, `resources/js/pages/Pengurus/Kk/Show.vue`
  - Test: `tests/Feature/Warga/HouseholdManagementTest.php`, `tests/Feature/Warga/HouseholdViewingAndSearchTest.php`, pembaruan `tests/Feature/Security/AuthorizationBaseTest.php`, `tests/Feature/Akun/AccountManagementTest.php`, `tests/Feature/Security/AuditLogViewerTest.php`
- **Verifikasi**:
  - `php artisan test`: lulus (103 test, 1107 assertion)
  - `vendor/bin/phpstan analyse`: lulus (0 error)
  - `vendor/bin/pint --test`: lulus
  - `bun run check`: lulus (59 file format, 53 file lint)
  - `bun run types:check` (`vue-tsc --noEmit`): lulus
  - `bun run build`: lulus
- **Asumsi / catatan**:
  - `billing_start_month` default ke tanggal 1 bulan `registered_on` sampai `app_settings.billing_system_start_month` tersedia pada BE-20/BE-32.
  - Rute buka identitas (`buka-nik` dan `buka-kk`) mengembalikan JSON `{ value, expires_in_seconds: 30 }` dengan `Cache-Control: private, no-store` agar tidak pernah masuk props Inertia atau riwayat URL.
  - Uji tampilan manual 360 px / 1280 px di browser belum dilakukan (fokus tiket BE; uji layar penuh di item FE-WRG-01..04).
