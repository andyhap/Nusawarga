# Operations — Lingkungan, Deploy, Backup, CI (WBS 1.6, 1.4.10.4)

## 1. Lingkungan

| Lingkungan | Data | Domain (contoh) | WA driver | Catatan |
|---|---|---|---|---|
| local | Seeder dummy | `localhost` | `log` | Docker Compose |
| staging | **Data dummy** (tidak pernah data warga asli) | `staging.<domain>` | `log` atau nomor uji | Dipakai untuk UAT. Akses dibatasi (HTTP basic auth di Nginx + login aplikasi) |
| production | Data asli | `<domain>` | provider terpilih | |

VPS dan domain **dibeli dan dikelola sendiri** oleh tim (penyedia belum dipilih). Semua komponen berjalan di VPS itu: aplikasi, PostgreSQL, file privat, queue, dan scheduler. Tidak ada database atau storage terkelola.

Staging dan production berjalan di **VPS yang sama**, tetapi stack Compose, database, `.env`, kunci, dan volume storage-nya terpisah.

Persiapan VPS: user non-root dengan login SSH kunci saja, firewall hanya membuka 22/80/443, pembaruan keamanan otomatis (`unattended-upgrades`), Docker Engine + Compose plugin. DNS domain mengarah ke IP VPS (record A untuk `<domain>` dan `staging.<domain>`).

Spesifikasi VPS minimum: 2 vCPU, 2–4 GB RAM, 40 GB SSD, Ubuntu 24.04 LTS.

## 2. Docker Compose

