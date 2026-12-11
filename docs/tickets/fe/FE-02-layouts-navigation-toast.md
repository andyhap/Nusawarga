# FE-02 — AuthLayout, AppLayout mobile-first, navigasi peran, dan FlashToast

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [FE-01](FE-01-theme-light-cleanup.md), [BE-10](../be/BE-10-auth-accounts.md) |
| Mencakup | NFR-FE-01, NFR-FE-03, NFR-FE-04 |
| Kontrak halaman | Shared props (`docs/system-design/pages.md` §3) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Menyediakan kerangka `AuthLayout` dan `AppLayout` yang bersih serta responsif (bar bawah di HP, sidebar di laptop), merender menu gabungan dari `nav.items` dan badge `counts`, serta menyatukan notifikasi toast.

## Baca dulu

- `docs/prd-frontend.md` §3, §4.1–§4.3, §5 (`FlashToast`)
- `docs/system-design/pages.md` §3 (Shared props & tabel key `nav.items`)
- `resources/js/layouts/AuthLayout.vue`, `resources/js/layouts/AppLayout.vue`, `resources/js/lib/flashToast.ts`

## Lingkup

- **`AuthLayout`:** kartu `#FFFFFF` membulat lembut (`rounded-2xl`, shadow halus) di tengah latar `#F1F5F9`, menampilkan `AppLogo` (`Nusawarga — RT 66 Sangatta Utara`), judul & deskripsi halaman, serta memasang `FlashToast`.
- **`AppLayout`:**
  - Header putih bersih berisi identitas aplikasi, tombol lonceng notifikasi ke `/notifikasi` dengan badge `counts.notifikasi_belum_dibaca` (tersembunyi bila 0), dan menu akun (`auth.user.display_name`, tautan Ganti Kata Sandi, tombol Keluar `POST /logout`).
  - **HP (`< 1024 px`):** bar navigasi bawah tetap (`fixed bottom-0`) berisi 4 menu utama warga (`Beranda`, `Surat`, `Iuran`, `Keluarga`) + tombol `Menu` yang membuka laci (`Sheet`) berisi grup `Lainnya` dan grup `Pengurus` (bila `nav.pengurus === true`, difilter berdasarkan key baku `nav.items`). Beri ruang bawah konten agar tidak tertutup bar bawah.
  - **Laptop (`≥ 1024 px`):** sidebar kiri bersih di permukaan putih dengan indikator menu aktif `#ECFDF5` dan teks/ikon `#047857`, menampilkan grup `Utama`, `Lainnya`, dan `Pengurus` beserta angka antrian dari `counts` (`surat_perlu_tindakan`, `perubahan_menunggu`, `peminjaman_menunggu`, `laporan_kas_menunggu`, `tarif_menunggu`).
  - **Mode paksa ganti sandi (`auth.user?.must_change_password === true`):** sembunyikan bar bawah, sidebar, laci menu, dan lonceng notifikasi; hanya tampilkan header brand dan tombol **Keluar**.
- **`FlashToast`:** satukan `resources/js/lib/flashToast.ts` dan pemasangan `<Toaster />` (`vue-sonner`) di `AuthLayout` maupun `AppLayout` sehingga baik `page.props.flash.success` / `page.props.flash.error` maupun event `Inertia::flash('toast')` (status 419) selalu muncul sebagai toast berbahasa Indonesia.
- Untuk route menu yang halamannya belum dibuat di BE, arahkan ke path baku di `system-design/routes.md` tanpa menurunkan izin dari `roles` di sisi klien (hanya mengikuti `nav.items`).

## Di luar lingkup

- Halaman `/notifikasi` (`FE-24`).
- Halaman Beranda `/` (`FE-41`).

## Kriteria selesai

- [ ] Di lebar 360 px, bar bawah menampilkan 4 menu utama + tombol `Menu` dengan target sentuh ≥ 44 × 44 px tanpa scroll horizontal; di 1280 px, bar bawah hilang dan berganti sidebar kiri.
- [ ] Item grup Pengurus hanya muncul sesuai key di `nav.items`, dan angka badge `counts` tampil pada menu antrian yang relevan.
- [ ] Saat `must_change_password === true`, seluruh navigasi selain tombol Keluar disembunyikan.
- [ ] `flash.success`, `flash.error`, dan respons 419 menampilkan toast di `AppLayout` maupun `AuthLayout`.
- [ ] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Uji tampilan dan interaksi laci menu di 360 px serta sidebar di 1280 px untuk akun warga biasa, pengurus (`nav.pengurus = true`), dan akun `must_change_password = true`.
- Pastikan navigasi keyboard (`Escape` menutup laci/dropdown, fokus terlihat) berjalan baik.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
