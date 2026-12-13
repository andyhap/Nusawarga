# FE-53 — Galeri Dokumentasi Kegiatan

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-42](FE-42-events-contacts-statistics.md), [BE-52](../be/BE-52-event-documentation.md) |
| Mencakup | FE-INF-06, FR-INF-06, NFR-FE-08 |
| Kontrak halaman | `Kegiatan/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menampilkan arsip catatan dan galeri foto dokumentasi pada kegiatan yang sudah berlalu bagi seluruh warga, serta menyediakan antarmuka unggah dokumentasi bagi Sekretaris dan Ketua.

## Baca dulu

- `docs/prd-frontend.md` §5 (`FileUpload`), §8.5 (`FE-INF-06`), §9 (`NFR-FE-08`)
- `docs/system-design/security.md` §3 (maks 10 foto, ≤ 5 MB sebelum resize)
- `docs/system-design/pages.md` (pembaruan kontrak `Kegiatan/Show` dari `BE-52`)

## Lingkup

- Lengkapi `resources/js/pages/Kegiatan/Show.vue` (`FE-INF-06`):
  - Bagian **Dokumentasi Kegiatan** untuk kegiatan yang sudah selesai: menampilkan catatan ringkas pelaksanaan dan kisi foto responsif (2 kolom di HP 360 px, 3–4 kolom di desktop 1280 px) memakai URL foto hasil resize server dan `loading="lazy"`.
  - Dialog pratinjau foto ringan (navigasi foto sebelumnya/berikutnya dan tutup dengan `Escape`, tanpa pustaka galeri eksternal).
  - Panel/dialog **Unggah / Perbarui Dokumentasi** (`POST /pengurus/kegiatan/{kegiatan}/dokumentasi`, hanya tampil bila `can.manage_documentation === true`): input catatan kegiatan, `FileUpload` hingga 10 foto sesuai `upload_rules`, serta opsi menghapus foto dokumentasi tertentu bila didukung kontrak `BE-52`.

## Di luar lingkup

- Jadwal kegiatan dan RSVP (`FE-42`).

## Kriteria selesai

- [x] Seluruh foto galeri memakai `loading="lazy"`, proporsional tanpa merusak tata letak, dan pratinjau layar penuh dapat dioperasikan dengan sentuhan maupun keyboard (`Escape`, panah kiri/kanan).
- [x] Form unggah hanya tampil berdasarkan `can.*` dari server dan mematuhi `upload_rules` (maks 10 foto).
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-52` lulus.
- Uji unggah multi-foto dokumentasi dan penjelajahan galeri foto di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Melengkapi bagian `#event-documentation` pada `resources/js/pages/Kegiatan/Show.vue` untuk tiket `FE-53` (`FE-INF-06`, `FR-INF-06`, `NFR-FE-08`) sambil mempertahankan seluruh fitur `FE-42` (detail kegiatan, tautan rekap kehadiran, dan RSVP KK) serta menjaga aturan antislop (tanpa `dark:`, tanpa `v-html`, tanpa `localStorage`/`console.log`, tanpa em dash, dan `loading="lazy"` pada seluruh `<img>`).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File diubah:
  - `resources/js/pages/Kegiatan/Show.vue`:
    - Bagian `#event-documentation` (tampil saat `props.event.has_ended || props.documentation !== null || props.can.manage_documentation`) dengan header **Dokumentasi Kegiatan**, `<DateLabel v-if="props.documentation?.updated_at" :value="props.documentation.updated_at" show-time />`, dan tombol aksi `min-h-11` `#047857` saat `props.can.manage_documentation`.
    - Catatan pelaksanaan (`props.documentation.notes`) bila terisi, kisi foto responsif (`grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3`) dengan kartu `aspect-[4/3]` dan `<img>` memakai `loading="lazy"`, `width`, `height`, dan `object-cover`, serta `<EmptyState>` ramah saat kegiatan selesai namun dokumentasi masih kosong.
    - Dialog pratinjau foto ringan (lightbox) tanpa pustaka tambahan: gambar penuh (`loading="lazy"`), judul/caption, indikator `Foto X dari Y`, tombol **Sebelumnya**, **Berikutnya**, dan **Tutup** (`min-h-11`), serta listener `keydown` (`Escape`, `ArrowLeft`, `ArrowRight`) yang hanya aktif saat lightbox terbuka dan dibersihkan di `onBeforeUnmount`.
    - Dialog **Unggah / Perbarui Dokumentasi** (`v-if="props.can.manage_documentation"`) yang mengirim `POST /pengurus/kegiatan/${props.event.public_id}/dokumentasi` (`forceFormData: true` + `focusFirstError`) dengan `<Textarea>` `notes`, `<FileUpload>` terhubung ke `props.upload_rules`, `existingPhotoFiles`, `removePhotoIds`, `accept-capture`, `progress`, serta penanganan error `event`, `notes`, `photos`, `photos.*`, dan `remove_photo_ids`.
- Pemeriksaan yang dijalankan:
  - `bun run check` (`vp check`, 108 berkas): lulus (0 warning/error).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - `bun run build` (`vp build`): lulus (6,04 detik).
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse`: lulus (0 error).
  - `php artisan test`: lulus penuh (**243/243 tests**, 4087 assertions, termasuk `EventDocumentationTest`).
  - Audit statis antislop (`loading="lazy"` di semua `<img>`, nol em dash, nol `v-html`): bersih.
- Belum dijalankan:
  - Uji interaktif & tata letak browser langsung pada lebar 360 px dan 1280 px saat `review` / `FE-60`.
