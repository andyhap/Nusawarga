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
| `app` | PHP 8.4-FPM + ekstensi `pdo_pgsql`, `intl`, `gd`, `zip`, `bcmath`, `opcache` + kode aplikasi + aset hasil build Vite | Non-root user |
| `web` | Nginx | TLS (Let's Encrypt via certbot/host), header keamanan, `client_max_body_size 12m` |
| `queue` | Image `app`, perintah `php artisan queue:work --queue=notifications,default --tries=3 --max-time=3600` | Restart `unless-stopped` |
| `scheduler` | Image `app`, perintah `php artisan schedule:work` | |
| `db` | `postgres:16` | Volume persisten. Port **tidak** diekspos ke publik |

Volume: `pgdata`, `storage` (`storage/app/private`), `logs`.

Build image dilakukan di CI, lalu di-push ke registry (GHCR) dan di-pull di VPS.

## 3. Database & hak akses

- Dua role PostgreSQL:
  - `nusawarga_owner` untuk migrasi.
  - `nusawarga_app` untuk runtime: `SELECT/INSERT/UPDATE/DELETE` di tabel bisnis, tetapi hanya `SELECT/INSERT` pada `audit_logs` dan `cash_entries`.
- Ekstensi: `citext`, `pg_trgm`.
- Migrasi dijalankan saat deploy: `php artisan migrate --force` dengan koneksi owner.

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
2. Setup Bun, lalu `bun install --frozen-lockfile`, `bun run build`, dan `bunx vue-tsc --noEmit`.
3. `vendor/bin/pint --test`.
4. `vendor/bin/phpstan analyse` (Larastan, level 6 sebagai awal).
5. `php artisan test` (Pest) dengan service `postgres:16`, karena partial index dan trigger hanya teruji di PostgreSQL, bukan SQLite.
6. Pada `main`/`staging`: build & push image ke GHCR.

Aturan merge: PR ke `main` wajib CI hijau dan 1 review.

## 9. Pemantauan sederhana

- `GET /up` dipantau layanan uptime gratis (mis. UptimeRobot).
- Log Laravel harian (14 hari) dan log Nginx.
- Halaman log WA di aplikasi untuk memantau kegagalan pengiriman.
