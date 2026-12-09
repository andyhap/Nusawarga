# BE-11 — Kelola peran dan serah terima Ketua

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-10](BE-10-auth-accounts.md) |
| Mencakup | FR-AUTH-08, FR-AUTH-09, FR-AUTH-10 |
| Kontrak halaman | `Pengurus/Akun/Index` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Ketua mengatur Sekretaris/Bendahara dan menyerahkan perannya; ada jalur artisan untuk bootstrap dan pemulihan.

## Baca dulu

- `docs/system-design/authentication.md §5`
- `docs/system-design/authorization.md Akun & peran, §3.4`
- Kriteria penerimaan FR-AUTH-08, FR-AUTH-09, FR-AUTH-10 di `docs/prd-backend.md`

## Lingkup

- Action `AssignRole`, `RevokeRole`, `HandOverKetua` (transaksi, cabut sesi akun terdampak, audit).
- Pemberian peran pengurus mengaktifkan `must_change_password`.
- Perintah `nusawarga:ketua:assign {username} [--create] [--link-household=]` dengan konfirmasi interaktif.
- Tab Peran di kontrak `Pengurus/Akun/Index`.

## Di luar lingkup

- —

## Kriteria selesai

- [ ] Tidak pernah ada dua Ketua (dibuktikan oleh constraint DB, bukan hanya kode).
- [ ] Setelah serah terima, Ketua lama kehilangan akses Ketua di request berikutnya.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Feature test assign/revoke/handover per peran, test constraint satu Ketua, test perintah artisan.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
