# FE-33 — Buku Kas Pengurus

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-33](../be/BE-33-cash-book-reports.md) |
| Mencakup | FE-KAS-01, FR-KAS-01, FR-KAS-02, FR-KAS-03, FR-KAS-05 |
| Kontrak halaman | `Pengurus/Kas/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menampilkan buku kas rinci dengan saldo per pos bagi pengurus (Sekretaris, Bendahara, Ketua) serta form pencatatan pemasukan/pengeluaran manual beserta unggah bukti nota bagi Bendahara.

## Baca dulu

- `docs/prd-frontend.md` §1 #1, §5 (`Money`, `MoneyInput`, `FileUpload`), §6, §8.4 (`FE-KAS-01`)
- `docs/system-design/workflows.md` §4, `docs/system-design/data-model.md` §8 (`cash_entries`)
- `docs/system-design/pages.md` (kontrak `Pengurus/Kas/Index` dari `BE-33`)

## Lingkup

- Buat `resources/js/pages/Pengurus/Kas/Index.vue` (`FE-KAS-01`):
  - Deretan kartu metrik bersih (`#FFFFFF`, angka utama `#047857`): Saldo Total Kas dan rincian Saldo per Pos (Umum & tiap jenis iuran) dari props server, ditambah indikator apabila bulan yang sedang dilihat berstatus **Terkunci**.
  - Filter bulan, pos, arah (`masuk`/`keluar`), dan kategori lewat query string.
  - `DataTable` daftar entri buku kas (append-only, tanpa tombol edit/hapus): tanggal, pos, kategori, keterangan, label sumber (`Iuran`, `Manual`, atau badge `Pembalik`), nominal masuk/keluar (`Money`), saldo berjalan (dari server), dan tautan buka/unduh nota bukti bila ada.
  - Dialog **Catat Pemasukan / Pengeluaran** (`POST /pengurus/kas`, tampil hanya bila `can.create === true`): tanggal, arah (`masuk`/`keluar`), pos (Umum atau pos iuran), kategori sesuai arah, nominal (`MoneyInput`), keterangan, unggah nota bukti opsional (`FileUpload` sesuai `upload_rules`), atau mode entri pembalik bila disediakan kontrak `BE-33`. Menampilkan pesan error server dengan jelas bila tanggal jatuh pada bulan yang sudah terkunci.

## Di luar lingkup

- Pengajuan dan tampilan Laporan Kas Bulanan (`FE-34`).

## Kriteria selesai

- [x] Tidak ada tombol edit atau hapus pada entri kas; saldo total dan saldo per pos hanya merender nilai dari server.
- [x] Form entri kas manual menangani unggah nota dan error bulan terkunci dengan pesan bahasa Indonesia yang jelas.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-33` untuk `Pengurus/Kas/Index` lulus.
- Uji filter buku kas, catat pemasukan/pengeluaran dengan nota, dan tampilan penolakan bulan terkunci di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan `resources/js/pages/Pengurus/Kas/Index.vue` sesuai kontrak `PengurusKasIndexProps`: kartu metrik saldo total, saldo per pos, ringkasan bulan terpilih dengan indikator **Bulan Terkunci**, toolbar filter (bulan, pos dengan sentinel `semua`/`umum`, arah, kategori dengan sentinel `semua`), tabel & kartu mobile append-only (tanpa edit/hapus), tautan nota, serta dialog Catat Transaksi Kas (`forceFormData: true` + `focusFirstError`) untuk mode manual dan entri pembalik.
- 2026-12-14 - Uji E2E di DB dev: entri pembalik dari buku kas gagal HTTP 500 karena `SELECT … FOR UPDATE` butuh hak `UPDATE` yang tidak dimiliki role aplikasi. Diperbaiki di BE (P-04 / PR #39); FE tidak berubah.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File diubah: `resources/js/pages/Pengurus/Kas/Index.vue`.
- Pemeriksaan yang dijalankan:
  - `bun run check` (`vp check`, 108 berkas): lulus (0 warning, 0 error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - `bun run build` (`vp build`): lulus (6,15 detik).
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse`: lulus (0 error).
  - `php artisan test --filter="CashBook|..."`: 45/45 tests (1007 assertions) lulus; suite penuh 242/243 (1 flake pra-ada di `BE-50` `ComplaintTest.php:365`).
  - Audit statis antislop (`—`, `dark:`, `v-html`, `localStorage`, `<AppLayout>`, `<SelectItem value="">`): bersih.
- Sisa verifikasi: uji visual/interaktif langsung di browser pada lebar 360 px dan 1280 px saat `review`.
