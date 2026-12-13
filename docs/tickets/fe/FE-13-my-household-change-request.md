# FE-13 — Keluarga Saya dan Form Ajukan Perubahan Data

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-13](../be/BE-13-households-residents.md), [BE-15](../be/BE-15-change-requests.md) |
| Mencakup | FE-WRG-01, FE-WRG-02, FR-WRG-07, FR-WRG-08 |
| Kontrak halaman | `Keluarga/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE-13 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan warga melihat data KK dan anggota keluarganya sendiri dengan perlindungan masking identitas serta mengajukan perubahan untuk field yang diizinkan.

## Baca dulu

- `docs/prd-frontend.md` §5 (`MaskedId`), §6, §7, §8.2 (`FE-WRG-01`, `FE-WRG-02`), §9 (`NFR-FE-06`)
- `docs/system-design/data-model.md` §3 (allowlist field perubahan warga)
- `docs/system-design/pages.md` (§4.2a `Keluarga/Show` — status `final` dari `BE-13` & `BE-15`)
- `resources/js/pages/Keluarga/Show.vue`, `resources/js/types/pages/Warga.ts` (versi fungsional awal dari `BE-13`/`BE-15`)

## Lingkup

- **`resources/js/pages/Keluarga/Show.vue` (`FE-WRG-01`):**
  - Kartu profil KK: No. KK lewat `MaskedId` (buka-lengkap `POST /keluarga/buka-kk` bila `can.*` aktif), alamat lengkap, status domisili, nomor WhatsApp, dan `StatusBadge` KK.
  - Daftar kartu anggota keluarga: nama, hubungan keluarga, `StatusBadge` anggota, NIK lewat `MaskedId` (`POST /keluarga/anggota/{anggota}/buka-nik`), TTL, agama, pendidikan, pekerjaan, status kawin, golongan darah.
  - Penanda/daftar pengajuan perubahan yang sedang `menunggu` (beserta riwayat singkat keputusan terakhir dan alasan bila `ditolak`).
- **Dialog Form Ajukan Perubahan (`FE-WRG-02`):**
  - Tombol "Ajukan Perubahan" pada level KK (alamat, nomor WA) dan per anggota (pendidikan, pekerjaan, status perkawinan, golongan darah) sesuai daftar allowlist dari props dan `can.*` (nonaktif bila sudah ada pengajuan `menunggu` untuk target tersebut).
  - Menampilkan perbandingan berdampingan **Nilai saat ini** vs **Nilai baru** ditambah kolom catatan opsional (`POST /keluarga/perubahan`), disertai informasi bahwa perubahan NIK/No. KK/nama/tanggal lahir dilakukan langsung melalui Sekretaris RT dengan dokumen fisik.
- Tipe TypeScript halaman di `resources/js/types/pages/Warga.ts`.

## Di luar lingkup

- Kelola KK oleh Sekretaris dan antrian persetujuan perubahan (`FE-14`, `FE-16`).

## Kriteria selesai

- [x] No. KK dan NIK selalu tampil termasking secara bawaan dan kembali tersembunyi 30 detik setelah dibuka.
- [x] Form pengajuan perubahan hanya mengizinkan field allowlist dari props dan menolak pengiriman bila tidak ada nilai yang berubah.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(cek lint, typecheck, build, dan 243 Pest tests lulus; uji visual interaktif browser 360 px & 1280 px belum dijalankan)*

## Test / verifikasi wajib

- Pastikan test `assertInertia` `Keluarga/Show` dari `BE-13`/`BE-15` lulus.
- Uji alur buka NIK 30 detik dan ajukan perubahan data KK/anggota di lebar 360 px dan 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan ulang `resources/js/pages/Keluarga/Show.vue` (`FE-WRG-01`, `FE-WRG-02`) dengan komponen bersama (`MaskedId`, `StatusBadge`, `DateLabel`, `EmptyState`, `FormField`), label baku `@/lib/warga-labels`, serta tema kartu putih bersih `#FFFFFF` (`rounded-2xl border-slate-200`) di atas `#F1F5F9`.
- 2026-12-13 - Menambahkan dialog `<Dialog>` pengajuan perubahan data yang merender field secara dinamis hanya dari `props.allowlist.household` dan `props.allowlist.resident`, menampilkan nilai saat ini berdampingan dengan input nilai baru (`Input`/`Select`), catatan opsional (`Textarea`), info perubahan NIK/No. KK/nama/tanggal lahir lewat Sekretaris RT, deteksi perubahan ternormalisasi (termasuk normalisasi nomor WhatsApp seperti server) yang menonaktifkan kirim saat belum ada perubahan, pengiriman hanya field yang berubah ke `POST /keluarga/perubahan`, serta penanganan error validasi dengan `focusFirstError`.
- 2026-12-13 - Memastikan kepatuhan `types/pages/Warga.ts` terhadap `pages.md` §4.1d dan `HouseholdController` / `DataChangeRequestController` tanpa modifikasi tipe, serta memastikan bebas em dash (U+2014), `v-html`, `localStorage`, `sessionStorage`, dan `console.log`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- Berkas penting:
  - `resources/js/pages/Keluarga/Show.vue`
- Cek yang dijalankan:
  - `bun run check`: lulus (107 berkas terformat, 0 peringatan/galat lint pada 100 berkas).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
  - `bun run build`: lulus (`vp build` 3.53s).
  - `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` (0 error), dan `php artisan test`: lulus (243 tests, 243 passed, 4087 assertions).
  - Audit `U+2014`, `v-html`, `localStorage`, `sessionStorage`, `console.log` pada `resources/js/pages/Keluarga/Show.vue`: 0 temuan.
- Belum dijalankan: verifikasi visual interaktif manual di browser pada lebar 360 px dan 1280 px (termasuk timer buka NIK/No. KK 30 detik dan kirim pengajuan perubahan).
