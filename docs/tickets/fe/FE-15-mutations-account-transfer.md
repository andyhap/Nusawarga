# FE-15 — Mutasi Penduduk dan Pengalihan Akun KK

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-14](FE-14-households-directory-crud.md), [BE-14](../be/BE-14-population-events.md) |
| Mencakup | FE-WRG-04 (bagian mutasi), FE-WRG-05, FR-WRG-06, FR-AUTH-12 |
| Kontrak halaman | `Pengurus/Kk/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE-14/15 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Melengkapi halaman detail KK pengurus dengan riwayat peristiwa mutasi, dialog pencatatan mutasi bertahap, serta dialog pengalihan akun KK saat kepala keluarga berganti.

## Baca dulu

- `docs/prd-frontend.md` §8.2 (`FE-WRG-04`, `FE-WRG-05`)
- `docs/system-design/authentication.md` §6 (pengalihan akun KK)
- `docs/system-design/data-model.md` §3 (`population_events`)
- `docs/system-design/pages.md` (§4.2c `Pengurus/Kk/Show` — status `final` dari `BE-14`)
- `resources/js/pages/Pengurus/Kk/Show.vue` (versi fungsional awal dari `BE-14`)

## Lingkup

- **Riwayat & Dialog Mutasi di `Pengurus/Kk/Show.vue` (`FE-WRG-04`):**
  - Bagian riwayat mutasi KK (`lahir`, `meninggal`, `pindah_masuk`, `pindah_keluar`, `pindah_kk`, `ganti_kepala`) menampilkan tanggal peristiwa, anggota terkait, jenis peristiwa, dan catatan.
  - Dialog bertahap **Catat Mutasi** (`POST /pengurus/anggota/{anggota}/mutasi` atau alur sesuai kontrak `BE-14`, muncul hanya bila `can.*` mengizinkan): menyesuaikan field berdasarkan jenis mutasi (mis. KK tujuan/KK baru untuk `pindah_kk`, tanggal kejadian, catatan) dan memakai konfirmasi jelas karena anggota yang `pindah`/`meninggal` statusnya berubah tanpa dihapus.
- **Dialog Pengalihan Akun KK (`FE-WRG-05`, `POST /pengurus/kk/{kk}/alihkan-akun`):**
  - Pilih alasan pergantian kepala lama (`meninggal` / `pindah`) + tanggal peristiwa, pilih anggota aktif sebagai Kepala Keluarga baru, perbarui nomor WhatsApp KK, dan opsional ubah `username`.
  - Tampilkan kotak peringatan jelas bila akun saat ini memegang peran pengurus (peran pengurus akan ikut dicabut; bila akun adalah Ketua aktif, tampilkan pesan blokir dari props/server).
  - Setelah berhasil, tampilkan sandi sementara baru dari `flash.secret` di dialog sekali-tampil dengan tombol salin.

## Di luar lingkup

- Antrian perubahan data mandiri warga (`FE-16`).

## Kriteria selesai

- [x] Setiap jenis mutasi merender field yang sesuai dengan kontrak `BE-14` dan memperbarui status anggota serta riwayat mutasi setelah sukses.
- [x] Pengalihan akun menampilkan peringatan dampak peran pengurus dan menampilkan sandi sementara baru sekali setelah commit.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(cek lint, typecheck, build, dan 243 Pest tests lulus; uji visual interaktif browser 360 px & 1280 px belum dijalankan)*

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-14` lulus.
- Uji dialog mutasi dan dialog pengalihan akun KK pada layar 360 px dan 1280 px.

## Log kerja

- 2026-12-13: Melengkapi `resources/js/pages/Pengurus/Kk/Show.vue` untuk alur mutasi penduduk (`StoreHouseholdMutationRequest` untuk `lahir`/`pindah_masuk`, `StoreResidentMutationRequest` untuk `meninggal`/`pindah_keluar`/`pindah_kk`/`ganti_kepala` dengan field dinamis, catatan kepala keluarga, dan peringatan arsip penduduk) serta dialog pengalihan akun KK (`TransferHouseholdAccountRequest`) dengan peringatan pencabutan peran pengurus, reset sesi/sandi sementara, dan `<SecretRevealDialog />` untuk menampilkan `flash.secret` satu kali. Menambahkan tampilan `ID KK` ringkas + tombol salin ID KK serta kartu riwayat mutasi `population_events` dengan fallback `'Sistem'`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File berubah:
  - `resources/js/pages/Pengurus/Kk/Show.vue`
- Pemeriksaan yang sudah dijalankan:
  - `bun run check`, `bun run types:check` (`vue-tsc --noEmit`), `bun run build` (`vp build` 3.53s): lulus.
  - `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` (0 error), dan `php artisan test` (243 tests, 243 passed, 4087 assertions): lulus.
- Sisa verifikasi:
  - Uji manual interaktif browser untuk dialog mutasi dan pengalihan akun KK pada layar 360 px dan 1280 px.
