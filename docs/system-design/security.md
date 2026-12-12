# Security & Privacy (WBS 1.4.10)

## 1. Klasifikasi data

| Kelas | Contoh | Perlakuan |
|---|---|---|
| Sangat sensitif | NIK, No. KK, data bansos, lampiran surat, nota | Enkripsi di level aplikasi, akses dibatasi peran, akses tercatat di audit |
| Sensitif | Nama, tanggal lahir, agama, alamat, nomor WA, pengaduan | Akses dibatasi peran dan kepemilikan, tidak muncul di log aplikasi |
| Internal | Iuran per KK, buku kas rinci | Hanya pengurus terkait, sedangkan warga melihat milik sendiri |
| Publik untuk warga | Statistik agregat, pengumuman, kalender, laporan kas terbit | Semua akun yang login |

## 2. Enkripsi field (NIK, No. KK)

| Aspek | Keputusan |
|---|---|
| Algoritma | AES-256-GCM, IV 12 byte acak per nilai |
| Kunci | `DATA_ENCRYPTION_KEY` (32 byte, base64), **terpisah** dari `APP_KEY` |
| Format simpan | `v1:<key_id>:<base64(iv‖ciphertext‖tag)>`. `key_id` disertakan agar rotasi kunci dapat dilakukan |
| Implementasi | `App\Domain\Shared\Crypto\FieldEncrypter` dibangun di atas `Illuminate\Encryption\Encrypter` dengan cipher `aes-256-gcm` dan kunci khusus. Dipakai lewat custom cast `EncryptedIdentifier` |
| Blind index | `HMAC-SHA256(BLIND_INDEX_KEY, normalize(nilai))` dalam bentuk hex 64 karakter. `normalize` = hapus spasi/non-digit dan pastikan 16 digit |
| Kunci blind index | `BLIND_INDEX_KEY` (32 byte), terpisah dari kunci enkripsi. **Tidak boleh dirotasi** tanpa menghitung ulang seluruh index |
| Pencarian | Hanya exact match: input dinormalisasi, di-HMAC, lalu dicari di `*_bidx`. Tidak ada pencarian sebagian NIK |
| Tampilan | Default termasking (`•••• •••• •••• 0001`, memakai `*_last4`). Membuka nilai lengkap membutuhkan aksi eksplisit, tercatat di audit `*.nik_revealed` / `*.kk_revealed` |
| Rotasi kunci data | Artisan `nusawarga:crypto:rotate` membaca nilai dengan kunci lama (`DATA_ENCRYPTION_KEY_PREVIOUS`) dan menulis ulang dengan kunci baru secara bertahap |

Catatan jadwal: skema kolom (`*_encrypted`, `*_bidx`, `*_last4`) dan cast sudah dipakai sejak **iterasi 1**. Pekerjaan iterasi 2 (WBS 1.4.10.3) meliputi enkripsi file, rotasi kunci, verifikasi bahwa tidak ada plaintext di database atau dump, dan uji.

**Kunci tidak pernah** masuk Git, log, backup database, atau respons ke klien. Kunci disimpan di `.env` production dengan izin `600` dan **dicadangkan terpisah** dari backup data (lihat `operations.md`). Tanpa kunci, backup tidak berguna. Kunci yang bocor bersama backup sama dengan backup tanpa enkripsi.

## 3. File upload

