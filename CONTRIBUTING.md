# Panduan kontribusi

## Alur kerja: tiket → branch → PR

1. **Tiket.** Buat Issue dengan form **Feature** dan isi acceptance criteria sebagai daftar yang bisa dicentang. Satu Issue = satu unit pekerjaan.
2. **Branch dari `main`.** Penamaan:
   - `feature/<nomor-issue>-<slug>` — contoh `feature/4-campaign-cpt`
   - `chore/<nomor-issue>-<slug>` — contoh `chore/3-repo-templates`
   - `fix/<nomor-issue>-<slug>` — contoh `fix/7-topic-labels`
3. **Commit** memakai [Conventional Commits](https://www.conventionalcommits.org/): `feat(campaign): register campaign CPT`, `fix(topic): add missing labels`, `docs: document composer install`. Satu commit = satu perubahan yang bisa dijelaskan.
4. **Push branch dan buka PR** ke `main`. Isi template secara lengkap; tulis `Closes #<nomor-issue>` di baris pertama.
5. **Self-review.** Baca diff sendiri dan tinggalkan komentar pada baris yang paling berisiko: mengapa begitu, apa yang disadari tapi diterima, apa yang perlu ditinjau reviewer. Komentar di diff, bukan hanya paragraf di deskripsi.
6. **Merge** setelah `PHP lint` dan `JS lint` hijau dan conversation resolved. Gunakan merge commit, lalu hapus branch.

### Aturan `main`

`main` diproteksi:

- push langsung ditolak, termasuk oleh admin;
- force-push dan penghapusan branch dilarang;
- PR wajib, branch harus up-to-date dengan `main` sebelum merge;
- `PHP lint` dan `JS lint` wajib hijau;
- semua conversation harus resolved.

## Format PR

Template terisi otomatis dari [`.github/pull_request_template.md`](.github/pull_request_template.md). Bagian yang wajib diisi:

| Bagian | Isi |
| --- | --- |
| Summary | Apa yang berubah dan kenapa, plus `Closes #...` |
| Approach & trade-offs | Pendekatan yang dipilih **dan alternatif yang ditolak beserta alasannya** |
| Edge cases | Kasus batas yang ditangani dan yang sengaja belum |
| How to test | Perintah atau langkah konkret, bukan "jalankan aplikasinya" |
| Screenshots | Before/after untuk perubahan UI, `N/A` bila tidak ada |

PR kecil lebih cepat direview: pisahkan refactor dari perubahan perilaku, dan jangan campur perbaikan CI dengan fitur.

## Sebelum membuka PR

```bash
(cd plugins/pulsetech-core && composer lint)
npx wp-scripts lint-js --no-error-on-unmatched-pattern
npm run env:start   # bila perubahan menyentuh runtime WordPress
```

## Menulis test

Belum ada test suite: `npm run test` masih placeholder dan `composer.json` belum punya skrip test. Selama itu belum ada, bagian **How to test** pada PR adalah bukti utama — tulis langkah yang benar-benar kamu jalankan, termasuk output yang diharapkan.
