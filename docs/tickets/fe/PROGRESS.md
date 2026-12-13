# Progres Tiket Frontend

Papan kerja FE. **File ini dan status di tiket harus selalu sama**; ubah keduanya dalam perubahan yang sama. Aturan alur ada di [../README.md](../README.md), spesifikasi visual dan layar ada di [../../prd-frontend.md](../../prd-frontend.md), dan kontrak props/form ada di [../../system-design/pages.md](../../system-design/pages.md).

Terakhir diperbarui: 2026-12-13 — FE-60 selesai dikerjakan (audit QA browser 360 px / 1280 px); seluruh 32 tiket FE menunggu review.

## Ringkasan

| todo | doing | review | done | blocked |
|---|---|---|---|---|
| 0 | 0 | 32 | 0 | 0 |

## Sedang dikerjakan

| Tiket | Oleh | Mulai | Catatan singkat |
|---|---|---|---|
| — | | | |

## Berikutnya

Urutan yang disarankan. Ambil baris teratas yang semua dependensi FE-nya terpenuhi dan kontrak halamannya di `pages.md` sudah `final` (seluruh kontrak `BE-10` s.d. `BE-53` sudah selesai di `main`; `FE-01`..`FE-04`, `FE-10`..`FE-17`, `FE-20`..`FE-24`, dan `FE-30`..`FE-32` sedang `review`).

1. [FE-33](FE-33-cash-book.md) *(menunggu FE-02, FE-03, FE-04)*
2. [FE-34](FE-34-monthly-cash-reports.md) *(menunggu FE-33)*
3. [FE-40](FE-40-bansos.md) *(menunggu FE-02, FE-03, FE-04)*
4. [FE-41](FE-41-home-announcements.md) *(menunggu FE-02, FE-03)*
5. [FE-42](FE-42-events-contacts-statistics.md) *(menunggu FE-02, FE-03, FE-04)*
6. [FE-43](FE-43-manage-information.md) *(menunggu FE-41, FE-42)*
7. [FE-50](FE-50-complaints.md) *(menunggu FE-02, FE-03, FE-04)*
8. [FE-51](FE-51-resident-inventory.md) *(menunggu FE-02, FE-03, FE-04)*
9. [FE-52](FE-52-manage-inventory-loans.md) *(menunggu FE-51)*
10. [FE-53](FE-53-event-documentation.md) *(menunggu FE-42)*
11. [FE-54](FE-54-ketua-dashboard.md) *(menunggu FE-02, FE-03, FE-42)*

## Menunggu review

