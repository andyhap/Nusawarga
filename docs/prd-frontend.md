# PRD Frontend — Nusawarga RT 66 Sangatta Utara

Dokumen ini menjelaskan **apa yang dilihat dan dilakukan pengguna** di layar. Aturan bisnis, data, dan izin tetap ditentukan oleh `prd-backend.md` dan `system-design/`. Bila dokumen ini terasa bertentangan dengan dokumen backend, yang berlaku adalah dokumen backend, lalu tanyakan.

- Kontrak data per halaman (props, form, flag izin): `system-design/pages.md`.
- Papan progres dan tiket pengerjaan: `tickets/fe/PROGRESS.md`.
- ID layar memakai format `FE-<MODUL>-<nn>` dan selalu menyebut `FR-*` yang dicakup.

## 1. Prinsip

1. **Server yang memutuskan.** Frontend tidak menghitung tunggakan, saldo, status berikutnya, atau izin. Semua sudah dikirim sebagai props. Tombol aksi hanya tampil bila flag `can.*` dari server bernilai `true`.
2. **Mulai dari layar HP.** Mayoritas warga membuka lewat HP, sering dengan koneksi seluler. Layar dirancang untuk lebar 360 px lebih dulu, lalu diperluas untuk laptop pengurus.
3. **Bahasa sederhana.** Teks UI berbahasa Indonesia sehari-hari, memakai istilah baku di §6. Tidak ada istilah teknis seperti "submit", "error 422", atau "null".
4. **Tidak ada data sensitif yang bocor ke browser.** NIK dan No. KK hanya datang dalam bentuk termasking kecuali pengguna yang berhak menekan "Lihat lengkap". Tidak ada data pribadi di URL, `localStorage`, atau `console.log`.
5. **Satu pola untuk satu masalah.** Badge status, format uang, konfirmasi, editor teks ringan, dan form memakai komponen bersama (§5), tidak dibuat ulang per halaman.

## 2. Pengguna dan perangkat

| Pengguna | Perangkat utama | Kebutuhan utama |
|---|---|---|
| Warga (kepala keluarga) | HP Android kelas menengah ke bawah | Ajukan surat, cek status, lihat iuran, baca pengumuman |
| Sekretaris | HP dan laptop | Verifikasi surat, kelola data warga, cetak PDF |
| Bendahara | HP dan laptop | Catat pembayaran cepat, buku kas, laporan bulanan |
| Ketua RT | HP | Setujui surat dan laporan, lihat dashboard |

Asumsi target: halaman pertama sudah bisa dipakai dalam ± 3 detik di koneksi 4G yang lemah. Bundle JS dipecah per halaman (bawaan Inertia + Vite), tanpa pustaka berat untuk editor, grafik, atau kalender.

## 3. Tampilan visual

Tidak ada tahap Figma terpisah; antarmuka dirancang langsung di kode di atas komponen starter kit Laravel Vue (`shadcn-vue` + `reka-ui` + Tailwind CSS + ikon Lucide) dengan arah visual **bersih, terang, dan lega** (gaya kartu minimalis modern):

- **Light-only (tanpa mode gelap):** seluruh layar selalu memakai mode terang di v1. Sisa deteksi dark mode dari starter kit dihapus.
- **Palet warna utama:**
  - Latar halaman (kanvas): `#F1F5F9` (`slate-100`).
  - Permukaan kartu, header, laci navigasi, dan dialog: `#FFFFFF` dengan sudut membulat lembut (`rounded-2xl` / 16 px) serta bayangan halus atau garis batas tipis `#E2E8F0` (`slate-200`).
  - Warna aksen utama & identitas brand: hijau `#047857` (`emerald-700`, hover `#065F46`) untuk tombol utama, angka metrik kunci, indikator menu aktif, dan teks brand.
  - Aksen hijau lembut (pill/sorotan): latar `#ECFDF5` atau `#D1FAE5` dengan teks `#047857`.
  - Tipografi: teks utama `#0F172A` (`slate-900`), teks sekunder/label bantu `#64748B` (`slate-500`), ukuran dasar 14–16 px agar nyaman dibaca warga di layar HP.
  - Tombol sekunder memakai latar lembut `#F1F5F9` (hover `#E2E8F0`) berbentuk membulat; aksi destruktif memakai latar `#FEE2E2` dengan teks `#DC2626` (atau merah penuh `#DC2626` di tombol konfirmasi akhir).
