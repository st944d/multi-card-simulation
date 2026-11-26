# Database Design

## 1. Prinsip
Card pool adalah data master bawaan developer. Semua kartu awal tersedia/unlocked dan setiap kartu memiliki image asset. Admin CRUD dan upload kartu tidak termasuk MVP.

Pemain memiliki deck sendiri (pilihan 15 kartu), match, state board, hand/draw pile, dan riwayat hasil.

## 2. Tabel yang disarankan
### `users`
Akun pemain: id, username, email (opsional), password_hash, created_at.

### `cards`
Master kartu: id, name, rank_req, power, pattern, image, description (opsional), is_active.

### `player_decks`
Deck milik user: id, user_id, name, created_at, updated_at.

### `player_deck_cards`
Isi deck: deck_id, card_id, quantity atau slot_no. Validasi deck berisi tepat 15 kartu. Jika aturan tidak mengizinkan duplikasi, gunakan unique deck_id + card_id; jika duplikasi diizinkan, simpan quantity/slot.

### `matches`
Match: id, user_id nullable (guest), difficulty, turn, pass_count/state, status, winner, player_score, bot_score, started_at, finished_at.

### `match_cards` (disarankan)
Snapshot kartu yang digunakan pada match: match_id, card_id, owner, position/order, name_snapshot, rank_snapshot, power_snapshot, pattern_snapshot, image_snapshot, status (draw/hand/played/mulligan). Snapshot menjaga match lama konsisten jika master card diperbarui.

### `board_tiles`
State tile: id, match_id, row_pos, col_pos, owner, pawn_count, match_card_id nullable. Unique match_id + row_pos + col_pos.

## 3. Relasi
- users 1—N player_decks
- player_decks 1—N player_deck_cards
- cards 1—N player_deck_cards
- users 1—N matches
- matches 1—N match_cards
- matches 1—N board_tiles
- match_cards 1—0/1 board_tiles saat kartu dimainkan

## 4. Riwayat
Riwayat match minimal menyimpan user_id, tanggal, difficulty, winner, player_score, bot_score, dan status finished. Detail board lengkap dapat disimpan jika ingin replay; untuk MVP, summary history sudah cukup.

## 5. Catatan
- Guest match memakai user_id NULL.
- Semua query berdasarkan user harus memfilter user_id dari session, bukan input form.
- Data master cards dimasukkan melalui `database.sql` seed.
- Gambar disimpan di `assets/cards/`; database hanya menyimpan nama/path relatif file.
- Struktur schema final ditentukan setelah aturan draw, mulligan, dan match state dikunci.
