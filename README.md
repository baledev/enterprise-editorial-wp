# enterprise-editorial-wp

Stack editorial WordPress: plugin [`pulsetech-core`](mu-plugins/pulsetech-core) untuk business logic (CPT, taxonomy, REST, cache) dan block theme [`pulsetech-theme`](themes/pulsetech-theme). Environment lokal dijalankan dengan [`@wordpress/env`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/).

## Prasyarat

| Tool | Versi minimum | Catatan |
| --- | --- | --- |
| Node.js | 24 | The version in `.nvmrc`, also used by CI |
| npm | 10 | |
| Composer | 2.x | untuk autoload + PHPCS |
| Docker | — | `wp-env` menjalankan WordPress di container |
| PHP | 8.4 | disediakan `wp-env`; hanya perlu di host bila menjalankan Composer di luar container |

## Setup

```bash
npm ci
composer install   # coding standards (PHPCS)
(cd mu-plugins/pulsetech-core && composer install)
npm run build
npm run env:start
```

`npm run build` menghasilkan custom block di `mu-plugins/pulsetech-core/dist/blocks/` (tidak di-commit). Tanpa langkah ini plugin tetap jalan, tetapi block tidak terdaftar. Selama mengerjakan block, pakai `npm start` agar build berjalan ulang otomatis.

The same command builds the theme CSS to `themes/pulsetech-theme/dist/` (git-ignored). Without it the theme renders without its own stylesheet.

`composer install` is required: `mu-plugins/pulsetech-core/vendor/` is in `.gitignore`. Without it the site and wp-admin still load, but `pulsetech-core` does not start: its post type, taxonomy, blocks, REST routes and cache headers are not registered, and administrators see a notice in wp-admin.

Aktifkan theme dan set jumlah artikel per halaman arsip:

```bash
npm run wp -- theme activate pulsetech-theme
npm run wp -- option update posts_per_page 12
```

Setelah environment menyala:

- Situs: <http://localhost:8888>
- Admin: <http://localhost:8888/wp-admin> — `admin` / `password`
- WP-CLI: `npm run wp -- <perintah>` (contoh: `npm run wp -- plugin list`)

## Must-use plugin and rewrite rules

`pulsetech-core` is a must-use plugin: `mu-plugins/pulsetech-core-loader.php` loads it on every request. It cannot be deactivated and no activation hook runs for it.

Flush the rewrite rules after the first setup, after changing a post type or taxonomy, and as a deploy step:

```bash
npm run wp -- rewrite flush
```

A clone that still has the plugin under `plugins/pulsetech-core`:

```bash
npm run wp -- plugin deactivate pulsetech-core   # before pulling
git pull
rm -rf plugins/pulsetech-core                     # leftover vendor/ and build output
(cd mu-plugins/pulsetech-core && composer install)
npm run build
npm run env:start                                 # applies the new mapping
npm run wp -- rewrite flush
```

A clone that built the blocks before the move to 10up Toolkit still has the old output inside the source folder, which makes the build fail. Delete it once:

```bash
rm -rf mu-plugins/pulsetech-core/blocks/build mu-plugins/pulsetech-core/blocks/src
npm ci && npm run build
```

## Redis (opsional)

Tanpa langkah ini situs tetap berjalan, tetapi object cache hanya hidup selama satu request. Dengan Redis, cache (termasuk hasil `WP_Query`, ADR-017 di [architecture.md](docs/architecture.md)) bertahan antar request.

