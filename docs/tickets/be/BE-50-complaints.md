# BE-50 — Pengaduan

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 2 — Minggu 10–12 |
| Bergantung pada | [BE-12](BE-12-authorization-base.md), [BE-05](BE-05-private-file-store.md), [BE-23](BE-23-whatsapp-notifications.md) |
| Mencakup | FR-ADU-01, FR-ADU-02, FR-ADU-03 |
| Kontrak halaman | `Pengaduan/Index`, `Pengaduan/Show`, `Pengurus/Pengaduan/Index` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Warga melapor, pengurus menindaklanjuti.

## Baca dulu

- `docs/system-design/workflows.md §5`
- `docs/system-design/data-model.md §9`
- `docs/system-design/authorization.md Pengaduan`
- Kriteria penerimaan FR-ADU-01, FR-ADU-02, FR-ADU-03 di `docs/prd-backend.md`

## Lingkup

- Tabel pengaduan, foto, pembaruan; alur status dengan tanggapan wajib; tandai publik tanpa identitas pelapor; notifikasi in-app `ComplaintUpdated`.
- Kontrak `Pengaduan/Index`, `Pengaduan/Show`, `Pengurus/Pengaduan/Index`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Tampilan publik tidak memuat identitas pelapor di props.
- [x] Tidak ada pengaduan anonim.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test visibilitas per peran, alur status, publik.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai mengerjakan BE-50 di branch `be-50-complaints` setelah BE-33 di-merge (PR #23).
- 2026-12-12 — Mengimplementasikan skema DB (`complaints`, `complaint_photos`, `complaint_updates`), domain `Pengaduan`, `ComplaintPhotoResolver` (`/files/pengaduan/{publicId}`), `ComplaintPolicy` (404 lintas KK privat, 200 untuk publik), notifikasi in-app `ComplaintUpdated` (tanpa WA), menu `pengaduan.antrian`, kontrak 3 halaman di `pages.md`, serta feature test Pest.

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
- **File penting:**
  - `database/migrations/2026_12_12_000012_create_complaints_tables.php`
  - `app/Domain/Pengaduan/Enums/{ComplaintCategory,ComplaintStatus,ComplaintPhotoKind}.php`
  - `app/Domain/Pengaduan/Models/{Complaint,ComplaintPhoto,ComplaintUpdate}.php`
  - `app/Domain/Pengaduan/Actions/{CreateComplaint,UpdateComplaintStatus,ToggleComplaintVisibility}.php`
  - `app/Domain/Pengaduan/Services/ComplaintPhotoResolver.php`
  - `app/Domain/Notifikasi/Notifications/ComplaintUpdated.php`
  - `app/Policies/ComplaintPolicy.php`
  - `app/Http/Controllers/Pengaduan/ComplaintController.php`, `app/Http/Controllers/Pengurus/ComplaintController.php`
  - `app/Http/Requests/Pengaduan/StoreComplaintRequest.php`, `app/Http/Requests/Pengurus/{UpdateComplaintStatusRequest,ToggleComplaintPublicRequest}.php`
  - `app/Providers/AppServiceProvider.php`, `app/Domain/Akun/Services/NavigationBuilder.php`, `routes/web.php`
  - `resources/js/types/pages/Pengaduan.ts`, `resources/js/pages/Pengaduan/{Index,Show}.vue`, `resources/js/pages/Pengurus/Pengaduan/Index.vue`
  - `docs/system-design/pages.md`, `tests/Feature/Pengaduan/ComplaintTest.php`
- **Hasil cek:**
  - `vendor/bin/pint --test` — lulus
  - `vendor/bin/phpstan analyse` — lulus (0 error)
  - `php artisan test` — lulus (211 test, 3542 assertion)
  - `bun run check` — lulus (98 file format OK, 0 warning/error lint)
  - `bun run types:check` (`vue-tsc --noEmit`) — lulus
  - `bun run build` — lulus
- **Asumsi / catatan:**
  - Foto pengaduan (laporan maks. 3 foto & foto penyelesaian opsional) disimpan di disk privat (`PrivateFileStore`, `encrypt: false`, resize maks. 1600 px, EXIF dibuang) dan diakses lewat `/files/pengaduan/{publicId}` berotorisasi `ComplaintPolicy::view`.
  - Tampilan warga/publik (`Pengaduan/Index` & `Pengaduan/Show`) tidak memuat identitas pelapor (nama, username, KK, alamat) dan menampilkan `actor_label` berbasis peran (`Sekretaris`, `Ketua RT`, `Pengurus`).
  - Notifikasi hanya in-app (`ComplaintUpdated`), tanpa WhatsApp sesuai `workflows.md §5`.
  - Tampilan UI penuh di 360 px / 1280 px akan dikerjakan pada tiket `FE-50`.
