# BE-23 — Adapter WhatsApp dan notifikasi in-app

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-21](BE-21-document-requests-flow.md) |
| Mencakup | FR-NTF-01, FR-NTF-02, FR-NTF-03, FR-NTF-04, FR-NTF-05 |
| Kontrak halaman | `Akun/Notifikasi`, `Pengurus/WhatsApp/Index` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Warga diberi tahu saat status surat berubah, tanpa terikat ke satu provider.

## Baca dulu

- `docs/system-design/integrations.md §1–§2`
- `docs/system-design/data-model.md §5`
- Kriteria penerimaan FR-NTF-01, FR-NTF-02, FR-NTF-03, FR-NTF-04, FR-NTF-05 di `docs/prd-backend.md`

## Lingkup

- Interface `WhatsAppSender` + driver `log`; pemilihan driver dari config.
- Job `SendWhatsAppMessage` di queue `notifications`, 3 percobaan dengan backoff [60, 300, 900].
- Tabel `whatsapp_messages`, kirim ulang manual oleh S/K.
- Pesan WA mengambil instruksi pengambilan dari `app_settings.pickup_instructions`.
- Infrastruktur notifikasi in-app (channel database), `DocumentRequestStatusChanged` dan `DocumentRequestAwaitingAction`, serta `counts.notifikasi_belum_dibaca`. Notifikasi modul lain ditambahkan di tiket modulnya.
- Kontrak `Akun/Notifikasi`, `Pengurus/WhatsApp/Index`.

## Di luar lingkup

- Driver provider nyata (menunggu keputusan provider).

## Kriteria selesai

- [ ] WA hanya terkirim untuk Perlu Perbaikan, Ditolak, Siap Diambil.
- [ ] Isi pesan tidak memuat NIK/No. KK.
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test dengan fake sender: pemicu, retry, gagal permanen, kirim ulang, isi pesan tanpa data sensitif.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
