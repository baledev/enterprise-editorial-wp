# Architecture

Dokumen ini menjelaskan bentuk repositori `enterprise-editorial-wp`: pemisahan tanggung jawab antara plugin dan theme, struktur namespace/autoload, serta keputusan teknis yang sudah diambil.

## 1. Pemisahan plugin dan theme

| Lapisan | Lokasi | Tanggung jawab | Tidak boleh berisi |
| --- | --- | --- | --- |
| **Plugin** (`pulsetech-core`) | `mu-plugins/pulsetech-core/` | Business logic yang harus bertahan meski tampilan berganti: custom post type, taxonomy, REST exposure, cache/integrasi, aturan domain, custom block. | Markup presentasi, styling, template layout (kecuali yang melekat pada custom block, lihat ADR-008). |
| **Theme** (`pulsetech-theme`) | `themes/pulsetech-theme/` | Presentasi: template, style, pola tampilan, dan hook tampilan yang spesifik ke UI. | Registrasi CPT/taxonomy, aturan bisnis, integrasi data. |

Alasan utama:

- **Portabilitas data/model.** CPT (`guest_author`, `campaign`) dan taxonomy (`topic`) adalah data editorial. Jika suatu saat theme diganti, data dan perilaku bisnis tetap aktif selama plugin aktif.
- **Batas perubahan yang jelas.** Perubahan UI (theme) tidak perlu menyentuh registrasi model; perubahan model (plugin) tidak perlu memicu regresi tampilan.
- **Review lebih tajam.** PR plugin bisa dinilai dari sisi domain/kompatibilitas WordPress; PR theme dari sisi rendering/UX.
- **Always active.** The plugin is a must-use plugin (ADR-018): it cannot be switched off from wp-admin, and it is deployed separately from the theme.

Kontrak saat ini: theme tidak memanggil class plugin secara langsung. Integrasi lintas lapisan dilakukan lewat mekanisme WordPress (hook/filter, post type/taxonomy yang terdaftar, REST, meta).

## 2. Struktur direktori

```text
.
├── .github/                        # CI (lint, build, unit test), template Issue dan PR
├── .wp-env.json                    # Environment lokal wp-env
├── CONTRIBUTING.md                 # Alur kerja tiket → branch → PR
├── loadtest.js                     # Load test k6 untuk laporan performa
├── docs/
│   ├── architecture.md             # Dokumen ini
│   ├── block-deprecations.md       # Aturan mengubah markup atau attribute block
│   ├── design-brief.md             # Daftar nilai design token
│   ├── design-system.md            # Alasan keputusan desain
│   ├── performance-report.md       # Baseline performa dan cara mengulangnya
│   └── security-review.md          # Hasil uji serangan REST dan block
├── composer.json                   # PHPCS tooling
├── phpcs.xml                       # PHP lint ruleset
├── .eslintrc                       # JavaScript lint rules (10up)
├── stylelint.config.js             # Style lint rules (10up)
├── mu-plugins/
│   ├── pulsetech-core-loader.php   # Loader with the plugin header
│   └── pulsetech-core/
│       ├── plugin.php              # Plugin entry point
│       ├── composer.json           # Autoload + PHPStan
│       ├── phpstan.neon            # PHPStan paths
│       ├── phpstan-baseline.neon   # Findings that predate PHPStan
│       ├── phpstan/                # PHPStan level, constants and stubs
│       ├── scripts/
│       │   ├── seed-topics.php     # Data uji performa (WP-CLI eval-file)
│       │   └── compare-featured-flags.php  # EXPLAIN flag meta vs taxonomy
│       ├── package.json            # npm workspace, 10up Toolkit build
│       ├── blocks/                 # Source custom block (satu folder per block)
│       │   ├── article-spotlight/  # pulsetech/article-spotlight (dynamic)
│       │   ├── callout/            # pulsetech/callout (static, InnerBlocks)
│       │   ├── hero-editorial/     # pulsetech/hero-editorial (static)
│       │   ├── related-posts/      # pulsetech/related-posts (dynamic)
│       │   └── topic-collection/   # pulsetech/topic-collection (dynamic)
│       ├── dist/blocks/            # Hasil `npm run build`, tidak di-commit
│       ├── src/                    # Kode ber-namespace PSR-4
│       │   ├── Plugin.php          # Starts the modules
│       │   ├── Blocks/
│       │   │   └── Registrar.php   # Registrasi block hasil build dan kategorinya
│       │   ├── Editor/
│       │   │   └── AllowedBlocks.php  # Pembatasan block untuk post
│       │   ├── Http/
│       │   │   └── CacheHeaders.php   # Header Cache-Control untuk pengunjung anonim
│       │   ├── Rest/
│       │   │   └── ArticlesController.php  # Endpoint pulsetech/v1 untuk artikel
│       │   ├── PostTypes/          # Definisi CPT
│       │   │   ├── GuestAuthor.php
│       │   │   └── Campaign.php    # File kosong (belum diregistrasi)
│       │   └── Taxonomies/         # Definisi taxonomy
│       │       └── Topic.php
└── themes/
    └── pulsetech-theme/            # Block theme
        ├── style.css               # Theme header
        ├── theme.json              # Design token dan style global
        ├── functions.php           # Hook presentasi (pattern, stylesheet)
        ├── templates/              # index, single, archive, page, page-campaign
        ├── parts/                  # header, footer
        ├── patterns/               # Editorial Hero
        ├── package.json            # npm workspace, 10up Toolkit build
        ├── assets/css/             # CSS source: frontend.css imports base/ and components/
        ├── assets/fonts/           # Self-hosted fonts, referenced by theme.json
        └── dist/                   # `npm run build` output, not committed
```

