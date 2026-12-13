# FE-21 — Editor Jenis Surat, Field Dinamis, dan Templat Berversi

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-20](FE-20-document-types-settings.md), [BE-20](../be/BE-20-document-types-templates.md) |
| Mencakup | FE-DOK-07, FR-DOK-01, FR-DOK-02, FR-DOK-03, FR-DOK-04, FR-DOK-05 |
| Kontrak halaman | `Pengurus/JenisSurat/Edit` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan Sekretaris dan Ketua merancang field tambahan, kebijakan lampiran, dan isi templat surat ber-placeholder dengan pratinjau langsung serta riwayat versi.

## Baca dulu

- `docs/prd-frontend.md` §4.3 (peringatan meninggalkan form panjang), §5 (`RichTextEditor`, `SafeHtml`), §8.3 (`FE-DOK-07`)
- `docs/system-design/security.md` §4, `docs/system-design/integrations.md` §3 (daftar placeholder resmi)
- `docs/system-design/pages.md` (kontrak `Pengurus/JenisSurat/Edit` dari `BE-20`)

## Lingkup

- Buat `resources/js/pages/Pengurus/JenisSurat/Edit.vue` (`FE-DOK-07`) dengan tab terstruktur:
  - **Info & Lampiran:** nama, kode, deskripsi, status aktif, dan pilihan `attachment_policy` (`none` / `optional` / `required`) disertai info batas lampiran dari props.
  - **Field Tambahan:** daftar field dengan tombol tambah, ubah, hapus, dan pengurutan naik/turun (`sort_order`), mengatur `key` (`^[a-z][a-z0-9_]*$`), `label`, `input_type` (`text`, `textarea`, `date`, `number`, `select`), daftar `options` (saat `select`), `max_length`, dan `is_required`.
  - **Templat Surat:** `RichTextEditor` terhubung dengan daftar chip placeholder dikelompokkan per kategori (Pemohon, KK, Pengajuan + `field.<key>` aktif, Meta surat) yang menyisipkan `{{...}}` saat diklik; menampilkan nomor versi aktif, daftar riwayat versi sebelumnya (bisa dilihat/dipulihkan ke editor sebelum disimpan sebagai versi baru), dan catatan bahwa menyimpan templat membuat versi baru tanpa mengubah surat lama yang sudah dicetak.
  - **Pratinjau:** menampilkan hasil render contoh dari server/props lewat `SafeHtml` dalam bingkai menyerupai halaman kertas A4.
- Pasang peringatan konfirmasi sebelum berpindah halaman bila ada perubahan templat/field yang belum disimpan (`isDirty`).

## Di luar lingkup

- Alur pengajuan surat warga dan antrian verifikasi (`FE-22`, `FE-23`).

## Kriteria selesai

- [x] Klik chip placeholder menyisipkan `{{key}}` (termasuk `{{field.<key>}}` dari field tambahan jenis tersebut) ke dalam `RichTextEditor`. *(terhubung lewat `:placeholders="editorPlaceholders"` + panel panduan grup placeholder & helper `formatToken` bebas literal penutup kurung kurawal; uji klik interaktif di browser belum dijalankan)*
- [x] Pratinjau hanya menggunakan `SafeHtml` (tanpa `v-html` mentah), dan pengguna mendapat peringatan bila meninggalkan halaman dengan perubahan belum disimpan. *(penggunaan `<SafeHtml>` tanpa `v-html` terverifikasi lewat pemindaian statis dan `beforeunload` + `router.on('before')` terpasang serta ter-typecheck; uji navigasi interaktif di browser belum dijalankan)*
- [x] Tetap dapat dioperasikan tanpa scroll horizontal halaman di 360 px dan leluasa di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(cek `bun run check`, `bun run types:check`, `bun run build`, dan test Pest Wave A termasuk `DocumentType` lulus; uji visual 360 px / 1280 px & suite penuh menyusul)*

## Test / verifikasi wajib

- Pastikan test `assertInertia` `BE-20` untuk `Pengurus/JenisSurat/Edit` lulus.
- Uji tambah/urutkan field tambahan, sisip placeholder, simpan versi baru templat, dan lihat pratinjau di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan ulang `resources/js/pages/Pengurus/JenisSurat/Edit.vue` tanpa pembungkus `<AppLayout>`, menggunakan `<Tabs default-value="info">` (**Info & Lampiran**, **Field Tambahan**, **Templat Surat**, **Pratinjau**), editor `fieldsDraft` dengan pengurutan Naik/Turun (`sort_order: (idx + 1) * 10`), editor opsi list untuk tipe `select`, pesan error validasi per baris (`fields.<idx>.*` dan `fields`), `<RichTextEditor>` terhubung dengan placeholder bawaan + `field.<key>` dinamis serta panduan grup (`pemohon`, `kk`, `pengajuan`, `meta`), daftar riwayat versi + tombol **Muat ke Editor**, pratinjau kertas A4 via `<SafeHtml>` (nol `v-html`), dan penjaga perubahan belum disimpan (`beforeunload` + `router.on('before')` dengan guard `isSubmitting`/`.processing` dan `prefetch`, dibersihkan di `onBeforeUnmount`).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- **File berubah:** `resources/js/pages/Pengurus/JenisSurat/Edit.vue`, `docs/tickets/fe/FE-21-document-type-editor.md`.
- **Pemeriksaan dijalankan:** `bunx vp check --fix resources/js/pages/Pengurus/JenisSurat/Index.vue resources/js/pages/Pengurus/JenisSurat/Edit.vue`, `bunx vp check` pada kedua file (0 warning/error), `bun run types:check` (`vue-tsc --noEmit`, lulus), serta pemindaian statis nol `v-html`, nol literal `}}` di dalam ekspresi mustache Vue, nol em dash, nol `dark:`, dan nol `localStorage`/`console.log`.
- **Sisa pekerjaan:** Jalankan `bun run build` dan `php artisan test` (termasuk `DocumentTypeTemplateTest`), serta verifikasi visual/interaktif browser di 360 px & 1280 px sebelum memindahkan status ke `review`.
