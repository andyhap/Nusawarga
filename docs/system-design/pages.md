# Kontrak Halaman (Inertia)

Titik temu FE dan BE. Untuk setiap halaman, dokumen ini menetapkan **nama komponen, props, form, dan flag izin**. BE menulis kontrak sebelum atau bersamaan dengan item backlog BE-nya, FE membangun halaman dari kontrak ini, dan test Pest `assertInertia` menjaga keduanya tetap cocok.

Aturan perubahan:
- Kontrak diubah oleh BE dalam perubahan yang sama dengan kodenya, dan perubahan yang memutus FE (ganti nama, hapus field) dicatat di `docs/decisions.md`.
- FE yang butuh data tambahan mengusulkan perubahan di sini, bukan menghitungnya sendiri di browser.

## 1. Konvensi umum

| Hal | Aturan |
|---|---|
| Nama komponen | `resources/js/pages/<Modul>/<Halaman>.vue`, dirender sebagai `'<Modul>/<Halaman>'`. Halaman pengurus di bawah `Pengurus/<Modul>/…` |
| Nama props | `snake_case`, sama dengan output Resource Laravel |
| Tipe TS | `resources/js/types/pages/<Modul>.ts`, satu interface per halaman (`DokumenShowProps`) |
| ID di props | Hanya `public_id` (ULID) untuk resource yang tampil ke warga. `id` numerik tidak dikirim ke halaman warga |
| Uang | `number` (integer rupiah). Diformat di FE dengan `Money` |
| Tanggal/waktu | String ISO 8601 dengan offset (`2026-12-09T14:05:00+08:00`). Bulan: `YYYY-MM` |
| Enum | String nilai DB (`perlu_perbaikan`). Label ditentukan FE (`prd-frontend.md` §7) |
| Data sensitif | NIK/No. KK dikirim sebagai `MaskedIdentifier`, tidak pernah utuh, kecuali respons route `buka-nik` |
| Izin | Objek `can` per resource berisi boolean per aksi. FE tidak menurunkan izin dari peran |
| Daftar | Selalu `Paginated<T>` |
| Aksi tulis | `router.post/put/patch` atau `useForm`. Sukses → redirect + `flash.success`. Gagal validasi → `errors` per field (pesan Indonesia). Gagal aturan bisnis (mis. bulan terkunci) → `errors` dengan key field terkait atau `flash.error` |

## 2. Tipe bersama

```ts
// resources/js/types/shared.ts
export interface MaskedIdentifier { last4: string; masked: string }        // masked: "•••• •••• •••• 1234"
export interface Paginated<T> {
  data: T[];
  meta: { current_page: number; last_page: number; per_page: number; total: number };
  links: { prev: string | null; next: string | null };
}
export type Role = 'warga' | 'sekretaris' | 'bendahara' | 'ketua';
export interface UploadRules { max_files: number; max_kb: number; mimes: string[] }
export interface TimelineItem {
  action: string;          // status tujuan atau aksi non-status (cetak, diteruskan_rw)
  from_status: string | null;
  to_status: string | null;
  actor_label: string;     // "Sekretaris", "Ketua RT", "Anda" — bukan nama orang untuk tampilan warga
  note: string | null;
  at: string;
}
```

## 3. Shared props (setiap halaman setelah login)

Dikirim lewat `HandleInertiaRequests::share`. Hanya data kecil dan tidak sensitif.

```ts
export interface SharedProps {
  app: { name: string; rt_label: string };                // "Nusawarga", "RT 66 Sangatta Utara"
  auth: {
    user: {
      public_id: string;
      username: string;
      display_name: string;        // nama kepala keluarga, atau username bila belum terhubung KK
      roles: Role[];
      must_change_password: boolean;
    } | null;
  };
  nav: {                           // dihitung server dari Policy, menentukan menu yang tampil
    pengurus: boolean;
    items: string[];               // key menu, mis. 'surat.antrian', 'iuran.pembayaran', 'audit'
  };
  counts: {                        // badge antrian; hanya key yang relevan dengan peran
    notifikasi_belum_dibaca: number;
    surat_perlu_tindakan?: number;
    perubahan_menunggu?: number;
    peminjaman_menunggu?: number;
    laporan_kas_menunggu?: number;
    tarif_menunggu?: number;
  };
  flash: { success: string | null; error: string | null; secret?: string | null }; // secret: sandi sementara, tampil sekali
  errors: Record<string, string>;
}
```

## 4. Contoh kontrak lengkap

