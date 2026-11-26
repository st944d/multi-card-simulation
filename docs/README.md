# Queen's Blood Web — Dokumentasi Proyek

Website simulasi game kartu taktis berbasis PHP Native, HTML5, CSS3, dan MySQL. Game pertama adalah Queen's Blood-inspired, dimainkan melawan bot dengan tiga difficulty.

## Keputusan utama
- Tanpa framework PHP, JavaScript, atau AJAX.
- Semua kartu tersedia/unlocked dan memiliki gambar.
- Pemain menyusun deck sendiri berisi 15 kartu.
- Opening hand 5 kartu; mulligan opsional maksimal 5.
- Player vs bot: Easy, Normal, Hard.
- Login untuk menyimpan riwayat match.
- Online hanya Coming Soon.
- Master kartu dan ilustrasi disediakan developer; admin CRUD kartu bukan fitur MVP.

## Dokumen
- `PRD.md`
- `USER_FLOW.md`
- `GAME_RULES.md`
- `ARCHITECTURE.md`
- `DATABASE_DESIGN.md`
- `UI_UX.md`
- `SECURITY.md`
- `TEST_PLAN.md`
- `IMPLEMENTATION_PLAN.md`
- `SCOPE_AND_ASSUMPTIONS.md`

## Status
Baseline versi 0.2. Aturan draw, scoring, pass, end game, dan duplikasi kartu masih perlu dikunci sebelum schema database final dan coding gameplay.
