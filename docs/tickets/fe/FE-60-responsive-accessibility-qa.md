# FE-60 — Audit Responsif (360 px & 1280 px), Aksesibilitas, dan Keamanan UI

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | Seluruh tiket `FE-10` s.d. `FE-54` |
| Mencakup | NFR-FE-01, NFR-FE-02, NFR-FE-03, NFR-FE-04, NFR-FE-05, NFR-FE-06, NFR-FE-07, NFR-FE-08 |
| Kontrak halaman | Semua halaman di `docs/system-design/pages.md` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Daftar periksa seluruh 43 layar (`FE-*` di `prd-frontend.md` §8) terverifikasi lulus di 360 px dan 1280 px serta dicatat di bagian Hasil.
- [ ] Grep `v-html` di `resources/js/` hanya menemukan `SafeHtml.vue`; grep `localStorage`/`sessionStorage`/`console.log` bebas dari data pribadi/rahasia.
- [ ] `bun run check`, `bun run types:check`, `bun run build`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, dan `php artisan test` seluruhnya lulus.

## Test / verifikasi wajib

- Jalankan seluruh perintah verifikasi di `AGENTS.md` §7.4 dan catat hasilnya.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
