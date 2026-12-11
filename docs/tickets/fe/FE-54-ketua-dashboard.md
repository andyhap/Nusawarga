# FE-54 — Dashboard Ketua RT

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-42](FE-42-events-contacts-statistics.md), [BE-53](../be/BE-53-dashboard.md) |
| Mencakup | FE-DSB-01, FR-DSB-01, FR-DSB-02, FR-DSB-03 |
| Kontrak halaman | `Pengurus/Dashboard` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Menyajikan ringkasan eksekutif satu layar yang bersih dan cepat dipindai di HP bagi Ketua RT: item yang menunggu persetujuan, status pengajuan surat, kondisi kas & iuran bulan berjalan, serta statistik warga.

## Baca dulu

- `docs/prd-frontend.md` §1 #1, §2 (Ketua RT perangkat utama HP), §3 (palet `#F1F5F9` / `#FFFFFF` / `#047857`), §8.6 (`FE-DSB-01`)
- `docs/decisions.md` (% KK lunas bulan berjalan; palet kartu bersih)
- `docs/system-design/pages.md` (kontrak `Pengurus/Dashboard` dari `BE-53`)

## Lingkup

- Buat `resources/js/pages/Pengurus/Dashboard.vue` (`FE-DSB-01`, route `/pengurus/dashboard`):
  - **Perlu Persetujuan Ketua:** kartu tindakan prioritas bila ada surat berstatus `diverifikasi`, draf tarif iuran, atau laporan kas bulanan yang menunggu keputusan Ketua, masing-masing langsung menaut ke halaman keputusan terkait.
  - **Kartu Metrik Utama (KPI):** Saldo Kas Saat Ini (`Money`), **% KK Lunas Bulan Berjalan** (angka besar hijau `#047857`), Total Tunggakan (`Money`), dan Jumlah KK / Jiwa Aktif — semuanya merender nilai dari props server tanpa menghitung ulang di klien.
  - **Ringkasan Pengajuan Surat per Status:** kartu/kisi angka per status dengan `StatusBadge` yang masing-masing menaut langsung ke tab status tersebut di `/pengurus/surat`.
  - **Ringkasan Statistik Penduduk:** memakai ulang komponen visualisasi ringan dari `FE-42` (tetap vs pendatang, jenis kelamin, kelompok umur dengan supresi `< 3`) disertai tautan ke `/statistik`.
- Tipe TypeScript halaman di `resources/js/types/pages/Dashboard.ts`.

## Di luar lingkup

- Logika agregasi angka (seluruh angka berasal dari service modul asal melalui kontrak `BE-53`).

## Kriteria selesai

- [ ] Seluruh kartu metrik, tautan cepat persetujuan, dan ringkasan surat/statistik tampil bersih sesuai palet `#F1F5F9` / `#FFFFFF` / `#047857` dan sangat nyaman dibaca Ketua RT di layar HP 360 px maupun laptop 1280 px.
- [ ] Tidak ada perhitungan ulang bisnis di sisi klien.
- [ ] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-53` lulus.
- Uji tata letak kartu KPI dan navigasi tautan cepat di 360 px & 1280 px.

## Log kerja

<!-- tanggal — apa yang dikerjakan / keputusan kecil / hambatan -->

## Hasil

<!-- file penting, perintah cek + hasil, asumsi, sisa pekerjaan -->