- **Identitas header (tanpa file logo khusus):** menampilkan ikon Lucide sederhana bersama teks **Nusawarga** berwarna `#047857` dan sublabel dari `app.rt_label` (`NUSAWARGA_RT_LABEL`, untuk RT 66: `RT 66 Sangatta Utara`). Teks halaman yang menyebut wilayah memakai label yang sama, tidak menulis "RT 66" langsung. Kop surat resmi hanya muncul di PDF (urusan backend).
- **Gerak:** animasi hanya umpan balik kecil yang tenang (ikon menu saat hover, fokus, tap, dan aktif; ikon `EmptyState` saat tampil): 150–250 ms `ease-out`, geser paling jauh 2 px atau skala berubah paling besar 5–10%, sekali jalan tanpa loop, dan mati di bawah `prefers-reduced-motion` (keputusan 2026-12-20).
- **Warna status:** mengikuti tabel §7 dalam bentuk badge pill lembut dan selalu disertai teks label, tidak pernah hanya warna.
- **Tanpa PWA/offline** di v1.

## 4. Navigasi dan layout

### 4.1 Layout

| Layout | Dipakai untuk | Isi |
|---|---|---|
| `AuthLayout` | Login (`/login`) | Kartu `#FFFFFF` membulat di tengah latar `#F1F5F9`, identitas brand Nusawarga, dan `FlashToast` |
| `AppLayout` | Semua halaman setelah login | Header putih (brand, lonceng notifikasi + angka belum dibaca, menu akun), navigasi responsif, area konten di atas latar `#F1F5F9`, dan `FlashToast` |

- **Navigasi di HP (`< 1024 px`):** **bar bawah** putih berisi 4 menu utama warga (`Beranda`, `Surat`, `Iuran`, `Keluarga`) + tombol `Menu` yang membuka laci bawah/samping berisi grup `Lainnya` dan `Pengurus`.
- **Navigasi di laptop (`≥ 1024 px`):** **sidebar kiri** bersih dengan indikator aktif `#ECFDF5` / `#047857`.
- **Mode paksa ganti sandi (`auth.user.must_change_password === true`):** `AppLayout` menyembunyikan bar bawah, sidebar, dan lonceng notifikasi; hanya menampilkan header brand dan tombol **Keluar** sampai sandi diganti.

### 4.2 Menu per peran

Satu akun bisa punya beberapa peran. Menu digabung, tanpa perlu berpindah mode. Grup "Pengurus" hanya muncul bila `nav.pengurus === true`, dan item di dalamnya mengikuti daftar key `nav.items` dari server (`system-design/pages.md` §3).

| Grup | Menu | W | S | B | K |
|---|---|---|---|---|---|
| Utama | Beranda (pengumuman) | ✔ | ✔ | ✔ | ✔ |
| | Surat Saya | ✔ | ✔ | ✔ | ✔ |
| | Iuran Saya | ✔ | ✔ | ✔ | ✔ |
| | Keluarga Saya | ✔ | ✔ | ✔ | ✔ |
| Lainnya | Kegiatan, Laporan Kas, Pengaduan, Inventaris, Statistik, Kontak Darurat | ✔ | ✔ | ✔ | ✔ |
| Pengurus | Dashboard | | | | ✔ |
| | Pengajuan Surat, Jenis & Pengaturan Surat, Log WhatsApp | | ✔ | | ✔ |
| | Data KK, Pengajuan Perubahan, Impor Data | | ✔ | (Data KK ringkas) | ✔ (tanpa impor) |
| | Iuran (pembayaran, tunggakan, jenis & tarif), Buku Kas, Laporan Kas Bulanan | | (Buku Kas) | ✔ | ✔ |
| | Bansos | | ✔ | | ✔ |
| | Pengumuman & Kegiatan, Kontak Darurat | | ✔ | | ✔ |
| | Pengaduan Masuk, Inventaris & Peminjaman | | ✔ | | ✔ |
| | Akun Warga, Peran, Audit Log | | ✔ (akun) | | ✔ |

