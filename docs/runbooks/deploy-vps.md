# Runbook Deploy Nusawarga di VPS

Panduan deploy, smoke test, dan rollback untuk dua mode runtime container yang sejajar:
1. **Mode Podman Rootless + Quadlet** (VPS pribadi dengan Cloudflare Tunnel → Traefik → PostgreSQL 17 terpusat).
2. **Mode Docker Compose** (VPS standar dengan Docker Engine + Compose plugin + Nginx host + Let's Encrypt).

Keduanya memakai **satu `Dockerfile`** dan **satu pasangan image GHCR** yang dibangun oleh GitHub Actions (`.github/workflows/image.yml`): otomatis saat tag rilis `v*` di-push untuk production, dan manual lewat **Run workflow** untuk staging.
- `ghcr.io/<owner>/nusawarga-app`
- `ghcr.io/<owner>/nusawarga-web`

---

## Prasyarat Bersama

1. Image sudah ada di GHCR. Untuk production, buat tag rilis dari `main` (`git tag v1.2.0 && git push origin v1.2.0`). Untuk staging, buka Actions → Image → Run workflow dan pilih branch-nya. Setelah workflow `Image` hijau, catat tag image (`v1.2.0` atau `sha-<commit>`) serta kedua digest `@sha256:...` dari ringkasan workflow.
2. Siapkan kunci enkripsi baru (jangan pernah memakai kunci lokal/dev di production):
   - `APP_KEY`: `php artisan key:generate --show`
   - `DATA_ENCRYPTION_KEY` dan `BLIND_INDEX_KEY`: `php artisan nusawarga:crypto:generate-keys`
   - `BACKUP_ARCHIVE_PASSWORD`: `openssl rand -base64 32`
3. Simpan salinan keempat rahasia di atas pada **password manager tim** terpisah dari VPS dan Cloudflare R2.
4. Untuk image GHCR privat, buat GitHub Personal Access Token (PAT) dengan scope minimal `read:packages`.

---

## A. Mode Podman Rootless + Quadlet (VPS Pribadi)

Mengikuti standar deployment VPS (`1 Linux user rootless per environment`, bind mount di `/home/<user>/data/`, image dipin `@sha256:<digest>`, PostgreSQL 17 terpusat via IP Tailscale, trafik lewat Cloudflare Tunnel → Traefik `127.0.0.1:18080`).

### A.1. Persiapan Awal di VPS (sekali per environment)

1. **Buat Linux user rootless** (contoh production: `nusawarga`, UID/GID `1011`, linger aktif):
   ```bash
   sudo groupadd -g 1011 nusawarga
   sudo useradd -m -u 1011 -g 1011 -s /usr/sbin/nologin nusawarga
   sudo passwd -l nusawarga
   sudo chmod 750 /home/nusawarga
   sudo loginctl enable-linger nusawarga
   # Catat rentang subuid/subgid untuk DR:
   grep '^nusawarga:' /etc/subuid /etc/subgid
   ```
   Tambahkan `nusawarga` ke allowlist Cockpit bila memakai Container Overview lintas user.

2. **Siapkan direktori dengan izin ketat** (sebagai user `nusawarga` / via `sudo -u nusawarga` atau root lalu `chown`):
   ```bash
   sudo -u nusawarga mkdir -p \
     /home/nusawarga/.config/containers/systemd \
     /home/nusawarga/.config/nusawarga \
     /home/nusawarga/data/private \
     /home/nusawarga/data/logs \
     /home/nusawarga/app

   sudo chmod 700 /home/nusawarga/.config /home/nusawarga/.config/nusawarga
   sudo chmod 750 /home/nusawarga/.config/containers/systemd /home/nusawarga/data /home/nusawarga/data/private /home/nusawarga/data/logs /home/nusawarga/app

   # Petakan kepemilikan direktori tulis PHP-FPM ke UID 33 (www-data) dalam namespace rootless:
   sudo -u nusawarga env XDG_RUNTIME_DIR=/run/user/1011 \
     podman unshare chown -R 33:33 /home/nusawarga/data/private /home/nusawarga/data/logs
   ```

3. **Buat database dan 3 role di PostgreSQL 17 terpusat** (user `database`, gunakan template `deploy/podman/postgres-init-central.sql.example`):
   - Database: `nusawarga_production`
   - Role: `nusawarga_production_owner` (`NOLOGIN`), `nusawarga_production_migrate` (`LOGIN`, otomatis `SET ROLE owner`), `nusawarga_production_app` (`LOGIN`, CRUD via default privileges)
   - Ekstensi: `citext`, `pg_trgm`
   - Buat password dengan `openssl rand -base64 32` dan kirim ke `psql` lewat stdin/variabel, jangan tampilkan di argumen CLI atau dokumentasi.

4. **Isi 3 file `.env` terpisah** (chmod `600`, owner `nusawarga:nusawarga`):
   - `/home/nusawarga/.config/nusawarga/app.env` (dari `deploy/podman/env/app.env.example`)
   - `/home/nusawarga/.config/nusawarga/migrate.env` (dari `deploy/podman/env/migrate.env.example`)
   - `/home/nusawarga/.config/nusawarga/scheduler.env` (dari `deploy/podman/env/scheduler.env.example`, isi token R2 khusus bucket backup Nusawarga)

   Pastikan pada `app.env`:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://nusawarga.malp.web.id`, `APP_FORCE_HTTPS=true`
   - `TRUSTED_PROXIES=*`, `TRUST_CLOUDFLARE_HEADERS=true`
   - `SESSION_SECURE_COOKIE=true`
   - `APP_MAINTENANCE_DRIVER=cache`, `APP_MAINTENANCE_STORE=database`
   - `NUSAWARGA_RT_LABEL` dan `NUSAWARGA_DEFAULT_*` (RT, RW, desa, kecamatan, kabupaten, provinsi, kode pos) terisi sesuai wilayah RT; tanpa bawaan alamat, impor warga ditolak

5. **Pasang file Quadlet** (chmod `640`) ke `/home/nusawarga/.config/containers/systemd/`:
   - `nusawarga.network`
   - `nusawarga-app.container`
   - `nusawarga-web.container` (`PublishPort=127.0.0.1:18110:80`)
   - `nusawarga-queue.container`
   - `nusawarga-scheduler.container`
   - `nusawarga-migrate.container`

   Salin juga `deploy/scripts/deploy-podman.sh` ke `/home/nusawarga/app/deploy-podman.sh` (`chmod 750`).

6. **Pasang routing Traefik & Cloudflare Tunnel**:
   - Salin `deploy/podman/traefik-nusawarga.yml.example` ke `/home/traefik/traefik/dynamic/nusawarga.yml` (owner `traefik`, chmod `640`).
   - Di Cloudflare Zero Trust → Tunnel `malsumo-1-vps` → tambahkan Public Hostname `nusawarga.malp.web.id` → `http://127.0.0.1:18080`.
   - *(Jika staging ditambahkan nanti)*: gunakan subdomain satu level `staging-nusawarga.malp.web.id` (agar tercakup Universal SSL `*.malp.web.id`), user terpisah `nusawarga-stg`, port `127.0.0.1:18120`, DB `nusawarga_staging`, serta aktifkan middleware Basic Auth di Traefik atau Cloudflare Access.

7. **Daftarkan ke backup & monitoring infra VPS**:
   - Tambahkan `/home/nusawarga/data/private`, `/home/nusawarga/.config/nusawarga`, dan `/home/nusawarga/app` ke array `PATHS` pada `/usr/local/sbin/vps-backup`.
   - Tambahkan unit `nusawarga-{app,web,queue,scheduler}` ke `SERVICES` dan `https://nusawarga.malp.web.id/up` ke `WEBSITES` pada `vps-monitor`.
   - Laporkan user/UID/subuid, port (`18110`), hostname, DB/role, path secret (tanpa nilai), `PATHS`, dan entri `vps-monitor` ke thread operasional infra VPS.

### A.2. Deploy & Update Rilis (Podman)

1. Jalankan backup DB sebelum perubahan skema:
   ```bash
   sudo systemctl start vps-backup.service
   ```
2. Masuk sebagai user `nusawarga` (dengan `XDG_RUNTIME_DIR=/run/user/1011`), login GHCR manual, jalankan skrip deploy dengan digest dari ringkasan CI, lalu logout:
   ```bash
   podman login ghcr.io -u <github_username>
   ~/app/deploy-podman.sh sha256:<APP_DIGEST> sha256:<WEB_DIGEST> sha-<commit>
   podman logout ghcr.io
   ```
3. Untuk deploy pertama kali (sebelum akun Ketua ada), jalankan seeder/bootstrap Ketua:
   ```bash
   podman exec nusawarga-app php artisan db:seed --class=DocumentTypeSeeder --force
   podman exec nusawarga-app php artisan db:seed --class=CashCategorySeeder --force
   # Buat akun awal atau tetapkan Ketua lewat nusawarga:ketua:assign.
   ```

### A.3. Smoke Test (Podman)

1. Dari VPS: `curl -i http://127.0.0.1:18110/up` → `200 OK`.
2. Dari publik: `curl -I https://nusawarga.malp.web.id/up` → `200 OK`, HTTPS valid, header keamanan (`Strict-Transport-Security`, `X-Frame-Options: DENY`, `Content-Security-Policy`) hadir.
3. Login uji di browser, pastikan cookie sesi berbendera `Secure; HttpOnly; SameSite=Lax`, lalu cek `audit_logs` mencatat IP klien publik (bukan `127.0.0.1` / `10.0.2.100`).
4. Cek log 10–15 menit pertama:
   ```bash
   journalctl --user -u nusawarga-app -u nusawarga-web -u nusawarga-queue -u nusawarga-scheduler --since "15 minutes ago"
   ```

### A.4. Rollback (Podman)

```bash
~/app/deploy-podman.sh --rollback <STAMP_BACKUP>
```
Bila rilis yang dibatalkan membawa migrasi yang tidak kompatibel mundur, pulihkan dump DB dari `vps-backup` atau arsip R2 (`docs/runbooks/backup-restore.md`).

---

## B. Mode Docker Compose (VPS Standar)

Untuk VPS Linux dengan Docker Engine + Compose plugin, Nginx host, dan Certbot Let's Encrypt.

### B.1. Persiapan Awal

1. Siapkan VPS (Ubuntu 24.04 LTS, user non-root + SSH key, UFW buka `22/80/443`, `unattended-upgrades`, Docker Engine + Compose plugin, Nginx + Certbot).
2. Arahkan DNS record A domain `<domain>` (dan `staging.<domain>` bila dipakai) ke IP VPS.
3. Clone repo ke `/opt/nusawarga` (dan direktori terpisah `/opt/nusawarga-staging` bila menjalankan staging di VPS yang sama).
4. Salin `deploy/docker/env.prod.example` ke `.env` (`chmod 600 .env`), isi seluruh nilai rahasia, dan sesuaikan `NUSAWARGA_RT_LABEL` serta `NUSAWARGA_DEFAULT_*` dengan wilayah RT.
5. Pasang konfigurasi Nginx host dari `deploy/docker/nginx-host.conf.example` ke `/etc/nginx/sites-available/nusawarga.conf`, aktifkan symlink, lalu terbitkan sertifikat TLS:
   ```bash
   sudo certbot --nginx -d nusawarga.example.com
   ```
   Untuk staging, aktifkan blok `auth_basic` dengan file `.htpasswd` berizin `640` (owner `root:www-data`).

### B.2. Deploy, Smoke Test, dan Rollback (Docker Compose)

1. Login GHCR (jika repo privat):
   ```bash
   echo "$GHCR_PAT" | docker login ghcr.io -u <github_username> --password-stdin
   ```
2. Deploy tag rilis:
   ```bash
   ./deploy.sh docker v1.2.0
   ```
   Skrip akan melakukan pull image GHCR, backup cepat `pg_dump -Fc` ke `backups/pre-deploy-*.dump`, `php artisan down --retry=60`, `migrate --database=pgsql_migrate --force`, `up -d`, `php artisan up`, dan smoke test `http://127.0.0.1:${APP_PORT}/up`.
3. Smoke test publik: `curl -I https://<domain>/up` → `200 OK` dengan sertifikat Let's Encrypt valid.
4. Rollback ke tag sebelumnya:
   ```bash
   ./deploy.sh docker v1.1.0   # tag rilis sebelumnya
   ```
5. Pantau `https://<domain>/up` dengan layanan uptime gratis (mis. UptimeRobot).
