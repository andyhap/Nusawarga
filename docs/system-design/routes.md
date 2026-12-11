# Routes (Inertia)

Semua route ada di `routes/web.php`. Halaman dirender dengan `Inertia::render`. Aksi tulis memakai `POST`/`PUT`/`PATCH`/`DELETE` dan diakhiri redirect + flash message (pola Inertia), tanpa endpoint JSON publik.

Middleware dasar untuk grup yang sudah login: `auth`, `EnsurePasswordChanged`, `PengurusIdleTimeout`. Izin ditegakkan oleh `can:` dan Policy di controller (lihat `authorization.md`).

Nama komponen Vue, props, dan form tiap halaman ada di [pages.md](pages.md).

Parameter `{x}` berisi `public_id` (ULID) untuk resource yang terlihat warga.

## Publik / tamu
| Method | Path | Keterangan |
|---|---|---|
| GET | `/login` | Form login |
| POST | `/login` | `throttle:login` |
| POST | `/logout` | |
| GET | `/up` | Health check (tanpa data) |

## Akun
| Method | Path | Izin |
|---|---|---|
| GET/PUT | `/akun/kata-sandi` | Semua |
| GET | `/notifikasi`, POST `/notifikasi/{id}/dibaca` | Semua (milik sendiri) |
| GET | `/pengurus/akun` | S, K |
| POST | `/pengurus/akun/{user}/reset-sandi` | S (bukan Ketua), K |
| PATCH | `/pengurus/akun/{user}` (username, aktif/nonaktif) | S, K |
| PUT | `/pengurus/peran/{user}` (Sekretaris/Bendahara) | K |
| POST | `/pengurus/peran/serah-ketua` | K |
| GET | `/pengurus/audit` | K |

## Warga (basis data)
| Method | Path | Izin |
|---|---|---|
| GET | `/keluarga` (KK saya) | W |
| POST | `/keluarga/buka-kk` · `/keluarga/anggota/{anggota}/buka-nik` | W (own, audit) |
| POST | `/keluarga/perubahan` | W (own) |
| GET | `/pengurus/kk`, `/pengurus/kk/{kk}` (cari nama/alamat lewat query) | S, K (B: daftar ringkas) |
| POST | `/pengurus/kk/cari-identitas` (NIK/No. KK lengkap di body, bukan di URL) | S, K |
| POST/PUT | `/pengurus/kk`, `/pengurus/kk/{kk}` | S |
| POST/PUT | `/pengurus/kk/{kk}/anggota`, `/pengurus/anggota/{anggota}` | S |
| POST | `/pengurus/anggota/{anggota}/mutasi` | S |
| POST | `/pengurus/kk/{kk}/alihkan-akun` | S |
| POST | `/pengurus/kk/{kk}/buka-kk` · `/pengurus/anggota/{anggota}/buka-nik` | S, K (audit) |
| GET/POST | `/pengurus/perubahan`, `/pengurus/perubahan/{id}/putuskan` | S |
| GET/POST | `/pengurus/impor`, `/pengurus/impor/validasi`, `/pengurus/impor/commit`, GET `/pengurus/impor/{token}/kredensial` | S |
| GET | `/statistik` | Semua |

## Dokumen
| Method | Path | Izin |
|---|---|---|
| GET | `/surat`, `/surat/{pengajuan}` | W (own) |
| GET | `/surat/baru/{jenis}` · POST `/surat` | W |
| PUT | `/surat/{pengajuan}` (perbaiki) · POST `/surat/{pengajuan}/batal` | W (own) |
| POST | `/surat/{pengajuan}/salinan` | W (own) |
| GET | `/surat/{pengajuan}/pratinjau` | W (own, ≥ disetujui), S, K |
| GET | `/pengurus/surat`, `/pengurus/surat/{pengajuan}` | S, K |
| POST | `/pengurus/surat/{pengajuan}/verifikasi` · `/perlu-perbaikan` · `/tolak` | S (tolak: S/K sesuai tahap) |
| POST | `/pengurus/surat/{pengajuan}/setujui` | K |
| GET | `/pengurus/surat/{pengajuan}/cetak` (PDF) | S |
| POST | `/pengurus/surat/{pengajuan}/siap-diambil` · `/diambil` · `/diteruskan-rw` | S |
| GET/POST/PUT | `/pengurus/jenis-surat…` (jenis, field, templat, format nomor) | S, K |
| GET | `/pengurus/whatsapp` · POST `/pengurus/whatsapp/{pesan}/kirim-ulang` | S, K |
| GET | `/files/lampiran/{id}` | Pemilik, S, K |

## Bansos
| Method | Path | Izin |
|---|---|---|
| GET/POST/PUT | `/pengurus/bansos/program`, `/pengurus/bansos/program/{program}` (daftar kelayakan), `/pengurus/bansos/kk/{kk}` | S, K |
| GET | `/pengurus/bansos/laporan` (PDF) | S, K |

## Informasi
| Method | Path | Izin |
|---|---|---|
| GET | `/` (beranda: pengumuman), `/pengumuman/{id}` | Semua |
| GET | `/kegiatan`, `/kegiatan/{kegiatan}` · PUT `/kegiatan/{kegiatan}/kehadiran` | Semua (RSVP own) |
| GET | `/kontak-darurat` | Semua |
| CRUD | `/pengurus/pengumuman…`, `/pengurus/kegiatan…`, `/pengurus/kontak-darurat…` | S, K |
| POST | `/pengurus/kegiatan/{kegiatan}/dokumentasi` | S, K |

## Keuangan
| Method | Path | Izin |
|---|---|---|
| GET | `/iuran` (status KK saya) | W |
| GET | `/laporan-kas`, `/laporan-kas/{bulan}` (terbit) | Semua |
| CRUD | `/pengurus/iuran/jenis…`, POST `/pengurus/iuran/tarif` | B |
| POST | `/pengurus/iuran/tarif/{tarif}/setujui` · `/tolak` | K |
| GET | `/pengurus/iuran/pembayaran`, `/pengurus/iuran/tunggakan` | B, K |
| POST | `/pengurus/iuran/pembayaran` · `/pengurus/iuran/pembayaran/{id}/batal` | B |
| PUT | `/pengurus/kk/{kk}/mulai-tagihan` | B |
| GET | `/pengurus/kas` | S, B, K |
| POST | `/pengurus/kas` (entri manual) | B |
| GET | `/pengurus/laporan-kas` (daftar bulan + status) | B, K |
| POST | `/pengurus/laporan-kas/{bulan}/ajukan` | B |
| POST | `/pengurus/laporan-kas/{bulan}/setujui` · `/tolak` | K |

## Pengaduan & inventaris
| Method | Path | Izin |
|---|---|---|
| GET/POST | `/pengaduan`, `/pengaduan/{aduan}` | Semua (own + publik) |
| GET | `/pengurus/pengaduan` · POST `/pengurus/pengaduan/{aduan}/status` · `/publik` | S, K |
| GET | `/inventaris`, `/inventaris/{barang}` (ketersediaan) | Semua |
| POST | `/peminjaman` · POST `/peminjaman/{pinjam}/batal` | Semua (own) |
| CRUD | `/pengurus/inventaris…` | S, K |
| POST | `/pengurus/peminjaman/{pinjam}/setujui` · `/tolak` · `/batal` · `/dipinjam` · `/dikembalikan` | S, K |

## Dashboard
| Method | Path | Izin |
|---|---|---|
| GET | `/pengurus/dashboard` | K |