Menu pengurus dengan antrian (pengajuan surat menunggu tindakan, perubahan data, peminjaman, laporan kas diajukan, tarif menunggu) menampilkan angka badge dari shared props `counts`.

### 4.3 Alur sesi

- Belum login → semua halaman diarahkan ke `/login`.
- Login dengan sandi sementara → selalu diarahkan ke **Ganti Kata Sandi** dalam mode paksa tanpa navigasi lain sampai diganti.
- Sesi pengurus habis karena idle 8 jam → kembali ke login dengan pesan "Sesi berakhir, silakan masuk lagi". Isi form yang belum terkirim hilang; form panjang (editor templat surat, alur impor) memberi peringatan sebelum meninggalkan halaman bila ada perubahan belum disimpan.
- Halaman 403, 404, 500, dan 503 memakai satu halaman `Error` ramah dengan tombol "Kembali ke Beranda". Status 419 (sesi/CSRF kedaluwarsa) kembali ke halaman sebelumnya dengan toast peringatan. Data milik KK lain selalu tampil sebagai 404.

## 5. Komponen bersama

| Komponen | Perilaku |
|---|---|
| `StatusBadge` | Menerima nilai enum dari server, menampilkan label dan warna pill dari tabel §7. Nilai tak dikenal tampil abu-abu dengan teks aslinya |
| `MaskedId` | Menampilkan `•••• •••• •••• 1234`. Tombol "Lihat lengkap" hanya tampil bila izin buka aktif (`can.reveal`); memanggil route `POST` buka identitas (warga `own` atau pengurus S/K), menampilkan nilai lengkap selama 30 detik, lalu menyembunyikan kembali dan menghapusnya dari state lokal |
| `Money` | Format `Rp 25.000` dari integer rupiah. Input uang menerima digit saja dengan tampilan pemisah ribuan |
| `MonthLabel`, `DateLabel` | `Desember 2026`, `9 Des 2026 14.05 WITA` (zona waktu `Asia/Makassar`) |
| `DataTable` | Tabel bersih di laptop (`≥ 1024 px`), otomatis berubah menjadi daftar kartu putih di HP (`< 1024 px`). Paginasi dari server (20 per halaman), filter dan pencarian lewat query string |
| `FormField` | Label, slot input, teks bantuan, pesan error dari `errors`. Fokus otomatis ke field error pertama setelah submit gagal |
| `ConfirmDialog` | Wajib untuk aksi yang tidak bisa dibatalkan: setujui, tolak, batalkan pembayaran, ajukan laporan kas, serah terima Ketua, reset sandi, nonaktifkan akun. Mendukung kolom alasan wajib atau ketik ulang teks konfirmasi |
| `FileUpload` | Pilih berkas atau ambil foto kamera HP, pratinjau, validasi awal ukuran dan tipe sesuai props `UploadRules` dari server, indikator progres unggah |
| `RichTextEditor` | Editor HTML ringan tanpa pustaka eksternal (tebal, miring, garis bawah, subjudul `h3`/`h4`, daftar, tabel sederhana, perataan teks, serta sisip cepat `{{placeholder}}`) sesuai allowlist server |
| `SafeHtml` | Satu-satunya komponen perender HTML dari server (pengumuman, pratinjau templat) yang sudah disanitasi HTMLPurifier. Penggunaan `v-html` di komponen lain dilarang |
| `EmptyState` | Ikon sederhana + penjelasan singkat + tombol aksi utama bila relevan |
| `Timeline` | Riwayat status (surat, pengaduan, peminjaman, mutasi) dengan waktu, pelaku (`actor_label`: nama peran untuk tampilan warga), dan catatan |
| `FlashToast` | Dipasang di `AppLayout` dan `AuthLayout`; menampilkan `flash.success`, `flash.error`, serta event flash Inertia (termasuk 419) |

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
| Tarif | `draf` Draf · `disetujui` Berlaku · `ditolak` Ditolak | abu · hijau · merah |
| Pembayaran | `aktif` + `bayar` Lunas · `aktif` + `keringanan` Keringanan · `dibatalkan` Dibatalkan | hijau · ungu · abu |
| Laporan kas | `diajukan` Menunggu Persetujuan · `terbit` Terbit · `ditolak` Ditolak | kuning · hijau · merah |
| Pengaduan | `diterima` Diterima · `diproses` Diproses · `selesai` Selesai · `ditolak` Ditolak | biru · kuning · hijau · merah |
| Peminjaman | `diajukan` Diajukan · `disetujui` Disetujui · `dipinjam` Dipinjam · `dikembalikan` Dikembalikan · `ditolak` Ditolak · `dibatalkan` Dibatalkan | biru · hijau · kuning · abu · merah · abu |
| Perubahan data | `menunggu` Menunggu · `disetujui` Disetujui · `ditolak` Ditolak | kuning · hijau · merah |
| Bansos | `diusulkan` Diusulkan · `layak` Layak · `tidak_layak` Tidak Layak · `penerima` Penerima | biru · hijau · abu · hijau tebal |
| KK | `aktif` Aktif · `pindah` Pindah · `nonaktif` Nonaktif | hijau · abu · abu |
| Anggota | `aktif` Aktif · `pindah` Pindah · `meninggal` Meninggal | hijau · abu · abu |
| WhatsApp | `queued` Mengantre · `sent` Terkirim · `failed` Gagal | kuning · hijau · merah |
| Kondisi barang | `baik` Baik · `rusak_ringan` Rusak Ringan · `rusak_berat` Rusak Berat | hijau · kuning · merah |

