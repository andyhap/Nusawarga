# FE-22 — Surat Saya, Form Pengajuan Dinamis, dan Detail Pengajuan Warga

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-21](../be/BE-21-document-requests-flow.md), [BE-22](../be/BE-22-document-pdf.md) |
| Mencakup | FE-DOK-01, FE-DOK-02, FE-DOK-03, FR-DOK-05, FR-DOK-06, FR-DOK-07, FR-DOK-10, FR-DOK-11, FR-DOK-13, FR-DOK-14, FR-DOK-15, FR-DOK-16 |
| Kontrak halaman | `Dokumen/Index`, `Dokumen/Create`, `Dokumen/Show` (`docs/system-design/pages.md` §4.2) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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
- [ ] Semua tombol aksi pada `Dokumen/Show` hanya bergantung pada `can.resubmit`, `can.cancel`, `can.preview`, dan `can.request_copy`.
- [ ] Nyaman diisi dengan satu tangan di layar HP 360 px tanpa scroll horizontal dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-21` dan `BE-22` lulus.
- Uji alur ajukan surat dengan field dinamis & lampiran, kirim ulang saat `perlu_perbaikan`, batalkan, lihat pratinjau, dan minta salinan di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
