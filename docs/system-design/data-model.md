# Data Model — ERD & Kamus Data (WBS 1.3.2)

Target database: PostgreSQL 17 dengan ekstensi `citext`.

Konvensi kolom umum:
- `id bigint identity` sebagai primary key.
- `created_at` dan `updated_at timestamptz`.
- `*_by` berarti FK ke `users.id`.

Constraint yang tidak bisa diekspresikan lewat Schema Builder Laravel ditulis dengan `DB::statement` di migrasi.

## 1. ERD ringkas

```mermaid
erDiagram
  households ||--o{ residents : "beranggota"
  households ||--o| users : "akun KK"
  users ||--o{ user_roles : "memiliki"
  households ||--o{ data_change_requests : "mengajukan"
  households ||--o{ population_events : ""
  residents ||--o{ population_events : ""

  document_types ||--o{ document_type_fields : ""
  document_types ||--o{ document_templates : "versi"
  households ||--o{ document_requests : ""
  residents ||--o{ document_requests : "pemohon"
  document_requests ||--o{ document_request_logs : ""
  document_requests ||--o{ document_attachments : ""
  document_requests |o--o{ document_requests : "salinan dari"
  document_templates ||--o{ document_requests : "dicetak dengan"

  households ||--o{ whatsapp_messages : ""

  bansos_programs ||--o{ bansos_criteria : ""
  bansos_programs ||--o{ household_bansos : ""
  households ||--o{ household_bansos : ""
  household_bansos ||--o{ household_bansos_criteria : ""

  events ||--o{ event_rsvps : ""
  households ||--o{ event_rsvps : ""
  events ||--o{ event_documentations : ""

  dues_types ||--o{ dues_rates : ""
  dues_types ||--o{ dues_payments : ""
  households ||--o{ dues_payments : ""
  dues_payment_batches ||--o{ dues_payments : ""
  dues_payment_batches ||--o| cash_entries : "kas masuk"
  dues_types |o--o{ cash_entries : "pos"
  cash_categories ||--o{ cash_entries : ""
  cash_reports }o--|| cash_entries : "periode (logis)"

  households ||--o{ complaints : ""
  complaints ||--o{ complaint_updates : ""
  inventory_items ||--o{ inventory_loans : ""
  households ||--o{ inventory_loans : ""
```

## 2. Akun & peran

### `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| public_id | char(26) unik | ULID untuk URL |
| household_id | bigint FK → households, **unik**, nullable | Akun KK. Null hanya untuk Ketua bootstrap sebelum data KK diimpor. |
| username | citext unik | `^[a-z0-9._]{3,30}$` |
| password | varchar | Hash bcrypt (cost 12) |
| must_change_password | boolean default true | |
| is_active | boolean default true | |
| last_login_at | timestamptz null | |
| password_changed_at | timestamptz null | |

### `user_roles`
| Kolom | Tipe | Keterangan |
|---|---|---|
| user_id | bigint FK → users | |
| role | varchar CHECK in (`warga`,`sekretaris`,`bendahara`,`ketua`) | |
| assigned_by | bigint FK null | Null jika diberikan lewat artisan |
| assigned_at | timestamptz | |

Constraint:
- PK (`user_id`, `role`).
- **`CREATE UNIQUE INDEX one_ketua ON user_roles ((role)) WHERE role = 'ketua'`**, yang menjamin tepat satu Ketua.
- Setiap akun KK otomatis punya peran `warga`.

### `sessions`, `jobs`, `failed_jobs`, `cache`, `notifications`
Tabel bawaan Laravel (driver `database`). `sessions.user_id` dipakai untuk mencabut semua sesi milik satu akun.

## 3. Basis data warga

