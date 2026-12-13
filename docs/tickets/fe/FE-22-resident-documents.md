# FE-22 — Surat Saya, Form Pengajuan Dinamis, dan Detail Pengajuan Warga

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-21](../be/BE-21-document-requests-flow.md), [BE-22](../be/BE-22-document-pdf.md) |
| Mencakup | FE-DOK-01, FE-DOK-02, FE-DOK-03, FR-DOK-05, FR-DOK-06, FR-DOK-07, FR-DOK-10, FR-DOK-11, FR-DOK-13, FR-DOK-14, FR-DOK-15, FR-DOK-16 |
| Kontrak halaman | `Dokumen/Index`, `Dokumen/Create`, `Dokumen/Show` (`docs/system-design/pages.md` §4.2) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan warga mengajukan surat dari HP secara mudah, melacak riwayat status, memperbaiki pengajuan bila diminta, melihat pratinjau ber-watermark, serta meminta salinan surat lama.

## Baca dulu

- `docs/prd-frontend.md` §6, §7, §8.3 (`FE-DOK-01`, `FE-DOK-02`, `FE-DOK-03`)
- `docs/system-design/workflows.md` §1
- `docs/system-design/pages.md` §4.2 (`Dokumen/Show` sudah `draf`; pastikan `Dokumen/Index` & `Dokumen/Create` dari `BE-21` minimal `draf` sebelum mulai)

## Lingkup

- **`resources/js/pages/Dokumen/Index.vue` (`FE-DOK-01`):**
  - Daftar pengajuan KK sendiri (`DataTable` kartu mobile-first) menampilkan jenis surat, pemohon, tanggal ajukan, nomor surat (bila sudah ada), penanda `Salinan`, dan `StatusBadge` (termasuk sorotan khusus bila ada yang `perlu_perbaikan` atau `siap_diambil`).
  - Tombol utama `#047857` **Ajukan Surat** (membuka pemilih jenis surat aktif atau mengarah ke `/surat/baru/{jenis}` sesuai kontrak `BE-21`).
- **`resources/js/pages/Dokumen/Create.vue` (`FE-DOK-02`):**
  - Pilih anggota keluarga aktif sebagai pemohon (tanpa mengetik ulang biodata), input keperluan, render komponen input secara dinamis berdasarkan skema `fields` (`text`, `textarea`, `number`, `date`, `select`), dan `FileUpload` sesuai `attachment_policy` serta `upload_rules`.
- **`resources/js/pages/Dokumen/Show.vue` (`FE-DOK-03`):**
  - Banner menonjol hijau lembut saat status `siap_diambil` menampilkan teks instruksi pengambilan surat; banner kuning saat `perlu_perbaikan` menampilkan `status_note`; banner merah saat `ditolak` menampilkan alasan; info penanda "Diteruskan ke RW/Desa" bila `forwarded_to_rw_at` terisi.
  - Ringkasan pemohon (`MaskedId` NIK), keperluan, isian field tambahan, daftar lampiran dengan tautan unduh aman, dan `Timeline` riwayat status.
  - Aksi murni mengikuti `can.*`:
    - `can.resubmit`: form perbaikan (`PUT /surat/{pengajuan}`) memakai `form_schema` untuk mengubah keperluan, `field_values`, menambah lampiran baru, dan menandai `remove_attachment_ids`.
    - `can.cancel`: `ConfirmDialog` untuk `POST /surat/{pengajuan}/batal`.
    - `can.preview`: tombol buka/unduh pratinjau PDF ber-watermark (`GET /surat/{pengajuan}/pratinjau`).
    - `can.request_copy`: dialog input keperluan baru untuk `POST /surat/{pengajuan}/salinan`.

## Di luar lingkup

- Antrian dan aksi pengurus atas pengajuan surat (`FE-23`).

## Kriteria selesai

- [ ] Seluruh tipe field dinamis (`text`, `textarea`, `number`, `date`, `select`) dan kebijakan lampiran (`none`, `optional`, `required`) berfungsi baik saat pengajuan baru maupun saat kirim ulang perbaikan.
- [x] Semua tombol aksi pada `Dokumen/Show` hanya bergantung pada `can.resubmit`, `can.cancel`, `can.preview`, dan `can.request_copy`.
- [x] Nyaman diisi dengan satu tangan di layar HP 360 px tanpa scroll horizontal dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(`bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` 243/243 lulus; uji visual browser 360 px & 1280 px menyusul saat review)*

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-21` dan `BE-22` lulus.
- Uji alur ajukan surat dengan field dinamis & lampiran, kirim ulang saat `perlu_perbaikan`, batalkan, lihat pratinjau, dan minta salinan di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan antarmuka warga penuh untuk `Dokumen/Index.vue` (`FE-DOK-01`), `Dokumen/Create.vue` (`FE-DOK-02`), dan `Dokumen/Show.vue` (`FE-DOK-03`) sesuai kontrak `Dokumen.ts` tanpa pembungkus `<AppLayout>` berulang.
- 2026-12-13 - Menggunakan komponen bersama (`DataTable`, `DateLabel`, `EmptyState`, `StatusBadge`, `FormField`, `FileUpload`, `MaskedId`, `Timeline`, `ConfirmDialog`) serta menerapkan kirim ulang multipart lewat `POST` dengan `_method: 'put'` dan `forceFormData: true`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Belum dicentang: alur select + lampiran wajib dan kirim ulang perbaikan sudah diuji; tipe number/date dan kebijakan lampiran lain belum diuji satu per satu di browser. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- **File diubah:**
  - `resources/js/pages/Dokumen/Index.vue`
  - `resources/js/pages/Dokumen/Create.vue`
  - `resources/js/pages/Dokumen/Show.vue`
  - `docs/tickets/fe/FE-22-resident-documents.md`
- **Verifikasi dijalankan:**
  - `bun run check` (`vp check`, 107 berkas) — lulus (0 warning, 0 error).
  - `bun run types:check` (`vue-tsc --noEmit`) — lulus (exit code 0).
  - `bun run build` (`vp build`) — lulus (4,39 detik).
  - `php artisan test` — lulus penuh (243/243 tests, 4087 assertions, termasuk test BE-21 & BE-22).
  - Audit statis (`—`, `dark:`, `v-html`, `localStorage`, `sessionStorage`, `console.log`, `<AppLayout>`, `<SelectItem value="">`) — bersih (0 temuan).
- **Sisa verifikasi:**
  - Uji visual/interaktif langsung di browser pada viewport 360 px dan 1280 px saat review.
