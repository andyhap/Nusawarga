# PRD Backend — Nusawarga (Portal Elektronik RT 66 Sangatta Utara)

| Komponen | Keterangan |
|---|---|
| Sumber | Project Charter & WBS Revisi 1 (`docs/Project Charter & WBS (Revisi 1) - Nusawarga RT 66 Sangatta Utara.pdf`) dan keputusan tim tanggal 9 Desember 2026 |
| Cakupan dokumen | Kebutuhan sisi server: data, aturan bisnis, otorisasi, integrasi, keamanan, dan operasional |
| PIC backend | Hikmal (Back-end Programmer) |
| Rancangan teknis | `docs/system-design/` |
| Status | Draf 1, menunggu review tim |

Konvensi penulisan:
- **ID kebutuhan** `FR-<MODUL>-<nn>` (fungsional) dan `NFR-<nn>` (non-fungsional).
- Kolom **WBS** merujuk ke kode paket kerja. Kolom **It.** menunjukkan iterasi (1 = Minggu 5–9, 2 = Minggu 10–12).
- Kata **wajib** berarti harus ditegakkan di server, bukan hanya di UI.

---

## 1. Latar belakang dan tujuan

Saat ini layanan surat, pendataan warga, pencatatan iuran, dan penyampaian informasi di RT 66 masih manual. Nusawarga memusatkan semua itu dalam satu aplikasi web.

Tujuan backend:
1. Menyediakan **satu sumber kebenaran** untuk data kependudukan. Modul lain merujuk ke data ini dan tidak menyalinnya.
2. Menegakkan alur kerja (surat, iuran, kas, pengaduan, peminjaman) beserta jejak audit yang tidak dapat diubah.
3. Melindungi data sensitif (NIK, No. KK, data bansos, lampiran) dengan RBAC dan enkripsi.
4. Mengirim notifikasi WhatsApp otomatis untuk status pengajuan dokumen.

Kriteria keberhasilan (Charter §10) yang bergantung pada backend:
- Warga dapat mengajukan minimal satu jenis surat dan menerima notifikasi otomatis.
- Statistik penduduk dan kegiatan dapat diakses warga tanpa bertanya ke pengurus.
- Laporan kas dan iuran dapat dilihat warga secara transparan.

## 2. Aktor dan peran

| Peran | Pemegang | Ringkasan wewenang |
|---|---|---|
| Warga | Satu akun per KK, dipegang kepala keluarga | Mengajukan surat, melihat informasi, melihat iuran KK sendiri dan laporan kas, membuat pengaduan dan peminjaman, mengajukan perubahan data KK |
| Sekretaris | Akun KK pengurus + peran Sekretaris | Mengelola data warga, membuat akun KK, memverifikasi dan mencetak surat, mengelola templat, pengumuman, kalender, dan arsip, menangani pengaduan dan peminjaman, mengelola bansos |
| Bendahara | Akun KK pengurus + peran Bendahara | Mengelola jenis iuran dan tarif (draf), mencatat pembayaran, mencatat kas, mengajukan laporan bulanan |
| Ketua RT | Akun KK pengurus + peran Ketua (tepat satu) | Menyetujui atau menolak surat, menetapkan peran pengurus, menyetujui tarif dan laporan kas, mengelola bansos, melihat dashboard; dapat juga mengelola templat, pengumuman, pengaduan, dan peminjaman |
| RW/Desa | Tidak punya akun | Statusnya hanya dicatat secara informatif oleh pengurus |
| Admin teknis | Tidak punya akun aplikasi | Hanya lewat perintah artisan di server (bootstrap, pemulihan) |

Satu akun dapat memiliki beberapa peran, misalnya Warga + Bendahara. Matriks izin lengkap ada di `docs/system-design/authorization.md`.

## 3. Ruang lingkup

**Termasuk:** 10 modul WBS 1.4, yaitu basis data warga, administrasi dokumen, bansos, informasi & komunikasi, iuran & keuangan, pengaduan, inventaris, dashboard, notifikasi WhatsApp, serta keamanan & privasi. Ditambah hosting, staging, dan backup (1.6.1, 1.4.10.4).

**Tidak termasuk:**
- Integrasi Dukcapil/Desa.
- Approval atau tanda tangan digital RW/Desa.
- Cetak mandiri dokumen resmi oleh warga.
- Payment gateway.
- Akuntansi lengkap.
- WhatsApp di luar status dokumen (pengingat iuran, broadcast, OTP).
- Aplikasi mobile native atau API publik.
- Multi-RT.
- Forum.
- 2FA (direncanakan untuk iterasi lanjutan).

