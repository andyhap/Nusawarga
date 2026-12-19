# Progres Tiket Backend

Papan kerja BE. **File ini dan status di tiket harus selalu sama**; ubah keduanya dalam perubahan yang sama. Aturan alur ada di [../README.md](../README.md).

Terakhir diperbarui: 2026-12-19 — P-10 (label atribut & pesan validasi bahasa Indonesia) siap `review`.

## Ringkasan

| todo | doing | review | done | blocked |
|---|---|---|---|---|
| 0 | 0 | 2 | 27 | 0 |

## Sedang dikerjakan

| Tiket | Oleh | Mulai | Catatan singkat |
|---|---|---|---|
| — | | | |

## Berikutnya

Urutan yang disarankan. Ambil baris teratas yang semua dependensinya `done`.

— (semua tiket BE non-blocked sudah diambil)

## Menunggu review

| Tiket | Selesai dikerjakan | Yang perlu dicek |
|---|---|---|
| [BE-60](BE-60-deploy-vps.md) | 2026-12-12 | Fase repo lengkap (Docker Compose + Podman Quadlet + GHCR + proxy/HTTPS + runbook + test); eksekusi live di VPS & uji rollback menyusul sebelum `done` |
| [BE-61](BE-61-backup-r2.md) | 2026-12-12 | Fase repo lengkap (`spatie/laravel-backup` + R2 + `pg_dump` 17 + jadwal + test enkripsi AES-256 + runbook); uji pemulihan dari bucket R2 asli di VPS menyusul sebelum `done` |

## Selesai

