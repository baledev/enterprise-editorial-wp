<!--
Judul: <tipe>(<scope>): <ringkasan imperatif>
Contoh: feat(campaign): register campaign CPT
Tulis "Closes #<nomor issue>" di baris pertama agar tiket tertutup otomatis saat merge.
-->

Closes #

## Summary

<!-- Apa yang berubah dan kenapa. Satu paragraf; detail teknis taruh di bagian berikutnya. -->

## Approach & trade-offs

<!-- Pendekatan yang dipilih, alternatif yang ditolak, dan alasannya. -->

## Edge cases

<!-- Kasus batas yang sudah ditangani, yang belum ditangani, dan alasannya. -->

## How to test

<!-- Langkah atau perintah konkret yang bisa dijalankan reviewer, bukan "jalankan aplikasinya". -->

```bash

```

## Screenshots

<!-- Wajib untuk perubahan UI (before/after). Tulis "N/A" bila tidak ada perubahan UI. -->

## Checklist

- [ ] Tiket terkait ditautkan (`Closes #...`)
- [ ] Self-review dilakukan: minimal satu komentar pada baris diff, bukan hanya di deskripsi
- [ ] `cd plugins/pulsetech-core && composer lint` lulus
- [ ] `npx wp-scripts lint-js --no-error-on-unmatched-pattern` lulus
- [ ] Tidak ada secret atau kredensial di diff
- [ ] Dokumentasi diperbarui bila perilaku berubah
