# Panduan kontribusi

## Bahasa

Semua yang diposting di GitHub ditulis dalam **bahasa Inggris**: judul dan deskripsi Issue serta PR, komentar, balasan review, dan pesan commit. Tulisan baru di repositori (file, bagian, atau penulisan ulang, termasuk komentar kode) juga berbahasa Inggris. Teks Indonesia yang sudah ada tetap sampai ditulis ulang.

## Alur kerja: tiket → branch → PR

1. **Tiket.** Buat Issue dengan form **Feature** dan isi acceptance criteria sebagai daftar yang bisa dicentang. Satu Issue = satu unit pekerjaan.
2. **Branch dari `main`.** Penamaan:
   - `feature/<nomor-issue>-<slug>` — contoh `feature/4-campaign-cpt`
   - `chore/<nomor-issue>-<slug>` — contoh `chore/3-repo-templates`
   - `fix/<nomor-issue>-<slug>` — contoh `fix/7-topic-labels`
3. **Commit** memakai [Conventional Commits](https://www.conventionalcommits.org/): `feat(campaign): register campaign CPT`, `fix(topic): add missing labels`, `docs: document composer install`. Satu commit = satu perubahan yang bisa dijelaskan.
4. **Push branch dan buka PR** ke `main`. Isi template secara lengkap; tulis `Closes #<nomor-issue>` di baris pertama.
5. **Self-review.** Baca diff sendiri dan tinggalkan komentar pada baris yang paling berisiko: mengapa begitu, apa yang disadari tapi diterima, apa yang perlu ditinjau reviewer. Komentar di diff, bukan hanya paragraf di deskripsi.
6. **Merge** setelah `PHP lint`, `JS lint`, dan `JS test` hijau dan conversation resolved. Gunakan merge commit, lalu hapus branch.

### Aturan `main`

`main` diproteksi:

- push langsung ditolak, termasuk oleh admin;
- force-push dan penghapusan branch dilarang;
- PR wajib, branch harus up-to-date dengan `main` sebelum merge;
- `PHP lint`, `JS lint`, dan `JS test` wajib hijau;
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
composer lint
(cd mu-plugins/pulsetech-core && composer static)
npm run lint:js
npm run lint:style
npm run test:unit
npm run build
npm run env:start   # bila perubahan menyentuh runtime WordPress
```

## Menambah custom block

Satu folder per block di `mu-plugins/pulsetech-core/blocks/<nama>/` berisi `block.json` dengan `"category": "pulsetech"`. Registrasi berjalan otomatis setelah `npm run build`.

- Package `@wordpress/*` yang di-import ditambahkan ke `devDependencies` di `mu-plugins/pulsetech-core/package.json`, agar ESLint bisa me-resolve-nya.
- Block yang harus bisa dipakai di `post` ditambahkan ke daftar di `src/Editor/AllowedBlocks.php`.
- Mengubah `save()` atau attribute block yang sudah ada wajib mengikuti [`docs/block-deprecations.md`](docs/block-deprecations.md).

## Architecture decisions

Record a change to an architectural rule as `docs/adr/NNNN-<slug>.md` with the context, the decision and the consequences, including at least one downside. Older records (ADR-001 to 021) are in [`docs/architecture.md`](docs/architecture.md).

## Menulis test

Unit test JavaScript memakai Vitest. `npm run test:unit` (atau `npm test`) menjalankannya, dan job `JS test` di CI menjalankan perintah yang sama pada setiap PR.

- Simpan file test di folder `test/` milik block, misalnya `blocks/topic-collection/test/utils.test.js`.
- Yang dites adalah helper murni (tanpa React dan data store) yang dipisah ke `utils.js` dan benar-benar dipakai block.
- Import `describe`, `it`, dan `expect` dari `vitest`; global tidak diaktifkan.

Belum ada unit test PHP maupun test end-to-end. Untuk perubahan yang tidak tercakup unit test, bagian **How to test** pada PR adalah bukti utama — tulis langkah yang benar-benar kamu jalankan, termasuk output yang diharapkan.
