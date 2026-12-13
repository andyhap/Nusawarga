# FE-31 — Catat Pembayaran Cepat, Keringanan, dan Batalkan Pembayaran

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-31](../be/BE-31-dues-payments.md) |
| Mencakup | FE-IUR-02, FR-IUR-03, FR-IUR-04, FR-IUR-05, FR-IUR-06, FR-IUR-07 |
| Kontrak halaman | `Pengurus/Iuran/Pembayaran` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menyediakan alur pencatatan pembayaran iuran dan keringanan yang cepat di HP untuk Bendahara, serta riwayat pembayaran dengan aksi Batalkan (void) dan catat pengganti.

## Baca dulu

- `docs/prd-frontend.md` §1 #1 (server memutuskan angka bisnis), §6 (pakai istilah "Batalkan", bukan "Void"), §7, §8.4 (`FE-IUR-02`)
- `docs/system-design/workflows.md` §3
- `docs/system-design/pages.md` (kontrak `Pengurus/Iuran/Pembayaran` dari `BE-31`)

## Lingkup

- Buat `resources/js/pages/Pengurus/Iuran/Pembayaran.vue` (`FE-IUR-02`):
  - **Alur Cepat Pencatatan (muncul bila `can.record === true`):**
    1. Cari/pilih KK aktif.
    2. Pilih jenis iuran → tampilkan kisi bulan (mulai `billing_start_month` hingga bulan bayar di muka yang dikirim server). Bulan yang sudah `lunas` atau `keringanan` ditampilkan dengan statusnya dan **tidak bisa dicentang**.
    3. Tampilkan tarif per bulan yang dikirim props server per sel bulan (tanpa menghitung aturan tarif sendiri di klien) serta mode **Pembayaran Normal** (`tunai`/`transfer`, tanggal bayar `paid_on`, keterangan opsional) atau **Keringanan** (`Rp 0`, keterangan wajib).
    4. Konfirmasi & simpan ke `POST /pengurus/iuran/pembayaran` (tampilkan pesan jelas dari server bila bulan `paid_on` sudah terkunci oleh laporan kas).
  - **Riwayat Pembayaran:**
    - `DataTable` daftar transaksi pembayaran/keringanan dengan filter KK, jenis, bulan, dan status (`aktif`/`dibatalkan`), menampilkan penanda bila Bendahara mencatat untuk KK-nya sendiri.
    - Tombol **Batalkan** (`POST /pengurus/iuran/pembayaran/{id}/batal`, mengikuti `payment.can.void`) melalui `ConfirmDialog` dengan alasan wajib, memberi tahu bahwa entri kas pembalik bertanggal hari ini akan dibuat otomatis, serta opsi lanjut mencatat entri pengganti.

## Di luar lingkup

- Halaman Iuran Saya warga dan Rekap Tunggakan (`FE-32`).

## Kriteria selesai

- [x] Kisi pemilihan bulan sangat mudah disentuh di layar HP 360 px (target sentuh ≥ 44 px) tanpa scroll horizontal.
- [x] Bulan yang sudah aktif (`bayar`/`keringanan`) terkunci dari pemilihan ulang; mode Keringanan mewajibkan catatan; aksi Batalkan mewajibkan alasan di dialog konfirmasi.
- [x] UI memakai istilah baku ("Batalkan", "Keringanan", "Lunas") sesuai `prd-frontend.md` §6.
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-31` lulus.
- Uji pencatatan multi-bulan, keringanan, error bulan terkunci, dan pembatalan pembayaran di 360 px & 1280 px.

## Log kerja

- 2026-12-13 — Mengimplementasikan `resources/js/pages/Pengurus/Iuran/Pembayaran.vue` sesuai kontrak `PengurusIuranPembayaranProps`: alur cepat pencatatan KK + jenis iuran + kisi bulan (`cell.selectable`, `cell.rate_amount` dari server, target sentuh `min-h-11`), mode Pembayaran Normal (`tunai`/`transfer`) dan Keringanan (`Rp 0`, catatan wajib, payload `method: 'tunai'`), alert error tanggal bulan terkunci (`errors.paid_on`), serta riwayat `DataTable` dengan filter KK/jenis/bulan/status, penanda `KK Sendiri`, detail pembatalan, dan dialog Batalkan pembayaran (audit-safe + entri kas pembalik + switch opsional pencatatan pengganti).
- 2026-12-14 - Uji E2E 360 px: pemicu "Pilih KK Aktif" dan filter "Kartu Keluarga" melebar keluar kartu saat nilai terpilih panjang. Diperbaiki di `SelectTrigger.vue` (`min-w-0`), PF-01 / PR #43. Alur catat pembayaran 2 bulan, dialog konfirmasi, dan penolakan tanggal di bulan terkunci lulus.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File diubah: `resources/js/pages/Pengurus/Iuran/Pembayaran.vue`.
- Verifikasi dijalankan dan lulus:
  - `bun run check` (107 berkas): lulus.
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - `bun run build` (`vp build`): lulus (4,39 detik).
  - `php artisan test`: lulus (243/243 tests, 4087 assertions, termasuk test BE-31).
  - Pemindaian antislop (`—`, `dark:`, `v-html`, `localStorage`, `console.log`, komentar dekoratif, istilah "Void"/"Hapus" pada UI): bersih.
- Sisa verifikasi: uji visual/interaktif browser di lebar 360 px & 1280 px saat review.
- Catatan: Dialog Batalkan memakai `<Dialog>` (selaras gaya `ConfirmDialog`) agar dapat menampung switch dan field opsional "Catat pembayaran pengganti sekaligus" sambil tetap mewajibkan `void_reason`. Status dipindah ke `review`.
