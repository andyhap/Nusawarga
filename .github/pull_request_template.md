## Perubahan

<!-- Apa yang diubah dan kenapa. Tautkan issue terkait bila ada, misalnya "Menutup #12". -->

## Cara menguji

<!-- Langkah untuk memeriksa perubahan ini, termasuk peran akun yang dipakai. -->

## Checklist

- [ ] `composer run ci:check` lulus di lokal.
- [ ] Test Pest ditambah atau diperbarui untuk perilaku yang berubah, termasuk peran yang diizinkan dan ditolak.
- [ ] Halaman baru atau yang berubah sudah dicatat kontraknya di `docs/system-design/pages.md` dan dicek di lebar 360 px dan 1280 px.
- [ ] Dokumen di `docs/` dan `.env.example` ikut diperbarui bila terdampak.
- [ ] `composer.lock` dan `bun.lock` tidak berubah, atau perubahan dependensinya dijelaskan di atas.
- [ ] Tidak ada data warga asli (NIK, No. KK, nama, nomor HP) di kode, seeder, test, tangkapan layar, atau deskripsi PR ini.
- [ ] Tidak ada kunci, token, atau password asli yang ikut ter-commit.
