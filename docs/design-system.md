# Design system PulseTech

> The production design is in [design/](design/). This document covers the tokens implemented today.

Sumber kebenaran: [`themes/pulsetech-theme/theme.json`](../themes/pulsetech-theme/theme.json). Daftar nilai token ada di [design-brief.md](design-brief.md); dokumen ini menjelaskan alasan keputusannya.

## Memakai token

| Jenis | CSS variable |
| --- | --- |
| Warna | `--wp--preset--color--{slug}` |
| Ukuran teks | `--wp--preset--font-size--{slug}` |
| Font | `--wp--preset--font-family--{heading,body,mono}` |
| Spasi | `--wp--preset--spacing--{20..60}` |
| Lebar minimum card | `--wp--custom--card--min-width` |
| Border width | `--wp--custom--border-width--{accent,hairline}` |
| Image aspect ratio | `--wp--custom--media--aspect-ratio` |
| Wide spotlight column | `--wp--custom--split--min-width` |
| Topic list thumbnail | `--wp--custom--thumbnail--{basis,max-width}` |
| Hero image tint | `--wp--custom--hero--tint-opacity` |

Only this theme defines these variables. Block styles carry no literal fallbacks, so under another theme the card grids collapse to one column and the accent borders and default spacing disappear; content stays valid.

Taruh di `theme.json` bila bisa; the theme CSS in `assets/css/` is only for grid, hover and what `theme.json` cannot express.

## Kontras (WCAG 2.1)

AA butuh 4.5:1 untuk teks normal dan 3:1 untuk teks besar.

| Pasangan | Rasio | Boleh untuk teks normal |
| --- | --- | --- |
| `ink` di `paper` | 18.93 | Ya |
| `muted` di `paper` | 5.96 | Ya |
| `muted` di `surface` | 5.46 | Ya |
| `primary` di `paper` | 5.25 | Ya |
| `primary` di `surface` | 4.81 | Ya |
| `primary` di `ink` | 3.61 | **Tidak**: tautan di header dan footer memakai `paper` |
| `muted` di `ink` | 3.18 | **Tidak** |
| `accent` di `paper` | 2.26 | **Tidak**: `accent` hanya dekorasi di latar terang |
| `accent` di `ink` | 8.37 | Ya |

Editor masih bisa memilih pasangan yang gagal (misalnya `accent` di `paper`). Penguncian token tidak menjamin kontras; editor akan menampilkan peringatan, tetapi tidak memblokir.

## Keputusan

| Keputusan | Alasan |
| --- | --- |
| `color.custom`, `customFontSize`, `customSpacingSize` = `false` | Editor hanya bisa memilih token. |
| `defaultPalette`, `defaultFontSizes`, `defaultSpacingSizes` = `false` | Preset bawaan WordPress disembunyikan. Di `version: 3`, tanpa `defaultSpacingSizes` preset bawaan tetap tergabung. |
| `fontStyle`, `fontWeight`, `letterSpacing`, dan kontrol tipografi lain = `false` | Kontrol ini aktif secara default walaupun `appearanceTools` mati. |
| Font self-host (variable `woff2`, subset latin) | Performa dan privasi; tidak ada request ke pihak ketiga. Lisensi OFL ada di `assets/fonts/`. |
| `useRootPaddingAwareAlignments` + padding root | Teks tidak menempel ke tepi layar kecil, blok `full` tetap selebar layar. |
| Grid arsip `auto-fill` | 1, 2, atau 3 kolom mengikuti lebar tanpa media query. |
| Allowlist block ada di plugin | Aturan editorial harus tetap berlaku bila theme diganti. Hanya berlaku untuk `post`. |
| Pattern untuk hero | Cukup untuk markup yang boleh diedit bebas. Perlu custom block bila struktur harus dikunci atau punya data dinamis. |

## Jumlah artikel per halaman

Query arsip memakai `inherit: true`, jadi jumlahnya mengikuti **Settings → Reading** (`posts_per_page`), bukan atribut `perPage` di block. Set ke 12:

```bash
npm run wp -- option update posts_per_page 12
```
