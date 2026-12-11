# FE-40 — Program dan Kelayakan Bansos

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-40](../be/BE-40-bansos.md) |
| Mencakup | FE-BNS-01, FE-BNS-02, FR-BNS-01, FR-BNS-02, FR-BNS-03, FR-BNS-04, FR-BNS-05 |
| Kontrak halaman | `Pengurus/Bansos/Program`, `Pengurus/Bansos/Kelayakan` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Tidak ada perhitungan skor kelayakan otomatis di UI; status ditetapkan manual oleh Sekretaris/Ketua bersama checklist kriteria.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-40` lulus.
- Uji kelola program & kriteria, penilaian checklist KK, filter status, dan tombol unduh PDF di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
