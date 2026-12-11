# BE-41 — Pengumuman, kegiatan, kontak darurat, statistik

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-INF-01, FR-INF-02, FR-INF-03, FR-INF-04, FR-INF-05 |
| Kontrak halaman | `Beranda`, `Pengumuman/Show`, `Kegiatan/Index`, `Kegiatan/Show`, `KontakDarurat/Index`, `Statistik/Index`, `Pengurus/Informasi/*` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Informasi untuk semua warga.

## Baca dulu

- `docs/system-design/data-model.md §7`
- `docs/system-design/security.md §4`
- Kriteria penerimaan FR-INF-01, FR-INF-02, FR-INF-03, FR-INF-04, FR-INF-05 di `docs/prd-backend.md`

## Lingkup

- Pengumuman (gambar opsional, sematkan, kedaluwarsa, HTML disanitasi).
- Kegiatan + RSVP per KK dengan jumlah orang, tertutup saat mulai.
- Kontak darurat.
- Statistik agregat dengan sel < 3 disembunyikan.
- Kontrak `Beranda`, `Pengumuman/Show`, `Kegiatan/*`, `KontakDarurat/Index`, `Statistik/Index`, `Pengurus/Informasi/*`.

## Di luar lingkup

- Arsip dokumentasi (BE-52).

## Kriteria selesai

- [x] RSVP setelah kegiatan dimulai ditolak.
- [x] Statistik tidak pernah menampilkan angka 1 atau 2 per sel.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test CRUD per peran, RSVP, sanitasi, suppression statistik.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai mengerjakan BE-41 di branch `be-41-information`. Membaca `data-model.md §7`, `security.md §4`, `authorization.md`, `routes.md`, `prd-backend.md` (FR-INF-01..05), dan `FE-41..43`.
- 2026-12-12 — Mengimplementasikan migrasi `announcements`, `events`, `event_rsvps`, `emergency_contacts`, domain `App\Domain\Informasi` (model, enum, `AnnouncementImageResolver`, `PopulationStatisticsService`, 10 Action transaksional ber-audit log), 3 policy + menu `informasi.kelola`, controller & FormRequest warga/pengurus, kontrak `pages.md` (§4.2q..§4.2y, §5), tipe TS `Informasi.ts`, stub Vue 10 halaman, serta test Pest.

## Hasil

- **File penting:**
  - Migrasi: `database/migrations/2026_12_12_000009_create_information_tables.php`
  - Domain Informasi: `app/Domain/Informasi/Enums/EmergencyContactCategory.php`, `app/Domain/Informasi/Models/{Announcement,Event,EventRsvp,EmergencyContact}.php`, `app/Domain/Informasi/Services/{AnnouncementImageResolver,PopulationStatisticsService}.php`, `app/Domain/Informasi/Actions/{CreateAnnouncement,UpdateAnnouncement,DeleteAnnouncement,CreateEvent,UpdateEvent,DeleteEvent,UpsertEventRsvp,CreateEmergencyContact,UpdateEmergencyContact,DeleteEmergencyContact}.php`
  - Otorisasi & navigasi: `app/Policies/{AnnouncementPolicy,EventPolicy,EmergencyContactPolicy}.php`, `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`
  - HTTP & route: `app/Http/Controllers/Informasi/{HomeController,AnnouncementController,EventController,EventRsvpController,EmergencyContactController,StatisticsController}.php`, `app/Http/Controllers/Pengurus/{AnnouncementController,EventController,EmergencyContactController}.php`, `app/Http/Requests/Informasi/UpsertEventRsvpRequest.php`, `app/Http/Requests/Pengurus/{StoreAnnouncementRequest,UpdateAnnouncementRequest,StoreEventRequest,UpdateEventRequest,StoreEmergencyContactRequest,UpdateEmergencyContactRequest}.php`, `routes/web.php`
  - Kontrak & stub FE: `docs/system-design/pages.md` (§4.2q–§4.2y, §5), `resources/js/types/pages/Informasi.ts`, `resources/js/pages/{Beranda,Pengumuman/Show,Kegiatan/Index,Kegiatan/Show,KontakDarurat/Index,Statistik/Index}.vue`, `resources/js/pages/Pengurus/Informasi/{Pengumuman,Kegiatan,KegiatanKehadiran,KontakDarurat}.vue`
  - Test: `tests/Feature/Informasi/InformationTest.php`, pembaruan `ExampleTest.php`, `AccountManagementTest.php`, `AuditLogViewerTest.php`
- **Verifikasi yang dijalankan:**
  - `php artisan test` → **lulus** (184 test, 2751 assertions; termasuk 8 test baru `InformationTest` dengan 256 assertions, diverifikasi ulang pasca penyesuaian tipe payload controller)
  - `vendor/bin/phpstan analyse` → **lulus** (0 errors)
  - `vendor/bin/pint --test` → **lulus**
  - `bun run check` → **lulus** (85 file terformat, 0 warning/error)
  - `bun run types:check` (`vue-tsc --noEmit`) → **lulus**
  - `bun run build` → **lulus**
- **Asumsi / catatan:**
  - Route `GET /` kini merender `Beranda` (menggantikan redirect ke `/dashboard`); route placeholder `/dashboard` tetap dibiarkan agar tidak memutus test autentikasi/sesi sampai dibersihkan di `FE-41`.
  - Sel statistik bernilai 1 atau 2 disupresi menjadi `count: null, display: '<3', is_suppressed: true`, sedangkan nilai 0 tetap ditampilkan `'0'`.
  - UI lengkap dikerjakan di tiket `FE-41`, `FE-42`, dan `FE-43`; arsip dokumentasi kegiatan (`event_documentations`) berada di lingkup `BE-52`.
