# BE-11 — Kelola peran dan serah terima Ketua

| Field | Nilai |
|---|---|
| Status | `review` |
| Iterasi | Iterasi 1 — Minggu 5–9 |
| Bergantung pada | [BE-10](BE-10-auth-accounts.md) |
| Mencakup | FR-AUTH-08, FR-AUTH-09, FR-AUTH-10 |
| Kontrak halaman | `Pengurus/Akun/Index` |
| Dikerjakan oleh | Antigravity |
| Mulai / selesai | 2026-12-12 / 2026-12-12 |

## Tujuan

Ketua mengatur Sekretaris/Bendahara dan menyerahkan perannya; ada jalur artisan untuk bootstrap dan pemulihan.

## Baca dulu

- `docs/system-design/authentication.md §5`
- `docs/system-design/authorization.md Akun & peran, §3.4`
- Kriteria penerimaan FR-AUTH-08, FR-AUTH-09, FR-AUTH-10 di `docs/prd-backend.md`

## Lingkup

- Action `AssignRole`, `RevokeRole`, `HandOverKetua` (transaksi, cabut sesi akun terdampak, audit).
- Pemberian peran pengurus mengaktifkan `must_change_password`.
- Perintah `nusawarga:ketua:assign {username} [--create] [--link-household=]` dengan konfirmasi interaktif.
- Tab Peran di kontrak `Pengurus/Akun/Index`.

## Di luar lingkup

- —

## Kriteria selesai

- [x] Tidak pernah ada dua Ketua (dibuktikan oleh constraint DB, bukan hanya kode).
- [x] Setelah serah terima, Ketua lama kehilangan akses Ketua di request berikutnya.
- [x] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [x] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Feature test assign/revoke/handover per peran, test constraint satu Ketua, test perintah artisan.

## Log kerja

- 2026-12-12 — Opsi `--link-household=` pada `nusawarga:ketua:assign` sudah disiapkan dan mengecek keberadaan tabel `households`; sebelum BE-13 dijalankan, opsi ini menolak dengan pesan jelas dan akan otomatis berfungsi setelah tabel `households` ada.

## Hasil

- **Domain Actions:** `app/Domain/Akun/Actions/AssignRole.php`, `RevokeRole.php`, `HandOverKetua.php` (transaksi DB, mengaktifkan `must_change_password` saat diberi peran pengurus, mencabut seluruh sesi akun terdampak, dan mencatat audit log `role.assigned`, `role.revoked`, `role.ketua_handed_over`).
- **Artisan:** `app/Console/Commands/AssignKetuaCommand.php` (`nusawarga:ketua:assign {username} [--create] [--link-household=]`, konfirmasi interaktif, audit `actor_label = 'artisan'`).
- **Otorisasi & HTTP:** `UserPolicy` (`manageRoles`, `handOverKetua`), `UpdateUserRolesRequest`, `HandOverKetuaRequest`, `RoleController`, route `PUT /pengurus/peran/{user}` dan `POST /pengurus/peran/serah-ketua`.
- **Kontrak & FE:** `AccountController::index`, `docs/system-design/pages.md` (`Pengurus/Akun/Index` kini `final`), `resources/js/types/pages/Akun.ts`, `resources/js/pages/Pengurus/Akun/Index.vue`.
- **Test:** `tests/Feature/Akun/RoleAndKetuaHandoverTest.php`, `tests/Feature/Akun/AssignKetuaCommandTest.php`.
- **Verifikasi:**
  - `php artisan test`: 77 passed (600 assertions, PostgreSQL `nusawarga_test`)
  - `vendor/bin/phpstan analyse`: 0 errors
  - `vendor/bin/pint --test`: passed
  - `bun run types:check` (`vue-tsc --noEmit`): passed
  - `bun run check`: 53 files formatted, 0 warnings/errors
  - `bun run build`: succeeded
