# Deprecation block

Markup block statis disimpan di dalam konten post. Saat editor membuka post, markup tersimpan dibandingkan dengan hasil `save()` saat ini. Jika berbeda, editor menampilkan "This block contains unexpected or invalid content". `deprecated` memberi tahu editor cara membaca versi lama.

## Aturan tim

1. **Setiap perubahan `save()` atau attribute wajib menambah entri `deprecated`.** Termasuk perubahan kecil: nama tag, class, urutan elemen, atau `supports` yang memengaruhi markup.
2. **Entri baru berisi versi yang sedang dipakai sebelum perubahan**: `save`, `attributes`, dan `supports` disalin apa adanya.
3. **Entri adalah salinan beku.** Jangan mengimpor `block.json`, `save.js`, atau helper yang masih bisa berubah.
4. **Urutan dari yang terbaru ke yang terlama.** Editor mencoba entri satu per satu dari atas.
5. **Jangan menghapus entri lama.** Post yang tidak pernah disimpan ulang masih memakai markup itu.
6. **Jika bentuk attribute berubah**, tambahkan `migrate` pada entri tersebut. Pada entri yang lebih lama, `migrate` harus menghasilkan attribute versi terbaru, karena editor tidak menjalankan deprecation secara berantai.
7. **CSS tetap mendukung markup lama.** Frontend menampilkan markup tersimpan sampai kontennya diubah dan disimpan ulang.
8. **PR wajib memuat tes manual** (lihat di bawah) beserta screenshot sebelum dan sesudah.

## Bentuk

Entri ditulis di `blocks/src/<block>/deprecated.js` dan didaftarkan lewat `registerBlockType` di `index.js`. Contoh nyata: [Callout](../mu-plugins/pulsetech-core/blocks/src/callout/deprecated.js).

```js
const v1 = {
	attributes: {}, // Salinan attribute versi itu.
	supports: { html: false },
	save() {
		// Salinan save() versi itu.
	},
};

export default [ v1 ];
```

## Tes manual

1. **Sebelum mengubah kode**, di `main`: simpan minimal 2 post yang memakai block versi lama, mencakup semua block style.
2. Ubah `save()` tanpa menambah deprecation, `npm run build`, buka post lama, dan screenshot errornya. **Jangan** klik "Attempt recovery" lalu menyimpan, karena post uji akan berubah.
3. Tambahkan entri `deprecated`, `npm run build`, muat ulang: tidak boleh ada peringatan.
4. Ubah **isi konten** (misalnya teks di dalam block), simpan, muat ulang, lalu periksa di code editor bahwa markup sudah versi baru dan block style bertahan. Mengubah judul atau meta saja tidak cukup: editor menyimpan konten lama apa adanya.
5. Pada block baru: insert, edit, save, reload, pindah ke code editor lalu kembali. Tidak boleh ada invalid content, dan konsol browser bersih.

Pesan `Updated Block: <nama>` di konsol saat membuka post lama adalah tanda deprecation terpakai, bukan error.
