# Scope, Assumptions, and Decisions

## 1. Keputusan yang sudah ditetapkan
- Website adalah simulator game kartu taktis.
- Game pertama: Queen's Blood-inspired.
- PHP Native, HTML5, CSS3, MySQL/PDO.
- Tanpa JavaScript/AJAX.
- Player vs bot.
- Tiga difficulty: Easy, Normal, Hard.
- Semua kartu awal unlocked.
- Pemain menyusun deck sendiri berisi 15 kartu.
- Setiap kartu memiliki gambar.
- Opening hand 5 kartu.
- Mulligan opsional maksimal 5 kartu; kartu dikembalikan ke draw pool dan diganti.
- Login untuk menyimpan riwayat match.
- Online hanya Coming Soon.
- Master card dan image asset disediakan developer; admin CRUD kartu tidak diperlukan untuk MVP.

## 2. Rekomendasi teknis
- Card pool ditanam melalui seed database.
- Aset gambar disimpan di `assets/cards/`; gunakan artwork original atau aset berlisensi/diizinkan.
- Deck user menyimpan pilihan ID kartu, bukan duplikasi data master.
- Match menyimpan snapshot kartu agar hasil lama tidak berubah jika master card diperbarui.
- Guest boleh bermain; login diperlukan untuk riwayat akun.
- Bot Easy random, Normal heuristic, Hard look-ahead terbatas.

## 3. Hal yang masih harus dikunci
- Timing draw selama pertandingan.
- Aturan scoring dan tie yang persis.
- Kondisi pass dan akhir match yang persis.
- Apakah deck mengizinkan duplikasi kartu.
- Sumber/jenis gambar kartu yang digunakan.
- Apakah guest deck disimpan session atau database.

## 4. Catatan
Dokumentasi sebelumnya yang menyebut admin CRUD kartu, upload gambar, atau guest-only match telah digantikan oleh keputusan di atas. Dokumen ini menjadi baseline terbaru.
