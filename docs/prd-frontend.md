# PRD Frontend — Nusawarga RT 66 Sangatta Utara

Dokumen ini menjelaskan **apa yang dilihat dan dilakukan pengguna** di layar. Aturan bisnis, data, dan izin tetap ditentukan oleh `prd-backend.md` dan `system-design/`. Bila dokumen ini terasa bertentangan dengan dokumen backend, yang berlaku adalah dokumen backend, lalu tanyakan.

- Kontrak data per halaman (props, form, flag izin): `system-design/pages.md`.
- Urutan pengerjaan: `backlog-frontend.md`.
- ID layar memakai format `FE-<MODUL>-<nn>` dan selalu menyebut `FR-*` yang dicakup.

## 1. Prinsip

1. **Server yang memutuskan.** Frontend tidak menghitung tunggakan, saldo, status berikutnya, atau izin. Semua sudah dikirim sebagai props. Tombol aksi hanya tampil bila flag `can.*` dari server bernilai `true`.
2. **Mulai dari layar HP.** Mayoritas warga membuka lewat HP, sering dengan koneksi seluler. Layar dirancang untuk lebar 360 px lebih dulu, lalu diperluas untuk laptop pengurus.
3. **Bahasa sederhana.** Teks UI berbahasa Indonesia sehari-hari, memakai istilah baku di §6. Tidak ada istilah teknis seperti "submit", "error 422", atau "null".
4. **Tidak ada data sensitif yang bocor ke browser.** NIK dan No. KK hanya datang dalam bentuk termasking kecuali pengurus menekan "Lihat lengkap". Tidak ada data pribadi di URL, `localStorage`, atau `console.log`.
5. **Satu pola untuk satu masalah.** Badge status, format uang, konfirmasi, dan form memakai komponen bersama (§5), tidak dibuat ulang per halaman.

## 2. Pengguna dan perangkat

| Pengguna | Perangkat utama | Kebutuhan utama |
|---|---|---|
| Warga (kepala keluarga) | HP Android kelas menengah ke bawah | Ajukan surat, cek status, lihat iuran, baca pengumuman |
| Sekretaris | HP dan laptop | Verifikasi surat, kelola data warga, cetak PDF |
| Bendahara | HP dan laptop | Catat pembayaran cepat, buku kas, laporan bulanan |
| Ketua RT | HP | Setujui surat dan laporan, lihat dashboard |

Asumsi target: halaman pertama sudah bisa dipakai dalam ± 3 detik di koneksi 4G yang lemah. Bundle JS dipecah per halaman (bawaan Inertia + Vite).

## 3. Tampilan visual

Belum ada desain UI. Keputusan untuk v1:

- Memakai **komponen bawaan starter kit Laravel Vue** (shadcn-vue + Tailwind CSS + ikon Lucide) dengan tema netral bawaannya. Tidak ada tahap Figma terpisah; layar dirancang langsung di kode dengan pola di §5.
- Satu warna aksen untuk aksi utama. Warna status mengikuti tabel §7 dan selalu disertai teks, tidak hanya warna.
- Tidak ada mode gelap dan tidak ada PWA/offline di v1.
- Logo dan nama "Nusawarga — RT 66" di header. Kop surat hanya muncul di PDF (urusan backend).

Bila nanti ada desain, perubahan cukup di komponen bersama dan tema Tailwind, bukan di setiap halaman.

## 4. Navigasi dan layout

### 4.1 Layout

| Layout | Dipakai untuk | Isi |
|---|---|---|
| `GuestLayout` | Login | Kartu form di tengah, nama aplikasi |
| `AppLayout` | Semua halaman setelah login | Header (nama, lonceng notifikasi, menu akun), navigasi, area konten, toast flash |

Navigasi di HP: **bar bawah** berisi 4 menu warga + tombol "Menu" yang membuka laci berisi menu lainnya dan menu pengurus. Di layar ≥ 1024 px: **sidebar kiri**.

### 4.2 Menu per peran

Satu akun bisa punya beberapa peran. Menu digabung, tanpa perlu berpindah mode. Grup "Pengurus" hanya muncul bila akun punya peran pengurus, dan isinya mengikuti peran.