Pemetaan warna pill di `resources/js/lib/status.ts` (semua kontras teks ≥ 4.5:1):
- `hijau tebal`: latar `#047857`, teks `#FFFFFF`
- `hijau`: latar `#ECFDF5`, teks `#047857`
- `biru`: latar `#EFF6FF`, teks `#1D4ED8`
- `kuning`: latar `#FEF3C7`, teks `#B45309`
- `merah`: latar `#FEE2E2`, teks `#B91C1C`
- `ungu`: latar `#F3E8FF`, teks `#7E22CE`
- `abu`: latar `#F1F5F9`, teks `#475569`

## 8. Daftar layar

Kolom **Route** merujuk ke `system-design/routes.md`. Kolom **It.** mengikuti iterasi backend.

### 8.1 Akun dan umum

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-AUTH-01 | Login | `/login` | Tamu | Username dan sandi (tanpa "Ingat saya": sesi warga sudah 30 hari). Error selalu umum: "Username atau kata sandi salah.". Saat dibatasi: "Terlalu banyak percobaan. Coba lagi dalam N menit." | FR-AUTH-01, 02 | 1 |
| FE-AUTH-02 | Ganti Kata Sandi | `/akun/kata-sandi` | Semua | Sandi lama, baru, ulangi. Aturan panjang ditampilkan dari props (`6` atau `8`, maks `72` byte). Mode paksa: tanpa menu navigasi lain | FR-AUTH-05, 07 | 1 |
| FE-AUTH-03 | Notifikasi | `/notifikasi` | Semua | Daftar notifikasi, tandai dibaca satuan/semua, tautan ke objek terkait | FR-NTF-05 | 1 |
| FE-AUTH-04 | Akun Warga | `/pengurus/akun` | S, K | Buat akun baru, cari & filter status akun, ubah username, aktif/nonaktif, reset sandi → dialog menampilkan sandi sementara (`flash.secret`) **sekali** dengan tombol salin | FR-AUTH-03, 04, 11 | 1 |
| FE-AUTH-05 | Peran Pengurus | `/pengurus/akun` (tab Peran) | K | Tetapkan/cabut Sekretaris & Bendahara; serah terima Ketua dengan konfirmasi ketik username tujuan | FR-AUTH-08, 09 | 1 |
| FE-AUTH-06 | Audit Log | `/pengurus/audit` | K | Tabel aksi, pelaku, waktu, objek, ringkasan perubahan termasking; filter tanggal/modul/pelaku. Hanya baca | FR-SEC-04 | 1 |
| FE-ERR-01 | Halaman error | — | Semua | 403/404/500/503 dengan pesan ramah dan tombol kembali ke Beranda (419 memakai toast redirect kembali) | NFR-11 | 0 |

