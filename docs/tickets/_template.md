# <BE|FE>-xx — Judul tiket

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | |
| Bergantung pada | |
| Mencakup | FR-… / NFR-… (untuk FE sertakan ID layar `FE-<MODUL>-<nn>`) |
| Kontrak halaman | — (nama komponen di `docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Satu atau dua kalimat: hasil apa yang didapat pengguna atau tim.

## Baca dulu

- `docs/system-design/…`
- Untuk BE: kriteria penerimaan FR-… di `docs/prd-backend.md`
- Untuk FE: `docs/prd-frontend.md` (§3–§7 serta baris layar terkait di §8) dan kontrak di `docs/system-design/pages.md`

## Lingkup

-

## Di luar lingkup

-

## Kriteria selesai

- [ ]
- [ ] Untuk BE: test wajib ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Untuk FE: bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, dan `bun run build` lulus (serta `php artisan test` lulus bila menyentuh route/shared props).

## Test / verifikasi wajib

-

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