---

## 4. Kebutuhan fungsional

### 4.1 Akun, autentikasi, dan peran (WBS 1.4.1.4, 1.4.10.1, 1.4.10.2)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-AUTH-01 | Login dengan **username** dan kata sandi. Tidak ada registrasi publik. | Username unik tanpa membedakan huruf besar/kecil. Kredensial salah selalu menghasilkan pesan yang sama ("username atau kata sandi salah"). | 1.4.1.4 | 1 |
| FR-AUTH-02 | Pembatasan percobaan login | Maksimal 5 kali gagal per 15 menit per kombinasi username + IP, dan 20 kali per 15 menit per IP. Percobaan gagal tercatat di audit log. | 1.4.10.2 | 1 |
| FR-AUTH-03 | Akun KK dibuat oleh Sekretaris (atau lewat impor) dengan **kata sandi sementara** | Akun berstatus `must_change_password`. Setelah login, pengguna dipaksa mengganti sandi sebelum bisa mengakses halaman lain. | 1.4.1.4 | 1 |
| FR-AUTH-04 | Reset kata sandi oleh pengurus (Sekretaris/Ketua) | Pengurus membuat sandi sementara baru. Semua sesi akun tersebut dicabut. Tidak ada reset mandiri lewat email atau WhatsApp. | 1.4.1.4 | 1 |
| FR-AUTH-05 | Kebijakan kata sandi | Warga minimal 6 karakter, akun berperan pengurus minimal 8 karakter, maksimal 72 byte. Saat akun diberi peran pengurus, `must_change_password` diaktifkan. | 1.4.10.1 | 1 |
| FR-AUTH-06 | Masa sesi | Akun yang hanya berperan warga: 30 hari. Akun berperan pengurus: logout otomatis setelah 8 jam tidak aktif. Sesi disimpan di server dan dapat dicabut. | 1.4.10.2 | 1 |
| FR-AUTH-07 | Ganti sandi sendiri | Wajib memasukkan sandi lama. Sesi lain milik akun tersebut dicabut. | 1.4.1.4 | 1 |
| FR-AUTH-08 | Ketua menetapkan dan mencabut peran Sekretaris/Bendahara | Hanya Ketua yang bisa. Perubahan tercatat di audit log. | 1.4.10.1 | 1 |
| FR-AUTH-09 | Serah terima peran Ketua | Ketua aktif menetapkan Ketua baru dan perannya sendiri otomatis dicabut dalam satu transaksi. Database menjamin **tepat satu** Ketua. | 1.4.10.1 | 1 |
| FR-AUTH-10 | Bootstrap dan pemulihan lewat artisan | `nusawarga:ketua:assign` membuat atau menetapkan Ketua. Hanya bisa dijalankan di server dan tercatat di audit log. | 1.4.10.1 | 1 |
| FR-AUTH-11 | Nonaktifkan akun | Akun nonaktif tidak bisa login dan sesinya dicabut. Ketua aktif tidak bisa dinonaktifkan. | 1.4.10.1 | 1 |
| FR-AUTH-12 | Pengalihan akun KK | Saat kepala keluarga berganti (meninggal/pindah), akun tetap terikat ke KK. Sekretaris menetapkan kepala keluarga baru, memperbarui nomor WA, dan mereset sandi. Riwayat KK tetap utuh. | 1.4.1.4 | 1 |

