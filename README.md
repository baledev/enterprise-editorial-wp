# enterprise-editorial-wp

Stack editorial WordPress: plugin [`pulsetech-core`](plugins/pulsetech-core) untuk business logic (CPT, taxonomy, REST, cache) dan block theme [`pulsetech-theme`](themes/pulsetech-theme). Environment lokal dijalankan dengan [`@wordpress/env`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/).

## Prasyarat

| Tool | Versi minimum | Catatan |
| --- | --- | --- |
| Node.js | 22.22.2 | Batas bawah `@wordpress/scripts` (`^22.22.2 \|\| ^24.15.0 \|\| >=26`); CI memakai 24 |
| npm | 10 | |
| Composer | 2.x | untuk autoload + PHPCS |
| Docker | — | `wp-env` menjalankan WordPress di container |
| PHP | 8.2 | disediakan `wp-env`; hanya perlu di host bila menjalankan Composer di luar container |

## Setup

```bash
npm ci
(cd plugins/pulsetech-core && composer install)
npm run build
npm run env:start
```

`npm run build` menghasilkan custom block di `plugins/pulsetech-core/blocks/build/` (tidak di-commit). Tanpa langkah ini plugin tetap jalan, tetapi block tidak terdaftar. Selama mengerjakan block, pakai `npm start` agar build berjalan ulang otomatis.

`composer install` **wajib** dijalankan: `plugins/pulsetech-core/vendor/` ada di `.gitignore`, sementara `pulsetech-core.php` melakukan `require_once vendor/autoload.php`. Tanpa langkah ini plugin fatal saat diaktifkan.

Aktifkan theme dan set jumlah artikel per halaman arsip:

```bash
npm run wp -- theme activate pulsetech-theme
npm run wp -- option update posts_per_page 12
```

Setelah environment menyala:

- Situs: <http://localhost:8888>
- Admin: <http://localhost:8888/wp-admin> — `admin` / `password`
- WP-CLI: `npm run wp -- <perintah>` (contoh: `npm run wp -- plugin list`)

## Redis (opsional)

Tanpa langkah ini situs tetap berjalan, tetapi object cache hanya hidup selama satu request. Dengan Redis, cache (termasuk cache query Topic Collection) bertahan antar request.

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
| `cd plugins/pulsetech-core && composer lint` | PHPCS (`10up-Default` + `PHPCompatibilityWP`) |
| `cd plugins/pulsetech-core && composer lint:fix` | PHPCS auto-fix |
| `npm run lint:js` | ESLint |

Perintah lint, `npm run test:unit`, dan `npm run build` di atas sama persis dengan yang dijalankan CI ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)); jalankan sebelum membuka PR.

## Struktur

```text
.github/                   CI + template issue/PR
plugins/pulsetech-core/
  PostTypes/               CPT: guest_author, campaign
  Taxonomies/              Taxonomy: topic
  blocks/                  Source (src/) dan hasil build custom block
  scripts/                 Script WP-CLI sekali jalan (seed data)
  src/                     Bootstrap, registrasi block, aturan editor (PSR-4)
  pulsetech-core.php       Entry point plugin
themes/pulsetech-theme/    Block theme (theme.json, templates, patterns)
docs/                      Arsitektur, design system, dan laporan performa
loadtest.js                Load test k6
.wp-env.json               Konfigurasi environment lokal
```

## Kontribusi

Alur lengkap ada di [CONTRIBUTING.md](CONTRIBUTING.md). Ringkasnya: satu tiket → satu branch → satu PR. `main` hanya menerima merge lewat PR dengan tiga status check hijau.
