# BE-01 — Scaffold Laravel 13 + Inertia 3 + Vue TS

| Field | Nilai |
|---|---|
| Status | `todo` |
| Iterasi | Iterasi 0 — Fondasi |
| Bergantung pada | — |
| Mencakup | NFR-01, NFR-11, NFR-12 |
| Kontrak halaman | `Error` |
| Dikerjakan oleh | — |
| Mulai / selesai | — / — |

## Tujuan

Menyiapkan aplikasi Laravel dasar yang menjadi titik awal semua tiket lain.

## Baca dulu

- `docs/system-design/README.md §1–§3`
- `AGENTS.md §5`
- `docs/system-design/authentication.md §1`
- `docs/prd-backend.md` §5 (NFR)

## Lingkup

- Buat aplikasi dari starter kit resmi Laravel Vue (Laravel 13, Inertia 3, Vue 3, TypeScript) di root repo.
- Pakai Bun untuk aset: `bun.lock` dibuat, tidak ada `package-lock.json`.
- Koneksi default PostgreSQL (`DB_CONNECTION=pgsql`), `APP_TIMEZONE=Asia/Makassar` untuk tampilan, DB menyimpan UTC, `APP_LOCALE=id`.
- Hapus fitur starter kit yang bertentangan dengan desain: registrasi publik, reset sandi via email, verifikasi email, halaman welcome. Login sementara boleh tetap memakai email sampai BE-10.
- Tambah `lang/id` untuk pesan validasi dasar.
- Halaman `Error` Inertia untuk 403/404/419/500/503 (kontrak `Error` di pages.md).
- Isi `.env.example` hanya dengan placeholder palsu.
- Perbarui tabel perintah di AGENTS.md §7.4 bila ada yang berbeda.

## Di luar lingkup

- Docker Compose (BE-02).
- Pest/Larastan/CI (BE-03).
- Login username (BE-10).

## Kriteria selesai

- [ ] `php artisan serve` + `bun run dev` menampilkan halaman login.
- [ ] Route registrasi, forgot-password, dan verify-email tidak ada (`php artisan route:list`).
- [ ] `bun run build` dan `bunx vue-tsc --noEmit` lulus.
- [ ] Versi PHP lokal dicatat di Hasil. Bila composer menolak karena PHP < 8.4, berhenti dan laporkan (AGENTS.md §5).
- [ ] Test di bawah ditulis dan lulus; Pint, Larastan, dan `bunx vue-tsc --noEmit` lulus (atau alasan dilewati dicatat).
- [ ] Kontrak di `docs/system-design/pages.md` ditulis/diperbarui dan dijaga `assertInertia`.

## Test wajib

- Test bawaan starter kit yang masih relevan tetap lulus; test untuk fitur yang dihapus ikut dihapus.

## Log kerja

<!-- Agen menambah baris: tanggal — apa yang dikerjakan / keputusan kecil / hambatan. -->

## Hasil

<!-- Diisi saat selesai: file penting yang berubah, perintah cek yang dijalankan beserta hasilnya, asumsi, sisa pekerjaan. -->
