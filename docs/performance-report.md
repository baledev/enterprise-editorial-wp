# Laporan performa

Baseline sebelum optimasi apa pun (Issue #38, minggu 5 bagian 1 dari 8). Angka lokal bukan angka produksi: yang bermakna hanya perbandingan Before dan After pada mesin, data, dan perintah yang sama. Kolom **After** diisi setelah optimasi.

## Hasil

URL yang diukur:

- **Arsip topic:** `/index.php/topic/ai/` — Query Loop milik theme, 12 artikel.
- **Halaman Topic Collection:** `/index.php/topic-collection-baseline/` — block `pulsetech/topic-collection`, topic `ai`, 12 artikel.

### k6 (20 VU selama 30 detik)

Median dari 3 run; rentang ketiganya ada di dalam kurung.

| URL | Metrik | Before | After |
| --- | --- | --- | --- |
| Arsip topic | p95 latency | 233 ms (204–259) | — |
| Arsip topic | req/s | 138 (129–147) | — |
| Halaman Topic Collection | p95 latency | 177 ms (174–181) | — |
| Halaman Topic Collection | req/s | 175 (174–176) | — |

Semua request menjawab 200 tanpa redirect.

### Query Monitor (satu request, tanpa beban)

Median dari 5 request setelah satu request pemanasan.

| URL | Metrik | Before | After |
| --- | --- | --- | --- |
| Arsip topic | Jumlah query | 29 | — |
| Arsip topic | Waktu DB | 9,6 ms | — |
| Arsip topic | Waktu generate halaman | 51 ms | — |
| Arsip topic | Memory puncak | 4,8 MB | — |
| Arsip topic | Slow query (> 50 ms) | 0 | — |
| Halaman Topic Collection | Jumlah query | 31 | — |
| Halaman Topic Collection | Waktu DB | 10,6 ms | — |
| Halaman Topic Collection | Waktu generate halaman | 46 ms | — |
| Halaman Topic Collection | Memory puncak | 4,7 MB | — |
| Halaman Topic Collection | Slow query (> 50 ms) | 0 | — |

Tidak ada slow query pada ukuran data ini. Query paling lambat di kedua URL adalah daftar artikel `ai` (sekitar 1,7 ms), yang mengurutkan hasil join taxonomy berdasarkan `post_date`. Di arsip, query itu juga memakai `SQL_CALC_FOUND_ROWS` untuk pagination.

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
| Cache | OPcache aktif; tanpa object cache dan page cache |
| Konfigurasi | `WP_DEBUG` dan `SCRIPT_DEBUG` aktif (dari `.wp-env.json`) |
| Alat | k6 2.4.0, Query Monitor 4.2.0 |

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
