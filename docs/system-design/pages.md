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
  app: { name: string; rt_label: string };                // APP_NAME, NUSAWARGA_RT_LABEL (contoh "RT 66 Sangatta Utara"); FE tidak punya label cadangan sendiri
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

Key baku `nav.items` untuk grup menu Pengurus (dikirim oleh `NavigationBuilder` sesuai Policy/Gate pengguna yang login; menu warga selalu tampil untuk akun yang sudah melewati ganti sandi):

| Key `nav.items` | Menu Pengurus | Route tujuan | Ditambahkan di |
|---|---|---|---|
| `'dashboard'` | Dashboard | `/pengurus/dashboard` | BE-53 |
| `'surat.antrian'` | Pengajuan Surat | `/pengurus/surat` | BE-21 |
| `'surat.jenis'` | Jenis & Pengaturan Surat | `/pengurus/jenis-surat` | BE-20 |
| `'whatsapp.log'` | Log WhatsApp | `/pengurus/whatsapp` | BE-23 |
| `'warga.kk'` | Data KK | `/pengurus/kk` | BE-13 |
| `'warga.perubahan'` | Pengajuan Perubahan | `/pengurus/perubahan` | BE-15 |
| `'warga.impor'` | Impor Data | `/pengurus/impor` | BE-16 |
| `'iuran.pembayaran'` | Catat Pembayaran | `/pengurus/iuran/pembayaran` | BE-31 |
| `'iuran.tunggakan'` | Rekap Tunggakan | `/pengurus/iuran/tunggakan` | BE-32 |
| `'iuran.jenis'` | Jenis Iuran & Tarif | `/pengurus/iuran/jenis` | BE-30 |
| `'kas.buku'` | Buku Kas | `/pengurus/kas` | BE-33 |
| `'kas.laporan'` | Laporan Kas Bulanan | `/pengurus/laporan-kas` | BE-33 |
| `'bansos'` | Bansos | `/pengurus/bansos/program` | BE-40 |
| `'informasi.kelola'` | Pengumuman, Kegiatan, & Kontak | `/pengurus/pengumuman` | BE-41 |
| `'pengaduan.antrian'` | Pengaduan Masuk | `/pengurus/pengaduan` | BE-50 |
| `'inventaris.kelola'` | Inventaris & Peminjaman | `/pengurus/inventaris` | BE-51 |
| `'akun.kelola'` | Akun Warga (& tab Peran bila Ketua) | `/pengurus/akun` | BE-10 |
| `'audit'` | Audit Log | `/pengurus/audit` | BE-12 |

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

### 4.1aa `Akun/Notifikasi` — `GET /notifikasi` (FE-AUTH-03)

Dapat diakses semua akun yang sudah login dan melewati ganti sandi awal. Hanya menampilkan notifikasi milik akun sendiri.

```ts
export interface NotificationItem {
  id: string;                      // UUID
  kind: string;                    // mis. 'document_status_changed', 'document_awaiting_action'
  title: string;
  body: string;                    // tanpa NIK/No. KK
  url: string | null;              // tautan relatif ke objek terkait
  related_type: string | null;     // mis. 'document_request'
  related_public_id: string | null;
  status: string | null;
  is_read: boolean;
  read_at: string | null;          // ISO 8601 Asia/Makassar
  created_at: string;              // ISO 8601 Asia/Makassar
}

export interface AkunNotifikasiProps {
  notifications: Paginated<NotificationItem>;
  filters: {
    status: 'semua' | 'belum_dibaca';
  };
  unread_count: number;
  can: {
    mark_all_read: boolean;        // POST /notifikasi/dibaca-semua
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Tandai dibaca | `POST /notifikasi/{notification}/dibaca` | — | Hanya milik sendiri (milik akun lain → HTTP 404). Redirect kembali + `flash.success`, menurunkan `counts.notifikasi_belum_dibaca` |
| Tandai semua dibaca | `POST /notifikasi/dibaca-semua` | — | Menandai semua notifikasi belum dibaca milik sendiri. Redirect kembali + `flash.success` |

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

### 4.1d `Keluarga/Show` — `GET /keluarga` (FE-WRG-01)

Menampilkan data KK dan daftar anggota milik akun yang sedang login. Semua NIK dan No. KK dikirim sebagai `MaskedIdentifier`.

```ts
export interface ResidentItem {
  public_id: string;
  nik: MaskedIdentifier;
  full_name: string;
  birth_place: string;
  birth_date: string;           // YYYY-MM-DD
  gender: 'L' | 'P';
  religion: 'islam' | 'kristen' | 'katolik' | 'hindu' | 'buddha' | 'konghucu' | 'kepercayaan';
  marital_status: 'belum_kawin' | 'kawin' | 'cerai_hidup' | 'cerai_mati';
  education: string;
  occupation: string;
  citizenship: 'WNI' | 'WNA';
  blood_type: 'A' | 'B' | 'AB' | 'O' | '-';
  family_relationship:
    | 'kepala_keluarga' | 'suami' | 'istri' | 'anak' | 'menantu'
    | 'cucu' | 'orang_tua' | 'mertua' | 'famili_lain' | 'lainnya';
  father_name: string;
  mother_name: string;
  status: 'aktif' | 'pindah' | 'meninggal';
  status_changed_on: string | null;
  can: {
    update: boolean;
    mutate: boolean;
    reveal_nik: boolean;
  };
}

export interface HouseholdDetail {
  public_id: string;
  kk_number: MaskedIdentifier;
  address: string;
  rt: string;
  rw: string;
  village: string;
  district: string;
  regency: string;
  province: string;
  postal_code: string | null;
  residency_status: 'tetap' | 'pendatang';
  whatsapp_number: string | null;
  registered_on: string;        // YYYY-MM-DD
  billing_start_month: string;  // YYYY-MM
  status: 'aktif' | 'pindah' | 'nonaktif';
  account: {
    public_id: string;
    username: string;
    is_active: boolean;
    has_pengurus_role: boolean;
    is_ketua: boolean;
  } | null;
}

export interface DataChangeRequestItem {
  public_id: string;
  scope: 'household' | 'resident';
  resident_public_id: string | null;
  resident_name: string | null;
  changes: Record<string, string | null>;
  current_values: Record<string, string | null>;
  note: string | null;
  status: 'menunggu' | 'disetujui' | 'ditolak';
  review_note: string | null;
  reviewed_at: string | null;      // ISO 8601 Asia/Makassar
  created_at: string;              // ISO 8601 Asia/Makassar
}

export interface KeluargaShowProps {
  household: HouseholdDetail | null;
  residents: ResidentItem[];
  change_requests: DataChangeRequestItem[];
  allowlist: {
    household: ('address' | 'whatsapp_number')[];
    resident: ('education' | 'occupation' | 'marital_status' | 'blood_type')[];
  };
  pending_targets: {
    household: boolean;
    resident_public_ids: string[];
  };
  can: {
    reveal_kk: boolean;              // POST /keluarga/buka-kk
    submit_change_request: boolean;  // POST /keluarga/perubahan
  };
}
```

Aksi:
- `POST /keluarga/perubahan` — mengirim pengajuan perubahan data (body `{ resident_public_id?: string | null, changes: Record<string, string | null>, note?: string | null }`). Hanya field allowlist yang diterima; field di luar allowlist ditolak 422, `resident_public_id` milik KK lain mengembalikan 404. Satu pengajuan `menunggu` per anggota atau per KK. Redirect ke `/keluarga` + `flash.success`.
- Buka identitas (respons JSON `{ value: string, expires_in_seconds: 30 }` dengan header `Cache-Control: private, no-store`, tercatat di audit log):
  - `POST /keluarga/buka-kk` — membuka No. KK milik sendiri (`household.kk_number_revealed`).
  - `POST /keluarga/anggota/{resident}/buka-nik` — membuka NIK anggota KK sendiri (`resident.nik_revealed`); anggota KK lain mengembalikan HTTP 404.

### 4.1e `Pengurus/Kk/Index` — `GET /pengurus/kk` & `POST /pengurus/kk/cari-identitas` (FE-WRG-03)

Dapat diakses oleh Sekretaris, Ketua, dan Bendahara (daftar ringkas). Warga ditolak dengan HTTP 403.

```ts
export interface HouseholdListRow {
  public_id: string;
  head_name: string | null;
  address: string;
  status: 'aktif' | 'pindah' | 'nonaktif';
  // Hanya dikirim untuk Sekretaris dan Ketua (tidak dikirim pada compact_mode Bendahara)
  kk_number?: MaskedIdentifier;
  residency_status?: 'tetap' | 'pendatang';
  whatsapp_number?: string | null;
  active_members_count?: number;
  username?: string | null;
  can: {
    view_detail: boolean;
  };
}

export interface PengurusKkIndexProps {
  households: Paginated<HouseholdListRow>;
  compact_mode: boolean;        // true khusus Bendahara (tanpa S/K)
  household_defaults: {         // isi awal form tambah KK, dari NUSAWARGA_DEFAULT_* (null bila belum diatur)
    rt: string | null; rw: string | null; village: string | null; district: string | null;
    regency: string | null; province: string | null; postal_code: string | null;
  };
  filters: {
    q: string;
    status: 'semua' | 'aktif' | 'pindah' | 'nonaktif';
  };
  identity_search: {
    performed: boolean;
    matched_by: 'kk_number' | 'nik' | null;
  };
  can: {
    create: boolean;            // POST /pengurus/kk (Sekretaris)
    search_identity: boolean;   // POST /pengurus/kk/cari-identitas (Sekretaris, Ketua)
  };
}
```

Aturan pencarian:
- `GET /pengurus/kk?q=...&status=...` mencari berdasarkan nama anggota (`pg_trgm`) dan alamat (`pg_trgm`). Query parameter `nik`, `kk_number`, atau `identity_number` pada `GET` ditolak (HTTP 400).
- `POST /pengurus/kk/cari-identitas` (body `{ identity_number }`, 16 digit) mencari exact match lewat blind index (No. KK atau NIK), khusus S/K, dan merender ulang `Pengurus/Kk/Index` tanpa mengembalikan input mentah ke props maupun URL.
- `POST /pengurus/kk` (Sekretaris) membuat KK, kepala keluarga aktif, dan akun KK dalam satu transaksi, lalu redirect ke `/pengurus/kk/{household}` dengan `flash.success` dan `flash.secret`.

### 4.1f `Pengurus/Kk/Show` — `GET /pengurus/kk/{household}` (FE-WRG-04)

Dapat diakses oleh Sekretaris (lihat & ubah) dan Ketua (lihat). Bendahara ditolak 403; warga ditolak 404.

```ts
export interface PopulationEventItem {
  id: number;
  type: 'lahir' | 'meninggal' | 'pindah_masuk' | 'pindah_keluar' | 'pindah_kk' | 'ganti_kepala';
  occurred_on: string;          // YYYY-MM-DD
  resident_public_id: string;
  resident_name: string;
  from_household_public_id: string | null;
  to_household_public_id: string | null;
  note: string | null;
  recorded_by_username: string | null;
  created_at: string;           // ISO 8601 Asia/Makassar
}

export interface HouseholdDuesArrearsByType {
  dues_type_public_id: string;
  dues_type_name: string;
  unpaid_months: string[];
  unpaid_count: number;
  arrears_amount: number;
}

