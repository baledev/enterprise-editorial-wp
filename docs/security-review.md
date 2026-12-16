# Security review

Tinjauan internal atas `pulsetech-core`: endpoint REST, custom block, dan aturan PHPCS. Ini bukan penetration test pihak ketiga.

- **Tanggal:** 2026-12-10, Issue #44.
- **Environment:** wp-env lokal, single site. Permalink dibuat plain selama pengujian, karena `/wp-json/` menjawab 404 di environment ini dan editor tidak bisa menyimpan.
- **Akun uji:** contributor dan author (keduanya tanpa `unfiltered_html`) serta administrator, dengan application password. Dihapus setelah pengujian.

## 1. Ringkasan

| # | Temuan | Tingkat | Status |
| --- | --- | --- | --- |
| 1 | `id` di query string atau body mengalahkan `id` di URL pada kedua route | Rendah | Diperbaiki |
| 2 | `PostTypes/` dan `Taxonomies/` tidak dicek PHPCS | Rendah | Diperbaiki |
| 3 | Author bisa menerbitkan halaman publik `guest_author` | Rendah | Belum diubah, lihat bagian 6 |

Tidak ditemukan eksekusi script dari konten buatan contributor, dan tidak ditemukan cara melewati pemeriksaan izin.

**Temuan 1.** `$request['id']` memeriksa parameter body dan query string lebih dulu daripada parameter URL. Pada route pin, cek izin dan penulisan membaca nilai yang sama, jadi izin **tidak** bisa dilewati. Tetapi post yang diubah bisa berbeda dari yang tertulis di URL (dan di access log): `POST /articles/<A>/pin` dengan body `{"id": B}` mengubah post B. Perbaikan: `ArticlesController::url_id()` membaca `$request->get_url_params()`.

## 2. Aturan PHPCS

Root `phpcs.xml` sekarang memuat `WordPress-VIP-Go` dan memeriksa `PostTypes/` serta `Taxonomies/`.

