# BE-33 — Buku kas dan laporan bulanan

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-31](BE-31-dues-payments.md), [BE-23](BE-23-whatsapp-notifications.md) |
| Mencakup | FR-KAS-01, FR-KAS-02, FR-KAS-03, FR-KAS-04, FR-KAS-05, FR-KAS-06 |
| Kontrak halaman | `Pengurus/Kas/Index`, `Pengurus/LaporanKas/Index`, `LaporanKas/Index`, `LaporanKas/Show` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Buku kas yang tidak bisa diubah dan laporan bulanan yang disetujui Ketua.

## Baca dulu

- `docs/system-design/workflows.md §4`
- `docs/system-design/data-model.md cash_entries, cash_reports`
- Kriteria penerimaan FR-KAS-01, FR-KAS-02, FR-KAS-03, FR-KAS-04, FR-KAS-05, FR-KAS-06 di `docs/prd-backend.md`

## Lingkup

- Entri kas manual dengan foto bukti opsional; saldo berjalan.
- Tabel `cash_reports`, ajukan → terbit/ditolak, snapshot, kunci bulan.
- Notifikasi in-app `CashReportPending` ke Ketua dan `CashReportPublished` ke semua akun (lewat job).
- Kontrak `Pengurus/Kas/Index`, `Pengurus/LaporanKas/Index`, `LaporanKas/Index`, `LaporanKas/Show`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Laporan bulan X tidak bisa diajukan sebelum bulan X-1 terbit (kecuali bulan pertama).
- [ ] Bulan terkunci menolak entri baru di level DB.
- [ ] Warga hanya melihat laporan terbit.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test entri, saldo, urutan laporan, kunci bulan via trigger, per peran.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