| Tiket | Selesai | Ringkasan hasil |
|---|---|---|
| [BE-01](BE-01-scaffold-laravel.md) | 2026-12-09 | Scaffold Laravel 13 + Inertia 3 + Vue TS, PostgreSQL 3 role, halaman Error; disetujui pengguna |
| [BE-02](BE-02-docker-compose-local.md) | 2026-12-11 | Dockerfile multi-stage, `compose.yaml` lokal, init DB 3 role, `.env.example`; verifikasi Docker selesai lewat P-01 (PR #29) |
| [BE-03](BE-03-quality-ci.md) | 2026-12-11 | Pest, Larastan, Pint, dan CI GitHub Actions (PR #3 di-merge ke `main`) |
| [BE-04](BE-04-security-foundation.md) | 2026-12-11 | Enkripsi AES-256-GCM + blind index + cast, `audit_logs` append-only + `AuditLogger`, `SecurityHeaders`, redaksi log |
| [BE-05](BE-05-private-file-store.md) | 2026-12-11 | `PrivateFileStore`, `ImageProcessor` (`intervention/image` v4 + `exif`, maks. 1600 px, strip EXIF), `PrivateFileDownloadController` (`GET /files/{module}/{publicId}`) |
| [BE-10](BE-10-auth-accounts.md) | 2026-12-12 | Migrasi `users`/`user_roles` (`citext`, `one_ketua`), login username + throttle 2 lapis 429, kebijakan sandi 6/8 & 72 byte, `EnsurePasswordChanged`, `PengurusIdleTimeout`, manajemen akun + `flash.secret`, kontrak `pages.md` (PR #6 di-merge ke `main`) |
| [BE-11](BE-11-roles-ketua.md) | 2026-12-12 | `AssignRole`, `RevokeRole`, `HandOverKetua`, artisan `nusawarga:ketua:assign`, route `/pengurus/peran/*`, tab peran & serah terima Ketua pada `Pengurus/Akun/Index` (PR #7 di-merge ke `main`) |
| [BE-12](BE-12-authorization-base.md) | 2026-12-12 | Gate dasar, `AuditLogPolicy`, pola 404 lintas KK (`HouseholdOwnedPolicy` + `BelongsToHouseholdScope`), helper & dataset matriks Pest (`roles.*`), `Pengurus/Audit/Index` (PR #8 di-merge ke `main`) |
| [BE-13](BE-13-households-residents.md) | 2026-12-12 | Migrasi `households`/`residents` + FK `users.household_id`, `CreateHouseholdAccount`, CRUD KK & anggota, pencarian `pg_trgm` & blind index `POST /pengurus/kk/cari-identitas`, `buka-nik`/`buka-kk` teraudit, daftar ringkas Bendahara, kontrak `Keluarga/Show`, `Pengurus/Kk/Index`, `Pengurus/Kk/Show` (PR #9 di-merge ke `main`) |
| [BE-14](BE-14-population-events.md) | 2026-12-12 | Tabel `population_events`, 6 jenis mutasi penduduk tanpa hapus data, `TransferHouseholdAccount` (cabut peran pengurus, blokir Ketua, reset sandi + cabut sesi, audit `account.transferred`), pembaruan kontrak `Pengurus/Kk/Show` (PR #10 di-merge ke `main`) |
| [BE-15](BE-15-change-requests.md) | 2026-12-12 | Tabel `data_change_requests` (+ partial unique index & CHECK constraint), allowlist 6 field, blokir keputusan KK sendiri, persetujuan transaksional + audit, kontrak `Keluarga/Show` & `Pengurus/Perubahan/Index` (PR #11 di-merge ke `main`) |
| [BE-16](BE-16-import-excel.md) | 2026-12-12 | Impor Excel/CSV streaming (`openspout/openspout`), validasi dry-run, commit satu transaksi, file kredensial `.xlsx` terenkripsi sekali unduh + 30 menit + cleanup scheduler, kontrak `Pengurus/Impor/Index` (PR #12 di-merge ke `main`) |
| [BE-20](BE-20-document-types-templates.md) | 2026-12-12 | Jenis surat dinamis, field, templat berversi immutable, sanitasi HTMLPurifier, format nomor surat `{seq:N}`, `app_settings`, seeder 5 jenis awal, kontrak `Pengurus/JenisSurat/Index` & `Edit` (PR #14 di-merge ke `main`) |
| [BE-21](BE-21-document-requests-flow.md) | 2026-12-12 | Pengajuan & alur status surat, 10 Action state machine ber-`lockForUpdate`, nomor surat `FOR UPDATE` + reset tahunan, `applicant_snapshot` terenkripsi, lampiran `PrivateFileStore`, event `DocumentRequestStatusChanged`, kontrak 5 halaman (PR #15 di-merge ke `main`) |
| [BE-22](BE-22-document-pdf.md) | 2026-12-12 | PDF surat A4 `DejaVu Sans` (`barryvdh/laravel-dompdf`), pratinjau ber-watermark `BUKAN DOKUMEN RESMI` tanpa blok TTD, permintaan salinan memakai nomor & templat surat asal (PR #16 di-merge ke `main`) |
| [BE-23](BE-23-whatsapp-notifications.md) | 2026-12-12 | Adapter `WhatsAppSender` + driver `log`, queue `notifications` (3x retry), `whatsapp_messages` & notifikasi in-app, kirim ulang manual S/K, kontrak `Akun/Notifikasi` & `Pengurus/WhatsApp/Index` (PR #17 di-merge ke `main`) |
| [BE-40](BE-40-bansos.md) | 2026-12-12 | Program & kriteria bansos, status kelayakan & checklist manual per KK, laporan PDF A4 landscape (No. KK dimasking), akses eksklusif S/K, kontrak `Pengurus/Bansos/Program` & `Kelayakan` (PR #18 di-merge ke `main`) |
| [BE-41](BE-41-information.md) | 2026-12-12 | Pengumuman (HTMLPurifier + gambar privat), kalender kegiatan + RSVP per KK, kontak darurat, statistik penduduk real-time dengan suppression `<3`, kontrak 10 halaman (PR #19 di-merge ke `main`) |
| [BE-30](BE-30-dues-types-rates.md) | 2026-12-12 | Jenis iuran, alur persetujuan tarif (`draf` → `disetujui`/`ditolak`, immutable), `cash_categories` + seeder, notifikasi `DuesRatePending`, kontrak `Pengurus/Iuran/Jenis` (PR #20 di-merge ke `main`) |
| [BE-31](BE-31-dues-payments.md) | 2026-12-12 | Pencatatan pembayaran multi-bulan/jenis, keringanan Rp 0 tanpa kas, void + entri kas pembalik + pengganti, `cash_entries` append-only & guard bulan terkunci, kontrak `Pengurus/Iuran/Pembayaran` (PR #21 di-merge ke `main`) |
| [BE-32](BE-32-arrears.md) | 2026-12-12 | `ArrearsCalculator` (`generate_series`), pengaturan `billing_start_month` per KK, kontrak `Iuran/Index`, `Pengurus/Iuran/Tunggakan`, & `dues_summary` di `Pengurus/Kk/Show` (PR #22 di-merge ke `main`) |
| [BE-33](BE-33-cash-book-reports.md) | 2026-12-12 | Buku kas manual + nota terenkripsi, entri pembalik manual, `CashBalanceService`, laporan kas bulanan berurutan + kunci bulan DB + notifikasi `CashReportPending`/`CashReportPublished`, kontrak 4 halaman (PR #23 di-merge ke `main`) |
| [BE-50](BE-50-complaints.md) | 2026-12-12 | Pengaduan warga + foto privat maks 3 (`/files/pengaduan/{publicId}`), alur status + tanggapan wajib + foto penyelesaian opsional, toggle publik tanpa identitas pelapor, notifikasi in-app `ComplaintUpdated`, kontrak 3 halaman (PR #24 di-merge ke `main`) |
| [BE-51](BE-51-inventory.md) | 2026-12-12 | Inventaris barang RT, peminjaman anti-bentrok `FOR UPDATE`, alur status lengkap + update kondisi barang, notifikasi in-app `LoanDecided`, kontrak 3 halaman (PR #25 di-merge ke `main`) |
| [BE-52](BE-52-event-documentation.md) | 2026-12-12 | Arsip dokumentasi kegiatan & galeri foto privat (`/files/dokumentasi/{public_id}`), maks. 10 foto resize 1600 px + strip EXIF, pembersihan foto saat hapus kegiatan, kontrak `Kegiatan/Show` (PR #26 di-merge ke `main`) |
| [BE-53](BE-53-dashboard.md) | 2026-12-12 | Dashboard Ketua berbasis service modul asal (`DocumentRequestSummaryService`, `CashBalanceService::pendingApprovals()`), `GET /pengurus/dashboard`, kontrak `Pengurus/Dashboard` (PR #27 di-merge ke `main`) |
| [BE-54](BE-54-encryption-finalize.md) | 2026-12-12 | Audit menyeluruh kolom/file sensitif, `KeyRotationService` (6 target DB & file privat), `PrivateFileStore::rotateEncryption()` & `EncryptedImportStorage::rotateEncryption()`, Artisan `nusawarga:crypto:rotate`, audit `crypto.key_rotated` (PR #28) |

## Blocked

| Tiket | Alasan | Dibuka oleh |
|---|---|---|
| — | | |

## Perbaikan dari tiket yang sudah selesai

Temuan setelah sebuah tiket `done`: bug, celah test, utang teknis, atau hasil review. Perbaikan kecil dikerjakan langsung dari tabel ini. Perbaikan besar dijadikan tiket sendiri (`FIX-xx-<slug>.md` di folder ini) dan ditautkan.

| ID | Dari tiket | Masalah | Prioritas | Status | Tiket/commit |
|---|---|---|---|---|---|
| P-01 | BE-02 | Stack Docker belum pernah dijalankan: `compose up` + migrate, `GET /up` 200, `app` non-root, skrip init DB, dan tag image belum terverifikasi. Langkah ada di Hasil BE-02 | sedang | `done` (2026-12-12, Docker rootless di workstation: semua langkah Hasil BE-02 lulus tanpa perubahan kode; lihat Log kerja BE-02) | PR #29 |
| P-02 | BE-02 | `compose.yaml` tidak lolos `bun run check` (format YAML) | sedang | `done` | diperbaiki di branch BE-03 |
| P-03 | BE-50 | Test `ComplaintTest.php:361` mengurutkan notifikasi dengan `orderBy('created_at')` tanpa pemecah seri; dua notifikasi pada detik yang sama kadang tertukar (`diproses` vs `selesai`), sehingga suite gagal sesekali. Ditemukan saat FE-60 (gagal 1 dari 3 run `--filter=ComplaintTest`). Kode aplikasi tidak terdampak | rendah | `done` (2026-12-13: relasi `notifications()` bawaan Laravel sudah `latest()`, jadi query test menjadi `created_at desc, created_at asc`; diganti `reorder('created_at')` dan waktu dimajukan 1 menit sebelum transisi kedua; 9/9 run `--filter=ComplaintTest` lulus) | branch `p-03-complaint-test-order` |
| P-04 | BE-33 | Entri pembalik kas (`reverses_entry_public_id`) gagal HTTP 500 di DB dev/VPS: `RecordCashEntry` memakai `SELECT … FOR UPDATE` pada `cash_entries`, padahal role `nusawarga_app` tidak punya hak `UPDATE` (append-only). Test tidak menangkap karena berjalan sebagai role migrate. Ditemukan saat uji E2E data dummy 2026-12-14 | tinggi | `done` (2026-12-14, digabung; kunci dihapus, indeks unik `reverses_entry_id` menahan pembalik ganda; test memastikan tanpa query penguncian) | PR #39 |
| P-05 | BE-32 | `Iuran/Index` mengirim `belum` untuk bulan sebelum tarif pertama berlaku, padahal `ArrearsCalculator` tidak menagihnya | sedang | `done` (2026-12-14, digabung; status `tidak_ditagih`, kontrak `pages.md` diperbarui) | PR #40 |
| P-06 | BE-41 | Ringkasan pengumuman Beranda: kata antarparagraf menyatu dan entitas HTML tampil mentah | rendah | `done` (2026-12-14, digabung) | PR #41 |
| P-07 | BE-04 | CSP mode hot-reload lokal tanpa `font-src` origin Vite: font ditolak dan konsol penuh galat CSP saat `composer run dev` | rendah | `done` (2026-12-14, digabung; CSP produksi tidak berubah) | PR #42 |
| P-08 | BE-23 | Kirim ulang WA ke KK tanpa nomor membuat baris `failed` baru setiap klik. Keputusan pengguna 2026-12-14: tolak sebelum antre dengan pesan validasi "Isi nomor WhatsApp KK terlebih dahulu." tanpa baris atau audit baru | rendah | `done` (2026-12-14, digabung dan lulus uji ulang e2e) | PR #46 |
| P-09 | BE-04 | CSP mode hot-reload lokal: plugin Inertia menulis tautan CSS dev ke `localhost:5173` sedangkan file hot berisi `127.0.0.1:5173`, sehingga stylesheet (mis. `vue-sonner`) ditolak dan konsol penuh galat CSP. Ditemukan saat uji ulang e2e 2026-12-14 | rendah | `done` (2026-12-14, digabung dan lulus uji ulang e2e; CSP produksi tidak berubah) | PR #47 |
| P-10 | BE-21, BE-41 | Beberapa pesan validasi memakai nama atribut mentah ("applicant resident public id", "is pinned"). Tidak terjangkau lewat UI normal. Keputusan pengguna 2026-12-14: biarkan dulu, catat sebagai utang | rendah | `review` (2026-12-19: label atribut bahasa Indonesia di `lang/id/validation.php` + pesan eksplisit BE-21/BE-41 + test penjaga semua FormRequest) | PR #54 |
| P-11 | BE-01, FE-01 | Label wilayah RT ditulis langsung (`RT 66 Sangatta Utara`/`RT 66`) di default `config/nusawarga.php`, fallback middleware, 5 komponen Vue, ±20 teks halaman, awalan pesan WA, notifikasi laporan kas, dan templat awal jenis surat baru, sehingga `NUSAWARGA_RT_LABEL` tidak berpengaruh penuh; variabel juga belum ada di `.env.example`. Ditemukan pengguna 2026-12-14 | rendah | `done` (2026-12-14, digabung dan lulus uji) | PR #50 |
| P-12 | BE-13, BE-16 | Bawaan alamat KK (RT, RW, desa, kecamatan, kabupaten, provinsi, kode pos) ditulis langsung di `ResidentImportSchema` dan form tambah KK `Pengurus/Kk/Index.vue`. Kini dari `NUSAWARGA_DEFAULT_*`; impor ditolak bila belum diatur. Diminta pengguna 2026-12-14 | rendah | `done` (2026-12-14, digabung dan lulus uji) | PR #51 |

Prioritas: `tinggi` (keamanan, data salah, atau memblokir tiket lain) · `sedang` · `rendah`.

## Semua tiket

| Tiket | Judul | It. | Bergantung | Status |
|---|---|---|---|---|
| [BE-01](BE-01-scaffold-laravel.md) | Scaffold Laravel 13 + Inertia 3 + Vue TS | 0 | — | `done` |
| [BE-02](BE-02-docker-compose-local.md) | Docker Compose lokal + .env.example | 0 | BE-01 | `done` |
| [BE-03](BE-03-quality-ci.md) | Pest, Larastan, Pint, dan GitHub Actions | 0 | BE-01 | `done` |
| [BE-04](BE-04-security-foundation.md) | Enkripsi field, blind index, audit log, header keamanan | 0 | BE-03 | `done` |
| [BE-05](BE-05-private-file-store.md) | Penyimpanan file privat dan unduhan berotorisasi | 0 | BE-04 | `done` |
| [BE-10](BE-10-auth-accounts.md) | Akun KK, login username, sandi, dan sesi | 1 | BE-04 | `done` |
| [BE-11](BE-11-roles-ketua.md) | Kelola peran dan serah terima Ketua | 1 | BE-10 | `done` |
| [BE-12](BE-12-authorization-base.md) | Gate, Policy dasar, dan audit log viewer | 1 | BE-10 | `done` |
| [BE-13](BE-13-households-residents.md) | Data KK dan anggota | 1 | BE-12 | `done` |
| [BE-14](BE-14-population-events.md) | Mutasi penduduk dan pengalihan akun KK | 1 | BE-13 | `done` |
| [BE-15](BE-15-change-requests.md) | Pengajuan perubahan data oleh warga | 1 | BE-13 | `done` |
| [BE-16](BE-16-import-excel.md) | Impor data awal dari Excel/CSV | 1 | BE-13 | `done` |
| [BE-20](BE-20-document-types-templates.md) | Jenis surat, field, templat, format nomor | 1 | BE-12 | `done` |
| [BE-21](BE-21-document-requests-flow.md) | Pengajuan dan alur status surat | 1 | BE-20, BE-05 | `done` |
| [BE-22](BE-22-document-pdf.md) | PDF surat, pratinjau ber-watermark, dan salinan | 1 | BE-21 | `done` |
| [BE-23](BE-23-whatsapp-notifications.md) | Adapter WhatsApp dan notifikasi in-app | 1 | BE-21 | `done` |
| [BE-30](BE-30-dues-types-rates.md) | Jenis iuran dan tarif | 1 | BE-12, BE-23 | `done` |
| [BE-31](BE-31-dues-payments.md) | Pencatatan pembayaran iuran | 1 | BE-30 | `done` |
| [BE-32](BE-32-arrears.md) | Awal penagihan, tunggakan, dan status iuran warga | 1 | BE-31 | `done` |
| [BE-33](BE-33-cash-book-reports.md) | Buku kas dan laporan bulanan | 1 | BE-31, BE-23 | `done` |
| [BE-40](BE-40-bansos.md) | Program dan kelayakan bansos | 1 | BE-13 | `done` |
| [BE-41](BE-41-information.md) | Pengumuman, kegiatan, kontak darurat, statistik | 1 | BE-13 | `done` |
| [BE-50](BE-50-complaints.md) | Pengaduan | 2 | BE-12, BE-05, BE-23 | `done` |
| [BE-51](BE-51-inventory.md) | Inventaris dan peminjaman | 2 | BE-12, BE-23 | `done` |
| [BE-52](BE-52-event-documentation.md) | Arsip dokumentasi kegiatan | 2 | BE-41, BE-05 | `done` |
| [BE-53](BE-53-dashboard.md) | Dashboard Ketua | 2 | BE-21, BE-33, BE-13 | `done` |
| [BE-54](BE-54-encryption-finalize.md) | Finalisasi enkripsi dan rotasi kunci | 2 | BE-05 | `done` |
| [BE-60](BE-60-deploy-vps.md) | Deploy staging dan production di VPS | 2 | BE-02 | `review` |
| [BE-61](BE-61-backup-r2.md) | Backup harian terenkripsi ke Cloudflare R2 | 2 | BE-60 | `review` |
