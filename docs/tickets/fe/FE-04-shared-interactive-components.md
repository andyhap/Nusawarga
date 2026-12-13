# FE-04 — Komponen interaktif bersama dan primitif UI

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [FE-01](FE-01-theme-light-cleanup.md), [FE-03](FE-03-shared-display-primitives.md) |
| Mencakup | NFR-FE-01, NFR-FE-02, NFR-FE-03, NFR-FE-04, NFR-FE-05 |
| Kontrak halaman | `docs/system-design/pages.md` §1–§2 |
| Dikerjakan oleh | Agent FE-03/04 |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menyediakan primitif UI yang belum ada di starter kit serta lima komponen interaktif bersama (`DataTable`, `FormField`, `ConfirmDialog`, `FileUpload`, `RichTextEditor`) tanpa menambah paket npm/bun baru.

## Baca dulu

- `docs/prd-frontend.md` §3, §5, §9
- `docs/system-design/security.md` §3 (aturan upload), §4 (allowlist HTML templat & pengumuman)
- `AGENTS.md` §5 (aturan lockfile & larangan menambah dependency tanpa izin)
- `package.json` (`reka-ui`, `@lucide/vue`, `@vueuse/core` sudah tersedia)

## Lingkup

- Tambahkan primitif UI lokal di `resources/js/components/ui/` di atas `reka-ui` dan Tailwind (tanpa `bun add`): `Select`, `Textarea`, `Tabs`, `Table`, dan `Switch`, mengikuti gaya bersih kartu/input membulat dan fokus hijau `#047857`.
- **`DataTable.vue`:**
  - Menerima `Paginated<T>`, definisi kolom, slot filter/pencarian di bagian atas, slot kartu mobile (`< 1024 px`), serta `EmptyState` otomatis saat `data.length === 0`.
  - Di desktop (`≥ 1024 px`) tampil sebagai tabel bersih di dalam kartu `#FFFFFF`; di HP (`< 1024 px`) berubah menjadi tumpukan kartu putih tanpa scroll horizontal.
  - Navigasi halaman (`prev`/`next` + informasi halaman & total) memakai Inertia `router.get` dengan `preserveState` / `preserveScroll`.
- **`FormField.vue` + input uang (`MoneyInput.vue`):**
  - Menghubungkan `<Label :for="id">`, kontrol input, teks bantuan (`aria-describedby`), tanda wajib, dan `InputError`.
  - Helper `focusFirstError(errors)` untuk memindahkan fokus otomatis ke field pertama yang gagal validasi.
  - `MoneyInput.vue` menerima hanya digit integer rupiah namun menampilkan pemisah ribuan (`25.000`) dengan awalan `Rp`.
- **`ConfirmDialog.vue`:**
  - Dialog konfirmasi aksesibel (fokus terperangkap, `Escape` untuk batal, target sentuh ≥ 44 px) untuk aksi krusial.
  - Mendukung varian `default` (`#047857`) dan `destructive` (`#DC2626`), opsi kolom input alasan wajib (`requireReason`), serta opsi ketik ulang teks konfirmasi (`confirmTextMatch`, mis. username Ketua baru).
- **`FileUpload.vue`:**
  - Menerima `UploadRules` (`max_files`, `max_kb`, `mimes`), mendukung pemilihan dari galeri maupun kamera HP, menampilkan pratinjau thumbnail gambar / nama & ukuran berkas PDF, menolak awal berkas yang melebihi ukuran atau tipe tidak sesuai dengan pesan bahasa Indonesia ramah, menampilkan indikator progres unggah, serta mendukung daftar berkas lama yang bisa ditandai hapus.
- **`RichTextEditor.vue`:**
  - Editor teks berformat ringan tanpa pustaka pihak ketiga, menghasilkan HTML bersih yang hanya memakai tag dalam allowlist `security.md` §4 (`p, br, strong, em, u, ol, ul, li, table, tr, td, th, h3, h4`, dan perataan teks `span[style=text-align]`).
  - Menyediakan prop opsional `placeholders: { key: string; label: string }[]` berupa deretan tombol/chip untuk menyisipkan `{{key}}` tepat di posisi kursor (dipakai di editor templat surat `FE-21`).