### `households` (Kartu Keluarga)
| Kolom | Tipe | Keterangan |
|---|---|---|
| public_id | char(26) unik | |
| kk_number_encrypted | text | AES-256-GCM (`security.md`) |
| kk_number_bidx | char(64) **unik** | HMAC-SHA256 dari No. KK yang dinormalisasi |
| kk_number_last4 | char(4) | Untuk tampilan termasking |
| address | text | Alamat bebas + nomor rumah |
| rt, rw | varchar(3) | Default kolom `066`/`001` dari migrasi awal, tidak dipakai aplikasi: nilai awal KK impor dan form tambah KK dari `NUSAWARGA_DEFAULT_RT`/`_RW` |
| village, district, regency, province, postal_code | varchar | Kelurahan s.d. kode pos; nilai awal dari `NUSAWARGA_DEFAULT_*` (lihat `operations.md` §5) |
| residency_status | varchar CHECK (`tetap`,`pendatang`) | |
| whatsapp_number | varchar(16) null | E.164 tanpa `+`, mis. `62812…` |
| registered_on | date | Tanggal KK tercatat di RT 66 |
| billing_start_month | date | Bulan mulai tagihan iuran (tanggal 1) |
| status | varchar CHECK (`aktif`,`pindah`,`nonaktif`) | |

### `residents` (Anggota keluarga)
| Kolom | Tipe | Keterangan |
|---|---|---|
| public_id | char(26) unik | |
| household_id | bigint FK | KK saat ini |
| nik_encrypted | text | AES-256-GCM |
| nik_bidx | char(64) **unik** | |
| nik_last4 | char(4) | |
| full_name | varchar(150) | |
| birth_place | varchar(100) | |
| birth_date | date | |
| gender | CHECK (`L`,`P`) | |
| religion | CHECK (`islam`,`kristen`,`katolik`,`hindu`,`buddha`,`konghucu`,`kepercayaan`) | |
| marital_status | CHECK (`belum_kawin`,`kawin`,`cerai_hidup`,`cerai_mati`) | |
| education | varchar(50) | Mengikuti isian KK |
| occupation | varchar(100) | |
| citizenship | CHECK (`WNI`,`WNA`) | |
| blood_type | CHECK (`A`,`B`,`AB`,`O`,`-`) | |
| family_relationship | CHECK (`kepala_keluarga`,`suami`,`istri`,`anak`,`menantu`,`cucu`,`orang_tua`,`mertua`,`famili_lain`,`lainnya`) | |
| father_name, mother_name | varchar(150) | |
| status | CHECK (`aktif`,`pindah`,`meninggal`) | |
| status_changed_on | date null | |

Constraint:
- **`UNIQUE (household_id) WHERE family_relationship = 'kepala_keluarga' AND status = 'aktif'`**, sehingga satu KK punya maksimal satu kepala aktif.
- Aturan "minimal satu kepala aktif" untuk KK berstatus aktif ditegakkan di Action.
- Index: `(household_id, status)`, `lower(full_name) gin_trgm_ops` (pencarian nama, ekstensi `pg_trgm`).

### `population_events` (Mutasi)
| Kolom | Tipe | Keterangan |
|---|---|---|
| resident_id | FK | |
| household_id | FK | KK terkait saat peristiwa |
| type | CHECK (`lahir`,`meninggal`,`pindah_masuk`,`pindah_keluar`,`pindah_kk`,`ganti_kepala`) | |
| occurred_on | date | |
| from_household_id, to_household_id | FK null | Untuk `pindah_kk` |
| note | text null | |
| recorded_by | FK | |

### `data_change_requests`
| Kolom | Tipe | Keterangan |
|---|---|---|
| household_id | FK | |
| resident_id | FK null | Null jika perubahan pada level KK |
| requested_by | FK users | |
| changes | jsonb | `{field: nilai_baru}`, hanya field dari allowlist |
| note | text null | |
| status | CHECK (`menunggu`,`disetujui`,`ditolak`) | |
| reviewed_by, reviewed_at, review_note | | Catatan wajib jika ditolak |

Allowlist field yang dapat diajukan warga: alamat, nomor WA, pendidikan, pekerjaan, status perkawinan, golongan darah. Perubahan NIK, No. KK, nama, dan tanggal lahir hanya bisa dilakukan Sekretaris dengan dokumen fisik.

## 4. Administrasi dokumen

