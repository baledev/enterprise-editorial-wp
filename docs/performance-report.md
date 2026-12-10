# Laporan performa

Hasil akhir minggu 5 (Issue #45) ada di bagian pertama. Bagian sesudahnya adalah catatan per langkah: baseline (Issue #38), audit query (#39), dan object cache Redis (#41). Angka lokal bukan angka produksi: yang bermakna hanya perbandingan pada mesin, data, perintah, dan sesi yang sama.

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
- Manfaatnya di atas cache `WP_Query` bawaan core **tidak diukur terpisah**. Arsip topic, yang tidak memakai `QueryCache`, juga turun ke 0 query.

**Redis (#41)**

- Menghilangkan query pada halaman hangat, sehingga mengurangi beban database. Di mesin ini hal itu tidak terlihat di throughput.
- Biayanya: satu service tambahan yang harus dijalankan dan dipantau, request dengan cache kosong lebih lambat, dan latency p95 hanya turun sedikit.
- Dugaan (belum diukur terpisah): waktu DB hanya sekitar 10 ms dari sekitar 50 ms, database ada di mesin yang sama, dan penghematannya habis untuk mengambil sekitar seribu objek lewat Predis, client yang ditulis dalam PHP. Hasil bisa berbeda dengan database terpisah, database yang sibuk, atau client PhpRedis.

**Cache header (#42)**

- **Tidak berpengaruh pada angka k6 di atas.** wp-env tidak punya CDN atau page cache, dan k6 tidak menyimpan respons, jadi setiap request tetap sampai ke PHP. Manfaatnya belum terukur; yang diverifikasi hanya header-nya.
- Biayanya saat ada CDN: perubahan konten bisa terlambat terlihat sampai 5 menit (lebih lama dengan `stale-while-revalidate`), purge belum diimplementasikan, dan CDN wajib bypass untuk cookie login, password post, dan komentar ([README](../README.md#cache-header-dan-purge)).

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
- Arsip topic tidak memakai `QueryCache` dan tetap turun ke 0 query, karena `WP_Query` milik core juga menyimpan hasilnya di object cache. Manfaat tambahan `QueryCache` (#40) di atas cache core tidak diukur terpisah.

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
npm run wp -- eval-file wp-content/plugins/pulsetech-core/scripts/seed-topics.php
npm run wp -- rewrite structure '/index.php/%postname%/'
```

- Seed script aman dijalankan berulang: post yang sudah punya topic tidak diubah, dan halaman `topic-collection-baseline` hanya dibuat sekali.
- Awalan `/index.php/` dipakai karena wp-env di sini tidak punya `.htaccess`; tanpa awalan itu URL menjawab 404.

### 2. k6

Query Monitor dimatikan selama load test supaya overhead-nya tidak ikut terukur. `wp-content/db.php` juga tidak boleh terpasang (lihat langkah 3).

```bash
npm run wp -- plugin deactivate query-monitor.latest-stable

# Ulangi 3 kali untuk TARGET=archive dan TARGET=page.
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
npm run wp -- eval-file wp-content/plugins/pulsetech-core/scripts/compare-featured-flags.php
```

Mencetak SQL, `EXPLAIN`, `ANALYZE`, dan waktu kedua versi. Taxonomy, term, dan baris meta `0` yang dibuat hanya ada selama script berjalan. Jangan jalankan di database selain database lokal.

### 5. Redis

Angka #38 dan #39 diukur tanpa Redis; matikan dengan `redis disable` sebelum mengulangnya. Untuk perbandingan #41, siapkan Redis sesuai [README](../README.md#redis-opsional), lalu jalankan langkah 2 dan 3 pada kedua keadaan:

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
