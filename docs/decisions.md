# Log Keputusan

Catatan keputusan proyek, terbaru di atas. Entri terbaru mengalahkan isi dokumen lain bila bertentangan, sampai dokumen itu diperbarui.

Format entri: tanggal, keputusan, alasan singkat, dokumen yang terdampak.

---

## 2026-12-28 — Shell pengembangan Nix dengan toolchain terkunci

- Shell host opsional disediakan lewat `shell.nix` dan `flake.nix`; revisi `nixpkgs` dipatok oleh `flake.lock`, sehingga clone di mesin yang mendukung Nix mendapatkan toolchain yang sama.
- `.envrc` mengaktifkan shell tersebut melalui `direnv`/`nix-shell`; `nix develop` juga tersedia bagi pengguna yang mengaktifkan flakes. Mesin tanpa Nix tetap memakai langkah instalasi host atau Docker Compose.
- Shell hanya menyediakan PHP, Composer, Bun, dan klien PostgreSQL. Dependensi aplikasi tetap memakai `composer.lock` dan `bun.lock`; server PostgreSQL tetap disiapkan terpisah.
- Terdampak: `flake.nix`, `flake.lock`, `shell.nix`, `.envrc`, `AGENTS.md`, `README.md`, `system-design/operations.md`.

## 2026-12-20 — Aturan gerak UI: halus, sekali jalan, menghormati reduced-motion

- Animasi hanya dipakai sebagai umpan balik kecil: ikon menu (sidebar, sheet "Menu", bottom nav) saat hover, fokus keyboard, tap, dan saat item jadi aktif, serta ikon `EmptyState` saat tampil (`FE-61`).
- Batas: durasi 150–250 ms, easing `ease-out`, geser paling jauh 2 px atau skala paling besar berubah 5–10%, hanya `transform`, `opacity`, dan warna. Tidak ada animasi berulang, berkedip, memantul, atau berputar.
- Semua gerakan dipasang lewat varian `motion-safe:` dan tetap dimatikan oleh blok global `prefers-reduced-motion: reduce` di `resources/css/app.css`. Tanpa library animasi baru (Tailwind dan `tw-animate-css` yang sudah ada).
- Alasan: permintaan pengguna 2026-12-20; pengguna utama warga RT yang banyak sudah lanjut usia, sehingga gerakan harus tenang dan singkat.
- Terdampak: `prd-frontend.md` §3, `resources/js/layouts/AppLayout.vue`, `resources/js/components/shared/EmptyState.vue`, `tickets/fe/FE-61-animasi-ikon.md`.

## 2026-12-14 — Bawaan alamat KK dari `NUSAWARGA_DEFAULT_*`

- RT, RW, desa/kelurahan, kecamatan, kabupaten/kota, provinsi, dan kode pos bawaan untuk KK hasil impor dan isi awal form tambah KK dibaca dari `NUSAWARGA_DEFAULT_RT`, `_RW`, `_VILLAGE`, `_DISTRICT`, `_REGENCY`, `_PROVINCE`, dan `_POSTAL_CODE` (`config('nusawarga.household_defaults')`, service `HouseholdDefaults`). Tidak ada nilai cadangan di kode.
- Bila salah satu nilai wajib (semua kecuali kode pos) kosong, validasi dan commit impor ditolak dengan pesan yang menyebut variabel yang belum diisi; tidak ada batch atau KK yang dibuat. Form tambah KK tetap bisa dipakai dengan isian kosong yang diisi manual.
- `Pengurus/Kk/Index` mendapat prop `household_defaults`. Contoh data di templat impor dan pratinjau surat serta placeholder form tidak lagi memakai nama wilayah RT 66.
- Tetap: default kolom DB `households.rt`/`rw` (`066`/`001`) dari migrasi awal tidak dipakai aplikasi dan tidak diubah agar tidak perlu migrasi; nilai awal `AppSettings` dan templat surat seeder tetap contoh RT 66 dan diubah lewat Pengaturan Surat.
- Alasan: nilai wilayah ditulis dua kali di kode (impor dan form), sehingga RT lain harus mengubah kode.
- `.env.example` dan contoh env deploy hanya berisi contoh netral untuk nilai wilayah (`RT 01 Desa Contoh`, `Desa Contoh`, `Kecamatan Contoh`, `Kabupaten Contoh`, `Provinsi Contoh`, kode pos `00000`); nilai RT 66 sebenarnya diisi di `.env` server.
- Terdampak: `config/nusawarga.php`, `.env.example`, contoh env deploy, `phpunit.xml`, `ResidentImportSchema`, `ValidateResidentImport`, `CommitResidentImport`, `HouseholdController`, `Pengurus/Kk/Index.vue`, `system-design/pages.md`, `system-design/integrations.md` §4, `system-design/operations.md` §5, `system-design/data-model.md` (`households`), `runbooks/deploy-vps.md`, `README.md`.

