# Kebijakan Keamanan

Nusawarga menyimpan data kependudukan seperti NIK, No. KK, nama, alamat, dan nomor WhatsApp warga. Celah keamanan di aplikasi ini bisa membocorkan data pribadi orang sungguhan, jadi laporkan secara privat dan jangan lewat issue publik.

## Versi yang didukung

Perbaikan keamanan hanya dibuat untuk branch `main`. Belum ada rilis bernomor versi.

## Cara melaporkan celah

1. Buka tab **Security** di repositori ini, lalu pilih **Report a vulnerability** (GitHub private vulnerability reporting). Laporan ini hanya terlihat oleh pengelola repositori.
2. Tulis langkah reproduksi, halaman atau route yang terdampak, peran akun yang dipakai (Warga, Sekretaris, Bendahara, atau Ketua RT), dan dampak yang Anda perkirakan.
3. Pakai data fiktif saja. Jangan lampirkan NIK, No. KK, nama, atau nomor telepon warga asli, termasuk di tangkapan layar dan log.

Jangan membuka issue, pull request, atau diskusi publik tentang celah yang belum diperbaiki.

## Yang termasuk lingkup

- Akses ke data KK lain atau ke aksi di luar hak peran (otorisasi, IDOR).
- Kebocoran NIK, No. KK, lampiran surat, nota kas, atau foto pengaduan dalam bentuk yang tidak dimasking atau tidak terenkripsi.
- Celah autentikasi dan sesi: bypass login, bypass ganti sandi wajib, fiksasi atau pembajakan sesi.
- XSS, CSRF, SQL injection, path traversal, atau unggahan file yang lolos validasi.
- Perubahan atau penghapusan baris `audit_logs` dan `cash_entries` yang seharusnya append-only.
- Kunci, kata sandi, atau token yang ikut masuk ke repositori, arsip backup, atau log.

## Yang di luar lingkup

- Instalasi pihak lain yang salah konfigurasi, misalnya `APP_DEBUG=true` di production, kunci enkripsi yang dibagikan, atau database yang terbuka ke internet.
- Serangan yang memerlukan akses fisik ke perangkat korban atau akses root ke server.
- Pengujian beban atau serangan DoS terhadap instalasi yang sedang dipakai warga.
- Temuan dari pemindai otomatis tanpa bukti dampak.

## Untuk pengelola instalasi

Bila Anda menjalankan Nusawarga untuk RT Anda sendiri, ikuti [docs/system-design/security.md](docs/system-design/security.md) dan runbook di [docs/runbooks/](docs/runbooks/). Simpan `APP_KEY`, `DATA_ENCRYPTION_KEY`, `BLIND_INDEX_KEY`, dan `BACKUP_ARCHIVE_PASSWORD` di luar repositori dan di luar arsip backup. Kunci enkripsi yang hilang membuat NIK, No. KK, dan file privat tidak bisa dibaca lagi.
