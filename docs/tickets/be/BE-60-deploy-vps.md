# BE-60 — Deploy staging dan production di VPS

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-02](BE-02-docker-compose-local.md) |
| Mencakup | NFR-08, NFR-10 |
| Kontrak halaman | — |
| Dikerjakan oleh | Andy Hikmal Parakkasi / agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 (fase repo) |
| Alasan blocked | — |

## Tujuan

Aplikasi berjalan di VPS sendiri dengan domain sendiri.

## Baca dulu

- `docs/system-design/operations.md §1–§5`
- `docs/system-design/operations.md §9`
- `docs/prd-backend.md` §5 (NFR)

## Lingkup

- Persiapan VPS (operations.md §1), Compose staging dan production terpisah, Nginx + TLS Let's Encrypt, basic auth staging.
- Tiga role DB sesuai `operations.md` §3 (`nusawarga_owner`, `nusawarga_migrate`, `nusawarga_app`) untuk staging dan production; deploy menjalankan migrasi lewat koneksi `pgsql_migrate`.
- `deploy.sh`, build/push image ke GHCR dari CI, smoke test, uptime monitor.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] `https://staging.<domain>/up` dan `https://<domain>/up` mengembalikan 200 dengan HTTPS valid. *(Menunggu fase eksekusi VPS; rilis awal memakai 1 environment `https://nusawarga.malp.web.id/up` sesuai `decisions.md` 2026-12-12).*
- [ ] Rollback ke tag image sebelumnya terdokumentasi dan pernah dicoba di staging. *(Sudah terdokumentasi & didukung `deploy.sh`, uji eksekusi menunggu fase VPS).*
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Feature test proxy & healthcheck (`tests/Feature/Operations/ProxyAndHealthTest.php`).
- Verifikasi manual di VPS dicatat di Hasil setelah fase eksekusi VPS dijalankan.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

- 2026-12-11 — Catatan dari BE-02: stack Compose lokal belum pernah diverifikasi dengan Docker (P-01 di `PROGRESS.md`). Setelah Docker terpasang di VPS, jalankan dulu langkah verifikasi di bagian Hasil BE-02 sebelum membangun Compose staging/production.
- 2026-12-12 — P-01: Compose lokal sudah diverifikasi dengan Docker rootless di workstation (lihat Hasil BE-02). Di VPS cukup ulangi langkah singkat (`up`, migrate, `/up`) sebagai sanity check.
- 2026-12-12 — Koordinasi dengan thread dokumentasi infra VPS dan konfirmasi pengguna: rilis awal memakai 1 environment di VPS pribadi (Podman rootless + Quadlet, Cloudflare Tunnel → Traefik `127.0.0.1:18080` → `127.0.0.1:18110`, PostgreSQL 17 terpusat pola `<db>_{owner,migrate,app}`), sekaligus tetap menyediakan konfigurasi Docker Compose universal (`compose.prod.yaml` + Nginx/Certbot). Eksekusi langsung ke VPS dijadwalkan belakangan setelah seluruh berkas repositori siap.
- 2026-12-12 — Menambahkan `config/trustedproxy.php`, middleware `App\Http\Middleware\TrustProxies` (mendukung `X-Forwarded-*` standar sekaligus fallback aman `CF-Connecting-IP`/`CF-Visitor` ketika di belakang Cloudflare Tunnel + Traefik tanpa `forwardedHeaders.trustedIPs`), `APP_FORCE_HTTPS`, tuning pool PHP-FPM (`docker/php/zz-fpm-pool.conf`), job `publish` GHCR di `.github/workflows/ci.yml`, `compose.prod.yaml`, unit Podman Quadlet (`deploy/podman/`), skrip `deploy.sh` + `deploy/scripts/deploy-{docker,podman}.sh`, serta runbook `docs/runbooks/deploy-vps.md`.
- 2026-12-12 — Tindak lanjut review Fase 0 dari thread eksekusi VPS infra: tambah `Type=oneshot` + `RemainAfterExit=no` di `nusawarga-migrate.container` (R1), ganti `DB_BACKUP_*` default & template ke role `_app` (R2), perbaiki contoh input password `postgres-init-central.sql.example` lewat stdin (R3), tambah `PartOf=nusawarga-app.service` di `nusawarga-web.container` (R4), dan ubah 3 migrasi `REVOKE UPDATE, DELETE` (`audit_logs`, `document_templates`, `cash_entries`) agar dinamis membaca `DB_USERNAME` / `<db>_app`.

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->