### 8.2 Basis data warga

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-WRG-01 | Keluarga Saya | `/keluarga` | W | Data KK + anggota, No. KK & NIK termasking (`MaskedId` dengan buka-lengkap untuk KK sendiri), tombol "Ajukan perubahan", status pengajuan perubahan yang menunggu | FR-WRG-07, 08 | 1 |
| FE-WRG-02 | Form Ajukan Perubahan | `/keluarga` (dialog) | W | Hanya field allowlist dari props; menampilkan perbandingan nilai saat ini vs nilai baru | FR-WRG-07 | 1 |
| FE-WRG-03 | Daftar KK | `/pengurus/kk` | S, K, B (ringkas) | Cari nama/alamat (query string), cari NIK/No. KK lengkap lewat form terpisah (`POST`, S/K saja), filter status; B hanya melihat kepala keluarga + alamat | FR-WRG-04 | 1 |
| FE-WRG-04 | Detail & Form KK | `/pengurus/kk/{kk}` | S (ubah), K (lihat) | Data KK, anggota (`MaskedId` buka-lengkap teraudit), riwayat mutasi, akun terkait. Form tambah/ubah KK dan anggota. Aksi mutasi (kelahiran, kematian, pindah keluar/masuk, pindah KK) lewat dialog bertahap | FR-WRG-01…03, 05, 06 | 1 |
| FE-WRG-05 | Pengalihan Akun KK | `/pengurus/kk/{kk}` (dialog) | S | Pilih kepala keluarga baru, perbarui nomor WA, peringatan bila kepala lama punya peran pengurus, tampilkan sandi sementara baru sekali | FR-AUTH-12 | 1 |
| FE-WRG-06 | Pengajuan Perubahan | `/pengurus/perubahan` | S | Antrian, perbandingan nilai lama/baru, setujui/tolak dengan alasan wajib. Pengajuan KK sendiri ditandai dan tombolnya mengikuti `can.decide` | FR-WRG-07 | 1 |
| FE-WRG-07 | Impor Data | `/pengurus/impor` | S | Langkah 1 unggah + unduh templat `.xlsx`. Langkah 2 hasil validasi per baris (baris error disorot, tidak bisa lanjut bila ada error). Langkah 3 commit → tombol unduh kredensial **sekali** dalam 30 menit dengan peringatan jelas | FR-WRG-09, FR-AUTH-03 | 1 |
| FE-WRG-08 | Statistik Penduduk | `/statistik` | Semua | Kartu angka metrik + grafik batang ringan (HTML/Tailwind/SVG, tanpa pustaka chart); sel tersembunyi tampil `< 3` | FR-INF-05 | 1 |