### `document_types`
| Kolom | Tipe | Keterangan |
|---|---|---|
| code | varchar(20) unik | Dipakai di nomor surat, mis. `DOM` |
| name | varchar(100) | |
| description | text null | |
| attachment_policy | CHECK (`none`,`optional`,`required`) | |
| is_active | boolean | |
| current_template_id | FK null → document_templates | |

### `document_type_fields`
| Kolom | Tipe | Keterangan |
|---|---|---|
| document_type_id | FK | |
| key | varchar(40) | `^[a-z][a-z0-9_]*$`, unik per jenis |
| label | varchar(100) | |
| input_type | CHECK (`text`,`textarea`,`date`,`number`,`select`) | |
| options | jsonb null | Untuk `select` |
| is_required | boolean | |
| max_length | int null | |
| sort_order | int | |

### `document_templates` (berversi, immutable)
| Kolom | Tipe | Keterangan |
|---|---|---|
| document_type_id | FK | |
| version | int | Unik bersama `document_type_id` |
| body_html | text | Sudah disanitasi, berisi placeholder `{{…}}` |
| field_snapshot | jsonb | Definisi field saat versi dibuat |
| created_by | FK | |

### `document_requests`
| Kolom | Tipe | Keterangan |
|---|---|---|
| public_id | char(26) | |
| household_id | FK | Pemilik pengajuan (akun KK) |
| applicant_resident_id | FK residents | Harus anggota `household_id` saat diajukan |
| document_type_id | FK | |
| kind | CHECK (`baru`,`salinan`) | |
| source_request_id | FK null → document_requests | Wajib bila `salinan` |
| purpose | varchar(255) | Keperluan |
| field_values | jsonb | Isian field tambahan (tervalidasi) |
| applicant_snapshot | jsonb null | Data pemohon & KK yang dibekukan saat **disetujui** dan dipakai untuk cetak. Nilai NIK/No. KK di dalamnya dienkripsi dengan `FieldEncrypter` |
| status | CHECK (`diajukan`,`perlu_perbaikan`,`diverifikasi`,`disetujui`,`ditolak`,`dibatalkan`,`dicetak`,`siap_diambil`,`diambil`) | |
| status_note | text null | Alasan penolakan atau catatan perbaikan terakhir |
| letter_year | smallint null | |
| letter_sequence | int null | |
| letter_number | varchar(60) null | Teks nomor yang sudah diformat |
| template_id | FK null | Versi templat yang dipakai saat dicetak |
| approved_by / approved_at | | |
| printed_count | int default 0 | |
| forwarded_to_rw_at / forwarded_note | | Penanda informatif |

Constraint:
- `UNIQUE (letter_year, letter_sequence) WHERE kind = 'baru'`.
- `CHECK (kind = 'baru' AND source_request_id IS NULL OR kind = 'salinan' AND source_request_id IS NOT NULL)`.

### `letter_number_counters`
| year (PK smallint) | last_sequence int |

Baris dikunci dengan `SELECT … FOR UPDATE` saat Ketua menyetujui.

### `document_request_logs`
| request_id FK | from_status | to_status | actor_id FK | note | created_at |

Juga dipakai untuk aksi non-status, misalnya `cetak`, `cetak_ulang`, dan `diteruskan_rw`, lewat kolom `action`.

### `document_attachments`
| Kolom | Tipe | Keterangan |
|---|---|---|
| request_id | FK | |
| path | varchar | Nama acak di `private/attachments/…` |
| original_name | varchar(255) | Disimpan untuk tampilan saja |
| mime | varchar(50) | Hasil deteksi isi file |
| size_bytes | int | |
| sha256 | char(64) | Hash plaintext |
| is_encrypted | boolean default true | |

### `app_settings`
Key-value sederhana, misalnya `letter_number_format`, `billing_system_start_month`, nama RT/RW, alamat kop, dan `pickup_instructions` (teks jam/lokasi pengambilan surat).

## 5. Notifikasi

