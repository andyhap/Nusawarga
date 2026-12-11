# Progres Tiket Frontend

Papan kerja FE. **File ini dan status di tiket harus selalu sama**; ubah keduanya dalam perubahan yang sama. Aturan alur ada di [../README.md](../README.md), spesifikasi visual dan layar ada di [../../prd-frontend.md](../../prd-frontend.md), dan kontrak props/form ada di [../../system-design/pages.md](../../system-design/pages.md).

Terakhir diperbarui: 2026-12-12 — Pembuatan awal 32 tiket FE hasil penyelarasan PRD dan keputusan visual light-only (`#F1F5F9` / `#FFFFFF` / `#047857`).

## Ringkasan

| todo | doing | review | done | blocked |
|---|---|---|---|---|
| 32 | 0 | 0 | 0 | 0 |

## Sedang dikerjakan

| Tiket | Oleh | Mulai | Catatan singkat |
|---|---|---|---|
| — | | | |

## Berikutnya

Urutan yang disarankan. Ambil baris teratas yang semua dependensi FE-nya `done` dan kontrak halamannya di `pages.md` sudah minimal `draf` (kontrak `BE-10` s.d. `BE-15` sudah `final` di `main`, dan `BE-16` sedang `review`, sehingga `FE-01`..`FE-04` dan `FE-10`..`FE-16` siap dikerjakan berurutan).

1. [FE-01](FE-01-theme-light-cleanup.md) — Tema light-only emerald dan pembersihan starter kit
2. [FE-03](FE-03-shared-display-primitives.md) *(menunggu FE-01)*
3. [FE-02](FE-02-layouts-navigation-toast.md) *(menunggu FE-01)*
4. [FE-04](FE-04-shared-interactive-components.md) *(menunggu FE-01, FE-03)*
5. [FE-10](FE-10-login-password.md) *(menunggu FE-02, FE-04)*
6. [FE-11](FE-11-account-management.md) *(menunggu FE-02, FE-03, FE-04)*
7. [FE-12](FE-12-roles-handover-audit.md) *(menunggu FE-11)*
8. [FE-13](FE-13-my-household-change-request.md) *(menunggu FE-02, FE-03, FE-04)*
9. [FE-14](FE-14-households-directory-crud.md) *(menunggu FE-02, FE-03, FE-04)*
10. [FE-15](FE-15-mutations-account-transfer.md) *(menunggu FE-14)*
11. [FE-16](FE-16-change-requests-queue.md) *(menunggu FE-02, FE-03, FE-04)*

## Menunggu review

| Tiket | Selesai dikerjakan | Yang perlu dicek |
|---|---|---|
| — | | |

## Selesai

| Tiket | Selesai | Ringkasan hasil |
|---|---|---|
| — | | |

## Blocked

| Tiket | Alasan | Dibuka oleh |
|---|---|---|
| — | | |

## Perbaikan dari tiket yang sudah selesai

Temuan setelah sebuah tiket `done`: bug tampilan, celah aksesibilitas, ketidaksesuaian kontrak, atau hasil review. Perbaikan kecil dikerjakan langsung dari tabel ini; perbaikan besar dijadikan tiket sendiri (`FIX-FE-xx-<slug>.md` di folder ini) dan ditautkan.

| ID | Dari tiket | Masalah | Prioritas | Status | Tiket/commit |
|---|---|---|---|---|---|
| — | | | | | |

Prioritas: `tinggi` (keamanan/privasi, alur utama macet, atau memblokir tiket lain) · `sedang` · `rendah`.

## Semua tiket

