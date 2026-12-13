# FE-23 — Antrian dan Detail Pengajuan Surat Pengurus

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-21](../be/BE-21-document-requests-flow.md), [BE-22](../be/BE-22-document-pdf.md) |
| Mencakup | FE-DOK-04, FE-DOK-05, FR-DOK-07, FR-DOK-08, FR-DOK-09, FR-DOK-12, FR-DOK-15 |
| Kontrak halaman | `Pengurus/Dokumen/Index`, `Pengurus/Dokumen/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Memungkinkan Sekretaris dan Ketua RT memproses antrian surat dari HP maupun laptop: verifikasi, minta perbaikan, persetujuan nomor otomatis, cetak PDF resmi, penanda pengambilan, dan penanda diteruskan ke RW/Desa.

## Baca dulu

- `docs/prd-frontend.md` §5 (`ConfirmDialog`, `Timeline`), §7, §8.3 (`FE-DOK-04`, `FE-DOK-05`)
- `docs/system-design/workflows.md` §1
- `docs/system-design/pages.md` (kontrak `Pengurus/Dokumen/Index` & `Pengurus/Dokumen/Show` dari `BE-21`/`BE-22`/`BE-23`)

## Lingkup

- **`resources/js/pages/Pengurus/Dokumen/Index.vue` (`FE-DOK-04`):**
  - Tab filter status dengan tab aktif awal mengikuti default dari props server (mis. yang menunggu tindakan peran aktif), pencarian nama pemohon atau nomor surat, dan `DataTable` responsif.
- **`resources/js/pages/Pengurus/Dokumen/Show.vue` (`FE-DOK-05`):**
  - Tampilkan profil pemohon & KK (menampilkan keterangan bila data sudah berupa snapshot saat disetujui, plus `MaskedId` sesuai kontrak), keperluan, isian field tambahan, daftar lampiran yang bisa dibuka/diunduh, info surat asal bila `kind === 'salinan'`, status pengiriman WhatsApp terakhir (bila sudah tersedia di props), serta `Timeline` lengkap.
  - Panel tombol tindakan murni berdasarkan `can.*`:
    - **Verifikasi** (`POST .../verifikasi`) & **Setujui** (`POST .../setujui`, menginformasikan nomor surat akan diterbitkan otomatis) lewat `ConfirmDialog`.
    - **Perlu Perbaikan** (`POST .../perlu-perbaikan`) & **Tolak** (`POST .../tolak`) lewat `ConfirmDialog` dengan catatan/alasan wajib.
    - **Pratinjau** & **Cetak PDF Resmi** (`GET .../cetak`).
    - **Tandai Siap Diambil** (`POST .../siap-diambil`, menginformasikan WA otomatis akan dikirim), **Tandai Diambil** (`POST .../diambil`), dan dialog **Tandai Diteruskan ke RW/Desa** (`POST .../diteruskan-rw` dengan catatan opsional).

## Di luar lingkup

- Halaman khusus Log WhatsApp menyeluruh (`FE-24`).

## Kriteria selesai

- [x] Seluruh aksi transisi status mengikuti flag `can.*` dari server dan memakai `ConfirmDialog` (dengan alasan wajib untuk Perlu Perbaikan dan Tolak).
- [x] Ketua RT dapat meninjau dan menyetujui pengajuan surat dengan nyaman dari layar HP 360 px; Sekretaris dapat memeriksa lampiran dan mencetak PDF dengan lancar di 1280 px.
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-21` dan `BE-22` lulus.
- Uji seluruh transisi status sebagai Sekretaris dan Ketua di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan ulang `resources/js/pages/Pengurus/Dokumen/Index.vue` (`FE-DOK-04`) tanpa `<AppLayout>` (mengandalkan persistent layout `app.ts`), dengan bar filter status horizontal yang membungkus rapi di 360 px (`perlu_tindakan`, `diajukan`, `perlu_perbaikan`, `diverifikasi`, `disetujui`, `dicetak`, `siap_diambil`, `diambil` berlabel `Selesai`, `ditolak`, `semua` dengan badge `props.status_counts[key] ?? 0`), pencarian `q` (`GET /pengurus/surat` sambil mempertahankan `status`), serta `<DataTable>` responsif (`empty-title="Tidak ada pengajuan surat pada filter ini"`), kartu mobile khusus, badge `Salinan` & `Diteruskan RW/Desa`, `printed_count`, `<StatusBadge>`, `<DateLabel>`, dan tautan `Periksa / Detail` (`min-h-11`).
- 2026-12-13 - Mengimplementasikan ulang `resources/js/pages/Pengurus/Dokumen/Show.vue` (`FE-DOK-05`) tanpa `<AppLayout>`, mencakup tombol kembali ke `/pengurus/surat`, header status + nomor surat + persetujuan Ketua + jumlah cetak, banner amber `is_own_household`, panel tindakan yang seluruhnya dikontrol `props.can.*` (`verify`, `request_revision`, `approve`, `reject`, `preview`, `print` lewat `window.open(..., '_blank', 'noopener')` + `router.reload({ only: ['pengajuan', 'can'] })`, `mark_ready`, `mark_picked_up`, dan `<Dialog>` catatan opsional untuk `mark_forwarded_to_rw`), profil pemohon & KK (`MaskedId`, tautan ke `/pengurus/kk/{household}`, badge/keterangan snapshot saat disetujui, label dari `@/lib/warga-labels`), rincian pengajuan & lampiran unduh aman, kartu status WhatsApp terakhir + `ConfirmDialog` kirim ulang (`wa.can.resend`), dan `<Timeline>` status `surat`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- **File berubah:**
  - `resources/js/pages/Pengurus/Dokumen/Index.vue`
  - `resources/js/pages/Pengurus/Dokumen/Show.vue`
  - `docs/tickets/fe/FE-23-pengurus-documents.md`
- **Pemeriksaan dijalankan:**
  - `bun run check` (`vp check`, 107 berkas) — lulus (0 warning, 0 error).
  - `bun run types:check` (`vue-tsc --noEmit`) — lulus (exit code 0).
  - `bun run build` (`vp build`) — lulus (4,39 detik).
  - `php artisan test` — lulus penuh (243/243 tests, 4087 assertions, termasuk `DocumentRequestFlowTest` dan `DocumentPdfAndCopyTest`).
  - Pemindaian statis nol em dash (`U+2014`), nol `dark:`, nol `v-html`, nol `localStorage`/`sessionStorage`/`console.log`, nol `<AppLayout>`, dan nol komentar dekoratif — bersih.
- **Sisa pekerjaan:**
  - Uji visual/interaktif langsung di browser pada lebar 360 px dan 1280 px saat review.
