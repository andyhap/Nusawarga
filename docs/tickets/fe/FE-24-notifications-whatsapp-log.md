# FE-24 — Notifikasi In-App dan Log WhatsApp

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-04](FE-04-shared-interactive-components.md), [BE-23](../be/BE-23-whatsapp-notifications.md) |
| Mencakup | FE-AUTH-03, FE-DOK-09, FR-NTF-01, FR-NTF-02, FR-NTF-03, FR-NTF-04, FR-NTF-05 |
| Kontrak halaman | `Akun/Notifikasi`, `Pengurus/WhatsApp/Index` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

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

- [ ] Menandai notifikasi telah dibaca langsung menurunkan angka badge lonceng di header `AppLayout`.
- [ ] Pesan WhatsApp berstatus `failed` menampilkan alasan kegagalan dan tombol Kirim Ulang sesuai flag `can.*`.
- [ ] Bekerja tanpa scroll horizontal di 360 px dan rapi di 1280 px; `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-23` lulus.
- Uji halaman `/notifikasi` dan `/pengurus/whatsapp` (termasuk aksi tandai dibaca dan kirim ulang) di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