| Grup | Menu | W | S | B | K |
|---|---|---|---|---|---|
| Utama | Beranda (pengumuman) | ✔ | ✔ | ✔ | ✔ |
| | Surat Saya | ✔ | ✔ | ✔ | ✔ |
| | Iuran Saya | ✔ | ✔ | ✔ | ✔ |
| | Keluarga Saya | ✔ | ✔ | ✔ | ✔ |
| Lainnya | Kegiatan, Laporan Kas, Pengaduan, Inventaris, Statistik, Kontak Darurat | ✔ | ✔ | ✔ | ✔ |
| Pengurus | Dashboard | | | | ✔ |
| | Pengajuan Surat, Jenis Surat, Log WhatsApp | | ✔ | | ✔ |
| | Data KK, Pengajuan Perubahan, Impor Data | | ✔ | (Data KK ringkas) | ✔ (tanpa impor) |
| | Iuran (pembayaran, tunggakan, jenis & tarif), Buku Kas | | (Buku Kas) | ✔ | ✔ |
| | Bansos | | ✔ | | ✔ |
| | Pengumuman & Kegiatan, Kontak Darurat | | ✔ | | ✔ |
| | Pengaduan Masuk, Inventaris & Peminjaman | | ✔ | | ✔ |
| | Akun Warga, Peran, Audit Log | | ✔ (akun) | | ✔ |

Menu pengurus dengan antrian (pengajuan surat menunggu, perubahan data, peminjaman, laporan kas diajukan) menampilkan angka badge dari shared props `counts`.

### 4.3 Alur sesi

- Belum login → semua halaman diarahkan ke `/login`.
- Login dengan sandi sementara → selalu diarahkan ke **Ganti Kata Sandi** sampai diganti.
- Sesi pengurus habis karena idle 8 jam → kembali ke login dengan pesan "Sesi berakhir, silakan masuk lagi". Isi form yang belum terkirim hilang; form panjang (templat surat, impor) diberi peringatan sebelum meninggalkan halaman.
- Halaman 404 dan 403 memakai satu halaman error ramah dengan tombol "Kembali ke Beranda". Data milik KK lain selalu tampil sebagai 404.

## 5. Komponen bersama

| Komponen | Perilaku |
|---|---|
| `StatusBadge` | Menerima nilai enum dari server, menampilkan label dan warna dari tabel §7. Nilai tak dikenal tampil abu-abu dengan teks aslinya |
| `MaskedId` | Menampilkan `•••• •••• •••• 1234`. Tombol "Lihat lengkap" hanya bila `can.reveal`; memanggil route `buka-nik`, menampilkan nilai selama 30 detik, lalu menyembunyikan lagi. Tidak pernah disalin ke state global |
| `Money` | Format `Rp 25.000` dari integer rupiah. Input uang menerima angka saja, tampilan dengan pemisah ribuan |
| `MonthLabel`, `DateLabel` | `Desember 2026`, `9 Des 2026 14.05 WITA` |
| `DataTable` | Tabel di laptop, berubah menjadi daftar kartu di HP. Pagination dari server (20 per halaman), filter dan pencarian lewat query string |
| `FormField` | Label, input, teks bantuan, pesan error dari `form.errors`. Fokus otomatis ke field error pertama setelah submit gagal |
| `ConfirmDialog` | Wajib untuk aksi yang tidak bisa dibatalkan: setujui, tolak, void, ajukan laporan kas, serah terima Ketua, nonaktifkan akun. Aksi tolak/void/perlu perbaikan punya kolom alasan wajib di dialog |
| `FileUpload` | Pilih atau ambil foto dari kamera, pratinjau, batas ukuran dan tipe sesuai props `upload_rules` dari server, progres unggah |
| `EmptyState` | Ilustrasi sederhana + kalimat + aksi utama bila ada |
| `Timeline` | Riwayat status (surat, pengaduan, peminjaman) dengan waktu, pelaku (nama peran, bukan nama orang untuk warga), dan catatan |
| `FlashToast` | Menampilkan `flash.success` / `flash.error` dari server |

## 6. Istilah baku

| Pakai | Jangan pakai |
|---|---|
| KK, Kepala Keluarga, Anggota | Household, Resident |
| Pengajuan Surat | Request, Permohonan dokumen |
| Perlu Perbaikan | Revisi, Returned |
| Iuran, Tunggakan, Lunas, Keringanan | Tagihan, Dues, Bebas iuran |
| Buku Kas, Pemasukan, Pengeluaran, Saldo | Ledger, Debit/Kredit |
| Batalkan (pembayaran) | Void, Hapus |
| Pengurus | Admin |

