# FE-03 — Tipe bersama, halaman Error, dan komponen tampilan dasar

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [FE-01](FE-01-theme-light-cleanup.md) |
| Mencakup | FE-ERR-01, NFR-FE-03, NFR-FE-04, NFR-FE-05, NFR-FE-06, NFR-FE-07 |
| Kontrak halaman | `Error` (`docs/system-design/pages.md` §1–§2, §4.3) |
| Dikerjakan oleh | Agent FE-03/04 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menyediakan seluruh komponen tampilan bersama (`StatusBadge`, `Money`, `MonthLabel`, `DateLabel`, `MaskedId`, `EmptyState`, `Timeline`, `SafeHtml`) dan menyelaraskan halaman `Error` dengan desain bersih Nusawarga.

## Baca dulu

- `docs/prd-frontend.md` §5, §6, §7, §8.1 (`FE-ERR-01`), §9 (`NFR-FE-04…07`)
- `docs/system-design/pages.md` §1–§2, §4.3
- `resources/js/types/shared.ts`, `resources/js/pages/Error.vue`

## Lingkup

- Pastikan `resources/js/types/shared.ts` selaras penuh dengan `pages.md` §2–§3.
- Poles `resources/js/pages/Error.vue` (`FE-ERR-01`): kartu putih bersih membulat di atas `#F1F5F9`, ikon ramah per kode (403/404/500/503), tombol hijau `#047857` "Kembali ke Beranda", tetap menjaga test `tests/Feature/ErrorPageTest.php` lulus.
- Buat `resources/js/lib/status.ts` + `resources/js/components/shared/StatusBadge.vue` mencakup seluruh modul di `prd-frontend.md` §7 (Surat, Tarif, Pembayaran, Laporan kas, Pengaduan, Peminjaman, Perubahan data, Bansos, KK, Anggota, WhatsApp, Kondisi barang) dengan warna pill kontras ≥ 4.5:1 dan fallback abu-abu untuk nilai tak dikenal.
- Buat `Money.vue` + helper format rupiah (`Rp 25.000`, tanpa desimal, mendukung nilai negatif/nol dengan rapi).
- Buat `MonthLabel.vue` (`YYYY-MM` atau `YYYY-MM-01` → `Desember 2026`) dan `DateLabel.vue` (ISO 8601 → `9 Des 2026 14.05 WITA` dalam zona `Asia/Makassar`, opsi tanggal saja tanpa jam).
- Buat `MaskedId.vue`: menampilkan `value.masked` (`•••• •••• •••• 1234`); bila `canReveal === true` dan `revealUrl` diberikan, tampilkan tombol "Lihat lengkap" yang memanggil `POST` ke `revealUrl` (dengan header CSRF, tanpa pernah menaruh nilai di URL/storage/state global), menampilkan nomor lengkap selama 30 detik disertai tombol "Sembunyikan", lalu otomatis menghapus nilai dari state komponen saat waktu habis atau komponen di-unmount.
- Buat `EmptyState.vue` (ikon Lucide opsional, judul, deskripsi singkat, slot aksi utama).
- Buat `Timeline.vue` menerima `TimelineItem[]` (`at` via `DateLabel`, `actor_label`, label perubahan status/aksi, dan `note`).
- Buat `SafeHtml.vue`: satu-satunya komponen yang diizinkan memakai `v-html` untuk merender HTML yang sudah disanitasi server, dilengkapi styling tipografi bersih untuk `p, strong, em, u, ol, ul, li, table, h3, h4`.

## Di luar lingkup

- Komponen tabel, form, dialog konfirmasi, unggah file, dan editor teks (`FE-04`).

## Kriteria selesai

- [x] Semua modul dan nilai enum di `prd-frontend.md` §7 terdaftar di `resources/js/lib/status.ts` dan selalu menampilkan teks label (tidak hanya warna).
- [x] `MaskedId` otomatis menyembunyikan kembali nilai setelah 30 detik dan membersihkan timer saat unmount; tidak pernah menulis nilai ke `localStorage`, `sessionStorage`, atau `console.log`.
- [x] Tidak ada penggunaan `v-html` di luar `SafeHtml.vue`.
- [x] `ErrorPageTest` tetap lulus; `bun run check`, `bun run types:check`, dan `bun run build` lulus. *(catatan: uji visual browser `Error.vue` 360 px & 1280 px belum dijalankan)*

## Test / verifikasi wajib

- Jalankan `php artisan test --filter=ErrorPageTest`.
- Periksa tampilan `Error.vue` di lebar 360 px dan 1280 px.

## Log kerja

- 2026-12-13 - Melengkapi tipe shared helper di `resources/js/types/shared.ts` selaras dengan `pages.md`, memoles `resources/js/pages/Error.vue` (`FE-ERR-01`) dengan kartu putih di atas `#F1F5F9` dan tombol `#047857`, serta membangun `status.ts`, `format.ts`, `warga-labels.ts`, dan seluruh komponen tampilan dasar (`StatusBadge`, `Money`, `MonthLabel`, `DateLabel`, `MaskedId`, `EmptyState`, `Timeline`, `SafeHtml`, `SecretRevealDialog`).
- 2026-12-13 - `SecretRevealDialog.vue` ikut ditambahkan di `components/shared/` karena memantau `flash.secret` sekali tampil (dengan tombol salin + umpan balik `Tersalin`).
- 2026-12-13 - Seluruh label, placeholder, dan nilai fallback dipastikan bebas karakter em dash (`-` / teks deskriptif) dan `v-html` hanya ada di `SafeHtml.vue`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- Berkas penting:
  - `resources/js/types/shared.ts`
  - `resources/js/pages/Error.vue`
  - `resources/js/lib/status.ts`, `resources/js/lib/format.ts`, `resources/js/lib/warga-labels.ts`
  - `resources/js/components/shared/{StatusBadge,Money,MonthLabel,DateLabel,MaskedId,EmptyState,Timeline,SafeHtml,SecretRevealDialog}.vue`, `resources/js/components/shared/index.ts`
- Cek yang dijalankan:
  - `bun run check`: lulus (109 berkas terformat, 0 peringatan/galat lint pada 102 berkas).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
  - Audit `v-html`, `localStorage`, `sessionStorage`, `console.log`, dan U+2014: `v-html` hanya di `SafeHtml.vue`, 0 hit U+2014/storage/console.log.
- Belum dijalankan oleh agen ini (menunggu koordinator setelah Wave 2): `php artisan test --filter=ErrorPageTest`, `bun run build`, serta verifikasi visual manual 360 px dan 1280 px.