### 8.3 Administrasi surat

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-DOK-01 | Surat Saya | `/surat` | W | Daftar pengajuan KK sendiri dengan `StatusBadge`, tombol "Ajukan Surat" | FR-DOK-16 | 1 |
| FE-DOK-02 | Pilih Jenis & Form Pengajuan | `/surat/baru/{jenis}` | W | Pilih jenis aktif → pilih anggota aktif, keperluan, field tambahan dinamis dari props `fields` (teks, textarea, angka, tanggal, pilihan), `FileUpload` sesuai kebijakan jenis | FR-DOK-05, 06 | 1 |
| FE-DOK-03 | Detail Pengajuan (warga) | `/surat/{pengajuan}` | W | `Timeline`, catatan perbaikan/penolakan, aksi sesuai `can.*`: perbaiki & kirim ulang, batalkan, lihat pratinjau PDF watermark, minta salinan. Status "Siap Diambil" ditonjolkan bersama instruksi pengambilan | FR-DOK-07, 10, 11, 13, 14, 15 | 1 |
| FE-DOK-04 | Antrian Surat | `/pengurus/surat` | S, K | Tab per status (default: yang menunggu tindakan peran aktif), cari nama/nomor surat | FR-DOK-07 | 1 |
| FE-DOK-05 | Detail Pengajuan (pengurus) | `/pengurus/surat/{pengajuan}` | S, K | Data pemohon (snapshot bila sudah disetujui), field tambahan, lampiran, `Timeline`, aksi sesuai `can.*`: verifikasi, perlu perbaikan, tolak, setujui, cetak PDF, siap diambil, diambil, diteruskan ke RW/Desa. Status WA terakhir pengajuan ini | FR-DOK-08, 09, 12, 15 | 1 |
| FE-DOK-06 | Jenis Surat | `/pengurus/jenis-surat` | S, K | Daftar jenis surat, kode, kebijakan lampiran, tambah & aktif/nonaktif | FR-DOK-01 | 1 |
| FE-DOK-07 | Editor Jenis Surat | `/pengurus/jenis-surat/{jenis}` | S, K | Tab: Info, Field tambahan (urutkan, wajib/opsional), Lampiran, Templat (`RichTextEditor` + daftar placeholder klik-sisip + riwayat versi), Pratinjau (`SafeHtml`) dengan data contoh | FR-DOK-01…05 | 1 |
| FE-DOK-08 | Pengaturan Surat & Kop | `/pengurus/jenis-surat` (pengaturan) | S, K | Digabung dalam satu bagian pengaturan: format nomor surat dengan token + contoh hasil langsung, nama RT/RW & alamat kop surat, serta teks instruksi pengambilan surat (`pickup_instructions`) | FR-DOK-17, FR-NTF-02 | 1 |
| FE-DOK-09 | Log WhatsApp | `/pengurus/whatsapp` | S, K | Daftar pesan, `StatusBadge`, jumlah percobaan, alasan gagal, tombol kirim ulang | FR-NTF-01…04 | 1 |