## 7. Label dan warna status

| Modul | Nilai server → label | Warna |
|---|---|---|
| Surat | `diajukan` Diajukan · `perlu_perbaikan` Perlu Perbaikan · `diverifikasi` Diverifikasi · `disetujui` Disetujui · `dicetak` Dicetak · `siap_diambil` Siap Diambil · `diambil` Selesai · `ditolak` Ditolak · `dibatalkan` Dibatalkan | biru · kuning · biru · hijau · hijau · hijau tebal · abu · merah · abu |
| Tarif | `draf` Draf · `disetujui` Berlaku/Disetujui · `ditolak` Ditolak | abu · hijau · merah |
| Pembayaran | `aktif` + `bayar` Lunas · `aktif` + `keringanan` Keringanan · `dibatalkan` Dibatalkan | hijau · ungu · abu |
| Laporan kas | `diajukan` Menunggu Persetujuan · `terbit` Terbit · `ditolak` Ditolak | kuning · hijau · merah |
| Pengaduan | `diterima` Diterima · `diproses` Diproses · `selesai` Selesai · `ditolak` Ditolak | biru · kuning · hijau · merah |
| Peminjaman | `diajukan` Diajukan · `disetujui` Disetujui · `dipinjam` Dipinjam · `dikembalikan` Dikembalikan · `ditolak` Ditolak · `dibatalkan` Dibatalkan | biru · hijau · kuning · abu · merah · abu |
| Perubahan data | `menunggu` Menunggu · `disetujui` Disetujui · `ditolak` Ditolak | kuning · hijau · merah |
| Bansos | `diusulkan` Diusulkan · `layak` Layak · `tidak_layak` Tidak Layak · `penerima` Penerima | biru · hijau · abu · hijau tebal |
| Anggota | `aktif` Aktif · `pindah` Pindah · `meninggal` Meninggal | hijau · abu · abu |

Daftar ini di kode menjadi satu file (`resources/js/lib/status.ts`). Nilai enum harus sama persis dengan backend.

## 8. Daftar layar

Kolom **Route** merujuk ke `system-design/routes.md`. Kolom **It.** mengikuti iterasi backend.

### 8.1 Akun dan umum

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-AUTH-01 | Login | `/login` | Tamu | Username dan sandi (tanpa "Ingat saya": sesi warga sudah 30 hari). Error selalu umum: "Username atau kata sandi salah". Saat dibatasi: "Terlalu banyak percobaan, coba lagi dalam N menit" | FR-AUTH-01, 02 | 1 |
| FE-AUTH-02 | Ganti Kata Sandi | `/akun/kata-sandi` | Semua | Sandi lama, baru, ulangi. Aturan panjang ditampilkan sesuai peran (6 atau 8). Mode paksa: tanpa navigasi lain | FR-AUTH-05, 07 | 1 |
| FE-AUTH-03 | Notifikasi | `/notifikasi` | Semua | Daftar notifikasi, tandai dibaca, tautan ke objek terkait | FR-NTF-05 | 1 |
| FE-AUTH-04 | Akun Warga | `/pengurus/akun` | S, K | Daftar akun, ubah username, aktif/nonaktif, reset sandi → dialog menampilkan sandi sementara **sekali** dengan tombol salin | FR-AUTH-03, 04, 11 | 1 |
| FE-AUTH-05 | Peran Pengurus | `/pengurus/akun` (tab Peran) | K | Tetapkan/cabut Sekretaris & Bendahara; serah terima Ketua dengan konfirmasi ketik username tujuan | FR-AUTH-08, 09 | 1 |
| FE-AUTH-06 | Audit Log | `/pengurus/audit` | K | Tabel aksi, pelaku, waktu, objek; filter tanggal/modul/pelaku. Hanya baca | FR-SEC-04 | 1 |
| FE-ERR-01 | Halaman error | — | Semua | 403/404/419/500/503 dengan pesan ramah | NFR-11 | 0 |