### 4.1 `Auth/Login` — `GET /login` (FE-AUTH-01)

Props: `{ status: string | null }`

Form `POST /login`:

| Field | Tipe | Aturan |
|---|---|---|
| `username` | string | wajib |
| `password` | string | wajib |

Hasil: sukses → redirect ke `/` (atau `/akun/kata-sandi` bila `must_change_password`). Gagal (termasuk akun nonaktif) → `errors.username = "Username atau kata sandi salah."`. Dibatasi → HTTP 429 `"Terlalu banyak percobaan. Coba lagi dalam N menit."`.

### 4.1a `Akun/KataSandi` — `GET /akun/kata-sandi` (FE-AUTH-02)

```ts
export interface AkunKataSandiProps {
  must_change_password: boolean;
  min_password_length: number;   // 6 (warga) atau 8 (pengurus)
  max_password_bytes: number;    // 72
}
```

Form `PUT /akun/kata-sandi`:

| Field | Tipe | Aturan |
|---|---|---|
| `current_password` | string | wajib, cocok dengan sandi saat ini |
| `password` | string | wajib, minimal `min_password_length` karakter, maks 72 byte, terkonfirmasi |
| `password_confirmation` | string | wajib, sama dengan `password` |

Hasil: sukses → mencabut sesi lain, redirect ke `/` (bila sebelumnya `must_change_password`) atau kembali ke `/akun/kata-sandi` + `flash.success`.

### 4.1b `Pengurus/Akun/Index` — `GET /pengurus/akun` (FE-AUTH-04, FE-AUTH-05)

```ts
export interface AccountRow {
  public_id: string;
  username: string;
  display_name: string;
  roles: Role[];
  is_active: boolean;
  must_change_password: boolean;
  last_login_at: string | null;
  can: {
    update: boolean;         // PATCH /pengurus/akun/{user}
    reset_password: boolean; // POST /pengurus/akun/{user}/reset-sandi
    deactivate: boolean;     // PATCH /pengurus/akun/{user} { is_active: false }
    manage_roles: boolean;   // PUT /pengurus/peran/{user}
  };
}

export interface PengurusAkunIndexProps {
  accounts: Paginated<AccountRow>;
  filters: {
    q: string;
    status: 'semua' | 'aktif' | 'nonaktif';
  };
  assignable_roles: ('sekretaris' | 'bendahara')[];
  current_ketua: {
    public_id: string;
    username: string;
    display_name: string;
  } | null;
  can: {
    create: boolean;         // POST /pengurus/akun
    handover_ketua: boolean; // POST /pengurus/peran/serah-ketua
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Buat akun | `POST /pengurus/akun` | `username` | Redirect ke `/pengurus/akun`, `flash.success`, `flash.secret` (sandi sementara 10 karakter, tampil sekali) |
| Ubah akun / aktif-nonaktif | `PATCH /pengurus/akun/{user}` | `username?`, `is_active?` | Redirect ke `/pengurus/akun`, `flash.success` (menonaktifkan mencabut semua sesi; Ketua aktif ditolak 422) |
| Reset sandi | `POST /pengurus/akun/{user}/reset-sandi` | — | Redirect ke `/pengurus/akun`, `flash.success`, `flash.secret` (sandi sementara 10 karakter; semua sesi target dicabut; Sekretaris tidak bisa mereset Ketua) |
| Atur peran Sekretaris/Bendahara | `PUT /pengurus/peran/{user}` | `roles: ('sekretaris' \| 'bendahara')[]` | Hanya Ketua. Redirect ke `/pengurus/akun`, `flash.success`. Menambah peran pengurus mengaktifkan `must_change_password`; semua sesi target dicabut |
| Serah terima Ketua RT | `POST /pengurus/peran/serah-ketua` | `target_user_public_id` | Hanya Ketua. Transaksi tunggal: mencabut peran Ketua lama, menetapkan Ketua baru (`must_change_password = true`), mencabut sesi keduanya, redirect ke `/login` + `status` |

### 4.1c `Pengurus/Audit/Index` — `GET /pengurus/audit` (FE-AUTH-06)

Hanya dapat diakses oleh Ketua RT (hanya baca). S/B/W ditolak dengan HTTP 403.

```ts
export interface AuditLogRow {
  id: number;
  occurred_at: string;            // ISO 8601 dengan offset Asia/Makassar (+08:00)
  actor_label: string | null;     // username, 'artisan', 'scheduler', atau null
  actor_public_id: string | null; // public_id akun pelaku bila ada
  action: string;                 // mis. 'auth.login', 'role.assigned'
  module: string;                 // segmen pertama sebelum '.', mis. 'auth', 'role'
  subject_type: string | null;
  subject_id: string | null;
  before: Record<string, unknown> | null;
  after: Record<string, unknown> | null;
  ip: string | null;
  user_agent: string | null;
}

