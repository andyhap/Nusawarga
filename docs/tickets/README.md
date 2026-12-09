# Tiket

Pekerjaan dipecah menjadi tiket Markdown agar manusia dan agen bisa mengerjakan, melanjutkan, dan memeriksa pekerjaan yang sama.

| Folder | Isi | Papan progres |
|---|---|---|
| [be/](be/) | Tiket backend `BE-xx` (termasuk penulisan kontrak halaman) | [be/PROGRESS.md](be/PROGRESS.md) |

Tiket frontend masih berupa daftar di `docs/backlog-frontend.md` dan akan dipindah ke `fe/` saat pengerjaan FE dimulai.

## Status

```
todo ──► doing ──► review ──► done
  │        │         │
  └────────┴─────────┴──► blocked ──► (kembali ke status sebelumnya)
```

| Status | Artinya |
|---|---|
| `todo` | Siap diambil bila semua dependensi `done` |
| `doing` | Sedang dikerjakan. Maksimal satu tiket `doing` per agen/orang |
| `review` | Kode dan test selesai, menunggu pemeriksaan pengguna |
| `done` | Disetujui pengguna. Hanya pengguna yang memindahkan ke `done` |
| `blocked` | Tidak bisa lanjut; alasan dan pembukanya ditulis di tiket dan di PROGRESS |

## Alur kerja agen

1. **Ambil:** buka `PROGRESS.md`, ambil tiket teratas di "Berikutnya" yang dependensinya `done`. Bila pengguna menyebut tiket tertentu, ambil itu.
2. **Mulai:** ubah status tiket ke `doing`, isi "Dikerjakan oleh" dan tanggal mulai, pindahkan ke "Sedang dikerjakan" di PROGRESS.
3. **Baca:** semua dokumen di bagian "Baca dulu" sebelum menulis kode.
4. **Kerjakan:** hanya yang ada di "Lingkup". Hal di luar lingkup dicatat di "Log kerja", bukan dikerjakan.
5. **Catat:** keputusan kecil, asumsi, dan hambatan ditulis di "Log kerja" dengan tanggal. Keputusan yang mengubah desain juga masuk `docs/decisions.md`.
6. **Selesai:** centang "Kriteria selesai" yang benar-benar terpenuhi, isi "Hasil" (file penting, perintah cek + hasilnya, asumsi, sisa pekerjaan), ubah status ke `review`, perbarui PROGRESS.
7. **Review:** pengguna memeriksa. Disetujui → `done` dan pindah ke "Selesai". Ada catatan → tetap `doing`, atau masuk "Perbaikan" bila ditemukan setelah `done`.
8. **Terhenti di tengah jalan:** tulis di "Log kerja" posisi terakhir dan langkah berikutnya, supaya sesi agen berikutnya bisa melanjutkan.

Aturan:
- Jangan centang kriteria yang belum diverifikasi. Bila cek tidak bisa dijalankan, tulis alasannya di "Hasil".
- Jangan mengubah lingkup tiket lain. Temuan untuk tiket lain dicatat di PROGRESS bagian "Perbaikan" atau di log tiket itu.
- Tiket baru memakai [_template.md](_template.md). Nomor BE baru mengambil nomor kosong dalam kelompok modulnya; perbaikan besar memakai `FIX-xx`.
- Commit/PR menyebut ID tiket dan FR, mis. `BE-21: alur status surat (FR-DOK-06…11)`.