**File baru/berubah (fase repo)**
- `config/trustedproxy.php`, `app/Http/Middleware/TrustProxies.php`, `config/app.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php` — penanganan reverse proxy & `APP_FORCE_HTTPS` yang bekerja untuk Docker+Nginx maupun Podman+Traefik+Cloudflare Tunnel.
- `Dockerfile`, `docker/php/zz-fpm-pool.conf` — pembatasan worker PHP-FPM (`pm.max_children = 8`), direktori `storage/fonts` & `storage/app/backup-temp` untuk container `ReadOnly=true`.
- `.github/workflows/ci.yml` — job `publish` untuk build & push `ghcr.io/<owner>/nusawarga-app` & `nusawarga-web` (`sha-<commit>` + tag branch) dan mencetak digest `@sha256:...` di ringkasan workflow.
- **Mode Docker Compose universal:** `compose.prod.yaml`, `deploy/docker/env.prod.example`, `deploy/docker/nginx-host.conf.example`, `deploy/scripts/deploy-docker.sh`.
- **Mode Podman Rootless + Quadlet:** `deploy/podman/quadlet/nusawarga{.network,-app.container,-web.container,-queue.container,-scheduler.container,-migrate.container}`, `deploy/podman/env/{app,migrate,scheduler}.env.example`, `deploy/podman/traefik-nusawarga.yml.example`, `deploy/podman/postgres-init-central.sql.example`, `deploy/scripts/deploy-podman.sh`, `deploy.sh`.
- `docs/decisions.md`, `docs/system-design/operations.md`, `docs/system-design/security.md`, `docs/runbooks/deploy-vps.md`, `.env.example`.
- `tests/Feature/Operations/ProxyAndHealthTest.php` — 6 test Pest (healthcheck `/up`, isolasi default, Nginx `X-Forwarded-*`, Cloudflare Tunnel fallback, anti-spoofing untrusted caller, invalid `CF-Connecting-IP`).

**Cek yang dijalankan (2026-12-12)**
- `php artisan test` → 243 lulus (4.087 assertion), termasuk 6 test baru `ProxyAndHealthTest`.
- `vendor/bin/pint --test` → lulus.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → 0 error.
- `bun run check` → 105 file lolos format & lint.
- `bunx vue-tsc --noEmit` → lulus; `bun run build` → lulus (4,42 detik).
- `docker compose --env-file deploy/docker/env.prod.example -f compose.prod.yaml config --quiet` → 0 warning.
- `bash -n deploy.sh deploy/scripts/deploy-docker.sh deploy/scripts/deploy-podman.sh` → lulus.
- Validasi sintaks YAML `.github/workflows/ci.yml`, `compose.prod.yaml`, `deploy/podman/traefik-nusawarga.yml.example` via `yaml.safe_load` → OK.

**Sisa pekerjaan (fase eksekusi VPS)**
- Merge ke `main` agar CI membangun & mengunggah image perdana ke GHCR dan menghasilkan digest `@sha256:...`.
- Terapkan setup awal + deploy di VPS (koordinasi dengan thread operasional VPS infra sesuai `docs/runbooks/deploy-vps.md`), verifikasi `https://nusawarga.malp.web.id/up` → 200 dengan HTTPS valid + cookie `Secure` + IP klien asli di `audit_logs`, dan uji rollback sekali sebelum menandai `done`.