## 2026-12-14 — Label wilayah RT hanya dari `NUSAWARGA_RT_LABEL`

- Label wilayah (header, teks halaman, notifikasi laporan kas terbit, awalan pesan WA `[Nusawarga {rt_label}]`, dan kalimat pembuka templat awal jenis surat baru) hanya dibaca dari `NUSAWARGA_RT_LABEL` lewat `config('nusawarga.rt_label')`. Nilai cadangan bila tidak diisi adalah `RT` generik, bukan `RT 66 Sangatta Utara`. Middleware dan FE tidak punya label cadangan sendiri; FE memakai `useRtLabel()`.
- `NUSAWARGA_RT_LABEL` ditambahkan ke `.env.example`, `deploy/docker/env.prod.example`, dan `deploy/podman/env/app.env.example`.
- Di luar cakupan (nilai awal data, bukan label env): bawaan `AppSettings` (nama RT, kelurahan, format nomor surat, kop), templat surat seeder, dan desa/kecamatan bawaan impor serta form tambah KK. Semua bisa diubah lewat Pengaturan Surat atau editor templat, kecuali bawaan desa/kecamatan yang masih di kode.
- Alasan: label yang ditulis langsung di config, middleware, dan halaman membuat env tidak berpengaruh penuh dan membingungkan bila aplikasi dipakai RT lain.
- Terdampak: `config/nusawarga.php`, `HandleInertiaRequests`, `DocumentWhatsAppTemplateBuilder`, `CashReportPublished`, `CreateDocumentType`, `resources/js/lib/rtLabel.ts` dan 18 halaman/komponen, `system-design/pages.md`, `system-design/integrations.md`, `prd-frontend.md`, `README.md`.

## 2026-12-13 — Kirim ulang WA ke KK tanpa nomor ditolak

- Bila KK tidak punya nomor WhatsApp (dan pesan asal juga tanpa nomor), kirim ulang ditolak dengan pesan validasi "Isi nomor WhatsApp KK terlebih dahulu." dan tidak membuat baris pesan baru maupun audit. Nomor yang ada tetapi tidak valid tetap dicatat sebagai baris `failed`.
- Alasan: hasil uji e2e FE-60; setiap klik sebelumnya menambah baris `failed` yang sama tanpa informasi baru.
- Terdampak: `system-design/pages.md` (Pengurus/WhatsApp/Index, aksi kirim ulang), `ResendWhatsAppMessage`, `Pengurus/WhatsApp/Index.vue`, `Pengurus/Dokumen/Show.vue`.

## 2026-12-13 — Label total tunggakan iuran: "tagihan"

- **Label "tagihan":** angka `total_arrears_months` menjumlahkan bulan × jenis iuran, jadi UI menampilkannya sebagai "N tagihan belum lunas" (Iuran Saya, Tunggakan, Detail KK). Hitungan per jenis iuran tetap "N bulan". Kontrak data tidak berubah.
- Alasan: hasil uji e2e FE-60; angka "bulan" menyesatkan bila KK punya lebih dari satu jenis iuran.
- Terdampak: `system-design/pages.md` (Iuran Saya, Tunggakan, Detail KK), `Iuran/Index.vue`, `Pengurus/Iuran/Tunggakan.vue`, `Pengurus/Kk/Show.vue`.

## 2026-12-12 — Deployment universal (Docker Compose + Podman Quadlet), VPS awal, dan backup R2 terpisah

