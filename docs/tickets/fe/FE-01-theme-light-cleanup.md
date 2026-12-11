# FE-01 — Tema light-only emerald dan pembersihan starter kit

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-01](../be/BE-01-scaffold-laravel.md) |
| Mencakup | NFR-FE-01, NFR-FE-04, NFR-11 |
| Kontrak halaman | — |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Menetapkan fondasi visual light-only Nusawarga (`#F1F5F9` / `#FFFFFF` / `#047857`) dan membersihkan sisa dark mode serta komponen starter kit yang tidak dipakai.

## Baca dulu

- `docs/prd-frontend.md` §1–§3, §9
- `docs/decisions.md` (entri 2026-12-12)
- `docs/frontend.md`
- `resources/css/app.css`, `resources/views/app.blade.php`, `resources/js/app.ts`

## Lingkup

- Atur token warna light-only di `resources/css/app.css`: latar halaman `#F1F5F9`, permukaan kartu/popover/header `#FFFFFF`, aksen utama (`--primary`) hijau `#047857` dengan teks putih, aksen lembut `#ECFDF5`/`#D1FAE5`, teks utama `#0F172A`, teks sekunder `#64748B`, garis batas halus `#E2E8F0`, radius kartu lembut (`rounded-2xl`), serta progress bar Inertia berwarna `#047857`.
- Hapus mekanisme dark mode starter kit: skrip inline `.dark` dan class `dark` di `resources/views/app.blade.php`, pemanggilan `initializeTheme()` di `resources/js/app.ts`, `useAppearance.ts`, `AppearanceTabs.vue`, blok `.dark` di `app.css`, middleware `HandleAppearance` bila tidak lagi dirujuk test, serta utility `dark:*` pada halaman/komponen yang sudah ada.
- Perbarui `AppLogo.vue` dan `AppLogoIcon.vue`: ikon Lucide sederhana bersama teks brand **Nusawarga** berwarna `#047857` dan sublabel `RT 66 Sangatta Utara` (mengambil `app.name` dan `app.rt_label` dari shared props bila tersedia).
- Bersihkan komponen starter kit yang tidak dipakai oleh desain Nusawarga (`PlaceholderPattern.vue`, `NavFooter.vue`, varian layout auth/app duplikat yang tidak dipakai).

## Di luar lingkup

- Rombak struktur navigasi bar bawah HP dan sidebar peran (`FE-02`).
- Komponen bersama domain seperti `StatusBadge`, `DataTable`, atau `MaskedId` (`FE-03`, `FE-04`).

## Kriteria selesai

- [ ] Aplikasi selalu tampil dalam mode terang (`#F1F5F9` latar, `#FFFFFF` kartu, `#047857` aksen) meskipun OS pengguna memakai dark mode.
- [ ] Kontras teks utama, teks sekunder, dan tombol utama `#047857` memenuhi ≥ 4.5:1.
- [ ] Tidak ada file komponen mati atau referensi `useAppearance` / `AppearanceTabs` yang tersisa.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Jalankan `php artisan test` untuk memastikan penghapusan `HandleAppearance` / penyesuaian `app.blade.php` tidak merusak feature test BE yang sudah ada (`BE-01`, `BE-10`).
- Verifikasi visual halaman `/login` dan `/error` (atau halaman yang sudah ada) pada lebar 360 px dan 1280 px dengan preferensi OS dark maupun light.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