### 8.2 Basis data warga

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-WRG-01 | Keluarga Saya | `/keluarga` | W | Data KK + anggota, NIK termasking (`MaskedId` dengan buka-lengkap untuk own), tombol "Ajukan perubahan" per anggota, status pengajuan perubahan yang menunggu | FR-WRG-07, 08 | 1 |
| FE-WRG-02 | Form Ajukan Perubahan | `/keluarga` (dialog) | W | Hanya field allowlist dari props; menampilkan nilai lama vs baru | FR-WRG-07 | 1 |
| FE-WRG-03 | Daftar KK | `/pengurus/kk` | S, K, B (ringkas) | Cari nama/alamat (query string), cari NIK/No. KK lengkap lewat form terpisah (`POST`, S/K saja), filter status; B hanya kolom kepala + alamat | FR-WRG-04 | 1 |
| FE-WRG-04 | Detail & Form KK | `/pengurus/kk/{kk}` | S (ubah), K (lihat) | Data KK, anggota, riwayat mutasi, akun terkait. Form tambah/ubah KK dan anggota. Aksi mutasi (kelahiran, kematian, pindah keluar/masuk, pindah KK) lewat dialog bertahap | FR-WRG-01…03, 05, 06 | 1 |
| FE-WRG-05 | Pengalihan Akun KK | `/pengurus/kk/{kk}` (dialog) | S | Pilih kepala keluarga baru, peringatan bila akun lama punya peran pengurus | FR-AUTH-12 | 1 |
| FE-WRG-06 | Pengajuan Perubahan | `/pengurus/perubahan` | S | Antrian, perbandingan nilai lama/baru, setujui/tolak dengan alasan. Pengajuan KK sendiri ditandai dan tombolnya mengikuti `can.decide` | FR-WRG-07 | 1 |
| FE-WRG-07 | Impor Data | `/pengurus/impor` | S | Langkah 1 unggah + unduh contoh format. Langkah 2 hasil validasi per baris (baris error disorot, tidak bisa lanjut bila ada error). Langkah 3 commit → tombol unduh kredensial **sekali**, dengan peringatan jelas | FR-WRG-09, FR-AUTH-03 | 1 |
| FE-WRG-08 | Statistik Penduduk | `/statistik` | Semua | Kartu angka + grafik batang sederhana; sel tersembunyi tampil "< 3" | FR-INF-05 | 1 |

### 8.3 Administrasi surat

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-DOK-01 | Surat Saya | `/surat` | W | Daftar pengajuan KK sendiri dengan `StatusBadge`, tombol "Ajukan Surat" | FR-DOK-16 | 1 |
| FE-DOK-02 | Pilih Jenis & Form Pengajuan | `/surat/baru/{jenis}` | W | Pilih anggota (aktif saja), keperluan, field tambahan dinamis dari props `fields` (teks, angka, tanggal, pilihan), lampiran sesuai kebijakan jenis | FR-DOK-05, 06 | 1 |
| FE-DOK-03 | Detail Pengajuan (warga) | `/surat/{pengajuan}` | W | `Timeline`, catatan perbaikan/penolakan, aksi sesuai `can.*`: perbaiki & kirim ulang, batalkan, lihat pratinjau, minta salinan. Status "Siap Diambil" ditonjolkan dengan instruksi pengambilan | FR-DOK-07, 10, 11, 13, 14, 15 | 1 |
| FE-DOK-04 | Antrian Surat | `/pengurus/surat` | S, K | Tab per status (default: yang perlu tindakan peran ini), cari nama/nomor surat | FR-DOK-07 | 1 |
| FE-DOK-05 | Detail Pengajuan (pengurus) | `/pengurus/surat/{pengajuan}` | S, K | Data pemohon (snapshot bila sudah disetujui), field tambahan, lampiran, `Timeline`, aksi sesuai `can.*`: verifikasi, perlu perbaikan, tolak, setujui, cetak PDF, siap diambil, diambil, diteruskan RW. Status WA terakhir untuk pengajuan ini | FR-DOK-08, 09, 12, 15 | 1 |
| FE-DOK-06 | Jenis Surat | `/pengurus/jenis-surat` | S, K | Daftar jenis, aktif/nonaktif, kode | FR-DOK-01 | 1 |
| FE-DOK-07 | Editor Jenis Surat | `/pengurus/jenis-surat/{jenis}` | S, K | Tab: Info, Field tambahan (urutkan, wajib/opsional), Lampiran, Templat (editor teks berformat sederhana + daftar placeholder yang bisa diklik untuk disisipkan + riwayat versi), Pratinjau dengan data contoh | FR-DOK-01…05 | 1 |
| FE-DOK-08 | Pengaturan Nomor Surat | `/pengurus/jenis-surat` (pengaturan) | S, K | Format dengan token, contoh hasil langsung | FR-DOK-17 | 1 |
| FE-DOK-09 | Log WhatsApp | `/pengurus/whatsapp` | S, K | Daftar pesan, status kirim, alasan gagal, kirim ulang | FR-NTF-01…04 | 1 |

