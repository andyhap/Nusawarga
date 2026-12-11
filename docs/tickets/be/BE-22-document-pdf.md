# BE-22 — PDF surat, pratinjau ber-watermark, dan salinan

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-21](BE-21-document-requests-flow.md) |
| Mencakup | FR-DOK-12, FR-DOK-13, FR-DOK-14 |
| Kontrak halaman | `Dokumen/Show`, `Pengurus/Dokumen/Show` |
| Dikerjakan oleh | Agen |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Sekretaris mencetak surat resmi; warga melihat pratinjau tidak resmi; salinan memakai nomor yang sama.

## Baca dulu

- `docs/system-design/integrations.md §3`
- `docs/system-design/workflows.md §1 (salinan, pratinjau)`
- Kriteria penerimaan FR-DOK-12, FR-DOK-13, FR-DOK-14 di `docs/prd-backend.md`

## Lingkup

- Render templat versi aktif dengan data snapshot memakai dompdf; simpan `template_id`, `printed_count`, log `cetak`/`cetak_ulang`.
- Pratinjau dengan watermark "BUKAN DOKUMEN RESMI" tanpa blok TTD, mulai status `disetujui`, tercatat di audit.
- Salinan dari surat berstatus `dicetak`/`siap_diambil`/`diambil` milik KK sendiri.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Placeholder di PDF terisi dari snapshot, bukan data warga terbaru.
- [x] Warga tidak bisa mengunduh PDF resmi.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test cetak, cetak ulang, pratinjau sebelum/sesudah disetujui, salinan valid/invalid.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->
- 2026-12-12 — Mulai pengerjaan BE-22 di branch `be-22-document-pdf` setelah PR #15 (BE-21) di-merge ke `main`. Pengguna menyetujui instalasi `barryvdh/laravel-dompdf`.
- 2026-12-12 — Selesai instalasi `barryvdh/laravel-dompdf` (`v3.1.2`), pembuatan `DocumentPdfRenderer` (A4, DejaVu Sans, `isRemoteEnabled=false`, `isPhpEnabled=false`) + layout Blade `resources/views/pdf/document-letter.blade.php` (kop RT, blok TTD Ketua, mode pratinjau ber-watermark `BUKAN DOKUMEN RESMI` tanpa blok TTD), 3 Action (`PrintDocumentRequest`, `PreviewDocumentRequest`, `RequestDocumentCopy`), otorisasi di `DocumentRequestPolicy`, route & controller `/pengurus/surat/{id}/cetak`, `/surat/{id}/pratinjau`, `/surat/{id}/salinan`, pembaruan `DocumentRequestPresenter`, `pages.md`, `Dokumen/Show.vue`, `Pengurus/Dokumen/Show.vue`, serta 3 test Pest menyeluruh.

## Hasil

### File penting
- Dependensi: `composer.json`, `composer.lock` (`barryvdh/laravel-dompdf` v3.1.2)
- PDF & View: `app/Domain/Dokumen/Services/DocumentPdfRenderer.php`, `resources/views/pdf/document-letter.blade.php`
- Actions & Enum: `app/Domain/Dokumen/Actions/{PrintDocumentRequest,PreviewDocumentRequest,RequestDocumentCopy}.php`, `app/Domain/Dokumen/Enums/DocumentRequestStatus.php`
- Otorisasi, HTTP & Route: `app/Policies/DocumentRequestPolicy.php`, `app/Domain/Dokumen/Services/DocumentRequestPresenter.php`, `app/Http/Requests/Dokumen/RequestDocumentCopyRequest.php`, `app/Http/Controllers/Dokumen/DocumentRequestController.php`, `app/Http/Controllers/Pengurus/DocumentRequestController.php`, `routes/web.php`
- Kontrak & Frontend: `docs/system-design/pages.md`, `resources/js/pages/Dokumen/Show.vue`, `resources/js/pages/Pengurus/Dokumen/Show.vue`
- Test: `tests/Feature/Dokumen/DocumentPdfAndCopyTest.php`

### Verifikasi
- `vendor/bin/pint --test` — lulus.
- `vendor/bin/phpstan analyse` — lulus (0 error).
- `bun run check` — lulus (69 file terformat, 0 warning/error lint).
- `bun run types:check` (`vue-tsc --noEmit`) — lulus.
- `bun run build` — lulus.
- `php artisan test` — lulus (162 test, 2175 assertion).

### Asumsi & catatan
- `dompdf` dijalankan dengan `isRemoteEnabled = false` dan `isPhpEnabled = false` agar tidak ada eksekusi PHP maupun fetch eksternal saat merender PDF.
- Untuk permintaan salinan dari sebuah surat yang sudah bertipe `salinan`, `source_request_id` otomatis ditautkan ke surat asal kanonis agar nomor surat dan versi templat selalu konsisten.