export interface PengurusKkShowProps {
  household: HouseholdDetail;
  residents: ResidentItem[];
  population_events: PopulationEventItem[];
  dues_summary: {
    billing_start_month: string;   // 'YYYY-MM'
    as_of_month: string;           // 'YYYY-MM'
    total_arrears_months: number;  // jumlah tagihan (bulan × jenis iuran); UI menyebutnya "tagihan"
    total_arrears_amount: number;
    by_type: HouseholdDuesArrearsByType[];
  };
  can: {
    update_household: boolean;     // PUT /pengurus/kk/{household}
    create_resident: boolean;      // POST /pengurus/kk/{household}/anggota
    record_mutation: boolean;      // POST /pengurus/kk/{household}/mutasi & /pengurus/anggota/{resident}/mutasi
    transfer_account: boolean;     // POST /pengurus/kk/{household}/alihkan-akun
    reveal_kk: boolean;            // POST /pengurus/kk/{household}/buka-kk
    update_billing_start: boolean; // PUT /pengurus/kk/{household}/mulai-tagihan (khusus Bendahara)
  };
}
```

Aksi:

| Aksi | Route | Izin | Hasil |
|---|---|---|---|
| Ubah KK | `PUT /pengurus/kk/{household}` | S | Redirect ke `/pengurus/kk/{household}` + `flash.success` |
| Tambah anggota | `POST /pengurus/kk/{household}/anggota` | S | Redirect ke `/pengurus/kk/{household}` + `flash.success` |
| Ubah anggota | `PUT /pengurus/anggota/{resident}` | S | Redirect ke `/pengurus/kk/{household}` + `flash.success` |
| Mutasi kelahiran / pindah masuk | `POST /pengurus/kk/{household}/mutasi` | S | Redirect ke `/pengurus/kk/{household}` + `flash.success`, tambah anggota aktif + catat `population_events` |
| Mutasi kematian / pindah keluar / pindah KK / ganti kepala | `POST /pengurus/anggota/{resident}/mutasi` | S | Redirect ke KK terkait + `flash.success`, perbarui status/KK anggota tanpa hapus + catat `population_events` |
| Pengalihan akun KK | `POST /pengurus/kk/{household}/alihkan-akun` | S | Transaksi tunggal: tandai kepala lama `meninggal`/`pindah`, angkat kepala baru, perbarui WA/username opsional, cabut peran pengurus selain Ketua (Ketua diblokir 422), reset sandi sementara + cabut semua sesi, audit `account.transferred`, redirect + `flash.secret` |
| Buka No. KK lengkap | `POST /pengurus/kk/{household}/buka-kk` | S, K | JSON `{ value, expires_in_seconds: 30 }`, `Cache-Control: private, no-store`, audit `household.kk_number_revealed` |
| Buka NIK lengkap | `POST /pengurus/anggota/{resident}/buka-nik` | S, K | JSON `{ value, expires_in_seconds: 30 }`, `Cache-Control: private, no-store`, audit `resident.nik_revealed` |
| Atur bulan mulai tagihan | `PUT /pengurus/kk/{household}/mulai-tagihan` | B | Body `{ billing_start_month: 'YYYY-MM' }`. Ditolak `422` bila memajukan melewati pembayaran aktif yang sudah tercatat. Audit `household.billing_start_updated`, redirect kembali + `flash.success` |

### 4.1g `Pengurus/Perubahan/Index` — `GET /pengurus/perubahan` (FE-WRG-06)

Hanya dapat diakses oleh Sekretaris. Warga, Bendahara, dan Ketua (tanpa peran Sekretaris) ditolak dengan HTTP 403.

```ts
export interface PengurusDataChangeRequestRow {
  public_id: string;
  scope: 'household' | 'resident';
  household_public_id: string;
  household_head_name: string | null;
  household_address: string;
  resident_public_id: string | null;
  resident_name: string | null;
  requested_by_username: string;
  changes: Record<string, string | null>;
  current_values: Record<string, string | null>;
  note: string | null;
  status: 'menunggu' | 'disetujui' | 'ditolak';
  reviewed_by_username: string | null;
  reviewed_at: string | null;      // ISO 8601 Asia/Makassar
  review_note: string | null;
  created_at: string;              // ISO 8601 Asia/Makassar
  is_own_household: boolean;
  can: {
    decide: boolean;               // POST /pengurus/perubahan/{changeRequest}/putuskan
  };
}

export interface PengurusPerubahanIndexProps {
  requests: Paginated<PengurusDataChangeRequestRow>;
  filters: {
    status: 'menunggu' | 'disetujui' | 'ditolak' | 'semua';
  };
}
```

Query parameter: `status` (default `menunggu`), `page`, `per_page` (default 20, maks. 100).

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Putuskan pengajuan | `POST /pengurus/perubahan/{changeRequest}/putuskan` | `decision: 'disetujui' \| 'ditolak'`, `review_note?` (wajib bila `ditolak`) | Hanya Sekretaris untuk KK selain milik sendiri (KK sendiri ditolak 403). `disetujui` menerapkan perubahan ke `households`/`residents` dalam transaksi yang sama + audit `data_change_request.approved`; `ditolak` mencatat audit `data_change_request.rejected`. Redirect ke `/pengurus/perubahan` + `flash.success` |

### 4.1h `Pengurus/Impor/Index` — `GET /pengurus/impor` (FE-WRG-07)

Hanya dapat diakses oleh Sekretaris (`can:import-residents`). Warga, Bendahara, dan Ketua (tanpa peran Sekretaris) ditolak dengan HTTP 403.

```ts
export interface ResidentImportRowError {
  row_number: number;
  kk_masked: string | null;
  nik_masked: string | null;
  full_name: string | null;
  messages: string[];
}

export interface ResidentImportValidationPayload {
  valid: boolean;
  batch_public_id: string | null;   // terisi hanya bila valid === true
  original_filename: string;
  summary: {
    total_rows: number;
    valid_rows: number;
    error_rows: number;
    households_count: number;
    residents_count: number;
  };
  file_errors: string[];
  row_errors: ResidentImportRowError[];
}

export interface ResidentImportCommitResult {
  batch_public_id: string;
  original_filename: string;
  households_count: number;
  residents_count: number;
  accounts_count: number;
  credential_download_url: string;  // GET /pengurus/impor/{token}/kredensial (sekali unduh, 30 menit)
  credential_expires_at: string;    // ISO 8601 Asia/Makassar
}

export interface ResidentImportBatchSummary {
  public_id: string;
  original_filename: string;
  households_count: number;
  residents_count: number;
  committed_at: string | null;      // ISO 8601 Asia/Makassar
  credential_status: 'tersedia' | 'diunduh' | 'kedaluwarsa';
}