## 3. Struktur namespace dan autoload

### Namespace

Root namespace plugin: `PulseTech\Core`.

| Namespace / class | Lokasi file | Peran |
| --- | --- | --- |
| `PulseTech\Core\Plugin` | `mu-plugins/pulsetech-core/src/Plugin.php` | Starts `ModuleInitialization` on `init`. |
| `PulseTech\Core\Blocks\Registrar` | `mu-plugins/pulsetech-core/src/Blocks/Registrar.php` | Mendaftarkan setiap `dist/blocks/*/block.json` dan kategori block `pulsetech`. |
| `PulseTech\Core\Editor\AllowedBlocks` | `mu-plugins/pulsetech-core/src/Editor/AllowedBlocks.php` | Membatasi block yang tersedia saat menyunting `post`. |
| `PulseTech\Core\Http\CacheHeaders` | `mu-plugins/pulsetech-core/src/Http/CacheHeaders.php` | Mengirim `Cache-Control` untuk halaman yang boleh disimpan shared cache (ADR-015). |
| `PulseTech\Core\Rest\ArticlesController` | `mu-plugins/pulsetech-core/src/Rest/ArticlesController.php` | Route `pulsetech/v1`: daftar artikel per topic dan pin artikel (ADR-016). |
| `PulseTech\Core\PostTypes\GuestAuthor` | `mu-plugins/pulsetech-core/src/PostTypes/GuestAuthor.php` | Registrasi CPT `guest_author`. |
| `PulseTech\Core\PostTypes\Campaign` | `mu-plugins/pulsetech-core/src/PostTypes/Campaign.php` | Disiapkan untuk CPT `campaign`; file masih kosong, class belum ada. |
| `PulseTech\Core\Taxonomies\Topic` | `mu-plugins/pulsetech-core/src/Taxonomies/Topic.php` | Registrasi taxonomy `topic` untuk `post`. |

Konvensi:

- Satu class = satu tanggung jawab registrasi/komponen.
- A component is a module: a class under `src/` that implements `TenupFramework\ModuleInterface`. It is discovered and registered without any wiring (ADR-019).
- Entry point plugin (`plugin.php`, dimuat oleh `mu-plugins/pulsetech-core-loader.php`) hanya melakukan guard `ABSPATH`, memuat autoload Composer, lalu mendelegasikan ke `Plugin`. Tidak ada business logic di file entry point.

### Autoload

`composer.json` maps one namespace (see `mu-plugins/pulsetech-core/composer.json`):

```json
"autoload": {
  "psr-4": {
    "PulseTech\\Core\\": "src/"
  }
}
```

