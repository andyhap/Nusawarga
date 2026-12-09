# BE-50 — Pengaduan

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md), [BE-05](BE-05-private-file-store.md), [BE-23](BE-23-whatsapp-notifications.md) |
| Mencakup | FR-ADU-01, FR-ADU-02, FR-ADU-03 |
| Kontrak halaman | `Pengaduan/Index`, `Pengaduan/Show`, `Pengurus/Pengaduan/Index` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Warga melapor, pengurus menindaklanjuti.

## Baca dulu

- `docs/system-design/workflows.md §5`
- `docs/system-design/data-model.md §9`
- `docs/system-design/authorization.md Pengaduan`
- Kriteria penerimaan FR-ADU-01, FR-ADU-02, FR-ADU-03 di `docs/prd-backend.md`

## Lingkup

- Tabel pengaduan, foto, pembaruan; alur status dengan tanggapan wajib; tandai publik tanpa identitas pelapor; notifikasi in-app `ComplaintUpdated`.
- Kontrak `Pengaduan/Index`, `Pengaduan/Show`, `Pengurus/Pengaduan/Index`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Tampilan publik tidak memuat identitas pelapor di props.
- [ ] Tidak ada pengaduan anonim.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test visibilitas per peran, alur status, publik.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
