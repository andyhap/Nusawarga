# Runbook Backup & Uji Pemulihan Cloudflare R2 (BE-61 / FR-SEC-05)

Panduan konfigurasi, verifikasi enkripsi arsip, dan prosedur pemulihan data Nusawarga dari Cloudflare R2.

---

## 1. Ringkasan Konfigurasi Backup

| Aspek | Nilai |
|---|---|
| Alat | `spatie/laravel-backup` + disk `r2_backup` (`league/flysystem-aws-s3-v3`) |
| Isi arsip | Dump PostgreSQL (`pg_dump --format=custom --no-owner --no-privileges`) + direktori `storage/app/private` |
| Tidak disertakan | `.env`, kunci enkripsi (`APP_KEY`, `DATA_ENCRYPTION_KEY`, `BLIND_INDEX_KEY`), `vendor/`, `storage/logs` |
| Enkripsi | ZIP AES-256 dengan `BACKUP_ARCHIVE_PASSWORD` |
| Jadwal (WITA) | `01:00` `backup:run` · `02:00` `backup:clean` · `02:30` `backup:monitor` |
| Retensi | 7 harian, 4 mingguan, 1 bulanan (± 30 hari) |
| Log & Notifikasi | Channel log harian `storage/logs/backup-*.log` (redaksi rahasia aktif); email opsional via `BACKUP_NOTIFICATION_CHANNELS=mail` + `BACKUP_NOTIFICATION_MAIL_TO` (mis. SMTP Resend) |

---

## 2. Persiapan Bucket & Token Cloudflare R2

1. Buat **bucket privat baru** khusus Nusawarga (misalnya `nusawarga-backup`), **terpisah** dari bucket backup infra VPS (`malsumo-vps-backup`).
2. Jangan memasang *R2 Object Lifecycle Rule* penghapusan otomatis yang bertabrakan dengan retensi `backup:clean` (`spatie/laravel-backup`).
3. Buat **R2 API Token** khusus dengan izin:
   - Permission: **Object Read & Write** (*delete* dibutuhkan oleh `backup:clean`)
   - Bucket scope: **Apply to specific buckets only** → pilih hanya `nusawarga-backup`
4. Isi variabel R2 dan `BACKUP_ARCHIVE_PASSWORD` pada:
   - Mode Podman: `/home/nusawarga/.config/nusawarga/scheduler.env` (`chmod 600`)
   - Mode Docker Compose: `.env` (`chmod 600`)
5. Simpan `BACKUP_ARCHIVE_PASSWORD`, `APP_KEY`, `DATA_ENCRYPTION_KEY`, dan `BLIND_INDEX_KEY` di **password manager tim**, terpisah dari VPS dan R2.

---

## 3. Verifikasi Backup Manual Pertama

Jalankan di dalam container `scheduler` (Podman: `podman exec nusawarga-scheduler ...`, Docker: `docker compose -f compose.prod.yaml exec scheduler ...`):

```bash
php artisan backup:run
php artisan backup:monitor
php artisan backup:list
```

Periksa log harian:
```bash
tail -n 50 storage/logs/backup-$(date +%Y-%m-%d).log
```

Pastikan:
- `backup:run` selesai tanpa error dan arsip `.zip` muncul di bucket R2 (`<R2_BACKUP_PREFIX>/<BACKUP_NAME>/...`).
- Tidak ada nilai `BACKUP_ARCHIVE_PASSWORD` atau `R2_SECRET_ACCESS_KEY` di log.

---

## 4. Verifikasi Enkripsi Arsip

Unduh satu arsip terbaru dari R2 (via dashboard Cloudflare R2 atau rclone/aws-cli ke mesin uji):

```bash
# Harus GAGAL tanpa password (minta password / exit code != 0):
unzip -t -P "" nama-arsip-backup.zip

# Harus BERHASIL dengan BACKUP_ARCHIVE_PASSWORD (untuk ZIP AES-256 gunakan 7z atau PHP ZipArchive):
7z t -p"$BACKUP_ARCHIVE_PASSWORD" nama-arsip-backup.zip
```
*(Catatan: utilitas `unzip` standar di beberapa distro tidak mendukung AES-256; gunakan `7z` / `p7zip-full` atau PHP `ZipArchive` untuk mengekstrak arsip AES-256).*