### 4.2 Basis data warga (WBS 1.4.1)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-WRG-01 | Menyimpan KK: No. KK, alamat lengkap (alamat bebas, RT/RW, kelurahan, kecamatan, kabupaten, provinsi, kode pos), status domisili (**tetap** atau **pendatang**), nomor WhatsApp, tanggal terdaftar, dan status KK | No. KK ganda ditolak. No. KK tersimpan terenkripsi. | 1.4.1.1 | 1 |
| FR-WRG-02 | Menyimpan anggota keluarga: NIK, nama, tempat dan tanggal lahir, jenis kelamin, agama, status perkawinan, pendidikan, pekerjaan, kewarganegaraan, golongan darah, hubungan dalam keluarga, nama ayah dan ibu | NIK ganda ditolak di seluruh basis data. NIK tersimpan terenkripsi. | 1.4.1.1 | 1 |
| FR-WRG-03 | Satu KK punya tepat satu kepala keluarga aktif | Ditegakkan oleh constraint database. | 1.4.1.1 | 1 |
| FR-WRG-04 | Pencarian warga oleh pengurus | Berdasarkan nama (sebagian) atau alamat, atau NIK/No. KK lengkap (exact match lewat blind index). Pencarian NIK/No. KK dikirim di body `POST`, tidak pernah di URL, agar tidak tercatat di log akses. Hasil dibatasi dengan paginasi. | 1.4.1.1 | 1 |
| FR-WRG-05 | Sekretaris menambah dan mengubah data KK dan anggota | Setiap perubahan tercatat di audit log (nilai sebelum dan sesudah, field sensitif dimasking). | 1.4.1.3 | 1 |
| FR-WRG-06 | Mutasi penduduk: kelahiran, kematian, pindah keluar, pindah masuk, pindah KK (pecah KK) | Mutasi dicatat sebagai peristiwa bertanggal. Anggota tidak pernah dihapus, statusnya menjadi Aktif, Pindah, atau Meninggal. | 1.4.1.3 | 1 |
| FR-WRG-07 | Warga mengajukan perubahan data KK sendiri | Pengajuan disimpan terpisah (status Menunggu, Disetujui, atau Ditolak). Data resmi baru berubah setelah Sekretaris menyetujui. Alasan penolakan wajib diisi. | 1.4.1.3 | 1 |
| FR-WRG-08 | Warga melihat data KK-nya sendiri | NIK dan No. KK ditampilkan termasking (mis. `•••• •••• •••• 0001`). Data KK lain tidak dapat diakses. | 1.4.1.4 | 1 |
| FR-WRG-09 | Impor data awal dari Excel/CSV | Ada templat kolom baku. Proses impor dijalankan dua tahap: **validasi dulu** (laporan kesalahan per baris: NIK/KK ganda, format salah, kepala keluarga ganda), lalu commit dalam satu transaksi. Akun KK dibuat sekaligus dengan username dan sandi sementara. Hasilnya bisa diunduh satu kali oleh Sekretaris. | 1.4.1.2 | 1 |
| FR-WRG-10 | Tidak menyimpan scan KTP/KK | Tidak ada endpoint unggah scan identitas. | 1.4.10.3 | 1 |

