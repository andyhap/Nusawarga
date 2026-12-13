# Integrations

## 1. WhatsApp (WBS 1.4.9)

Penyedia belum dipilih (lihat PRD §8), sehingga kode bergantung pada antarmuka, bukan pada provider tertentu.

```php
interface WhatsAppSender
{
    /** @throws WhatsAppSendException (retryable / permanent) */
    public function send(string $toE164, string $body): SendResult; // providerMessageId
}
```

| Driver | Kegunaan |
|---|---|
| `log` | Default di local, CI, dan staging. Pesan ditulis ke log channel khusus, tidak ada pengiriman nyata |
| `fonnte` / `wablas` / `cloud_api` | Diimplementasikan setelah provider diputuskan, dipilih lewat `WHATSAPP_DRIVER` |

Alur:
1. Action status dokumen meng-commit transaksi, lalu event `DocumentRequestStatusChanged` dipicu (`afterCommit`).
2. Listener membuat baris `whatsapp_messages` (`queued`) bila status ∈ {`perlu_perbaikan`, `ditolak`, `siap_diambil`} dan KK punya nomor WA. Tanpa nomor, baris dibuat dengan status `failed` dan `last_error = "nomor WA kosong"`.
3. Job `SendWhatsAppMessage` (queue `notifications`): `tries = 3`, `backoff = [60, 300, 900]`, timeout HTTP 10 detik. Error 4xx permanen langsung `failed`, sedangkan 5xx atau timeout di-retry.
4. Bila sukses: `status = sent`, `sent_at`, `provider_message_id`. Bila gagal setelah 3 percobaan: `failed` + `last_error` (tanpa kredensial).
5. Tombol **Kirim ulang** (Sekretaris/Ketua) membuat baris baru `resent_from_id` dengan isi yang sama.

Templat pesan (teks tetap di kode, tanpa NIK/No. KK):

```
[Nusawarga {rt_label}] Pengajuan {jenis_surat} atas nama {nama_pemohon}:
SIAP DIAMBIL. {instruksi_pengambilan}

[Nusawarga {rt_label}] Pengajuan {jenis_surat} atas nama {nama_pemohon}
PERLU PERBAIKAN: {catatan}. Silakan perbaiki melalui aplikasi.

[Nusawarga {rt_label}] Pengajuan {jenis_surat} atas nama {nama_pemohon}
DITOLAK: {alasan}.
```

`{rt_label}` diambil dari `NUSAWARGA_RT_LABEL` (`config('nusawarga.rt_label')`). `{instruksi_pengambilan}` diambil dari `app_settings.pickup_instructions` (diatur pengurus), sehingga jam dan lokasi bisa diubah tanpa ubah kode.

Nomor dinormalisasi ke `62…`: input `08…` diubah menjadi `628…`, sedangkan `+62` atau spasi dibersihkan. Panjang divalidasi antara 10 dan 15 digit.

Konfigurasi (`.env`, hanya di server): `WHATSAPP_DRIVER`, `WHATSAPP_API_URL`, `WHATSAPP_API_TOKEN`, `WHATSAPP_SENDER`.

## 2. Notifikasi in-app

Memakai Laravel Notifications dengan channel `database`. Jenis notifikasinya:
- `DocumentRequestStatusChanged` (warga).
- `DocumentRequestAwaitingAction` (Sekretaris/Ketua).
- `ComplaintUpdated`.
- `LoanDecided`.
- `CashReportPublished` (semua warga, dibuat di job).
- `DuesRatePending` / `CashReportPending` (Ketua).

Jumlah notifikasi yang belum dibaca dibagikan lewat prop Inertia. Notifikasi berumur lebih dari 180 hari dibersihkan oleh scheduler.

## 3. PDF (surat & laporan)

- `barryvdh/laravel-dompdf`, kertas A4, font bawaan DejaVu Sans (aman untuk karakter Indonesia).
- Layout Blade tetap: kop surat (dari `app_settings`), nomor surat, isi templat yang sudah dirender, dan blok tanda tangan Ketua dengan ruang stempel.
- `TemplateRenderer` mengganti placeholder dengan nilai yang di-escape. Placeholder yang tersedia:
  - Pemohon: `nama`, `nik`, `ttl`, `jenis_kelamin`, `agama`, `status_perkawinan`, `pekerjaan`, `kewarganegaraan`.
  - KK: `alamat`, `no_kk`.
  - Pengajuan: `keperluan` dan `field.<key>`.
  - Meta: `nomor_surat`, `tanggal_surat`, `nama_ketua`.
- Mode pratinjau warga: watermark CSS diagonal + blok tanda tangan diganti teks "Pratinjau — bukan dokumen resmi".
- PDF dibuat on-the-fly dan tidak disimpan. Cetak ulang selalu identik karena `template_id` dan `applicant_snapshot` (data pemohon yang dibekukan saat **disetujui**) tercatat. Perubahan data warga setelahnya tidak mengubah isi surat yang sudah sah.

## 4. Impor data awal (Excel/CSV, WBS 1.4.1.2)

- Templat `.xlsx` diunduh dari aplikasi. Satu baris = satu anggota keluarga, dikelompokkan per No. KK. Kolom-kolomnya: No. KK, alamat, status domisili, nomor WA, NIK, nama, hubungan, tempat/tgl lahir, JK, agama, status kawin, pendidikan, pekerjaan, kewarganegaraan, gol. darah, ayah, ibu, dan username (opsional).
- Dibaca dengan `openspout` secara streaming. Batasnya 5 MB dan 5.000 baris.
- **Tahap 1 — Validasi (dry run):**
  - Format NIK/KK 16 digit.
  - Duplikat di dalam file dan terhadap database (lewat blind index).
  - Tepat satu kepala keluarga per KK.
  - Nilai enum yang sah.
  - Bawaan alamat KK sudah diatur di server: RT, RW, desa/kelurahan, kecamatan, kabupaten/kota, dan provinsi dari `NUSAWARGA_DEFAULT_*` (kode pos opsional). Bila ada yang kosong, Tahap 1 dan Tahap 2 ditolak dengan pesan yang menyebut variabelnya, tanpa membuat batch atau KK.

  Hasilnya ditampilkan sebagai laporan per baris tanpa menulis ke database.
- **Tahap 2 — Commit:** satu transaksi untuk semua KK, akun KK, dan peran `warga`. Kolom RT, RW, desa s.d. kode pos setiap KK diisi dari `NUSAWARGA_DEFAULT_*` karena templat tidak memuat kolom wilayah. Sandi sementara dibuat untuk setiap akun.
- **Hasil:** file kredensial `.xlsx` (username + sandi sementara) hanya bisa diunduh **sekali**, dalam 30 menit, oleh Sekretaris yang menjalankan impor. File disimpan terenkripsi dengan `FieldEncrypter` dan dihapus setelah diunduh atau kedaluwarsa (dibersihkan scheduler). Impor tercatat di audit (jumlah baris, tanpa isi).