## Di luar lingkup

- Pemakaian komponen-komponen ini pada halaman fitur modul (dikerjakan di `FE-10` s.d. `FE-54`).

## Kriteria selesai

- [x] `bun.lock` dan `package.json` tidak berubah.
- [ ] Semua kontrol interaktif memiliki target sentuh ≥ 44 × 44 px di HP, label aksesibel, dan indikator fokus keyboard yang jelas. *(inspeksi kode terpenuhi; uji keyboard browser `Tab`/`Enter`/`Escape` belum dijalankan)*
- [x] `DataTable` tampil sebagai kartu di 360 px tanpa scroll horizontal dan sebagai tabel di 1280 px. *(inspeksi kode terpenuhi; uji visual browser 360 px & 1280 px belum dijalankan)*
- [x] `RichTextEditor` hanya mengeluarkan tag yang sesuai allowlist server dan dapat menyisipkan placeholder `{{key}}`.
- [x] `bun run check`, `bun run types:check`, dan `bun run build` lulus.

## Test / verifikasi wajib

- Uji `bun run types:check` terhadap seluruh generic `DataTable<T>` dan props komponen bersama.
- Uji interaksi keyboard (`Tab`, `Enter`, `Escape`) pada `Select`, `Tabs`, dan `ConfirmDialog`.

## Log kerja

- 2026-12-13 - Memperbarui `DialogContent.vue` & `SheetContent.vue` (`bg-white`, `rounded-2xl` pada dialog, tombol tutup minimal `min-h-11 min-w-11`), menyelaraskan `select/` ke tema light-only, serta menambah primitif lokal berbasis `reka-ui` + Tailwind tanpa mengubah `package.json`/`bun.lock`: `textarea/`, `tabs/`, `table/`, dan `switch/`.
- 2026-12-13 - Membuat `resources/js/lib/form.ts` (`focusFirstError`) serta komponen interaktif bersama: `FormField.vue`, `MoneyInput.vue`, `DataTable.vue`, `ConfirmDialog.vue`, `FileUpload.vue`, `RichTextEditor.vue`, dan barrel export `resources/js/components/shared/index.ts`.
- 2026-12-13 - `FileUpload.vue` menormalisasi `UploadRules.mimes` baik berupa ekstensi (`jpg`, `pdf`) maupun MIME type (`image/jpeg`, `application/pdf`) agar konsisten dengan seluruh kontrak di `pages.md`, dan membersihkan object URL via `URL.revokeObjectURL` saat hapus/unmount. `RichTextEditor.vue` memakai DOM parser/serializer allowlist klien tanpa `v-html` di luar `SafeHtml.vue`.

- 2026-12-13 - Memperbaiki ekspresi template `RichTextEditor.vue` (`formatPlaceholderToken`) agar tidak memicu parse error `}}` pada kompilasi `@vue/compiler-core` saat `vp build`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Belum dicentang: Escape menutup 57 dialog dan Enter mengaktifkan tab sudah diuji; navigasi panah antar-tab dan tampilan indikator fokus belum diuji khusus. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- Berkas penting:
  - `resources/js/components/ui/dialog/DialogContent.vue`, `resources/js/components/ui/sheet/SheetContent.vue`, `resources/js/components/ui/select/{SelectContent,SelectItem,SelectTrigger}.vue`
  - `resources/js/components/ui/textarea/*`, `resources/js/components/ui/tabs/*`, `resources/js/components/ui/table/*`, `resources/js/components/ui/switch/*`
  - `resources/js/lib/form.ts`
  - `resources/js/components/shared/{FormField,MoneyInput,DataTable,ConfirmDialog,FileUpload,RichTextEditor}.vue`, `resources/js/components/shared/index.ts`
- Cek yang dijalankan:
  - `bun run check`: lulus (109 berkas terformat, 0 peringatan/galat lint pada 102 berkas).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus.
- Dijalankan oleh koordinator pasca perbaikan `RichTextEditor.vue`: `bun run check`, `bun run types:check`, `bun run build` (`vp build` 3.53s) lulus.
- Belum dijalankan: uji manual interaktif keyboard (`Tab`, `Enter`, `Escape`) dan responsivitas 360 px / 1280 px di browser.