### 4.3 Administrasi dokumen (WBS 1.4.2)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-DOK-01 | Jenis surat dinamis | Sekretaris dan Ketua dapat langsung menambah, mengubah, dan menonaktifkan jenis surat (tanpa persetujuan). Seed awal berisi 5 jenis: Surat Pengantar, Keterangan Domisili, Keterangan Usaha, Pengantar Nikah, Keterangan Kematian. | 1.4.2.5 | 1 |
| FR-DOK-02 | Field tambahan per jenis | Field didefinisikan dengan atribut key, label, tipe (text, textarea, date, number, select), opsi, dan wajib/tidak. Isian divalidasi server sesuai definisi ini. | 1.4.2.5 | 1 |
| FR-DOK-03 | Templat isi surat berupa teks berformat dengan placeholder `{{...}}` | Placeholder yang dikenal: data pemohon, KK, field tambahan, dan meta surat. Placeholder tak dikenal ditolak saat menyimpan. HTML dibersihkan dengan allowlist. Nilai placeholder di-escape saat render. | 1.4.2.5 | 1 |
| FR-DOK-04 | Templat berversi | Setiap simpan menghasilkan versi baru. Surat yang sudah dicetak tetap merujuk versi yang dipakai saat dicetak. | 1.4.2.5 | 1 |
| FR-DOK-05 | Kebijakan lampiran per jenis | Pilihan: tidak ada, opsional, atau wajib. Maksimal 3 file, masing-masing ≤ 2 MB. Format JPG/PNG/PDF diperiksa dari isi file, bukan nama atau Content-Type. Disimpan terenkripsi. | 1.4.2.1 | 1 |
| FR-DOK-06 | Warga mengajukan surat untuk anggota KK-nya yang berstatus aktif | Data pemohon diambil dari basis data warga (tidak diketik ulang). Pemohon harus anggota KK akun tersebut. | 1.4.2.1 | 1 |
| FR-DOK-07 | Alur status sesuai §6.1 | Transisi yang tidak sah ditolak. Setiap transisi tercatat (pelaku, waktu, catatan). | 1.4.2.2 | 1 |
| FR-DOK-08 | Sekretaris memverifikasi data | Hasilnya: Diverifikasi, Perlu Perbaikan (catatan wajib), atau Ditolak (alasan wajib). | 1.4.2.2 | 1 |
| FR-DOK-09 | Ketua menyetujui atau menolak | Saat disetujui, **nomor surat otomatis** diberikan (§6.1). Saat ditolak, alasan wajib diisi. | 1.4.2.2 | 1 |
| FR-DOK-10 | Warga memperbaiki pengajuan berstatus Perlu Perbaikan lalu mengirim ulang | Pengajuan yang sama kembali ke status Diajukan. | 1.4.2.2 | 1 |
| FR-DOK-11 | Warga membatalkan pengajuan | Hanya bisa saat status Diajukan, Perlu Perbaikan, atau Diverifikasi. | 1.4.2.2 | 1 |
| FR-DOK-12 | Sekretaris mencetak PDF dari templat terisi otomatis | PDF dibuat server (A4). Pencetakan dan cetak ulang tercatat. Hanya pengurus yang dapat mengunduh PDF resmi. | 1.4.2.3 | 1 |
| FR-DOK-13 | Pratinjau warga | Mulai status Disetujui, warga dapat melihat pratinjau PDF ber-watermark "BUKAN DOKUMEN RESMI" yang tidak menampilkan area tanda tangan atau stempel. | 1.4.2.3 | 1 |
| FR-DOK-14 | Permintaan salinan | Warga memilih surat lama miliknya (status minimal Dicetak), lalu terbentuk pengajuan bertipe **salinan** yang merujuk surat asal, memakai nomor surat yang sama, dan melewati alur yang sama. | 1.4.2.3 | 1 |
| FR-DOK-15 | Status informatif "Diteruskan ke RW/Desa" | Pengurus dapat menandai surat yang sudah dicetak sebagai diteruskan (tanggal dan catatan). Penanda ini tidak memengaruhi alur utama. | 1.4.2.2 | 1 |
| FR-DOK-16 | Riwayat pengajuan per akun KK | Warga hanya melihat pengajuan KK-nya, beserta log status dari FR-DOK-07. | 1.4.2.4 | 1 |
| FR-DOK-17 | Format nomor surat dapat diatur Sekretaris | Token yang didukung: `{seq}` (atau `{seq:N}` untuk N digit dengan nol di depan), `{kode}`, `{bulan_romawi}`, `{tahun}`. Urutan unik per tahun dan di-reset setiap tahun. Tidak ada nomor ganda meski persetujuan terjadi bersamaan. | 1.4.2.2 | 1 |

### 4.4 Notifikasi (WBS 1.4.9)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-NTF-01 | Adapter WhatsApp | Antarmuka `WhatsAppSender` dengan driver `log` (dev/test) dan driver provider (dipilih lewat konfigurasi). Kredensial hanya ada di server. | 1.4.9.1 | 1 |
| FR-NTF-02 | WA otomatis saat status pengajuan menjadi **Siap Diambil**, **Ditolak**, atau **Perlu Perbaikan** | Pesan memuat jenis surat, nama pemohon, status, dan catatan atau alasan. **Pesan tidak memuat NIK atau No. KK.** Dikirim ke nomor WA KK. | 1.4.9.2 | 1 |
| FR-NTF-03 | Pengiriman lewat queue dengan retry | 3 percobaan dengan backoff (1, 5, 15 menit). Perubahan status tidak bergantung pada keberhasilan WA. | 1.4.9.1 | 1 |
| FR-NTF-04 | Log notifikasi WA | Status antri, terkirim, atau gagal; jumlah percobaan; error terakhir. Pengurus dapat menekan **kirim ulang** untuk pesan gagal. | 1.4.9.1 | 1 |
| FR-NTF-05 | Notifikasi in-app | Untuk warga: perubahan status surat, pengaduan, peminjaman, dan rilis laporan kas. Untuk pengurus: pengajuan baru yang menunggu tindakan. | 1.4.9.2 | 1 |

