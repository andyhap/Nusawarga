# Nusawarga

[![CI](https://github.com/andyhap/Nusawarga/actions/workflows/ci.yml/badge.svg)](https://github.com/andyhap/Nusawarga/actions/workflows/ci.yml)
[![Lisensi: MIT](https://img.shields.io/badge/Lisensi-MIT-047857.svg)](LICENSE)

Nusawarga adalah sistem informasi manajemen Rukun Tetangga (RT) berbasis web yang dirancang untuk dijalankan secara mandiri (self-hosted) di satu VPS. Aplikasi ini menggabungkan pendataan warga, pengajuan surat, iuran dan buku kas, bantuan sosial, pengumuman, kegiatan, pengaduan, serta inventaris barang RT dalam satu monolit Laravel dan Vue.

Proyek ini awalnya dibangun untuk kebutuhan operasional **RT 66 Sangatta Utara, Kutai Timur**, namun seluruh arsitektur dan kode sumbernya dibuka agar dapat dipelajari atau diadaptasi oleh pengurus RT lain. Pengaturan identitas wilayah, kop surat, format penomoran surat, dan jenis surat dapat disesuaikan tanpa membangun ulang alur utamanya.

## Daftar Isi

- [Status Proyek](#status-proyek)
- [Fitur Utama](#fitur-utama)
- [Peran Pengguna](#peran-pengguna)
- [Keamanan dan Privasi](#keamanan-dan-privasi)
- [Arsitektur dan Tech Stack](#arsitektur-dan-tech-stack)
- [Instalasi Lokal](#instalasi-lokal)
- [Konfigurasi dan Adaptasi untuk RT Lain](#konfigurasi-dan-adaptasi-untuk-rt-lain)
- [Pengujian dan Kualitas Kode](#pengujian-dan-kualitas-kode)
- [Deployment dan Backup](#deployment-dan-backup)
- [Struktur Direktori](#struktur-direktori)
- [Dokumentasi Teknis](#dokumentasi-teknis)
- [Kontribusi](#kontribusi)
- [Melaporkan Celah Keamanan](#melaporkan-celah-keamanan)
- [Lisensi](#lisensi)

## Status Proyek

Semua modul di bagian [Fitur Utama](#fitur-utama) sudah selesai dan lulus pengujian otomatis di PostgreSQL 17 serta uji end-to-end memakai data dummy di layar 360 px dan 1280 px. Aplikasi belum dipakai warga dengan data asli. Beberapa hal masih perlu Anda ketahui sebelum memasangnya:

| Bagian | Kondisi saat ini |
|---|---|
| Deploy production | Dockerfile, Docker Compose, unit Podman Quadlet, dan runbook sudah ada di repositori, tetapi deploy di VPS dan uji rollback belum dijalankan. Langkahnya ada di [docs/runbooks/deploy-vps.md](docs/runbooks/deploy-vps.md). |
| Backup ke Cloudflare R2 | Jadwal backup dan enkripsi arsip sudah diuji otomatis. Uji pemulihan dari bucket R2 sungguhan belum dilakukan. Langkahnya ada di [docs/runbooks/backup-restore.md](docs/runbooks/backup-restore.md). |
| Notifikasi WhatsApp | Hanya driver `log` yang tersedia. Pesan ditulis ke log dan tidak terkirim ke warga sampai driver penyedia WhatsApp ditambahkan ([docs/system-design/integrations.md](docs/system-design/integrations.md)). Notifikasi in-app sudah berjalan. |
| Zona waktu | Tanggal dan jam selalu tampil dalam WITA (`Asia/Makassar`). |
| Data awal surat | Pengaturan Surat dan templat 5 jenis surat bawaan masih berisi contoh RT 66 Sangatta Utara dan perlu diubah lewat aplikasi (lihat [Konfigurasi dan Adaptasi untuk RT Lain](#konfigurasi-dan-adaptasi-untuk-rt-lain)). |

## Fitur Utama

### Kependudukan dan Akun Kartu Keluarga
- Satu akun per Kartu Keluarga (KK) dengan login berbasis username, tanpa registrasi publik.
- Pengelolaan data KK dan anggota warga, pencatatan 6 jenis mutasi penduduk tanpa menghapus riwayat, serta pengalihan akun KK.
- Pengajuan pembaruan data oleh warga yang diverifikasi Sekretaris sebelum mengubah data utama.
- Impor data awal warga dari Excel atau CSV dengan validasi dry-run dan unduhan kredensial awal terenkripsi yang hanya berlaku sekali (kadaluarsa 30 menit).
- Statistik penduduk agregat untuk seluruh warga dengan penyembunyian otomatis untuk kelompok berjumlah kurang dari 3 orang.

### Administrasi Surat
- Jenis surat dinamis dengan field formulir kustom dan templat HTML berversi (immutable) yang disanitasi menggunakan HTMLPurifier.
- Alur persetujuan bertahap: warga mengajukan surat, Sekretaris memverifikasi atau meminta perbaikan, Ketua RT menyetujui, lalu Sekretaris mencetak PDF resmi (A4) dan menandai status pengambilan.
- Penomoran surat otomatis berurutan per tahun dengan kunci baris database (`FOR UPDATE`) untuk mencegah nomor ganda.
- Pratinjau PDF ber-watermark (`BUKAN DOKUMEN RESMI`) dan permintaan salinan surat yang mempertahankan nomor serta templat surat asal.

### Iuran dan Buku Kas
- Pengelolaan jenis iuran dan tarif yang memerlukan persetujuan Ketua RT sebelum berlaku.
- Pencatatan pembayaran iuran multi-bulan dan multi-jenis, keringanan Rp 0 tanpa membuat entri kas, serta pembatalan lewat entri void dan pembalik.
- Perhitungan tunggakan otomatis per KK berdasarkan bulan mulai penagihan masing-masing KK.
- Buku kas bersifat append-only (tidak dapat diubah atau dihapus), dilengkapi unggahan nota terenkripsi, penguncian bulan, dan laporan kas bulanan yang diterbitkan ke seluruh warga setelah disetujui Ketua RT.

### Bantuan Sosial (Bansos)
- Pengelolaan program dan kriteria bansos, penetapan status kelayakan serta daftar periksa manual per KK.
- Ekspor laporan kelayakan bansos ke PDF A4 landscape dengan nomor KK termasking.
- Akses terbatas hanya untuk Sekretaris dan Ketua RT.

### Informasi, Kegiatan, Pengaduan, dan Inventaris
- Pengumuman berformat HTML tersanitasi, kalender kegiatan warga dengan konfirmasi kehadiran (RSVP) per KK, galeri foto dokumentasi kegiatan, dan direktori kontak darurat.
- Pengaduan warga dengan unggahan foto privat (maksimal 3 foto), tanggapan pengurus, serta opsi menandai pengaduan sebagai publik tanpa menampilkan identitas pelapor.
- Katalog inventaris barang RT dan pengajuan peminjaman berbasis rentang tanggal dengan pencegahan bentrok jadwal di database.
- Notifikasi in-app, pengiriman notifikasi WhatsApp asinkron lewat antrean (adapter driver `log` secara bawaan), serta dashboard ringkasan khusus Ketua RT.

## Peran Pengguna

Satu akun dapat memiliki lebih dari satu peran, dan izin efektifnya merupakan gabungan dari semua peran yang aktif. Penegakan izin dilakukan sepenuhnya di server lewat Laravel Policy dan Gate. Untuk data milik KK lain, server mengembalikan status `404` agar keberadaan data tidak bocor.

| Peran | Tanggung Jawab Utama |
|---|---|
| Warga | Melihat data KK sendiri, mengajukan perubahan data, mengajukan surat, memantau status iuran, membaca laporan kas terbit, RSVP kegiatan, mengirim pengaduan, dan meminjam inventaris. |
| Sekretaris | Mengelola akun warga, data KK dan mutasi, impor warga, jenis dan templat surat, verifikasi serta cetak surat, bansos, informasi/kegiatan, pengaduan, dan inventaris. |
| Bendahara | Mengelola jenis iuran dan mengusulkan tarif, mencatat pembayaran atau void, mengatur mulai tagihan KK, mencatat buku kas manual, dan mengajukan laporan kas bulanan. |
| Ketua RT | Menyetujui surat tahap akhir, menyetujui tarif iuran dan laporan kas bulanan, mengelola peran pengurus dan serah terima Ketua, melihat dashboard ringkasan, serta memeriksa audit log. |

Rincian lengkap izin per aksi tersedia di [docs/system-design/authorization.md](docs/system-design/authorization.md).

## Keamanan dan Privasi

Aplikasi ini memproses data kependudukan sensitif seperti NIK dan No. KK. Perlindungan diterapkan langsung pada lapisan aplikasi dan database:

| Aspek | Mekanisme |
|---|---|
| Enkripsi field terpisah | NIK, No. KK, snapshot pemohon surat, lampiran surat, dan nota kas dienkripsi memakai AES-256-GCM dengan `DATA_ENCRYPTION_KEY` yang terpisah dari `APP_KEY`. Rotasi kunci dijalankan lewat `php artisan nusawarga:crypto:rotate`. |
| Pencarian lewat blind index | Pencarian eksak NIK dan No. KK memakai HMAC-SHA256 (`BLIND_INDEX_KEY`) dan dikirim lewat body `POST`, bukan query string URL, agar nomor identitas tidak masuk ke log akses server. |
| Masking bawaan dan audit akses | NIK dan No. KK tampil sebagai `•••• •••• •••• 1234` secara bawaan. Membuka angka lengkap membutuhkan aksi eksplisit dan selalu dicatat di audit log. |
| Penyimpanan file privat | Semua unggahan disimpan di `storage/app/private`, diperiksa tipe isinya dengan `finfo`, dan diunduh lewat controller berotorisasi. Gambar di-decode ulang dengan Intervention Image untuk membuang metadata EXIF (termasuk lokasi GPS). |
| Tabel append-only | `audit_logs` dan `cash_entries` dilindungi trigger PostgreSQL serta pembatasan hak role database sehingga akun runtime aplikasi tidak bisa mengubah atau menghapus baris yang sudah tertulis. |
| Pemisahan 3 role PostgreSQL | Skema memakai `nusawarga_owner` (pemilik skema, tanpa login), `nusawarga_migrate` (DDL, migrasi, seeder, pengujian), dan `nusawarga_app` (runtime aplikasi tanpa hak DDL). |
| Header keamanan HTTP | Middleware memasang `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, dan `Strict-Transport-Security` di production. |

## Arsitektur dan Tech Stack

Nusawarga dibangun sebagai monolit Laravel tanpa API publik. Browser berkomunikasi langsung dengan server menggunakan cookie sesi HttpOnly dan proteksi CSRF melalui Inertia.

```text
Browser (ponsel / desktop)
  |  HTTPS (cookie sesi HttpOnly + CSRF)
  v
Nginx --> PHP-FPM: Laravel 13 ------------------> PostgreSQL 17
             |-- Inertia 3 + Vue 3 (TypeScript)     (data, sesi, queue, cache)
             |-- Queue worker (php artisan queue:work) --> Adapter WhatsApp
             |-- Scheduler (php artisan schedule:work) --> Backup harian ke R2
             +-- storage/app/private (unggah privat dan terenkripsi)
```

| Lapisan | Teknologi |
|---|---|
| Backend | PHP 8.4, Laravel 13, Laravel Fortify, Laravel Wayfinder |
| Frontend | Vue 3, TypeScript, Inertia.js 3, Tailwind CSS 4, Reka UI, Lucide |
| Asset & Build | Bun (`bun.lock`), Vite Plus (`vite-plus`) |
| Database | PostgreSQL 17 (ekstensi `citext` dan `pg_trgm`, 3 role) |
| Queue, Cache, Session | Driver `database` PostgreSQL (tanpa Redis) |
| PDF & Dokumen | `barryvdh/laravel-dompdf`, `ezyang/htmlpurifier`, `openspout/openspout`, `intervention/image` |
| Backup Offsite | `spatie/laravel-backup`, `league/flysystem-aws-s3-v3` (Cloudflare R2) |
| Pengujian & Kualitas | Pest 4, Larastan (PHPStan), Laravel Pint, `vue-tsc`, GitHub Actions |
| Container & Deploy | Multi-stage Dockerfile (`php:8.4-fpm-trixie` + `nginx:1.28-alpine`), Docker Compose, Podman Quadlet |

## Instalasi Lokal

### Cara 1: Docker Compose (Direkomendasikan)

Cara ini menjalankan seluruh layanan (Nginx, PHP-FPM, queue worker, scheduler, dan PostgreSQL 17 dengan 3 role otomatis).

Prasyarat: Docker Engine dengan plugin Docker Compose (atau Docker rootless).

1. Clone repositori dan salin berkas konfigurasi:
   ```bash
   git clone https://github.com/andyhap/Nusawarga.git
   cd Nusawarga
   cp .env.example .env
   ```

2. Isi nilai password di `.env` untuk `DB_PASSWORD`, `DB_MIGRATE_PASSWORD`, dan `DB_SUPERUSER_PASSWORD`. Jika memakai Docker rootless, atur `APP_PORT` (misalnya `8080`) dan `FORWARD_DB_PORT` (misalnya `5433`) ke port di atas 1024.

3. Bangun dan jalankan container:
   ```bash
   docker compose up -d --build
   ```

4. Buat kunci aplikasi dan kunci enkripsi data, lalu salin hasil kunci enkripsi ke `.env`:
   ```bash
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan nusawarga:crypto:generate-keys
   ```
   Setelah menambahkan `DATA_ENCRYPTION_KEY` dan `BLIND_INDEX_KEY` ke `.env`, muat ulang container aplikasi:
   ```bash
   docker compose up -d app queue scheduler
   ```

5. Jalankan migrasi dan seeder awal (menggunakan koneksi `pgsql_migrate`, bukan koneksi runtime):
   ```bash
   docker compose exec app php artisan migrate --database=pgsql_migrate --seed
   ```

6. Buat akun Ketua RT pertama (kata sandi sementara hanya tampil sekali):
   ```bash
   docker compose exec app php artisan nusawarga:ketua:assign ketua --create
   ```

7. Buka aplikasi di `http://localhost` (atau `http://localhost:<APP_PORT>` sesuai pengaturan `.env`) dan login dengan akun Ketua RT yang baru dibuat.

### Cara 2: Instalasi Langsung di Host

Prasyarat:
- PHP 8.4 dengan ekstensi `pdo_pgsql`, `intl`, `gd`, `exif`, `zip`, dan `bcmath`
- Composer 2
- Bun (`1.4.x`)
- PostgreSQL 17 (ekstensi `citext` dan `pg_trgm`)

Opsional, repositori menyediakan development shell Nix dengan versi `nixpkgs` yang dikunci di `flake.lock`. Jika Nix, `direnv`, dan `nix-direnv` sudah terpasang, jalankan `direnv allow` sekali agar shell aktif otomatis saat masuk ke direktori repo; tanpa `direnv`, jalankan `nix-shell`. Alternatifnya, jalankan `nix develop` dengan fitur flakes diaktifkan. Shell ini menyediakan toolchain saja; PostgreSQL tetap perlu disiapkan terpisah dan dependensi proyek dipasang dari lockfile seperti biasa.

1. Clone repositori dan pasang dependensi dari lockfile:
   ```bash
   git clone https://github.com/andyhap/Nusawarga.git
   cd Nusawarga
   composer install
   bun install --frozen-lockfile
   ```

2. Siapkan 3 role dan database (`nusawarga` serta `nusawarga_test`) di PostgreSQL 17 menggunakan skrip bawaan:
   ```bash
   PGHOST=127.0.0.1 PGPASSWORD=<password-postgres> POSTGRES_USER=postgres \
     NUSAWARGA_APP_PASSWORD=<password-app> \
     NUSAWARGA_MIGRATE_PASSWORD=<password-migrate> \
     sh docker/postgres/initdb/10-nusawarga.sh
   ```

3. Salin `.env.example` ke `.env`, atur kredensial database (`DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_MIGRATE_USERNAME`, `DB_MIGRATE_PASSWORD`), lalu buat kunci aplikasi dan enkripsi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan nusawarga:crypto:generate-keys
   ```
   Salin `DATA_ENCRYPTION_KEY` dan `BLIND_INDEX_KEY` yang dicetak ke `.env`.

4. Jalankan migrasi, seeder awal, dan buat akun Ketua RT:
   ```bash
   php artisan migrate --database=pgsql_migrate --seed
   php artisan nusawarga:ketua:assign ketua --create
   ```

5. Jalankan server pengembangan (Laravel + Vite + queue):
   ```bash
   composer run dev
   ```

## Konfigurasi dan Adaptasi untuk RT Lain

Beberapa variabel penting di `.env`:

| Variabel | Fungsi |
|---|---|
| `APP_KEY` | Kunci enkripsi sesi dan cookie bawaan Laravel. |
| `DATA_ENCRYPTION_KEY` | Kunci AES-256-GCM khusus untuk NIK, No. KK, dan lampiran sensitif. |
| `DATA_ENCRYPTION_KEY_PREVIOUS` | Kunci lama sementara saat menjalankan rotasi kunci (`nusawarga:crypto:rotate`). |
| `BLIND_INDEX_KEY` | Kunci HMAC-SHA256 untuk indeks pencarian eksak NIK dan No. KK. |
| `DB_USERNAME` / `DB_MIGRATE_USERNAME` | Pemisahan akun runtime (tanpa DDL) dan akun migrasi/test. |
| `NUSAWARGA_DEFAULT_RT`, `_RW`, `_VILLAGE`, `_DISTRICT`, `_REGENCY`, `_PROVINCE`, `_POSTAL_CODE` | Bawaan alamat KK untuk impor warga dan form tambah KK. Semua kecuali kode pos wajib diisi; tanpa itu impor ditolak. |
| `NUSAWARGA_RT_LABEL` | Label wilayah RT di header, teks halaman, notifikasi, dan pesan WhatsApp (contoh `RT 01 Desa Contoh`; bila kosong hanya tampil `RT`). |
| `APP_TIMEZONE` | Zona waktu aplikasi (bawaan `Asia/Makassar` / WITA). Biarkan bernilai `Asia/Makassar`, karena tampilan tanggal dan jam saat ini selalu memakai WITA. |
| `WHATSAPP_DRIVER` | Driver pengiriman WhatsApp (`log` untuk lokal). |
| `TRUSTED_PROXIES`, `TRUST_CLOUDFLARE_HEADERS`, `APP_FORCE_HTTPS` | Pengaturan reverse proxy dan skema HTTPS di production. |
| `BACKUP_ARCHIVE_PASSWORD`, `R2_*` | Enkripsi arsip ZIP AES-256 dan kredensial bucket Cloudflare R2. |

Untuk menggunakan Nusawarga di RT lain:
1. Atur `NUSAWARGA_RT_LABEL` (misalnya `RT 05 Kelurahan Merdeka`), dan bawaan alamat `NUSAWARGA_DEFAULT_*` di `.env`.
2. Setelah login sebagai Ketua RT atau Sekretaris, buka menu **Pengaturan Surat** di `/pengurus/jenis-surat` untuk memperbarui nama RT/RW, kelurahan, kecamatan, kabupaten, alamat kop surat, format nomor surat, dan instruksi pengambilan surat.
3. Sesuaikan 5 jenis surat awal serta templatnya sesuai format resmi RT setempat.
4. Catatan: label di header, teks halaman, notifikasi, dan pesan WhatsApp sepenuhnya mengikuti `NUSAWARGA_RT_LABEL`. Bawaan alamat KK saat impor dan tambah KK mengikuti `NUSAWARGA_DEFAULT_*`. Nilai awal Pengaturan Surat dan templat 5 jenis surat bawaan masih berisi contoh RT 66 Sangatta Utara; ubah lewat langkah 2–3. Tanggal dan jam masih selalu tampil dalam WITA (`Asia/Makassar`) dan belum mengikuti `APP_TIMEZONE`.

## Pengujian dan Kualitas Kode

Seluruh pengujian yang menyentuh database wajib dijalankan terhadap PostgreSQL 17 (koneksi `pgsql_migrate` pada database `nusawarga_test`), bukan SQLite, karena aturan bisnis bergantung pada partial unique index, `CHECK` constraint, `citext`, dan trigger PostgreSQL.

```bash
# Jalankan seluruh suite pengujian Pest
php artisan test

# Analisis statis PHP (Larastan / PHPStan)
vendor/bin/phpstan analyse --memory-limit=1G

# Cek format PHP (Laravel Pint)
vendor/bin/pint --test

# Lint, format, dan type check frontend
bun run check
bun run types:check
bun run build

# Audit celah keamanan dependensi dari lockfile
composer audit --locked
bun audit

# Audit, lint, type check, dan seluruh test sekaligus (tanpa build)
composer run ci:check
```

Setiap pull request dan push ke branch `main` atau `staging` otomatis diuji oleh GitHub Actions ([.github/workflows/ci.yml](.github/workflows/ci.yml)). Image container tidak dibangun dari push biasa. Image production dibangun saat tag rilis `v*` di-push, dan image staging dibangun manual dari tab Actions ([.github/workflows/image.yml](.github/workflows/image.yml)).

## Deployment dan Backup

Repositori menyediakan satu `Dockerfile` multi-stage dan dua jalur deployment production yang memakai pasangan image GHCR yang sama (`ghcr.io/<owner>/nusawarga-app` dan `ghcr.io/<owner>/nusawarga-web`):

- Jalur Docker Compose memakai [compose.prod.yaml](compose.prod.yaml), skrip [deploy/scripts/deploy-docker.sh](deploy/scripts/deploy-docker.sh), serta templat Nginx dan Let's Encrypt di [deploy/docker/nginx-host.conf.example](deploy/docker/nginx-host.conf.example).
- Jalur Podman Rootless + Quadlet memakai unit di `deploy/podman/`, skrip [deploy/scripts/deploy-podman.sh](deploy/scripts/deploy-podman.sh), contoh router Traefik, dan dukungan PostgreSQL 17 terpusat.

Backup otomatis dikelola oleh `spatie/laravel-backup` melalui container `scheduler` setiap hari pukul 01.00 WITA (retensi 7 harian, 4 mingguan, dan 1 bulanan). Arsip berisi dump PostgreSQL dan direktori `storage/app/private` yang dienkripsi ZIP AES-256 ke bucket Cloudflare R2 terpisah. Kunci enkripsi dan `.env` tidak pernah dimasukkan ke dalam arsip backup.

Panduan langkah demi langkah tersedia di:
- [docs/runbooks/deploy-vps.md](docs/runbooks/deploy-vps.md)
- [docs/runbooks/backup-restore.md](docs/runbooks/backup-restore.md)

## Struktur Direktori

```text
app/
  Console/Commands/     Perintah Artisan (bootstrap Ketua, generate/rotasi kunci, pembersihan)
  Domain/               Logika bisnis per modul (Akun, Warga, Dokumen, Keuangan, Bansos,
                        Informasi, Pengaduan, Inventaris, Notifikasi, Shared)
  Http/                 Controller tipis, FormRequest, dan Middleware keamanan
  Policies/             Policy otorisasi per model
database/
  migrations/           Skema PostgreSQL termasuk partial index, CHECK constraint, dan trigger
  seeders/              Seeder kategori kas dan jenis surat awal
deploy/                 Konfigurasi Docker Compose production, Podman Quadlet, dan skrip deploy
docker/                 Konfigurasi PHP-FPM, Nginx, dan skrip init PostgreSQL 3 role
docs/                   Rancangan sistem, pedoman backend/frontend, dan runbook
resources/js/           Halaman Vue 3, komponen UI, layout, dan tipe TypeScript
tests/                  Suite uji fitur dan unit berbasis Pest
```

## Dokumentasi Teknis

Dokumentasi lengkap proyek tersimpan di direktori `docs/`:

- [docs/system-design/README.md](docs/system-design/README.md): arsitektur, model data, matriks otorisasi, state machine, keamanan, integrasi, rute, operasional, dan kontrak halaman Inertia (`pages.md`).
- [docs/runbooks/deploy-vps.md](docs/runbooks/deploy-vps.md) dan [docs/runbooks/backup-restore.md](docs/runbooks/backup-restore.md): panduan operasional server, deploy, rollback, dan uji pemulihan.
- [docs/backend.md](docs/backend.md) dan [docs/frontend.md](docs/frontend.md): prinsip rekayasa dan keamanan untuk kode server dan antarmuka.
- [AGENTS.md](AGENTS.md): konvensi kode, aturan toolchain, dan perintah pemeriksaan untuk agen koding.

## Kontribusi

Kontribusi dalam bentuk perbaikan bug, peningkatan dokumentasi, maupun dukungan kustomisasi untuk RT lain sangat terbuka.

1. Fork repositori ini dan buat branch baru dari `main`.
2. Ikuti konvensi arsitektur di [docs/system-design/README.md](docs/system-design/README.md) dan aturan repositori di [AGENTS.md](AGENTS.md).
3. Jangan pernah memasukkan data warga asli (NIK, No. KK, nama, atau nomor telepon asli) ke dalam seeder, fixture, pengujian, atau tangkapan layar. Gunakan data fiktif yang jelas.
4. Jangan memodifikasi `composer.lock` atau `bun.lock` kecuali perubahan dependensi memang diperlukan dan dijelaskan di pull request.
5. Pastikan seluruh pemeriksaan lulus (`composer run ci:check`) sebelum membuka pull request.

## Melaporkan Celah Keamanan

Jangan laporkan celah keamanan lewat issue publik. Ikuti langkah di [SECURITY.md](SECURITY.md) untuk mengirim laporan secara privat.

## Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE).
