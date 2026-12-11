# FE-50 — Pengaduan Warga dan Penanganan Pengurus

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-50](../be/BE-50-complaints.md) |
| Mencakup | FE-ADU-01, FE-ADU-02, FR-ADU-01, FR-ADU-02, FR-ADU-03, NFR-FE-08 |
| Kontrak halaman | `Pengaduan/Index`, `Pengaduan/Show`, `Pengurus/Pengaduan/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Pengaduan publik tidak pernah merender nama atau KK pelapor bagi warga lain.
- [ ] Perubahan status oleh pengurus selalu mewajibkan isian tanggapan, dan foto laporan/penyelesaian memakai `loading="lazy"`.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-50` lulus.
- Uji kirim pengaduan dengan foto, tanggapi sampai selesai, dan toggle visibilitas publik di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