### `whatsapp_messages`
| Kolom | Tipe | Keterangan |
|---|---|---|
| household_id | FK | |
| to_number | varchar(16) | Disalin saat antri |
| template_key | varchar(50) | mis. `dokumen.siap_diambil` |
| body | text | Tanpa NIK/No. KK |
| related_type / related_id | | Morph ke `document_requests` |
| status | CHECK (`queued`,`sent`,`failed`) | |
| attempts | smallint | |
| provider | varchar(30) | |
| provider_message_id | varchar null | |
| last_error | text null | Dipotong maks. 500 karakter, tanpa kredensial |
| sent_at | timestamptz null | |
| resent_from_id | FK null | Jika dikirim ulang manual |

## 6. Bansos

| Tabel | Kolom utama |
|---|---|
| `bansos_programs` | name, description, is_active |
| `bansos_criteria` | program_id, label, sort_order, is_active |
| `household_bansos` | household_id, program_id, status CHECK (`diusulkan`,`layak`,`tidak_layak`,`penerima`), note, decided_by, decided_at. **UNIQUE (household_id, program_id)** |
| `household_bansos_criteria` | household_bansos_id, criterion_id, is_met boolean. PK gabungan |

## 7. Informasi & komunikasi

| Tabel | Kolom utama |
|---|---|
| `announcements` | title, body_html (disanitasi), image_path null, is_pinned, published_at, expires_at null, created_by |
| `events` | public_id, title, description, location, starts_at, ends_at, created_by |
| `event_rsvps` | event_id, household_id, attending boolean, headcount smallint CHECK (headcount >= 0). **UNIQUE (event_id, household_id)** |
| `event_documentations` | event_id, notes, created_by |
| `event_documentation_photos` | documentation_id, path, width, height |
| `emergency_contacts` | category CHECK (`puskesmas`,`damkar`,`polisi`,`ambulans`,`lainnya`), name, phone, address, sort_order |

## 8. Iuran & keuangan

### `dues_types` (Jenis iuran = pos kas)
| name varchar unik | description | is_active |

### `dues_rates`
| Kolom | Tipe | Keterangan |
|---|---|---|
| dues_type_id | FK | |
| amount | bigint CHECK (amount > 0) | Rupiah per KK per bulan |
| effective_from | date | Tanggal 1 bulan mulai berlaku |
| status | CHECK (`draf`,`disetujui`,`ditolak`) | |
| proposed_by, approved_by, approved_at, decision_note | | |

Constraint: `UNIQUE (dues_type_id, effective_from) WHERE status = 'disetujui'`. Tarif yang berlaku untuk bulan M adalah tarif `disetujui` dengan `effective_from` ≤ M yang paling akhir.

### `dues_payment_batches` (satu transaksi pembayaran)
| household_id | paid_on date | method CHECK (`tunai`,`transfer`) | note | total_amount bigint | recorded_by |

### `dues_payments` (satu baris = KK × jenis × bulan)
| Kolom | Tipe | Keterangan |
|---|---|---|
| batch_id | FK | |
| household_id | FK | |
| dues_type_id | FK | |
| period_month | date | Tanggal 1 |
| amount | bigint CHECK (amount >= 0) | **Snapshot** tarif saat dicatat |
| kind | CHECK (`bayar`,`keringanan`) | |
| note | text null | |
| status | CHECK (`aktif`,`dibatalkan`) | |
| voided_by, voided_at, void_reason | | Wajib jika dibatalkan |
| replaces_payment_id | FK null | Entri pengganti menunjuk ke entri yang di-void |
| recorded_by | FK | |

Constraint:
- **`UNIQUE (household_id, dues_type_id, period_month) WHERE status = 'aktif'`**, untuk menolak pembayaran ganda.
- `CHECK (kind = 'keringanan' AND amount = 0 AND note IS NOT NULL OR kind = 'bayar' AND amount > 0)`.
- `CHECK (status = 'aktif' OR (voided_at IS NOT NULL AND void_reason IS NOT NULL))`.

### `cash_categories`
| name | direction CHECK (`masuk`,`keluar`) | is_active |