| Tiket | Judul | Layar | It. | Kontrak BE | Bergantung FE | Status |
|---|---|---|---|---|---|---|
| [FE-01](FE-01-theme-light-cleanup.md) | Tema light-only emerald dan pembersihan starter kit | — | 0 | BE-01 | — | `todo` |
| [FE-02](FE-02-layouts-navigation-toast.md) | AuthLayout, AppLayout mobile-first, navigasi peran, dan FlashToast | — | 0 | BE-10 (`pages.md` §3) | FE-01 | `todo` |
| [FE-03](FE-03-shared-display-primitives.md) | Tipe bersama, halaman Error, dan komponen tampilan dasar | FE-ERR-01 | 0 | BE-01 (`pages.md` §1–2, §4.3) | FE-01 | `todo` |
| [FE-04](FE-04-shared-interactive-components.md) | Komponen interaktif bersama dan primitif UI | — | 0 | `pages.md` §1–2 | FE-01, FE-03 | `todo` |
| [FE-10](FE-10-login-password.md) | Login dan Ganti Kata Sandi (termasuk mode paksa) | FE-AUTH-01, 02 | 1 | BE-10 | FE-02, FE-04 | `todo` |
| [FE-11](FE-11-account-management.md) | Kelola Akun Warga oleh Pengurus | FE-AUTH-04 | 1 | BE-10 | FE-02, FE-03, FE-04 | `todo` |
| [FE-12](FE-12-roles-handover-audit.md) | Peran Pengurus, Serah Terima Ketua, dan Audit Log | FE-AUTH-05, 06 | 1 | BE-11, BE-12 | FE-11 | `todo` |
| [FE-13](FE-13-my-household-change-request.md) | Keluarga Saya dan Form Ajukan Perubahan Data | FE-WRG-01, 02 | 1 | BE-13, BE-15 | FE-02, FE-03, FE-04 | `todo` |
| [FE-14](FE-14-households-directory-crud.md) | Daftar KK, Detail KK, dan Form KK/Anggota Pengurus | FE-WRG-03, 04 | 1 | BE-13 | FE-02, FE-03, FE-04 | `todo` |
| [FE-15](FE-15-mutations-account-transfer.md) | Mutasi Penduduk dan Pengalihan Akun KK | FE-WRG-04, 05 | 1 | BE-14 | FE-14 | `todo` |
| [FE-16](FE-16-change-requests-queue.md) | Antrian Pengajuan Perubahan Data Warga | FE-WRG-06 | 1 | BE-15 | FE-02, FE-03, FE-04 | `todo` |
| [FE-17](FE-17-import-households.md) | Impor Data Awal Warga Tiga Langkah | FE-WRG-07 | 1 | BE-16 | FE-02, FE-03, FE-04 | `todo` |
| [FE-20](FE-20-document-types-settings.md) | Daftar Jenis Surat dan Pengaturan Surat/Kop RT | FE-DOK-06, 08 | 1 | BE-20 | FE-02, FE-03, FE-04 | `todo` |
| [FE-21](FE-21-document-type-editor.md) | Editor Jenis Surat, Field Dinamis, dan Templat Berversi | FE-DOK-07 | 1 | BE-20 | FE-20 | `todo` |
| [FE-22](FE-22-resident-documents.md) | Surat Saya, Form Pengajuan Dinamis, dan Detail Pengajuan Warga | FE-DOK-01…03 | 1 | BE-21, BE-22 | FE-02, FE-03, FE-04 | `todo` |
| [FE-23](FE-23-pengurus-documents.md) | Antrian dan Detail Pengajuan Surat Pengurus | FE-DOK-04, 05 | 1 | BE-21, BE-22, BE-23 | FE-02, FE-03, FE-04 | `todo` |
| [FE-24](FE-24-notifications-whatsapp-log.md) | Notifikasi In-App dan Log WhatsApp | FE-AUTH-03, FE-DOK-09 | 1 | BE-23 | FE-02, FE-03, FE-04 | `todo` |
| [FE-30](FE-30-dues-types-rates.md) | Jenis Iuran dan Persetujuan Tarif | FE-IUR-04 | 1 | BE-30 | FE-02, FE-03, FE-04 | `todo` |
| [FE-31](FE-31-dues-payments.md) | Catat Pembayaran Cepat, Keringanan, dan Batalkan Pembayaran | FE-IUR-02 | 1 | BE-31 | FE-02, FE-03, FE-04 | `todo` |
| [FE-32](FE-32-my-dues-arrears-billing-start.md) | Iuran Saya, Rekap Tunggakan, dan Mulai Tagihan KK | FE-IUR-01, 03, 05 | 1 | BE-32 | FE-14, FE-31 | `todo` |
| [FE-33](FE-33-cash-book.md) | Buku Kas Pengurus | FE-KAS-01 | 1 | BE-33 | FE-02, FE-03, FE-04 | `todo` |
| [FE-34](FE-34-monthly-cash-reports.md) | Laporan Kas Bulanan Pengurus dan Warga | FE-KAS-02, 03 | 1 | BE-33 | FE-33 | `todo` |
| [FE-40](FE-40-bansos.md) | Program dan Kelayakan Bansos | FE-BNS-01, 02 | 1 | BE-40 | FE-02, FE-03, FE-04 | `todo` |
| [FE-41](FE-41-home-announcements.md) | Beranda Warga dan Detail Pengumuman | FE-INF-01, 02 | 1 | BE-41 | FE-02, FE-03 | `todo` |
| [FE-42](FE-42-events-contacts-statistics.md) | Kegiatan + RSVP, Kontak Darurat, dan Statistik Penduduk | FE-INF-03, 04, FE-WRG-08 | 1 | BE-41 | FE-02, FE-03, FE-04 | `todo` |
| [FE-43](FE-43-manage-information.md) | Kelola Pengumuman, Kegiatan, dan Kontak Darurat Pengurus | FE-INF-05 | 1 | BE-41 | FE-41, FE-42 | `todo` |
| [FE-50](FE-50-complaints.md) | Pengaduan Warga dan Penanganan Pengurus | FE-ADU-01, 02 | 2 | BE-50 | FE-02, FE-03, FE-04 | `todo` |
| [FE-51](FE-51-resident-inventory.md) | Katalog Inventaris dan Peminjaman Warga | FE-INV-01 | 2 | BE-51 | FE-02, FE-03, FE-04 | `todo` |
| [FE-52](FE-52-manage-inventory-loans.md) | Kelola Inventaris dan Antrian Peminjaman Pengurus | FE-INV-02 | 2 | BE-51 | FE-51 | `todo` |
| [FE-53](FE-53-event-documentation.md) | Galeri Dokumentasi Kegiatan | FE-INF-06 | 2 | BE-52 | FE-42 | `todo` |
| [FE-54](FE-54-ketua-dashboard.md) | Dashboard Ketua RT | FE-DSB-01 | 2 | BE-53 | FE-02, FE-03, FE-42 | `todo` |
| [FE-60](FE-60-responsive-accessibility-qa.md) | Audit Responsif (360 px & 1280 px), Aksesibilitas, dan Keamanan UI | Semua | 2 | Semua | FE-10…FE-54 | `todo` |