### 4.5 Bansos (WBS 1.4.3)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-BNS-01 | Master program bansos dan daftar kriteria per program | Dikelola oleh Ketua atau Sekretaris. | 1.4.3.1 | 1 |
| FR-BNS-02 | Status kelayakan per KK per program | Status: Diusulkan, Layak, Tidak Layak, atau Penerima. Disertai checklist kriteria terpenuhi dan catatan. Terhubung ke KK tanpa menyalin data kependudukan. | 1.4.3.1 | 1 |
| FR-BNS-03 | Akses terbatas | **Hanya Ketua dan Sekretaris** (setara) yang dapat melihat dan mengubah. Bendahara dan warga (termasuk untuk KK-nya sendiri) ditolak dengan 403/404. | 1.4.3.1 | 1 |
| FR-BNS-04 | Daftar dan laporan kelayakan | Dapat difilter per program dan status, dan dapat dicetak sebagai PDF. Perubahan tercatat di audit log. | 1.4.3.2 | 1 |
| FR-BNS-05 | Sistem tidak menentukan penerima secara otomatis | Tidak ada skor otomatis. | 1.4.3.1 | 1 |

### 4.6 Informasi & komunikasi (WBS 1.4.4)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-INF-01 | Pengumuman | Berisi judul, isi (teks berformat yang dibersihkan), satu gambar opsional, opsi sematkan (pin), tanggal terbit, dan tanggal kedaluwarsa opsional. Dibuat oleh Ketua atau Sekretaris. Warga melihat pengumuman aktif, yang disematkan di atas, lalu terbaru. | 1.4.4.1 | 1 |
| FR-INF-02 | Kalender kegiatan | Berisi judul, deskripsi, lokasi, waktu mulai dan selesai. Dibuat oleh Ketua atau Sekretaris. | 1.4.4.2 | 1 |
| FR-INF-03 | Konfirmasi kehadiran per KK | Pilihan Hadir atau Tidak Hadir, plus jumlah orang (1 sampai jumlah anggota aktif KK). Bisa diubah sampai kegiatan dimulai. Pengurus melihat rekapnya. | 1.4.4.2 | 1 |
| FR-INF-04 | Kontak darurat | Kategori (puskesmas, damkar, polisi, ambulans, lainnya), nama, telepon, dan alamat. Dapat dilihat semua warga dan dikelola pengurus. | 1.4.4.3 | 1 |
| FR-INF-05 | Statistik penduduk | Jumlah KK, jumlah jiwa aktif, jenis kelamin, kelompok umur, serta warga tetap dan pendatang. Dihitung langsung dari basis data warga (anggota aktif). Kategori berisi kurang dari 3 orang ditampilkan "<3". Hanya agregat, tanpa daftar nama. | 1.4.4.4 | 1 |
| FR-INF-06 | Arsip dokumentasi kegiatan | Untuk kegiatan yang sudah lewat, pengurus mengunggah catatan dan foto (maks. 10 foto, ≤ 5 MB, di-resize di server). Warga melihatnya per kegiatan. | 1.4.4.5 | 2 |

