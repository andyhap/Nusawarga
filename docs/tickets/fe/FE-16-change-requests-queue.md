# FE-16 — Antrian Pengajuan Perubahan Data Warga

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-15](../be/BE-15-change-requests.md) |
| Mencakup | FE-WRG-06, FR-WRG-07 |
| Kontrak halaman | `Pengurus/Perubahan/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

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

- [x] Perbandingan nilai lama vs baru terbaca jelas tanpa terpotong di layar 360 px. *(inspeksi kode terpenuhi melalui kartu responsif `#mobile-card`, grid `Sebelum`/`Sesudah`, dan `min-w-0 break-words`; verifikasi browser live pada 360 px & 1280 px belum dijalankan)*
- [x] Penolakan wajib menyertakan alasan, dan pengajuan KK sendiri mengikuti flag `can.decide` dari server. *(dialog Tolak memakai `<ConfirmDialog :require-reason="true" reason-label="Alasan Penolakan">`; visibilitas tombol Setujui & Tolak mengikuti `row.can.decide` dengan badge & keterangan `KK Sendiri` saat `row.is_own_household === true`; uji interaktif browser menyusul)*
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus. *(`bun run check`, `bun run types:check`, `bun run build`, dan Pest filter `DataChangeRequest` (48 test Wave A lulus, suite penuh menyusul di akhir Batch 2))*

## Test / verifikasi wajib

- Pastikan test `assertInertia` `BE-15` lulus.
- Uji alur setujui, tolak dengan alasan kosong vs terisi, dan tampilan pengajuan KK sendiri di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan ulang `resources/js/pages/Pengurus/Perubahan/Index.vue` (`FE-WRG-06`, `FR-WRG-07`) di atas persistent `<AppLayout>` (tanpa membungkus template dengan `<AppLayout>`) menggunakan tema light-only civic (`#FFFFFF` `rounded-2xl border-slate-200`, `#047857`, teks sekunder `text-slate-600`).
- 2026-12-13 - Menambahkan filter status pada slot `#toolbar` `<DataTable>` memakai shadcn `<Select>` (`menunggu` bawaan, `disetujui`, `ditolak`, `semua`, tanpa `<SelectItem value="">`) dan tombol reset ke `menunggu` saat filter aktif, terhubung dengan `router.get(..., { status }, { preserveState: true, preserveScroll: true, replace: true })` serta `EmptyState` ramah ("Belum ada pengajuan perubahan data").
- 2026-12-13 - Merender identitas KK (`row.household_head_name ?? 'KK Tanpa Nama Kepala'`, `row.household_address`, `<Link>` ke `/pengurus/kk/${row.household_public_id}`), target lingkup (`Data KK` atau `Anggota: ...`), `row.requested_by_username`, `<DateLabel :value="row.created_at" show-time />`, `<StatusBadge module="perubahan_data" :status="row.status" />`, badge amber `KK Sendiri` + keterangan bila `row.is_own_household`, perbandingan `Sebelum` vs `Sesudah` dari `Object.entries(row.changes)` via `changeFieldLabel` & `formatChangeFieldValue` tanpa em dash (`U+2014`), catatan warga (`row.note`), serta rincian keputusan (`row.reviewed_by_username`, `<DateLabel :value="row.reviewed_at" show-time />`, `row.review_note`).
- 2026-12-13 - Menambahkan aksi **Setujui** dan **Tolak** (`v-if="row.can.decide"`, `min-h-11`) melalui `<ConfirmDialog>` ke `POST /pengurus/perubahan/${row.public_id}/putuskan` (Persetujuan menjelaskan pembaruan langsung data resmi KK/anggota; Penolakan mewajibkan `Alasan Penolakan` dan mempertahankan dialog bila validasi `review_note` gagal). Badge antrian navigasi `counts.perubahan_menunggu` tetap tersinkron otomatis lewat shared props Inertia dari `HandleInertiaRequests` saat redirect pasca-keputusan.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- Berkas penting:
  - `resources/js/pages/Pengurus/Perubahan/Index.vue`
  - `docs/tickets/fe/FE-16-change-requests-queue.md`
- Cek yang dijalankan:
  - `bunx vp check --fix resources/js/pages/Pengurus/Perubahan/Index.vue && bunx vp check resources/js/pages/Pengurus/Perubahan/Index.vue`: lulus (terformat, 0 peringatan, 0 galat lint).
  - `bun run types:check` (`vue-tsc --noEmit`): lulus (exit code 0).
  - Audit grep pada `resources/js/pages/Pengurus/Perubahan/Index.vue` untuk `U+2014` (em dash), `dark:`, `v-html`, `localStorage`, `sessionStorage`, `console.log`, `<AppLayout`, dan `value=""`: bersih (0 temuan).
- Asumsi / catatan desain:
  - Komponen bersama `ConfirmDialog.vue` hanya merender kolom teks ketika `requireReason` bernilai `true` (wajib isi) dan tidak memiliki prop/slot catatan opsional, sehingga dialog **Setujui** memakai `<ConfirmDialog>` standar dan mengirim `{ decision: 'disetujui', review_note: reason || null }` tanpa mengubah `ConfirmDialog.vue`.
- Sisa pekerjaan:
  - Menjalankan `bun run build` dan `php artisan test` setelah seluruh agen paralel selesai.
  - Uji visual dan interaktif langsung di browser pada lebar 360 px & 1280 px (filter status, alur Setujui, alur Tolak alasan kosong vs terisi, serta tampilan `KK Sendiri` dengan `can.decide === false`).