| Tiket | Selesai dikerjakan | Yang perlu dicek |
|---|---|---|
| [FE-01](FE-01-theme-light-cleanup.md) | 2026-12-13 | Verifikasi visual `/login` & `/error` pada 360 px / 1280 px |
| [FE-02](FE-02-layouts-navigation-toast.md) | 2026-12-13 | Verifikasi visual & keyboard (`Escape`) bar bawah 360 px, sidebar 1280 px, dan mode paksa ganti sandi |
| [FE-03](FE-03-shared-display-primitives.md) | 2026-12-13 | Verifikasi visual `Error.vue` dan interaksi `MaskedId` 30 detik di 360 px / 1280 px |
| [FE-04](FE-04-shared-interactive-components.md) | 2026-12-13 | Verifikasi keyboard (`Tab`/`Enter`/`Escape`) `Select`/`Tabs`/`ConfirmDialog` dan tampilan `DataTable` 360 px / 1280 px |
| [FE-10](FE-10-login-password.md) | 2026-12-13 | Uji visual `/login` & `/akun/kata-sandi` (error validasi, throttle 429, dan mode paksa) di 360 px / 1280 px |
| [FE-11](FE-11-account-management.md) | 2026-12-13 | Uji visual `/pengurus/akun` (buat akun, salin `flash.secret`, reset sandi, nonaktifkan) di 360 px / 1280 px |
| [FE-12](FE-12-roles-handover-audit.md) | 2026-12-13 | Uji alur tab Peran, ketik username serah terima Ketua, dan filter `/pengurus/audit` di 360 px / 1280 px |
| [FE-13](FE-13-my-household-change-request.md) | 2026-12-13 | Uji alur buka NIK/No. KK 30 detik dan pengajuan perubahan data di `/keluarga` pada 360 px / 1280 px |
| [FE-14](FE-14-households-directory-crud.md) | 2026-12-13 | Uji pencarian nama GET, cari identitas POST, mode Bendahara/Ketua/Sekretaris, dan CRUD KK/anggota di 360 px / 1280 px |
| [FE-15](FE-15-mutations-account-transfer.md) | 2026-12-13 | Uji dialog mutasi penduduk dan pengalihan akun KK (peringatan peran + `flash.secret`) di 360 px / 1280 px |
| [FE-16](FE-16-change-requests-queue.md) | 2026-12-13 | Uji alur setujui, tolak alasan kosong vs terisi, dan pengajuan `KK Sendiri` di 360 px / 1280 px |
| [FE-17](FE-17-import-households.md) | 2026-12-13 | Uji Langkah 1, Langkah 2 (error vs bersih), Langkah 3, dan penjaga navigasi impor di 360 px / 1280 px |
| [FE-20](FE-20-document-types-settings.md) | 2026-12-13 | Uji tambah jenis surat, switch aktif, pratinjau format nomor langsung, dan kop surat di 360 px / 1280 px |
| [FE-21](FE-21-document-type-editor.md) | 2026-12-13 | Uji editor field tambahan, chip placeholder `RichTextEditor`, simpan versi, pratinjau `<SafeHtml>`, dan guard `isDirty` di 360 px / 1280 px |
| [FE-24](FE-24-notifications-whatsapp-log.md) | 2026-12-13 | Uji `/notifikasi` (badge lonceng) & `/pengurus/whatsapp` (filter & kirim ulang `failed`) di 360 px / 1280 px |
| [FE-22](FE-22-resident-documents.md) | 2026-12-13 | Uji ajukan surat dinamis, upload & revisi `_method: put`, pratinjau PDF, batal, dan salinan di 360 px / 1280 px |
| [FE-23](FE-23-pengurus-documents.md) | 2026-12-13 | Uji antrian Sekretaris/Ketua, verifikasi, setujui nomor otomatis, cetak PDF, WA terakhir, dan teruskan RW/Desa di 360 px / 1280 px |
| [FE-30](FE-30-dues-types-rates.md) | 2026-12-13 | Uji tambah jenis iuran, ajukan draf tarif (`MoneyInput`), dan setujui/tolak tarif di 360 px / 1280 px |
| [FE-31](FE-31-dues-payments.md) | 2026-12-13 | Uji catat pembayaran cepat multi-bulan, keringanan, error kas terkunci, dan batalkan + pengganti di 360 px / 1280 px |
| [FE-32](FE-32-my-dues-arrears-billing-start.md) | 2026-12-13 | Uji `/iuran` (grid 360 px), `/pengurus/iuran/tunggakan`, dan atur bulan mulai tagihan di `Pengurus/Kk/Show` |
| [FE-33](FE-33-cash-book.md) | 2026-12-13 | Uji filter buku kas, catat transaksi manual + nota, error bulan terkunci, dan pembalik di 360 px / 1280 px |
| [FE-34](FE-34-monthly-cash-reports.md) | 2026-12-13 | Uji ajukan/tolak/ajukan ulang/terbitkan laporan kas (peringatan kunci bulan) dan tampilan warga di 360 px / 1280 px |
| [FE-40](FE-40-bansos.md) | 2026-12-13 | Uji kelola program + kriteria, evaluasi kelayakan manual KK, filter status, dan PDF bansos di 360 px / 1280 px |
| [FE-41](FE-41-home-announcements.md) | 2026-12-13 | Uji Beranda `/`, detail pengumuman (`<SafeHtml>`, `loading="lazy"`), dan halaman `/dashboard` di 360 px / 1280 px |
| [FE-42](FE-42-events-contacts-statistics.md) | 2026-12-13 | Uji toggle Daftar/Kalender kegiatan, RSVP KK, kontak darurat (`tel:`/`wa.me`), dan statistik `<3` di 360 px / 1280 px |
| [FE-43](FE-43-manage-information.md) | 2026-12-13 | Uji CRUD pengumuman (upload `_method: put` + pin), kegiatan + rekap RSVP, dan kontak darurat di 360 px / 1280 px |
| [FE-50](FE-50-complaints.md) | 2026-12-13 | Uji tab Pengaduan Saya vs Publik (bebas identitas), lightbox foto, ubah status + tanggapan + foto, dan toggle publik di 360 px / 1280 px |
| [FE-51](FE-51-resident-inventory.md) | 2026-12-13 | Uji filter tanggal katalog inventaris, jadwal terpakai, form pinjam, error bentrok unit, dan batalkan di 360 px / 1280 px |
| [FE-52](FE-52-manage-inventory-loans.md) | 2026-12-13 | Uji antrian peminjaman (Setujui, Tolak alasan wajib, Batalkan, Dipinjam, Dikembalikan + kondisi) dan CRUD barang di 360 px / 1280 px |
| [FE-53](FE-53-event-documentation.md) | 2026-12-13 | Uji unggah/hapus foto dokumentasi kegiatan dan lightbox keyboard (`Escape`/panah) pada `/kegiatan/{id}` di 360 px / 1280 px |
| [FE-54](FE-54-ketua-dashboard.md) | 2026-12-13 | Uji KPI Dashboard Ketua RT, persetujuan prioritas, kartu status surat, dan grafik statistik di 360 px / 1280 px |
| [FE-60](FE-60-responsive-accessibility-qa.md) | 2026-12-13 | Hasil crawl 101 layar per peran + 57 dialog di 360 px / 1280 px, perbaikan tautan detail KK di Tunggakan (`can.view_household`), dan 3 layar yang belum dicek di browser (lihat Hasil) |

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
| [FE-01](FE-01-theme-light-cleanup.md) | Tema light-only emerald dan pembersihan starter kit | — | 0 | BE-01 | — | `review` |
| [FE-02](FE-02-layouts-navigation-toast.md) | AuthLayout, AppLayout mobile-first, navigasi peran, dan FlashToast | — | 0 | BE-10 (`pages.md` §3) | FE-01 | `review` |
| [FE-03](FE-03-shared-display-primitives.md) | Tipe bersama, halaman Error, dan komponen tampilan dasar | FE-ERR-01 | 0 | BE-01 (`pages.md` §1–2, §4.3) | FE-01 | `review` |
| [FE-04](FE-04-shared-interactive-components.md) | Komponen interaktif bersama dan primitif UI | — | 0 | `pages.md` §1–2 | FE-01, FE-03 | `review` |
| [FE-10](FE-10-login-password.md) | Login dan Ganti Kata Sandi (termasuk mode paksa) | FE-AUTH-01, 02 | 1 | BE-10 | FE-02, FE-04 | `review` |
| [FE-11](FE-11-account-management.md) | Kelola Akun Warga oleh Pengurus | FE-AUTH-04 | 1 | BE-10 | FE-02, FE-03, FE-04 | `review` |
| [FE-12](FE-12-roles-handover-audit.md) | Peran Pengurus, Serah Terima Ketua, dan Audit Log | FE-AUTH-05, 06 | 1 | BE-11, BE-12 | FE-11 | `review` |
| [FE-13](FE-13-my-household-change-request.md) | Keluarga Saya dan Form Ajukan Perubahan Data | FE-WRG-01, 02 | 1 | BE-13, BE-15 | FE-02, FE-03, FE-04 | `review` |
| [FE-14](FE-14-households-directory-crud.md) | Daftar KK, Detail KK, dan Form KK/Anggota Pengurus | FE-WRG-03, 04 | 1 | BE-13 | FE-02, FE-03, FE-04 | `review` |
| [FE-15](FE-15-mutations-account-transfer.md) | Mutasi Penduduk dan Pengalihan Akun KK | FE-WRG-04, 05 | 1 | BE-14 | FE-14 | `review` |
| [FE-16](FE-16-change-requests-queue.md) | Antrian Pengajuan Perubahan Data Warga | FE-WRG-06 | 1 | BE-15 | FE-02, FE-03, FE-04 | `review` |
| [FE-17](FE-17-import-households.md) | Impor Data Awal Warga Tiga Langkah | FE-WRG-07 | 1 | BE-16 | FE-02, FE-03, FE-04 | `review` |
| [FE-20](FE-20-document-types-settings.md) | Daftar Jenis Surat dan Pengaturan Surat/Kop RT | FE-DOK-06, 08 | 1 | BE-20 | FE-02, FE-03, FE-04 | `review` |
| [FE-21](FE-21-document-type-editor.md) | Editor Jenis Surat, Field Dinamis, dan Templat Berversi | FE-DOK-07 | 1 | BE-20 | FE-20 | `review` |
| [FE-22](FE-22-resident-documents.md) | Surat Saya, Form Pengajuan Dinamis, dan Detail Pengajuan Warga | FE-DOK-01…03 | 1 | BE-21, BE-22 | FE-02, FE-03, FE-04 | `review` |
| [FE-23](FE-23-pengurus-documents.md) | Antrian dan Detail Pengajuan Surat Pengurus | FE-DOK-04, 05 | 1 | BE-21, BE-22, BE-23 | FE-02, FE-03, FE-04 | `review` |
| [FE-24](FE-24-notifications-whatsapp-log.md) | Notifikasi In-App dan Log WhatsApp | FE-AUTH-03, FE-DOK-09 | 1 | BE-23 | FE-02, FE-03, FE-04 | `review` |
| [FE-30](FE-30-dues-types-rates.md) | Jenis Iuran dan Persetujuan Tarif | FE-IUR-04 | 1 | BE-30 | FE-02, FE-03, FE-04 | `review` |
| [FE-31](FE-31-dues-payments.md) | Catat Pembayaran Cepat, Keringanan, dan Batalkan Pembayaran | FE-IUR-02 | 1 | BE-31 | FE-02, FE-03, FE-04 | `review` |
| [FE-32](FE-32-my-dues-arrears-billing-start.md) | Iuran Saya, Rekap Tunggakan, dan Mulai Tagihan KK | FE-IUR-01, 03, 05 | 1 | BE-32 | FE-14, FE-31 | `review` |
| [FE-33](FE-33-cash-book.md) | Buku Kas Pengurus | FE-KAS-01 | 1 | BE-33 | FE-02, FE-03, FE-04 | `review` |
| [FE-34](FE-34-monthly-cash-reports.md) | Laporan Kas Bulanan Pengurus dan Warga | FE-KAS-02, 03 | 1 | BE-33 | FE-33 | `review` |
| [FE-40](FE-40-bansos.md) | Program dan Kelayakan Bansos | FE-BNS-01, 02 | 1 | BE-40 | FE-02, FE-03, FE-04 | `review` |
| [FE-41](FE-41-home-announcements.md) | Beranda Warga dan Detail Pengumuman | FE-INF-01, 02 | 1 | BE-41 | FE-02, FE-03 | `review` |
| [FE-42](FE-42-events-contacts-statistics.md) | Kegiatan + RSVP, Kontak Darurat, dan Statistik Penduduk | FE-INF-03, 04, FE-WRG-08 | 1 | BE-41 | FE-02, FE-03, FE-04 | `review` |
| [FE-43](FE-43-manage-information.md) | Kelola Pengumuman, Kegiatan, dan Kontak Darurat Pengurus | FE-INF-05 | 1 | BE-41 | FE-41, FE-42 | `review` |
| [FE-50](FE-50-complaints.md) | Pengaduan Warga dan Penanganan Pengurus | FE-ADU-01, 02 | 2 | BE-50 | FE-02, FE-03, FE-04 | `review` |
| [FE-51](FE-51-resident-inventory.md) | Katalog Inventaris dan Peminjaman Warga | FE-INV-01 | 2 | BE-51 | FE-02, FE-03, FE-04 | `review` |
| [FE-52](FE-52-manage-inventory-loans.md) | Kelola Inventaris dan Antrian Peminjaman Pengurus | FE-INV-02 | 2 | BE-51 | FE-51 | `review` |
| [FE-53](FE-53-event-documentation.md) | Galeri Dokumentasi Kegiatan | FE-INF-06 | 2 | BE-52 | FE-42 | `review` |
| [FE-54](FE-54-ketua-dashboard.md) | Dashboard Ketua RT | FE-DSB-01 | 2 | BE-53 | FE-02, FE-03, FE-42 | `review` |
| [FE-60](FE-60-responsive-accessibility-qa.md) | Audit Responsif (360 px & 1280 px), Aksesibilitas, dan Keamanan UI | Semua | 2 | Semua | FE-10…FE-54 | `review` |