### 4.7 Iuran & keuangan (WBS 1.4.5)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-IUR-01 | Jenis iuran | Nama, pos kas, dan status aktif. Tarif bulanan tetap per KK. | 1.4.5.1 | 1 |
| FR-IUR-02 | Tarif berlaku mulai bulan tertentu dan berstatus Draf, lalu Disetujui atau Ditolak | Bendahara membuat draf. Tarif baru berlaku **setelah Ketua menyetujui**. Perubahan tarif tidak mengubah catatan pembayaran lama (nominal disimpan sebagai snapshot). | 1.4.5.1 | 1 |
| FR-IUR-03 | Pencatatan pembayaran oleh Bendahara | Data yang dicatat: KK, jenis iuran, satu atau beberapa bulan (termasuk bayar di muka), tanggal bayar, metode (tunai atau transfer), dan keterangan. Satu baris per KK × jenis × bulan dengan nominal = tarif bulan itu (lunas penuh, tanpa cicilan). Beberapa bulan dicatat dalam satu transaksi. | 1.4.5.2 | 1 |
| FR-IUR-04 | Tolak pembayaran ganda | Untuk KK × jenis × bulan yang sudah punya entri aktif, ditegakkan oleh partial unique index. | 1.4.5.2 | 1 |
| FR-IUR-05 | Keringanan | Entri bernominal Rp0 dengan keterangan wajib. Dihitung lunas, tetapi tidak membuat transaksi kas. | 1.4.5.2 | 1 |
| FR-IUR-06 | Koreksi: **void + entri pengganti** | Entri dibatalkan dengan alasan wajib. Transaksi kasnya dibalik otomatis dengan entri pembalik bertanggal hari ini. Entri asli tidak pernah dihapus. | 1.4.5.2 | 1 |
| FR-IUR-07 | Pembayaran otomatis masuk buku kas | Dalam transaksi database yang sama, tercatat satu entri kas masuk per transaksi pembayaran pada pos sesuai jenis iuran. | 1.4.5.3 | 1 |
| FR-IUR-08 | Awal penagihan | Setiap KK punya bulan mulai tagihan, default = maks(bulan mulai sistem, bulan KK terdaftar). Bendahara dapat memundurkannya untuk memasukkan **tunggakan lama** dari buku manual. | 1.4.5.4 | 1 |
| FR-IUR-09 | Rekap tunggakan | Untuk setiap KK aktif × jenis: bulan wajib = bulan mulai tagihan s.d. bulan berjalan, dikurangi bulan yang punya entri aktif. Nominal tunggakan = jumlah tarif yang berlaku per bulan. Totalnya sama dengan hasil perhitungan dari catatan pembayaran. | 1.4.5.4 | 1 |
| FR-IUR-10 | Warga melihat status iuran KK sendiri | Per jenis dan bulan: lunas, keringanan, atau belum. | 1.4.5.5 | 1 |
| FR-KAS-01 | Entri kas manual (pemasukan lain dan pengeluaran) | Tanggal, arah, nominal (> 0), pos, kategori, keterangan, dan foto nota opsional (JPG/PNG/PDF ≤ 2 MB). Hanya Bendahara yang dapat mencatat. | 1.4.5.3 | 1 |
| FR-KAS-02 | Saldo otomatis | Saldo total dan saldo per pos dihitung dari entri kas, tidak disimpan sebagai angka yang bisa diedit. | 1.4.5.3 | 1 |
| FR-KAS-03 | Entri kas tidak dapat diubah atau dihapus | Koreksi dilakukan dengan entri pembalik. | 1.4.5.3 | 1 |
| FR-KAS-04 | Laporan bulanan | Bendahara mengajukan laporan bulan X, lalu bulan X **terkunci**. Ketua menyetujui (laporan terbit untuk warga) atau menolak dengan catatan (kunci dibuka). Laporan berisi saldo awal, pemasukan dan pengeluaran per pos dan kategori, saldo akhir, serta persentase KK lunas. Angka laporan disimpan sebagai snapshot saat disetujui. | 1.4.5.5 | 1 |
| FR-KAS-05 | Bulan terkunci menolak entri kas baru bertanggal di bulan itu | Koreksi untuk bulan terkunci dicatat di bulan berjalan. | 1.4.5.5 | 1 |
| FR-KAS-06 | Warga melihat laporan bulanan yang sudah terbit | Tanpa identitas per KK kecuali status iuran KK-nya sendiri. | 1.4.5.5 | 1 |

### 4.8 Pengaduan (WBS 1.4.6)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-ADU-01 | Warga mengirim pengaduan | Kategori, judul, deskripsi, lokasi teks, dan maksimal 3 foto (≤ 5 MB, di-resize). Tidak anonim; pelapor selalu tercatat. | 1.4.6.1 | 2 |
| FR-ADU-02 | Visibilitas | Default hanya KK pelapor dan pengurus yang dapat melihat. Pengurus dapat menandai pengaduan sebagai **publik**; warga lain lalu melihatnya **tanpa identitas pelapor**. | 1.4.6.1 | 2 |
| FR-ADU-03 | Status | Diterima → Diproses → Selesai, atau Ditolak. Setiap perubahan wajib disertai tanggapan dan boleh dilampiri foto penyelesaian. Riwayat lengkap terlihat oleh pelapor. | 1.4.6.2 | 2 |

### 4.9 Inventaris (WBS 1.4.7)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-INV-01 | Data barang | Nama, deskripsi, jumlah unit, kondisi, dan status aktif. Dikelola pengurus. Warga melihat ketersediaan per tanggal. | 1.4.7.1 | 2 |
| FR-INV-02 | Pengajuan peminjaman | Barang, jumlah, tanggal mulai dan selesai, serta keperluan. Gratis. | 1.4.7.2 | 2 |
| FR-INV-03 | Tolak bentrok | Pengajuan atau persetujuan ditolak bila jumlah yang dipinjam pada rentang tanggal yang beririsan (status Disetujui/Dipinjam) ditambah jumlah yang diminta melebihi total unit. Pengecekan dilakukan di dalam transaksi dengan row lock. | 1.4.7.2 | 2 |
| FR-INV-04 | Alur | Diajukan → Disetujui/Ditolak → Dipinjam → Dikembalikan (kondisi saat kembali dan catatan). Warga dapat membatalkan selama status masih Diajukan atau Disetujui (belum dipinjam); pengurus juga dapat membatalkan yang Disetujui. Diputuskan oleh Sekretaris atau Ketua. | 1.4.7.2 | 2 |

