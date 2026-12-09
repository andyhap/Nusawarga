# BE-15 — Pengajuan perubahan data oleh warga

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-13](BE-13-households-residents.md) |
| Mencakup | FR-WRG-07 |
| Kontrak halaman | `Keluarga/Show`, `Pengurus/Perubahan/Index` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Warga mengusulkan perubahan field tertentu, Sekretaris memutuskan.

## Baca dulu

- `docs/system-design/data-model.md data_change_requests`
- `docs/system-design/workflows.md §7`
- `docs/system-design/authorization.md §3.1`
- Kriteria penerimaan FR-WRG-07 di `docs/prd-backend.md`

## Lingkup

- Allowlist field: alamat, nomor WA, pendidikan, pekerjaan, status perkawinan, golongan darah.
- Satu pengajuan `menunggu` per anggota.
- Pengurus tidak memutuskan pengajuan KK sendiri (authorization.md §3.1).
- Kontrak bagian pengajuan di `Keluarga/Show` dan `Pengurus/Perubahan/Index`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Field di luar allowlist ditolak server walau dikirim.
- [ ] Persetujuan menerapkan perubahan dalam transaksi yang sama dan tercatat di audit.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test allowlist, duplikat menunggu, keputusan KK sendiri, per peran.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