Every class lives under `src/`, at the path that matches its namespace.

`vendor/` is ignored by git, so run `composer install` in `mu-plugins/pulsetech-core/` after cloning. Without the autoloader, `plugin.php` skips the bootstrap and shows an admin notice (ADR-018).

## 4. Keputusan teknis (ADR singkat)

### ADR-001 — Pisahkan business logic ke plugin, presentasi ke theme
- **Status:** Accepted.
- **Konteks:** Konten editorial (author tamu, campaign, topik) harus tetap ada saat theme berubah.
- **Keputusan:** Semua registrasi CPT/taxonomy dan logic domain berada di `pulsetech-core`; `pulsetech-theme` hanya presentasi.
- **Konsekuensi:** Ada dua unit yang di-deploy/diaktifkan; integrasi lintasnya harus lewat kontrak WordPress (hook, REST, data), bukan coupling langsung.

### ADR-002 — Bootstrap plugin eksplisit via `Plugin::register()`
- **Status:** Superseded by ADR-019. Kept as history.
- **Konteks:** Perlu titik masuk tunggal yang mudah dilacak untuk semua hook.
- **Keputusan:** `plugin.php` memuat autoload lalu memanggil `(new Plugin())->register()` pada `plugins_loaded`; `Plugin` mendaftarkan komponen ke hook WordPress (`init`).
- **Konsekuensi:** Alur registrasi terlihat di satu tempat; penambahan komponen baru berarti menambah wiring di `Plugin` (trade-off: eksplisit, tapi `Plugin` perlu diubah per komponen baru).

### ADR-003 — Autoload Composer: PSR-4 untuk `src/`, classmap untuk domain
- **Status:** Superseded by ADR-019. Kept as history.
- **Konteks:** Butuh autoload yang andal tanpa `require` manual per file.
- **Keputusan:** PSR-4 untuk core (`src/`), classmap untuk `PostTypes/` dan `Taxonomies/`.
- **Konsekuensi:** Penambahan file di folder classmap butuh regenerasi autoload (`composer dump-autoload`) saat class baru ditambah. Composer diperlakukan sebagai dependensi build/dev; `vendor/` tidak di-commit.

### ADR-004 — Standar kode PHP: 10up-Default + WordPress-VIP-Go + PHPCompatibilityWP (PHP 8.4)
- **Status:** Accepted.
- **Konteks:** Kode plugin harus konsisten dan kompatibel dengan target PHP.
- **Keputusan:** PHPCS dengan ruleset `10up-Default`, `WordPress-VIP-Go`, dan `PHPCompatibilityWP`, target `testVersion 8.4-` (root `phpcs.xml`), mencakup `mu-plugins/` dan `themes/`. Perintah: `composer lint` / `composer lint:fix`. Setiap `phpcs:ignore` disertai alasan. Hasil tinjauan keamanan ada di [security-review.md](security-review.md).
- **Konsekuensi:** Gaya/kompatibilitas ditegakkan otomatis; beberapa pola WordPress perlu menyesuaikan ruleset (mis. prefix, escaping) sejak awal.

### ADR-005 — Environment lokal dengan `@wordpress/env` (wp-env)
- **Status:** Accepted.
- **Konteks:** Butuh cara menjalankan situs dari nol yang reproducible lintas mesin.
- **Keputusan:** `.wp-env.json` mendefinisikan core WordPress (null = versi default), PHP 8.4, memetakan `mu-plugins/` lokal, memuat Query Monitor + Redis Object Cache, dan theme lokal. Script npm: `env:start`, `env:stop`, `wp`.
- **Konsekuensi:** Bergantung pada Docker; onboarding cukup `npm ci` + `composer install` (root dan plugin) + `npm run env:start`.

### ADR-006 — CI lint di GitHub Actions, parity dengan perintah lokal
- **Status:** Accepted.
- **Konteks:** Kualitas dasar harus terjaga sebelum merge ke `main`.
- **Keputusan:** Workflow `.github/workflows/ci.yml` menjalankan `composer lint` dan `composer static` (PHP 8.4, ADR-020), serta `npm run lint:js`, `npm run lint:style` dan `npm run build` (Node 24) pada pull request. Build berada di job `JS lint` agar ikut menjadi status check wajib. Unit test berjalan di job terpisah, `JS test`, yang juga status check wajib.
- **Konsekuensi:** PR mendapat sinyal hijau/merah yang sama dengan perintah lokal.