### 4.10 Dashboard Ketua (WBS 1.4.8)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-DSB-01 | Ringkasan pengajuan surat per status | Angka identik dengan data modul dokumen (memakai query service yang sama). | 1.4.8.1 | 2 |
| FR-DSB-02 | Ringkasan kas dan iuran | Saldo kas, persentase KK lunas bulan berjalan, dan total tunggakan. Dihitung oleh service modul iuran/kas, bukan logika baru. | 1.4.8.2 | 2 |
| FR-DSB-03 | Ringkasan statistik penduduk | Memanggil service statistik FR-INF-05. | 1.4.8.3 | 2 |

### 4.11 Keamanan & privasi (WBS 1.4.10)

| ID | Kebutuhan | Kriteria penerimaan | WBS | It. |
|---|---|---|---|---|
| FR-SEC-01 | RBAC di server untuk setiap aksi | Setiap route dan aksi melewati Policy/Gate sesuai matriks `authorization.md`. Akses tidak sah ditolak (403, atau 404 untuk resource milik KK lain). | 1.4.10.2 | 1 |
| FR-SEC-02 | Enkripsi NIK dan No. KK | Disimpan dengan AES-256-GCM dan kunci data khusus. Disertai blind index HMAC-SHA256 untuk keunikan dan pencarian exact match. | 1.4.10.3 | 1 (skema), 2 (finalisasi) |
| FR-SEC-03 | Enkripsi lampiran sensitif | Lampiran surat dan nota dienkripsi saat disimpan dan didekripsi hanya lewat route yang terotorisasi. | 1.4.10.3 | 2 |
| FR-SEC-04 | Audit log append-only permanen | Mencatat pelaku, waktu, aksi, entitas, nilai sebelum/sesudah (dimasking), IP, user agent, login dan logout, login gagal, serta akses data sensitif (membuka NIK lengkap, unduh lampiran, cetak). Tidak dapat diubah atau dihapus dari aplikasi. | 1.4.10.2 | 1 |
| FR-SEC-05 | Backup harian terenkripsi ke lokasi offsite | Retensi 7 harian, 4 mingguan, 1 bulanan. Minimal satu kali uji pemulihan sebelum UAT. | 1.4.10.4 | 2 |

---

## 5. Kebutuhan non-fungsional

| ID | Kebutuhan |
|---|---|
| NFR-01 | **Stack:** Laravel 13, PHP 8.4, Inertia 3, Vue 3 + TypeScript, PostgreSQL. Monolit, tanpa API publik. |
| NFR-02 | **Kinerja:** untuk skala satu RT (± ratusan KK), halaman daftar dimuat ≤ 1 detik di server. Semua daftar dipaginasi (default 20, maks. 100). |
| NFR-03 | **Ringan untuk HP:** gambar unggahan di-resize di server (sisi terpanjang 1600 px), respons Inertia hanya membawa field yang ditampilkan. |
| NFR-04 | **Integritas:** aturan penting ditegakkan oleh constraint database (unik, check, FK, partial unique), tidak hanya oleh validasi aplikasi. Operasi multi-langkah dibungkus transaksi. |
| NFR-05 | **Privasi:** data minimum ditampilkan sesuai peran. NIK/No. KK termasking secara default. Log aplikasi dan pesan WA tidak memuat NIK/No. KK, sandi, atau token. |
| NFR-06 | **Keamanan transport:** HTTPS wajib (HSTS), cookie `Secure`, `HttpOnly`, `SameSite=Lax`, CSRF bawaan Laravel, header keamanan (CSP, X-Frame-Options, Referrer-Policy). |
| NFR-07 | **Upload:** validasi tipe dari isi file, batas ukuran, nama file diganti acak, disimpan di disk privat (di luar `public/`), diakses lewat route berotorisasi. |
| NFR-08 | **Ketersediaan:** cukup satu VPS. RPO ≤ 24 jam (backup harian), RTO ≤ 1 hari kerja (prosedur pemulihan terdokumentasi). |
| NFR-09 | **Kualitas:** feature test Pest untuk setiap aturan bisnis dan setiap sel matriks RBAC yang kritis. Larastan dan Pint lulus di CI. |
| NFR-10 | **Lingkungan:** local, staging (data dummy), dan production, dengan Docker Compose yang sama. |
| NFR-11 | **Bahasa:** pesan validasi dan error berbahasa Indonesia. Error server tidak membocorkan stack trace di production. |
| NFR-12 | **Zona waktu:** `Asia/Makassar` (WITA). Uang disimpan sebagai bilangan bulat rupiah (`bigint`). |

