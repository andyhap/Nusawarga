# Backlog Frontend

Daftar tugas FE berurutan. Ambil item teratas yang statusnya `todo` dan kontraknya di `system-design/pages.md` sudah minimal `draf`. FE **tidak perlu menunggu kode BE selesai**: selama kontrak sudah ada, halaman bisa dibangun dengan props contoh, lalu disambungkan saat BE selesai.

Status: `todo` · `doing` · `done` · `blocked`. Layar dan isinya dijelaskan di `prd-frontend.md` §8. Kolom "Kontrak dari" merujuk ke tiket di `tickets/be/`.

## Iterasi 0 — Fondasi

| ID | Tugas | Layar | Kontrak dari | Status |
|---|---|---|---|---|
| FE-01 | Rapikan starter kit: hapus halaman registrasi/welcome yang tidak dipakai, locale `id`, nama aplikasi | — | BE-01 | todo |
| FE-02 | Layout `GuestLayout` + `AppLayout` (bar bawah di HP, sidebar di laptop), menu dari `nav.items`, badge dari `counts`, `FlashToast` | — | Shared props (`pages.md` §3) | todo |
| FE-03 | Komponen bersama: `StatusBadge` + `lib/status.ts`, `MaskedId`, `Money`, `MonthLabel`/`DateLabel`, `DataTable`, `FormField`, `ConfirmDialog`, `FileUpload`, `EmptyState`, `Timeline`, `SafeHtml` | — | `pages.md` §1–2 | todo |
| FE-04 | Tipe bersama `resources/js/types/shared.ts` dan halaman error | FE-ERR-01 | `pages.md` §2 | todo |

## Iterasi 1 — Minggu 5–9

| ID | Tugas | Layar | Kontrak dari | Status |
|---|---|---|---|---|
| FE-10 | Login dan ganti kata sandi (termasuk mode paksa) | FE-AUTH-01, 02 | BE-10 | todo |
| FE-11 | Akun warga, peran, serah terima Ketua, audit log | FE-AUTH-04…06 | BE-10, BE-11, BE-12 | todo |
| FE-12 | Keluarga Saya + ajukan perubahan | FE-WRG-01, 02 | BE-13, BE-15 | todo |
| FE-13 | Daftar dan detail KK, form KK/anggota, mutasi, pengalihan akun | FE-WRG-03…05 | BE-13, BE-14 | todo |
| FE-14 | Antrian pengajuan perubahan | FE-WRG-06 | BE-15 | todo |
| FE-15 | Impor data tiga langkah | FE-WRG-07 | BE-16 | todo |
| FE-20 | Jenis surat, editor field/templat/lampiran, format nomor | FE-DOK-06…08 | BE-20 | todo |
| FE-21 | Surat Saya, form pengajuan dinamis, detail pengajuan warga | FE-DOK-01…03 | BE-21, BE-22 | todo |
| FE-22 | Antrian dan detail pengajuan pengurus, cetak, pratinjau | FE-DOK-04, 05 | BE-21, BE-22 | todo |
| FE-23 | Notifikasi in-app dan log WhatsApp | FE-AUTH-03, FE-DOK-09 | BE-23 | todo |
| FE-30 | Jenis iuran dan tarif | FE-IUR-04 | BE-30 | todo |
| FE-31 | Catat pembayaran (alur cepat HP), keringanan, batalkan + pengganti | FE-IUR-02 | BE-31 | todo |
| FE-32 | Iuran Saya, rekap tunggakan, mulai tagihan KK | FE-IUR-01, 03, 05 | BE-32 | todo |
| FE-33 | Buku kas, laporan bulanan pengurus, laporan kas warga | FE-KAS-01…03 | BE-33 | todo |
| FE-40 | Bansos: program dan kelayakan | FE-BNS-01, 02 | BE-40 | todo |
| FE-41 | Beranda, pengumuman, kegiatan + RSVP, kontak darurat, statistik, kelola informasi | FE-INF-01…05, FE-WRG-08 | BE-41 | todo |

## Iterasi 2 — Minggu 10–12

| ID | Tugas | Layar | Kontrak dari | Status |
|---|---|---|---|---|
| FE-50 | Pengaduan warga dan pengurus | FE-ADU-01, 02 | BE-50 | todo |
| FE-51 | Inventaris dan peminjaman | FE-INV-01, 02 | BE-51 | todo |
| FE-52 | Galeri dokumentasi kegiatan | FE-INF-06 | BE-52 | todo |
| FE-53 | Dashboard Ketua | FE-DSB-01 | BE-53 | todo |
| FE-60 | Uji manual menyeluruh di 360 px dan 1280 px, perbaikan aksesibilitas | Semua | — | todo |
