# Operations: Lingkungan, Deploy, Backup, CI

## 1. Lingkungan

| Lingkungan | Data | Domain (contoh) | WA driver | Catatan |
|---|---|---|---|---|
| local | Seeder dummy | `localhost` | `log` | Docker Compose (`compose.yaml`) |
| staging | **Data dummy** (tidak pernah data warga asli) | `staging.<domain>` atau `staging-nusawarga.<domain>` | `log` atau nomor uji | Dipakai untuk UAT. Akses dibatasi (HTTP basic auth di Nginx/Traefik atau Cloudflare Access + login aplikasi). Di belakang Cloudflare Universal SSL, gunakan subdomain satu level |
| production | Data asli (atau uji awal sebelum rilis resmi) | `<domain>` (awal: `nusawarga.malp.web.id`) | provider terpilih (awal: `log`) | |

Untuk pengembangan langsung di host, tersedia shell Nix opsional yang mengunci revisi `nixpkgs` melalui `flake.lock`. Shell menyediakan PHP, Composer, Bun, dan klien PostgreSQL; shell ini tidak menjalankan server PostgreSQL. Aktivasi melalui `direnv allow`/`nix-shell` atau `nix develop` (flakes harus aktif). Dependensi aplikasi tetap dipasang dari `composer.lock` dan `bun.lock`.