## 6. Aturan alur (ringkas)

Detail state machine ada di `docs/system-design/workflows.md`.

### 6.1 Pengajuan surat

```
Diajukan ──(Sekretaris)──> Diverifikasi ──(Ketua)──> Disetujui ──(Sekretaris cetak)──> Dicetak ──> Siap Diambil ──> Diambil
   │  ▲                        │                        
   │  └── Perlu Perbaikan <────┘ (Sekretaris; warga kirim ulang)
   ├──(Sekretaris)──> Ditolak        Diverifikasi ──(Ketua)──> Ditolak
   └──(warga)──> Dibatalkan  (juga dari Perlu Perbaikan / Diverifikasi)
Penanda informatif: "Diteruskan ke RW/Desa" (setelah Dicetak)
WA: Perlu Perbaikan, Ditolak, Siap Diambil
```

Nomor surat diberikan saat Ketua menyetujui. Salinan memakai nomor surat asal.

### 6.2 Iuran → kas → laporan

```
Tarif: Draf ──(Ketua)──> Disetujui | Ditolak
Pembayaran (aktif) ──> entri kas masuk (otomatis)
Void pembayaran ──> entri kas pembalik (tanggal hari ini) + entri pengganti (opsional)
Laporan bulan X: Draf ──(Bendahara ajukan; bulan X terkunci)──> Diajukan ──(Ketua)──> Terbit | Ditolak (kunci dibuka)
```

## 7. Asumsi

1. **Verifikasi surat hanya oleh Sekretaris.** Jika Sekretaris berhalangan, Ketua tidak menggantikannya di sistem. Ketua dapat menetapkan Sekretaris lain.
2. Ketua boleh menyetujui pengajuan dari KK-nya sendiri. Persetujuan itu tercatat di audit log dan tidak dibatasi sistem.
3. Nomor WhatsApp yang tersimpan adalah nomor kepala keluarga dan dinormalisasi ke format `62…`.
4. Jumlah KK di RT 66 ± ratusan, sehingga tidak dibutuhkan cache terdistribusi atau Redis. Queue dan cache memakai database.
5. Saat penagihan dimulai, tarif yang berlaku untuk bulan-bulan lama (termasuk tunggakan lama) diinput Bendahara sebagai tarif berlaku-mulai, lalu disetujui Ketua.

## 8. Hal yang masih terbuka (bukan keputusan backend)

| No | Hal | Pemilik |
|---|---|---|
| 1 | Penyedia dan biaya WhatsApp API | PM (Athalla) + Ketua RT |
| 2 | Sinkronisasi jadwal di dokumen: mulai pengembangan Minggu 4 atau 5, target selesai 4, 18, atau 25 Desember | PM (Athalla) |
| 3 | Penyedia VPS dan nama domain yang dibeli (sudah diputuskan: VPS dan domain dibeli sendiri, backup ke Cloudflare R2; lihat `decisions.md`) | PM + Hikmal |
| 4 | Format resmi kop surat dan isi kelima templat awal | Faiz + Ketua RT |
| 5 | Teks instruksi pengambilan surat (jam dan lokasi), disimpan di `app_settings.pickup_instructions` | Ketua RT + Sekretaris |

## 9. Penelusuran ke WBS

| Modul WBS | Kebutuhan |
|---|---|
| 1.4.1 Basis Data Warga | FR-WRG-01…10, FR-AUTH-03/04/12 |
| 1.4.2 Administrasi Dokumen | FR-DOK-01…17 |
| 1.4.3 Bansos | FR-BNS-01…05 |
| 1.4.4 Informasi & Komunikasi | FR-INF-01…06 |
| 1.4.5 Iuran & Keuangan | FR-IUR-01…10, FR-KAS-01…06 |
| 1.4.6 Pengaduan | FR-ADU-01…03 |
| 1.4.7 Inventaris | FR-INV-01…04 |
| 1.4.8 Dashboard | FR-DSB-01…03 |
| 1.4.9 Notifikasi WA | FR-NTF-01…05 |
| 1.4.10 Keamanan & Privasi | FR-AUTH-*, FR-SEC-01…05 |
| 1.6.1 Hosting/Staging | NFR-08, NFR-10 |
