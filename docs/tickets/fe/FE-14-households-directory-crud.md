# FE-14 — Daftar KK, Detail KK, dan Form KK/Anggota Pengurus

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-13](../be/BE-13-households-residents.md) |
| Mencakup | FE-WRG-03, FE-WRG-04 (bagian profil & CRUD), FR-WRG-01, FR-WRG-02, FR-WRG-03, FR-WRG-04, FR-WRG-05, FR-WRG-10 |
| Kontrak halaman | `Pengurus/Kk/Index`, `Pengurus/Kk/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE-14/15 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menyediakan direktori KK pengurus dengan pencarian aman (nama/alamat lewat GET, NIK/No. KK lengkap lewat POST) serta halaman detail dan form tambah/ubah KK beserta anggota keluarga.

## Baca dulu

- `docs/prd-frontend.md` §5, §8.2 (`FE-WRG-03`, `FE-WRG-04`), §9 (`NFR-FE-06`)
- `docs/system-design/routes.md` §Warga
- `docs/system-design/pages.md` (§4.2b `Pengurus/Kk/Index` & §4.2c `Pengurus/Kk/Show` — status `final` dari `BE-13`)
- `resources/js/pages/Pengurus/Kk/Index.vue`, `resources/js/pages/Pengurus/Kk/Show.vue`, `resources/js/types/pages/Warga.ts` (versi fungsional awal dari `BE-13`)

## Lingkup

- **`resources/js/pages/Pengurus/Kk/Index.vue` (`FE-WRG-03`):**
  - `DataTable` daftar KK dengan pencarian nama/alamat dan filter status/domisili lewat query string GET.
  - Panel/dialog terpisah **Cari NIK / No. KK Lengkap** (hanya muncul bila `can.search_identity === true`) yang mengirim `POST /pengurus/kk/cari-identitas` lewat body request — **tidak pernah** menaruh digit NIK/No. KK di URL query.
  - Mode tampilan ringkas otomatis saat props hanya memuat data ringkas Bendahara (nama kepala keluarga + alamat, tanpa tombol detail sensitif).
  - Dialog/halaman tambah KK baru sekaligus akun KK (`POST /pengurus/kk`, menampilkan `flash.secret` sandi sementara sekali bila akun baru dibuat) sesuai `can.create`.
- **`resources/js/pages/Pengurus/Kk/Show.vue` (`FE-WRG-04` bagian data & CRUD):**
  - Kartu informasi KK (`MaskedId` No. KK dengan `POST /pengurus/kk/{kk}/buka-kk`, alamat, domisili, nomor WA, status, akun terkait), tombol Ubah KK (`can.update`).
  - Daftar anggota keluarga (`MaskedId` NIK dengan `POST /pengurus/anggota/{anggota}/buka-nik`, hubungan, status, data biodata lengkap) beserta dialog Tambah Anggota dan Ubah Anggota (`can.*`), tanpa field unggah scan KTP/KK (`FR-WRG-10`).
  - Siapkan slot/bagian untuk riwayat & aksi mutasi (`FE-15`) serta bagian Mulai Tagihan Iuran (`FE-32`).

## Di luar lingkup

- Dialog mutasi penduduk dan pengalihan akun KK (`FE-15`).
- Pengaturan bulan mulai tagihan KK (`FE-32`).

## Kriteria selesai

- [x] Pencarian NIK/No. KK lengkap selalu menggunakan body `POST` dan tidak pernah muncul di address bar browser maupun `localStorage`.
- [x] Tampilan untuk Bendahara hanya merender kolom ringkas sesuai props, Ketua hanya melihat (`can.*`), dan Sekretaris dapat menambah/mengubah KK & anggota.
- [x] Tidak ada input unggah scan KTP/KK di form mana pun.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(cek lint, typecheck, build, dan 243 Pest tests lulus; uji visual interaktif browser 360 px & 1280 px belum dijalankan)*

## Test / verifikasi wajib

- Pastikan test `assertInertia` `BE-13` lulus.
- Uji pencarian nama (GET), pencarian NIK lengkap (POST), buka NIK lengkap, serta tambah/ubah KK dan anggota di 360 px & 1280 px.

## Log kerja

- 2026-12-13: Membangun ulang `resources/js/pages/Pengurus/Kk/Index.vue` dan bagian data/CRUD `resources/js/pages/Pengurus/Kk/Show.vue` menggunakan komponen bersama (`DataTable`, `FormField`, `MaskedId`, `StatusBadge`, `DateLabel`, `MonthLabel`, `Money`, `EmptyState`, `SecretRevealDialog`, `Select`, `Dialog`) serta `focusFirstError`. Memastikan pencarian identitas 16 digit lewat `POST /pengurus/kk/cari-identitas`, mode ringkas Bendahara mengikuti `compact_mode`, seluruh field `StoreHouseholdRequest`/`UpdateHouseholdRequest`/`StoreResidentRequest`/`UpdateResidentRequest` tersedia tanpa input unggah scan KTP/KK, dan slot `FE-32` (`billing-start-control`) disiapkan pada `Show.vue`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File berubah:
  - `resources/js/pages/Pengurus/Kk/Index.vue`
  - `resources/js/pages/Pengurus/Kk/Show.vue`
- Pemeriksaan yang sudah dijalankan:
  - `bun run check`, `bun run types:check` (`vue-tsc --noEmit`), `bun run build` (`vp build` 3.53s): lulus.
  - `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` (0 error), dan `php artisan test` (243 tests, 243 passed, 4087 assertions): lulus.
- Sisa verifikasi:
  - Uji manual interaktif browser pada lebar 360 px dan 1280 px (pencarian nama GET, pencarian NIK/No. KK POST, buka NIK/KK lengkap, serta tambah/ubah KK & anggota).