### ADR-007 — Konten/model diekspos ke block editor (`show_in_rest`)
- **Status:** Accepted.
- **Konteks:** Editor modern WordPress (Gutenberg) bergantung pada REST.
- **Keputusan:** CPT `guest_author` dan taxonomy `topic` didaftarkan dengan `show_in_rest => true`.
- **Konsekuensi:** Entitas langsung tersedia di editor dan REST API; perubahan skema/field ke depan perlu mempertimbangkan kompatibilitas REST.

### ADR-008 — Custom block tinggal di plugin
- **Status:** Accepted. Pengecualian terhadap ADR-001.
- **Konteks:** Custom block berisi markup dan styling, dua hal yang menurut ADR-001 milik theme. Namun block tersimpan di dalam konten post.
- **Decision:** Block sources live in `mu-plugins/pulsetech-core/blocks/<name>/`. 10up Toolkit, run in the plugin's npm workspace (`blocksDir`, `useBlockAssets`), builds them to `dist/blocks/`, and `Blocks\Registrar` registers each built `block.json`. Stylesheets are named in `block.json` (`file:./style.css`), not imported from JavaScript.
- **Alasan:** Konten tetap utuh saat theme diganti. Jika block didaftarkan theme, mengganti theme membuat block di post lama tidak dikenali editor, dan block dinamis tidak ter-render.
- **Konsekuensi:** Plugin boleh berisi markup dan styling, terbatas pada milik block itu sendiri; template dan layout halaman tetap di theme. `dist/` tidak di-commit, sehingga setiap checkout dan deploy perlu `npm run build` (tanpa build, plugin tetap jalan tetapi block tidak terdaftar). Block yang harus bisa dipakai di `post` juga perlu ditambahkan ke `AllowedBlocks`.

### ADR-009 — Perubahan markup block statis wajib disertai deprecation
- **Status:** Accepted.
- **Konteks:** Markup block statis tersimpan di dalam konten post. Jika hasil `save()` berubah, editor menandai block di post lama sebagai invalid.
- **Keputusan:** Setiap perubahan `save()` atau attribute menambah entri `deprecated` pada block terkait, dengan tes manual di PR. Aturan lengkap di [block-deprecations.md](block-deprecations.md).
- **Konsekuensi:** `deprecated.js` terus bertambah dan versi lama tidak dihapus. Konten lama baru berubah ke markup baru saat isinya diedit lalu disimpan, sehingga CSS harus tetap mendukung markup lama.

### ADR-010 — Static atau dynamic block
- **Status:** Accepted.
- **Konteks:** Judul, thumbnail, dan permalink artikel bisa berubah setelah block disimpan. Markup static akan menyimpan salinan yang basi.
- **Keputusan:** Pilih jenis block dengan tabel berikut. Block dynamic mengembalikan `null` dari `save` dan dirender oleh `render.php`; preview di editor memakai `ServerSideRender`.

| Pertanyaan | Static | Dynamic |
| --- | --- | --- |
| Konten hanya ditulis editor, tanpa data eksternal? | ✅ Hero, Callout | |
| Bergantung data yang berubah (post, term, user)? | | ✅ Spotlight, Topic Collection, Related Posts |
| Perlu cache atau query terkontrol di server? | | ✅ |
| Struktur markup sering berubah? | Risiko deprecation | ✅ Lebih aman |

- **Konsekuensi:** Block dynamic menambah kerja server di setiap request (hasil query hanya bertahan antar request bila ada object cache persisten, ADR-017) dan hanya tampil selama plugin aktif serta sudah di-build. `render.php` wajib memeriksa sendiri apakah data boleh ditampilkan dan meng-escape semua output. Perubahan markup tidak butuh deprecation, tetapi perubahan attribute tetap perlu menjaga nilai yang sudah tersimpan.

