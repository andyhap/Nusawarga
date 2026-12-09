# BE-30 — Jenis iuran dan tarif

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md), [BE-23](BE-23-whatsapp-notifications.md) |
| Mencakup | FR-IUR-01, FR-IUR-02 |
| Kontrak halaman | `Pengurus/Iuran/Jenis` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Bendahara mengusulkan tarif, Ketua menyetujui.

## Baca dulu

- `docs/system-design/data-model.md §8 dues_types, dues_rates`
- `docs/system-design/workflows.md §2`
- Kriteria penerimaan FR-IUR-01, FR-IUR-02 di `docs/prd-backend.md`

## Lingkup

- Migrasi `dues_types`, `dues_rates`, `cash_categories` (seed).
- Alur draf → disetujui/ditolak; tarif disetujui immutable.
- Notifikasi in-app `DuesRatePending` ke Ketua.
- Kontrak `Pengurus/Iuran/Jenis`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Dua tarif disetujui dengan `effective_from` sama untuk jenis yang sama ditolak.
- [ ] Bendahara tidak bisa mengubah tarif yang sudah disetujui.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test alur tarif per peran dan constraint.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
