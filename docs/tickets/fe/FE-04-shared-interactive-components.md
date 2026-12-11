# FE-04 — Komponen interaktif bersama dan primitif UI

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | [FE-01](FE-01-theme-light-cleanup.md), [FE-03](FE-03-shared-display-primitives.md) |
| Mencakup | NFR-FE-01, NFR-FE-02, NFR-FE-03, NFR-FE-04, NFR-FE-05 |
| Kontrak halaman | `docs/system-design/pages.md` §1–§2 |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] `bun.lock` dan `package.json` tidak berubah.
- [ ] Semua kontrol interaktif memiliki target sentuh ≥ 44 × 44 px di HP, label aksesibel, dan indikator fokus keyboard yang jelas.
- [ ] `DataTable` tampil sebagai kartu di 360 px tanpa scroll horizontal dan sebagai tabel di 1280 px.
- [ ] `RichTextEditor` hanya mengeluarkan tag yang sesuai allowlist server dan dapat menyisipkan placeholder `{{key}}`.
- [ ] `bun run check`, `bun run types:check`, dan `bun run build` lulus.

## Test / verifikasi wajib

- Uji `bun run types:check` terhadap seluruh generic `DataTable<T>` dan props komponen bersama.
- Uji interaksi keyboard (`Tab`, `Enter`, `Escape`) pada `Select`, `Tabs`, dan `ConfirmDialog`.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