export interface PengurusImporIndexProps {
  limits: {
    max_file_mb: number;            // 5
    max_rows: number;               // 5000
    credential_ttl_minutes: number; // 30
    allowed_extensions: string[];   // ['xlsx', 'csv']
  };
  columns: string[];
  template_url: string;             // GET /pengurus/impor/templat
  validation: ResidentImportValidationPayload | null;
  import_result: ResidentImportCommitResult | null;
  recent_batches: ResidentImportBatchSummary[];
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Unduh templat contoh | `GET /pengurus/impor/templat` | — | File `.xlsx` dengan kolom baku dan data palsu (`Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`) |
| Validasi (Tahap 1 / dry run) | `POST /pengurus/impor/validasi` | `file` (`.xlsx`/`.csv`, ≤ 5 MB, ≤ 5.000 baris) | Render ulang `Pengurus/Impor/Index` dengan prop `validation` tanpa menulis ke tabel warga/akun. Jika 100% valid, file sumber disimpan terenkripsi sementara (`FieldEncrypter`, berlaku 30 menit) dan mengembalikan `batch_public_id` |
| Commit (Tahap 2) | `POST /pengurus/impor/commit` | `batch_public_id` (atau `file`) | Validasi ulang, lalu simpan seluruh KK, anggota, dan akun KK (`must_change_password = true`, peran `warga`) dalam satu transaksi; satu baris error membatalkan seluruhnya (422). File kredensial `.xlsx` disimpan terenkripsi (`FieldEncrypter`) dan audit `import.committed` mencatat ringkasan jumlah baris tanpa isi. Redirect ke `/pengurus/impor` + `flash.success` + `import_result` |
| Unduh kredensial (sekali) | `GET /pengurus/impor/{token}/kredensial` | — | Hanya Sekretaris pembuat impor, dalam 30 menit, dan hanya sekali. File didekripsi lalu segera dihapus dari disk dan tercatat di audit `import.credentials_downloaded`. Akses kedua, kedaluwarsa, atau Sekretaris lain mengembalikan HTTP 404 |

### 4.2 `Dokumen/Index` — `GET /surat` (FE-DOK-01)

Menampilkan daftar pengajuan surat milik KK akun yang login serta daftar jenis surat aktif untuk memulai pengajuan baru.

```ts
export type DocumentRequestStatus =
  | 'diajukan'
  | 'perlu_perbaikan'
  | 'diverifikasi'
  | 'disetujui'
  | 'ditolak'
  | 'dibatalkan'
  | 'dicetak'
  | 'siap_diambil'
  | 'diambil';

export type DocumentRequestKind = 'baru' | 'salinan';

export interface ActiveDocumentTypeOption {
  public_id: string;
  code: string;
  name: string;
  description: string | null;
  attachment_policy: AttachmentPolicy;
}

export interface ResidentDocumentRequestListItem {
  public_id: string;
  jenis: { public_id: string; code: string; name: string };
  kind: DocumentRequestKind;
  status: DocumentRequestStatus;
  status_note: string | null;
  letter_number: string | null;
  applicant_name: string;
  purpose: string;
  forwarded_to_rw_at: string | null;
  created_at: string;
  updated_at: string;
}

export interface DokumenIndexProps {
  requests: Paginated<ResidentDocumentRequestListItem>;
  document_types: ActiveDocumentTypeOption[];
  filters: {
    status: 'semua' | DocumentRequestStatus;
  };
  can: {
    create: boolean;
  };
}
```

Query parameter: `status` (`semua` atau salah satu nilai `DocumentRequestStatus`), `page`, `per_page` (default 20, maks. 100).

### 4.2a `Dokumen/Create` — `GET /surat/baru/{jenis}` (FE-DOK-02)

Form pengajuan surat dinamis untuk jenis surat aktif. Mengembalikan 404 bila jenis surat nonaktif.

```ts
export interface DocumentApplicantOption {
  public_id: string;
  full_name: string;
  family_relationship: string;
  nik: MaskedIdentifier;
}

export interface DocumentFormField {
  key: string;
  label: string;
  input_type: DocumentFieldInputType;
  options: string[] | null;
  is_required: boolean;
  max_length: number | null;
}

export interface DokumenCreateProps {
  document_type: ActiveDocumentTypeOption;
  fields: DocumentFormField[];
  applicants: DocumentApplicantOption[];
  upload_rules: UploadRules; // { max_files: 3, max_kb: 2048, mimes: ['jpg','jpeg','png','webp','pdf'] }
  can: {
    submit: boolean; // POST /surat
  };
}
```

Form `POST /surat`:

| Field | Tipe | Aturan |
|---|---|---|
| `document_type_public_id` | string (ULID) | wajib, jenis surat harus aktif |
| `applicant_resident_public_id` | string (ULID) | wajib, anggota KK sendiri berstatus `aktif` |
| `purpose` | string | wajib, maks. 255 karakter |
| `field_values` | object | divalidasi server sesuai definisi field jenis surat |
| `attachments[]` | File[] | sesuai `attachment_policy` (`none` menolak file, `required` minimal 1), maks. 3 file, ≤ 2 MB, JPG/PNG/WEBP/PDF terdeteksi isi |

Hasil: sukses → redirect ke `/surat/{pengajuan}` + `flash.success`.

### 4.2b `Dokumen/Show` — `GET /surat/{pengajuan}` (FE-DOK-03)

```ts
export interface DocumentAttachmentItem {
  id: string;            // public_id ULID
  original_name: string;
  mime: string;
  size_kb: number;
  url: string;           // GET /files/lampiran/{id}
}

export interface DokumenShowProps {
  pengajuan: {
    public_id: string;
    jenis: { code: string; name: string };
    kind: DocumentRequestKind;
    status: DocumentRequestStatus;
    status_note: string | null;
    letter_number: string | null;
    pemohon: { nama: string; hubungan: string; nik: MaskedIdentifier };
    purpose: string;
    fields: { key: string; label: string; value: string | null }[];
    lampiran: DocumentAttachmentItem[];
    forwarded_to_rw_at: string | null;
    forwarded_note: string | null;
    pickup_instructions: string | null; // terisi saat status siap_diambil
    created_at: string;
    timeline: TimelineItem[];
    whatsapp_terakhir: LatestWhatsAppSummary | null;
  };
  // Hanya diisi saat status perlu_perbaikan, untuk form perbaikan
  form_schema: {
    fields: DocumentFormField[];
    attachment_policy: AttachmentPolicy;
    upload_rules: UploadRules;
  } | null;
  can: {
    resubmit: boolean;     // PUT /surat/{pengajuan}
    cancel: boolean;       // POST /surat/{pengajuan}/batal
    preview: boolean;      // GET /surat/{pengajuan}/pratinjau (mulai status disetujui)
    request_copy: boolean; // POST /surat/{pengajuan}/salinan (mulai status dicetak, KK aktif)
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Kirim ulang | `PUT /surat/{pengajuan}` | `purpose`, `field_values{}`, `attachments[]`, `remove_attachment_ids[]` | Hanya saat status `perlu_perbaikan`. Redirect ke halaman ini, status `diajukan` + `flash.success` |
| Batalkan | `POST /surat/{pengajuan}/batal` | — | Hanya saat status `diajukan`, `perlu_perbaikan`, atau `diverifikasi`. Redirect, status `dibatalkan` + `flash.success` |
| Pratinjau PDF | `GET /surat/{pengajuan}/pratinjau` | — | PDF A4 ber-watermark `BUKAN DOKUMEN RESMI` tanpa blok TTD, mulai status `disetujui`, tercatat di audit `document_request.previewed` |
| Minta salinan | `POST /surat/{pengajuan}/salinan` | `purpose` | Hanya dari status `dicetak`/`siap_diambil`/`diambil` milik KK sendiri. Membuat pengajuan `kind = salinan` berstatus `diajukan`, redirect ke detail salinan + `flash.success` |

Pengajuan milik KK lain → 404.

### 4.2c `Pengurus/Dokumen/Index` — `GET /pengurus/surat` (FE-DOK-04)

Hanya dapat diakses oleh Sekretaris dan Ketua RT (W/B ditolak HTTP 403).

```ts
export interface PengurusDocumentRequestListItem {
  public_id: string;
  jenis: { public_id: string; code: string; name: string };
  kind: DocumentRequestKind;
  status: DocumentRequestStatus;
  status_note: string | null;
  letter_number: string | null;
  applicant_name: string;
  household_public_id: string;
  household_address: string;
  purpose: string;
  printed_count: number;
  forwarded_to_rw_at: string | null;
  created_at: string;
  updated_at: string;
}

export interface PengurusDokumenIndexProps {
  requests: Paginated<PengurusDocumentRequestListItem>;
  filters: {
    q: string;
    status: 'perlu_tindakan' | 'semua' | DocumentRequestStatus;
  };
  status_counts: Record<string, number>;
}
```

Query parameter: `q` (cari nama pemohon, nomor surat, keperluan, atau nama jenis surat), `status` (default `perlu_tindakan`: untuk Sekretaris `diajukan`/`disetujui`/`dicetak`, untuk Ketua `diverifikasi`), `page`, `per_page` (default 20, maks. 100).

### 4.2d `Pengurus/Dokumen/Show` — `GET /pengurus/surat/{pengajuan}` (FE-DOK-05)

Hanya dapat diakses oleh Sekretaris dan Ketua RT (W/B ditolak HTTP 403).

```ts
export interface PengurusDocumentApplicantInfo {
  from_snapshot: boolean;
  nama: string;
  nik: MaskedIdentifier;
  no_kk: MaskedIdentifier;
  hubungan: string;
  tempat_lahir: string;
  tanggal_lahir: string;
  jenis_kelamin: string;
  agama: string;
  status_perkawinan: string;
  pekerjaan: string;
  kewarganegaraan: string;
  alamat: string;
  whatsapp_number: string | null;
}

export interface PengurusDokumenShowProps {
  pengajuan: {
    public_id: string;
    household_public_id: string;
    is_own_household: boolean;
    jenis: { public_id: string; code: string; name: string };
    kind: DocumentRequestKind;
    status: DocumentRequestStatus;
    status_note: string | null;
    letter_number: string | null;
    approved_by_label: string | null;
    approved_at: string | null;
    printed_count: number;
    forwarded_to_rw_at: string | null;
    forwarded_note: string | null;
    pemohon: PengurusDocumentApplicantInfo;
    purpose: string;
    fields: { key: string; label: string; value: string | null }[];
    lampiran: DocumentAttachmentItem[];
    created_at: string;
    timeline: TimelineItem[];
    whatsapp_terakhir: LatestWhatsAppSummary | null;
  };
  can: {
    verify: boolean;               // POST /pengurus/surat/{pengajuan}/verifikasi (S, status diajukan)
    request_revision: boolean;     // POST /pengurus/surat/{pengajuan}/perlu-perbaikan (S, status diajukan)
    reject: boolean;               // POST /pengurus/surat/{pengajuan}/tolak (S saat diajukan, K saat diverifikasi)
    approve: boolean;              // POST /pengurus/surat/{pengajuan}/setujui (K, status diverifikasi)
    print: boolean;                // GET /pengurus/surat/{pengajuan}/cetak (S, mulai status disetujui)
    preview: boolean;              // GET /surat/{pengajuan}/pratinjau (S/K, mulai status disetujui)
    mark_ready: boolean;           // POST /pengurus/surat/{pengajuan}/siap-diambil (S, status dicetak)
    mark_picked_up: boolean;       // POST /pengurus/surat/{pengajuan}/diambil (S, status siap_diambil)
    mark_forwarded_to_rw: boolean; // POST /pengurus/surat/{pengajuan}/diteruskan-rw (S, status dicetak/siap_diambil/diambil)
  };
}
```

Aksi pengurus:

| Aksi | Route | Body | Izin & Aturan |
|---|---|---|---|
| Verifikasi | `POST /pengurus/surat/{pengajuan}/verifikasi` | `note?` | Sekretaris, dari `diajukan` → `diverifikasi` |
| Minta perbaikan | `POST /pengurus/surat/{pengajuan}/perlu-perbaikan` | `note` (wajib) | Sekretaris, dari `diajukan` → `perlu_perbaikan` |
| Tolak | `POST /pengurus/surat/{pengajuan}/tolak` | `note` (wajib) | Sekretaris (dari `diajukan`) atau Ketua (dari `diverifikasi`) → `ditolak` |
| Setujui | `POST /pengurus/surat/{pengajuan}/setujui` | `note?` | Ketua, dari `diverifikasi` → `disetujui`, menghasilkan nomor surat (`FOR UPDATE`) dan membekukan `applicant_snapshot` |
| Cetak PDF resmi | `GET /pengurus/surat/{pengajuan}/cetak` | — | Sekretaris, dari `disetujui` → `dicetak` (simpan `template_id`, `printed_count++`, log `cetak`), atau cetak ulang dari `dicetak`/`siap_diambil`/`diambil` (log `cetak_ulang`, status tetap) |
| Tandai siap diambil | `POST /pengurus/surat/{pengajuan}/siap-diambil` | `note?` | Sekretaris, dari `dicetak` → `siap_diambil` |
| Tandai diambil | `POST /pengurus/surat/{pengajuan}/diambil` | `note?` | Sekretaris, dari `siap_diambil` → `diambil` |
| Tandai diteruskan RW/Desa | `POST /pengurus/surat/{pengajuan}/diteruskan-rw` | `note?` | Sekretaris, dari `dicetak`/`siap_diambil`/`diambil`, tidak mengubah status |

### 4.2e `Pengurus/JenisSurat/Index` — `GET /pengurus/jenis-surat` (FE-DOK-06, FE-DOK-08)

Hanya dapat diakses oleh Sekretaris dan Ketua RT (W/B ditolak HTTP 403). Menggabungkan daftar jenis surat dengan pengaturan format nomor surat, identitas kop RT, dan `pickup_instructions` (`app_settings`).

```ts
export type AttachmentPolicy = 'none' | 'optional' | 'required';

export interface DocumentTypeListItem {
  public_id: string;
  code: string;
  name: string;
  description: string | null;
  attachment_policy: AttachmentPolicy;
  is_active: boolean;
  fields_count: number;
  current_template_version: number | null;
  updated_at: string | null; // ISO 8601 Asia/Makassar
  can: {
    update: boolean;         // PUT /pengurus/jenis-surat/{jenis}
    toggle_status: boolean;  // PATCH /pengurus/jenis-surat/{jenis}/status
  };
}

export interface DocumentSettings {
  letter_number_format: string;
  rt_name: string;
  rw_name: string;
  kelurahan_name: string;
  kecamatan_name: string;
  kabupaten_name: string;
  letterhead_address: string;
  pickup_instructions: string;
}

export interface PengurusJenisSuratIndexProps {
  document_types: Paginated<DocumentTypeListItem>;
  filters: {
    q: string;
    status: 'semua' | 'aktif' | 'nonaktif';
  };
  settings: DocumentSettings;
  letter_number_preview: string;
  letter_number_tokens: { token: string; description: string; example: string }[];
  attachment_policies: AttachmentPolicy[];
  can: {
    create: boolean;          // POST /pengurus/jenis-surat
    update_settings: boolean; // PUT /pengurus/jenis-surat/pengaturan
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Tambah jenis surat | `POST /pengurus/jenis-surat` | `code`, `name`, `description?`, `attachment_policy`, `is_active?` | Membuat jenis surat + templat awal versi 1, audit `document_type.created`, redirect ke `/pengurus/jenis-surat/{jenis}` + `flash.success` |
| Aktif/nonaktif jenis surat | `PATCH /pengurus/jenis-surat/{jenis}/status` | `is_active: boolean` | Audit `document_type.status_updated`, redirect kembali + `flash.success` |
| Simpan pengaturan surat & kop RT | `PUT /pengurus/jenis-surat/pengaturan` | `letter_number_format`, `rt_name`, `rw_name`, `kelurahan_name`, `kecamatan_name`, `kabupaten_name`, `letterhead_address`, `pickup_instructions` | Validasi token `{seq}`/`{seq:N}`/`{kode}`/`{bulan_romawi}`/`{tahun}` (tolak token tak dikenal), simpan ke `app_settings`, audit `settings.document_updated`, redirect ke `/pengurus/jenis-surat` + `flash.success` |

Query parameter `GET /pengurus/jenis-surat`: `q`, `status` (`semua` | `aktif` | `nonaktif`), `page`, `per_page` (default 20, maks. 100).

### 4.2f `Pengurus/JenisSurat/Edit` — `GET /pengurus/jenis-surat/{jenis}` (FE-DOK-07)

Hanya dapat diakses oleh Sekretaris dan Ketua RT (W/B ditolak HTTP 403).

```ts
export type DocumentFieldInputType = 'text' | 'textarea' | 'date' | 'number' | 'select';

export interface DocumentTypeFieldItem {
  id: number;
  key: string;             // ^[a-z][a-z0-9_]*$
  label: string;
  input_type: DocumentFieldInputType;
  options: string[] | null;
  is_required: boolean;
  max_length: number | null;
  sort_order: number;
}

export interface DocumentTemplateItem {
  id: number;
  version: number;
  body_html: string;       // sudah disanitasi HTMLPurifier
  field_snapshot?: Array<{
    key: string;
    label: string;
    input_type: DocumentFieldInputType;
    options: string[] | null;
    is_required: boolean;
    max_length: number | null;
    sort_order: number;
  }>;
  created_by_label: string;
  created_at: string;      // ISO 8601 Asia/Makassar
  is_current?: boolean;
}

export interface PengurusJenisSuratEditProps {
  document_type: {
    public_id: string;
    code: string;
    name: string;
    description: string | null;
    attachment_policy: AttachmentPolicy;
    is_active: boolean;
    current_template_version: number | null;
    updated_at: string | null;
  };
  fields: DocumentTypeFieldItem[];
  current_template: DocumentTemplateItem | null;
  template_versions: DocumentTemplateItem[];
  preview_html: string;        // hasil render contoh (HTMLPurifier + escape nilai placeholder)
  preview_letter_number: string;
  letterhead: {
    rt_name: string;
    rw_name: string;
    kelurahan_name: string;
    kecamatan_name: string;
    kabupaten_name: string;
    letterhead_address: string;
  };
  placeholders: {
    group: 'pemohon' | 'kk' | 'pengajuan' | 'meta';
    key: string;
    token: string;             // mis. '{{nama}}', '{{field.nama_usaha}}'
    label: string;
  }[];
  input_types: DocumentFieldInputType[];
  attachment_policies: AttachmentPolicy[];
  upload_rules: UploadRules;   // { max_files: 3, max_kb: 2048, mimes: ['jpg','jpeg','png','pdf'] }
  can: {
    update: boolean;           // PUT /pengurus/jenis-surat/{jenis}
    manage_fields: boolean;    // PUT /pengurus/jenis-surat/{jenis}/field
    save_template: boolean;    // POST /pengurus/jenis-surat/{jenis}/templat
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Ubah info & lampiran | `PUT /pengurus/jenis-surat/{jenis}` | `code`, `name`, `description?`, `attachment_policy`, `is_active` | Audit `document_type.updated`, redirect ke halaman ini + `flash.success` |
| Simpan daftar field tambahan | `PUT /pengurus/jenis-surat/{jenis}/field` | `fields: [{ key, label, input_type, options?, is_required, max_length?, sort_order? }]` | Menolak penghapusan field yang masih direferensikan templat aktif (422), audit `document_type.fields_updated`, redirect ke halaman ini + `flash.success` |
| Simpan versi baru templat | `POST /pengurus/jenis-surat/{jenis}/templat` | `body_html` | Sanitasi HTMLPurifier (allowlist `security.md` §4), tolak placeholder tak dikenal (422), buat baris `document_templates` baru (`version + 1`, immutable, `field_snapshot`), perbarui `current_template_id`, audit `document_template.created`, redirect ke halaman ini + `flash.success` |

### 4.2g `Pengurus/WhatsApp/Index` — `GET /pengurus/whatsapp` (FE-DOK-09)

Hanya dapat diakses oleh Sekretaris dan Ketua RT (W/B ditolak HTTP 403). Menampilkan log antrian, pengiriman, dan kegagalan WhatsApp beserta tombol kirim ulang untuk pesan berstatus `failed`.

```ts
export type WhatsAppMessageStatus = 'queued' | 'sent' | 'failed';

export interface LatestWhatsAppSummary {
  public_id: string;
  to_number: string | null;
  template_key: string;
  status: WhatsAppMessageStatus;
  attempts: number;
  last_error: string | null;
  sent_at: string | null;          // ISO 8601 Asia/Makassar
  created_at: string;              // ISO 8601 Asia/Makassar
  can: {
    resend: boolean;               // POST /pengurus/whatsapp/{pesan}/kirim-ulang (S/K, status failed)
  };
}

export interface WhatsAppMessageRow {
  public_id: string;
  household_public_id: string;
  household_label: string;         // nama kepala keluarga atau alamat KK
  to_number: string | null;
  template_key: string;            // mis. 'dokumen.siap_diambil', 'dokumen.perlu_perbaikan', 'dokumen.ditolak'
  body: string;                    // tanpa NIK/No. KK
  status: WhatsAppMessageStatus;
  attempts: number;
  provider: string;
  provider_message_id: string | null;
  last_error: string | null;       // maks. 500 karakter, tanpa kredensial
  sent_at: string | null;          // ISO 8601 Asia/Makassar
  created_at: string;              // ISO 8601 Asia/Makassar
  resent_from_public_id: string | null;
  related_public_id: string | null;
  related_url: string | null;      // tautan relatif ke detail pengajuan surat pengurus
  can: {
    resend: boolean;               // POST /pengurus/whatsapp/{pesan}/kirim-ulang
  };
}

export interface PengurusWhatsAppIndexProps {
  messages: Paginated<WhatsAppMessageRow>;
  filters: {
    status: 'semua' | WhatsAppMessageStatus;
  };
  status_counts: {
    queued: number;
    sent: number;
    failed: number;
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Kirim ulang | `POST /pengurus/whatsapp/{whatsappMessage}/kirim-ulang` | — | S/K, hanya untuk status `failed` (selain `failed` → 403). Membuat baris baru dengan `resent_from_id`, menjadwalkan job di queue `notifications` (atau gagal langsung jika nomor WA tidak valid). Bila KK tidak punya nomor WA, ditolak validasi `whatsapp_number` "Isi nomor WhatsApp KK terlebih dahulu." tanpa baris baru, mencatat audit `whatsapp.resent`, redirect kembali + `flash.success` / `flash.error` |

### 4.2o `Pengurus/Bansos/Program` — `GET /pengurus/bansos/program` (FE-BNS-01, BE-40)

Akses: hanya **Sekretaris dan Ketua** (`BansosProgramPolicy::viewAny`). Warga dan Bendahara ditolak `403`. Tidak ada penentuan penerima atau skor otomatis (`FR-BNS-05`).

```ts
export type BansosStatus = 'diusulkan' | 'layak' | 'tidak_layak' | 'penerima';

export interface BansosCriterionItem {
  public_id: string;
  label: string;
  sort_order: number;
  is_active: boolean;
}

export interface BansosStatusCounts {
  diusulkan: number;
  layak: number;
  tidak_layak: number;
  penerima: number;
  total: number;
}

export interface BansosProgramRow {
  public_id: string;
  name: string;
  description: string | null;
  is_active: boolean;
  active_criteria_count: number;
  criteria: BansosCriterionItem[];
  status_counts: BansosStatusCounts;
  updated_at: string;              // ISO 8601 Asia/Makassar
  can: {
    update: boolean;               // PUT /pengurus/bansos/program/{program}
    view_eligibility: boolean;     // GET /pengurus/bansos/program/{program}
  };
}

export interface PengurusBansosProgramProps {
  programs: BansosProgramRow[];
  report_url: string;              // /pengurus/bansos/laporan
  can: {
    create: boolean;               // POST /pengurus/bansos/program
    download_report: boolean;      // GET /pengurus/bansos/laporan
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Buat program + kriteria | `POST /pengurus/bansos/program` | `{ name, description?, is_active?, criteria?: [{ label, sort_order?, is_active? }] }` | S/K. Mencatat audit `bansos.program.created`, redirect ke `/pengurus/bansos/program` + `flash.success` |
| Ubah program + kriteria | `PUT /pengurus/bansos/program/{bansosProgram}` | `{ name, description?, is_active, criteria?: [{ public_id?, label, sort_order?, is_active? }] }` | S/K. Kriteria lama yang tidak dikirim dinonaktifkan (bukan dihapus), mencatat audit `bansos.program.updated`, redirect kembali + `flash.success` |
| Unduh laporan PDF | `GET /pengurus/bansos/laporan?program={public_id}&status={status}` | Query opsional `program` (ULID) dan `status` (`diusulkan\|layak\|tidak_layak\|penerima`) | S/K. Mengembalikan `application/pdf` A4 landscape (`Cache-Control: private, no-store`), No. KK selalu dimasking, tanpa skor otomatis |

### 4.2p `Pengurus/Bansos/Kelayakan` — `GET /pengurus/bansos/program/{bansosProgram}` (FE-BNS-02, BE-40)

Akses: hanya **Sekretaris dan Ketua** (`BansosProgramPolicy::view`). Warga dan Bendahara ditolak `403`. Query: `?status=semua|diusulkan|layak|tidak_layak|penerima&q=...&page=1&per_page=20`.

```ts
export interface BansosCriterionCheckItem {
  criterion_public_id: string;
  label: string;
  is_active: boolean;
  is_met: boolean;
}

export interface HouseholdBansosRow {
  public_id: string;
  household_public_id: string;
  head_name: string;
  kk_number_masked: string;        // •••• •••• •••• 1234 (tidak pernah mentah)
  address: string;
  status: BansosStatus;
  note: string | null;
  met_criteria_count: number;      // jumlah kriteria aktif terpenuhi (bukan skor kelayakan)
  total_active_criteria: number;
  criteria_checks: BansosCriterionCheckItem[];
  decided_by_name: string;
  decided_at: string;              // ISO 8601 Asia/Makassar
  can: {
    update: boolean;               // PUT /pengurus/bansos/kk/{household}
  };
}

export interface BansosHouseholdOption {
  public_id: string;
  head_name: string;
  kk_number_masked: string;
  address: string;
  has_record: boolean;
}

export interface PengurusBansosKelayakanProps {
  program: {
    public_id: string;
    name: string;
    description: string | null;
    is_active: boolean;
    criteria: BansosCriterionItem[];
  };
  entries: Paginated<HouseholdBansosRow>;
  household_options: BansosHouseholdOption[];
  filters: {
    status: 'semua' | BansosStatus;
    q: string;
  };
  status_counts: BansosStatusCounts;
  report_url: string;              // /pengurus/bansos/laporan?program=...(&status=...)
  can: {
    manage_eligibility: boolean;   // PUT /pengurus/bansos/kk/{household}
    download_report: boolean;      // GET /pengurus/bansos/laporan
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Catat / ubah kelayakan KK | `PUT /pengurus/bansos/kk/{household}` | `{ program_public_id, status, note?, criteria?: [{ criterion_public_id, is_met }] }` | S/K. Upsert unik `(household_id, program_id)`, memvalidasi kepemilikan kriteria pada program, menetapkan `decided_by` & `decided_at`, mencatat audit `bansos.eligibility.created` / `bansos.eligibility.updated`, redirect kembali + `flash.success` |

### 4.2q `Beranda` — `GET /` (FE-INF-01, BE-41)

Akses: semua akun yang login dan telah melewati ganti sandi awal. Menampilkan pengumuman aktif (disematkan di atas, lalu terbaru), ringkasan pribadi, dan 3 kegiatan mendatang terdekat.

```ts
// resources/js/types/pages/Informasi.ts
export type AnnouncementStatus = 'aktif' | 'terjadwal' | 'kedaluwarsa';

export interface AnnouncementCardItem {
  public_id: string;
  title: string;
  excerpt: string;
  image_url: string | null;          // /files/pengumuman/{public_id}
  is_pinned: boolean;
  published_at: string;              // ISO 8601 Asia/Makassar
  expires_at: string | null;
}

export interface UpcomingEventItem {
  public_id: string;
  title: string;
  location: string;
  starts_at: string;
  ends_at: string;
}

export interface BerandaProps {
  announcements: Paginated<AnnouncementCardItem>;
  upcoming_events: UpcomingEventItem[];
  summary: {
    document_attention_count: number; // pengajuan surat berstatus perlu_perbaikan / siap_diambil milik KK sendiri
    upcoming_events_count: number;
  };
}
```

### 4.2r `Pengumuman/Show` — `GET /pengumuman/{announcement}` (FE-INF-02, BE-41)

Akses: semua akun login untuk pengumuman **aktif**; Sekretaris & Ketua juga dapat melihat pengumuman terjadwal/kedaluwarsa. Untuk warga, pengumuman yang belum terbit atau sudah kedaluwarsa menjawab `404`. `body_html` selalu disanitasi HTMLPurifier di server.

```ts
export interface PengumumanShowProps {
  announcement: {
    public_id: string;
    title: string;
    body_html: string;               // HTML ter-sanitasi (dirender lewat SafeHtml)
    image_url: string | null;        // /files/pengumuman/{public_id}
    is_pinned: boolean;
    status: AnnouncementStatus;
    published_at: string;
    expires_at: string | null;
  };
  can: {
    manage: boolean;
  };
}
```

### 4.2s `Kegiatan/Index` — `GET /kegiatan` (FE-INF-03, BE-41)

Akses: semua akun login. Query: `?month=YYYY-MM&scope=mendatang|selesai|semua&page=1&per_page=15`.

```ts
export interface EventRsvpSummary {
  attending: boolean;
  headcount: number;
}

export interface EventListItem {
  public_id: string;
  title: string;
  location: string;
  starts_at: string;
  ends_at: string;
  has_started: boolean;
  has_ended: boolean;
  my_rsvp: EventRsvpSummary | null;
}

export interface KegiatanIndexProps {
  events: Paginated<EventListItem>;
  calendar_events: UpcomingEventItem[];
  filters: {
    month: string;                   // YYYY-MM
    scope: 'mendatang' | 'selesai' | 'semua';
  };
}
```

### 4.2t `Kegiatan/Show` — `GET /kegiatan/{event}` (FE-INF-03, FE-INF-06, BE-41, BE-52)

Akses: semua akun login.

```ts
export interface EventDocumentationPhotoItem {
  public_id: string;
  url: string;                       // GET /files/dokumentasi/{public_id}
  original_name: string;
  width: number | null;
  height: number | null;
}

export interface EventDocumentationData {
  public_id: string;
  notes: string | null;
  updated_at: string | null;         // ISO 8601 Asia/Makassar
  photos: EventDocumentationPhotoItem[];
}

export interface KegiatanShowProps {
  event: {
    public_id: string;
    title: string;
    description: string | null;
    location: string;
    starts_at: string;
    ends_at: string;
    has_started: boolean;
    has_ended: boolean;
  };
  my_rsvp: {
    attending: boolean;
    headcount: number;
    updated_at: string | null;
  } | null;
  max_headcount: number;             // jumlah anggota aktif KK sendiri
  documentation: EventDocumentationData | null;
  upload_rules: UploadRules;         // { max_files: 10, max_kb: 5120, mimes: ['image/jpeg', 'image/png', 'image/webp'] }
  can: {
    rsvp: boolean;                   // true bila punya KK aktif dan !has_started
    view_recap: boolean;             // true untuk S/K
    manage_documentation: boolean;   // true untuk S/K dan event.has_ended === true
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Simpan / ubah RSVP KK | `PUT /kegiatan/{event}/kehadiran` | `{ attending: boolean, headcount?: number }` | Semua akun ber-KK sebelum `starts_at`. Bila `attending = true`, `headcount` wajib 1..`max_headcount`; bila `false`, dinormalisasi ke `0`. Ditolak (422) jika kegiatan sudah dimulai. Mencatat audit `event_rsvp.created` / `event_rsvp.updated`, redirect ke `/kegiatan/{event}` + `flash.success` |
| Unggah / perbarui dokumentasi kegiatan | `POST /pengurus/kegiatan/{event}/dokumentasi` | `multipart/form-data`: `{ notes?: string\|null, photos?: File[], remove_photo_ids?: string[] }` | Hanya S/K dan hanya setelah kegiatan selesai (`event.has_ended === true`; ditolak 422 jika belum lewat). Total foto tersisa + unggahan baru ≤ 10 (≤ 5 MB/foto, JPG/PNG/WebP, di-resize maks. 1600 px dan strip EXIF). Wajib mengisi catatan atau memiliki minimal 1 foto. Mencatat audit `event_documentation.created` / `event_documentation.updated`, redirect ke `/kegiatan/{event}` + `flash.success` |
| Unduh / tampilkan foto dokumentasi | `GET /files/dokumentasi/{public_id}` | — | Semua akun login (Policy `EventPolicy::view`), tidak terenkripsi tetapi privat (`Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`) |

### 4.2u `KontakDarurat/Index` — `GET /kontak-darurat` (FE-INF-04, BE-41)

Akses: semua akun login. Query: `?category=semua|puskesmas|damkar|polisi|ambulans|lainnya`.

```ts
export type EmergencyContactCategory = 'puskesmas' | 'damkar' | 'polisi' | 'ambulans' | 'lainnya';

export interface EmergencyContactItem {
  public_id: string;
  category: EmergencyContactCategory;
  name: string;
  phone: string;
  phone_href: string | null;         // tel:... tervalidasi
  whatsapp_href: string | null;      // https://wa.me/62... bila nomor seluler Indonesia
  address: string | null;
  sort_order: number;
}

export interface CategoryOption {
  value: EmergencyContactCategory;
  label: string;
}

export interface KontakDaruratIndexProps {
  contacts: EmergencyContactItem[];
  categories: CategoryOption[];
  filters: {
    category: 'semua' | EmergencyContactCategory;
  };
}
```

### 4.2v `Statistik/Index` — `GET /statistik` (FE-WRG-08, BE-41)

Akses: semua akun login. Dihitung langsung dari KK aktif & anggota aktif (`PopulationStatisticsService`). Sel dengan jumlah 1 atau 2 selalu disupresi (`count: null, display: '<3', is_suppressed: true`). Hanya agregat, tanpa daftar nama.

```ts
export interface StatisticCell {
  count: number | null;              // null bila 1 <= nilai < 3
  display: string;                   // "0", "<3", atau angka >= 3
  is_suppressed: boolean;
}

export interface StatisticBucket extends StatisticCell {
  key: string;
  label: string;
}

export interface PopulationStatisticsData {
  generated_at: string;
  suppression_threshold: number;     // 3
  total_households: StatisticCell;
  total_residents: StatisticCell;
  gender: StatisticBucket[];         // L, P
  age_groups: StatisticBucket[];     // 0-5, 6-11, 12-17, 18-25, 26-40, 41-59, 60+
  residency: StatisticBucket[];      // tetap, pendatang
}

export interface StatistikIndexProps {
  statistics: PopulationStatisticsData;
}
```

### 4.2w `Pengurus/Informasi/Pengumuman` — `GET /pengurus/pengumuman` (FE-INF-05, BE-41)

Akses: hanya **Sekretaris dan Ketua** (`AnnouncementPolicy::manage`). Warga dan Bendahara ditolak `403`. Query: `?status=semua|aktif|terjadwal|kedaluwarsa&q=...&page=1&per_page=15`.

```ts
export interface PengurusAnnouncementRow {
  public_id: string;
  title: string;
  body_html: string;
  image_url: string | null;
  is_pinned: boolean;
  status: AnnouncementStatus;
  published_at: string;
  expires_at: string | null;
  created_by_name: string;
  updated_at: string | null;
  can: { update: boolean; delete: boolean };
}

export interface PengurusInformasiPengumumanProps {
  announcements: Paginated<PengurusAnnouncementRow>;
  filters: { status: 'semua' | AnnouncementStatus; q: string };
  upload_rules: UploadRules;         // 1 file, max 2048 KB, image/jpeg|png|webp
  can: { create: boolean };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Buat pengumuman | `POST /pengurus/pengumuman` | `multipart/form-data`: `{ title, body_html, image?, is_pinned?, published_at?, expires_at? }` | S/K. Sanitasi HTMLPurifier, simpan gambar via `PrivateFileStore` (`pengumuman`), audit `announcement.created`, redirect ke `/pengurus/pengumuman` + `flash.success` |
| Ubah pengumuman | `PUT /pengurus/pengumuman/{announcement}` | `{ title, body_html, image?, remove_image?, is_pinned?, published_at?, expires_at? }` (atau `POST` dengan `_method=PUT` untuk unggah file) | S/K. Audit `announcement.updated`, hapus gambar lama setelah commit bila diganti/dihapus, redirect kembali + `flash.success` |
| Hapus pengumuman | `DELETE /pengurus/pengumuman/{announcement}` | — | S/K. Audit `announcement.deleted`, hapus file gambar setelah commit, redirect kembali + `flash.success` |

### 4.2x `Pengurus/Informasi/Kegiatan` & `Pengurus/Informasi/KegiatanKehadiran` (FE-INF-05, BE-41)

Akses: hanya **Sekretaris dan Ketua** (`EventPolicy::manage` / `viewRecap`). Warga dan Bendahara ditolak `403`.
- Daftar kegiatan: `GET /pengurus/kegiatan?scope=semua|mendatang|selesai&page=1&per_page=15` (`Pengurus/Informasi/Kegiatan`)
- Rekap kehadiran: `GET /pengurus/kegiatan/{event}/kehadiran` (`Pengurus/Informasi/KegiatanKehadiran`)

```ts
export interface PengurusEventRow {
  public_id: string;
  title: string;
  description: string | null;
  location: string;
  starts_at: string;
  ends_at: string;
  has_started: boolean;
  has_ended: boolean;
  attending_households_count: number;
  not_attending_households_count: number;
  total_headcount: number;
  can: { update: boolean; delete: boolean; view_recap: boolean };
}

export interface PengurusInformasiKegiatanProps {
  events: Paginated<PengurusEventRow>;
  filters: { scope: 'semua' | 'mendatang' | 'selesai' };
  can: { create: boolean };
}

export interface EventRsvpRecapRow {
  household_public_id: string;
  head_name: string;
  address: string;
  attending: boolean;
  headcount: number;
  updated_at: string | null;
}

export interface PengurusInformasiKegiatanKehadiranProps {
  event: {
    public_id: string;
    title: string;
    location: string;
    starts_at: string;
    ends_at: string;
    has_started: boolean;
    has_ended: boolean;
  };
  summary: {
    attending_households: number;
    not_attending_households: number;
    total_headcount: number;
    total_responses: number;
  };
  rsvps: EventRsvpRecapRow[];
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Buat kegiatan | `POST /pengurus/kegiatan` | `{ title, description?, location, starts_at, ends_at }` | S/K. Validasi `ends_at > starts_at`, audit `event.created`, redirect ke `/pengurus/kegiatan` + `flash.success` |
| Ubah kegiatan | `PUT /pengurus/kegiatan/{event}` | `{ title, description?, location, starts_at, ends_at }` | S/K. Audit `event.updated`, redirect kembali + `flash.success` |
| Hapus kegiatan | `DELETE /pengurus/kegiatan/{event}` | — | S/K. Audit `event.deleted`, redirect kembali + `flash.success` |

### 4.2y `Pengurus/Informasi/KontakDarurat` — `GET /pengurus/kontak-darurat` (FE-INF-05, BE-41)

Akses: hanya **Sekretaris dan Ketua** (`EmergencyContactPolicy::manage`). Warga dan Bendahara ditolak `403`. Query: `?category=semua|puskesmas|damkar|polisi|ambulans|lainnya`.

```ts
export interface PengurusEmergencyContactRow extends EmergencyContactItem {
  can: { update: boolean; delete: boolean };
}

export interface PengurusInformasiKontakDaruratProps {
  contacts: PengurusEmergencyContactRow[];
  categories: CategoryOption[];
  filters: { category: 'semua' | EmergencyContactCategory };
  can: { create: boolean };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Buat kontak | `POST /pengurus/kontak-darurat` | `{ category, name, phone, address?, sort_order? }` | S/K. Audit `emergency_contact.created`, redirect ke `/pengurus/kontak-darurat` + `flash.success` |
| Ubah kontak | `PUT /pengurus/kontak-darurat/{emergencyContact}` | `{ category, name, phone, address?, sort_order? }` | S/K. Audit `emergency_contact.updated`, redirect kembali + `flash.success` |
| Hapus kontak | `DELETE /pengurus/kontak-darurat/{emergencyContact}` | — | S/K. Audit `emergency_contact.deleted`, redirect kembali + `flash.success` |

### 4.2z `Pengurus/Iuran/Jenis` — `GET /pengurus/iuran/jenis` (FE-IUR-04, BE-30)

Akses: hanya **Bendahara dan Ketua** (`DuesTypePolicy::viewAny`). Warga dan Sekretaris ditolak `403`. Bendahara mengelola jenis iuran dan draf tarif; Ketua menyetujui atau menolak draf tarif. Badge `counts.tarif_menunggu` dikirim di shared props untuk Ketua.

```ts
// resources/js/types/pages/Keuangan.ts
export type DuesRateStatus = 'draf' | 'disetujui' | 'ditolak';

export interface DuesRateItem {
  public_id: string;
  amount: number;                  // integer rupiah (> 0)
  effective_from: string;          // 'YYYY-MM'
  status: DuesRateStatus;
  proposed_by_name: string;
  approved_by_name: string | null;
  approved_at: string | null;      // ISO 8601 Asia/Makassar
  decision_note: string | null;
  created_at: string | null;       // ISO 8601 Asia/Makassar
  can: {
    update: boolean;               // true hanya untuk Bendahara pada status 'draf'
    delete: boolean;               // true hanya untuk Bendahara pada status 'draf'
    approve: boolean;              // true hanya untuk Ketua pada status 'draf'
    reject: boolean;               // true hanya untuk Ketua pada status 'draf'
  };
}

export interface DuesTypeCurrentRate {
  public_id: string;
  amount: number;
  effective_from: string;          // 'YYYY-MM'
}

export interface DuesTypeRow {
  public_id: string;
  name: string;
  description: string | null;
  is_active: boolean;
  current_rate: DuesTypeCurrentRate | null; // tarif disetujui terakhir dengan effective_from <= current_month
  pending_rates_count: number;
  rates: DuesRateItem[];
  can: {
    update: boolean;               // PUT /pengurus/iuran/jenis/{duesType}
  };
}

export interface PengurusIuranJenisProps {
  dues_types: DuesTypeRow[];
  current_month: string;           // 'YYYY-MM' (Asia/Makassar)
  pending_rates_total: number;
  can: {
    create_type: boolean;          // POST /pengurus/iuran/jenis
    propose_rate: boolean;         // POST /pengurus/iuran/tarif
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Tambah jenis iuran | `POST /pengurus/iuran/jenis` | `{ name, description?, is_active? }` | Khusus Bendahara (`403` untuk peran lain). Nama unik. Audit `dues_type.created`, redirect ke `/pengurus/iuran/jenis` + `flash.success` |
| Ubah jenis iuran | `PUT /pengurus/iuran/jenis/{duesType}` | `{ name, description?, is_active? }` | Khusus Bendahara. Tidak ada hard-delete; nonaktifkan lewat `is_active: false`. Audit `dues_type.updated`, redirect ke `/pengurus/iuran/jenis` + `flash.success` |
| Ajukan draf tarif | `POST /pengurus/iuran/tarif` | `{ dues_type_public_id, amount, effective_from }` | Khusus Bendahara. `amount` integer `>= 1`, `effective_from` format `YYYY-MM` (disimpan tanggal 1). Status awal `draf`, audit `dues_rate.proposed`, kirim notifikasi in-app `DuesRatePending` ke Ketua setelah commit, redirect + `flash.success` |
| Ubah draf tarif | `PUT /pengurus/iuran/tarif/{duesRate}` | `{ amount, effective_from }` | Khusus Bendahara. Hanya status `draf` (tarif `disetujui`/`ditolak` ditolak `422` pada `status`). Audit `dues_rate.updated`, redirect + `flash.success` |
| Hapus draf tarif | `DELETE /pengurus/iuran/tarif/{duesRate}` | — | Khusus Bendahara. Hanya status `draf` (tarif `disetujui`/`ditolak` ditolak `422` pada `status`). Audit `dues_rate.deleted`, redirect + `flash.success` |
| Setujui tarif | `POST /pengurus/iuran/tarif/{duesRate}/setujui` | `{ decision_note? }` | Khusus Ketua (`403` untuk peran lain). Hanya status `draf`. Ditolak `422` pada `effective_from` bila sudah ada tarif `disetujui` dengan bulan berlaku sama pada jenis iuran yang sama (dijaga juga oleh partial unique index). Audit `dues_rate.approved`, redirect + `flash.success` |
| Tolak tarif | `POST /pengurus/iuran/tarif/{duesRate}/tolak` | `{ decision_note }` | Khusus Ketua. Hanya status `draf`, `decision_note` wajib. Audit `dues_rate.rejected`, redirect + `flash.success` |

### 4.2za `Pengurus/Iuran/Pembayaran` — `GET /pengurus/iuran/pembayaran` (FE-IUR-02, BE-31)

Akses: hanya **Bendahara dan Ketua** (`DuesPaymentPolicy::viewAny`). Warga dan Sekretaris ditolak `403`. Bendahara dapat mencatat pembayaran/keringanan dan membatalkan (void); Ketua hanya melihat riwayat (`can.record = false`, `payment.can.void = false`). Query: `?household=<public_id>&dues_type=<public_id>&month=YYYY-MM&status=semua|aktif|dibatalkan`.

```ts
// resources/js/types/pages/Keuangan.ts
export type DuesPaymentMethod = 'tunai' | 'transfer';
export type DuesPaymentKind = 'bayar' | 'keringanan';
export type DuesPaymentStatus = 'aktif' | 'dibatalkan';

export interface DuesHouseholdOption {
  public_id: string;
  head_name: string;
  address: string;
  billing_start_month: string;     // 'YYYY-MM'
}

export interface DuesTypeOption {
  public_id: string;
  name: string;
  is_active: boolean;
}

export interface PaymentMonthCell {
  period_month: string;            // 'YYYY-MM'
  status: 'belum' | 'lunas' | 'keringanan';
  rate_amount: number | null;      // snapshot tarif berlaku dari server; null jika belum ada tarif disetujui
  selectable: boolean;             // true hanya bila status === 'belum' && rate_amount !== null
}

export interface DuesPaymentRow {
  public_id: string;
  batch_public_id: string;
  household_public_id: string;
  household_head_name: string;
  household_address: string;
  dues_type_public_id: string;
  dues_type_name: string;
  period_month: string;            // 'YYYY-MM'
  paid_on: string;                 // 'YYYY-MM-DD'
  method: DuesPaymentMethod;
  kind: DuesPaymentKind;
  amount: number;                  // 0 untuk keringanan, snapshot tarif untuk bayar
  note: string | null;
  status: DuesPaymentStatus;
  recorded_by_name: string;
  is_self_household: boolean;      // penanda bila Bendahara mencatat untuk KK sendiri
  voided_by_name: string | null;
  voided_at: string | null;        // ISO 8601 Asia/Makassar
  void_reason: string | null;
  replaces_payment_public_id: string | null;
  created_at: string | null;       // ISO 8601 Asia/Makassar
  can: {
    void: boolean;                 // true hanya untuk Bendahara pada status 'aktif'
  };
}

export interface PengurusIuranPembayaranProps {
  payments: Paginated<DuesPaymentRow>;
  households: DuesHouseholdOption[];
  dues_types: DuesTypeOption[];
  month_grid: PaymentMonthCell[];  // terisi bila filter household & dues_type dipilih
  today: string;                   // 'YYYY-MM-DD' (Asia/Makassar)
  current_month: string;           // 'YYYY-MM' (Asia/Makassar)
  filters: {
    household: string;
    dues_type: string;
    month: string;
    status: 'semua' | DuesPaymentStatus;
  };
  can: {
    record: boolean;               // POST /pengurus/iuran/pembayaran
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Catat pembayaran / keringanan | `POST /pengurus/iuran/pembayaran` | `{ household_public_id, paid_on, method, kind, note?, items: [{ dues_type_public_id, period_month }] }` | Khusus Bendahara (`403` untuk peran lain). Satu transaksi membuat `dues_payment_batches`, satu baris `dues_payments` per `(jenis, bulan)` dengan snapshot tarif berlaku (atau `amount = 0` + `note` wajib untuk `keringanan`), dan satu `cash_entries` (`source = iuran`) per jenis dalam batch (tanpa entri kas untuk `keringanan`). Menolak pembayaran ganda (menyebut bulan, seluruh transaksi batal), KK nonaktif, bulan `< billing_start_month`, bulan tanpa tarif disetujui, atau `paid_on` pada bulan terkunci (`errors.paid_on`). Audit `dues_payment.recorded` / `dues_payment.relief_recorded` (menandai `is_self_household`). |
| Batalkan (void) pembayaran | `POST /pengurus/iuran/pembayaran/{duesPayment}/batal` | `{ void_reason, replacement?: { paid_on, method, kind, note?, dues_type_public_id?, period_month? } }` | Khusus Bendahara. Hanya status `aktif` (`422` bila sudah dibatalkan). Mengubah status ke `dibatalkan` tanpa menghapus entri asli; bila `kind = bayar`, otomatis membuat `cash_entries` `source = pembalik`, arah `keluar`, nominal sama, bertanggal hari ini (`Asia/Makassar`). Bila `replacement` diisi, langsung mencatat entri pengganti dalam transaksi sama dengan `replaces_payment_id` menunjuk ke entri yang di-void. Audit `dues_payment.voided`. |

### 4.2zb `Iuran/Index` — `GET /iuran` (FE-IUR-01, BE-32)

Akses: semua akun login yang sudah melewati ganti sandi. Hanya menampilkan status iuran dan tunggakan untuk **KK milik akun yang sedang login** (tanpa data KK lain). Query: `?year=YYYY`.

```ts
// resources/js/types/pages/Keuangan.ts
export type ResidentDuesMonthStatus = 'belum' | 'lunas' | 'keringanan' | 'tidak_ditagih';

export interface ResidentDuesMonthItem {
  period_month: string;            // 'YYYY-MM'
  status: ResidentDuesMonthStatus; // 'tidak_ditagih' untuk bulan sebelum billing_start_month atau bulan tanpa tarif disetujui
  amount: number | null;           // snapshot bayar/0 keringanan/tarif berlaku bulan tsb
  paid_on: string | null;          // 'YYYY-MM-DD' bila lunas/keringanan
}

export interface ResidentDuesTypeCard {
  public_id: string;
  name: string;
  description: string | null;
  current_rate_amount: number | null;
  arrears_months_count: number;
  arrears_amount: number;
  months: ResidentDuesMonthItem[]; // selalu 12 bulan untuk tahun terpilih
}

export interface IuranIndexProps {
  household: {
    public_id: string;
    head_name: string;
    address: string;
    billing_start_month: string;   // 'YYYY-MM'
  } | null;
  year: number;
  available_years: number[];
  current_month: string;           // 'YYYY-MM' (Asia/Makassar)
  summary: {
    total_arrears_months: number;  // jumlah tagihan (bulan × jenis iuran); UI menyebutnya "tagihan"
    total_arrears_amount: number;
    is_up_to_date: boolean;
  };
  dues_types: ResidentDuesTypeCard[];
}
```

### 4.2zc `Pengurus/Iuran/Tunggakan` — `GET /pengurus/iuran/tunggakan` (FE-IUR-03, FE-IUR-05, BE-32)

Akses: hanya **Bendahara dan Ketua** (`DuesPaymentPolicy::viewAny`). Warga dan Sekretaris ditolak `403`. Seluruh angka tunggakan dihitung di server oleh `ArrearsCalculator` memakai `generate_series` dan tarif yang berlaku pada masing-masing bulan. Query: `?dues_type=<public_id>&status=semua|menunggak|lunas&q=<nama/alamat>`.

```ts
// resources/js/types/pages/Keuangan.ts
export interface ArrearsByTypeItem {
  dues_type_public_id: string;
  dues_type_name: string;
  unpaid_months: string[];         // daftar 'YYYY-MM'
  unpaid_count: number;
  arrears_amount: number;
}

export interface HouseholdArrearsRow {
  household_public_id: string;
  head_name: string;
  address: string;
  billing_start_month: string;     // 'YYYY-MM'
  total_arrears_months: number;    // jumlah tagihan (bulan × jenis iuran); UI menyebutnya "tagihan"
  total_arrears_amount: number;
  has_self_recorded_payment: boolean;
  by_type: ArrearsByTypeItem[];
  can: {
    record_payment: boolean;       // tautan ke /pengurus/iuran/pembayaran?household=...
    update_billing_start: boolean; // PUT /pengurus/kk/{household}/mulai-tagihan (khusus Bendahara)
    view_household: boolean;       // tautan ke Pengurus/Kk/Show (HouseholdPolicy::viewDetail: Sekretaris/Ketua)
  };
}

export interface PengurusIuranTunggakanProps {
  summary: {
    total_households: number;
    households_with_arrears: number;
    households_up_to_date: number;
    total_arrears_amount: number;
    total_arrears_months: number;  // jumlah tagihan (bulan × jenis iuran) semua KK
    as_of_month: string;           // 'YYYY-MM' (Asia/Makassar)
  };
  rows: Paginated<HouseholdArrearsRow>;
  dues_types: DuesTypeOption[];
  filters: {
    dues_type: string;
    status: 'semua' | 'menunggak' | 'lunas';
    q: string;
  };
  can: {
    record_payment: boolean;
  };
}
```

Aksi terkait: `PUT /pengurus/kk/{household}/mulai-tagihan` (khusus Bendahara) dengan body `{ billing_start_month: 'YYYY-MM' }` untuk memundurkan atau menyesuaikan awal penagihan KK (juga tersedia pada `Pengurus/Kk/Show` bila `can.update_billing_start === true`).

### 4.2zd `Pengurus/Kas/Index` — `GET /pengurus/kas` (FE-KAS-01, BE-33)

Akses: **Sekretaris, Bendahara, dan Ketua** (`CashEntryPolicy::viewAny`). Warga ditolak `403`. Hanya Bendahara yang dapat mencatat entri kas manual/pembalik (`can.create = true`). Query: `?month=YYYY-MM&post=semua|umum|<dues_type_public_id>&direction=semua|masuk|keluar&category=<category_public_id>`.

```ts
// resources/js/types/pages/Keuangan.ts
export type CashDirection = 'masuk' | 'keluar';
export type CashEntrySource = 'iuran' | 'manual' | 'pembalik';

export interface PengurusKasIndexProps {
  balances: {
    total_balance: number;         // saldo total otomatis dari seluruh cash_entries
    by_post: { dues_type_public_id: string | null; name: string; balance: number }[];
  };
  month_summary: {
    month: string;                 // 'YYYY-MM'
    opening_balance: number;
    closing_balance: number;
    is_locked: boolean;            // true jika cash_reports bulan tsb berstatus diajukan/terbit
  };
  entries: Paginated<CashEntryRow>; // setiap baris membawa running_balance & receipt_url (/files/nota/{publicId})
  categories: { public_id: string; name: string; direction: CashDirection }[];
  posts: { public_id: string | null; name: string }[];
  upload_rules: UploadRules;       // max_files: 1, max_kb: 2048, mimes: JPG/PNG/PDF
  today: string;                   // 'YYYY-MM-DD' (Asia/Makassar)
  filters: { month: string; post: string; direction: 'semua' | CashDirection; category: string };
  can: { create: boolean };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Catat entri kas manual / pembalik | `POST /pengurus/kas` | Manual: `{ entry_date, direction, amount, dues_type_public_id?, category_public_id, description, receipt? }` (multipart). Pembalik: `{ entry_date, reverses_entry_public_id, description, receipt? }`. | Khusus Bendahara (`403` untuk peran lain). Nota disimpan terenkripsi di disk privat (`PrivateFileStore`, `/files/nota/{publicId}` hanya untuk S/B/K). Ditolak `422` (`errors.entry_date`) bila bulan `entry_date` sudah terkunci (dijaga trigger DB). Audit `cash_entry.recorded` / `cash_entry.reversed`. |

### 4.2ze `Pengurus/LaporanKas/Index` — `GET /pengurus/laporan-kas` (FE-KAS-02, BE-33)

Akses: **Bendahara dan Ketua** (`CashReportPolicy::viewAnyPengurus`). Warga dan Sekretaris ditolak `403`. Badge `counts.laporan_kas_menunggu` dikirim di shared props untuk Ketua.

```ts
// resources/js/types/pages/Keuangan.ts
export interface PengurusLaporanKasIndexProps {
  reports: PengurusCashReportRow[];
  next_submittable: {
    period_month: string;          // 'YYYY-MM' bulan berikutnya yang memenuhi urutan
    snapshot: CashReportSnapshot;  // pratinjau angka sebelum diajukan
    can_submit: boolean;
  } | null;
  current_month: string;           // 'YYYY-MM'
  can: { submit: boolean };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Ajukan / ajukan ulang laporan | `POST /pengurus/laporan-kas/{bulan}/ajukan` | — | Khusus Bendahara. Hanya bulan yang sudah lewat; bulan `X` mewajibkan bulan `X-1` sudah `terbit` (kecuali laporan pertama sistem). Mengunci bulan `X`, menghitung `snapshot`, audit `cash_report.submitted`, kirim notifikasi `CashReportPending` ke Ketua setelah commit. |
| Setujui & terbitkan laporan | `POST /pengurus/laporan-kas/{bulan}/setujui` | — | Khusus Ketua. Hanya status `diajukan`. Menghitung ulang `snapshot`, ubah ke `terbit`, audit `cash_report.approved`, dispatch job `SendCashReportPublishedNotifications` (queue `notifications`) untuk kirim `CashReportPublished` ke semua akun aktif. |
| Tolak laporan | `POST /pengurus/laporan-kas/{bulan}/tolak` | `{ rejection_note }` | Khusus Ketua. Hanya status `diajukan`, `rejection_note` wajib. Mengubah status ke `ditolak` (membuka kunci bulan), audit `cash_report.rejected`. |

### 4.2zf `LaporanKas/Index` & `LaporanKas/Show` — `GET /laporan-kas`, `GET /laporan-kas/{bulan}` (FE-KAS-03, BE-33)

Akses: semua akun login yang sudah melewati ganti sandi. Hanya menampilkan laporan berstatus `terbit` (laporan `diajukan`/`ditolak`/tidak ada mengembalikan `404` pada `/laporan-kas/{bulan}`). Tanpa identitas per KK.

```ts
// resources/js/types/pages/Keuangan.ts
export interface LaporanKasIndexProps {
  reports: Paginated<ResidentCashReportListItem>;
}

export interface LaporanKasShowProps {
  report: {
    public_id: string;
    period_month: string;          // 'YYYY-MM'
    published_at: string | null;   // ISO 8601 Asia/Makassar
    snapshot: CashReportSnapshot;  // opening/closing balance, by_post, by_category, dues_compliance
  };
}
```

### 4.2zg `Pengaduan/Index` & `Pengaduan/Show` — `GET /pengaduan`, `GET /pengaduan/{aduan}` (FE-ADU-01, BE-50)

Akses: semua akun login yang sudah melewati ganti sandi. Tab `saya` menampilkan pengaduan milik KK sendiri; tab `publik` menampilkan pengaduan yang ditandai publik (`is_public = true`). **Tampilan warga/publik tidak pernah memuat identitas pelapor** (nama, username, KK, atau alamat pelapor tidak ada di props); `actor_label` pada riwayat tanggapan hanya menampilkan label peran (`Ketua RT`, `Sekretaris`, `Pengurus`). Akses `/pengaduan/{aduan}` atau `/files/pengaduan/{publicId}` milik KK lain yang tidak publik menjawab `404`.

```ts
// resources/js/types/pages/Pengaduan.ts
export interface PengaduanIndexProps {
  complaints: Paginated<ResidentComplaintListItem>; // tanpa identitas pelapor
  categories: ComplaintCategory[];                  // kebersihan, keamanan, infrastruktur, sosial, lainnya
  statuses: ComplaintStatus[];                      // diterima, diproses, selesai, ditolak
  upload_rules: UploadRules;                        // max_files: 3, max_kb: 5120, mimes: JPG/PNG/WebP
  filters: {
    tab: 'saya' | 'publik';
    status: 'semua' | ComplaintStatus;
    category: 'semua' | ComplaintCategory;
  };
  can: { create: boolean };                         // true jika akun terhubung KK
}

export interface PengaduanShowProps {
  complaint: {
    public_id: string;
    category: ComplaintCategory;
    title: string;
    description: string;
    location: string;
    status: ComplaintStatus;
    is_public: boolean;
    is_mine: boolean;
    created_at: string | null;
    updated_at: string | null;
    photos: ComplaintPhotoItem[];                   // url: /files/pengaduan/{publicId}
    updates: ResidentComplaintUpdateItem[];         // actor_label peran, response, photo penyelesaian opsional
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Kirim pengaduan | `POST /pengaduan` | `{ category, title, description, location, photos?: File[] }` (multipart, maks 3 foto ≤ 5 MB, resize maks 1600 px & strip EXIF) | Wajib terhubung KK (`403` bila tidak, tidak ada pengaduan anonim). Status awal `diterima`, `is_public = false`, audit `complaint.created`, redirect ke `/pengaduan/{aduan}`. |

### 4.2zh `Pengurus/Pengaduan/Index` — `GET /pengurus/pengaduan` (FE-ADU-02, BE-50)

Akses: **Sekretaris dan Ketua** (`ComplaintPolicy::viewAnyPengurus`). Warga dan Bendahara ditolak `403`. Menu `'pengaduan.antrian'` muncul di `nav.items` untuk Sekretaris dan Ketua.

```ts
// resources/js/types/pages/Pengaduan.ts
export interface PengurusPengaduanIndexProps {
  complaints: Paginated<PengurusComplaintRow>; // memuat reporter { display_name, household_public_id, household_address }, photos, updates, allowed_next_statuses, can { update_status, toggle_public }
  categories: ComplaintCategory[];
  statuses: ComplaintStatus[];
  upload_rules: UploadRules;                   // max_files: 1, max_kb: 5120, mimes: JPG/PNG/WebP (foto penyelesaian)
  filters: {
    status: 'semua' | ComplaintStatus;
    category: 'semua' | ComplaintCategory;
    visibility: 'semua' | 'publik' | 'privat';
  };
}
```

Aksi:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Ubah status & tanggapi | `POST /pengurus/pengaduan/{aduan}/status` | `{ status, response, photo? }` (multipart) | Khusus S/K. Transisi sah: `diterima → diproses|ditolak`, `diproses → selesai|ditolak`. `response` wajib; foto penyelesaian opsional (≤ 5 MB, resize 1600 px). Audit `complaint.status_updated`, kirim notifikasi in-app `ComplaintUpdated` ke pelapor setelah commit (tanpa WA). |
| Tandai publik / privat | `POST /pengurus/pengaduan/{aduan}/publik` | `{ is_public: boolean }` | Khusus S/K. Mengubah `is_public` kapan saja, audit `complaint.visibility_updated`. |

### 4.2zi `Inventaris/Index` & `Inventaris/Show` — `GET /inventaris`, `GET /inventaris/{barang}` (FE-INV-01, BE-51)

Akses: semua akun login yang sudah melewati ganti sandi. Katalog menampilkan barang aktif beserta ketersediaan unit berdasarkan rentang tanggal filter (`start_date`, `end_date`, default hari ini zona `Asia/Makassar`). Jadwal terpakai pada `Inventaris/Show` hanya menampilkan rentang tanggal, jumlah unit, dan status (`disetujui`/`dipinjam`) **tanpa identitas peminjam**. Akses `/inventaris/{barang}` untuk barang nonaktif oleh warga/Bendahara menjawab `404`. Aksi batal peminjaman lintas KK menjawab `404`.

```ts
// resources/js/types/pages/Inventaris.ts
export interface InventarisIndexProps {
  items: Paginated<ResidentInventoryItem>;        // hanya barang aktif; memuat booked_units & available_units
  my_loans: Paginated<ResidentInventoryLoanItem>; // hanya milik KK sendiri; memuat can.cancel
  conditions: InventoryCondition[];               // baik, rusak_ringan, rusak_berat
  statuses: InventoryLoanStatus[];                // diajukan, disetujui, ditolak, dibatalkan, dipinjam, dikembalikan
  filters: {
    tab: 'katalog' | 'peminjaman';
    q: string;
    start_date: string;                           // YYYY-MM-DD
    end_date: string;                             // YYYY-MM-DD
  };
  can: { borrow: boolean };                       // true jika akun terhubung KK
}

export interface InventarisShowProps {
  item: ResidentInventoryItem;
  filters: {
    start_date: string;
    end_date: string;
  };
  booked_schedules: InventoryScheduleItem[];      // start_date, end_date, quantity, status (tanpa identitas peminjam)
  can: { borrow: boolean };
}
```

Aksi warga:

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Ajukan peminjaman | `POST /peminjaman` | `{ item_public_id, quantity, start_date, end_date, purpose }` | Wajib terhubung KK (`403` bila tidak). Cek stok dengan `FOR UPDATE` pada `inventory_items`; ditolak `422` bila `booked + quantity > total_units` atau barang nonaktif. Status awal `diajukan`, audit `inventory_loan.requested`, redirect ke `/inventaris?tab=peminjaman`. |
| Batalkan peminjaman sendiri | `POST /peminjaman/{pinjam}/batal` | — | Hanya milik KK sendiri (KK lain → `404`). Diizinkan selama status `diajukan` atau `disetujui` (status lain → `422`). Audit `inventory_loan.cancelled`. |

### 4.2zj `Pengurus/Inventaris/Index` — `GET /pengurus/inventaris` (FE-INV-02, BE-51)

Akses: **Sekretaris dan Ketua** (`InventoryItemPolicy::manage`). Warga dan Bendahara ditolak `403`. Menu `'inventaris.kelola'` muncul di `nav.items` dan badge `counts.peminjaman_menunggu` muncul di shared props untuk Sekretaris dan Ketua.

```ts
// resources/js/types/pages/Inventaris.ts
export interface PengurusInventarisIndexProps {
  items: Paginated<PengurusInventoryItemRow>; // memuat active_loans_count, is_active, can.update
  loans: Paginated<PengurusInventoryLoanRow>; // memuat borrower { household_public_id, head_name, address }, can { approve, reject, cancel, mark_borrowed, mark_returned }
  conditions: InventoryCondition[];
  statuses: InventoryLoanStatus[];
  filters: {
    tab: 'peminjaman' | 'barang';
    status: 'semua' | InventoryLoanStatus;
    q: string;
  };
  can: { create_item: boolean };
}
```

Aksi pengurus (khusus S/K):

| Aksi | Route | Body | Hasil |
|---|---|---|---|
| Tambah barang | `POST /pengurus/inventaris` | `{ name, description?, total_units, condition, is_active? }` | Audit `inventory_item.created`, redirect ke `/pengurus/inventaris?tab=barang`. |
| Ubah barang | `PUT /pengurus/inventaris/{barang}` | `{ name, description?, total_units, condition, is_active }` | Audit `inventory_item.updated`, redirect ke `/pengurus/inventaris?tab=barang`. |
| Setujui peminjaman | `POST /pengurus/peminjaman/{pinjam}/setujui` | `{ decision_note? }` | Hanya status `diajukan`. Mengunci `inventory_items` (`FOR UPDATE`) dan mengecek ulang stok beririsan; ditolak `422` bila bentrok. Audit `inventory_loan.approved`, notifikasi in-app `LoanDecided` setelah commit (tanpa WA). |
| Tolak peminjaman | `POST /pengurus/peminjaman/{pinjam}/tolak` | `{ decision_note }` | Hanya status `diajukan`, `decision_note` wajib. Audit `inventory_loan.rejected`, notifikasi in-app `LoanDecided`. |
| Batalkan peminjaman disetujui | `POST /pengurus/peminjaman/{pinjam}/batal` | `{ decision_note? }` | Hanya status `disetujui`. Audit `inventory_loan.cancelled`, notifikasi in-app `LoanDecided`. |
| Tandai dipinjam | `POST /pengurus/peminjaman/{pinjam}/dipinjam` | — | Hanya status `disetujui`. Mengisi `borrowed_at`, audit `inventory_loan.borrowed`. |
| Tandai dikembalikan | `POST /pengurus/peminjaman/{pinjam}/dikembalikan` | `{ return_condition, return_note?, update_item_condition? }` | Hanya status `dipinjam`. Mengisi `returned_at`, `return_condition`, `return_note`. Jika `update_item_condition: true`, memperbarui `inventory_items.condition` dalam transaksi yang sama. Audit `inventory_loan.returned`. |


### 4.2zk `Pengurus/Dashboard` — `GET /pengurus/dashboard` (FE-DSB-01, BE-53)

Akses: **khusus Ketua RT** (`Gate::authorize('view-dashboard')` dan middleware `can:view-dashboard`). Warga, Sekretaris, Bendahara, maupun Sekretaris+Bendahara ditolak `403`. Menu `'dashboard'` muncul di `nav.items` hanya untuk Ketua. Seluruh angka dihitung oleh service modul asal (`DocumentRequestSummaryService`, `CashBalanceService`, `ArrearsCalculator`, `PopulationStatisticsService`) tanpa logika hitung ganda.

```ts
// resources/js/types/pages/Dashboard.ts
export interface PengurusDashboardProps {
  pending_approvals: {
    documents: number;    // jumlah surat berstatus 'diverifikasi'
    dues_rates: number;   // jumlah tarif iuran berstatus 'draf'
    cash_reports: number; // jumlah laporan kas berstatus 'diajukan'
    total: number;
  };
  documents: {
    status_counts: Record<string, number>; // identik dengan status_counts di Pengurus/Dokumen/Index
  };
  finance: {
    current_month: string; // YYYY-MM (Asia/Makassar)
    cash_balance: number;  // rupiah (bigint), identik dengan balances.total_balance di Pengurus/Kas/Index
    cash_by_post: CashPostBalance[];
    dues_compliance: {
      eligible_households: number;
      paid_households: number;
      paid_percentage: number; // % KK lunas bulan berjalan (FR-DSB-02)
    };
    arrears: {
      total_amount: number;            // rupiah, identik dengan summary.total_arrears_amount di Pengurus/Iuran/Tunggakan
      total_months: number;            // identik dengan summary.total_arrears_months
      households_with_arrears: number; // identik dengan summary.households_with_arrears
      as_of_month: string;             // YYYY-MM
    };
  };
  statistics: PopulationStatisticsData; // identik dengan statistics di Statistik/Index (termasuk supresi <3)
}
```

### 4.3 `Error` — semua route (FE-ERR-01)

Props: `{ status: 403 | 404 | 500 | 503 }`. Hanya dirender saat `APP_DEBUG=false`; saat debug, Laravel menampilkan halaman error bawaan. Status 419 (halaman kedaluwarsa) tidak memakai halaman ini, tetapi redirect kembali dengan `flash.toast = { type: 'error', message }`. Permintaan JSON tidak terpengaruh. Dijaga oleh `tests/Feature/ErrorPageTest.php`.

## 5. Daftar kontrak

Status: `belum` (belum ditulis), `draf` (ditulis, belum ada kode), `final` (kode dan test `assertInertia` sudah ada). Kontrak ditulis oleh tiket BE yang tercantum (`docs/tickets/be/`).

| Komponen | Route | Layar FE | Ditulis oleh | Status |
|---|---|---|---|---|
| `Auth/Login` | `/login` | FE-AUTH-01 | BE-10 | final |
| `Akun/KataSandi` | `/akun/kata-sandi` | FE-AUTH-02 | BE-10 | final |
| `Akun/Notifikasi` | `/notifikasi` | FE-AUTH-03 | BE-23 | final |
| `Pengurus/Akun/Index` | `/pengurus/akun` | FE-AUTH-04, 05 | BE-10, BE-11 | final |
| `Pengurus/Audit/Index` | `/pengurus/audit` | FE-AUTH-06 | BE-12 | final |
| `Error` | — | FE-ERR-01 | BE-01 | final |
| `Keluarga/Show` | `/keluarga` | FE-WRG-01, 02 | BE-13, BE-15 | final |
| `Pengurus/Kk/Index` | `/pengurus/kk` | FE-WRG-03 | BE-13 | final |
| `Pengurus/Kk/Show` | `/pengurus/kk/{kk}` | FE-WRG-04, 05, FE-IUR-05 | BE-13, BE-14, BE-32 | final |
| `Pengurus/Perubahan/Index` | `/pengurus/perubahan` | FE-WRG-06 | BE-15 | final |
| `Pengurus/Impor/Index` | `/pengurus/impor` | FE-WRG-07 | BE-16 | final |
| `Statistik/Index` | `/statistik` | FE-WRG-08 | BE-41 | final |
| `Dokumen/Index` | `/surat` | FE-DOK-01 | BE-21 | final |
| `Dokumen/Create` | `/surat/baru/{jenis}` | FE-DOK-02 | BE-21 | final |
| `Dokumen/Show` | `/surat/{pengajuan}` | FE-DOK-03 | BE-21, BE-22 | final |
| `Pengurus/Dokumen/Index` | `/pengurus/surat` | FE-DOK-04 | BE-21 | final |
| `Pengurus/Dokumen/Show` | `/pengurus/surat/{pengajuan}` | FE-DOK-05 | BE-21, BE-22, BE-23 | final |
| `Pengurus/JenisSurat/Index` | `/pengurus/jenis-surat` | FE-DOK-06, 08 | BE-20 | final |
| `Pengurus/JenisSurat/Edit` | `/pengurus/jenis-surat/{jenis}` | FE-DOK-07 | BE-20 | final |
| `Pengurus/WhatsApp/Index` | `/pengurus/whatsapp` | FE-DOK-09 | BE-23 | final |
| `Iuran/Index` | `/iuran` | FE-IUR-01 | BE-32 | final |
| `Pengurus/Iuran/Pembayaran` | `/pengurus/iuran/pembayaran` | FE-IUR-02 | BE-31 | final |
| `Pengurus/Iuran/Tunggakan` | `/pengurus/iuran/tunggakan` | FE-IUR-03 | BE-32 | final |
| `Pengurus/Iuran/Jenis` | `/pengurus/iuran/jenis` | FE-IUR-04 | BE-30 | final |
| `Pengurus/Kas/Index` | `/pengurus/kas` | FE-KAS-01 | BE-33 | final |
| `Pengurus/LaporanKas/Index` | `/pengurus/laporan-kas` | FE-KAS-02 | BE-33 | final |
| `LaporanKas/Index`, `LaporanKas/Show` | `/laporan-kas`, `/laporan-kas/{bulan}` | FE-KAS-03 | BE-33 | final |
| `Pengurus/Bansos/Program` | `/pengurus/bansos/program` | FE-BNS-01 | BE-40 | final |
| `Pengurus/Bansos/Kelayakan` | `/pengurus/bansos/program/{program}` | FE-BNS-02 | BE-40 | final |
| `Beranda` | `/` | FE-INF-01 | BE-41 | final |
| `Pengumuman/Show` | `/pengumuman/{id}` | FE-INF-02 | BE-41 | final |
| `Kegiatan/Index`, `Kegiatan/Show` | `/kegiatan`, `/kegiatan/{kegiatan}` | FE-INF-03, 06 | BE-41, BE-52 | final |
| `KontakDarurat/Index` | `/kontak-darurat` | FE-INF-04 | BE-41 | final |
| `Pengurus/Informasi/Pengumuman`, `Kegiatan`, `KegiatanKehadiran`, `KontakDarurat` | `/pengurus/pengumuman…`, `/pengurus/kegiatan…`, `/pengurus/kontak-darurat…` | FE-INF-05 | BE-41 | final |
| `Pengaduan/Index`, `Pengaduan/Show` | `/pengaduan`, `/pengaduan/{aduan}` | FE-ADU-01 | BE-50 | final |
| `Pengurus/Pengaduan/Index` | `/pengurus/pengaduan` | FE-ADU-02 | BE-50 | final |
| `Inventaris/Index`, `Inventaris/Show` | `/inventaris`, `/inventaris/{barang}` | FE-INV-01 | BE-51 | final |
| `Pengurus/Inventaris/Index` | `/pengurus/inventaris` | FE-INV-02 | BE-51 | final |
| `Pengurus/Dashboard` | `/pengurus/dashboard` | FE-DSB-01 | BE-53 | final |