- **Dua konfigurasi deploy sejajar (universal):** repo menyediakan konfigurasi deploy **Docker Compose** (`compose.prod.yaml` + template Nginx host/Let's Encrypt) dan **Podman rootless + Quadlet** (`deploy/podman/` + template router Traefik) yang memakai satu `Dockerfile` dan satu image GHCR (`ghcr.io/<owner>/nusawarga-app` & `ghcr.io/<owner>/nusawarga-web`), agar bisa dijalankan baik di VPS Podman pribadi maupun VPS Docker standar.
- **Rilis awal 1 environment di VPS pribadi:** sebelum rilis resmi ke RT, aplikasi dipasang dulu dengan **1 environment** (`production` di `nusawarga.malp.web.id`, port host `127.0.0.1:18110`, user rootless `nusawarga`) di belakang Cloudflare Tunnel → Traefik (`127.0.0.1:18080`). Environment `staging` (`staging-nusawarga.malp.web.id`, satu level subdomain agar tercakup Universal SSL Cloudflare) dapat ditambahkan nanti dengan template yang sama.
- **PostgreSQL 17 terpusat & pola nama role per database:** pada VPS Podman, aplikasi memakai instance PostgreSQL 17 terpusat milik VPS (koneksi via IP Tailscale) dengan pola role `<db>_{owner,migrate,app}` (`nusawarga_production_{owner,migrate,app}`, dan nanti `nusawarga_staging_{owner,migrate,app}`) agar tidak bentrok dengan database development `nusawarga` (`nusawarga_{owner,migrate,app}`). Pada mode Docker Compose standar (`compose.prod.yaml`), service `db` lokal tetap tersedia.
- **Reverse proxy & HTTPS di Laravel:** penanganan proxy diatur melalui variabel `.env` (`TRUSTED_PROXIES`, `TRUST_CLOUDFLARE_HEADERS`, `APP_FORCE_HTTPS`) agar aplikasi membaca skema HTTPS dan IP klien asli baik di belakang Nginx+Let's Encrypt (`X-Forwarded-*`) maupun di belakang Cloudflare Tunnel + Traefik yang belum menyetel `forwardedHeaders.trustedIPs` (`CF-Connecting-IP` & `CF-Visitor`), tanpa mengubah konfigurasi global Traefik.
- **Backup R2 terpisah (`BE-61`):** `spatie/laravel-backup` memakai bucket dan API token Cloudflare R2 khusus aplikasi yang terpisah dari bucket backup infra VPS (`malsumo-vps-backup`), terjadwal 01.00 WITA (`backup:run`), 02.00 WITA (`backup:clean`), dan 02.30 WITA (`backup:monitor`). Notifikasi gagal sementara ditulis ke log khusus backup (dan siap disambungkan ke SMTP/Resend lewat `.env`).
- Terdampak: `system-design/operations.md`, `system-design/security.md`, `BE-60`, `BE-61`, `.env.example`, `Dockerfile`, `.github/workflows/ci.yml`.

## 2026-12-12 — Arah visual UI, penyelarasan PRD FE, dan tiket frontend

- **Palet dan gaya visual (light-only, tanpa Figma):** memakai gaya bersih dan lega (kartu putih membulat lembut di atas kanvas terang, ruang napas lega). Latar halaman `#F1F5F9`, kartu dan panel `#FFFFFF`, aksen utama serta warna brand hijau `#047857` (dengan aksen lembut `#ECFDF5`/`#D1FAE5`), teks utama `#0F172A`, teks sekunder `#64748B`. Mode gelap tidak dipakai di v1; sisa mekanisme dark mode starter kit dihapus di `FE-01`. Belum ada file logo khusus: header menampilkan ikon Lucide sederhana bersama teks brand `Nusawarga` (`#047857`) dan sublabel `RT 66 Sangatta Utara`.
- **Komponen kompleks tanpa paket tambahan:** editor teks berformat (templat surat dan pengumuman), grafik batang statistik penduduk, serta kalender bulan kegiatan dibangun ringan dengan HTML/Tailwind/SVG tanpa menambah dependency pihak ketiga.
- **Pengaturan surat dan RT digabung:** format nomor surat, nama RT/RW serta alamat kop surat, dan `pickup_instructions` (instruksi pengambilan surat) dikelola dalam satu bagian Pengaturan Surat di `/pengurus/jenis-surat` (`FE-DOK-08`), selaras dengan lingkup `BE-20`.
- **Penyelarasan kontrak dan dokumen FE/BE:**
  - Format tampilan masking NIK dan No. KK diseragamkan ke `•••• •••• •••• 1234` (mengikuti kolom `*_last4` dan `MaskedIdentifier`).
  - Nama layout halaman tamu diseragamkan ke `AuthLayout` (sesuai `resources/js/layouts/AuthLayout.vue`).
  - `FlashToast` dipasang di `AppLayout` dan `AuthLayout`, membaca `flash.success` dan `flash.error` dari shared props sekaligus tetap mendukung event `Inertia::flash('toast')` untuk status 419.
  - Daftar baku key `nav.items` ditambahkan di `system-design/pages.md` §3; daftar status di `prd-frontend.md` §7 dilengkapi dengan status KK, WhatsApp, dan kondisi inventaris; route buka NIK/No. KK untuk warga (`own`) dan buka No. KK untuk pengurus dilengkapi di `system-design/routes.md` dan `BE-13`.
- **Tiket frontend (`docs/tickets/fe/`):** `backlog-frontend.md` dipindahkan menjadi 32 tiket kecil di `docs/tickets/fe/FE-xx-*.md` dengan papan progres `docs/tickets/fe/PROGRESS.md`.
- Terdampak: `prd-frontend.md`, `backlog-frontend.md`, `system-design/pages.md`, `system-design/routes.md`, `system-design/security.md`, `prd-backend.md`, `tickets/README.md`, `tickets/_template.md`, `tickets/fe/*`, `AGENTS.md` §7.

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
