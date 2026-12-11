# FE-23 — Antrian dan Detail Pengajuan Surat Pengurus

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-21](../be/BE-21-document-requests-flow.md), [BE-22](../be/BE-22-document-pdf.md) |
| Mencakup | FE-DOK-04, FE-DOK-05, FR-DOK-07, FR-DOK-08, FR-DOK-09, FR-DOK-12, FR-DOK-15 |
| Kontrak halaman | `Pengurus/Dokumen/Index`, `Pengurus/Dokumen/Show` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Seluruh aksi transisi status mengikuti flag `can.*` dari server dan memakai `ConfirmDialog` (dengan alasan wajib untuk Perlu Perbaikan dan Tolak).
- [ ] Ketua RT dapat meninjau dan menyetujui pengajuan surat dengan nyaman dari layar HP 360 px; Sekretaris dapat memeriksa lampiran dan mencetak PDF dengan lancar di 1280 px.
- [ ] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-21` dan `BE-22` lulus.
- Uji seluruh transisi status sebagai Sekretaris dan Ketua di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
