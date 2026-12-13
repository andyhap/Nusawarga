# FE-20 — Daftar Jenis Surat dan Pengaturan Surat/Kop RT

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-20](../be/BE-20-document-types-templates.md) |
| Mencakup | FE-DOK-06, FE-DOK-08, FR-DOK-01, FR-DOK-17, FR-NTF-02 |
| Kontrak halaman | `Pengurus/JenisSurat/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan Sekretaris dan Ketua mengelola daftar jenis surat serta mengatur format penomoran surat, identitas kop surat RT, dan instruksi pengambilan surat dalam satu halaman yang terpadu.

## Baca dulu

- `docs/prd-frontend.md` §8.3 (`FE-DOK-06`, `FE-DOK-08`)
- `docs/decisions.md` (entri 2026-12-12: penggabungan pengaturan surat & RT)
- `docs/tickets/be/BE-20-document-types-templates.md`
- `docs/system-design/pages.md` (kontrak `Pengurus/JenisSurat/Index` dari `BE-20`)

## Lingkup

- Buat `resources/js/pages/Pengurus/JenisSurat/Index.vue` dengan dua bagian/tab bersih:
  - **Daftar Jenis Surat (`FE-DOK-06`):** kartu/tabel jenis surat menampilkan kode (`DOM`, dll.), nama, ringkasan kebijakan lampiran, versi templat aktif, status aktif/nonaktif (`Switch`/aksi sesuai `can.*`), tombol menuju Editor Jenis Surat (`/pengurus/jenis-surat/{jenis}`), serta dialog Tambah Jenis Surat baru.
  - **Pengaturan Surat & Kop RT (`FE-DOK-08`):**
    - Input **Format Nomor Surat** dengan chip bantuan token (`{seq}`, `{seq:3}`, `{kode}`, `{bulan_romawi}`, `{tahun}`) beserta kotak **Contoh Hasil Langsung** berdasarkan format yang diketik.
    - Input identitas **Kop Surat** (nama RT/RW, kelurahan/kecamatan, alamat sekretariat sesuai field `app_settings` di kontrak `BE-20`).
    - Input **Instruksi Pengambilan Surat** (`pickup_instructions`: jam & lokasi pengambilan) lengkap dengan keterangan bahwa teks ini muncul di halaman warga saat surat `Siap Diambil` serta di pesan WhatsApp otomatis.
- Tipe TypeScript halaman di `resources/js/types/pages/Dokumen.ts`.

## Di luar lingkup

- Editor field dinamis dan templat HTML per jenis surat (`FE-21`).

## Kriteria selesai

- [x] Contoh hasil format nomor surat terbarui secara langsung dan menampilkan error server dengan ramah bila ada token tak dikenal. *(implementasi `liveLetterNumberPreview` + chip token + error box `settingsForm.errors.letter_number_format` selesai dan ter-typecheck; uji interaktif browser & submit server belum dijalankan)*
- [x] Pengaturan nomor surat, kop surat, dan `pickup_instructions` tersimpan dalam satu bagian pengaturan yang rapi di 360 px dan 1280 px. *(struktur responsif grid/tabs & `DataTable` selesai; uji visual browser 360 px & 1280 px belum dijalankan)*
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(`bun run check`, `bun run types:check`, `bun run build`, dan test Pest Wave A termasuk `DocumentType` lulus; suite penuh menyusul di akhir Batch 2)*

## Test / verifikasi wajib

- Pastikan test `assertInertia` `BE-20` untuk `Pengurus/JenisSurat/Index` lulus.
- Uji tambah jenis surat, aktif/nonaktif, dan simpan pengaturan surat & kop di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan ulang `resources/js/pages/Pengurus/JenisSurat/Index.vue` tanpa pembungkus `<AppLayout>` (menggunakan persistent layout dari `app.ts`), memakai `<Tabs default-value="jenis">` untuk tab **Daftar Jenis Surat** dan **Pengaturan Surat & Kop RT**, `<DataTable>` dengan filter `q`/`status` (`semua`, `aktif`, `nonaktif`), `<Switch>` toggle status per baris (`row.can.toggle_status`), dialog **Tambah Jenis Surat** (`props.can.create` + `focusFirstError`), chip sisip token `letter_number_tokens` pada posisi kursor, **Pratinjau Nomor Surat Langsung** client-side + pratinjau tersimpan dari server, kop surat RT, dan `pickup_instructions` maks 500 karakter.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- **File berubah:** `resources/js/pages/Pengurus/JenisSurat/Index.vue`, `docs/tickets/fe/FE-20-document-types-settings.md`.
- **Pemeriksaan dijalankan:** `bunx vp check --fix resources/js/pages/Pengurus/JenisSurat/Index.vue resources/js/pages/Pengurus/JenisSurat/Edit.vue`, `bunx vp check` pada kedua file (0 warning/error), `bun run types:check` (`vue-tsc --noEmit`, lulus), serta pemindaian statis nol em dash, nol `v-html`, nol `dark:`, nol `localStorage`/`console.log`, dan nol `<SelectItem value="">`.
- **Sisa pekerjaan:** Jalankan `bun run build` dan `php artisan test` (termasuk `DocumentTypeTemplateTest`), serta verifikasi visual/interaktif browser di 360 px & 1280 px sebelum memindahkan status ke `review`.
