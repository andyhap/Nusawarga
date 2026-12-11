# BE-15 — Pengajuan perubahan data oleh warga

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-WRG-07 |
| Kontrak halaman | `Keluarga/Show`, `Pengurus/Perubahan/Index` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Warga mengusulkan perubahan field tertentu, Sekretaris memutuskan.

## Baca dulu

- `docs/system-design/data-model.md data_change_requests`
- `docs/system-design/workflows.md §7`
- `docs/system-design/authorization.md §3.1`
- Kriteria penerimaan FR-WRG-07 di `docs/prd-backend.md`

## Lingkup

- Allowlist field: alamat, nomor WA, pendidikan, pekerjaan, status perkawinan, golongan darah.
- Satu pengajuan `menunggu` per anggota.
- Pengurus tidak memutuskan pengajuan KK sendiri (authorization.md §3.1).
- Kontrak bagian pengajuan di `Keluarga/Show` dan `Pengurus/Perubahan/Index`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Field di luar allowlist ditolak server walau dikirim.
- [x] Persetujuan menerapkan perubahan dalam transaksi yang sama dan tercatat di audit.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test allowlist, duplikat menunggu, keputusan KK sendiri, per peran.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai pengerjaan BE-15 di branch `be-15-change-requests` setelah PR #10 (BE-14) di-merge ke `main`.
- 2026-12-12 — Selesai implementasi migrasi `data_change_requests` (beserta CHECK constraint & partial unique index per anggota dan per KK), `DataChangeFieldAllowlist`, `SubmitDataChangeRequest`, `DecideDataChangeRequest`, `DataChangeRequestPolicy`, route & controller `/keluarga/perubahan` dan `/pengurus/perubahan`, kontrak `pages.md` (`Keluarga/Show` & `Pengurus/Perubahan/Index`), halaman Vue, serta feature test Pest.

## Hasil

### File penting
- Migrasi: `database/migrations/2026_12_12_000003_create_data_change_requests_table.php`
- Domain Warga: `app/Domain/Warga/Enums/DataChangeRequestStatus.php`, `app/Domain/Warga/Models/DataChangeRequest.php`, `app/Domain/Warga/Services/DataChangeFieldAllowlist.php`, `app/Domain/Warga/Services/DataChangeRequestPresenter.php`, `app/Domain/Warga/Actions/SubmitDataChangeRequest.php`, `app/Domain/Warga/Actions/DecideDataChangeRequest.php`
- Otorisasi & navigasi: `app/Policies/DataChangeRequestPolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`, `app/Http/Middleware/HandleInertiaRequests.php` (`counts.perubahan_menunggu`)
- HTTP & Route: `routes/web.php`, `app/Http/Controllers/Keluarga/HouseholdController.php`, `app/Http/Controllers/Keluarga/DataChangeRequestController.php`, `app/Http/Controllers/Pengurus/DataChangeRequestController.php`, `app/Http/Requests/Keluarga/StoreDataChangeRequestRequest.php`, `app/Http/Requests/Pengurus/DecideDataChangeRequestRequest.php`
- Frontend & kontrak: `docs/system-design/pages.md`, `resources/js/types/pages/Warga.ts`, `resources/js/pages/Keluarga/Show.vue`, `resources/js/pages/Pengurus/Perubahan/Index.vue`
- Test: `tests/Feature/Warga/DataChangeRequestTest.php`, `tests/Feature/Akun/AccountManagementTest.php`

### Verifikasi
- `vendor/bin/pint --test` — lulus.
- `vendor/bin/phpstan analyse` — lulus (0 error).
- `bun run check` — lulus (60 file terformat, 0 warning/error lint).
- `bun run types:check` (`vue-tsc --noEmit`) — lulus.
- `bun run build` — lulus.
- `php artisan test` — lulus (129 test, 1386 assertion).

### Asumsi & catatan
- Pengajuan perubahan level KK (`address`, `whatsapp_number`, dengan `resident_id = null`) juga dibatasi maksimal satu pengajuan `menunggu` per KK melalui validasi Action dan partial unique index PostgreSQL, selaras dengan pembatasan per anggota.
- Pengajuan yang tidak mengubah nilai apa pun dibanding data saat ini ditolak dengan 422.
