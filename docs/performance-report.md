# Laporan performa

Hasil akhir minggu 5 (Issue #45) ada di bagian pertama. Bagian sesudahnya adalah catatan per langkah: baseline (Issue #38), audit query (#39), object cache Redis (#41), dan `QueryCache` (#54). Angka "After" di bagian pertama diukur saat `QueryCache` masih ada; class itu sudah dihapus setelah pengukuran #54. Angka lokal bukan angka produksi: yang bermakna hanya perbandingan pada mesin, data, perintah, dan sesi yang sama.

## Hasil akhir: before / after (Issue #45)

- **Before:** kode saat baseline #38 (commit `e44fe48`), tanpa Redis.
- **After:** kode akhir minggu 5 (commit `a7913d2`), dengan Redis.

Keduanya diukur ulang di sesi yang sama dengan data, URL, dan script k6 yang sama dengan #38, sebagai pengunjung anonim. Angka di bagian #38 tidak dipakai sebagai "Before", karena kecepatan mesin bergeser antar sesi.

| URL | Metrik | Before | After | Hasil |
| --- | --- | --- | --- | --- |
| Arsip topic | Jumlah query | 29 | 0 | Hilang saat cache hangat |
| Arsip topic | Waktu DB | 10,2 ms | 0 ms | Hilang saat cache hangat |
| Arsip topic | Memory puncak | 4,8 MB | 4,8 MB | Tetap |
| Arsip topic | p95 latency | 185 ms (184–187) | 170 ms (168–173) | Turun sekitar 8% |
| Arsip topic | req/s | 163 (162–163) | 161 (161–162) | Tidak membaik |
| Halaman Topic Collection | Jumlah query | 31 | 0 | Hilang saat cache hangat |
| Halaman Topic Collection | Waktu DB | 9,7 ms | 0 ms | Hilang saat cache hangat |
| Halaman Topic Collection | Memory puncak | 4,7 MB | 4,6 MB | Tetap |
| Halaman Topic Collection | p95 latency | 156 ms (152–171) | 151 ms (146–156) | Tidak berarti (rentang tumpang tindih) |
| Halaman Topic Collection | req/s | 189 (180–192) | 188 (184–191) | Tetap |

p95 dan req/s adalah median 3 run k6 (20 VU, 30 detik), dengan rentang di dalam kurung. Query, waktu DB, dan memory adalah median 5 request tunggal setelah dua request pemanasan. Semua run menjawab 200 tanpa redirect, dan tidak ada slow query (> 50 ms).

**Intinya:** query database hilang pada halaman yang sudah hangat, tetapi throughput tidak naik.

### Memisahkan efek kode dan Redis

Kode akhir juga diukur tanpa Redis. Ketiga keadaan diselang-seling (A–C–B, B–C–A, A–C–B).

| URL | Metrik | Before | Kode akhir tanpa Redis | Kode akhir dengan Redis |
| --- | --- | --- | --- | --- |
| Arsip topic | Jumlah query | 29 | 29 | 0 |
| Arsip topic | Waktu generate halaman | 57 ms | 53 ms | 51 ms |
| Arsip topic | p95 latency | 185 ms (184–187) | 180 ms (178–180) | 170 ms (168–173) |
| Arsip topic | req/s | 163 (162–163) | 165 (163–165) | 161 (161–162) |
| Halaman Topic Collection | Jumlah query | 31 | 30 | 0 |
| Halaman Topic Collection | Waktu generate halaman | 46 ms | 45 ms | 44 ms |
| Halaman Topic Collection | p95 latency | 156 ms (152–171) | 152 ms (149–160) | 151 ms (146–156) |
| Halaman Topic Collection | req/s | 189 (180–192) | 191 (187–193) | 188 (184–191) |

Waktu generate halaman dari request tunggal berisik: keadaan "Before" yang diukur dua kali memberi 53 dan 57 ms di arsip. Selisih beberapa milidetik di baris itu tidak bisa dibaca sebagai perbaikan.

### Cache kosong

Request pertama setelah Redis dikosongkan (`flushall`), median 5 request:

| URL | Metrik | Tanpa Redis | Redis kosong | Redis hangat |
| --- | --- | --- | --- | --- |
| Arsip topic | Jumlah query | 29 | 29 | 0 |
| Arsip topic | Waktu generate halaman | 53 ms | **72 ms** | 51 ms |
| Halaman Topic Collection | Jumlah query | 30 | 30 | 0 |
| Halaman Topic Collection | Waktu generate halaman | 45 ms | **63 ms** | 44 ms |

Saat cache kosong, Redis membuat halaman lebih lambat sekitar 35–40%: semua query tetap jalan, ditambah biaya menulis hasilnya ke Redis. Ini kasus terburuk, karena `flushall` mengosongkan seluruh object cache, bukan hanya hasil query.

### Trade-off

**Perubahan query (#39, #40)**

- Priming term cache yang tidak dipakai dimatikan, kecuali permalink memakai `%category%`. Hematnya 2 query per block saat cache kosong, dengan syarat tambahan di `render.php` yang harus dijaga bila markup mulai menampilkan term.
- Tidak membaik: latency dan throughput tidak berubah. Query yang dihemat terlalu murah pada data ini.
- Tanpa Redis, halaman Topic Collection sekarang 30 query. Sesudah #39 angkanya 29: pemisahan menjadi "ambil ID" lalu "ambil post" di #40 menambah 1 query bila tidak ada object cache persisten.
- Flag featured sebagai taxonomy lebih murah daripada post meta ([audit di bawah](#audit-query-issue-39)), tetapi belum ada query runtime yang memakainya, jadi tidak ada efek pada angka di atas.

**`QueryCache` (#40)**

- Invalidasi memakai satu versi untuk seluruh group: sederhana dan tidak ada daftar key yang perlu dilacak, tetapi perubahan pada satu post membuang semua entry. Di redaksi yang sering menyimpan, hit ratio akan lebih rendah daripada yang diukur di sini (data diam).
- Entry lama tidak dihapus, hanya kedaluwarsa setelah 5 menit.
- Manfaatnya di atas cache `WP_Query` bawaan core diukur di [#54](#querycache-di-atas-cache-core-issue-54): tidak berarti, sehingga `QueryCache` dihapus.

**Redis (#41)**

- Menghilangkan query pada halaman hangat, sehingga mengurangi beban database. Di mesin ini hal itu tidak terlihat di throughput.
- Biayanya: satu service tambahan yang harus dijalankan dan dipantau, request dengan cache kosong lebih lambat, dan latency p95 hanya turun sedikit.
- Dugaan (belum diukur terpisah): waktu DB hanya sekitar 10 ms dari sekitar 50 ms, database ada di mesin yang sama, dan penghematannya habis untuk mengambil sekitar seribu objek lewat Predis, client yang ditulis dalam PHP. Hasil bisa berbeda dengan database terpisah, database yang sibuk, atau client PhpRedis.

**Cache header (#42)**

- **Tidak berpengaruh pada angka k6 di atas.** wp-env tidak punya CDN atau page cache, dan k6 tidak menyimpan respons, jadi setiap request tetap sampai ke PHP. Manfaatnya belum terukur; yang diverifikasi hanya header-nya.
- Biayanya saat ada CDN: perubahan konten bisa terlambat terlihat sampai 5 menit (lebih lama dengan `stale-while-revalidate`), purge belum diimplementasikan, dan CDN wajib bypass untuk cookie login, password post, dan komentar ([README](../README.md#cache-headers-and-purging)).

### Definition of done minggu 5

Diperiksa ulang pada kode akhir, 2026-12-10, dengan Redis aktif untuk pengujian runtime.

| Syarat | Hasil | Bukti |
| --- | --- | --- |
| Tidak ada `posts_per_page => -1` atau `meta_query` tanpa alasan | Lulus | Pencarian di plugin dan theme. Semua `posts_per_page` dibatasi. Satu-satunya `meta_query` ada di `compare-featured-flags.php`, objek perbandingan #39 |
| `composer lint` dengan VIP lulus | Lulus | Exit 0 |
| Cache terinvalidasi saat post dan term berubah | Lulus | Lihat di bawah |
| Setiap endpoint lolos skenario serangan | Lulus | Lihat di bawah |
| Tes XSS lulus | Lulus | Lihat di bawah |

- **Invalidasi:** halaman Topic Collection dan `GET /pulsetech/v1/topics/<id>/articles` diminta sebelum dan sesudah tiap perubahan. Keduanya langsung mengikuti: terbit, ubah judul, jadi draft, terbit lagi, diberi dan dilepas password, ganti topic, `wp_remove_object_terms()`, term dipindah menjadi anak `ai` dan dikeluarkan lagi, trash, pulihkan, dan hapus permanen.
- **REST:** pin anonim 401; contributor pin post orang lain 403, juga dengan `id` pengganti di body; `per_page=9999` 400; SQL injection di ID topic dan artikel 404; `pinned` bukan boolean 400; draft dan post ber-password tidak muncul di daftar publik.
- **Cache header:** publik untuk front page, singular, dan arsip anonim; tidak publik untuk user login, preview, pencarian, dan post ber-password.
- **XSS:** `<script>alert(1)</script>` dan `" onmouseover="alert(1)` dikirim contributor lewat REST ke judul, excerpt, kicker dan headline Hero (mentah dan ter-escape), serta attribute block dynamic, lalu diterbitkan. Di Chromium headless: 0 dialog, 0 attribute `on*`, 0 script berisi payload, 0 link `javascript:`. Halaman kontrol buatan administrator memunculkan dialog, jadi script yang jalan memang terdeteksi. Jalur lewat UI editor dari [security review](security-review.md#5-xss) (mengetik, `createBlock`, preview) tidak diulang.

## Baseline dan catatan per langkah

### Baseline (#38) dan audit query (#39)

Kolom **Baseline #38** adalah angka awal. Mesin sedang lebih cepat saat #39 diukur, walaupun datanya sama, sehingga kode sebelum perubahan diukur ulang. Efek perubahan #39 dibaca dari dua kolom terakhir saja.

URL yang diukur:

- **Arsip topic:** `/index.php/topic/ai/` — Query Loop milik theme, 12 artikel.
- **Halaman Topic Collection:** `/index.php/topic-collection-baseline/` — block `pulsetech/topic-collection`, topic `ai`, 12 artikel.

#### k6 (20 VU selama 30 detik)

Median dari 3 run; rentang ketiganya ada di dalam kurung.

| URL | Metrik | Baseline #38 | Sebelum #39 | Sesudah #39 |
| --- | --- | --- | --- | --- |
| Arsip topic | p95 latency | 233 ms (204–259) | 177 ms (177–179) | 183 ms (174–184) |
| Arsip topic | req/s | 138 (129–147) | 165 (165–166) | 164 (162–167) |
| Halaman Topic Collection | p95 latency | 177 ms (174–181) | 155 ms (153–155) | 148 ms (148–154) |
| Halaman Topic Collection | req/s | 175 (174–176) | 190 (190–190) | 193 (192–194) |

Run sebelum dan sesudah #39 dijalankan berselang-seling (sebelum–sesudah, sesudah–sebelum, sebelum–sesudah) agar pergeseran kondisi mesin mengenai keduanya. Rentang keduanya bertumpang tindih atau hanya berbeda beberapa persen: **tidak ada perubahan latency atau throughput yang berarti**. Arsip topic tidak melewati kode yang diubah.

Semua request menjawab 200 tanpa redirect.

#### Query Monitor (satu request, tanpa beban)

Median dari 5 request setelah satu request pemanasan.

| URL | Metrik | Baseline #38 | Sebelum #39 | Sesudah #39 |
| --- | --- | --- | --- | --- |
| Arsip topic | Jumlah query | 29 | 29 | 29 |
| Arsip topic | Waktu DB | 9,6 ms | 9,8 ms | 9,8 ms |
| Arsip topic | Waktu generate halaman | 51 ms | 52 ms | 52 ms |
| Arsip topic | Memory puncak | 4,8 MB | 4,8 MB | 4,8 MB |
| Arsip topic | Slow query (> 50 ms) | 0 | 0 | 0 |
| Halaman Topic Collection | Jumlah query | 31 | 31 | 29 |
| Halaman Topic Collection | Waktu DB | 10,6 ms | 10,3 ms | 9,7 ms |
| Halaman Topic Collection | Waktu generate halaman | 46 ms | 45 ms | 45 ms |
| Halaman Topic Collection | Memory puncak | 4,7 MB | 4,7 MB | 4,6 MB |
| Halaman Topic Collection | Slow query (> 50 ms) | 0 | 0 | 0 |

Tidak ada slow query pada ukuran data ini. Query paling lambat di kedua URL adalah daftar artikel `ai` (sekitar 1,7 ms), yang mengurutkan hasil join taxonomy berdasarkan `post_date`. Di arsip, query itu juga memakai `SQL_CALC_FOUND_ROWS` untuk pagination.

## Object cache Redis (Issue #41)

Kode, data, dan mesin sama; yang dibedakan hanya drop-in `object-cache.php` (`wp redis enable` atau `disable`). Angka tanpa Redis diukur ulang di sesi yang sama, jadi bandingkan dua kolom di setiap tabel, bukan dengan tabel #38/#39.

### Panel Object Cache Query Monitor

Redis dikosongkan (`flushall`), lalu URL diminta dua kali.

| URL | Request | Hit | Miss | Hit ratio | Query database |
| --- | --- | --- | --- | --- | --- |
| Arsip topic | pertama | 1.248 | 209 | 85,7% | 29 |
| Arsip topic | kedua | 1.334 | 88 | **93,8%** | 0 |
| Halaman Topic Collection | pertama | 847 | 116 | 88,0% | 30 |
| Halaman Topic Collection | kedua | 907 | 38 | **96,0%** | 0 |

Tanpa Redis, Query Monitor tidak menampilkan hit ratio karena tidak ada object cache persisten, dan request kedua tetap menjalankan 29 dan 30 query. Hit ratio request pertama sudah tinggi karena banyak data diminta berulang dalam request yang sama.

### Satu request, tanpa beban

Median dari 5 request setelah dua request pemanasan.

| URL | Metrik | Tanpa Redis | Dengan Redis |
| --- | --- | --- | --- |
| Arsip topic | Jumlah query | 29 | 0 |
| Arsip topic | Waktu DB | 10,0 ms | 0 ms |
| Arsip topic | Waktu generate halaman | 53 ms | 53 ms |
| Arsip topic | Memory puncak | 4,9 MB | 5,0 MB |
| Halaman Topic Collection | Jumlah query | 30 | 0 |
| Halaman Topic Collection | Waktu DB | 10,2 ms | 0 ms |
| Halaman Topic Collection | Waktu generate halaman | 46 ms | 46 ms |
| Halaman Topic Collection | Memory puncak | 4,7 MB | 4,9 MB |

Tidak ada slow query pada request yang sudah hangat.

### k6 (20 VU selama 30 detik)

Median dari 3 run; rentang ketiganya ada di dalam kurung. Run tanpa dan dengan Redis diselang-seling.

| URL | Metrik | Tanpa Redis | Dengan Redis |
| --- | --- | --- | --- |
| Arsip topic | p95 latency | 189 ms (178–191) | 176 ms (172–178) |
| Arsip topic | req/s | 160 (160–161) | 163 (160–163) |
| Halaman Topic Collection | p95 latency | 159 ms (158–164) | 152 ms (151–154) |
| Halaman Topic Collection | req/s | 187 (184–190) | 186 (185–188) |

### Kesimpulan

- Redis menghilangkan semua query database pada halaman yang sudah hangat.
- Waktu generate halaman tidak turun, throughput tidak berubah, dan p95 hanya turun beberapa persen. Dugaan (belum diukur terpisah): query di sini murah (sekitar 10 ms, database di mesin yang sama), dan penghematannya habis untuk mengambil sekitar seribu objek dari Redis lewat Predis, client yang ditulis dalam PHP.
- Arsip topic tidak memakai `QueryCache` dan tetap turun ke 0 query, karena `WP_Query` milik core juga menyimpan hasilnya di object cache. Manfaat tambahan `QueryCache` (#40) diukur di [#54](#querycache-di-atas-cache-core-issue-54).

## `QueryCache` di atas cache core (Issue #54)

- **Dengan:** `main` pada commit `0367d5f`.
- **Tanpa:** `QueryCache` dihapus; Topic Collection dan route REST menjalankan satu `WP_Query` dengan `tax_query`. Inilah kode sekarang.

Data, mesin, dan software sama dengan [kondisi pengujian](#kondisi-pengujian). Kedua varian diukur di sesi yang sama dan diselang-seling, dengan dan tanpa drop-in Redis. Output keduanya sama: JSON identik byte demi byte, dan halaman berisi 12 artikel yang sama. Urutan di halaman bisa berbeda di antara post data uji yang `post_date`-nya persis sama.

### Satu request, tanpa beban

Median dari 40 request per sel (4 ronde × 10); p95 adalah p95 dari 40 request berurutan, diukur di client. req/s tidak dicatat untuk keadaan ini karena request dikirim satu per satu, dan di bawah beban cache langsung menjadi hangat.

- **Cache kosong:** `wp_cache_flush()` sebelum setiap request.
- **Setelah post disimpan:** request pertama setelah `wp_update_post()` pada sebuah draft.
- **Setelah post meta berubah:** request pertama setelah `update_post_meta()` pada draft yang sama. Ditambahkan karena core membatalkan cache query-nya saat meta berubah, sedangkan `QueryCache` tidak.

Tanpa Redis tidak ada yang bertahan antar request, jadi keempat keadaan setara.

#### Halaman Topic Collection

| Keadaan | Metrik | Tanpa Redis, dengan | Tanpa Redis, tanpa | Redis, dengan | Redis, tanpa |
| --- | --- | --- | --- | --- | --- |
| Cache kosong | Jumlah query | 26 | 25 | 25 | 24 |
| Cache kosong | Waktu DB | 9,7 ms | 8,7 ms | 8,0 ms | 8,7 ms |
| Cache kosong | Waktu generate halaman | 43 ms | 40 ms | 57 ms | 61 ms |
| Cache kosong | p95 latency | 49 ms | 51 ms | 70 ms | 104 ms |
| Cache hangat | Jumlah query | 26 | 25 | 0 | 0 |
| Cache hangat | Waktu DB | 9,7 ms | 8,6 ms | 0 ms | 0 ms |
| Cache hangat | Waktu generate halaman | 42 ms | 40 ms | 40 ms | 40 ms |
| Cache hangat | p95 latency | 51 ms | 50 ms | 58 ms | 50 ms |
| Setelah post disimpan | Jumlah query | 26 | 25 | 13 | 12 |
| Setelah post disimpan | Waktu DB | 8,3 ms | 8,3 ms | 5,2 ms | 5,1 ms |
| Setelah post disimpan | Waktu generate halaman | 38 ms | 38 ms | 46 ms | 46 ms |
| Setelah post disimpan | p95 latency | 44 ms | 45 ms | 59 ms | 56 ms |
| Setelah post meta berubah | Jumlah query | 26 | 25 | 10 | 10 |
| Setelah post meta berubah | Waktu DB | 8,7 ms | 8,0 ms | 3,4 ms | 4,7 ms |
| Setelah post meta berubah | Waktu generate halaman | 39 ms | 38 ms | 45 ms | 45 ms |
| Setelah post meta berubah | p95 latency | 47 ms | 43 ms | 52 ms | 65 ms |

#### `GET /pulsetech/v1/topics/<id>/articles?per_page=12`

| Keadaan | Metrik | Tanpa Redis, dengan | Tanpa Redis, tanpa | Redis, dengan | Redis, tanpa |
| --- | --- | --- | --- | --- | --- |
| Cache kosong | Jumlah query | 14 | 13 | 12 | 11 |
| Cache kosong | Waktu DB | 5,3 ms | 4,8 ms | 4,5 ms | 4,2 ms |
| Cache kosong | Waktu generate halaman | 23 ms | 23 ms | 36 ms | 33 ms |
| Cache kosong | p95 latency | 28 ms | 34 ms | 45 ms | 38 ms |
| Cache hangat | Jumlah query | 14 | 13 | 0 | 0 |
| Cache hangat | Waktu DB | 5,3 ms | 4,8 ms | 0 ms | 0 ms |
| Cache hangat | Waktu generate halaman | 24 ms | 23 ms | 23 ms | 23 ms |
| Cache hangat | p95 latency | 34 ms | 29 ms | 27 ms | 28 ms |
| Setelah post disimpan | Jumlah query | 14 | 13 | 3 | 2 |
| Setelah post disimpan | Waktu DB | 5,4 ms | 4,8 ms | 2,5 ms | 2,1 ms |
| Setelah post disimpan | Waktu generate halaman | 24 ms | 23 ms | 27 ms | 25 ms |
| Setelah post disimpan | p95 latency | 29 ms | 34 ms | 34 ms | 33 ms |
| Setelah post meta berubah | Jumlah query | 14 | 13 | 1 | 1 |
| Setelah post meta berubah | Waktu DB | 5,3 ms | 5,0 ms | 0,5 ms | 1,9 ms |
| Setelah post meta berubah | Waktu generate halaman | 23 ms | 23 ms | 23 ms | 24 ms |
| Setelah post meta berubah | p95 latency | 31 ms | 35 ms | 33 ms | 28 ms |

### k6, cache hangat (20 VU selama 30 detik)

Median dari 3 run; rentang ketiganya ada di dalam kurung. Semua check lulus.

| URL | Metrik | Tanpa Redis, dengan | Tanpa Redis, tanpa | Redis, dengan | Redis, tanpa |
| --- | --- | --- | --- | --- | --- |
| Halaman Topic Collection | p95 latency | 175 ms (167–238) | 160 ms (157–172) | 157 ms (152–181) | 152 ms (149–161) |
| Halaman Topic Collection | req/s | 177 (145–179) | 187 (180–188) | 176 (169–185) | 186 (178–188) |
| Route REST | p95 latency | 102 ms (96–107) | 96 ms (89–97) | 96 ms (94–97) | 95 ms (94–111) |
| Route REST | req/s | 301 (294–306) | 317 (311–326) | 307 (306–315) | 310 (282–311) |

### Query tambahan tanpa Redis

Dikonfirmasi dengan membandingkan daftar SQL kedua varian. Dengan `QueryCache` ada dua `WP_Query`: query taxonomy untuk mengambil ID, lalu query `post__in` yang menjalankan `SELECT ID ... WHERE ID IN (...)` sendiri sebelum memuat objek post. Tanpa `QueryCache`, hanya query pertama yang ada. Selisihnya tepat satu query di setiap request yang tidak kena cache.

### Keputusan: dihapus

- Pada cache hangat, jumlah query sama (0), karena core sudah menyimpan hasil query.
- Pada setiap miss, dan di setiap request tanpa Redis, `QueryCache` menambah satu query.
- Satu-satunya keuntungannya setelah post meta berubah dengan Redis: waktu DB 1,3–1,4 ms lebih rendah dan waktu generate halaman sekitar 1 ms lebih rendah, dengan jumlah query yang sama.
- Selisih p95 dan req/s kecil. Rentangnya tumpang tindih di halaman; hanya route REST tanpa Redis yang jelas lebih cepat tanpa `QueryCache`. p95 request tunggal berisik: pada cache kosong dengan Redis, halaman memberi 70 → 104 ms sedangkan route REST memberi 45 → 38 ms, berlawanan arah. Angka itu tidak dipakai untuk memutuskan.

Konsekuensinya dicatat di [ADR-017](architecture.md).

Perubahan konten diperiksa ulang pada kode tanpa `QueryCache` dengan Redis aktif. Halaman dan route REST langsung mengikuti: draft, terbit, ubah judul, jadi draft, diberi dan dilepas password, ganti topic, term dipindah menjadi anak `ai` dan dikeluarkan lagi, `wp_remove_object_terms()`, trash, pulihkan, dan hapus permanen.

## Audit query (Issue #39)

| Query | Keputusan |
| --- | --- |
| Topic Collection, `WP_Query` | **Diubah:** term cache hanya diprime bila permalink memakai `%category%`. Sudah dibatasi 1–12 dan `no_found_rows`. Objek post penuh dan meta cache dipakai (judul, excerpt, thumbnail). |
| Related Posts, `WP_Query` | **Diubah:** sama seperti di atas. Sudah dibatasi 3 dan `no_found_rows`. |
| Related Posts, `wp_get_post_terms` | Tetap: sudah `fields => ids`. |
| Article Spotlight, `get_post` | Tetap: satu post berdasarkan ID. |
| `update_post_thumbnail_cache` di dua block | Tetap: mencegah satu query per thumbnail. |
| Picker artikel di editor (`per_page` 10) | Tetap: dibatasi. REST selalu menghitung total, tidak bisa dimatikan dari client. |
| Picker topic di editor (`per_page` 100) | Tetap: batas maksimum REST, hanya `id` dan `name`. Di atas 50, tetapi picker ini tidak punya pagination. |
| Query Loop di `archive.html` dan `index.html` | Tetap: main query, 12 per halaman. Total memang dibutuhkan untuk pagination. |
| Block navigation di `header.html` | Tetap: belum ada menu yang diatur, sehingga core menampilkan Page List yang memuat **semua** halaman terbit. Jumlah halaman kecil dan dikelola editor. Perlu diatur menu eksplisit bila halaman bertambah banyak. |
| `seed-topics.php`, `get_posts` | **Diubah:** `posts_per_page => -1` diganti batch 100. |

Tidak ada `meta_query` atau `orderby => rand` di plugin dan theme, selain `meta_query` di `compare-featured-flags.php` yang memang menjadi objek perbandingan.

Hasil perubahan, diukur per block dengan object cache kosong: Topic Collection turun dari 6 ke 4 query dan Related Posts dari 9 ke 7, dengan HTML yang identik. Dengan permalink `%category%` jumlahnya tetap 6 dan 9; tanpa syarat tersebut Topic Collection akan naik menjadi 17.

## Flag featured: post meta atau taxonomy

12 artikel featured terbaru dari 5.057 post, 1.011 di antaranya featured. Waktu adalah median 30 kali eksekusi SQL buatan `WP_Query`.

| Skenario | Query | Post meta | Taxonomy |
| --- | --- | --- | --- |
| Meta hanya ada di post featured | 12 terbaru | 2,7 ms, 1.011 baris meta | 1,5 ms, 1.011 baris relasi |
| Meta hanya ada di post featured | 12 terbaru + total | 2,6 ms, 1.011 baris | 1,5 ms, 1.011 baris |
| Meta ada di semua post (`0` atau `1`) | 12 terbaru | 6,5 ms, 5.057 baris | 1,5 ms, 1.011 baris |
| Meta ada di semua post (`0` atau `1`) | 12 terbaru + total | 5,8 ms, 12.500 baris (full scan `wp_postmeta`) | 1,6 ms, 1.011 baris |

Taxonomy lebih baik karena:

- `meta_value` bertipe `longtext` dan tidak berindeks. Index `meta_key` hanya menemukan baris menurut nama key, lalu setiap baris harus dibaca untuk memeriksa nilainya, termasuk post yang tidak featured.
- Pada taxonomy hanya post featured yang punya baris relasi, dan index `term_taxonomy_id` sudah memuat `object_id` (`Using index`), sehingga baris tabelnya tidak perlu dibaca.

Batasnya: kedua versi tetap `Using temporary; Using filesort`, jadi biaya taxonomy juga tumbuh mengikuti **jumlah post featured**. Yang tidak ikut menambah biayanya adalah post yang tidak featured. Selisih pada data ini masih hitungan milidetik. Keputusannya dicatat di [ADR-012](architecture.md).

## Kondisi pengujian

### Data

| Item | Jumlah |
| --- | --- |
| Post terbit | 5.057 (5.000 hasil `post generate`, 57 sudah ada) |
| Post dengan `_pt_featured = 1` | 1.011 |
| Topic `ai` / `cloud` / `data` / `devops` / `security` | 1.012 / 1.011 / 1.010 / 1.010 / 1.010 |
| Topic lain yang sudah ada (`teknologi`) | 4 |
| `posts_per_page` | 12 |

Pada instalasi baru jumlah post sedikit berbeda (5.000 ditambah post bawaan).

Post hasil generate tidak punya isi, excerpt, maupun featured image, dan tanggal terbitnya banyak yang sama. Halaman nyata akan lebih berat daripada yang diukur di sini.

### Mesin dan software

| Item | Nilai |
| --- | --- |
| CPU | Intel Core i5-10400F, 12 thread |
| RAM | 11 GiB (batas WSL2) |
| OS | Ubuntu 26.04.1 di WSL2, kernel 6.18 |
| Container runtime | Podman 5.7.0 (dipanggil lewat perintah `docker`) |
| WordPress / PHP / MariaDB | 7.2 / 8.2.36 / 12.3.4 |
| Cache | OPcache aktif; tanpa page cache. Object cache persisten hanya pada kolom "Dengan Redis" |
| Konfigurasi | `WP_DEBUG` dan `SCRIPT_DEBUG` aktif (dari `.wp-env.json`) |
| Alat | k6 2.4.0, Query Monitor 4.2.0 |
| Object cache (#41) | Redis 7.4.12, Redis Object Cache 3.1.1, client Predis 2.4.1 |

k6, web server, dan database berjalan di mesin yang sama, jadi ketiganya berbagi CPU.

## Cara mengulang

Semua perintah dijalankan dari root repo.

### 1. Siapkan data

Setelah setup di [README](../README.md) (termasuk aktivasi theme dan `posts_per_page 12`):

```bash
npm run wp -- post generate --count=5000 --post_type=post
npm run wp -- eval-file wp-content/mu-plugins/pulsetech-core/scripts/seed-topics.php
npm run wp -- rewrite structure '/index.php/%postname%/'
```

- Seed script aman dijalankan berulang: post yang sudah punya topic tidak diubah, dan halaman `topic-collection-baseline` hanya dibuat sekali.
- Awalan `/index.php/` dipakai karena wp-env di sini tidak punya `.htaccess`; tanpa awalan itu URL menjawab 404.

### 2. k6

Query Monitor dimatikan selama load test supaya overhead-nya tidak ikut terukur. `wp-content/db.php` juga tidak boleh terpasang (lihat langkah 3).

```bash
npm run wp -- plugin deactivate query-monitor.latest-stable

# Ulangi 3 kali untuk TARGET=archive, TARGET=page, dan TARGET=rest.
docker run --rm -i --network host grafana/k6 run -e TARGET=archive - < loadtest.js

npm run wp -- plugin activate query-monitor.latest-stable
```

Sebelum run pertama tiap URL, URL tersebut dipanaskan dengan 5 request. Dengan Docker Desktop, bila `localhost` tidak terjangkau, hapus `--network host` dan tambahkan `-e BASE_URL=http://host.docker.internal:8888`.

### 3. Query Monitor

Pasang drop-in `db.php` agar semua query tercatat, lalu buat cookie autentikasi Query Monitor. Dengan cookie itu panel tersedia tanpa login, sehingga admin bar tidak ikut menambah query.

```bash
npx wp-env run wordpress sudo ln -s plugins/query-monitor.latest-stable/wp-content/db.php wp-content/db.php

COOKIE=$(npm run -s wp -- eval 'echo "QM" . "C:wp-query_monitor_" . COOKIEHASH . "=" . rawurlencode( wp_generate_auth_cookie( 1, time() + HOUR_IN_SECONDS, "logged_in" ) ) . ":END";' | grep -o 'QMC:.*:END' | sed 's/^QMC://; s/:END$//')

# Ulangi dengan URL=http://localhost:8888/index.php/topic-collection-baseline/
URL=http://localhost:8888/index.php/topic/ai/
curl -s -o /dev/null -b "$COOKIE" "$URL"
for i in 1 2 3 4 5; do
  curl -s -b "$COOKIE" "$URL" | python3 -c '
import json, re, sys
data = json.loads(re.search(r"var QueryMonitorData = (.*?);\s*(?://# sourceURL=\S+\s*)?</script>", sys.stdin.read(), re.S).group(1))["data"]
db, page = data["db_queries"]["data"], data["overview"]["data"]
print("queries", db["total_qs"], "db_ms", round(sum(r["ltime"] for r in db["rows"]) * 1000, 2), "page_ms", round(page["time_taken"] * 1000, 1), "memory_mb", round(page["memory"] / 1048576, 1), "slow", len(db["expensive"] or []))
'
done

npx wp-env run wordpress sudo rm wp-content/db.php
```

### 4. Perbandingan flag featured

```bash
npm run wp -- eval-file wp-content/mu-plugins/pulsetech-core/scripts/compare-featured-flags.php
```

Mencetak SQL, `EXPLAIN`, `ANALYZE`, dan waktu kedua versi. Taxonomy, term, dan baris meta `0` yang dibuat hanya ada selama script berjalan. Jangan jalankan di database selain database lokal.

### 5. Redis

Angka #38 dan #39 diukur tanpa Redis; matikan dengan `redis disable` sebelum mengulangnya. Untuk perbandingan #41, siapkan Redis sesuai [README](../README.md#redis-optional), lalu jalankan langkah 2 dan 3 pada kedua keadaan:

```bash
npx wp-env run wordpress sudo chmod o+w wp-content
npm run wp -- redis disable   # ukur tanpa Redis
npm run wp -- redis enable    # ukur dengan Redis
npx wp-env run wordpress sudo chmod o-w wp-content
```

Untuk hit ratio di langkah 3, jalankan `docker exec pt-redis redis-cli flushall` lalu minta URL dua kali. Nilainya ada di `data["cache"]["data"]` (`stats` dan `cache_hit_percentage`), sama dengan panel Object Cache. Pada request tanpa query, `db["rows"]` bernilai `null`; ganti `db["rows"]` pada skrip langkah 3 dengan `(db["rows"] or [])`.

### 6. Before / after (#45)

Siapkan data (langkah 1), lalu jalankan langkah 2 dan 3 pada tiga keadaan, diselang-seling:

| Keadaan | Kode | Redis |
| --- | --- | --- |
| A, "Before" | `git switch --detach e44fe48` lalu `npm run build` | mati: `redis disable`, lalu `plugin deactivate redis-cache` |
| C | `git switch main` lalu `npm run build` | mati, sama seperti A |
| B, "After" | sama dengan C | `plugin activate redis-cache`, lalu `redis enable` |

`redis enable` dan `disable` butuh `wp-content` yang bisa ditulis (langkah 5). Setiap kali berganti keadaan, kosongkan Redis (`docker exec pt-redis redis-cli flushall`) dan tunggu beberapa detik agar OPcache membaca file baru. Untuk angka "Redis kosong", jalankan `flushall` sebelum **setiap** request di langkah 3, tanpa request pemanasan.

### 7. Dengan dan tanpa `QueryCache` (#54)

Siapkan data (langkah 1) dan Redis (langkah 5). "Dengan" adalah commit `0367d5f`, "Tanpa" adalah kode sesudah #54; setelah berganti commit, jalankan `npm run build`. Selang-seling kedua varian.

- **k6:** langkah 2 dengan `TARGET=page` dan `TARGET=rest`.
- **Satu request:** route REST tidak punya panel Query Monitor, jadi angkanya diambil dengan mu-plugin sementara yang mencatat `get_num_queries()`, jumlah waktu `$wpdb->queries`, dan lama request saat `shutdown`, dengan `SAVEQUERIES` aktif di `wp-config.php` dan Query Monitor dimatikan. Mu-plugin yang sama menjalankan `wp_cache_flush()`, `wp_update_post()`, atau `update_post_meta()` lewat request terpisah. Ia tidak di-commit karena menerima perintah tanpa autentikasi. Waktu DB dan waktu halaman dari cara ini tidak bisa dibandingkan langsung dengan angka Query Monitor.

## After migration (Issue #63)

Measured on 2026-12-13, after the move to the `wp-scaffold` layout.

- **Baseline:** tag `baseline-weeks-1-5` (`0eebcea`): regular plugin, `@wordpress/scripts`, PHP 8.2.36.
- **After:** `c5621f6`, the code of `main` at `4b92997` plus documentation: must-use plugin, `10up/wp-framework`, 10up Toolkit, PHP 8.4.28.

**Result: the query count is unchanged, but the k6 latency is not shown to be within 10 percent of the baseline.** The first session measured p95 19 to 24 percent higher after the migration. A second session was too noisy to confirm or reject that.

### Method

Each side ran in its own throwaway wp-env (two clones), one at a time, with the same database dump (5,000 published posts, seeded as above), Redis 7.4.12 on, Query Monitor off for k6, and `/index.php/%postname%/` permalinks. Same machine as [above](#kondisi-pengujian), with k6 from the `grafana/k6` image (20 VUs, 30 s, 5 warm-up requests per URL). Runs were interleaved. Every k6 check passed. Values are the median of 3 runs, with the range in brackets.

### k6, session 1 (baseline, after, after, baseline, baseline, after)

| `TARGET` | Metric | Baseline | After | Change |
| --- | --- | --- | --- | --- |
| `archive` | p95 latency | 174 ms (156-191) | 216 ms (215-218) | +24% |
| `archive` | req/s | 160 (146-166) | 138 (135-139) | -13% |
| `page` | p95 latency | 150 ms (149-155) | 178 ms (174-197) | +19% |
| `page` | req/s | 190 (185-191) | 163 (159-169) | -14% |
| `rest` | p95 latency | 89 ms (87-95) | 109 ms (106-114) | +22% |
| `rest` | req/s | 321 (312-330) | 280 (269-282) | -13% |

### k6, session 2 (after, baseline, baseline, after, after, baseline)

The database was imported afresh on both sides first.

| `TARGET` | Metric | Baseline | After | Change |
| --- | --- | --- | --- | --- |
| `archive` | p95 latency | 177 ms (175-334) | 215 ms (182-234) | +21% |
| `archive` | req/s | 153 (103-157) | 131 (122-151) | -14% |
| `page` | p95 latency | 172 ms (153-267) | 185 ms (166-205) | +8% |
| `page` | req/s | 167 (128-182) | 154 (142-172) | -8% |
| `rest` | p95 latency | 96 ms (90-162) | 121 ms (100-126) | +26% |
| `rest` | req/s | 306 (228-313) | 242 (236-285) | -21% |

The ranges overlap, and one baseline run was disturbed (334 ms). The same code and environment also differ by up to 30 ms between sessions.

### Query Monitor, Topic Collection page (session 1)

Median of 15 requests (3 rounds of 5). Cold means `redis-cli flushall` before each request.

| State | Metric | Baseline | After |
| --- | --- | --- | --- |
| Cold | Queries | 29 | 29 |
| Cold | DB time | 8.9 ms | 9.2 ms |
| Cold | Page time | 62.9 ms | 65.6 ms |
| Warm | Queries | 0 | 0 |
| Warm | Page time | 44.0 ms | 44.6 ms |

No slow queries and no PHP errors on either side.

### About the latency difference

- **Database:** not the cause. The query count is the same and DB time differs by 0.3 ms.
- **PHP 8.2 to 8.4:** no effect found. The current code was run on both versions (Composer platform check disabled for 8.2 only); p95 per run:

| `TARGET` | PHP 8.2 (4 runs) | PHP 8.4 (2 runs) |
| --- | --- | --- |
| `archive` | 183-186 ms | 183-194 ms |
| `page` | 159-188 ms | 162-172 ms |
| `rest` | 99-121 ms | 98-109 ms |

- **Not explained.** Single requests are only 0.6 ms (warm) to 2.7 ms (cold) slower. The known added work is the class scan in ADR-019 (about 1.7 ms per request), which was not measured separately under load. The must-use loading and the Toolkit build were not isolated either. Repeat on an idle machine before drawing a conclusion.

## Archive latency investigation (Issue #81)

Measured on 2026-12-14.

- **Baseline:** tag `baseline-weeks-1-5` (`0eebcea`), PHP 8.2.
- **Current:** `main` at `fca98fd`, PHP 8.4.28.

**Result: the extra cost is the class discovery of `10up/wp-framework` (ADR-019), about 2.1 to 2.6 ms per request. In this session the archive p95 is within 10 percent of the baseline, so the cost is accepted and no code is changed.**

### Method

As in [After migration](#after-migration-issue-63): one throwaway wp-env per side, one running at a time, the same database dump (5,001 published posts), Redis 7 on, Query Monitor off, `/index.php/%postname%/` permalinks, k6 2.4.0 with 20 VUs for 30 s. Runs were interleaved. Redis was flushed before each run, followed by warm-up requests. Every k6 check passed.

A second metric was added because p95 under load is noisy: the median time of sequential `curl` requests, one at a time, with a warm cache.

### Reproduction

Median of 3 runs, range in brackets.

| `TARGET` | Metric | Baseline | Current | Change |
| --- | --- | --- | --- | --- |
| `archive` | p95 latency | 171 ms (169-172) | 184 ms (182-192) | +8% |
| `archive` | req/s | 162 (157-166) | 150 (145-156) | -7% |
| `page` | p95 latency | 150 ms (146-161) | 158 ms (158-162) | +5% |
| `page` | req/s | 189 (177-191) | 178 (176-178) | -6% |
| `rest` | p95 latency | 88 ms (86-102) | 96 ms (95-106) | +10% |
| `rest` | req/s | 324 (301-326) | 289 (278-295) | -11% |

Single requests were about 2 ms slower on all three URLs. The REST route renders no theme template or block, which points at the PHP bootstrap rather than the built CSS or JavaScript.

### One change: no class discovery

The current code was run a second time with the `init_classes()` call in `Plugin` temporarily replaced by a fixed list of the six module classes. Nothing else differed, and the change is not committed. Five runs per variant, rotated. Sequential values are the median of 5 rounds of 500 requests.

| Metric | Baseline | Current | Current without discovery |
| --- | --- | --- | --- |
| Archive, sequential | 44.6 ms (44.4-45.4) | 46.6 ms (46.4-46.8) | 44.0 ms (44.0-44.6) |
| REST, sequential | 23.7 ms (23.4-24.0) | 25.9 ms (25.8-26.0) | 23.5 ms (23.4-23.7) |
| Archive, k6 p95 | 165 ms (157-175) | 173 ms (170-208) | 165 ms (161-183) |
| Archive, k6 req/s | 161 (155-163) | 153 (136-156) | 163 (151-167) |

Without discovery the current code is level with the baseline. PHP 8.4, the must-use loading, the framework's base classes and the 10up Toolkit build therefore together add no measurable time on these two URLs.

### The earlier +21 to +24 percent

The sessions of #63 and the closeout measured a larger gap on the archive. It was not reproduced: +8 percent and +5 percent here. The code changed by #74 is not the reason; `5693f50`, the commit of the closeout, and `main` gave the same result in the same session (sequential 46.8 and 46.5 ms, p95 179 and 176 ms, 3 runs each).

Why those sessions differed is **not known**. k6, PHP and the database share 12 threads, and the load average during these runs was 10 to 19, so p95 reacts to anything else the machine is doing.

### Accepted cost

- About 2 ms of CPU time per PHP request: about 5 percent of the archive and 10 percent of the REST route on a warm cache. Requests answered by a CDN do not pay it.
- It is the price of ADR-019: a new module needs no wiring. The framework's class cache would avoid most of it, but it is disabled because there is no deploy step that could build or clear it.
- The margin is small. The REST p95 was at the 10 percent limit in the reproduction, and the scan grows with the number of files under `src/`.
- Revisit when a deploy pipeline exists (build the cache, set `TENUP_FRAMEWORK_DISABLE_CLASS_CACHE` to `false`) or if a later measurement exceeds the limit. A fixed class list would remove the cost now, at the price of replacing ADR-019. The class cache itself was not measured under load.