| Temuan lint | Tindakan |
| --- | --- |
| Docblock dan format di `PostTypes/GuestAuthor.php` dan `Taxonomies/Topic.php` | Diperbaiki |
| `LowExpiryCacheTime` di `QueryCache` | Parameter `$ttl` yang tidak dipakai pemanggil dihapus; lifetime ditulis `5 * MINUTE_IN_SECONDS`. Class ini kemudian dihapus (#54) |
| `slow_db_query_tax_query` (3 tempat) | `phpcs:ignore` dengan alasan: memfilter per topic memang butuh `tax_query` |
| `PostNotIn` di Related Posts | `phpcs:ignore` dengan alasan: hanya mengecualikan satu ID |

`scripts/compare-featured-flags.php` memakai `phpcs:disable` dengan alasan di atasnya. Since #61 the ruleset also covers `scripts/` and the theme.

## 3. Review kode

| Aturan | Hasil |
| --- | --- |
| Unslash dan sanitize input | Plugin tidak membaca `$_GET` atau `$_POST`. `CacheHeaders` hanya memeriksa keberadaan cookie, tanpa membaca isinya. Argumen REST divalidasi lewat schema. |
| Intent dan capability | Satu-satunya penulisan adalah route pin, yang memeriksa `edit_post` per post. Nonce untuk cookie authentication diperiksa core REST. Plugin tidak punya form, AJAX, atau admin action sendiri. |
| Escape saat output | Lihat tabel di bawah. |
| `$wpdb->prepare` | Tidak ada SQL custom di kode runtime. `compare-featured-flags.php` hanya jalan lewat WP-CLI dan tidak menerima input. |

| `render.php` | Output |
| --- | --- |
| `article-spotlight` | Judul dan excerpt `wp_strip_all_tags` lalu `esc_html`; URL `esc_url`; class `esc_attr`; wrapper `get_block_wrapper_attributes()`; gambar dari `wp_get_attachment_image()`. |
| `topic-collection` | Sama; gambar dari `the_post_thumbnail()`. |
| `related-posts` | Sama; heading `esc_html_e`. |

`wp_get_attachment_image()`, `the_post_thumbnail()`, dan `get_block_wrapper_attributes()` meng-escape attribute-nya sendiri.

## 4. Serangan REST

`B` = `/pulsetech/v1`. Empat baris pertama adalah skenario dari #43.

| Yang dites | Request | Hasil |
| --- | --- | --- |
| Pin tanpa login | `POST B/articles/<id>/pin` | 401 `pulsetech_cannot_pin` |
| Contributor pin post orang lain | sama, sebagai contributor | 403 `pulsetech_cannot_pin`, meta tidak tersimpan |
| `per_page` berlebihan | `GET B/topics/<id>/articles?per_page=9999` | 400 `rest_invalid_param` |
| SQL injection di ID topic | `GET B/topics/1%20OR%201=1/articles` | 404 `rest_no_route` |
| `per_page` lain | `1 OR 1=1`, `-1`, `per_page[]=6` | 400 |
| SQL injection di ID artikel | `POST B/articles/1%20OR%201=1/pin` | 404 `rest_no_route` |
| `id` pengganti di body atau query | URL draft sendiri, `id` milik post lain | 200, yang diubah draft sendiri (setelah perbaikan) |
| `id` pengganti, arah sebaliknya | URL post orang lain, `id` draft sendiri | 403 (setelah perbaikan) |
| Unpin post orang lain | `pinned=false` sebagai contributor | 403 |
| `pinned` salah | `<script>alert(1)</script>`, atau tidak dikirim | 400 |
| ID bukan `post` atau tidak ada | pin `guest_author`, pin ID 99999999 | 404 |
| CSRF | cookie login tanpa `X-WP-Nonce` | 401 |
| Nonce palsu | cookie login, `X-WP-Nonce: abc` | 403 `rest_cookie_invalid_nonce` |
| Kebocoran data | daftar artikel topic berisi draft dan post ber-password | keduanya tidak muncul, untuk anonim maupun contributor |

## 5. XSS

Payload: `<script>alert(1)</script>` dan `" onmouseover="alert(1)`. Diuji di Chromium (Playwright): halaman depan dibuka sebagai pengunjung anonim, `mouseover` dikirim ke setiap elemen, lalu dihitung dialog, attribute `on*`, `<script>` berisi payload, dan link `javascript:`.

| Jalur | Yang dites | Hasil |
| --- | --- | --- |
| Diketik contributor di editor | kicker dan headline Hero | Tersimpan sebagai teks (`&lt;script&gt;`) |
| Nilai mentah di-set contributor di editor (`createBlock`) | kicker, headline, `imageUrl` Hero | Tag dibuang KSES; tanda kutip di `imageUrl` di-encode `%22` oleh `backgroundStyle()` |
| Attribute block dynamic | `postId`, `showExcerpt`, `layout`, `className`, `topicId`, `perPage` | Nilai yang tidak sesuai tipe atau enum diganti default; `className` di-escape |
| Markup tulisan tangan lewat REST | `<script>`, `onmouseover`, `<img onerror>`, `href="javascript:"` | Dibuang KSES |
| Judul, excerpt, alt gambar | tampil di Spotlight, Topic Collection, Related Posts; termasuk yang diisi administrator tanpa filter | Tag dibuang atau di-escape |
| Editor | preview contributor, lalu administrator membuka post pending | Tidak ada dialog |

Untuk semua konten di atas: 0 dialog, 0 handler, 0 script, 0 link `javascript:`.

**Kontrol:** markup tulisan tangan yang sama, disimpan administrator, memunculkan 9 dialog. Jadi pengujian ini memang mendeteksi script yang jalan. Ini perilaku WordPress untuk user dengan `unfiltered_html`, bukan celah block.

Hero dengan gambar latar yang sah, disimpan contributor, tetap valid saat dibuka lagi di editor (KSES tidak merusak markup-nya).

## 6. Risiko yang diterima atau belum dikerjakan

- **`guest_author` memakai capability `post`.** Contributor bisa membuat draft (markup berbahaya tetap dibuang KSES) dan Author bisa menerbitkan halaman publik. Kalau profil tamu hanya boleh dikelola Editor, perlu capability sendiri. Ini keputusan editorial, jadi tidak diubah di sini.
- **401 vs 404** pada route pin membuat pengunjung anonim bisa membedakan ID post yang ada dan tidak, sama seperti core.
- **Penulis bisa pin post sendiri** karena syaratnya `edit_post`. `_pt_pinned` belum dibaca query mana pun; tinjau lagi syaratnya sebelum dipakai untuk menaikkan artikel.
- **`imageUrl` Hero tidak dibatasi** ke Media Library, sehingga penulis bisa memakai gambar dari host lain. Editor perlu memeriksanya saat review.
- **Belum dicakup:** rate limiting, Content-Security-Policy, plugin pihak ketiga, dan konfigurasi server produksi.

## New blocks of the design (Issue #100)

Reviewed on 2026-12-17 on the wp-env `tests` instance, with a temporary contributor, author and administrator (application passwords). The accounts and posts were deleted afterwards. Covers what epic #85 added: Ad Slot, Author Bio, Headline Ticker, Table of Contents, TL;DR, the new Topic Collection layouts and attributes, the flag taxonomy and the topic colour.

No script from a contributor or author ran, and no permission check could be bypassed.

| Tested | Result |
| --- | --- |
| Ad code from a contributor and an author: `<script>`, `<img onerror>`, `<svg onload>`, `javascript:` in `iframe` and link, `onmouseover` | Removed by KSES on save; nothing dangerous on the anonymous page |
| Control: `<script>` ad code saved by an administrator | Runs, as intended ([ADR 0005](adr/0005-ad-code-is-a-filtered-block-attribute.md)) |
| Ad code and slot of a wrong type or value | Replaced by the defaults |
| Block renderer route for Ad Slot | 401 anonymous; a contributor gets the markup back as JSON, which does not execute |
| Payloads in title, excerpt, H2 text and anchor, TL;DR, code block, ticker label, author name and bio | Escaped or removed |
| Chromium on those pages, Home and search, with `mouseover` sent to every element | 0 dialogs, 0 `on*` attributes, 0 `javascript:` links; the control page opened a dialog |
| Ticker `count=9999`, collection `perPage=9999`, `headingLevel=99`, unknown `layout`, `flag`, `topicId` | Clamped to 10 and 12 items, or the default |
| `?feed-page=` negative, text, very large, array, SQL | 200, no PHP or database error |
| Draft and password posts in ticker, collections, related articles, table of contents | No content shown. Topic archives list a password post as "Protected: title", which is core behaviour |
| Author Bio | No email address in the output |
| Contributor and author: create or delete a flag, set a topic colour | 403 |
| Invalid topic colour from an administrator | Stored as empty |
| REST pin route again | Anonymous 401, another user's post 403, `per_page=9999` 400, non-numeric topic 404 `rest_no_route` |
| `Cache-Control` | Public for anonymous visitors, `no-store` when logged in |

**Accepted:** anyone who can publish can flag their own article `featured`, `opinion` or `tutorial`, and a featured one reaches the front page. A contributor's flag waits for an editor's review. Restrict `assign_terms` in `Taxonomies\Flag` if only editors should choose.

Not covered: multisite, rate limiting, Content-Security-Policy, third-party ad or newsletter scripts, and the production server.