| Aturan | Nilai |
|---|---|
| Lokasi | `storage/app/private/<modul>/<yyyy>/<mm>/<ulid>.<ext>`, tidak pernah di `public/` |
| Validasi tipe | `mimes` + deteksi isi (`finfo`). Gambar di-decode ulang dengan Intervention Image, sehingga metadata EXIF (termasuk lokasi GPS) terbuang |
| Ukuran | Lampiran surat & nota ≤ 2 MB, foto pengaduan & kegiatan ≤ 5 MB (sebelum resize), gambar pengumuman ≤ 2 MB |
| Jumlah | Lampiran surat ≤ 3, foto pengaduan ≤ 3, foto kegiatan ≤ 10 per dokumentasi |
| Enkripsi | Lampiran surat dan nota kas dienkripsi dengan `FieldEncrypter` (file ≤ 2 MB, diproses di memori). Foto pengumuman dan kegiatan tidak dienkripsi tetapi tetap privat |
| Akses | Route `GET /files/{modul}/{public_id}` dengan Policy pemilik resource. Respons `Content-Disposition: attachment` untuk PDF, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store` |
| PDF dari pengguna | Tidak pernah dirender di server, hanya disimpan dan diunduh |

## 4. Konten HTML (templat surat, pengumuman)

- Disanitasi dengan HTMLPurifier (allowlist: `p, br, strong, em, u, ol, ul, li, table, tr, td, th, h3, h4, span[style=text-align]`), tanpa `script`, `style` bebas, `iframe`, `img` eksternal, maupun atribut `on*`.
- Placeholder `{{key}}` divalidasi terhadap daftar yang dikenal saat templat disimpan. Saat render, **nilai di-escape** (`e()`) sebelum disisipkan. Templat tidak pernah dieksekusi sebagai Blade atau PHP.

## 5. Audit log

- Ditulis oleh `AuditLogger` di setiap Action, dan untuk event auth lewat listener `Login`, `Logout`, dan `Failed`.
- Field sensitif di `before`/`after` dimasking oleh daftar field per model.
- Append-only:
  - Trigger PostgreSQL menolak `UPDATE`/`DELETE`.
  - User DB aplikasi hanya diberi `INSERT, SELECT` pada `audit_logs`.
- Retensi permanen. Ukuran untuk satu RT kecil, dan index sudah tersedia.

## 6. Header & transport

| Header | Nilai |
|---|---|
| Strict-Transport-Security | `max-age=31536000; includeSubDomains` (production) |
| Content-Security-Policy | `default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'` (disesuaikan dengan build Vite) |
| X-Frame-Options | `DENY` |
| X-Content-Type-Options | `nosniff` |
| Referrer-Policy | `strict-origin-when-cross-origin` |
| Permissions-Policy | `camera=(), microphone=(), geolocation=()` |

Header-header ini dipasang oleh middleware `SecurityHeaders`. TLS diterminasi di Nginx host (Let's Encrypt, mode Docker) atau di Cloudflare Edge lewat Cloudflare Tunnel (mode Podman/Traefik). Penanganan header reverse proxy diatur lewat variabel `.env` (`TRUSTED_PROXIES`, `TRUST_CLOUDFLARE_HEADERS`, `APP_FORCE_HTTPS`).

## 7. Log aplikasi & error

- `APP_DEBUG=false` di staging dan production, sehingga halaman error tidak menampilkan stack trace.
- Log tidak memuat NIK/No. KK, sandi, token sesi, isi pesan WA, maupun kredensial provider. Pengecualian yang membawa data sensitif dibersihkan sebelum dicatat.
- Rotasi log harian, simpan 14 hari.

## 8. Ancaman utama & mitigasi

| Ancaman | Mitigasi |
|---|---|
| IDOR (mengakses data KK lain lewat ID) | ULID publik, Policy kepemilikan, respons 404 |
| Brute force login | Rate limit, pesan seragam, audit login gagal |
| Kebocoran database atau backup | Enkripsi NIK/KK dan lampiran, backup terenkripsi, kunci terpisah |
| Penyalahgunaan oleh orang dalam | RBAC ketat, audit akses sensitif, Ketua dapat melihat audit |
| XSS lewat templat atau pengumuman | HTMLPurifier, escape nilai, CSP |
| Upload berbahaya | Deteksi isi, re-encode gambar, disk privat, nama acak, `nosniff` |
| Race condition (nomor surat, pembayaran ganda, inventaris) | `FOR UPDATE` dan unique/partial index di DB |
| Manipulasi angka keuangan | Kas append-only, void dan pembalik alih-alih edit, kunci bulan, snapshot laporan |