### `cash_entries` (Buku kas, append-only)
| Kolom | Tipe | Keterangan |
|---|---|---|
| entry_date | date | |
| direction | CHECK (`masuk`,`keluar`) | |
| amount | bigint CHECK (amount > 0) | |
| dues_type_id | FK null | Pos. Null berarti pos **Umum**. |
| category_id | FK null | Wajib untuk entri manual |
| description | text | |
| receipt_path | varchar null | Foto nota terenkripsi |
| source | CHECK (`iuran`,`manual`,`pembalik`) | |
| dues_payment_batch_id | FK null | Bila `source = iuran` |
| reverses_entry_id | FK null unik | Bila `source = pembalik` |
| recorded_by | FK | |

Aturan:
- Pembayaran iuran ber-pos lebih dari satu jenis menghasilkan **satu entri kas per jenis** dalam batch tersebut.
- Void pembayaran membuat entri `pembalik` dengan nominal sebesar porsi pembayaran yang di-void dan arah berlawanan, bertanggal hari ini.
- Trigger DB menolak `UPDATE`/`DELETE` pada `cash_entries` dan menolak `INSERT` bila `entry_date` jatuh pada bulan dengan `cash_reports.status IN ('diajukan','terbit')`.

### `cash_reports`
| Kolom | Tipe | Keterangan |
|---|---|---|
| period_month | date **unik** | |
| status | CHECK (`diajukan`,`terbit`,`ditolak`) | |
| snapshot | jsonb | Saldo awal, total masuk/keluar per pos & kategori, saldo akhir, % KK lunas |
| submitted_by/at, approved_by/at, rejection_note | | |

Laporan yang ditolak dapat diajukan ulang dengan meng-update baris yang sama kembali ke `diajukan`.

## 9. Pengaduan & inventaris

| Tabel | Kolom utama |
|---|---|
| `complaints` | public_id, household_id, reporter_user_id, category CHECK (`kebersihan`,`keamanan`,`infrastruktur`,`sosial`,`lainnya`), title, description, location, status CHECK (`diterima`,`diproses`,`selesai`,`ditolak`), is_public boolean default false |
| `complaint_photos` | complaint_id, path, kind CHECK (`laporan`,`penyelesaian`) |
| `complaint_updates` | complaint_id, from_status, to_status, response text NOT NULL, photo_id null, actor_id |
| `inventory_items` | name, description, total_units int CHECK (> 0), condition CHECK (`baik`,`rusak_ringan`,`rusak_berat`), is_active |
| `inventory_loans` | public_id, item_id, household_id, quantity int CHECK (> 0), start_date, end_date CHECK (end_date >= start_date), purpose, status CHECK (`diajukan`,`disetujui`,`ditolak`,`dibatalkan`,`dipinjam`,`dikembalikan`), decided_by, decision_note, borrowed_at, returned_at, return_condition, return_note |

Ketersediaan untuk peminjaman tidak bisa dijamin dengan exclusion constraint karena menyangkut jumlah unit. Karena itu dipakai `SELECT … FROM inventory_items WHERE id = ? FOR UPDATE`, lalu `SUM(quantity)` atas pinjaman berstatus `disetujui`/`dipinjam` yang tanggalnya beririsan, di dalam satu transaksi.

## 10. Audit

### `audit_logs` (append-only, permanen)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | |
| occurred_at | timestamptz | |
| actor_user_id | FK null | Null untuk sistem atau artisan |
| actor_label | varchar | mis. `artisan`, `scheduler` |
| action | varchar(60) | mis. `resident.updated`, `auth.login_failed`, `resident.nik_revealed` |
| subject_type / subject_id | | |
| before / after | jsonb null | Field sensitif dimasking (`nik: "****0001"`) |
| ip | inet null | |
| user_agent | varchar(255) null | |

Trigger `BEFORE UPDATE OR DELETE` me-raise exception. User DB aplikasi juga tidak diberi hak `UPDATE`/`DELETE` atas tabel ini (`operations.md`). Index: `(subject_type, subject_id)`, `(actor_user_id, occurred_at)`.
