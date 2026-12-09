# BE-14 — Mutasi penduduk dan pengalihan akun KK

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-WRG-06, FR-AUTH-12 |
| Kontrak halaman | `Pengurus/Kk/Show` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Mencatat kelahiran, kematian, pindah, dan perpindahan KK tanpa menghapus data.

## Baca dulu

- `docs/system-design/data-model.md population_events`
- `docs/system-design/authentication.md §6`
- Kriteria penerimaan FR-WRG-06, FR-AUTH-12 di `docs/prd-backend.md`

## Lingkup

- Tabel `population_events` dan Action per jenis mutasi (transaksi + audit).
- Action `TransferHouseholdAccount` sesuai authentication.md §6, termasuk pencabutan peran pengurus dan blokir bila kepala lama adalah Ketua.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Anggota tidak pernah dihapus; status berubah ke `pindah`/`meninggal`.
- [ ] Setelah pengalihan, sandi lama tidak berlaku dan sesi lama dicabut.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test setiap jenis mutasi, pengalihan normal, pengalihan saat kepala lama pengurus, dan blokir Ketua.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