Environment harus sudah menyala (`npm run env:start`). Plugin [Redis Object Cache](https://wordpress.org/plugins/redis-cache/) dan `WP_REDIS_HOST` (`pt-redis`) sudah diatur di `.wp-env.json`.

```bash
# 1. Jalankan Redis di network wp-env.
docker rm -f pt-redis 2>/dev/null
docker run -d --name pt-redis --network "$(docker network ls --filter name=wp-env-enterprise-editorial-wp --format '{{.Name}}')" redis:7

# 2. Pasang drop-in object cache.
npx wp-env run wordpress sudo chmod o+w wp-content
npm run wp -- redis enable
npx wp-env run wordpress sudo chmod o-w wp-content

npm run wp -- redis status   # Status: Connected
```

- Nama network mengikuti nama folder repo. Bila folder clone bukan `enterprise-editorial-wp`, atau ada lebih dari satu clone, cari namanya dengan `docker network ls`.
- Dengan Podman, tulis image sebagai `docker.io/library/redis:7`.
- `chmod` diperlukan bila `wp-content` milik `root`, sehingga WP-CLI tidak bisa menulis `object-cache.php`.
- Redis tidak dipublikasikan ke host. Untuk memeriksa isinya: `docker exec pt-redis redis-cli`.

**Bila Redis mati sementara drop-in masih terpasang, seluruh situs menjawab 500** (`Error establishing a Redis connection`), termasuk WP-CLI. `pt-redis` tidak ikut menyala setelah reboot atau `env:start`; ulangi langkah 1. Untuk kembali tanpa Redis, hapus drop-in-nya:

```bash
npx wp-env run wordpress sudo rm wp-content/object-cache.php
```

## Cache header dan purge

Untuk pengunjung anonim, `pulsetech-core` mengirim header berikut pada halaman singular, arsip, halaman post, dan front page:

```text
Cache-Control: public, max-age=60, s-maxage=300, stale-while-revalidate=600
```

Browser menyimpan halaman 60 detik, shared cache (CDN) 300 detik, lalu CDN boleh menyajikan salinan basi sampai 600 detik sambil mengambil yang baru. Header ini tidak dikirim untuk user login, preview, hasil pencarian, 404, dan feed. Post ber-password, serta request dengan cookie `wp-postpass_*` atau `comment_author_*`, mendapat header no-cache.

```bash
curl -I http://localhost:8888/
```

**Konfigurasi CDN yang wajib.** Header hanya mengatur apa yang boleh disimpan, bukan siapa yang menerima salinan tersimpan. CDN harus melewati cache (bypass) bila request membawa cookie `wordpress_logged_in_*`, `wp-postpass_*`, atau `comment_author_*`. Sebagian CDN juga tidak meng-cache HTML secara default dan perlu diaktifkan.

### Strategi purge (belum diimplementasikan)

wp-env tidak punya CDN, jadi saat ini perubahan konten baru terlihat setelah cache kedaluwarsa: normalnya sampai 5 menit, dan lebih lama pada request pertama yang masih mendapat salinan basi. Rancangan untuk produksi:

1. Setiap respons yang bisa di-cache diberi header `Surrogate-Key` (Fastly, Pantheon) atau `Cache-Tag` (Cloudflare) berisi:
   - `post-<ID>` untuk setiap post yang tampil, termasuk yang dirender block;
   - `term-<ID>` untuk arsip term dan topic milik post yang tampil;
   - `front` untuk front page, dan `listing` untuk semua halaman berisi daftar post.
2. Saat konten berubah, purge key yang terdampak:

| Perubahan | Key yang di-purge |
| --- | --- |
| Post terbit diedit | `post-<ID>` |
| Post terbit, ditarik, dihapus, atau diberi password | `post-<ID>`, `term-<ID>` tiap term-nya, `listing`, `front` |
| Term post diganti | `post-<ID>`, `term-<ID>` lama dan baru, `listing` |
| Term diedit | `term-<ID>` |
| Menu, template, atau pengaturan situs | seluruh cache |

Hook yang relevan: `save_post_post`, `deleted_post`, `transition_post_status`, `set_object_terms`, `deleted_term_relationships`, dan `edited_term`. Panjang header dibatasi CDN, sehingga halaman dengan banyak post cukup memakai key `listing`. WordPress VIP punya mekanisme purge sendiri; di sana pakai API platform, bukan header di atas.

## Perintah

| Perintah | Fungsi |
| --- | --- |
| `npm run env:start` | Nyalakan environment |
| `npm run env:stop` | Matikan environment |
| `npm run wp -- <cmd>` | Jalankan WP-CLI di container |
| `npm run build` | Build custom block untuk produksi |
| `npm start` | Build custom block dalam mode watch |
| `npm run test:unit` | Unit test JavaScript (Vitest) |
| `npm run test` | Sama dengan `npm run test:unit` |
| `composer lint` | PHPCS on `mu-plugins/` and `themes/` (`10up-Default` + `WordPress-VIP-Go` + `PHPCompatibilityWP`) |
| `composer lint:fix` | PHPCS auto-fix |
| `npm run lint:js` | ESLint (`@10up/eslint-config`) |
| `npm run lint:style` | Stylelint (`@10up/stylelint-config`) |
| `cd mu-plugins/pulsetech-core && composer static` | PHPStan static analysis (level 9, with a baseline) |

Perintah lint, `npm run test:unit`, dan `npm run build` di atas sama persis dengan yang dijalankan CI ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)); jalankan sebelum membuka PR.

## Struktur

```text
.github/                   CI + template issue/PR
mu-plugins/pulsetech-core-loader.php  Loads the must-use plugin
mu-plugins/pulsetech-core/
  blocks/                  Source custom block
  dist/                    Build output (git-ignored)
  scripts/                 Script WP-CLI sekali jalan (seed data)
  src/                     Modules: post types, taxonomies, blocks, editor, HTTP, REST (PSR-4)
  plugin.php               Entry point plugin
themes/pulsetech-theme/    Block theme (theme.json, templates, patterns)
docs/                      Arsitektur, design system, laporan performa, dan security review
loadtest.js                Load test k6
.wp-env.json               Konfigurasi environment lokal
```

## Kontribusi

Alur lengkap ada di [CONTRIBUTING.md](CONTRIBUTING.md). Ringkasnya: satu tiket → satu branch → satu PR. `main` hanya menerima merge lewat PR dengan tiga status check hijau.
