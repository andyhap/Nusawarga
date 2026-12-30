# System Design — Nusawarga

Dokumen rancangan teknis Nusawarga. Untuk keputusan teknis proyek, dokumen di folder ini menjadi acuan utama (lihat `AGENTS.md` §7).

| Dokumen | Isi |
|---|---|
| [README.md](README.md) | Arsitektur, struktur kode, dan konvensi |
| [data-model.md](data-model.md) | ERD dan kamus data PostgreSQL |
| [authentication.md](authentication.md) | Login, sesi, kata sandi, bootstrap Ketua |
| [authorization.md](authorization.md) | Peran, matriks izin, aturan kepemilikan data |
| [workflows.md](workflows.md) | State machine surat, iuran/kas, pengaduan, peminjaman |
| [security.md](security.md) | Enkripsi, blind index, upload, audit log, header |
| [integrations.md](integrations.md) | WhatsApp adapter, PDF, impor Excel |
| [routes.md](routes.md) | Daftar route Inertia per modul |
| [operations.md](operations.md) | Docker, lingkungan, deploy, backup, CI |
| [pages.md](pages.md) | Kontrak halaman Inertia (props, form, flag izin) antara FE dan BE |

---

## 1. Arsitektur

Nusawarga adalah **monolit Laravel** yang merender halaman Vue lewat Inertia. Tidak ada API publik, sehingga browser hanya berbicara dengan aplikasi Laravel memakai cookie sesi.

```
 Browser (HP/laptop)
   │  HTTPS (cookie sesi HttpOnly + CSRF)
   ▼
 Nginx ──► PHP-FPM: Laravel 13 ────────────────► PostgreSQL 17
              │  Inertia → Vue 3 (TS) pages        (data + sessions + jobs + cache)
              │
              ├─ Queue worker (php artisan queue:work)
              │     └─ SendWhatsAppMessage job ──► Provider WA (HTTPS, adapter)
              ├─ Scheduler (php artisan schedule:work)
              │     ├─ backup:run (harian) ──► storage offsite (terenkripsi)
              │     └─ pembersihan sesi/notifikasi
              └─ storage/app/private (upload; lampiran sensitif terenkripsi)
```

Keputusan utama:

| Aspek | Keputusan | Alasan |
|---|---|---|
| Rendering | Inertia 3 + Vue 3 TS | Satu aplikasi, tanpa CORS dan tanpa token API. Tipe props dapat dibagi ke frontend. |
| Database | PostgreSQL 17 | Partial unique index, `CHECK`, `jsonb`, `citext`, transaksi kuat |
| Queue, cache, session | Driver `database` | Skala satu RT, sehingga tidak perlu menambah Redis |
| File | Disk `local` privat (`storage/app/private`) | Akses selalu lewat controller yang mengecek izin |
| PDF | `barryvdh/laravel-dompdf` | Tanpa Chrome atau headless browser, ringan di VPS |
| Zona waktu | `Asia/Makassar` | Lokasi Sangatta (WITA) |

## 2. Struktur kode

Kode diorganisasi per modul domain. Controller dibuat tipis, sedangkan aturan bisnis berada di *Action/Service* agar mudah diuji.

```
app/
  Domain/
    Warga/        Models, Actions (CreateHousehold, RecordMutation, ApproveChangeRequest), Services (PopulationStatistics)
    Dokumen/      Models, Actions (SubmitRequest, VerifyRequest, ApproveRequest, PrintRequest…), Services (TemplateRenderer, LetterNumberGenerator)
    Bansos/
    Informasi/
    Keuangan/     Models, Actions (ProposeRate, RecordDuesPayment, VoidDuesPayment, RecordCashEntry, SubmitMonthlyReport…), Services (ArrearsCalculator, CashBalance)
    Pengaduan/
    Inventaris/
    Akun/         Models (User, UserRole), Actions (CreateHouseholdAccount, ResetPassword, AssignRole, HandOverKetua)
    Shared/       Enums, Crypto (FieldEncrypter, BlindIndex), Audit (AuditLogger), Files (PrivateFileStore)
  Http/
    Controllers/<Modul>/…      # mengembalikan Inertia::render / redirect
    Requests/<Modul>/…         # FormRequest = validasi input
    Middleware/                # EnsurePasswordChanged, PengurusIdleTimeout, SecurityHeaders
  Policies/                    # satu Policy per model, lihat authorization.md
  Jobs/SendWhatsAppMessage.php
  Notifications/…              # in-app (database) + pemicu WA
  Console/Commands/            # nusawarga:ketua:assign, nusawarga:import-warga (opsional)
resources/js/
  pages/<Modul>/…              # halaman Vue (milik FE)
  types/                       # tipe props Inertia
database/migrations/           # termasuk SQL mentah untuk partial index & CHECK
tests/Feature/<Modul>/…        # Pest
```

Aturan lapisan:
- Controller hanya melakukan otorisasi (`$this->authorize` / Policy), memanggil Action, lalu mengembalikan halaman atau redirect.
- Action melakukan transaksi DB, menulis audit log, dan memicu event atau notifikasi.
- Dashboard dan laporan **hanya memanggil Service modul asal**, sehingga tidak ada logika hitung ganda.
- Model sensitif memakai cast khusus (`EncryptedWithBlindIndex`) yang dijelaskan di `security.md`.

## 3. Konvensi

| Hal | Konvensi |
|---|---|
| Penamaan tabel dan kolom | Bahasa Inggris, `snake_case` jamak (`households`, `residents`). Label UI berbahasa Indonesia. |
| Enum | PHP backed enum + `CHECK` constraint di DB. Nilainya bahasa Indonesia sesuai istilah domain (`diajukan`, `perlu_perbaikan`). |
| Uang | `bigint` rupiah, tanpa desimal |
| Periode bulan | `date` berisi tanggal 1 (mis. `2026-12-01`) |
| ID | `bigint` identity. Route yang terlihat warga memakai `ulid` publik agar ID tidak bisa ditebak. |
| Waktu | `timestamptz`, disimpan dalam UTC dan ditampilkan dalam WITA |
| Soft delete | Tidak dipakai untuk data kependudukan dan keuangan. Yang dipakai adalah status atau void, ditambah audit log. |
| Validasi | FormRequest di server untuk setiap input. Validasi di Vue hanya untuk kenyamanan pengguna. |
| Pesan error | Bahasa Indonesia (`lang/id`). Di production tidak menampilkan stack trace. |

## 4. Paket pihak ketiga

Paket di bawah ini sudah terpasang dan versinya dikunci di `composer.lock`. Menambah atau mengganti paket mengikuti aturan dependensi di `AGENTS.md`.

| Kebutuhan | Paket |
|---|---|
| PDF | `barryvdh/laravel-dompdf` |
| Sanitasi HTML templat dan pengumuman | `ezyang/htmlpurifier` (HTMLPurifier) |
| Impor Excel/CSV | `openspout/openspout` |
| Backup | `spatie/laravel-backup` + `league/flysystem-aws-s3-v3` (disk Cloudflare R2) |
| Resize gambar | `intervention/image` |
| Testing dan kualitas | `pestphp/pest`, `larastan/larastan`, `laravel/pint` |
