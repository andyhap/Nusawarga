# BE-23 — Adapter WhatsApp dan notifikasi in-app

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-21](BE-21-document-requests-flow.md) |
| Mencakup | FR-NTF-01, FR-NTF-02, FR-NTF-03, FR-NTF-04, FR-NTF-05 |
| Kontrak halaman | `Akun/Notifikasi`, `Pengurus/WhatsApp/Index` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Warga diberi tahu saat status surat berubah, tanpa terikat ke satu provider.

## Baca dulu

- `docs/system-design/integrations.md §1–§2`
- `docs/system-design/data-model.md §5`
- Kriteria penerimaan FR-NTF-01, FR-NTF-02, FR-NTF-03, FR-NTF-04, FR-NTF-05 di `docs/prd-backend.md`

## Lingkup

- Interface `WhatsAppSender` + driver `log`; pemilihan driver dari config.
- Job `SendWhatsAppMessage` di queue `notifications`, 3 percobaan dengan backoff [60, 300, 900].
- Tabel `whatsapp_messages`, kirim ulang manual oleh S/K.
- Pesan WA mengambil instruksi pengambilan dari `app_settings.pickup_instructions`.
- Infrastruktur notifikasi in-app (channel database), `DocumentRequestStatusChanged` dan `DocumentRequestAwaitingAction`, serta `counts.notifikasi_belum_dibaca`. Notifikasi modul lain ditambahkan di tiket modulnya.
- Kontrak `Akun/Notifikasi`, `Pengurus/WhatsApp/Index`.

## Di luar lingkup

- Driver provider nyata (menunggu keputusan provider).

## Kriteria selesai

- [x] WA hanya terkirim untuk Perlu Perbaikan, Ditolak, Siap Diambil.
- [x] Isi pesan tidak memuat NIK/No. KK.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test dengan fake sender: pemicu, retry, gagal permanen, kirim ulang, isi pesan tanpa data sensitif.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai pengerjaan di branch `be-23-whatsapp-notifications` setelah PR #16 (`BE-22`) di-merge ke `main`.
- 2026-12-12 — Menambahkan tabel `notifications` dan `whatsapp_messages`, adapter `WhatsAppSender` + driver `log`, job `SendWhatsAppMessage` (`notifications`, 3 percobaan, backoff `[60, 300, 900]`), notifikasi in-app (`DocumentRequestStatusChangedNotification`, `DocumentRequestAwaitingActionNotification`), scheduler cleanup 180 hari, kontrak `Akun/Notifikasi`, `Pengurus/WhatsApp/Index`, serta `whatsapp_terakhir` di `Pengurus/Dokumen/Show`.

## Hasil

- **Migrasi & konfigurasi:**
  - `database/migrations/2026_12_12_000007_create_notifications_and_whatsapp_messages_tables.php` (`notifications` + `whatsapp_messages` dengan CHECK constraint `status` & `attempts`).
  - `config/nusawarga.php` (`whatsapp.*`), `config/logging.php` (channel `whatsapp` dengan `CustomizeLogRedaction`).
- **Domain Notifikasi (`app/Domain/Notifikasi/`):**
  - `Contracts/WhatsAppSender`, `Data/SendResult`, `Exceptions/WhatsAppSendException` (`retryable` / `permanent`), `Drivers/LogWhatsAppSender`, `Services/WhatsAppSenderFactory`.
  - `Services/DocumentWhatsAppTemplateBuilder` (templat `dokumen.siap_diambil` memakai `app_settings.pickup_instructions`, `dokumen.perlu_perbaikan`, `dokumen.ditolak`; scrub 16 digit identitas) & `Services/WhatsAppErrorSanitizer` (redaksi token/Bearer/16 digit, maks 500 karakter).
  - `Jobs/SendWhatsAppMessage` (queue `notifications`, `tries = 3`, `backoff = [60, 300, 900]`, 4xx langsung `failed`, 5xx/timeout retry sampai gagal permanen).
  - `Actions/QueueWhatsAppMessage`, `Actions/ResendWhatsAppMessage` (`resent_from_id` + audit `whatsapp.resent`), `Actions/MarkNotificationAsRead`, `Actions/MarkAllNotificationsAsRead`.
  - `Notifications/DocumentRequestStatusChangedNotification` & `Notifications/DocumentRequestAwaitingActionNotification`, `Listeners/HandleDocumentRequestStatusChanged`.
  - `app/Console/Commands/CleanupOldNotificationsCommand.php` (`nusawarga:notifications:cleanup`, dijadwalkan harian di `routes/console.php`).
- **Policy, Controller, Shared Props, Kontrak & Halaman:**
  - `app/Policies/WhatsAppMessagePolicy.php`, `app/Http/Controllers/Akun/NotificationController.php`, `app/Http/Controllers/Pengurus/WhatsAppMessageController.php`, `routes/web.php`.
  - `HandleInertiaRequests` mengisi `counts.notifikasi_belum_dibaca`; `NavigationBuilder` menambah `'whatsapp.log'` (S/K); `DocumentRequestPresenter` menambah `whatsapp_terakhir` pada `Pengurus/Dokumen/Show`.
  - Kontrak `Akun/Notifikasi` dan `Pengurus/WhatsApp/Index` ditambahkan ke `docs/system-design/pages.md`, tipe TS di `resources/js/types/pages/Akun.ts` & `Dokumen.ts`, serta halaman Vue `resources/js/pages/Akun/Notifikasi.vue` & `resources/js/pages/Pengurus/WhatsApp/Index.vue`.
- **Verifikasi:**
  - `php artisan test`: **168 passed (2329 assertions)** — termasuk `WhatsAppNotificationTest` dan `InAppNotificationTest`.
  - `vendor/bin/phpstan analyse`: **0 errors**.
  - `vendor/bin/pint --test`: **passed**.
  - `bun run check`: **passed** (71 files formatted, 0 lint warnings/errors).
  - `bun run types:check` (`vue-tsc --noEmit`): **passed**.
  - `bun run build`: **passed**.
- **Asumsi / sisa pekerjaan:**
  - Driver provider WhatsApp nyata (`fonnte` / `wablas` / `cloud_api`) di luar lingkup BE-23 dan menunggu keputusan provider.
