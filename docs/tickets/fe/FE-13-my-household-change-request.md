# FE-13 — Keluarga Saya dan Form Ajukan Perubahan Data

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-13](../be/BE-13-households-residents.md), [BE-15](../be/BE-15-change-requests.md) |
| Mencakup | FE-WRG-01, FE-WRG-02, FR-WRG-07, FR-WRG-08 |
| Kontrak halaman | `Keluarga/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] No. KK dan NIK selalu tampil termasking secara bawaan dan kembali tersembunyi 30 detik setelah dibuka.
- [ ] Form pengajuan perubahan hanya mengizinkan field allowlist dari props dan menolak pengiriman bila tidak ada nilai yang berubah.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` `Keluarga/Show` dari `BE-13`/`BE-15` lulus.
- Uji alur buka NIK 30 detik dan ajukan perubahan data KK/anggota di lebar 360 px dan 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
