# Authorization (RBAC) — WBS 1.2.4 / 1.4.10.2

## 1. Mekanisme

- Peran disimpan di `user_roles`, dengan nilai `warga`, `sekretaris`, `bendahara`, atau `ketua`. Satu akun bisa punya beberapa peran, dan izin efektifnya adalah **gabungan** izin dari semua perannya.
- Penegakan dilakukan di **server**:
  - Setiap model punya **Policy**.
  - Aksi lintas model (mis. `approve-dues-rate`, `view-dashboard`) ditulis sebagai **Gate**.
  - Route dikelompokkan dengan middleware `can:`.
  - Controller memanggil `$this->authorize()`.
- Frontend hanya menerima flag `can.*` (prop Inertia bersama) untuk menyembunyikan menu. **Flag ini bukan kontrol keamanan.**
- **Kepemilikan data:** untuk resource milik KK (pengajuan, pengaduan, peminjaman, RSVP, iuran), warga hanya boleh mengakses bila `resource.household_id === user.household_id`. Bila tidak, server menjawab **404** (bukan 403), agar keberadaan resource KK lain tidak bocor.
- ID dari klien (mis. `applicant_resident_id`) selalu divalidasi terhadap KK akun yang sedang login.
- Semua aksi tulis dan akses data sensitif dicatat di `audit_logs`.

## 2. Matriks izin

Keterangan:
- **W** = Warga, **S** = Sekretaris, **B** = Bendahara, **K** = Ketua RT.
- ✔ = boleh, **own** = hanya data KK sendiri, **–** = ditolak.

### Akun & peran
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Ganti sandi sendiri | ✔ | ✔ | ✔ | ✔ |
| Buat akun KK, ubah username, nonaktifkan akun warga | – | ✔ | – | ✔ |
| Reset sandi akun lain | – | ✔ (bukan Ketua) | – | ✔ |
| Tetapkan/cabut peran Sekretaris/Bendahara | – | – | – | ✔ |
| Serahkan peran Ketua | – | – | – | ✔ |
| Lihat audit log | – | – | – | ✔ |

### Basis data warga
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Lihat data KK & anggota | own (NIK/KK termasking) | ✔ | daftar KK: nama kepala + alamat saja | ✔ |
| Buka NIK/No. KK lengkap (tercatat di audit) | own | ✔ | – | ✔ |
| Tambah/ubah KK & anggota, mutasi | – | ✔ | – | – |
| Impor data awal | – | ✔ | – | – |
| Ajukan perubahan data | own | – | – | – |
| Setujui/tolak pengajuan perubahan | – | ✔ | – | – |
| Lihat statistik penduduk (agregat) | ✔ | ✔ | ✔ | ✔ |

### Administrasi dokumen
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Kelola jenis surat, field, templat, format nomor | – | ✔ | – | ✔ |
| Ajukan surat, salinan, perbaiki, batalkan | own | own¹ | own¹ | own¹ |
| Lihat riwayat & status pengajuan | own | ✔ | – | ✔ |
| Pratinjau ber-watermark | own (≥ disetujui) | ✔ | – | ✔ |
| Verifikasi / Perlu Perbaikan / tolak (tahap verifikasi) | – | ✔ | – | – |
| Setujui / tolak (tahap akhir) | – | – | – | ✔ |
| Cetak PDF resmi, tandai Siap Diambil / Diambil / Diteruskan RW | – | ✔ | – | – |
| Unduh lampiran | own | ✔ | – | ✔ |
| Lihat log WA & kirim ulang | – | ✔ | – | ✔ |

¹ Pengurus mengajukan surat untuk KK-nya sendiri sebagai warga.

### Bansos
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Semua aksi (lihat, kelola program/kriteria, ubah status, cetak laporan) | – | ✔ | – | ✔ |

### Informasi & komunikasi
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Lihat pengumuman, kalender, kontak darurat, arsip kegiatan | ✔ | ✔ | ✔ | ✔ |
| Buat/ubah/hapus pengumuman & kegiatan | – | ✔ | – | ✔ |
| Kelola kontak darurat | – | ✔ | – | ✔ |
| Unggah arsip dokumentasi kegiatan | – | ✔ | – | ✔ |
| Konfirmasi kehadiran | own | own | own | own |
| Lihat rekap kehadiran | – | ✔ | – | ✔ |

### Iuran & keuangan
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Kelola jenis iuran, ajukan tarif (draf) | – | – | ✔ | – |
| Setujui/tolak tarif | – | – | – | ✔ |
| Lihat jenis iuran & tarif berlaku | ✔ | ✔ | ✔ | ✔ |
| Catat pembayaran / keringanan / void | – | – | ✔ | – |
| Atur bulan mulai tagihan KK | – | – | ✔ | – |
| Lihat pembayaran per KK & rekap tunggakan | own (status saja) | – | ✔ | ✔ |
| Catat entri kas manual / pembalik | – | – | ✔ | – |
| Lihat buku kas rinci | – | ✔ | ✔ | ✔ |
| Ajukan laporan bulanan | – | – | ✔ | – |
| Setujui/tolak laporan bulanan | – | – | – | ✔ |
| Lihat laporan bulanan terbit | ✔ | ✔ | ✔ | ✔ |

### Pengaduan
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Kirim pengaduan | own | own | own | own |
| Lihat pengaduan | own + yang ditandai publik (tanpa identitas pelapor) | ✔ | own + publik | ✔ |
| Ubah status, beri tanggapan, tandai publik | – | ✔ | – | ✔ |

### Inventaris
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Lihat barang & ketersediaan | ✔ | ✔ | ✔ | ✔ |
| Kelola data barang | – | ✔ | – | ✔ |
| Ajukan/batalkan peminjaman | own | own | own | own |
| Setujui/tolak, batalkan yang sudah disetujui, catat dipinjam & dikembalikan | – | ✔ | – | ✔ |

### Dashboard
| Aksi | W | S | B | K |
|---|---|---|---|---|
| Dashboard Ketua (surat, kas & iuran, statistik) | – | – | – | ✔ |

## 3. Aturan tambahan

1. Pengurus tidak boleh memutuskan pengajuan perubahan data **KK-nya sendiri**. Sekretaris yang mengajukan perubahan untuk KK-nya sendiri hanya bisa disetujui oleh Sekretaris lain. Jika tidak ada Sekretaris lain, perubahan dilakukan langsung oleh Sekretaris itu dan tercatat di audit.
2. Ketua boleh menyetujui surat dari KK-nya sendiri (asumsi PRD §7). Persetujuan itu tercatat di audit.
3. Bendahara tidak dapat mencatat pembayaran untuk KK-nya sendiri tanpa jejak. Pencatatan tetap diizinkan, tetapi diberi label di audit dan di rekap agar mudah diperiksa Ketua.
4. Pencabutan peran berlaku seketika karena semua sesi akun terkait dihapus.

## 4. Pengujian

Setiap sel matriks yang bernilai "–" untuk aksi tulis memiliki minimal satu feature test Pest yang memastikan respons 403 atau 404. Uji kepemilikan memakai dua KK berbeda.
