# Design brief: PulseTech Magazine

> The production design is in [design/](design/). This brief lists the tokens implemented today; T01 replaces them.

Majalah teknologi yang mengutamakan keterbacaan artikel panjang. Brief ini menentukan token; kode mengikuti token, bukan sebaliknya. Nilai yang dipakai ada di `themes/pulsetech-theme/theme.json`.

## Warna

| Token | Hex | Peran |
| --- | --- | --- |
| `ink` | `#0B1020` | Teks utama, header, footer |
| `paper` | `#FFFFFF` | Latar halaman |
| `surface` | `#F3F5F9` | Latar blok sorotan (hero) |
| `primary` | `#1F5BFF` | Tautan, tombol, kicker |
| `accent` | `#00C2A8` | Dekorasi saja (garis kutipan) |
| `muted` | `#5B6475` | Teks sekunder (excerpt) |

## Font

- **Space Grotesk**: heading.
- **Inter**: teks isi.

## Skala teks

| Token | Ukuran (min ke max) |
| --- | --- |
| `small` | 0.875rem |
| `base` | 1rem ke 1.125rem |
| `large` | 1.25rem ke 1.5rem |
| `xl` | 1.75rem ke 2.25rem |
| `xxl` | 2.25rem ke 3.5rem |

## Skala spasi

| Token | Nama | Nilai |
| --- | --- | --- |
| `20` | XS | `0.5rem` |
| `30` | S | `clamp(0.75rem, 1vw, 1rem)` |
| `40` | M | `clamp(1rem, 2vw, 1.5rem)` |
| `50` | L | `clamp(1.5rem, 4vw, 3rem)` |
| `60` | XL | `clamp(2.5rem, 7vw, 5rem)` |

## Layout

Lebar konten 720px, lebar `wide` 1200px.

```text
Article                    Archive                      Landing
+----------------------+   +------------------------+   +----------------------+
| header               |   | header                 |   | header               |
|     topic            |   | judul arsip            |   |######## hero ########|
|     judul            |   | [card] [card] [card]   |   |#  kicker, judul,   #|
|  [ gambar (wide) ]   |   | [card] [card] [card]   |   |#  tombol           #|
|     isi artikel      |   | pagination             |   | section berikutnya   |
| footer               |   | footer                 |   | footer               |
+----------------------+   +------------------------+   +----------------------+
```
