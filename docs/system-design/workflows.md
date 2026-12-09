# Workflows & State Machines (WBS 1.3.3)

Setiap transisi status dijalankan oleh satu Action yang:
1. Mengunci baris (`lockForUpdate`).
2. Memeriksa status asal dan izin.
3. Mengubah status.
4. Menulis log (`*_logs` atau `*_updates`) dan `audit_logs`.
5. Memicu notifikasi setelah transaksi commit (`afterCommit`).

Transisi di luar tabel ditolak (HTTP 409 atau error validasi).

## 1. Pengajuan surat (`document_requests`)

```mermaid
stateDiagram-v2
  [*] --> diajukan: warga ajukan
  diajukan --> diverifikasi: Sekretaris verifikasi
  diajukan --> perlu_perbaikan: Sekretaris (catatan wajib)
  diajukan --> ditolak: Sekretaris (alasan wajib)
  diajukan --> dibatalkan: warga
  perlu_perbaikan --> diajukan: warga kirim ulang
  perlu_perbaikan --> dibatalkan: warga
  diverifikasi --> disetujui: Ketua (nomor surat diberikan)
  diverifikasi --> ditolak: Ketua (alasan wajib)
  diverifikasi --> dibatalkan: warga
  disetujui --> dicetak: Sekretaris cetak PDF
  dicetak --> siap_diambil: Sekretaris (setelah TTD basah + stempel)
  siap_diambil --> diambil: Sekretaris
  ditolak --> [*]
  dibatalkan --> [*]
  diambil --> [*]
```

| Transisi | Aktor | Efek samping |
|---|---|---|
| → diajukan (baru) | Warga (own) | Validasi field per jenis, simpan lampiran (terenkripsi), notifikasi in-app ke Sekretaris |
| → perlu_perbaikan | Sekretaris | `status_note` wajib. **WA** + in-app ke warga |
| perlu_perbaikan → diajukan | Warga | Field dan lampiran dapat diubah. Notifikasi ke Sekretaris |
| → diverifikasi | Sekretaris | In-app ke Ketua |
| → ditolak | Sekretaris / Ketua | `status_note` wajib. **WA** + in-app ke warga |
| → disetujui | Ketua | `LetterNumberGenerator` (lihat di bawah), simpan `applicant_snapshot`. In-app ke Sekretaris dan warga |
| → dicetak | Sekretaris | Render templat versi aktif, simpan `template_id`, `printed_count++`, log `cetak`. Cetak ulang hanya menambah log `cetak_ulang` tanpa mengubah status |
| → siap_diambil | Sekretaris | **WA** + in-app ke warga |
| → diambil | Sekretaris | – |
| → dibatalkan | Warga | – |
| penanda diteruskan RW/Desa | Sekretaris | Mengisi `forwarded_to_rw_at` dan catatan, log `diteruskan_rw` (dari status dicetak, siap_diambil, atau diambil) |

**Nomor surat** dibuat dalam transaksi persetujuan:
1. `SELECT last_sequence FROM letter_number_counters WHERE year = :tahun FOR UPDATE` (baris dibuat bila belum ada).
2. `seq = last_sequence + 1`, lalu update counter.
3. Format dari `app_settings.letter_number_format`, default `{seq:3}/{kode}/RT066/{bulan_romawi}/{tahun}`.
4. Simpan `letter_year`, `letter_sequence`, dan `letter_number`. Index unik menjadi penjaga terakhir.

**Salinan** (`kind = salinan`):
- Hanya bisa dibuat dari surat KK sendiri berstatus `dicetak`, `siap_diambil`, atau `diambil`.
- Melewati alur yang sama.
- Saat disetujui **tidak** mengambil nomor baru, tetapi menyalin `letter_number` dan `applicant_snapshot` dari surat asal.
- Saat dicetak memakai `template_id` surat asal agar isinya identik.

**Pratinjau warga:** tersedia mulai status `disetujui`. Render memakai templat yang sama dengan watermark diagonal "BUKAN DOKUMEN RESMI" dan tanpa blok tanda tangan/stempel. Tidak menambah `printed_count`, tetapi tercatat di audit.

## 2. Tarif iuran (`dues_rates`)

```
draf ──(Ketua setujui)──> disetujui
draf ──(Ketua tolak, catatan)──> ditolak
```
- Bendahara hanya dapat mengubah atau menghapus tarif berstatus `draf`.
- Tarif `disetujui` tidak bisa diubah. Untuk mengganti, buat tarif baru dengan `effective_from` lebih baru.
- Persetujuan ditolak bila ada tarif disetujui lain dengan `effective_from` yang sama.

