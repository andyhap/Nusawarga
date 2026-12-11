# FE-16 — Antrian Pengajuan Perubahan Data Warga

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-15](../be/BE-15-change-requests.md) |
| Mencakup | FE-WRG-06, FR-WRG-07 |
| Kontrak halaman | `Pengurus/Perubahan/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Memungkinkan Sekretaris memeriksa perbandingan nilai lama vs nilai baru dari pengajuan perubahan warga dan menyetujui atau menolaknya dengan alasan wajib.

## Baca dulu

- `docs/prd-frontend.md` §7, §8.2 (`FE-WRG-06`)
- `docs/system-design/workflows.md` §7, `docs/system-design/authorization.md` §3 #1
- `docs/system-design/pages.md` (§4.2d `Pengurus/Perubahan/Index` — status `final` dari `BE-15`)
- `resources/js/pages/Pengurus/Perubahan/Index.vue` (versi fungsional awal dari `BE-15`)

## Lingkup

- Buat `resources/js/pages/Pengurus/Perubahan/Index.vue` (`FE-WRG-06`):
  - Filter status (`menunggu` default, `disetujui`, `ditolak`, `semua`) dengan `DataTable` dan `EmptyState`.
  - Kartu/baris detail menampilkan KK, nama anggota (atau perubahan level KK), waktu pengajuan, catatan warga, serta tabel perbandingan jelas **Sebelum → Sesudah** per field.
  - Penanda visual bila pengajuan berasal dari **KK pengurus sendiri**; visibilitas tombol Setujui dan Tolak tetap murni mengikuti `item.can.decide` dari server.
  - Aksi **Setujui** dan **Tolak** (`POST /pengurus/perubahan/{id}/putuskan`) memakai `ConfirmDialog`; aksi Tolak mewajibkan pengisian alasan penolakan.
- Sinkronkan badge angka antrian `counts.perubahan_menunggu` di navigasi.

## Di luar lingkup

- Form pengajuan perubahan di sisi warga (`FE-13`).

## Kriteria selesai

- [ ] Perbandingan nilai lama vs baru terbaca jelas tanpa terpotong di layar 360 px.
- [ ] Penolakan wajib menyertakan alasan, dan pengajuan KK sendiri mengikuti flag `can.decide` dari server.
- [ ] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` `BE-15` lulus.
- Uji alur setujui, tolak dengan alasan kosong vs terisi, dan tampilan pengajuan KK sendiri di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
