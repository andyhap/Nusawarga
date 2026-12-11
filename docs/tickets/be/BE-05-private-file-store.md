# BE-05 — Penyimpanan file privat dan unduhan berotorisasi

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-04](BE-04-security-foundation.md) |
| Mencakup | NFR-07, NFR-03 |
| Kontrak halaman | — |
| Dikerjakan oleh | Antigravity |
| Mulai / selesai | 2026-12-11 / 2026-12-11 |

## Tujuan

Satu jalur aman untuk semua unggahan (lampiran, foto bukti, foto pengaduan, gambar pengumuman).

## Baca dulu

- `docs/system-design/security.md §3`
- `docs/prd-backend.md` §5 (NFR)

## Lingkup

- `PrivateFileStore`: deteksi MIME dari isi, batas ukuran, nama acak, simpan di `storage/app/private`, sha256, enkripsi opsional dengan FieldEncrypter.
- Resize gambar ke sisi terpanjang 1600 px dan buang metadata EXIF.
- Controller unduh generik yang memanggil Policy pemilik file; header `Content-Disposition` aman dan `X-Content-Type-Options: nosniff`.

## Di luar lingkup

- Model lampiran per modul (dibuat di tiket modul).

## Kriteria selesai

- [x] File `.php` yang diganti nama menjadi `.jpg` ditolak.
- [x] File tidak dapat diakses lewat URL publik.
- [x] File terenkripsi di disk tidak sama dengan plaintext, dan unduhan mengembalikan plaintext.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).

## Test wajib

- Feature test unggah valid/invalid dan unduh oleh pemilik vs bukan pemilik (404).

## Log kerja

- 2026-12-11 — Mulai mengerjakan BE-05 di branch `be-05-private-file-store` (setelah fast-forward `main` dari PR #4 BE-04).
- 2026-12-11 — Keputusan implementasi: karena `intervention/image` belum dipasang di `composer.json` (aturan `AGENTS.md §5` melarang menambah dependensi tanpa izin eksplisit pengguna), pemrosesan gambar (`ImageProcessor`) memakai ekstensi PHP `gd` + `exif` bawaan yang sudah aktif di lokal, `Dockerfile`, dan CI. Gambar tetap di-decode ulang, disesuaikan orientasi EXIF-nya, di-resize ke sisi terpanjang maks. 1600 px, dan seluruh metadata EXIF/GPS terbuang.
- 2026-12-11 — Mengubah `config/filesystems.php` disk `local` (`serve => false`) agar file di `storage/app/private` tidak pernah dilayani lewat route signed `/storage/` bawaan Laravel.
- 2026-12-11 — Selesai implementasi `PrivateFileStore`, `ImageProcessor`, `PrivateFileRegistry`/`PrivateFileResolver`, `PrivateFileDownloadController`, route `GET /files/{module}/{publicId}`, dan test Pest. Seluruh cek lulus; status diubah ke `review`.
- 2026-12-11 — Atas izin pengguna: memasang `intervention/image` (`^4.4`), memperbarui `ImageProcessor` untuk memakai Intervention Image (driver GD, `orient()`, `scaleDown(1600, 1600)`, `strip: true`), menambahkan ekstensi `exif` di `Dockerfile`, `.github/workflows/ci.yml`, dan `docs/system-design/operations.md`, serta memindahkan status tiket ke `done`.

## Hasil

- **File penting:**
  - `app/Domain/Shared/Files/PrivateFileStore.php` — penyimpanan file privat di disk `local` (`storage/app/private/<modul>/<yyyy>/<mm>/<ulid>.<ext>`), deteksi MIME dari isi (`finfo`), batas ukuran, validasi header PDF, pemrosesan gambar, `sha256` plaintext, enkripsi opsional via `FieldEncrypter`, helper `reencrypt()` untuk rotasi kunci, serta proteksi path traversal.
  - `app/Domain/Shared/Files/ImageProcessor.php` — decode ulang gambar via `intervention/image` v4 (driver GD), koreksi orientasi EXIF, resize sisi terpanjang maks. 1600 px (tanpa upscale), pembuangan seluruh metadata EXIF/GPS (`strip: true`), dan batas dimensi/piksel terhadap image bomb.
  - `app/Domain/Shared/Files/PrivateFileUploadOptions.php`, `StoredPrivateFile.php`, `ProcessedImage.php`, `InvalidPrivateFileException.php` — preset profil unggahan per modul sesuai `security.md §3` (`lampiran`, `nota`, `pengumuman`, `pengaduan`, `dokumentasi`).
  - `app/Domain/Shared/Files/PrivateFileRegistry.php`, `PrivateFileResolver.php`, `PrivateFileDescriptor.php` — kontrak pendaftaran resolver per modul untuk controller unduhan generik.
  - `app/Http/Controllers/Files/PrivateFileDownloadController.php` — route `GET /files/{module}/{publicId}` (middleware `auth`), pemeriksaan Policy pemilik (penolakan mengembalikan `404`), dekripsi on-the-fly, audit log opsional, `Content-Disposition` aman (`attachment` untuk PDF, `inline` untuk gambar), `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`.
  - `routes/web.php`, `app/Providers/AppServiceProvider.php`, `config/filesystems.php`, `composer.json`, `composer.lock`, `Dockerfile`, `.github/workflows/ci.yml`, `docs/system-design/operations.md`.
  - `tests/Feature/Files/PrivateFileStoreTest.php` dan `tests/Feature/Files/PrivateFileDownloadTest.php`.
- **Hasil verifikasi:**
  - `php artisan test`: lulus (58 passed, 3 skipped bawaan starter kit, 255 assertions).
  - `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`: lulus (0 errors).
  - `vendor/bin/pint --test`: lulus.
  - `bun run build`: lulus.
  - `bunx vue-tsc --noEmit`: lulus.
  - `bun run check`: lulus (0 warnings/errors).
- **Asumsi / catatan:**
  - Resolver modul nyata (`lampiran`, `nota`, `pengumuman`, `pengaduan`, `dokumentasi`) akan didaftarkan di `PrivateFileRegistry` pada masing-masing tiket modul (`BE-21`, `BE-33`, `BE-41`, `BE-50`, `BE-52`).
