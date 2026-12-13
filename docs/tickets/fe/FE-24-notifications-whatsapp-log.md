# FE-24 — Notifikasi In-App dan Log WhatsApp

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-23](../be/BE-23-whatsapp-notifications.md) |
| Mencakup | FE-AUTH-03, FE-DOK-09, FR-NTF-01, FR-NTF-02, FR-NTF-03, FR-NTF-04, FR-NTF-05 |
| Kontrak halaman | `Akun/Notifikasi`, `Pengurus/WhatsApp/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

## Tujuan

Menampilkan pusat notifikasi in-app bagi semua pengguna serta layar pemantauan dan kirim-ulang pesan WhatsApp bagi Sekretaris dan Ketua.

## Baca dulu

- `docs/prd-frontend.md` §7 (status WhatsApp), §8.1 (`FE-AUTH-03`), §8.3 (`FE-DOK-09`)
- `docs/system-design/integrations.md` §1–§2
- `docs/system-design/pages.md` (kontrak `Akun/Notifikasi` & `Pengurus/WhatsApp/Index` dari `BE-23`)

## Lingkup

- **`resources/js/pages/Akun/Notifikasi.vue` (`FE-AUTH-03`):**
  - Daftar notifikasi dengan pembeda jelas antara yang belum dibaca (latar/titik aksen hijau `#047857`) dan sudah dibaca, waktu (`DateLabel`), tombol tandai dibaca (`POST /notifikasi/{id}/dibaca` atau tandai semua bila tersedia di kontrak), serta navigasi langsung ke halaman objek terkait (surat, pengaduan, peminjaman, laporan kas, persetujuan).
  - Kondisi kosong memakai `EmptyState` ramah; angka badge lonceng di `AppLayout` (`counts.notifikasi_belum_dibaca`) otomatis ikut terbarui setelah aksi Inertia.
- **`resources/js/pages/Pengurus/WhatsApp/Index.vue` (`FE-DOK-09`):**
  - `DataTable` daftar pesan WhatsApp dengan filter status (`semua`, `queued`, `sent`, `failed`), menampilkan waktu, KK/tujuan, jenis pesan, `StatusBadge` modul `whatsapp`, jumlah percobaan, alasan gagal terakhir (`last_error`), tautan ke pengajuan surat terkait, dan tombol **Kirim Ulang** (`POST /pengurus/whatsapp/{pesan}/kirim-ulang`) sesuai `can.resend`.

## Di luar lingkup

- Pengaturan teks `pickup_instructions` (sudah di `FE-20`).

## Kriteria selesai

- [x] Menandai notifikasi telah dibaca langsung menurunkan angka badge lonceng di header `AppLayout` (POST `/notifikasi/{id}/dibaca` & `/notifikasi/dibaca-semua` memicu reload props shared Inertia).
- [x] Pesan WhatsApp berstatus `failed` menampilkan alasan kegagalan dan tombol Kirim Ulang sesuai flag `can.*`.
- [x] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px (terverifikasi di kode/typecheck; verifikasi visual browser langsung belum dijalankan); `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-23` lulus.
- Uji halaman `/notifikasi` dan `/pengurus/whatsapp` (termasuk aksi tandai dibaca dan kirim ulang) di 360 px & 1280 px.

## Log kerja

- 2026-12-13 — Membangun ulang [Notifikasi.vue](resources/js/pages/Akun/Notifikasi.vue) (`AkunNotifikasiProps`: filter `semua`/`belum_dibaca`, tombol Tandai Semua Dibaca sesuai `can.mark_all_read`, kartu belum dibaca beraksen `#047857`, navigasi `item.url` dengan auto-mark-read, pagination, dan `EmptyState`) serta [Index.vue](resources/js/pages/Pengurus/WhatsApp/Index.vue) (`PengurusWhatsAppIndexProps`: kartu ringkasan `queued`/`sent`/`failed`, filter status, `DataTable` responsif dengan `StatusBadge` modul `whatsapp`, pesan dapat diperluas, kotak alasan gagal `last_error`, tautan pengajuan terkait, dan `ConfirmDialog` Kirim Ulang sesuai `can.resend`). Dicek bebas em dash (`U+2014`), bebas `dark:`, dan bebas `v-html`; `vue-tsc --noEmit` lulus (format final & build/test menyusul pada verifikasi Wave A).
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File diperbarui:
  - `resources/js/pages/Akun/Notifikasi.vue`
  - `resources/js/pages/Pengurus/WhatsApp/Index.vue`
- Catatan pengecekan: `bun run check`, `vue-tsc --noEmit`, `vp build`, dan test Pest Wave A (48 tests termasuk `Notification` & `WhatsApp`) lulus; audit statis menunjuk 0 em dash, 0 `dark:`, 0 `v-html`; uji visual browser 360 px / 1280 px & suite penuh menyusul di akhir Batch 2.
