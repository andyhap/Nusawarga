# BE-14 — Mutasi penduduk dan pengalihan akun KK

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-WRG-06, FR-AUTH-12 |
| Kontrak halaman | `Pengurus/Kk/Show` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Mencatat kelahiran, kematian, pindah, dan perpindahan KK tanpa menghapus data.

## Baca dulu

- `docs/system-design/data-model.md population_events`
- `docs/system-design/authentication.md §6`
- Kriteria penerimaan FR-WRG-06, FR-AUTH-12 di `docs/prd-backend.md`

## Lingkup

- Tabel `population_events` dan Action per jenis mutasi (transaksi + audit).
- Action `TransferHouseholdAccount` sesuai authentication.md §6, termasuk pencabutan peran pengurus dan blokir bila kepala lama adalah Ketua.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Anggota tidak pernah dihapus; status berubah ke `pindah`/`meninggal`.
- [x] Setelah pengalihan, sandi lama tidak berlaku dan sesi lama dicabut.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test setiap jenis mutasi, pengalihan normal, pengalihan saat kepala lama pengurus, dan blokir Ketua.

## Log kerja

- 2026-12-12 — Sinkronisasi `main` (PR #9 BE-13), buat branch `be-14-population-events`, tandai BE-13 `done`.
- 2026-12-12 — Membuat migrasi `population_events`, enum `PopulationEventType`, model `PopulationEvent`, dan relasi pada `Household` & `Resident`.
- 2026-12-12 — Membuat Action mutasi (`RecordBirth`, `RecordMoveIn`, `RecordResidentDeath`, `RecordMoveOut`, `RecordHouseholdTransfer`, `ChangeHeadOfFamily`) dan `TransferHouseholdAccount` (termasuk pencabutan peran pengurus selain Ketua dan blokir bila akun memegang peran Ketua).
- 2026-12-12 — Menambahkan route mutasi & `alihkan-akun`, `PopulationEventController`, FormRequests, memperbarui kontrak `Pengurus/Kk/Show` di `docs/system-design/pages.md`, tipe `Warga.ts`, halaman `Pengurus/Kk/Show.vue`, serta feature test Pest.

## Hasil

- **File penting**:
  - Migrasi: `database/migrations/2026_12_12_000002_create_population_events_table.php`
  - Domain Warga: `app/Domain/Warga/Enums/PopulationEventType.php`, `app/Domain/Warga/Models/PopulationEvent.php`, `app/Domain/Warga/Actions/{RecordBirth,RecordMoveIn,RecordResidentDeath,RecordMoveOut,RecordHouseholdTransfer,ChangeHeadOfFamily,TransferHouseholdAccount,TransferredHouseholdAccount}.php`, `app/Domain/Warga/Services/HouseholdPresenter.php`
  - Policy & HTTP: `app/Policies/HouseholdPolicy.php`, `app/Policies/ResidentPolicy.php`, `app/Http/Controllers/Pengurus/PopulationEventController.php`, `app/Http/Controllers/Pengurus/HouseholdController.php`, `app/Http/Requests/Pengurus/{StoreHouseholdMutationRequest,StoreResidentMutationRequest,TransferHouseholdAccountRequest}.php`, `routes/web.php`
  - Kontrak & FE: `docs/system-design/pages.md`, `resources/js/types/pages/Warga.ts`, `resources/js/pages/Pengurus/Kk/Show.vue`
  - Test: `tests/Feature/Warga/PopulationEventAndTransferTest.php`
- **Verifikasi**:
  - `php artisan test`: lulus (110 test, 1203 assertion)
  - `vendor/bin/phpstan analyse`: lulus (0 error)
  - `vendor/bin/pint --test`: lulus
  - `bun run check`: lulus (59 file format, 53 file lint)
  - `bun run types:check` (`vue-tsc --noEmit`): lulus
  - `bun run build`: lulus
- **Asumsi / catatan**:
  - Mutasi penambahan anggota baru (`lahir`, `pindah_masuk`) menggunakan `POST /pengurus/kk/{household}/mutasi`, sedangkan mutasi pada anggota yang sudah ada (`meninggal`, `pindah_keluar`, `pindah_kk`, `ganti_kepala`) menggunakan `POST /pengurus/anggota/{resident}/mutasi`.
  - Kepala keluarga aktif pada KK aktif yang masih memiliki anggota aktif lain tidak dapat dimutasi langsung ke `meninggal`/`pindah_keluar`/`pindah_kk` tanpa melalui `POST /pengurus/kk/{household}/alihkan-akun` agar invarian satu kepala keluarga aktif tetap terjaga.