### 8.4 Iuran dan keuangan

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-IUR-01 | Iuran Saya | `/iuran` | W | Per jenis: tarif berlaku, kisi bulan (lunas/keringanan/belum), total tunggakan dari server | FR-IUR-10 | 1 |
| FE-IUR-02 | Catat Pembayaran | `/pengurus/iuran/pembayaran` | B, K (lihat) | Alur cepat di HP (B): cari KK → pilih jenis → centang bulan belum lunas → total dari props/server → metode & tanggal bayar → konfirmasi. Mode keringanan dengan catatan wajib. Riwayat pembayaran KK dengan tombol Batalkan + opsi catat pengganti | FR-IUR-03…07 | 1 |
| FE-IUR-03 | Rekap Tunggakan | `/pengurus/iuran/tunggakan` | B, K | Tabel KK × jenis, jumlah bulan dan nominal tunggakan, filter, penanda pembayaran KK Bendahara sendiri | FR-IUR-09 | 1 |
| FE-IUR-04 | Jenis Iuran & Tarif | `/pengurus/iuran/jenis` | B (kelola), K (setujui) | Daftar jenis, riwayat tarif per jenis dengan status, ajukan tarif baru (draf), setujui/tolak oleh Ketua | FR-IUR-01, 02 | 1 |
| FE-IUR-05 | Mulai Tagihan KK | `/pengurus/kk/{kk}` (bagian Iuran) | B | Atur bulan mulai tagihan KK (termasuk mundur untuk tunggakan awal) | FR-IUR-08 | 1 |
| FE-KAS-01 | Buku Kas | `/pengurus/kas` | S, B, K | Kartu saldo total & per pos, filter bulan/pos/kategori, saldo berjalan, nota bukti, label entri pembalik. B: tombol "Catat Pemasukan/Pengeluaran" (ditolak server bila bulan terkunci) | FR-KAS-01…03, 05 | 1 |
| FE-KAS-02 | Laporan Bulanan (pengurus) | `/pengurus/laporan-kas` | B, K | Daftar bulan dengan status; B ajukan (konfirmasi: bulan akan terkunci); K setujui/tolak dengan catatan | FR-KAS-04, 05 | 1 |
| FE-KAS-03 | Laporan Kas (warga) | `/laporan-kas`, `/laporan-kas/{bulan}` | Semua | Hanya laporan terbit: kartu metrik saldo awal, masuk/keluar per pos & kategori, saldo akhir, % KK lunas | FR-KAS-06 | 1 |

### 8.5 Bansos dan informasi

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-BNS-01 | Program Bansos | `/pengurus/bansos/program` | S, K | Daftar dan form program + daftar kriteria | FR-BNS-01 | 1 |
| FE-BNS-02 | Kelayakan per Program | `/pengurus/bansos/program/{program}` | S, K | Daftar KK dengan status, checklist kriteria terpenuhi, catatan; unduh laporan PDF | FR-BNS-02…05 | 1 |
| FE-INF-01 | Beranda | `/` | Semua | Ringkasan pribadi (surat perlu tindakan/siap diambil, status iuran, kegiatan terdekat); pengumuman tersemat di atas, lalu terbaru | FR-INF-01 | 1 |
| FE-INF-02 | Detail Pengumuman | `/pengumuman/{id}` | Semua | Isi via `SafeHtml`, gambar lazy-loaded | FR-INF-01 | 1 |
| FE-INF-03 | Kegiatan | `/kegiatan`, `/kegiatan/{kegiatan}` | Semua | Toggle tampilan daftar & grid kalender bulan ringan, detail kegiatan, RSVP (hadir/tidak + jumlah orang, tertutup saat kegiatan dimulai) | FR-INF-02, 03 | 1 |
| FE-INF-04 | Kontak Darurat | `/kontak-darurat` | Semua | Filter kategori, daftar kontak dengan tombol telepon (`tel:`) dan WA (`https://wa.me/`) | FR-INF-04 | 1 |
| FE-INF-05 | Kelola Pengumuman, Kegiatan, Kontak | `/pengurus/pengumuman…` | S, K | CRUD pengumuman (`RichTextEditor`, gambar, sematkan, kedaluwarsa), CRUD kegiatan + rekap kehadiran KK, CRUD kontak darurat | FR-INF-01…04 | 1 |
| FE-INF-06 | Arsip Dokumentasi | `/kegiatan/{kegiatan}` (galeri) | Semua (lihat), S, K (unggah) | Galeri foto & catatan per kegiatan yang sudah lewat | FR-INF-06 | 2 |

### 8.6 Pengaduan, inventaris, dashboard

