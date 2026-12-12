# BE-61 — Backup harian terenkripsi ke Cloudflare R2

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-60](BE-60-deploy-vps.md) |
| Mencakup | FR-SEC-05 |
| Kontrak halaman | — |
| Dikerjakan oleh | Andy Hikmal Parakkasi / agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 (fase repo) |
| Alasan blocked | — |

## Tujuan

Data bisa dipulihkan bila VPS rusak.

## Baca dulu

- `docs/system-design/operations.md §6–§7`
- Kriteria penerimaan FR-SEC-05 di `docs/prd-backend.md`

## Lingkup

- spatie/laravel-backup + disk s3 ke R2, arsip terenkripsi, jadwal, retensi, monitor, notifikasi gagal.
- Token R2 hanya untuk bucket backup.
- Uji pemulihan di staging dan dokumentasikan langkahnya.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Arsip terenkripsi AES-256 tidak bisa dibuka tanpa `BACKUP_ARCHIVE_PASSWORD` *(terverifikasi otomatis lewat `BackupConfigurationTest` memakai `backup:run`; verifikasi ulang terhadap arsip yang diunduh dari bucket R2 asli dilakukan pada fase VPS)*.
- [ ] Uji pemulihan berhasil dan tercatat (tanggal, durasi, hasil). *(Runbook & tabel pencatatan siap di `docs/runbooks/backup-restore.md`; pelaksanaan menunggu VPS & bucket R2 aktif).*
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Feature test konfigurasi backup, perintah `pg_dump -Fc`, enkripsi arsip AES-256, logging kegagalan, dan jadwal scheduler (`tests/Feature/Operations/BackupConfigurationTest.php`).
- Verifikasi manual uji pemulihan dari R2 dicatat di `docs/runbooks/backup-restore.md` dan Hasil setelah fase eksekusi VPS.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

- 2026-12-12 — Pengguna menyetujui penambahan `spatie/laravel-backup` (^10.5) & `league/flysystem-aws-s3-v3` (^3.35) serta `postgresql-client` (pg_dump 17) di `Dockerfile`, memakai bucket & token R2 terpisah dari backup infra VPS, dan notifikasi gagal ke log terlebih dahulu (siap disambungkan ke Resend SMTP via `.env`).
- 2026-12-12 — Mengonfigurasi disk `r2_backup` (`s3`, region `auto`, `use_path_style_endpoint: true`, `throw: true`), koneksi `pgsql_backup` (`--format=custom --no-owner --no-privileges`), `config/backup.php` (hanya `storage/app/private` + DB, tanpa `.env`, AES-256, `verify_backup: true`, retensi 7h/4m/1b), channel log `backup` dengan `CustomizeLogRedaction`, listener `LogBackupEvents`, jadwal `01:00`/`02:00`/`02:30` WITA di `routes/console.php`, serta runbook `docs/runbooks/backup-restore.md`.
- 2026-12-12 — Menemukan bahwa `spatie/laravel-backup` v10 memvalidasi `notifications.mail.to` saat boot; mengirim array kosong `[]` ketika `BACKUP_NOTIFICATION_MAIL_TO` kosong mencegah error boot saat mode log-only.

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->

**File baru/berubah (fase repo)**
- `composer.json`, `composer.lock` — menambah `spatie/laravel-backup` (`10.5.2`) dan `league/flysystem-aws-s3-v3` (`3.35.3`).
- `Dockerfile` — menambah `postgresql-client` (`pg_dump` 17 pada Debian Trixie) pada tahap `app`.
- `config/filesystems.php` — menambah disk `r2_backup` (`s3`, `region: auto`, `root: R2_BACKUP_PREFIX`, `use_path_style_endpoint: true`, `throw: true`).
- `config/database.php` — menambah koneksi `pgsql_backup` dengan opsi dump `--format=custom --no-owner --no-privileges`.
- `config/backup.php` — konfigurasi lengkap `spatie/laravel-backup` (sumber `storage/app/private` + `pgsql_backup`, tanpa `.env`, ekstensi `.dump`, enkripsi `aes256`, `verify_backup: true`, retensi 7 harian / 4 mingguan / 1 bulanan, channel log `backup`, notifikasi email opsional).
- `config/logging.php`, `app/Domain/Shared/Backup/LogBackupEvents.php`, `app/Providers/AppServiceProvider.php` — channel log `backup` harian beredaksi + listener event sukses/gagal/unhealthy.
- `routes/console.php` — jadwal `backup:run` (01:00), `backup:clean` (02:00), `backup:monitor` (02:30), `queue:prune-failed --hours=720` (tiap jam), `nusawarga:imports:cleanup` (tiap 15 menit), `nusawarga:notifications:cleanup` (03:00).
- `docs/runbooks/backup-restore.md`, `.env.example`, `deploy/podman/env/scheduler.env.example`, `deploy/docker/env.prod.example`.
- `tests/Feature/Operations/BackupConfigurationTest.php` — 5 test Pest (konfigurasi R2 & retensi FR-SEC-05, argumen `pg_dump -Fc`, uji nyata `backup:run --only-files` menghasilkan zip AES-256 yang gagal dibuka tanpa/salah password dan tidak memuat `.env`, logging kegagalan, serta jadwal scheduler).

**Cek yang dijalankan (2026-12-12)**
- `php artisan test` → 243 lulus (4.087 assertion), termasuk 5 test baru `BackupConfigurationTest`.
- `vendor/bin/pint --test` → lulus.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → 0 error.
- `bun run check`, `bunx vue-tsc --noEmit`, `bun run build` → semua lulus.

**Sisa pekerjaan (fase eksekusi VPS)**
- Buat bucket privat R2 baru khusus Nusawarga + API token R2 bucket-scoped (`Object Read & Write`), isi ke `scheduler.env` (Podman) atau `.env` (Docker).
- Jalankan `php artisan backup:run` & `backup:monitor` pertama di VPS, unduh satu arsip dari R2, jalankan uji pemulihan penuh sesuai `docs/runbooks/backup-restore.md` (termasuk verifikasi dekripsi NIK), dan catat tanggal/durasi/hasilnya sebelum menandai `done`.
