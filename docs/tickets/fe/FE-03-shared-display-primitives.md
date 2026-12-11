# FE-03 — Tipe bersama, halaman Error, dan komponen tampilan dasar

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [FE-01](FE-01-theme-light-cleanup.md) |
| Mencakup | FE-ERR-01, NFR-FE-03, NFR-FE-04, NFR-FE-05, NFR-FE-06, NFR-FE-07 |
| Kontrak halaman | `Error` (`docs/system-design/pages.md` §1–§2, §4.3) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Semua modul dan nilai enum di `prd-frontend.md` §7 terdaftar di `resources/js/lib/status.ts` dan selalu menampilkan teks label (tidak hanya warna).
- [ ] `MaskedId` otomatis menyembunyikan kembali nilai setelah 30 detik dan membersihkan timer saat unmount; tidak pernah menulis nilai ke `localStorage`, `sessionStorage`, atau `console.log`.
- [ ] Tidak ada penggunaan `v-html` di luar `SafeHtml.vue`.
- [ ] `ErrorPageTest` tetap lulus; `bun run check`, `bun run types:check`, dan `bun run build` lulus.

## Test / verifikasi wajib

- Jalankan `php artisan test --filter=ErrorPageTest`.
- Periksa tampilan `Error.vue` di lebar 360 px dan 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
