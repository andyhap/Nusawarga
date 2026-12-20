# FE-61 — Animasi halus ikon navigasi dan EmptyState

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Polesan |
| Bergantung pada | FE-02, FE-03, FE-60 |
| Mencakup | NFR-FE-01, NFR-FE-03, NFR-FE-04 |
| Kontrak halaman | — (tanpa perubahan kontrak) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-20 / 2026-12-20 |

## Tujuan

Ikon menu dan ikon kondisi kosong memberi umpan balik gerak yang halus dan tenang, supaya warga (banyak yang sudah tua) merasa tombolnya merespons tanpa dibuat pusing.

## Baca dulu

- `docs/prd-frontend.md` §3 (tampilan visual), §4 (navigasi), §9 (`NFR-FE-01`, `NFR-FE-03`, `NFR-FE-04`)
- `docs/frontend.md` §5 (animasi menghormati `prefers-reduced-motion`)
- `resources/js/layouts/AppLayout.vue`, `resources/js/components/shared/EmptyState.vue`, `resources/css/app.css`

## Lingkup

- Ikon menu sidebar desktop (≥1024 px), sheet "Menu" mobile (memakai grup menu yang sama), dan bottom nav mobile mendapat transisi halus saat hover, `focus-visible`, dan tap (`:active`), plus transisi warna lembut saat item menjadi aktif.
- Ikon `EmptyState` muncul dengan fade dan skala kecil satu kali saat tampil.
- Batasan gerak (dicatat di `docs/decisions.md` 2026-12-20): durasi 150–250 ms, easing `ease-out`, geser paling jauh 2 px atau skala paling besar berubah 5–10%, hanya `transform`/`opacity`/`color`, tidak ada animasi berulang, dan semuanya mati di bawah `prefers-reduced-motion: reduce`.

## Di luar lingkup

- Animasi halaman/route.
- Ikon lain (tombol, status, halaman Error, notifikasi di header).
- Library animasi baru (cukup Tailwind dan `tw-animate-css` yang sudah ada).

## Kriteria selesai

- [x] Ikon sidebar, sheet "Menu", dan bottom nav bergerak halus saat hover, fokus keyboard, dan tap; warna ikon berpindah lembut saat item jadi aktif.
- [x] Ikon `EmptyState` muncul sekali dengan fade dan skala kecil, tanpa animasi berulang.
- [x] Di bawah `prefers-reduced-motion: reduce` tidak ada gerakan (kelas `motion-safe:` dan blok global di `app.css`).
- [x] Tidak ada layout shift: ukuran ikon tetap `size-5`/`size-6`, tinggi item menu tetap ≥44 px, perilaku navigasi dan atribut aria tidak berubah.
- [x] Untuk FE: bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, dan `bun run build` lulus (serta `php artisan test` lulus bila menyentuh route/shared props).

## Test / verifikasi wajib

- `bun run check`, `bun run types:check`, `bun run build`.
- QA browser headless di 360 px dan 1280 px: ukur kotak ikon dan item menu sebelum/sesudah hover, cek tidak ada scroll horizontal, dan emulasi `prefers-reduced-motion: reduce` (transform tetap `none` saat hover, animasi EmptyState `none`).

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

- 2026-12-20 — Tiket dibuat atas permintaan pengguna ("animasi ikon sidebar sama EmptyState, sederhana, tidak bikin orang tua pusing"). Tidak ada dokumen yang mengatur animasi sebelumnya; aturan gerak dicatat sebagai keputusan baru.
- 2026-12-20 — Implementasi hanya kelas Tailwind di `AppLayout.vue` dan `EmptyState.vue`. Grup menu (`ReuseNavGroups`) dipakai sidebar desktop dan sheet "Menu", jadi satu perubahan mencakup keduanya. Sidebar/sheet: ikon geser 2 px ke kanan saat hover dan `focus-visible`, mengecil ke 95% saat ditekan. Bottom nav (termasuk tombol "Menu"): ikon naik 2 px saat hover dan `focus-visible`, mengecil ke 95% saat ditekan; garis penanda aktif di atas item muncul dengan fade 200 ms. `AppLayout` adalah layout persisten Inertia, jadi perpindahan warna ikon dan latar saat item jadi aktif memakai transisi biasa (200 ms `ease-out`). `EmptyState`: kotak ikon `animate-in fade-in-0 zoom-in-90` 200 ms sekali jalan.
- 2026-12-20 — Varian `hover:` Tailwind v4 hanya aktif di perangkat yang mendukung hover (`@media (hover: hover)`), jadi ikon tidak "tertinggal naik" setelah tap di HP.
- 2026-12-20 — Disetujui pengguna setelah dicoba di localhost; status `done`.

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->

**File penting**

- `resources/js/layouts/AppLayout.vue`: kelas transisi pada ikon menu sidebar/sheet, ikon bottom nav, tombol "Menu", dan garis penanda aktif.
- `resources/js/components/shared/EmptyState.vue`: animasi masuk sekali pada kotak ikon.
- `docs/decisions.md` (entri 2026-12-20), `docs/prd-frontend.md` §3 (butir "Gerak"), tiket ini, dan `PROGRESS.md`.

**Cek yang dijalankan (2026-12-20)**

- `bun run check`: lulus (format dan lint 102 file tanpa peringatan).
- `bun run types:check` (`vue-tsc --noEmit`): lulus setelah route helper Wayfinder dibuat oleh `bun run build` (run pertama di worktree baru gagal karena `@/routes/*` belum dibuat, bukan karena perubahan ini).
- `bun run build`: lulus. CSS hasil build berisi `.motion-safe\:animate-in` di dalam `@media (prefers-reduced-motion: no-preference)`.
- `php artisan test`: 254 test lulus, 4198 assertion.
- QA browser Chromium headless (Playwright) terhadap `php artisan serve` di DB `nusawarga_test` dengan akun dummy `qa_ketua` (data dibuat factory, tanpa data warga asli), dua mode `prefers-reduced-motion`:
  - `no-preference`, 1280 px: ikon sidebar `translate: 2px` saat hover dan saat fokus Tab (`Beranda`), `scale: 0.95` saat ditekan; durasi 0.2 s, easing `cubic-bezier(0, 0, 0.2, 1)` (`ease-out`). Kotak link tetap 231 × 44 px, ikon tetap 20 × 20 px. Klik pindah ke `/surat` dan item aktif ikut berganti. `EmptyState` (`/pengurus/kk`): `animation-name: enter`, 0.2 s, `iteration-count: 1`, sudah selesai saat diperiksa, kotak tetap 48 px.
  - `no-preference`, 360 px: ikon bottom nav dan tombol "Menu" `translate: 0 -2px` saat hover, `scale: 0.95` saat ditekan; item tetap 72 × 56 px. Ikon di sheet "Menu" `translate: 2px` saat hover, item tetap 320 × 44 px.
  - `reduce`: semua `translate`/`scale` tetap `none` saat hover, fokus, dan ditekan; `EmptyState` `animation-name: none`; durasi transisi 0.01 ms dari blok global.
  - Scroll horizontal (`scrollWidth - clientWidth`): 0 di 1280 px, 360 px, dan 360 px dengan sheet terbuka, di kedua mode. Tidak ada error konsol atau `pageerror`.

**Asumsi**

- Tekan (`:active`) memakai skala 95% (mengecil 5%), masih di dalam batas "skala berubah paling besar 5–10%".
- Ikon lonceng notifikasi di header tidak termasuk "ikon sidebar" sehingga tidak diubah.

**Sisa pekerjaan**

- Tidak ada. Uji rasa oleh pengguna lansia di HP nyata belum dilakukan.