export interface PengurusAuditIndexProps {
  logs: Paginated<AuditLogRow>;
  filters: {
    date_from: string;            // YYYY-MM-DD (Asia/Makassar) atau ''
    date_to: string;              // YYYY-MM-DD (Asia/Makassar) atau ''
    module: string;               // prefix modul sebelum '.' atau ''
    actor: string;                // pencarian actor_label / username pelaku
  };
  available_modules: string[];
}
```

Query parameter: `date_from`, `date_to`, `module`, `actor`, `page`, `per_page` (default 20, maks. 100). Tidak ada aksi tulis.

### 4.2 `Dokumen/Show` — `GET /surat/{pengajuan}` (FE-DOK-03)

```ts
export interface DokumenShowProps {
  pengajuan: {
    public_id: string;
    jenis: { code: string; name: string };
    kind: 'baru' | 'salinan';
    status: 'diajukan' | 'perlu_perbaikan' | 'diverifikasi' | 'disetujui' | 'ditolak'
          | 'dibatalkan' | 'dicetak' | 'siap_diambil' | 'diambil';
    status_note: string | null;
    letter_number: string | null;
    pemohon: { nama: string; hubungan: string; nik: MaskedIdentifier };
    purpose: string;
    fields: { key: string; label: string; value: string | null }[];
    lampiran: { id: string; original_name: string; size_kb: number; url: string }[];
    forwarded_to_rw_at: string | null;
    created_at: string;
    timeline: TimelineItem[];
  };
  // Hanya diisi saat status perlu_perbaikan, untuk form perbaikan
  form_schema: {
    fields: { key: string; label: string; input_type: 'text' | 'textarea' | 'date' | 'number' | 'select';
              options: string[] | null; is_required: boolean; max_length: number | null }[];
    attachment_policy: 'none' | 'optional' | 'required';
    upload_rules: UploadRules;
  } | null;
  can: {
    resubmit: boolean;   // PUT /surat/{pengajuan}
    cancel: boolean;     // POST /surat/{pengajuan}/batal
    preview: boolean;    // GET /surat/{pengajuan}/pratinjau
    request_copy: boolean; // POST /surat/{pengajuan}/salinan
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Kirim ulang | `PUT /surat/{pengajuan}` | `purpose`, `field_values{}`, `attachments[]`, `remove_attachment_ids[]` | Redirect ke halaman ini, status `diajukan` |
| Batalkan | `POST /surat/{pengajuan}/batal` | — | Redirect, status `dibatalkan` |
| Minta salinan | `POST /surat/{pengajuan}/salinan` | `purpose` | Redirect ke pengajuan salinan baru |

Pengajuan milik KK lain → 404.

### 4.3 `Error` — semua route (FE-ERR-01)

Props: `{ status: 403 | 404 | 500 | 503 }`. Hanya dirender saat `APP_DEBUG=false`; saat debug, Laravel menampilkan halaman error bawaan. Status 419 (halaman kedaluwarsa) tidak memakai halaman ini, tetapi redirect kembali dengan `flash.toast = { type: 'error', message }`. Permintaan JSON tidak terpengaruh. Dijaga oleh `tests/Feature/ErrorPageTest.php`.

## 5. Daftar kontrak

Status: `belum` (belum ditulis), `draf` (ditulis, belum ada kode), `final` (kode dan test `assertInertia` sudah ada). Kontrak ditulis oleh tiket BE yang tercantum (`docs/tickets/be/`).

| Komponen | Route | Layar FE | Ditulis oleh | Status |
|---|---|---|---|---|
| `Auth/Login` | `/login` | FE-AUTH-01 | BE-10 | final |
| `Akun/KataSandi` | `/akun/kata-sandi` | FE-AUTH-02 | BE-10 | final |
| `Akun/Notifikasi` | `/notifikasi` | FE-AUTH-03 | BE-23 | belum |
| `Pengurus/Akun/Index` | `/pengurus/akun` | FE-AUTH-04, 05 | BE-10, BE-11 | final |
| `Pengurus/Audit/Index` | `/pengurus/audit` | FE-AUTH-06 | BE-12 | final |
| `Error` | — | FE-ERR-01 | BE-01 | final |
| `Keluarga/Show` | `/keluarga` | FE-WRG-01, 02 | BE-13, BE-15 | belum |
| `Pengurus/Kk/Index` | `/pengurus/kk` | FE-WRG-03 | BE-13 | belum |
| `Pengurus/Kk/Show` | `/pengurus/kk/{kk}` | FE-WRG-04, 05, FE-IUR-05 | BE-13, BE-14, BE-32 | belum |
| `Pengurus/Perubahan/Index` | `/pengurus/perubahan` | FE-WRG-06 | BE-15 | belum |
| `Pengurus/Impor/Index` | `/pengurus/impor` | FE-WRG-07 | BE-16 | belum |
| `Statistik/Index` | `/statistik` | FE-WRG-08 | BE-41 | belum |
| `Dokumen/Index` | `/surat` | FE-DOK-01 | BE-21 | belum |
| `Dokumen/Create` | `/surat/baru/{jenis}` | FE-DOK-02 | BE-21 | belum |
| `Dokumen/Show` | `/surat/{pengajuan}` | FE-DOK-03 | BE-21, BE-22 | draf |
| `Pengurus/Dokumen/Index` | `/pengurus/surat` | FE-DOK-04 | BE-21 | belum |
| `Pengurus/Dokumen/Show` | `/pengurus/surat/{pengajuan}` | FE-DOK-05 | BE-21, BE-22, BE-23 | belum |
| `Pengurus/JenisSurat/Index` | `/pengurus/jenis-surat` | FE-DOK-06, 08 | BE-20 | belum |
| `Pengurus/JenisSurat/Edit` | `/pengurus/jenis-surat/{jenis}` | FE-DOK-07 | BE-20 | belum |
| `Pengurus/WhatsApp/Index` | `/pengurus/whatsapp` | FE-DOK-09 | BE-23 | belum |
| `Iuran/Index` | `/iuran` | FE-IUR-01 | BE-32 | belum |
| `Pengurus/Iuran/Pembayaran` | `/pengurus/iuran/pembayaran` | FE-IUR-02 | BE-31 | belum |
| `Pengurus/Iuran/Tunggakan` | `/pengurus/iuran/tunggakan` | FE-IUR-03 | BE-32 | belum |
| `Pengurus/Iuran/Jenis` | `/pengurus/iuran/jenis` | FE-IUR-04 | BE-30 | belum |
| `Pengurus/Kas/Index` | `/pengurus/kas` | FE-KAS-01 | BE-33 | belum |
| `Pengurus/LaporanKas/Index` | `/pengurus/laporan-kas` | FE-KAS-02 | BE-33 | belum |
| `LaporanKas/Index`, `LaporanKas/Show` | `/laporan-kas`, `/laporan-kas/{bulan}` | FE-KAS-03 | BE-33 | belum |
| `Pengurus/Bansos/Program` | `/pengurus/bansos/program` | FE-BNS-01 | BE-40 | belum |
| `Pengurus/Bansos/Kelayakan` | `/pengurus/bansos/program/{program}` | FE-BNS-02 | BE-40 | belum |
| `Beranda` | `/` | FE-INF-01 | BE-41 | belum |
| `Pengumuman/Show` | `/pengumuman/{id}` | FE-INF-02 | BE-41 | belum |
| `Kegiatan/Index`, `Kegiatan/Show` | `/kegiatan`, `/kegiatan/{kegiatan}` | FE-INF-03, 06 | BE-41, BE-52 | belum |
| `KontakDarurat/Index` | `/kontak-darurat` | FE-INF-04 | BE-41 | belum |
| `Pengurus/Informasi/*` | `/pengurus/pengumuman…`, `/pengurus/kegiatan…`, `/pengurus/kontak-darurat…` | FE-INF-05 | BE-41 | belum |
| `Pengaduan/Index`, `Pengaduan/Show` | `/pengaduan`, `/pengaduan/{aduan}` | FE-ADU-01 | BE-50 | belum |
| `Pengurus/Pengaduan/Index` | `/pengurus/pengaduan` | FE-ADU-02 | BE-50 | belum |
| `Inventaris/Index`, `Inventaris/Show` | `/inventaris`, `/inventaris/{barang}` | FE-INV-01 | BE-51 | belum |
| `Pengurus/Inventaris/*` | `/pengurus/inventaris…` | FE-INV-02 | BE-51 | belum |
| `Pengurus/Dashboard` | `/pengurus/dashboard` | FE-DSB-01 | BE-53 | belum |