Aplikasi dirancang berjalan di **satu VPS yang dikelola sendiri** dengan dua opsi runtime container yang sejajar memakai **satu `Dockerfile` dan satu pasangan image GHCR**:
1. **Docker Compose (`compose.prod.yaml`)** — konfigurasi universal untuk VPS standar (Docker Engine + Compose plugin, Nginx host + TLS Let's Encrypt/Certbot, service `db` PostgreSQL 17 di Compose atau DB eksternal).
2. **Podman rootless + Quadlet (`deploy/podman/`)** — konfigurasi untuk VPS pengembang (1 Linux user rootless per environment, systemd `--user`, bind mount di `/home/<user>/data/`, image dipin `@sha256:<digest>`, trafik lewat Cloudflare Tunnel → Traefik `127.0.0.1:18080` → `127.0.0.1:18110`, dan PostgreSQL 17 terpusat via Tailscale).

Untuk rilis uji awal sebelum go-live resmi ke RT, dipasang **1 environment** terlebih dahulu (`production` di VPS pribadi); environment `staging` dapat ditambahkan belakangan dengan template yang sama namun user/stack, database, `.env`, kunci, dan storage terpisah.

Persiapan VPS standar (mode Docker): user non-root dengan login SSH kunci saja, firewall hanya membuka 22/80/443, `unattended-upgrades`, Docker Engine + Compose plugin, dan DNS record A ke IP VPS.
Persiapan VPS Podman (mode Quadlet): port 80/443 tidak dibuka di host (hanya Cloudflare Tunnel); detail lengkap ada di `docs/runbooks/deploy-vps.md`.

Spesifikasi VPS minimum: 2 vCPU, 2–4 GB RAM, 40 GB SSD, Ubuntu 24.04 LTS.

## 2. Container Runtime (Docker Compose & Podman Quadlet)

| Service | Image / isi | Catatan |
|---|---|---|
| `app` | PHP 8.4-FPM + ekstensi `pdo_pgsql`, `intl`, `gd`, `exif`, `zip`, `bcmath`, `opcache` + `postgresql-client` (`pg_dump` 17) + kode aplikasi + aset hasil build Vite | Non-root user (`www-data`, UID 33). Pool FPM dibatasi (`pm.max_children = 8`) agar aman untuk batas koneksi Postgres bersama |
| `web` | Nginx (`nginx:1.28-alpine`) + aset statis `public/` | Hanya bind ke `127.0.0.1:<port>` di balik reverse proxy (Nginx host + Let's Encrypt pada Docker, atau Traefik + Cloudflare Tunnel pada Podman). `client_max_body_size 12m` |
| `queue` | Image `app`, perintah `php artisan queue:work --queue=notifications,default --tries=3 --max-time=3600` | Restart otomatis (`unless-stopped` / `always`) |
| `scheduler` | Image `app`, perintah `php artisan schedule:work` | Menjalankan backup R2, cleanup, dan prune failed jobs |
| `migrate` | Image `app`, perintah `php artisan migrate --database=pgsql_migrate --force` | One-shot saat deploy; memakai kredensial migrasi terpisah (`migrate.env` pada Quadlet) |
| `db` | `postgres:17` | Volume persisten pada Docker (`compose.yaml` / `compose.prod.yaml`), port tidak diekspos ke publik. Pada mode Podman VPS pribadi, memakai instance PostgreSQL 17 terpusat milik host |

Penyimpanan persisten: `storage/app/private`, `storage/logs` (serta `pgdata` bila memakai container `db`). Pada mode Podman rootless, penyimpanan memakai bind mount di `/home/<user>/data/` (bukan named volume) agar mudah masuk cakupan backup host.

Build image dilakukan di CI (GitHub Actions), lalu di-push ke GHCR (`ghcr.io/<owner>/nusawarga-app` dan `ghcr.io/<owner>/nusawarga-web`) dan di-pull di VPS.

Satu `Dockerfile` di root repo dengan dua target: `app` (PHP-FPM + `postgresql-client`, kode + `vendor` tanpa dev dependency + aset hasil build; Bun dan Composer tidak ikut) dipakai `app`, `queue`, `scheduler`, dan `migrate`; `web` (Nginx + isi `public/`) dipakai `web`. Aset dibangun di tahap yang juga punya PHP karena plugin Wayfinder menjalankan `php artisan` saat build.

Lokal (`compose.yaml`): image dibangun dari kode, tanpa bind mount, jadi perubahan kode butuh `docker compose up -d --build`. Port Nginx dan PostgreSQL hanya di-bind ke `127.0.0.1`. Service `db` membuat tiga role, dua database, dan ekstensi (§3) lewat `docker/postgres/initdb/` saat volume `pgdata` masih kosong.

## 3. Database & hak akses

Tiga role PostgreSQL pada setiap database lingkungan. Pada lingkungan mandiri (`compose.yaml` / VPS Docker khusus Nusawarga) digunakan prefix `nusawarga_*`; pada PostgreSQL 17 terpusat yang berbagi server dengan DB dev `nusawarga`, digunakan pola per-database `<db>_{owner,migrate,app}` (contoh: `nusawarga_production_{owner,migrate,app}` dan `nusawarga_staging_{owner,migrate,app}`):

| Role | Login | Untuk |
|---|---|---|
| `<prefix>_owner` | tidak | Pemilik database, schema, dan semua tabel. Tidak dipakai untuk koneksi |
| `<prefix>_migrate` | ya | Migrasi, seeder, dan test. Otomatis `SET ROLE <prefix>_owner` saat login, sehingga semua objek dimiliki owner |
| `<prefix>_app` | ya | Runtime aplikasi. Hanya `SELECT/INSERT/UPDATE/DELETE` lewat *default privileges* owner, tanpa DDL. Pada `audit_logs` dan `cash_entries` hanya `SELECT/INSERT` (dicabut lewat migrasi: `REVOKE UPDATE, DELETE … FROM <prefix>_app`) |

| Database | Diakses oleh |
|---|---|
| `nusawarga` (lokal/dev) atau `nusawarga_production` / `nusawarga_staging` | `<prefix>_migrate`, `<prefix>_app` |
| `nusawarga_test` (dev/CI saja) | `nusawarga_migrate` saja, karena test menjalankan migrasi ulang (`RefreshDatabase`) |

Di Laravel:
- Koneksi `pgsql` (default) memakai `DB_USERNAME`/`DB_PASSWORD` = `<prefix>_app`.
- Koneksi `pgsql_migrate` memakai `DB_MIGRATE_USERNAME`/`DB_MIGRATE_PASSWORD` = `<prefix>_migrate`. Migrasi: `php artisan migrate --database=pgsql_migrate`.
- Koneksi `pgsql_backup` (khusus `spatie/laravel-backup`) memakai `DB_BACKUP_USERNAME`/`DB_BACKUP_PASSWORD` (fallback ke `DB_USERNAME`/`DB_PASSWORD`, yaitu role `<prefix>_app` yang sudah punya `SELECT` pada seluruh tabel dan sequence di `public`, tanpa hak DDL).
- `phpunit.xml` memakai `DB_CONNECTION=pgsql_migrate` dan `DB_DATABASE=nusawarga_test`.

Lain-lain:
- Ekstensi: `citext`, `pg_trgm` (terpasang di setiap database).
- **Dev workstation & Podman VPS pribadi** memakai PostgreSQL 17 terpusat lewat IP Tailscale (`DB_SSLMODE=disable` karena jalur WireGuard sudah terenkripsi). Kredensial tidak pernah masuk repo. Akses dibatasi Tailscale + UFW + SCRAM + `REVOKE ALL ON DATABASE … FROM PUBLIC` + `CONNECT` per role.
- Redis tidak dipakai: queue, cache, dan sesi memakai driver `database`. Untuk maintenance mode lintas container (`app`, `queue`, `migrate`), gunakan `APP_MAINTENANCE_DRIVER=cache` dan `APP_MAINTENANCE_STORE=database`.
- Migrasi saat deploy: `php artisan migrate --database=pgsql_migrate --force`.

## 4. Deploy (production & staging)

1. Workflow `image.yml` menjalankan seluruh pemeriksaan CI, lalu membangun dan push image `nusawarga-app` dan `nusawarga-web` ke GHCR dengan tag `sha-<commit>` dan mencetak digest `@sha256:...` di ringkasan job. Image production dibangun otomatis saat tag rilis `v*` (misalnya `v1.2.0`) di-push dan juga diberi tag versi itu. Image staging dibangun manual lewat tombol **Run workflow** di tab Actions dari branch yang dipilih, dan diberi tag `staging`.
2. **Mode Docker Compose:** jalankan `deploy/scripts/deploy-docker.sh <IMAGE_TAG>` di VPS (pull image GHCR, backup DB opsional, `php artisan down --retry=60`, `migrate --database=pgsql_migrate --force`, `up -d`, `php artisan up`, smoke test `/up`).
3. **Mode Podman Quadlet:** backup DB dulu, `podman login ghcr.io` manual (PAT `read:packages`), pull digest baru, salin `.container` ke `.bak-<tgl>`, perbarui digest image di unit Quadlet, `systemctl --user daemon-reload`, jalankan `nusawarga-migrate.service`, restart `nusawarga-{app,web,queue,scheduler}.service`, lalu `podman logout ghcr.io` dan smoke test `/up` (didukung helper `deploy/scripts/deploy-podman.sh`).
4. Smoke test: `GET /up` mengembalikan 200 dengan HTTPS valid dan login uji berhasil.
5. Rollback:
   - **Docker:** jalankan `deploy/scripts/deploy-docker.sh <TAG_SEBELUMNYA>`.
   - **Podman:** kembalikan file `.container.bak-<tgl>`, `systemctl --user daemon-reload`, lalu restart unit.
   - Migrasi wajib *backward compatible* selama satu rilis (expand → contract).

Panduan operasional lengkap (termasuk setup awal, rollback, dan checklist) ada di `docs/runbooks/deploy-vps.md`.

## 5. Secret & konfigurasi

| Variabel | Keterangan |
|---|---|
| `APP_KEY` | Enkripsi cookie dan sesi Laravel |
| `DATA_ENCRYPTION_KEY`, `DATA_ENCRYPTION_KEY_PREVIOUS` | Enkripsi NIK/No. KK dan lampiran |
| `BLIND_INDEX_KEY` | HMAC blind index |
| `TRUSTED_PROXIES`, `TRUST_CLOUDFLARE_HEADERS`, `APP_FORCE_HTTPS` | Konfigurasi reverse proxy & skema HTTPS (kosong/`false` di lokal; `TRUSTED_PROXIES=*`, `TRUST_CLOUDFLARE_HEADERS=true`, `APP_FORCE_HTTPS=true` di balik Cloudflare Tunnel + Traefik) |
| `DB_*` (`app`, `migrate`, `backup`) | Kredensial role database terpisah; di Podman, `migrate.env` dan `scheduler.env` terpisah dari `app.env` |
| `WHATSAPP_*` | Kredensial provider |
| `NUSAWARGA_RT_LABEL` | Label wilayah RT di header, teks halaman, notifikasi, dan pesan WA (cadangan `RT` bila kosong) |
| `NUSAWARGA_DEFAULT_RT`, `_RW`, `_VILLAGE`, `_DISTRICT`, `_REGENCY`, `_PROVINCE`, `_POSTAL_CODE` | Bawaan alamat KK untuk impor warga dan form tambah KK; semua kecuali kode pos wajib, tanpa itu impor ditolak |
| `BACKUP_ARCHIVE_PASSWORD` | Password zip AES-256 backup |
| `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_ENDPOINT`, `R2_REGION`, `R2_BACKUP_PREFIX` | Disk backup Cloudflare R2 khusus aplikasi (`https://<account_id>.r2.cloudflarestorage.com`, region `auto`, bucket terpisah dari backup infra VPS) |
| `BACKUP_NOTIFICATION_CHANNELS`, `BACKUP_NOTIFICATION_MAIL_TO` | Opsional; kosong/log-only secara bawaan, dapat diarahkan ke `mail` (mis. SMTP Resend) |

- `.env` hanya ada di VPS (izin `600`, direktori `700`). `.env.example` di repo berisi placeholder palsu untuk semua rahasia dan kredensial; nilai wilayah per instalasi (`NUSAWARGA_RT_LABEL`, `NUSAWARGA_DEFAULT_*`) berisi contoh netral (`RT 01 Desa Contoh`, `Desa Contoh`, dan seterusnya) yang wajib diganti dengan wilayah RT sebenarnya di `.env` server.
- Kunci dibuat dengan `php artisan nusawarga:crypto:generate-keys`.
- **Kunci `APP_KEY`, `DATA_ENCRYPTION_KEY`, `BLIND_INDEX_KEY`, dan `BACKUP_ARCHIVE_PASSWORD` disimpan juga di pengelola kata sandi tim (mis. Bitwarden) yang dipegang PM dan Hikmal**, terpisah dari lokasi backup. Kehilangan kunci berarti kehilangan data.
- Staging memakai kunci yang berbeda dari production.

## 6. Backup & pemulihan

| Aspek | Keputusan |
|---|---|
| Alat | `spatie/laravel-backup` |
| Isi | `pg_dump` (format custom `--format=custom --no-owner --no-privileges`) + `storage/app/private` (tidak pernah menyertakan `.env` atau kunci) |
| Jadwal | Harian pukul 01.00 WITA (`backup:run`), 02.00 WITA (`backup:clean`), 02.30 WITA (`backup:monitor`) — tidak bertabrakan dengan restic infra VPS (03.00 WIB / 04.00 WITA) |
| Enkripsi | Arsip zip AES-256 dengan `BACKUP_ARCHIVE_PASSWORD` |
| Tujuan | **Cloudflare R2** lewat disk `r2_backup` (`s3`, `league/flysystem-aws-s3-v3`, `region=auto`, `use_path_style_endpoint=true`), bucket privat khusus aplikasi (terpisah dari `malsumo-vps-backup`). Production dan staging memakai prefix (`R2_BACKUP_PREFIX`) atau bucket terpisah |
| Kredensial R2 | API token R2 dengan izin *Object Read & Write* yang dibatasi ke bucket backup aplikasi saja, bukan token akun maupun token infra VPS. Hapus diperlukan oleh `backup:clean` |
| Retensi | 7 harian, 4 mingguan, 1 bulanan (± 30 hari); jangan pasang lifecycle rule R2 yang bertabrakan |
| Notifikasi gagal | Event backup selalu dicatat ke channel log `backup` harian (dengan redaksi rahasia); email (`mail`, mis. SMTP Resend) opsional lewat `BACKUP_NOTIFICATION_CHANNELS` + `BACKUP_NOTIFICATION_MAIL_TO` |
| Uji pemulihan | Minimal sekali sebelum UAT/rilis resmi: unduh arsip, verifikasi gagal dibuka tanpa password, restore DB + storage ke lingkungan uji/staging, login, dan cek sampel NIK terbaca dengan kunci salinan. Panduan di `docs/runbooks/backup-restore.md` |

RPO ≤ 24 jam, RTO ≤ 1 hari kerja.

## 7. Scheduler

| Jadwal (WITA) | Tugas |
|---|---|
| Tiap 15 menit | `nusawarga:imports:cleanup` (hapus file kredensial impor kedaluwarsa > 30 menit) |
| Tiap jam | `queue:prune-failed --hours=720` |
| 01.00 | `backup:run` |
| 02.00 | `backup:clean` |
| 02.30 | `backup:monitor` |
| 03.00 | `nusawarga:notifications:cleanup` (hapus notifikasi in-app > 180 hari) |

Sesi database yang kedaluwarsa dibersihkan otomatis oleh mekanisme sweep driver sesi Laravel (`lottery: [2, 100]`).

## 8. CI (GitHub Actions)

Workflow `ci.yml` berjalan pada setiap PR dan push ke `main`/`staging`, dan dipanggil ulang oleh `image.yml` sebelum image dibangun:
1. Setup PHP 8.4 + Composer cache, lalu `composer install --no-interaction` dan `composer audit --locked`.
2. Setup Bun, lalu `bun install --frozen-lockfile`, `bun audit`, `bun run build`, `bunx vue-tsc --noEmit`, dan `bun run check`.
3. `vendor/bin/pint --test`.
4. `vendor/bin/phpstan analyse --memory-limit=1G` (Larastan, level 7).
5. `php artisan test` (Pest) dengan service `postgres:17`, karena partial index dan trigger hanya teruji di PostgreSQL, bukan SQLite. Role dan database disiapkan dengan skrip yang sama dengan Compose lokal (`docker/postgres/initdb/10-nusawarga.sh`).

Workflow `image.yml` membangun image target `app` dan `web` ke GHCR (`ghcr.io/<owner>/nusawarga-app` dan `ghcr.io/<owner>/nusawarga-web`) setelah job CI di dalamnya lulus. Push ke `main` tidak lagi membangun image.

| Pemicu | Tag image | Lingkungan |
|---|---|---|
| Push tag rilis `v*` (`git tag v1.2.0 && git push origin v1.2.0`) | `v1.2.0` dan `sha-<commit>` | production |
| Manual: Actions → Image → Run workflow, pilih branch | `staging` dan `sha-<commit>` | staging |

Digest `@sha256:...` kedua image dicetak di ringkasan workflow.

Aturan merge: proteksi branch `main` mewajibkan cek `ci` lulus sebelum PR di-merge, dan aturan ini berlaku juga untuk admin. Review tidak diwajibkan.

## 9. Pemantauan sederhana

- `GET /up` dipantau lewat `vps-monitor` (cek 5 menitan + alert Telegram pada VPS pribadi) atau layanan uptime eksternal gratis (mis. UptimeRobot).
- Log Laravel harian (`storage/logs/laravel-*.log`), log backup (`storage/logs/backup-*.log`), log WA (`storage/logs/whatsapp-*.log`) dengan retensi 14 hari, dan log container (`docker compose logs` / `journalctl --user`).
- Halaman log WA di aplikasi untuk memantau kegagalan pengiriman.
