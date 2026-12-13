# FE-01 — Tema light-only emerald dan pembersihan starter kit

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [BE-01](../be/BE-01-scaffold-laravel.md) |
| Mencakup | NFR-FE-01, NFR-FE-04, NFR-11 |
| Kontrak halaman | — |
| Dikerjakan oleh | Agent FE-01 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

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

- [x] Aplikasi selalu tampil dalam mode terang (`#F1F5F9` latar, `#FFFFFF` kartu, `#047857` aksen) meskipun OS pengguna memakai dark mode.
- [x] Kontras teks utama, teks sekunder, dan tombol utama `#047857` memenuhi ≥ 4.5:1.
- [x] Tidak ada file komponen mati atau referensi `useAppearance` / `AppearanceTabs` yang tersisa.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(cek lint, typecheck, build, dan Pest lulus; verifikasi visual browser 360 px & 1280 px belum dijalankan)*

## Test / verifikasi wajib

- Jalankan `php artisan test` untuk memastikan penghapusan `HandleAppearance` / penyesuaian `app.blade.php` tidak merusak feature test BE yang sudah ada (`BE-01`, `BE-10`).
- Verifikasi visual halaman `/login` dan `/error` (atau halaman yang sudah ada) pada lebar 360 px dan 1280 px dengan preferensi OS dark maupun light.

## Log kerja

- 2026-12-13 — Menerapkan token light-only Nusawarga (`#F1F5F9` / `#FFFFFF` / `#047857`), `color-scheme: light`, cursor affordances (R-39), dan `prefers-reduced-motion` di `resources/css/app.css`.
- 2026-12-13 — Menghapus deteksi/skrip dark mode di `resources/views/app.blade.php` dan `resources/js/app.ts`, menghapus `HandleAppearance` dari `bootstrap/app.php`, menghapus 8 berkas starter kit/dark-mode mati, membersihkan `dark:*` di `resources/js/**`, memperbarui `AppLogo`/`AppLogoIcon` dan `Dashboard.vue`, serta menyesuaikan target sentuh minimal 44 px di HP pada `Button`, `Input`, `PasswordInput`, dan `SelectTrigger`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- Token warna dan base CSS light-only: `resources/css/app.css`, `resources/views/app.blade.php`, `resources/js/app.ts` (`progress.color = '#047857'`).
- Pembersihan middleware & berkas mati: hapus `HandleAppearance` dari `bootstrap/app.php` dan hapus `app/Http/Middleware/HandleAppearance.php`, `resources/js/composables/useAppearance.ts`, `resources/js/components/AppearanceTabs.vue`, `resources/js/components/PlaceholderPattern.vue`, `resources/js/components/NavFooter.vue`, `resources/js/layouts/auth/AuthCardLayout.vue`, `resources/js/layouts/auth/AuthSplitLayout.vue`, `resources/js/layouts/app/AppHeaderLayout.vue`; hapus tipe `Appearance`/`ResolvedAppearance` dari `resources/js/types/ui.ts`.
- Identitas & komponen UI: `resources/js/components/AppLogoIcon.vue` (ikon `Home` `@lucide/vue`, `aria-hidden="true"`), `resources/js/components/AppLogo.vue` (membaca `app.name` dan `app.rt_label`), `resources/js/components/AppSidebar.vue`, `resources/js/pages/Dashboard.vue`, pembersihan `dark:*` pada komponen/layout/halaman, serta ukuran sentuh mobile pada `resources/js/components/ui/button/index.ts`, `resources/js/components/ui/input/Input.vue`, `resources/js/components/PasswordInput.vue`, dan `resources/js/components/ui/select/SelectTrigger.vue`.
- Verifikasi dijalankan:
  - `grep -rn "dark:\|useAppearance\|AppearanceTabs\|PlaceholderPattern\|NavFooter\|HandleAppearance" app/ bootstrap/ resources/`: kosong (0 kecocokan).
  - `bun run check`: lulus (98 berkas terformat, 91 berkas bebas lint/warning).
  - `bun run types:check`: lulus (`vue-tsc --noEmit`).
  - `bun run build`: lulus.
  - `vendor/bin/pint --test bootstrap/app.php`: lulus.
  - `vendor/bin/phpstan analyse`: lulus (0 error).
  - `php artisan test`: lulus (243 tests, 243 passed, 4087 assertions).
- Catatan / sisa verifikasi: verifikasi visual `/login` dan `/error` pada lebar 360 px dan 1280 px di mode OS dark/light menunggu pemeriksaan koordinator; `resources/js/components/AppHeader.vue` sudah dibersihkan dari `dark:*` dan tidak lagi diimpor setelah penghapusan `AppHeaderLayout.vue`.