### 8.4 Iuran dan keuangan

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-IUR-01 | Iuran Saya | `/iuran` | W | Per jenis: tarif berlaku, kisi bulan (lunas/keringanan/belum), total tunggakan | FR-IUR-10 | 1 |
| FE-IUR-02 | Catat Pembayaran | `/pengurus/iuran/pembayaran` | B | Alur cepat di HP: cari KK → pilih jenis → centang bulan (bulan lunas tidak bisa dicentang) → total otomatis dari server → tanggal bayar → konfirmasi. Mode keringanan dengan catatan wajib. Riwayat pembayaran KK dengan tombol Batalkan + catat pengganti | FR-IUR-03…07 | 1 |
| FE-IUR-03 | Rekap Tunggakan | `/pengurus/iuran/tunggakan` | B, K | Tabel KK × jenis, jumlah bulan dan nominal, filter, label pembayaran oleh Bendahara untuk KK sendiri | FR-IUR-09 | 1 |
| FE-IUR-04 | Jenis Iuran & Tarif | `/pengurus/iuran/jenis` | B (kelola), K (setujui) | Daftar jenis, riwayat tarif per jenis dengan status, ajukan tarif baru (draf), setujui/tolak oleh Ketua | FR-IUR-01, 02 | 1 |
| FE-IUR-05 | Mulai Tagihan KK | `/pengurus/kk/{kk}` (bagian Iuran) | B | Bulan mulai tagihan dan saldo tunggakan awal | FR-IUR-08 | 1 |
| FE-KAS-01 | Buku Kas | `/pengurus/kas` | S, B, K | Filter bulan/pos/kategori, saldo berjalan, foto bukti, label entri pembalik. B: tombol "Catat Pemasukan/Pengeluaran" (ditolak bila bulan terkunci, pesan dari server) | FR-KAS-01…03, 05 | 1 |
| FE-KAS-02 | Laporan Bulanan (pengurus) | `/pengurus/laporan-kas` | B, K | Daftar bulan dengan status; B ajukan (konfirmasi: bulan akan terkunci); K setujui/tolak dengan catatan | FR-KAS-04, 05 | 1 |
| FE-KAS-03 | Laporan Kas (warga) | `/laporan-kas`, `/laporan-kas/{bulan}` | Semua | Hanya laporan terbit: saldo awal, masuk/keluar per pos, saldo akhir, % KK lunas | FR-KAS-06 | 1 |

### 8.5 Bansos dan informasi

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-BNS-01 | Program Bansos | `/pengurus/bansos/program` | S, K | Daftar dan form program + kriteria | FR-BNS-01 | 1 |
| FE-BNS-02 | Kelayakan per Program | `/pengurus/bansos/program/{program}` | S, K | Daftar KK dengan status, checklist kriteria, catatan; unduh laporan PDF | FR-BNS-02…05 | 1 |
| FE-INF-01 | Beranda | `/` | Semua | Pengumuman tersemat di atas, lalu terbaru; ringkasan pribadi (surat yang perlu tindakan, tunggakan, kegiatan terdekat) | FR-INF-01 | 1 |
| FE-INF-02 | Detail Pengumuman | `/pengumuman/{id}` | Semua | Isi (HTML yang sudah disanitasi server), gambar | FR-INF-01 | 1 |
| FE-INF-03 | Kegiatan | `/kegiatan`, `/kegiatan/{kegiatan}` | Semua | Daftar dan kalender bulan, detail, RSVP (hadir/tidak + jumlah orang), tertutup saat kegiatan dimulai | FR-INF-02, 03 | 1 |
| FE-INF-04 | Kontak Darurat | `/kontak-darurat` | Semua | Daftar dengan tombol telepon (`tel:`) dan WA (`https://wa.me/`) | FR-INF-04 | 1 |
| FE-INF-05 | Kelola Pengumuman, Kegiatan, Kontak | `/pengurus/pengumuman…` | S, K | Form dengan editor teks sederhana, gambar, sematkan, kedaluwarsa; rekap kehadiran per kegiatan | FR-INF-01…04 | 1 |
| FE-INF-06 | Arsip Dokumentasi | `/kegiatan/{kegiatan}` (galeri) | Semua (lihat), S, K (unggah) | Galeri foto per kegiatan | FR-INF-06 | 2 |

