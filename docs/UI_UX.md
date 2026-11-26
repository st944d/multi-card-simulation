# UI/UX Specification

## 1. Visual
- Dark mode elegan.
- Aksen emas.
- Player hijau, bot/enemy merah.
- Kartu menampilkan ilustrasi.
- Responsive CSS Grid/Flexbox; fokus desktop untuk board.

## 2. Halaman
### Landing
- Brand/title.
- Game Queen's Blood-inspired.
- Tombol Play vs Bot.
- Online: Coming Soon.
- Login/Profile dan History.

### Deck Builder
- Card pool berisi semua kartu unlocked.
- Gambar, nama, rank, power, pattern.
- Kontrol add/remove berbasis form.
- Counter deck: 0/15 sampai 15/15.
- Tombol Start disabled secara server-side jika jumlah bukan 15.

### Match setup
- Pilih Easy, Normal, Hard.
- Tombol Start Match.

### Mulligan
- Tampilkan 5 kartu awal.
- Pemain dapat memilih 0–5 kartu untuk diganti.
- Submit form untuk mengembalikan kartu ke draw pool dan draw pengganti.

### Arena
- Header: turn, difficulty, New Game/Pass.
- Skor row.
- Board 3 × 5.
- Kartu di hand.
- Tombol select card dan tile valid.
- Informasi status dan pesan hasil aksi.

### Result
- Player score, bot score, winner/draw.
- Difficulty.
- Tombol Rematch, Deck Builder, History.

### History
- Daftar match: tanggal, difficulty, hasil, skor.
- Detail match opsional.

## 3. Tanpa JavaScript
Setiap pilihan dan aksi memakai form HTML. Interaksi menyebabkan reload. Petak valid dirender oleh PHP setelah kartu dipilih. Tidak ada preview dinamis di browser.