## 3. Pembayaran iuran → kas

**Catat pembayaran** (`RecordDuesPayment`, satu transaksi):
1. Validasi: KK aktif, setiap (jenis, bulan) ≥ `billing_start_month` KK dan punya tarif disetujui yang berlaku.
2. Buat `dues_payment_batches`.
3. Untuk setiap (jenis, bulan): buat `dues_payments` dengan `amount` = tarif berlaku (snapshot), `kind = bayar`. Bila melanggar partial unique, seluruh transaksi digagalkan dan pesannya menyebut bulan yang sudah lunas.
4. Untuk setiap jenis dalam batch: buat satu `cash_entries` (`masuk`, `source = iuran`, pos = jenis, nominal = jumlah bulan × tarif, `entry_date = paid_on`). Bila bulan `paid_on` sudah terkunci, transaksi ditolak dan Bendahara diminta memakai tanggal di bulan berjalan.

**Keringanan:** sama seperti pembayaran dengan `kind = keringanan`, `amount = 0`, catatan wajib, **tanpa** entri kas.

**Void** (`VoidDuesPayment`, satu transaksi):
1. `status = dibatalkan` dengan alasan wajib.
2. Bila `kind = bayar`: buat `cash_entries` `source = pembalik`, arah `keluar`, nominal = `amount` entri tersebut, tanggal hari ini, pos sama.
3. Opsional: langsung catat entri pengganti dengan `replaces_payment_id`, yang mengikuti alur catat pembayaran.

**Tunggakan** (`ArrearsCalculator`, query, tanpa tabel):
```
untuk setiap KK aktif × jenis aktif:
  bulan_wajib = generate_series(billing_start_month, bulan_berjalan, '1 month')
  kurangi bulan yang punya dues_payments aktif (bayar/keringanan)
  nominal = Σ tarif berlaku per bulan_wajib tersisa
```

## 4. Buku kas & laporan bulanan

```
(tanpa baris) ──Bendahara ajukan──> diajukan ──Ketua setujui──> terbit
                                       └──Ketua tolak (catatan)──> ditolak ──Bendahara ajukan ulang──> diajukan
```
- Pengajuan hanya untuk bulan yang sudah lewat. Laporan bulan X membutuhkan laporan bulan X-1 sudah `terbit`, kecuali untuk bulan pertama sistem.
- Status `diajukan` atau `terbit` membuat bulan **terkunci**: trigger DB menolak `cash_entries` baru bertanggal di bulan itu.
- `snapshot` dihitung saat diajukan dan dihitung ulang saat disetujui. Isinya: saldo awal (saldo akhir laporan sebelumnya atau Σ semua entri sebelum bulan X), total masuk/keluar per pos dan kategori, saldo akhir, dan % KK lunas (KK yang tidak menunggak untuk bulan X pada semua jenis).
- Warga hanya melihat laporan berstatus `terbit`.

## 5. Pengaduan

```
diterima ──> diproses ──> selesai
   │            │
   └────────────┴──> ditolak
```
- Pengaduan baru otomatis berstatus `diterima`.
- Setiap transisi wajib diberi `response`, dengan foto penyelesaian opsional (untuk `selesai`).
- Pengurus dapat mengubah `is_public` kapan saja (tercatat di audit). Tampilan publik menyembunyikan identitas pelapor.
- Notifikasi in-app dikirim ke pelapor pada setiap perubahan. **Tidak ada WA** (di luar scope).

## 6. Peminjaman inventaris

```
diajukan ──> disetujui ──> dipinjam ──> dikembalikan
   │  └──> ditolak
   └──> dibatalkan (warga)
disetujui ──> dibatalkan (warga/pengurus, sebelum dipinjam)
```
- Cek bentrok dijalankan saat **diajukan** dan diulang saat **disetujui** (data bisa berubah di antaranya), dengan `FOR UPDATE` pada `inventory_items`.
- `dikembalikan` mencatat `return_condition` dan catatan. Bila kondisi memburuk, pengurus dapat memperbarui kondisi barang.

## 7. Pengajuan perubahan data warga

```
menunggu ──Sekretaris setujui──> disetujui (perubahan diterapkan dalam transaksi yang sama)
menunggu ──Sekretaris tolak (alasan)──> ditolak
```
Hanya field dari allowlist (`data-model.md` §3). Satu KK hanya boleh punya satu pengajuan `menunggu` per anggota.