---

## 5. Prosedur Pemulihan (Disaster Recovery & Uji Pemulihan)

RTO target: ≤ 1 hari kerja. RPO target: ≤ 24 jam.

### Langkah 1 — Siapkan Lingkungan Target (Staging / Uji / VPS Baru)

1. Siapkan database kosong dengan 3 role (`_owner`, `_migrate`, `_app`) serta ekstensi `citext` dan `pg_trgm` (`deploy/podman/postgres-init-central.sql.example` atau `docker/postgres/initdb/10-nusawarga.sh`).
2. Pastikan `.env` target memakai salinan `APP_KEY`, `DATA_ENCRYPTION_KEY`, dan `BLIND_INDEX_KEY` yang sesuai dengan arsip yang dipulihkan (agar NIK/No. KK dan lampiran terenkripsi bisa didekripsi).

### Langkah 2 — Ekstrak Arsip Terenkripsi

```bash
mkdir -p /tmp/nusawarga-restore
7z x -p"$BACKUP_ARCHIVE_PASSWORD" -o/tmp/nusawarga-restore nama-arsip-backup.zip
```

Struktur hasil ekstrak:
- `db-dumps/postgresql-<nama_db>.dump` (berformat PostgreSQL custom dump `pg_dump -Fc`)
- `storage/app/private/...` (file privat: lampiran surat terenkripsi, nota kas terenkripsi, foto pengaduan/kegiatan/pengumuman)

### Langkah 3 — Pulihkan Database

Jalankan sebagai role `<prefix>_migrate` (yang otomatis `SET ROLE <prefix>_owner`) atau superuser `postgres`:

```bash
pg_restore \
  --host="$DB_HOST" \
  --port="$DB_PORT" \
  --username="$DB_MIGRATE_USERNAME" \
  --dbname="$DB_DATABASE" \
  --clean --if-exists \
  --no-owner --no-privileges \
  /tmp/nusawarga-restore/db-dumps/postgresql-*.dump
```

Jalankan ulang migrasi (idempoten, memastikan hak akses `REVOKE UPDATE, DELETE` pada `audit_logs` dan `cash_entries` tetap aktif):

```bash
php artisan migrate --database=pgsql_migrate --force
```

### Langkah 4 — Pulihkan File Privat (`storage/app/private`)

Salin isi `storage/app/private/` dari arsip ke direktori data target:
- **Podman:** salin ke `/home/<user>/data/private/` lalu jalankan `podman unshare chown -R 33:33 /home/<user>/data/private`.
- **Docker:** salin ke volume `storage` (`/var/www/html/storage/app/private`) dengan kepemilikan `33:33` (`www-data`).

### Langkah 5 — Verifikasi Fungsional & Dekripsi

1. Nyalakan service aplikasi (`app`, `web`, `queue`, `scheduler`), cek `GET /up` → `200`.
2. Login sebagai Ketua/Sekretaris.
3. Buka satu halaman detail KK, klik **Buka NIK** pada sampel warga → pastikan NIK 16 digit terbaca utuh (membuktikan `DATA_ENCRYPTION_KEY` cocok dan data tidak korup).
4. Unduh satu sampel lampiran surat atau nota kas terenkripsi → pastikan file terbuka normal.
5. Hapus seluruh file sementara `/tmp/nusawarga-restore` setelah selesai:
   ```bash
   rm -rf /tmp/nusawarga-restore nama-arsip-backup.zip
   ```

---

## 6. Catatan Uji Pemulihan

Catat setiap pelaksanaan uji pemulihan di tabel ini (minimal sekali sebelum UAT/rilis resmi):

| Tanggal | Lingkungan Uji | Arsip yang Diuji | Durasi Pemulihan | Hasil (DB, File, Dekripsi NIK) | Pelaksana |
|---|---|---|---|---|---|
| *(belum dijalankan — menunggu deploy VPS & bucket R2 aktif)* | — | — | — | — | — |