### ADR-011 — Unit test JavaScript dengan Vitest pada helper murni
- **Status:** Accepted.
- **Context:** CI needs automated tests. The tests are written for Vitest, while 10up Toolkit's test command runs Jest, so `npm run test:unit` runs `vitest run` directly.
- **Keputusan:** Pakai Vitest. Logika yang perlu dites dipisah menjadi helper murni di `utils.js` milik block, dengan test di folder `test/` di sebelahnya.
- **Konsekuensi:** Test cepat dan tidak butuh WordPress, tetapi komponen editor dan `render.php` tidak tercakup. Batas yang juga ditulis di PHP (mis. jumlah artikel Topic Collection) harus dijaga sama secara manual.

### ADR-012 — Flag penanda artikel memakai taxonomy, bukan post meta
- **Status:** Accepted. Belum ada fitur featured yang memakainya.
- **Konteks:** Penanda seperti "featured" dipakai untuk memilih artikel. `wp_postmeta.meta_value` tidak berindeks, sehingga `meta_query` membaca setiap baris dengan key tersebut.
- **Keputusan:** Penanda yang dipakai untuk memfilter query disimpan sebagai term taxonomy. Post meta dipakai untuk data yang hanya dibaca per post.
- **Konsekuensi:** Fitur featured perlu mendaftarkan taxonomy di plugin dan menyediakan kontrolnya di editor. Pengukurannya ada di [performance-report.md](performance-report.md).

### ADR-013 — Cache query menyimpan ID dan dibatalkan lewat versi
- **Status:** Digantikan ADR-017. `Cache\QueryCache` sudah dihapus; teks di bawah disimpan sebagai riwayat.
- **Konteks:** Topic Collection menjalankan query yang sama di setiap request, sedangkan hasilnya hanya berubah saat konten berubah.
- **Keputusan:** `Cache\QueryCache` menyimpan ID post, bukan objek, di group object cache `pulsetech_queries`. Setiap key memuat semua argumen yang mengubah hasil dan versi group (`wp_cache_get_last_changed`). Versi dinaikkan pada `save_post_post`, `deleted_post`, `transition_post_status`, `set_object_terms`, `deleted_term_relationships`, dan `edited_term`. Pemanggil mengambil post dengan query kedua (`post__in`) yang tetap menyaring status dan password, dan berhenti lebih dulu bila daftar ID kosong.
- **Alasan:** Menaikkan versi membatalkan semua entri sekaligus tanpa perlu tahu key mana yang terdampak. Objek yang disimpan bisa basi; ID tidak. Transient tidak dipakai karena tanpa object cache persisten ia ditulis ke `wp_options`.
- **Konsekuensi:** Tanpa object cache persisten, cache hanya hidup selama satu request, dan render pertama menambah satu query. Invalidasinya kasar: perubahan post atau term apa pun mengosongkan semua entri. Tanpa object cache persisten, perubahan lewat SQL langsung terlihat di request berikutnya. Dengan Redis (ADR-014), perubahan itu tidak terlihat sampai ada invalidasi, **termasuk status dan password**: `WP_Query` milik core juga menyimpan hasil kedua query dan objek post-nya, tanpa memakai TTL 300 detik. Ubah konten lewat API WordPress, atau jalankan `wp cache flush` sesudahnya. Hasil cache dipakai semua pengunjung, jadi query yang di-cache tidak boleh bergantung pada user.

### ADR-014 — Object cache persisten Redis untuk environment lokal
- **Status:** Accepted. Hanya lokal; konfigurasi produksi belum diputuskan.
- **Konteks:** Tanpa object cache persisten, hasil query (ADR-017) hilang di akhir setiap request.
- **Keputusan:** `.wp-env.json` memuat plugin Redis Object Cache dan mengisi `WP_REDIS_HOST` dengan `pt-redis`. Redis dijalankan manual di network wp-env, dan drop-in dipasang dengan `wp redis enable`. Tanpa drop-in, environment berjalan seperti biasa.
- **Alasan:** Redis bersifat opsional, sehingga setup dasar tidak bertambah. `host.docker.internal` tidak dipakai karena di Linux mengharuskan port Redis, yang tanpa password, terbuka di luar loopback.
- **Konsekuensi:** Setelah drop-in terpasang, situs menjawab 500 bila Redis mati; `WP_REDIS_GRACEFUL` tidak lagi berpengaruh sejak plugin 3.1.0. Container perlu dijalankan ulang secara manual (lihat README). Pengukurannya ada di [performance-report.md](performance-report.md).

