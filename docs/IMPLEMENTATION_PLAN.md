# Implementation Plan

## Tahap 0 — Lock aturan dan scope
- Konfirmasi 15 kartu deck.
- Opening hand 5.
- Mulligan 0–5, kartu kembali ke draw pool, draw pengganti.
- Tetapkan timing draw saat gameplay.
- Tetapkan aturan skor/pass/end game sesuai acuan Queen's Blood.
- Tetapkan card pool awal dan sumber ilustrasi legal/original.

## Tahap 1 — Setup
- Folder proyek, database, PDO.
- Buat halaman landing.
- Seed master cards dan image assets.
- Tes query kartu.

## Tahap 2 — Deck builder
- Tampilkan card pool.
- Form add/remove.
- Validasi tepat 15 kartu.
- Simpan deck user atau guest session.

## Tahap 3 — Match setup dan mulligan
- Difficulty selector.
- Buat match dan snapshot 15 kartu.
- Draw opening hand 5.
- Form mulligan maksimal 5.
- Shuffle kembali dan draw replacement.

## Tahap 4 — Board dan gameplay player
- Buat board.
- Render pawn, owner, kartu.
- Select card dan valid tile.
- Placement server-side.
- Apply pattern.

## Tahap 5 — Bot
- Easy random valid move.
- Normal heuristic.
- Hard look-ahead terbatas.
- Uji perbedaan perilaku difficulty.

## Tahap 6 — Scoring dan end game
- Implementasikan aturan final.
- Simpan winner/score.
- Halaman result.

## Tahap 7 — Login dan history
- Register/login/logout.
- Password hash.
- Kaitkan match ke user.
- History list dan detail ringkas.

## Tahap 8 — UI, security, test
- CSS dark theme.
- CSRF, prepared statements, escaping.
- Jalankan test plan.
- Siapkan demo dan laporan.

## Tahap 9 — Future placeholder
- Online Coming Soon.
- Tidak implement multiplayer pada MVP.
