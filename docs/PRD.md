# Product Requirements Document (PRD)

## 1. Ringkasan
Website simulasi game kartu taktis dengan Queen's Blood-inspired sebagai game pertama. Pemain menyusun deck sendiri dari seluruh kartu yang tersedia, lalu bermain melawan bot dalam pertandingan turn-based. Website dibuat dengan PHP Native, HTML5, CSS3, dan MySQL tanpa JavaScript/AJAX.

## 2. Tujuan
- Menyediakan simulasi game kartu taktis yang dapat dimainkan di localhost.
- Menerapkan form, PHP server-side, session, database, dan CSS.
- Menyediakan deck builder sederhana.
- Menyediakan tiga tingkat kesulitan bot.
- Menyimpan riwayat pertandingan untuk pengguna yang login.
- Menyiapkan struktur agar mode online dapat dikembangkan kemudian, tanpa mengimplementasikannya pada versi ini.

## 3. Pengguna
### Guest
Dapat melihat website dan memainkan simulasi melawan bot. Riwayat pertandingan tidak dijamin tersimpan permanen atau dikaitkan dengan akun.

### Player terdaftar
Dapat menyusun deck, bermain melawan bot, dan melihat riwayat pertandingan yang tersimpan pada akun.

### Admin / Developer
Pada versi pertama, master kartu disediakan dari awal melalui data seed. Tidak dibutuhkan halaman admin CRUD kartu atau upload gambar untuk MVP. Data kartu dikelola developer melalui database dan file aset.

## 4. User stories
- Sebagai pemain, saya ingin melihat semua kartu yang tersedia.
- Sebagai pemain, saya ingin menyusun deck 15 kartu sendiri.
- Sebagai pemain, saya ingin memilih difficulty bot.
- Sebagai pemain, saya ingin mengambil 5 kartu awal dan melakukan mulligan hingga 5 kartu.
- Sebagai pemain, saya ingin bermain dengan aturan Queen's Blood-inspired.
- Sebagai pemain login, saya ingin melihat riwayat pertandingan.
- Sebagai pemain, saya ingin melihat halaman Online dengan status Coming Soon.

## 5. Fitur fungsional
### F-01 Landing dan daftar mode
- Landing page menampilkan game Queen's Blood.
- Mode Play vs Bot tersedia.
- Mode Online ditampilkan sebagai Coming Soon dan tidak dapat dimainkan.

### F-02 Kartu dan deck builder
- Semua kartu yang termasuk card pool tersedia/unlocked.
- Setiap kartu memiliki gambar.
- Pemain memilih 15 kartu untuk deck.
- Deck disimpan untuk pemain login; untuk guest dapat disimpan sementara sesuai implementasi.
- Validasi jumlah kartu dilakukan di PHP.

### F-03 Match setup
- Pemain memilih Easy, Normal, atau Hard.
- Sistem mengambil 5 kartu awal dari deck 15 kartu.
- Pemain boleh mulligan maksimal 5 kartu; kartu yang dibuang dikembalikan ke draw pool dan diacak, lalu pemain mengambil kartu pengganti hingga hand kembali berisi 5 kartu.
- Setelah mulligan, 10 kartu tetap berada di draw pile.

### F-04 Gameplay
- Board, pawn/rank, card placement, pattern, power, row scoring, turn, pass, dan end game mengikuti aturan proyek yang diinformasikan pada `GAME_RULES.md`.
- Seluruh aksi melalui HTML form POST dan reload.
- Tidak menggunakan JavaScript/AJAX.

### F-05 Bot
- Easy: memilih langkah valid secara acak.
- Normal: mengevaluasi langkah dengan heuristik sederhana.
- Hard: mengevaluasi beberapa langkah kandidat dan mempertimbangkan dampak pada skor/penguasaan papan.

### F-06 Riwayat
- Login ditambahkan untuk mengaitkan match dengan pemain.
- Riwayat menyimpan tanggal, difficulty, hasil, dan skor.
- Riwayat dapat dibuka dari halaman profil/dashboard sederhana.

## 6. Kebutuhan nonfungsional
- PHP Native murni, MySQL, PDO.
- Semua validasi gameplay di server.
- Prepared statements, CSRF, output escaping, dan validasi upload (jika upload aset admin ditambahkan di masa depan).
- Tanpa framework PHP, JavaScript, atau AJAX.
- Website berjalan di localhost XAMPP/Laragon.

## 7. Di luar scope MVP
- Online multiplayer; hanya placeholder Coming Soon.
- Admin CRUD kartu dan upload gambar.
- Unlock/reward/gacha kartu.
- Pembelian kartu.
- Ranking global, matchmaking, chat.
- AI machine learning.
- Game kartu kedua.
- Replikasi aset, nama, atau konten berhak cipta dari game komersial.

## 8. Kriteria penerimaan
1. Semua kartu awal tersedia dan memiliki gambar.
2. Pemain dapat menyusun deck tepat 15 kartu.
3. Pemain dapat memilih difficulty.
4. Opening hand 5 kartu dan mulligan maksimal 5 kartu bekerja.
5. Pemain dapat menyelesaikan match melawan bot.
6. Tiga difficulty memiliki perilaku yang berbeda.
7. Skor dan hasil match dihitung konsisten.
8. Semua interaksi gameplay berjalan tanpa JavaScript.
9. Login dan riwayat match dapat digunakan.
10. Mode Online terlihat Coming Soon, tidak mengklaim sudah berfungsi.