### ADR-015 — Edge cache diatur lewat header HTTP, hanya untuk respons yang sama bagi semua orang
- **Status:** Accepted. Purge belum diimplementasikan.
- **Konteks:** Edge cache (Cloudflare, Fastly, WP VIP, Pantheon) bergantung pada header dari origin.
- **Keputusan:** `Http\CacheHeaders` memfilter `wp_headers` dan mengirim `public, max-age=60, s-maxage=300, stale-while-revalidate=600` untuk halaman singular, arsip, halaman post, dan front page milik pengunjung anonim. Post ber-password dan request dengan cookie `wp-postpass_` atau `comment_author_` mendapat header no-cache. `Cache-Control` yang sudah diisi pihak lain tidak ditimpa.
- **Alasan:** Ini aturan yang harus tetap berlaku saat theme diganti, jadi tempatnya di plugin. No-cache dipilih untuk respons personal, bukan sekadar tanpa header, karena sebagian shared cache tetap menyimpan respons tanpa `Cache-Control`. Post ber-password diperiksa lewat `post_password`, bukan `post_password_required()`, yang bernilai false setelah post dibuka.
- **Konsekuensi:** Tanpa purge, perubahan konten baru terlihat setelah cache kedaluwarsa. CDN harus dikonfigurasi bypass untuk cookie login, password, dan komentar. Halaman yang menampilkan data per pengunjung dari sumber lain (cookie atau session milik plugin) harus mengisi `Cache-Control` sendiri. Rancangan purge ada di [README](../README.md#cache-header-dan-purge).

### ADR-016 — REST API: izin eksplisit, input divalidasi lewat schema, output dibatasi
- **Status:** Accepted.
- **Konteks:** Endpoint bisa dipanggil siapa saja, tanpa melalui UI.
- **Keputusan:** Route plugin berada di namespace `pulsetech/v1`. Setiap route punya `permission_callback`; route publik menulis `__return_true` secara eksplisit. Argumen dideklarasikan dengan schema (`type`, `minimum`, `maximum`, `required`) tanpa `sanitize_callback` sendiri. ID resource dibaca dari URL (`get_url_params()`), bukan `$request['id']` yang bisa ditimpa query string atau body. Jumlah item dibatasi.
  - `GET /topics/<id>/articles` — publik. `per_page` 1–12 (default 6). Mengembalikan `id`, `title`, `link`, `excerpt`, `date` dari post terbit tanpa password di topic itu dan turunannya. Topic yang tidak ada menjawab 404.
  - `POST /articles/<id>/pin` — butuh `edit_post` pada post tersebut. `pinned` (boolean, wajib) menyimpan atau menghapus meta `_pt_pinned`.
- **Alasan:** `sanitize_callback` sendiri (misalnya `absint`) menggantikan sanitasi bawaan, sehingga batas di schema tidak lagi diperiksa.
- **Konsekuensi:** Argumen divalidasi sebelum `permission_callback`, jadi request anonim dengan input salah menjawab 400, bukan 401. `_pt_pinned` belum dibaca query mana pun; bila nanti dipakai untuk memfilter, pindahkan ke taxonomy (ADR-012).

### ADR-017 — Hasil query di-cache oleh core, tanpa lapisan cache sendiri
- **Status:** Accepted. Menggantikan ADR-013.
- **Konteks:** `WP_Query` milik core sudah menyimpan hasil query di object cache dan membatalkannya saat post, term, atau meta berubah. Manfaat `Cache\QueryCache` di atasnya diukur untuk Topic Collection dan `GET /pulsetech/v1/topics/<id>/articles` (Issue #54).
- **Keputusan:** `Cache\QueryCache` dihapus. Kedua pemanggil menjalankan satu `WP_Query` dengan `tax_query`.
- **Alasan:** Angka dengan → tanpa `QueryCache`, halaman Topic Collection / REST:

| Keadaan | Query | p95 latency (k6, hangat) | req/s (k6, hangat) |
| --- | --- | --- | --- |
| Tanpa Redis | 26 → 25 / 14 → 13 di setiap request | 175 → 160 ms / 102 → 96 ms | 177 → 187 / 301 → 317 |
| Redis, cache kosong | 25 → 24 / 12 → 11 | — | — |
| Redis, cache hangat | 0 → 0 / 0 → 0 | 157 → 152 ms / 96 → 95 ms | 176 → 186 / 307 → 310 |
| Redis, setelah post disimpan | 13 → 12 / 3 → 2 | — | — |
| Redis, setelah post meta berubah | 10 → 10 / 1 → 1 | — | — |

  Query tambahan berasal dari pemisahan "ambil ID" dan "ambil post": `WP_Query` kedua (`post__in`) menjalankan `SELECT ID` sendiri. Satu-satunya keuntungan `QueryCache` ada setelah post meta berubah dengan Redis: query kedua lebih murah daripada query taxonomy, sehingga waktu DB 1,3–1,4 ms dan waktu generate halaman sekitar 1 ms lebih rendah. Itu tidak sebanding dengan satu class, enam hook invalidasi, dan satu query tambahan di setiap miss. Tabel lengkapnya ada di [performance-report.md](performance-report.md#querycache-di-atas-cache-core-issue-54).
- **Konsekuensi:**
  - Tanpa object cache persisten, hasil query tidak disimpan antar request.
  - Invalidasi mengikuti core, termasuk saat post meta berubah (misalnya `_edit_lock` selama post disunting). Query taxonomy dijalankan ulang lebih sering daripada dengan `QueryCache`.
  - Dengan Redis (ADR-014), perubahan lewat SQL langsung tidak terlihat sampai ada invalidasi atau `wp cache flush`, termasuk status dan password. TTL 5 menit milik `QueryCache` dulu juga tidak melindungi dari hal ini, karena cache core tidak memakainya.
  - Tinjau ulang bila query taxonomy menjadi mahal. Angka di atas diambil dengan sekitar 1.000 post per topic.

### ADR-018 — The plugin is a must-use plugin
- **Status:** Accepted.
- **Context:** Post types, taxonomies and custom blocks that post content depends on must not be switched off by accident. 10up `wp-scaffold` keeps this code in `mu-plugins/`.
- **Decision:** The plugin lives in `mu-plugins/pulsetech-core/`. `mu-plugins/pulsetech-core-loader.php` carries the plugin header and requires `pulsetech-core/plugin.php`, because WordPress loads only the PHP files at the top of `mu-plugins`. The bootstrap still runs on `plugins_loaded`. wp-env maps `mu-plugins/` to `wp-content/mu-plugins`.
- **Consequences:** The plugin cannot be deactivated, so `plugin.php` must not fatal when `vendor/` is missing: it skips the bootstrap and shows an admin notice to users who can `activate_plugins`. The site stays up, but nothing the plugin registers is available until `composer install` runs. Activation and deactivation hooks never fire; rewrite rules are flushed with `wp rewrite flush` after a post type or taxonomy changes and on deploy.

### ADR-019 — Modules are auto-discovered with 10up/wp-framework
- **Status:** Accepted. Supersedes ADR-002 and ADR-003.
- **Context:** `wp-scaffold` loads classes through `10up/wp-framework`. Wiring each component by hand in `Plugin` differs from that.
- **Decision:** `Plugin` calls `ModuleInitialization::init_classes()` on `init` priority 8, as the scaffold does. It instantiates, without arguments, every class under `src/` that implements `ModuleInterface`. `GuestAuthor` and `Topic` extend the framework's abstract classes and override `get_options()`, so the registration arguments do not depend on framework defaults. `TENUP_FRAMEWORK_DISABLE_CLASS_CACHE` is `true` unless `wp-config.php` sets it.
- **Reason:** The framework writes its cache to `src/class-loader-cache` on production and staging. There is no deploy step that could build or clear it, the directory is not writable on every host, and a stale cache would hide new classes.
- **Consequences:**
  - A new class in `src/` runs as soon as it implements `ModuleInterface`. Return `false` from `can_register()` to keep it off.
  - Every request scans `src/`: about 1.7 ms for 7 files on the development machine, against 0.02 ms from a cache. Revisit when a deploy pipeline exists: it can build the cache and set the constant to `false`.
  - `Topic` registers before `guest_author`, because the framework loads taxonomies first. Only the order of the rewrite rules changes.
  - The plugin now has runtime Composer dependencies, so deploys run `composer install --no-dev`.

### ADR-020 — Static analysis with PHPStan
- **Status:** Accepted.
- **Context:** PHPCS checks coding standards, not types. `10up/wp-scaffold` also runs PHPStan.
- **Decision:** PHPStan at level 9 with the WordPress and deprecation rule extensions, laid out as in the scaffold (`phpstan.neon`, `phpstan/`). The files live in the plugin because the repository has no root `composer.json`. It runs with `composer static`, inside the `PHP lint` CI job so the required check names stay the same. The findings that existed at adoption are recorded in `phpstan-baseline.neon` instead of being fixed, because fixing them changes PHP logic.
- **Consequences:** New code must pass level 9. The baseline only shrinks. The theme is not analysed; add its paths when it gains PHP worth checking.

### ADR-021 — One lint configuration at the repository root
- **Status:** Accepted.
- **Context:** PHPCS lived in the plugin and skipped `scripts/` and the theme. JavaScript was linted by `wp-scripts`, and styles were not linted.
- **Decision:** `phpcs.xml`, `.eslintrc` and `stylelint.config.js` sit at the root. PHPCS and Stylelint cover `mu-plugins/` and `themes/`, ESLint the whole repository. ESLint and Stylelint use the 10up configs through 10up Toolkit. PHPCS keeps `WordPress-VIP-Go` and `PHPCompatibilityWP` on top of `10up-Default`, and its packages move to the root `composer.json`. PHPStan stays in the plugin (ADR-020). Every ignore comment carries a reason.
- **Consequences:** A checkout needs two `composer install` runs. Prettier now follows the 10up style, not the WordPress spacing style. The toolkit does not declare `terser-webpack-plugin`, so the plugin workspace does.

## 5. Status saat ini (catatan)

- `GuestAuthor` (CPT), `Topic` (taxonomy), `AllowedBlocks` (filter editor), `CacheHeaders` (header HTTP), dan `ArticlesController` (REST) are modules (ADR-019).
- `src/PostTypes/Campaign.php` masih kosong, jadi belum menjadi module. Template `page-campaign.html` di theme adalah template halaman, bukan tanda bahwa CPT `campaign` sudah ada.
- Custom block yang tersedia: `pulsetech/hero-editorial` (static; headline memakai `h2` karena template sudah menampilkan judul post sebagai `h1`), `pulsetech/callout` (static, InnerBlocks berisi paragraf dan list; style Info, Warning, Pull quote), dan `pulsetech/article-spotlight` (dynamic; satu artikel terbit tanpa password, layout card atau wide), `pulsetech/topic-collection` (dynamic; 1 sampai 12 artikel terbit tanpa password, semua atau per topic, layout card atau list, hasil query di-cache core bila ada object cache persisten), dan `pulsetech/related-posts` (dynamic; maksimal 3 artikel terbit tanpa password dengan topic yang sama persis, tanpa pengaturan).
- Theme sudah berupa block theme dengan design token, template, dan pattern; lihat [design-system.md](design-system.md).
- Unit test JavaScript (Vitest) baru mencakup helper Topic Collection. Unit test PHP dan test end-to-end belum ada.

## 6. Cara verifikasi cepat

```bash
npm ci
(cd mu-plugins/pulsetech-core && composer install)
npm run build
npm run env:start
# situs: http://localhost:8888
# admin: http://localhost:8888/wp-admin (admin / password)

composer lint
(cd mu-plugins/pulsetech-core && composer static)
npm run lint:js
npm run lint:style
npm run test:unit
```

Lint PHP/JS, build, dan unit test dijalankan CI; `env:start` adalah verifikasi runtime lokal.