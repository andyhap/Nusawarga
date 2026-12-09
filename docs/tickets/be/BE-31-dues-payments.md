# BE-31 — Pencatatan pembayaran iuran

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-30](BE-30-dues-types-rates.md) |
| Mencakup | FR-IUR-03, FR-IUR-04, FR-IUR-05, FR-IUR-06, FR-IUR-07 |
| Kontrak halaman | `Pengurus/Iuran/Pembayaran` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Bendahara mencatat pembayaran beberapa bulan sekaligus dan otomatis masuk buku kas.

## Baca dulu

- `docs/system-design/workflows.md §3`
- `docs/system-design/data-model.md dues_payment_batches, dues_payments, cash_entries`
- Kriteria penerimaan FR-IUR-03, FR-IUR-04, FR-IUR-05, FR-IUR-06, FR-IUR-07 di `docs/prd-backend.md`

## Lingkup

- Migrasi `dues_payment_batches`, `dues_payments` (partial unique aktif, CHECK keringanan), `cash_entries` (append-only, trigger bulan terkunci).
- Action `RecordDuesPayment`, `VoidDuesPayment` (dengan entri pembalik dan pengganti opsional).
- Label audit/rekap bila Bendahara mencatat untuk KK sendiri.
- Kontrak `Pengurus/Iuran/Pembayaran`.

## Di luar lingkup

- Tunggakan (BE-32).
- Laporan bulanan (BE-33).

## Kriteria selesai

- [ ] Pembayaran ganda untuk bulan yang sama ditolak dengan pesan menyebut bulannya; seluruh transaksi gagal.
- [ ] Keringanan bernominal 0 dengan catatan wajib dan tanpa entri kas.
- [ ] Void membuat entri kas pembalik; entri asli tidak berubah.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test multi-bulan, ganda, keringanan, void + pengganti, bulan terkunci, per peran.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