| ID | Layar | Route | Peran | Isi utama | FR | It. |
|---|---|---|---|---|---|---|
| FE-ADU-01 | Pengaduan | `/pengaduan`, `/pengaduan/{aduan}` | Semua | Tab "Pengaduan Saya" dan "Publik" (tanpa identitas pelapor), form kirim dengan maks 3 foto, `Timeline` tanggapan | FR-ADU-01, 02 | 2 |
| FE-ADU-02 | Pengaduan Masuk | `/pengurus/pengaduan` | S, K | Antrian, ubah status dengan tanggapan wajib, foto penyelesaian, tandai publik | FR-ADU-02, 03 | 2 |
| FE-INV-01 | Inventaris | `/inventaris`, `/inventaris/{barang}` | Semua | Daftar barang & kondisi, ketersediaan per tanggal, form ajukan pinjam (rentang tanggal, jumlah, keperluan), peminjaman saya + batalkan | FR-INV-01…03 | 2 |
| FE-INV-02 | Kelola Inventaris & Peminjaman | `/pengurus/inventaris…` | S, K | CRUD data barang; antrian peminjaman dengan aksi setujui/tolak/batalkan/dipinjam/dikembalikan (kondisi kembali + catatan) | FR-INV-01…04 | 2 |
| FE-DSB-01 | Dashboard Ketua | `/pengurus/dashboard` | K | Kartu metrik bersih: tindakan menunggu persetujuan Ketua, surat per status (tautan ke antrian), saldo kas, % KK lunas bulan berjalan, total tunggakan, ringkasan statistik penduduk | FR-DSB-01…03 | 2 |

## 9. Kebutuhan non-fungsional frontend

| ID | Kebutuhan |
|---|---|
| NFR-FE-01 | Semua layar dapat dipakai tanpa scroll horizontal pada lebar 360 px. Target sentuh minimal 44 × 44 px |
| NFR-FE-02 | Setiap form: tombol kirim nonaktif saat proses, error per field dari server, data form tetap ada setelah error validasi |
| NFR-FE-03 | Setiap daftar menangani kondisi kosong (`EmptyState`), dan setiap aksi memberi umpan balik (toast atau perubahan status) |
| NFR-FE-04 | Aksesibilitas: label form terhubung, fokus terlihat jelas, navigasi keyboard di dialog, kontras teks ≥ 4.5:1 pada palet terang, status tidak hanya dibedakan warna |
| NFR-FE-05 | Konten HTML dari server (pengumuman, templat) hanya dirender lewat satu komponen `SafeHtml` yang menerima HTML hasil sanitasi server. `v-html` di komponen lain dilarang |
| NFR-FE-06 | Tidak ada data pribadi di URL query, `localStorage`, `sessionStorage`, atau log browser. Pencarian NIK/No. KK lengkap dikirim lewat body `POST`, tidak pernah lewat query string |
| NFR-FE-07 | Tipe TypeScript props setiap halaman ada di `resources/js/types/` dan cocok dengan `system-design/pages.md`; `vue-tsc --noEmit` lulus |
| NFR-FE-08 | Gambar yang ditampilkan memakai versi resize dari server dan `loading="lazy"` |

## 10. Pengujian frontend

- `bun run check`, `bunx vue-tsc --noEmit` (`bun run types:check`), dan `bun run build` wajib lulus.
- Kontrak halaman diuji dari sisi backend dengan Pest `assertInertia` (nama komponen, props wajib, flag `can.*`, field sensitif termasking). Ini menjadi penjaga utama agar FE dan BE tidak tabrakan.
- Uji manual per layar di lebar 360 px dan 1280 px sebelum tiket FE dipindahkan ke `review`. Alat uji browser otomatis (Playwright/Dusk) belum direncanakan untuk v1.

## 11. Di luar cakupan v1

Mode gelap, PWA dan mode offline, multi-bahasa, notifikasi push browser, dan aplikasi mobile native.

## 12. Hal yang masih terbuka

| No | Hal | Pemilik |
|---|---|---|
| 1 | File logo resmi RT 66 / Nusawarga bila nanti tersedia (sementara memakai ikon Lucide + teks brand `#047857` di `AppLogo`) | Tim / Ketua RT |
| 2 | Teks resmi instruksi pengambilan surat (jam dan lokasi) serta detail kop surat; dikelola pengurus lewat `FE-DOK-08` (`app_settings`) | Ketua RT + Sekretaris |
