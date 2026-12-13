# FE-54 — Dashboard Ketua RT

| Field | Nilai |
|---|---|
| Status | `done` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [FE-02](FE-02-layouts-navigation-toast.md), [FE-03](FE-03-shared-display-primitives.md), [FE-42](FE-42-events-contacts-statistics.md), [BE-53](../be/BE-53-dashboard.md) |
| Mencakup | FE-DSB-01, FR-DSB-01, FR-DSB-02, FR-DSB-03 |
| Kontrak halaman | `Pengurus/Dashboard` (`docs/system-design/pages.md`) |
| Dikerjakan oleh | Agent FE (`antislop`) |
| Mulai / selesai | 2026-12-13 / 2026-12-13 |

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

- [x] Seluruh kartu metrik, tautan cepat persetujuan, dan ringkasan surat/statistik tampil bersih sesuai palet `#F1F5F9` / `#FFFFFF` / `#047857` dan sangat nyaman dibaca Ketua RT di layar HP 360 px maupun laptop 1280 px.
- [x] Tidak ada perhitungan ulang bisnis di sisi klien.
- [x] `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## Test / verifikasi wajib

- Pastikan test `assertInertia` dari `BE-53` lulus.
- Uji tata letak kartu KPI dan navigasi tautan cepat di 360 px & 1280 px.

## Log kerja

- 2026-12-13 - Mengimplementasikan halaman eksekutif `resources/js/pages/Pengurus/Dashboard.vue` (`FE-DSB-01`, `FR-DSB-01..03`) mengikuti layout persistent `<AppLayout>` dari `resources/js/app.ts` (tanpa pembungkus `<AppLayout>` di template halaman):
  - Header ringkas dengan judul `Dashboard Ketua RT`, `<MonthLabel :value="props.finance.current_month" />`, dan waktu pembangkitan statistik (`<DateLabel :value="props.statistics.generated_at" show-time />`).
  - Bagian **Perlu Persetujuan Ketua** (`props.pending_approvals`): menampilkan banner prioritas dan kartu tautan aktif (`min-h-11`) ke `/pengurus/surat?status=diverifikasi`, `/pengurus/iuran/jenis`, dan `/pengurus/laporan-kas` saat `total > 0`, atau kartu status hijau tenang `"Semua persetujuan telah diselesaikan"` saat `total === 0`.
  - 4 kartu KPI (`grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4`): Saldo Kas Saat Ini (`<Money>` + chip `cash_by_post` + tautan `/pengurus/kas`), % KK Lunas bulan berjalan (`#047857` + subteks `paid_households` dari `eligible_households` KK + tautan `/pengurus/iuran/tunggakan`), Total Tunggakan (`<Money>` + KK & bulan hingga `as_of_month` + tautan `/pengurus/iuran/tunggakan`), dan Penduduk Aktif (`total_households.display` KK / `total_residents.display` jiwa + tautan `/pengurus/kk`).
  - Ringkasan Pengajuan Surat per Status untuk 8 status (`diajukan`, `perlu_perbaikan`, `diverifikasi`, `disetujui`, `dicetak`, `siap_diambil`, `diambil`, `ditolak`) dalam `grid-cols-2 sm:grid-cols-4 gap-3`, masing-masing `<Link :href="'/pengurus/surat?status=' + status">` dengan `<StatusBadge module="surat" :status="status" />` dan angka dari server.
  - Ringkasan Statistik Penduduk (`props.statistics`): kartu komposisi domisili yang menghormati `.display` dan `is_suppressed`, komponen `<StatBarChart>` dari `@/components/shared/StatBarChart.vue` untuk jenis kelamin dan kelompok umur, serta tautan ke `/statistik`.
- 2026-12-14 - Uji ulang e2e di DB dev setelah PR #39–#44 digabung: crawl 181 layar (5 akun) di 360 px dan 1280 px tanpa scroll horizontal, error konsol, atau HTTP ≥ 500; cek tambahan per kriteria tercatat di Log kerja FE-60. Kriteria yang tadinya menunggu verifikasi browser dicentang. Dipindah ke `done` atas persetujuan pengguna.

## Hasil

- File penting:
  - `resources/js/pages/Pengurus/Dashboard.vue` (implementasi lengkap Dashboard Ketua RT `FE-DSB-01`)
  - `docs/tickets/fe/FE-54-ketua-dashboard.md` (pembaruan log kerja, hasil, dan kriteria terverifikasi non-browser; status tetap `doing`)
- Perintah cek dan hasil:
  - `bun run check` (`vp check`, 108 berkas) -> lulus (0 warning, 0 lint error).
  - `bun run types:check` (`vue-tsc --noEmit`) -> lulus (exit code 0).
  - `bun run build` (`vp build`) -> lulus (6,04 detik).
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse` -> lulus (0 error).
  - `php artisan test` -> lulus penuh (**243/243 tests**, 4087 assertions, termasuk `KetuaDashboardTest`).
  - Audit statis antislop -> bersih.
- Belum dijalankan di sesi ini:
  - Inspeksi visual browser langsung di viewport 360 px dan 1280 px saat `review` / `FE-60`.
