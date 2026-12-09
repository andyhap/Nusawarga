# BE-20 — Jenis surat, field, templat, format nomor

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md) |
| Mencakup | FR-DOK-01, FR-DOK-02, FR-DOK-03, FR-DOK-04, FR-DOK-05, FR-DOK-17 |
| Kontrak halaman | `Pengurus/JenisSurat/Index`, `Pengurus/JenisSurat/Edit` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Sekretaris dan Ketua bisa mendefinisikan jenis surat tanpa ubah kode.

## Baca dulu

- `docs/system-design/data-model.md §4`
- `docs/system-design/security.md §4`
- `docs/system-design/integrations.md §3`
- Kriteria penerimaan FR-DOK-01, FR-DOK-02, FR-DOK-03, FR-DOK-04, FR-DOK-05, FR-DOK-17 di `docs/prd-backend.md`

## Lingkup

- Migrasi `document_types`, `document_type_fields`, `document_templates` (immutable, berversi), `app_settings`.
- Sanitasi templat dengan HTMLPurifier (allowlist di security.md §4) dan validasi placeholder yang dikenal.
- Format nomor surat dengan token, pratinjau contoh.
- Seeder lima jenis surat awal dengan isi placeholder sementara (isi resmi masih terbuka).
- `app_settings` awal: format nomor surat, nama RT/RW, alamat kop, dan `pickup_instructions` (teks jam/lokasi pengambilan surat yang dipakai pesan WA dan halaman warga).

## Di luar lingkup

- Pengajuan dan PDF (BE-21, BE-22).

## Kriteria selesai

- [ ] Menyimpan templat membuat versi baru; versi lama tidak berubah.
- [ ] Script/iframe/atribut event di templat dibuang.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test sanitasi, versi, placeholder tak dikenal, izin S/K vs B/W.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