| Service | Image / isi | Catatan |
|---|---|---|
| `app` | PHP 8.4-FPM + ekstensi `pdo_pgsql`, `intl`, `gd`, `exif`, `zip`, `bcmath`, `opcache` + kode aplikasi + aset hasil build Vite | Non-root user |
| `web` | Nginx | TLS (Let's Encrypt via certbot/host), header keamanan, `client_max_body_size 12m` |
| `queue` | Image `app`, perintah `php artisan queue:work --queue=notifications,default --tries=3 --max-time=3600` | Restart `unless-stopped` |
| `scheduler` | Image `app`, perintah `php artisan schedule:work` | |
| `db` | `postgres:17` | Volume persisten. Port **tidak** diekspos ke publik |

Volume: `pgdata`, `storage` (`storage/app/private`), `logs`.

Build image dilakukan di CI, lalu di-push ke registry (GHCR) dan di-pull di VPS.

Satu `Dockerfile` di root repo dengan dua target: `app` (PHP-FPM, kode + `vendor` tanpa dev dependency + aset hasil build; Bun dan Composer tidak ikut) dipakai `app`, `queue`, dan `scheduler`; `web` (Nginx + isi `public/`) dipakai `web`. Aset dibangun di tahap yang juga punya PHP karena plugin Wayfinder menjalankan `php artisan` saat build.

Lokal (`compose.yaml`, BE-02): image dibangun dari kode, tanpa bind mount, jadi perubahan kode butuh `docker compose up -d --build`. Port Nginx dan PostgreSQL hanya di-bind ke `127.0.0.1`. Service `db` membuat tiga role, dua database, dan ekstensi (§3) lewat `docker/postgres/initdb/` saat volume `pgdata` masih kosong.

## 3. Database & hak akses

Tiga role PostgreSQL, sama di setiap lingkungan (dev di server infra, staging, production):

| Role | Login | Untuk |
|---|---|---|
| `nusawarga_owner` | tidak | Pemilik database, schema, dan semua tabel. Tidak dipakai untuk koneksi |
| `nusawarga_migrate` | ya | Migrasi, seeder, dan test. Otomatis `SET ROLE nusawarga_owner` saat login, sehingga semua objek dimiliki owner |
| `nusawarga_app` | ya | Runtime aplikasi. Hanya `SELECT/INSERT/UPDATE/DELETE` lewat *default privileges* owner, tanpa DDL. Pada `audit_logs` dan `cash_entries` hanya `SELECT/INSERT` (dicabut lewat migrasi BE-04/BE-31: `REVOKE UPDATE, DELETE … FROM nusawarga_app`) |

| Database | Diakses oleh |
|---|---|
| `nusawarga` (atau nama per lingkungan) | `nusawarga_migrate`, `nusawarga_app` |
| `nusawarga_test` | `nusawarga_migrate` saja, karena test menjalankan migrasi ulang (`RefreshDatabase`) |

Di Laravel:
- Koneksi `pgsql` (default) memakai `DB_USERNAME`/`DB_PASSWORD` = `nusawarga_app`.
- Koneksi `pgsql_migrate` memakai `DB_MIGRATE_USERNAME`/`DB_MIGRATE_PASSWORD` = `nusawarga_migrate`. Migrasi: `php artisan migrate --database=pgsql_migrate`.
- `phpunit.xml` memakai `DB_CONNECTION=pgsql_migrate` dan `DB_DATABASE=nusawarga_test`.

Lain-lain:
- Ekstensi: `citext`, `pg_trgm` (terpasang di kedua database).
- **Dev workstation** memakai PostgreSQL di server infra lewat Tailscale (tanpa SSL karena jalur WireGuard sudah terenkripsi; host dan port ada di file kredensial). Kredensial hanya di `~/.config/nusawarga/db.env` dan `.env` lokal, tidak pernah di repo. Akses dibatasi Tailscale + UFW + SCRAM + `CONNECT` per database (`pg_hba` tidak bisa dibatasi per IP karena Postgres rootless). Versi server infra PostgreSQL 17, sama dengan CI dan VPS.
- Redis tidak dipakai: queue, cache, dan sesi memakai driver `database`.
- Migrasi saat deploy: `php artisan migrate --database=pgsql_migrate --force`.

## 4. Deploy (production & staging)

1. CI lulus di branch `main` (production) atau `staging` (staging), lalu image di-tag dengan SHA commit.
2. Di VPS: `docker compose pull`, `php artisan down --retry=60`, `migrate --force`, `config:cache route:cache view:cache event:cache`, `docker compose up -d`, `php artisan up`.
3. Smoke test: `GET /up` dan login uji di staging.
4. Rollback: deploy tag image sebelumnya. Migrasi wajib *backward compatible* selama satu rilis (expand → contract).

Langkah-langkah ini didokumentasikan sebagai skrip `deploy.sh` di repo (WBS 1.6.4).

## 5. Secret & konfigurasi

| Variabel | Keterangan |
|---|---|
| `APP_KEY` | Enkripsi cookie dan sesi Laravel |
| `DATA_ENCRYPTION_KEY`, `DATA_ENCRYPTION_KEY_PREVIOUS` | Enkripsi NIK/No. KK dan lampiran |
| `BLIND_INDEX_KEY` | HMAC blind index |
| `DB_*` (owner & app) | |
| `WHATSAPP_*` | Kredensial provider |
| `BACKUP_ARCHIVE_PASSWORD` | Password zip backup |
| `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_ENDPOINT` | Disk backup Cloudflare R2 (`https://<account_id>.r2.cloudflarestorage.com`, region `auto`) |

- `.env` hanya ada di VPS (izin `600`). `.env.example` di repo berisi placeholder palsu.
- Kunci dibuat dengan `php artisan nusawarga:crypto:generate-keys`.
- **Kunci `APP_KEY`, `DATA_ENCRYPTION_KEY`, `BLIND_INDEX_KEY`, dan `BACKUP_ARCHIVE_PASSWORD` disimpan juga di pengelola kata sandi tim (mis. Bitwarden) yang dipegang PM dan Hikmal**, terpisah dari lokasi backup. Kehilangan kunci berarti kehilangan data.
- Staging memakai kunci yang berbeda dari production.

## 6. Backup & pemulihan (WBS 1.4.10.4)

| Aspek | Keputusan |
|---|---|
| Alat | `spatie/laravel-backup` |
| Isi | `pg_dump` (format custom) + `storage/app/private` |
| Jadwal | Harian pukul 01.00 WITA (`backup:run`), `backup:clean` pukul 02.00, `backup:monitor` harian |
| Enkripsi | Arsip zip AES-256 dengan `BACKUP_ARCHIVE_PASSWORD` |
| Tujuan | **Cloudflare R2** lewat disk `s3` Laravel (`league/flysystem-aws-s3-v3`), bucket privat khusus backup. Production dan staging memakai prefix atau bucket terpisah. Disk lokal hanya sebagai salinan sementara |
| Kredensial R2 | API token R2 dengan izin *Object Read & Write* yang dibatasi ke bucket backup saja, bukan token akun. Hapus diperlukan oleh `backup:clean` |
| Retensi | 7 harian, 4 mingguan, 1 bulanan (± 30 hari) |
| Notifikasi gagal | Email/log ke pengelola teknis |
| Uji pemulihan | Minimal sekali sebelum UAT, di staging: unduh arsip, restore DB + storage, login, dan cek sampel NIK terbaca dengan kunci production salinan. Hasilnya dicatat di dokumentasi teknis |

RPO ≤ 24 jam, RTO ≤ 1 hari kerja.

## 7. Scheduler

| Jadwal | Tugas |
|---|---|
| 01.00 | `backup:run` |
| 02.00 | `backup:clean` |
| 03.00 | Hapus sesi kedaluwarsa, notifikasi > 180 hari, file kredensial impor kedaluwarsa |
| Tiap jam | `queue:prune-failed --hours=720` |

## 8. CI (GitHub Actions)

Workflow `ci.yml` berjalan pada setiap PR dan push ke `main`/`staging`:
1. Setup PHP 8.4 + Composer cache, lalu `composer install --no-interaction`.
2. Setup Bun, lalu `bun install --frozen-lockfile`, `bun run build`, `bunx vue-tsc --noEmit`, dan `bun run check`.
3. `vendor/bin/pint --test`.
4. `vendor/bin/phpstan analyse` (Larastan, level 7 sejak BE-01).
5. `php artisan test` (Pest) dengan service `postgres:17`, karena partial index dan trigger hanya teruji di PostgreSQL, bukan SQLite. Role dan database disiapkan dengan skrip yang sama dengan Compose lokal (`docker/postgres/initdb/10-nusawarga.sh`).
6. Pada `main`/`staging`: build & push image ke GHCR.

Aturan merge: PR ke `main` wajib CI hijau dan 1 review.

## 9. Pemantauan sederhana

- `GET /up` dipantau layanan uptime gratis (mis. UptimeRobot).
- Log Laravel harian (14 hari) dan log Nginx.
- Halaman log WA di aplikasi untuk memantau kegagalan pengiriman.
