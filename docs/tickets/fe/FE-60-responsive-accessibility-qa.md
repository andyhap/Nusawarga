# FE-60 — Audit Responsif (360 px & 1280 px), Aksesibilitas, dan Keamanan UI

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | Seluruh tiket `FE-10` s.d. `FE-54` |
| Mencakup | NFR-FE-01, NFR-FE-02, NFR-FE-03, NFR-FE-04, NFR-FE-05, NFR-FE-06, NFR-FE-07, NFR-FE-08 |
| Kontrak halaman | Semua halaman di `docs/system-design/pages.md` |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memverifikasi dan menyempurnakan seluruh layar Nusawarga sebelum UAT agar konsisten secara visual, bebas scroll horizontal di HP 360 px, memenuhi aksesibilitas dasar, dan mematuhi seluruh batas keamanan frontend.

## Baca dulu

- `docs/prd-frontend.md` §1, §3, §6 (istilah baku), §9 (`NFR-FE-01…08`), §10
- `docs/frontend.md` §2–§5
- `docs/system-design/pages.md` §5 (daftar lengkap kontrak halaman)

## Lingkup

- **Audit Responsif & Target Sentuh (`NFR-FE-01`):** periksa setiap layar warga dan pengurus pada viewport 360 px dan 1280 px; perbaiki elemen yang meluap horizontal, teks terpotong berlebihan, atau tombol/kontrol dengan area sentuh < 44 × 44 px.
- **Audit Aksesibilitas & Konsistensi Visual (`NFR-FE-03`, `NFR-FE-04`):**
  - Pastikan kontras teks ≥ 4.5:1 di seluruh kartu, badge status, dan teks sekunder di atas `#F1F5F9` / `#FFFFFF`.
  - Pastikan semua input form terhubung ke `<Label>`, fokus keyboard terlihat jelas, dialog/laci dapat ditutup dengan `Escape`, dan setiap daftar memiliki `EmptyState`.
  - Audit konsistensi istilah bahasa Indonesia terhadap tabel `prd-frontend.md` §6 (tidak ada kata "Submit", "Void", "Admin", "Household", atau pesan error teknis mentah).
- **Audit Keamanan Browser (`NFR-FE-05`, `NFR-FE-06`, `NFR-FE-08`):**
  - Cari di seluruh `resources/js/`: pastikan `v-html` hanya muncul di `SafeHtml.vue`.
  - Pastikan tidak ada penyimpanan NIK, No. KK, sandi sementara, atau data pribadi di URL query, `localStorage`, `sessionStorage`, maupun `console.log`.
  - Pastikan tidak ada komponen Vue yang menurunkan izin aksi dari `auth.user.roles` (semua memakai `can.*` / `nav.items`).
  - Pastikan seluruh `<img>` konten unggahan memakai `loading="lazy"`.
- **Audit Tipe & Build (`NFR-FE-07`):** pastikan semua tipe di `resources/js/types/pages/*` selaras dengan `pages.md` yang berstatus `final`.

## Di luar lingkup

- Penambahan fitur bisnis baru di luar PRD v1.

## Kriteria selesai

- [x] Daftar periksa seluruh 43 layar (`FE-*` di `prd-frontend.md` §8) terverifikasi lulus di 360 px dan 1280 px serta dicatat di bagian Hasil.
- [x] Grep `v-html` di `resources/js/` hanya menemukan `SafeHtml.vue`; grep `localStorage`/`sessionStorage`/`console.log` bebas dari data pribadi/rahasia.
- [x] `bun run check`, `bun run types:check`, `bun run build`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, dan `php artisan test` seluruhnya lulus.

## Test / verifikasi wajib

- Jalankan seluruh perintah verifikasi di `AGENTS.md` §7.4 dan catat hasilnya.

## Log kerja