### 8.6 Pengaduan, inventaris, dashboard

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-ADU-01 | Pengaduan | `/pengaduan`, `/pengaduan/{aduan}` | Semua | Tab "Pengaduan Saya" dan "Publik" (tanpa identitas pelapor), form kirim dengan foto, `Timeline` tanggapan | FR-ADU-01, 02 | 2 |
| FE-ADU-02 | Pengaduan Masuk | `/pengurus/pengaduan` | S, K | Antrian, ubah status dengan tanggapan wajib, foto penyelesaian, tandai publik | FR-ADU-02, 03 | 2 |
| FE-INV-01 | Inventaris | `/inventaris`, `/inventaris/{barang}` | Semua | Daftar barang, ketersediaan per tanggal, form ajukan pinjam (rentang tanggal, jumlah), peminjaman saya + batalkan | FR-INV-01…03 | 2 |
| FE-INV-02 | Kelola Inventaris & Peminjaman | `/pengurus/inventaris…` | S, K | Data barang; antrian peminjaman dengan aksi setujui/tolak/dipinjam/dikembalikan (kondisi + catatan) | FR-INV-01…04 | 2 |
| FE-DSB-01 | Dashboard Ketua | `/pengurus/dashboard` | K | Kartu: surat per status (tautan ke antrian), saldo kas, % KK lunas bulan berjalan, total tunggakan, statistik penduduk, hal yang menunggu persetujuan Ketua | FR-DSB-01…03 | 2 |

## 9. Kebutuhan non-fungsional frontend

| ID | Kebutuhan |
|---|---|
| NFR-FE-01 | Semua layar dapat dipakai tanpa scroll horizontal pada lebar 360 px. Target sentuh minimal 44 × 44 px |
| NFR-FE-02 | Setiap form: tombol kirim nonaktif saat proses, error per field dari server, data form tetap ada setelah error validasi |
| NFR-FE-03 | Setiap daftar menangani kondisi kosong, dan setiap aksi memberi umpan balik (toast atau perubahan status) |
| NFR-FE-04 | Aksesibilitas: label form, fokus terlihat, navigasi keyboard di dialog, kontras teks ≥ 4.5:1, status tidak hanya dibedakan warna |
| NFR-FE-05 | Konten HTML dari server (pengumuman, templat) hanya dirender lewat satu komponen `SafeHtml` yang menerima HTML yang sudah disanitasi server. `v-html` di tempat lain dilarang |
| NFR-FE-06 | Tidak ada data pribadi di URL query, `localStorage`, `sessionStorage`, atau log browser. Pencarian NIK/No. KK lengkap dikirim lewat body `POST`, tidak pernah lewat query string |
| NFR-FE-07 | Tipe TypeScript props setiap halaman ada di `resources/js/types/` dan cocok dengan `system-design/pages.md`; `vue-tsc --noEmit` lulus |
| NFR-FE-08 | Gambar yang ditampilkan memakai versi resize dari server dan `loading="lazy"` |

## 10. Pengujian frontend

- `bunx vue-tsc --noEmit` dan `bun run build` wajib lulus.
- Kontrak halaman diuji dari sisi backend dengan Pest `assertInertia` (nama komponen, props wajib, flag `can.*`, field sensitif termasking). Ini menjadi penjaga utama agar FE dan BE tidak tabrakan.
- Uji manual per layar di lebar 360 px dan 1280 px sebelum item backlog ditandai selesai. Alat uji browser otomatis (Playwright/Dusk) belum direncanakan untuk v1.

## 11. Di luar cakupan v1

Desain visual khusus, mode gelap, PWA dan mode offline, multi-bahasa, notifikasi push browser, dan aplikasi mobile native.

## 12. Hal yang masih terbuka

| No | Hal | Pemilik |
|---|---|---|
| 1 | Logo dan warna aksen Nusawarga (sementara memakai tema netral starter kit) | Tim desain / PM |
| 2 | Teks instruksi pengambilan surat (jam dan lokasi); tampil dari props, disimpan di `app_settings.pickup_instructions` | Ketua RT + Sekretaris |
