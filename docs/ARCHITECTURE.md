# Arsitektur Aplikasi

## 1. Arsitektur
Server-rendered PHP: Browser mengirim form POST/GET, PHP memvalidasi aksi, menjalankan game logic, menyimpan state MySQL, lalu merender HTML/CSS. Tidak ada JavaScript/AJAX.

## 2. Struktur folder awal

```text
queens-blood-web/
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   ├── game.css
│   │   └── deck-builder.css
│   └── cards/              # gambar kartu bawaan
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── csrf.php
│   ├── functions.php
│   └── header.php
├── game/
│   ├── deck-builder.php
│   ├── setup.php
│   ├── mulligan.php
│   ├── arena.php
│   └── result.php
├── account/
│   ├── login.php
│   ├── register.php
│   └── history.php
├── index.php
├── game_logic.php
├── database.sql
└── README.md
```

## 3. Tanggung jawab
- `database.php`: koneksi PDO.
- `index.php`: landing dan game listing.
- `deck-builder.php`: memilih 15 kartu dari card pool.
- `setup.php`: difficulty dan pembuatan match.
- `mulligan.php`: memilih maksimal 5 kartu untuk diganti.
- `arena.php`: render board, hand, dan form aksi.
- `game_logic.php`: validasi placement, pattern, turn, bot, scoring, end state.
- `result.php`: hasil dan skor.
- `account/*`: login/register dan riwayat.
- `assets/cards/`: aset gambar kartu bawaan developer.

## 4. State
- Database adalah sumber kebenaran untuk match dan board.
- Session menyimpan user login, CSRF token, flash message, dan pilihan match aktif.
- Deck builder guest dapat memakai session; akun login dapat menyimpan deck di database.
- Semua aksi yang mengubah state menggunakan POST dan POST-Redirect-GET.

## 5. Mode online masa depan
Mode online ditampilkan sebagai Coming Soon. Struktur match dapat dirancang agar nanti mendukung dua user, tetapi MVP hanya menjalankan player vs bot. Jangan membuat fitur multiplayer palsu atau mengklaim sudah berfungsi.
