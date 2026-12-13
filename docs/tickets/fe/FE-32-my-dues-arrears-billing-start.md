# FE-32 — Iuran Saya, Rekap Tunggakan, dan Mulai Tagihan KK

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-14](FE-14-households-directory-crud.md), [FE-31](FE-31-dues-payments.md), [BE-32](../be/BE-32-arrears.md) |
| Mencakup | FE-IUR-01, FE-IUR-03, FE-IUR-05, FR-IUR-08, FR-IUR-09, FR-IUR-10 |
| Kontrak halaman | `Iuran/Index`, `Pengurus/Iuran/Tunggakan`, `Pengurus/Kk/Show` bagian iuran (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menampilkan status iuran transparan bagi warga untuk KK-nya sendiri, menyediakan rekap tunggakan bagi Bendahara dan Ketua, serta menyediakan pengaturan bulan mulai tagihan per KK.

## Baca dulu

- `docs/prd-frontend.md` §1 #1 (FE tidak menghitung tunggakan sendiri), §7, §8.4 (`FE-IUR-01`, `FE-IUR-03`, `FE-IUR-05`)
- `docs/system-design/workflows.md` §3
- `docs/system-design/pages.md` (kontrak `Iuran/Index`, `Pengurus/Iuran/Tunggakan`, & pembaruan `Pengurus/Kk/Show` dari `BE-32`)

## Lingkup

- **`resources/js/pages/Iuran/Index.vue` (`FE-IUR-01`):**
  - Kartu ringkasan total tunggakan KK sendiri (dari props server; tampil hijau `#047857` "Tidak ada tunggakan" bila `0`).
  - Kartu per jenis iuran menampilkan tarif berlaku (`Money`), pemilih tahun bila relevan di kontrak, serta kisi 12 bulan dengan `StatusBadge` / penanda jelas (`Lunas`, `Keringanan`, `Belum`) tanpa pernah menghitung nominal tunggakan di browser.
- **`resources/js/pages/Pengurus/Iuran/Tunggakan.vue` (`FE-IUR-03`):**
  - Kartu metrik ringkasan total tunggakan & jumlah KK menunggak (dari server).
  - `DataTable` rekap KK × jenis iuran (jumlah bulan menunggak, nominal `Money`, filter jenis/status tunggakan, penanda khusus pada pembayaran KK Bendahara sendiri, dan pintasan menuju Catat Pembayaran bila `can.*` mengizinkan).
- **Bagian Mulai Tagihan KK (`FE-IUR-05`):**
  - Tambahkan kartu/bagian **Pengaturan Mulai Tagihan Iuran** pada `Pengurus/Kk/Show.vue` (atau panel khusus Bendahara sesuai kontrak `BE-32`) untuk melihat dan mengubah `billing_start_month` (`PUT /pengurus/kk/{kk}/mulai-tagihan`) bila `can.update_billing_start === true`.

## Di luar lingkup

- Buku kas dan laporan bulanan (`FE-33`, `FE-34`).

## Kriteria selesai

- [x] Seluruh angka tunggakan dan status per bulan diambil murni dari props server tanpa logika hitung ulang di TypeScript.
- [x] Kisi bulan pada `/iuran` terbaca rapi dalam 3–4 kolom di layar 360 px tanpa scroll horizontal.
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-32` lulus.
- Uji tampilan `/iuran` (KK lunas vs menunggak), `/pengurus/iuran/tunggakan`, dan ubah bulan mulai tagihan di 360 px & 1280 px.

## Log kerja

- 2026-12-13 — Mengimplementasikan `resources/js/pages/Iuran/Index.vue` (`IuranIndexProps`), `resources/js/pages/Pengurus/Iuran/Tunggakan.vue` (`PengurusIuranTunggakanProps`), serta mengganti placeholder slot `billing-start-control` di `resources/js/pages/Pengurus/Kk/Show.vue` dengan kontrol dan dialog `PUT /pengurus/kk/{household}/mulai-tagihan` dan menghapus komentar banner dekoratif `// -----`.
- 2026-12-14 - Uji E2E: bulan sebelum tarif pertama berlaku tampil "Belum" di `/iuran` karena BE mengirim `belum`. Diperbaiki di BE (P-05 / PR #40) menjadi `tidak_ditagih`; FE sudah menampilkan "Tidak Ditagih" tanpa perubahan.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File diubah:
  - `resources/js/pages/Iuran/Index.vue`
  - `resources/js/pages/Pengurus/Iuran/Tunggakan.vue`
  - `resources/js/pages/Pengurus/Kk/Show.vue`
- Verifikasi dijalankan dan lulus:
  - `bun run check` (107 berkas): lulus.
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - `bun run build` (`vp build`): lulus (4,39 detik).
  - `php artisan test`: lulus (243/243 tests, 4087 assertions, termasuk test BE-32).
  - Pemindaian antislop (`—`, `dark:`, `v-html`, `localStorage`, `console.log`, komentar dekoratif `// -----`): bersih.
- Sisa verifikasi: uji visual browser di lebar 360 px & 1280 px saat review. Status dipindah ke `review`.
