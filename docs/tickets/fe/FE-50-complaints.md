# FE-50 — Pengaduan Warga dan Penanganan Pengurus

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-50](../be/BE-50-complaints.md) |
| Mencakup | FE-ADU-01, FE-ADU-02, FR-ADU-01, FR-ADU-02, FR-ADU-03, NFR-FE-08 |
| Kontrak halaman | `Pengaduan/Index`, `Pengaduan/Show`, `Pengurus/Pengaduan/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan warga mengirim dan melacak pengaduan lingkungan (serta melihat pengaduan yang ditandai publik tanpa identitas pelapor) dan memungkinkan Sekretaris/Ketua menanggapi serta menyelesaikannya.

## Baca dulu

- `docs/prd-frontend.md` §5 (`FileUpload`, `Timeline`), §7 (status Pengaduan), §8.6 (`FE-ADU-01`, `FE-ADU-02`)
- `docs/system-design/workflows.md` §5
- `docs/system-design/pages.md` (kontrak pengaduan dari `BE-50`)

## Lingkup

- **`resources/js/pages/Pengaduan/Index.vue` & `Pengaduan/Show.vue` (`FE-ADU-01`):**
  - Tab **Pengaduan Saya** dan **Pengaduan Publik** (pada tampilan publik, identitas pelapor tidak dikirim/ditampilkan).
  - Dialog/form **Kirim Pengaduan** (`POST /pengaduan`): kategori (`kebersihan`, `keamanan`, `infrastruktur`, `sosial`, `lainnya`), judul, lokasi teks, deskripsi, dan unggah maksimal 3 foto laporan lewat `FileUpload` (`upload_rules`).
  - Halaman detail menampilkan foto laporan (`loading="lazy"` + pratinjau perbesar ringan), `StatusBadge`, penanda publik, serta `Timeline` riwayat tanggapan pengurus beserta foto penyelesaian.
- **`resources/js/pages/Pengurus/Pengaduan/Index.vue` (dan detail bila dipisah kontrak `BE-50`, `FE-ADU-02`):**
  - Filter status (`diterima`, `diproses`, `selesai`, `ditolak`) & kategori dengan `DataTable`.
  - Form/dialog **Ubah Status & Tanggapi** (`POST /pengurus/pengaduan/{aduan}/status`): pilihan status berikutnya sesuai `can.*` / opsi valid dari server, teks tanggapan **wajib**, dan unggah foto penyelesaian opsional.
  - Toggle/aksi **Tandai Publik / Privat** (`POST /pengurus/pengaduan/{aduan}/publik`) dengan konfirmasi jelas bahwa pengaduan publik dapat dibaca seluruh warga tanpa nama pelapor.
- Tipe TypeScript halaman di `resources/js/types/pages/Pengaduan.ts`.

## Di luar lingkup

- Notifikasi WhatsApp pengaduan (di luar cakupan sistem).

## Kriteria selesai

- [x] Pengaduan publik tidak pernah merender nama atau KK pelapor bagi warga lain.
- [x] Perubahan status oleh pengurus selalu mewajibkan isian tanggapan, dan foto laporan/penyelesaian memakai `loading="lazy"`.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-50` lulus.
- Uji kirim pengaduan dengan foto, tanggapi sampai selesai, dan toggle visibilitas publik di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan `Pengaduan/Index.vue` (tab Pengaduan Saya & Pengaduan Publik, filter status & kategori, dialog Kirim Pengaduan dengan `FileUpload` + `focusFirstError`, serta tampilan tanpa identitas pelapor).
- 2026-12-13 - Mengimplementasikan `Pengaduan/Show.vue` (detail laporan, galeri foto `aspect-[4/3]` dengan `loading="lazy"`, dialog pratinjau ringan keyboard `ArrowLeft`/`ArrowRight`/`Escape` dengan pembersihan `onBeforeUnmount`, serta linimasa riwayat tanggapan + foto penyelesaian).
- 2026-12-13 - Mengimplementasikan `Pengurus/Pengaduan/Index.vue` (filter status, kategori, dan visibilitas, info pelapor + tautan ke profil KK, dialog Ubah Status & Tanggapi dengan transisi dari `allowed_next_statuses`, `response` wajib, dan foto penyelesaian opsional, serta `ConfirmDialog` untuk toggle publik/privat).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File yang diubah:
  - `resources/js/pages/Pengaduan/Index.vue`
  - `resources/js/pages/Pengaduan/Show.vue`
  - `resources/js/pages/Pengurus/Pengaduan/Index.vue`
  - `docs/tickets/fe/FE-50-complaints.md`
- Hasil cek yang dijalankan:
  - `bun run check` (`vp check`, 108 berkas): lulus (0 warning, 0 error lint/format).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - `bun run build` (`vp build`): lulus (6,04 detik).
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse`: lulus (0 error).
  - `php artisan test`: lulus penuh (**243/243 tests**, 4087 assertions, termasuk `ComplaintTest`). *Catatan: pada run sebelumnya sempat teramati 1 flake pra-ada di backend `tests/Feature/Pengaduan/ComplaintTest.php:365` akibat urutan query timestamp tanpa tie-breaker, bukan dari kode FE; pada re-run terakhir dan suite penuh terakhir seluruhnya lulus.*
  - Audit statis antislop (`—`, `dark:`, `v-html`, `localStorage`, `console.log`, `<AppLayout>`, `loading="lazy"`): bersih.
- Sisa verifikasi:
  - Uji manual tampilan/interaksi browser pada lebar 360 px & 1280 px saat `review` / `FE-60`.
