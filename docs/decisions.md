# Log Keputusan

Catatan keputusan proyek, terbaru di atas. Entri terbaru mengalahkan isi dokumen lain bila bertentangan, sampai dokumen itu diperbarui.

Format entri: tanggal, keputusan, alasan singkat, dokumen yang terdampak.

---

## 2026-12-09 — Target PostgreSQL 17

- Target database menjadi **PostgreSQL 17** di semua lingkungan (dev di server infra, CI, Docker Compose, VPS), menggantikan 16, agar sama dengan server infra.
- Terdampak: `AGENTS.md` §5, `backend.md` §8, `system-design/README.md`, `data-model.md`, `operations.md` §2, §3, §8, BE-02, BE-03.

## 2026-12-09 — Tiga role database dan PostgreSQL dev di server infra

- Database memakai tiga role: `nusawarga_owner` (pemilik, tanpa login), `nusawarga_migrate` (migrasi, seeder, test; otomatis `SET ROLE` owner), dan `nusawarga_app` (runtime, tanpa DDL). Menggantikan usulan dua role.
- Laravel memakai koneksi `pgsql` (app) untuk runtime dan `pgsql_migrate` untuk migrasi dan test.
- PostgreSQL dev untuk workstation ini ada di server infra pengguna lewat Tailscale; Redis tidak dipakai.
- Terdampak: `system-design/operations.md` §3, `AGENTS.md` §7.4, BE-02, BE-04, BE-60, `config/database.php`, `phpunit.xml`, `.env.example`.

## 2026-12-09 — Versi framework: Laravel 13 + Inertia 3

- Stack memakai **Laravel 13** (terbaru, `v13.46` saat dicek) dan **Inertia 3**, menggantikan Laravel 12 + Inertia 2. PHP tetap **8.4** di laptop, CI, Docker, dan VPS.
- Alasan: Laravel 12 sudah keluar dari masa perbaikan bug, dan dukungan keamanannya berakhir sekitar awal 2027. Arsitektur, data model, dan tiket tidak berubah.
- Terdampak: NFR-01, `backend.md` §8, `system-design/README.md`, tiket BE-01.

## 2026-12-09 — Penyelarasan dokumen BE

Hasil pemeriksaan konsistensi PRD, system design, dan tiket sebelum mulai coding:
- **Pencarian NIK/No. KK lengkap** lewat body `POST /pengurus/kk/cari-identitas` (S/K), tidak pernah lewat URL, agar nomor identitas tidak masuk log akses. Pencarian 4 digit terakhir dihapus dari rencana FE. Terdampak: FR-WRG-04, `routes.md`, BE-13, `prd-frontend.md`.
- **Pembatalan peminjaman** diizinkan selama Diajukan atau Disetujui (warga), dan pengurus dapat membatalkan yang Disetujui, mengikuti `workflows.md` §6. Terdampak: FR-INV-04, `authorization.md`, `routes.md`, BE-51.
- **Salinan surat** menyalin `applicant_snapshot` dari surat asal, bukan membekukan data baru. Terdampak: `workflows.md` §1.
- **Instruksi pengambilan surat** (jam/lokasi) disimpan di `app_settings.pickup_instructions` dan dipakai pesan WA, bukan teks tetap di kode. Terdampak: `integrations.md` §1, `data-model.md`, PRD §8, BE-20, BE-23.
- **File kredensial impor** disimpan terenkripsi sampai diunduh. Terdampak: `integrations.md` §4, BE-16.
- **Notifikasi in-app** per modul dibuat di tiket modulnya; BE-30, BE-33, BE-50, BE-51 kini bergantung pada BE-23.
- Dashboard memakai % KK lunas **bulan berjalan** (FR-DSB-02); `prd-frontend.md` disesuaikan. Login tanpa "Ingat saya" (sesuai `authentication.md`).
- Format nomor surat mendukung `{seq:N}` (FR-DOK-17).

## 2026-12-09 — Pengerjaan berbasis tiket

- Fokus pengerjaan saat ini backend. Backlog BE dipecah menjadi tiket di `tickets/be/` dengan papan progres `tickets/be/PROGRESS.md` (sedang dikerjakan, berikutnya, selesai, blocked, dan perbaikan dari tiket yang sudah selesai).
- Status tiket: `todo → doing → review → done`, plus `blocked`. Hanya pengguna yang memindahkan tiket ke `done`.
- `backlog.md` dihapus; semua pekerjaan BE hanya dilacak lewat tiket.
- Terdampak: `AGENTS.md` §7, `backlog-frontend.md`, `system-design/pages.md`.

## 2026-12-09 — Frontend dan batas FE/BE

- Belum ada desain UI. v1 memakai komponen bawaan starter kit Laravel Vue (shadcn-vue + Tailwind + Lucide) dengan tema netral, dirancang mobile-first langsung di kode. Tidak ada tahap Figma.
- Batas FE/BE adalah kontrak halaman di `system-design/pages.md` (props, form, flag `can.*`), dijaga oleh test Pest `assertInertia`. FE tidak menghitung nilai bisnis dan tidak menurunkan izin dari peran.
- Bun untuk aset frontend dan Cloudflare R2 untuk backup dikonfirmasi oleh pengguna.
- Terdampak: `prd-frontend.md`, `system-design/pages.md`, `backlog-frontend.md`, `system-design/routes.md`, `AGENTS.md` §7.

## 2026-12-09 — Hosting, domain, dan backup

- **VPS** dibeli dan dikelola sendiri oleh tim. Semua komponen berjalan di VPS itu: aplikasi, PostgreSQL, file privat, queue, scheduler, serta staging dan production (stack Compose terpisah).
- **Domain** dibeli sendiri. Production di `<domain>`, staging di `staging.<domain>`.
- **Backup offsite** ke **Cloudflare R2** (S3-compatible), arsip terenkripsi. Tidak ada salinan offsite lain di v1.
- Alasan: biaya rendah dan tidak bergantung pada layanan terkelola. R2 tidak memungut biaya egress, sehingga uji pemulihan murah.
- Terdampak: `system-design/operations.md` §1, §5, §6; `prd-backend.md` §8; `backend.md` §8.
- Masih terbuka: penyedia VPS dan nama domain yang dipilih.

## 2026-12-09 — Toolchain repositori

- Dependensi PHP dikelola Composer (`composer.lock`). Aset frontend dikelola **Bun** (`bun.lock`), bukan npm.
- Instruksi agen ada di `AGENTS.md` (`CLAUDE.md` hanya mengimpornya). Pekerjaan diambil dari tiket (lihat entri "Pengerjaan berbasis tiket").
- Terdampak: `AGENTS.md` §5 dan §7, `system-design/operations.md` §8.

## 2026-12-09 — Keputusan produk dan backend awal

Semua keputusan hasil tanya jawab awal (stack, akun, data warga, dokumen, WhatsApp, iuran dan kas, bansos, informasi, pengaduan, inventaris, keamanan, operasional) tercatat di `prd-backend.md` dan `system-design/`. Ringkasannya ada di `backend.md` §8.
