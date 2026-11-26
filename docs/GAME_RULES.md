# Aturan Game — Queen's Blood-inspired

Dokumen ini menetapkan aturan implementasi yang telah disepakati untuk simulator. Tujuan proyek adalah simulasi yang terinspirasi Queen's Blood, bukan reproduksi seluruh konten atau aset game komersial.

## 1. Deck dan opening hand
- Satu deck match berisi 15 kartu.
- Pemain menyusun 15 kartu dari card pool yang tersedia.
- Semua kartu pada card pool awal unlocked.
- Pada awal match, ambil 5 kartu dari deck sebagai opening hand.
- Pemain boleh memilih untuk tidak mulligan.
- Jika mulligan, pemain boleh memilih maksimal 5 kartu dari hand.
- Kartu yang dibuang dikembalikan ke draw pool, pool diacak, lalu draw kartu pengganti sampai hand kembali berisi 5.
- Setelah opening hand/mulligan, 10 kartu tersisa di draw pile.
- Aturan draw berikutnya dan timing draw harus mengikuti aturan Queen's Blood yang dipakai sebagai acuan proyek; implementasi final perlu dikunci sebelum coding gameplay.

## 2. Board dan placement
- Board 3 baris × 5 kolom (versi proyek).
- Setiap tile menyimpan owner, pawn count, dan kartu (nullable).
- Rank requirement kartu 1–3.
- Kartu hanya dimainkan pada tile kosong yang dimiliki pihak aktif dan memiliki pawn cukup.
- Placement, turn, pass, dan end-game divalidasi server-side.

## 3. Pattern
- Pattern disimpan sebagai offset relatif, misalnya `0,1;1,0;-1,0`.
- Offset dihitung dari tile kartu.
- Target di luar board diabaikan.
- Efek pada tile tanpa kartu mengikuti aturan penguasaan/pawn proyek.
- Tile yang sudah memiliki kartu tidak dipengaruhi pattern.
- Pawn count dibatasi sesuai aturan yang telah ditetapkan pada implementasi.

## 4. Bot difficulty
### Easy
Memilih langkah valid secara acak.

### Normal
Memberi nilai pada kandidat berdasarkan power, jumlah pawn yang diperlukan, dan dampak lokal pattern; memilih kandidat bernilai terbaik dengan variasi sederhana.

### Hard
Mengevaluasi beberapa kandidat dan respons lawan sederhana (look-ahead terbatas), lalu memilih langkah dengan nilai board/row score terbaik. Tidak membutuhkan machine learning.

## 5. Skor dan akhir match
Implementasi skor, pass, draw, dan end-game harus ditetapkan berdasarkan aturan Queen's Blood yang dijadikan acuan. Jangan mencampur aturan skor custom versi prompt awal dengan aturan game acuan tanpa keputusan eksplisit. Catat keputusan final pada dokumen ini sebelum tahap gameplay.

## 6. Keputusan yang masih perlu dikunci
- Timing draw kartu selama match.
- Apakah kartu di tangan dapat diganti setelah setiap turn atau hanya opening mulligan.
- Aturan tie dan perhitungan skor baris.
- Kondisi pass dan akhir match yang persis.
- Batas pawn dan detail pattern yang mengikuti referensi game.