- 2026-12-13 - Preview browser T3 tidak bisa dibuka (host tanpa library Chromium dan tanpa sudo). QA dijalankan dengan Chromium headless 131 (Playwright) di folder scratchpad, library diambil lewat `apt-get download` tanpa memasang ke sistem. Tidak ada dependensi proyek atau lockfile yang berubah.
- 2026-12-13 - Server QA memakai DB disposable `nusawarga_test` (dikosongkan ulang oleh `php artisan test`) berisi data palsu: 14 KK `Kepala Contoh n`, akun `qa_warga`, `qa_sekretaris`, `qa_bendahara`, `qa_ketua`, dan `qa_baru` (wajib ganti sandi). DB dev `nusawarga` tidak disentuh.
- 2026-12-13 - Crawl otomatis per peran dari menu dan tautan halaman, tiap layar dibuka di 360 × 780 dan 1280 × 900: cek scroll horizontal, elemen keluar viewport, target sentuh < 44 px, input tanpa label, kontrol tanpa nama aksesibel, `<img>` tanpa `alt`, jumlah `h1`, error konsol, dan HTTP ≥ 500.
- 2026-12-13 - Temuan: di `Pengurus/Iuran/Tunggakan` nama kepala KK selalu menjadi tautan ke `Pengurus/Kk/Show`, padahal Bendahara ditolak 403 di halaman itu (`HouseholdPolicy::viewDetail`). Kontrak ditambah `rows.*.can.view_household`; halaman menampilkan teks biasa bila `false`. Test kontrak menegaskan `false` untuk Bendahara dan `true` untuk Ketua.
- 2026-12-13 - Switch aktif/nonaktif di `Pengurus/JenisSurat/Index` terukur 44 × 24 px, tetapi `Switch.vue` sudah memperluas area sentuh lewat `before:-inset-y-2.5` menjadi 44 px. Tidak diubah.
- 2026-12-13 - Flake test BE `ComplaintTest.php:361` (urutan notifikasi pada detik yang sama) muncul lagi; dicatat sebagai P-03 di `docs/tickets/be/PROGRESS.md`, bukan bagian FE.
- 2026-12-13 - Lanjutan (branch `fe-60-qa-gaps`): empat layar yang tadinya belum dicek dibuka di browser dengan data palsu tambahan (2 pengajuan surat, 2 pengajuan perubahan data, laporan kas November 2026 terbit, berkas impor CSV bersih dan berkas error). Semua lulus di 360 px dan 1280 px; tidak ada perubahan kode.
- 2026-12-14 - Uji end-to-end di DB dev `nusawarga` dengan data dummy yang dibiarkan tetap ada (11 KK `Contoh`/`Dummy`, NIK `640801900000xxxx`, WA `0812000001xx`; akun `sekretaris.contoh`, `sekretaris.hasan`, `bendahara.dewi`, beberapa `warga.*`, `warga.rina` wajib ganti sandi, `akun.nonaktif`). Data dibuat lewat HTTP ke route aplikasi (FormRequest, Policy, Action, dan audit log ikut berjalan); peran Ketua memakai akun Ketua yang sudah ada atas izin pengguna. Tidak ada insert SQL mentah.
- 2026-12-14 - Crawl browser 181 layar (5 akun) di 360 × 780 dan 1280 × 900: semua HTTP 200, tanpa scroll horizontal, tanpa HTTP ≥ 500, dan tanpa page error. Matriks akses HTTP 69 cek (403 untuk halaman peran lain, 404 untuk data KK lain): semua sesuai `authorization.md`. Alur UI yang diuji: login salah/nonaktif, reset sandi + paksa ganti, pengajuan perubahan data, pengajuan surat dengan select + lampiran, verifikasi Sekretaris, tolak (alasan wajib) dan setujui Ketua, pembayaran iuran (termasuk tanggal di bulan terkunci yang ditolak), ajukan ulang laporan kas, peminjaman bentrok unit, pengaduan dengan foto, tanggapan pengaduan, dan kirim ulang WA gagal.
- 2026-12-14 - Temuan dan perbaikan (satu PR per perbaikan): P-04 entri pembalik kas HTTP 500 untuk role aplikasi (PR #39), P-05 bulan tanpa tarif tampil "Belum" di Iuran Saya (PR #40), P-06 ringkasan pengumuman Beranda kata menyatu dan `&amp;` mentah (PR #41), P-07 CSP hot-reload lokal menolak font Vite (PR #42), dan PF-01 pemicu Select melebar keluar kartu di 360 px (PR #43).
- 2026-12-14 - Catatan tanpa perubahan: (1) ringkasan Iuran Saya "3 bulan belum lunas" menjumlahkan bulan × jenis iuran, bukan bulan kalender; perlu keputusan label bila dianggap membingungkan. (2) Kirim ulang WA ke KK tanpa nomor membuat baris `failed` baru setiap klik (jejak audit), dengan pesan "nomor WA kosong". (3) Beberapa pesan validasi memakai nama atribut mentah ("applicant resident public id", "is pinned"); tidak terjangkau lewat UI normal.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.
- 2026-12-14 - Keputusan pengguna atas tiga catatan di atas: (1) label total iuran menjadi "N tagihan belum lunas", hitungan per jenis tetap "bulan" (PF-02, PR #45); (2) kirim ulang WA ke KK tanpa nomor ditolak sebelum antre dengan pesan "Isi nomor WhatsApp KK terlebih dahulu." (P-08, PR #46); (3) nama atribut mentah di pesan validasi dibiarkan dulu dan dicatat sebagai utang rendah (P-10).
- 2026-12-14 - Uji ulang di DB dev (main + PR #45, #46, #47 digabung di cabang QA lokal): crawl 181 layar di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500. Crawl pertama menemukan galat CSP `style-src` di setiap layar mode hot-reload lokal (tautan CSS dev `localhost:5173` vs file hot `127.0.0.1:5173`); diperbaiki di P-09 (PR #47).
- 2026-12-14 - Cek terarah: label "16 tagihan belum lunas" di Iuran Saya, "N tagihan" di Tunggakan dan Detail KK; Iuran Sosial Jan–Mei "Tidak Ditagih"; pembalik kas lewat UI sukses dan pembalik ganda ditolak 422 "Entri kas ini sudah memiliki entri pembalik."; ringkasan Beranda tanpa kata menyatu; Select Pembayaran muat di 360 px; kirim ulang WA Wawan ditolak dengan pesan di Log WhatsApp (toast) dan Detail Pengajuan, jumlah pesan dan audit tetap.
- 2026-12-14 - Cek per kriteria tiket: bar bawah 360 px 5 tombol 72 × 56 px dan hilang di 1280 px (FE-02); kisi bulan `/iuran` 3 kolom × 4 baris (FE-32); sel bulan Pembayaran 142 × 70 px (FE-31); laporan kas warga tanpa nama KK (FE-34); tautan `tel:`/`wa.me` tervalidasi 286 × 44 px (FE-42); galeri dokumentasi `loading="lazy"`, panah kanan berpindah foto, `Escape` menutup (FE-53, satu kegiatan dummy lampau ditambahkan untuk uji ini); pratinjau format nomor surat langsung berubah dan token tak dikenal ditolak server tanpa tersimpan (FE-20); chip `{{nama}}` tersisip ke editor dan peringatan perubahan belum disimpan muncul (FE-21); pencarian dan filter status akun (FE-11); Audit Log tanpa tombol ubah dan paginasi jalan di 360 px (FE-12).
- 2026-12-14 - Semua 32 tiket FE dipindah ke `done` atas persetujuan pengguna.

## Hasil

**Perubahan kode**

- `app/Http/Controllers/Pengurus/ArrearsController.php`, `resources/js/types/pages/Keuangan.ts`, `docs/system-design/pages.md` (§ `Pengurus/Iuran/Tunggakan`): flag baru `rows.*.can.view_household`.
- `resources/js/pages/Pengurus/Iuran/Tunggakan.vue`: tautan detail KK hanya bila `row.can.view_household` (tabel dan kartu mobile).
- `tests/Feature/Keuangan/ArrearsAndResidentDuesTest.php`: assert flag untuk Bendahara dan Ketua.

**Audit responsif dan aksesibilitas (Chromium headless, 360 px dan 1280 px)**

| Peran | Layar dicek | Scroll horizontal | Elemen keluar viewport | Input tanpa label | Kontrol tanpa nama | Error konsol / HTTP 5xx |
|---|---|---|---|---|---|---|
| Warga | 14 + `/keluarga`, `/akun/kata-sandi`, `/dashboard`, `/surat/baru/{id}`, `/surat/{id}` | 0 | 0 | 0 | 0 | 0 |
| Sekretaris | 32 | 0 | 0 | 0 | 0 | 0 |
| Bendahara | 19 (setelah perbaikan Tunggakan; sebelumnya 1 tautan berujung 403) | 0 | 0 | 0 | 0 | 0 |
| Ketua | 36 | 0 | 0 | 0 | 0 | 0 |
| Tanpa login | `/login`, halaman `Error` 404 (`APP_DEBUG=false`) | 0 | 0 | 0 | 0 | 0 |

- Setiap halaman memiliki tepat satu `h1`; semua `<img>` punya `alt`. Target sentuh < 44 px hanya switch jenis surat (area sentuh sudah 44 px lewat pseudo-elemen) dan input file tersembunyi 1 × 1.
- Bottom nav 360 px tidak menutupi elemen terakhir di semua layar Warga dan Ketua setelah digulir ke dasar.
- 57 dialog dibuka dari tombol aksi di 360 px (tambah, ubah, hapus, reset sandi, nonaktifkan, tanggapi pengaduan, program bansos, pengumuman, dan lainnya): semua muat horizontal (16–344 px), konten panjang bisa digulir, fokus masuk ke dialog, semua input berlabel, dan `Escape` menutup.
- Alur: login kosong menampilkan 2 penanda error; sandi salah menampilkan "Username atau kata sandi salah."; akun wajib ganti sandi dikunci ke `/akun/kata-sandi` tanpa menu (akses `/iuran` dialihkan); warga mengajukan surat dari dialog pemilih jenis surat sampai halaman detail; form kosong ditahan validasi `required`.

**Audit keamanan browser**

- `v-html` hanya di `components/shared/SafeHtml.vue`.
- 0 `localStorage`, `sessionStorage`, atau `console.log` di `resources/js`.
- Tidak ada izin aksi yang diturunkan dari peran: rujukan `roles` hanya untuk menampilkan atau mengubah peran akun yang dikelola di `Pengurus/Akun/Index`.
- Semua `<img>` konten unggahan memakai `loading="lazy"`; satu-satunya pengecualian adalah pratinjau lokal berkas yang baru dipilih di `FileUpload.vue`.
- 0 em dash; tidak ada istilah "Submit", "Void", "Admin", atau "Household" di teks UI.

**Perintah cek**

- `bun run check`: lulus (108 file). `bun run types:check`: lulus. `bun run build`: lulus.
- `vendor/bin/pint --test`: lulus. `vendor/bin/phpstan analyse`: 0 error.
- `php artisan test`: 243/243 lulus (4101 assertion). Satu run sebelumnya gagal 1 test karena flake P-03 (BE-50), bukan karena perubahan ini.

**Lanjutan: layar yang sebelumnya belum dicek**

| Layar | Peran | 360 px | 1280 px | Catatan |
|---|---|---|---|---|
| `LaporanKas/Show` (`/laporan-kas/2026-11`) | Warga, Bendahara, Ketua | lulus | lulus | Laporan terbit tanpa mutasi: semua kartu Rp 0 dan pesan kosong per pos/kategori tampil |
| `Pengurus/Dokumen/Show` (2 pengajuan `diajukan`) | Sekretaris, Ketua | lulus | lulus | Dialog Verifikasi, Minta Perbaikan, dan Tolak (Sekretaris) muat 16–344 px di 360 px, fokus masuk, `Escape` menutup; keperluan panjang terbungkus rapi |
| `Pengurus/Perubahan/Index` (perubahan KK dan anggota) | Sekretaris | lulus | lulus | Perbandingan sebelum/sesudah terbaca; dialog Setujui dan Tolak lulus cek yang sama |
| `Pengurus/Impor/Index` langkah 2 dan 3 | Sekretaris | lulus | lulus (langkah 2) | Berkas error: 2 baris bermasalah, tombol commit terkunci; berkas bersih: commit aktif, dialog konfirmasi muat, langkah 3 menampilkan 2 KK, 3 warga, 2 akun. Langkah 3 juga dicek setelah viewport diubah ke 1280 px |

- Semua layar di atas: scroll horizontal 0, elemen keluar viewport 0, input tanpa label 0, kontrol tanpa nama 0, satu `h1`, error konsol dan HTTP 5xx 0.
- Di 1280 px beberapa tombol aksi setinggi 40 px; `NFR-FE-01` mensyaratkan 44 px untuk tampilan 360 px, dan di 360 px tombol yang sama setinggi 44 px.
- Core Web Vitals tidak diukur (bukan kriteria tiket ini).
