# FE-40 — Program dan Kelayakan Bansos

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-40](../be/BE-40-bansos.md) |
| Mencakup | FE-BNS-01, FE-BNS-02, FR-BNS-01, FR-BNS-02, FR-BNS-03, FR-BNS-04, FR-BNS-05 |
| Kontrak halaman | `Pengurus/Bansos/Program`, `Pengurus/Bansos/Kelayakan` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan Sekretaris dan Ketua mengelola program bansos beserta kriterianya, mendata status kelayakan KK secara manual tanpa skor otomatis, serta mengunduh laporan PDF.

## Baca dulu

- `docs/prd-frontend.md` §7 (status Bansos), §8.5 (`FE-BNS-01`, `FE-BNS-02`)
- `docs/system-design/data-model.md` §6, `docs/system-design/authorization.md` §2 (Bansos: hanya S & K)
- `docs/system-design/pages.md` (kontrak `Pengurus/Bansos/Program` & `Pengurus/Bansos/Kelayakan` dari `BE-40`)

## Lingkup

- **`resources/js/pages/Pengurus/Bansos/Program.vue` (`FE-BNS-01`):**
  - Daftar program bansos (nama, deskripsi, jumlah kriteria, ringkasan jumlah KK per status, aktif/nonaktif) dengan tautan ke halaman Kelayakan per Program.
  - Dialog/form tambah dan ubah program bansos beserta pengelolaan daftar kriteria (`bansos_criteria`: tambah, ubah label, urutkan, aktif/nonaktif).
- **`resources/js/pages/Pengurus/Bansos/Kelayakan.vue` (`FE-BNS-02`):**
  - Filter status (`semua`, `diusulkan`, `layak`, `tidak_layak`, `penerima`) dan pencarian KK.
  - `DataTable` daftar KK dalam program tersebut lengkap dengan `StatusBadge`, ringkasan kriteria terpenuhi (mis. `3/4 kriteria`, tanpa skor atau penentuan otomatis), catatan, serta tombol tambah/ubah evaluasi KK (dialog berisi pilihan status manual, checklist kriteria, dan catatan).
  - Tombol **Unduh Laporan PDF** (`GET /pengurus/bansos/laporan?...` sesuai filter aktif).
- Tipe TypeScript halaman di `resources/js/types/pages/Bansos.ts`.

## Di luar lingkup

- Tampilan bansos untuk warga (warga dan Bendahara tidak memiliki akses ke modul bansos sama sekali sesuai `FR-BNS-03`).

## Kriteria selesai

- [x] Tidak ada perhitungan skor kelayakan otomatis di UI; status ditetapkan manual oleh Sekretaris/Ketua bersama checklist kriteria.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-40` lulus.
- Uji kelola program & kriteria, penilaian checklist KK, filter status, dan tombol unduh PDF di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan `resources/js/pages/Pengurus/Bansos/Program.vue` (`FE-BNS-01`) dan `resources/js/pages/Pengurus/Bansos/Kelayakan.vue` (`FE-BNS-02`) sesuai kontrak `PengurusBansosProgramProps` / `PengurusBansosKelayakanProps`, FormRequest backend, dan aturan layout Inertia tanpa pembungkus `<AppLayout>` di halaman.
- 2026-12-13 - Memastikan status kelayakan dipilih manual lewat dropdown tanpa perhitungan skor/status otomatis di klien, kriteria lama tetap mempertahankan `public_id` saat edit (hanya baris baru yang dapat dihapus), target sentuh minimal `min-h-11`, tanpa `dark:`, tanpa `v-html`, dan tanpa em dash.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File penting:
  - `resources/js/pages/Pengurus/Bansos/Program.vue` - Daftar program bansos (header dengan Unduh Laporan PDF & Tambah Program Bansos, `EmptyState`, kartu program berisi status Aktif/Nonaktif, jumlah kriteria aktif, `DateLabel`, 5 metrik status KK, daftar ringkas kriteria, tautan ke Kelayakan, serta dialog tambah/ubah program + kriteria dinamis dengan `Switch` aktif, tombol Naik/Turun, hapus baris baru, error per baris `criteria.<idx>.label`, dan `focusFirstError`).
  - `resources/js/pages/Pengurus/Bansos/Kelayakan.vue` - Detail kelayakan per program (tautan kembali ke daftar program, header program, 4 kartu ringkasan status, tombol Catat / Evaluasi KK dan Unduh Laporan PDF mengikuti `report_url`, `DataTable` dengan filter status + pencarian `q`, tautan `head_name` ke `/pengurus/kk/{id}`, `StatusBadge`, ringkasan `met_criteria_count/total_active_criteria` + checklist kriteria, `DateLabel`, `#mobile-card`, serta dialog Catat / Ubah Evaluasi KK dengan filter ketik daftar KK, penanda `has_record`, pilihan status manual, checklist kriteria aktif, catatan opsional, dan `focusFirstError`).
- Cek dijalankan:
  - `bun run check` (`vp check`, 108 berkas) - lulus (0 warning/error lint).
  - `bun run types:check` (`vue-tsc --noEmit`) - lulus (kode keluar 0).
  - `bun run build` (`vp build`) - lulus (6,15 detik).
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse` - lulus (0 error).
  - `php artisan test --filter="...Bansos..."` - 45/45 Batch 3 tests (1007 assertions) lulus.
  - Audit statis antislop - bersih.
- Sisa pekerjaan:
  - Verifikasi visual browser langsung pada lebar 360 px dan 1280 px saat `review`.
