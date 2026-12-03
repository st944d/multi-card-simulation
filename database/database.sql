CREATE DATABASE multi_card_simulation
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;


USE multi_card_simulation;

-- 1. Data pengguna
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Koleksi kartu utama
CREATE TABLE cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    card_name VARCHAR(100) NOT NULL,
    description TEXT,
    image_path VARCHAR(255) NOT NULL,
    power INT NOT NULL DEFAULT 0,
    card_pattern JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Deck milik pengguna
CREATE TABLE decks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    deck_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    UNIQUE (user_id, deck_name)
);

-- 4. Kartu yang dimasukkan ke dalam deck
CREATE TABLE deck_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    deck_id INT NOT NULL,
    card_id INT NOT NULL,
    card_position TINYINT NOT NULL,

    FOREIGN KEY (deck_id) REFERENCES decks(id)
        ON DELETE CASCADE,

    FOREIGN KEY (card_id) REFERENCES cards(id),

    UNIQUE (deck_id, card_position),
    UNIQUE (deck_id, card_id)
);

-- 5. Riwayat pertandingan
CREATE TABLE matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    deck_id INT NULL,
    difficulty ENUM('easy', 'normal', 'hard') NOT NULL,
    player_score INT NOT NULL DEFAULT 0,
    bot_score INT NOT NULL DEFAULT 0,
    winner ENUM('player', 'bot', 'draw') NULL,
    played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (deck_id) REFERENCES decks(id)
        ON DELETE SET NULL
);

-- 6. Snapshot kartu saat pertandingan
CREATE TABLE match_card_snapshots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    card_id INT NULL,
    card_owner ENUM('player', 'bot') NOT NULL,
    card_name VARCHAR(100) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    power INT NOT NULL,
    card_pattern JSON,
    card_position TINYINT NOT NULL,

    FOREIGN KEY (match_id) REFERENCES matches(id)
        ON DELETE CASCADE,

    FOREIGN KEY (card_id) REFERENCES cards(id)
        ON DELETE SET NULL
);


-- Membuat tabel daftar game
CREATE TABLE games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_name VARCHAR(100) NOT NULL,
    game_slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Menambahkan identitas game pada kartu
ALTER TABLE cards
ADD game_id INT NOT NULL;

ALTER TABLE cards
ADD CONSTRAINT fk_cards_game
FOREIGN KEY (game_id) REFERENCES games(id);

-- Menambahkan identitas game pada deck
ALTER TABLE decks
ADD game_id INT NOT NULL;

ALTER TABLE decks
ADD CONSTRAINT fk_decks_game
FOREIGN KEY (game_id) REFERENCES games(id);

-- Menambahkan identitas game pada pertandingan
ALTER TABLE matches
ADD game_id INT NOT NULL;

ALTER TABLE matches
ADD CONSTRAINT fk_matches_game
FOREIGN KEY (game_id) REFERENCES games(id);


INSERT INTO games (game_name, game_slug, description)
VALUES (
    'Queen''s Blood',
    'queens-blood',
    'A strategic card game inspired by Final Fantasy VII Rebirth.'
);

ALTER TABLE cards
ADD COLUMN pawns_cost INT NOT NULL DEFAULT 1 AFTER power,
ADD COLUMN effect JSON NULL AFTER card_pattern,
ADD COLUMN effect_positions JSON NULL AFTER effect;

CREATE TABLE card_pawn_positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    card_id INT NOT NULL,
    position_order INT NOT NULL,
    row_offset INT NOT NULL,
    column_offset INT NOT NULL,

    CONSTRAINT fk_pawn_card
        FOREIGN KEY (card_id)
        REFERENCES cards(id)
        ON DELETE CASCADE,

    UNIQUE (card_id, position_order)
);

CREATE TABLE card_effects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    card_id INT NOT NULL,
    effect_value INT NOT NULL,
    target VARCHAR(20) NOT NULL,
    trigger_type VARCHAR(30) NOT NULL,

    CONSTRAINT fk_effect_card
        FOREIGN KEY (card_id)
        REFERENCES cards(id)
        ON DELETE CASCADE
);

CREATE TABLE card_effect_positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    effect_id INT NOT NULL,
    position_order INT NOT NULL,
    row_offset INT NOT NULL,
    column_offset INT NOT NULL,

    CONSTRAINT fk_effect_position
        FOREIGN KEY (effect_id)
        REFERENCES card_effects(id)
        ON DELETE CASCADE,

    UNIQUE (effect_id, position_order)
);

ALTER TABLE cards
DROP COLUMN card_pattern,
DROP COLUMN effect,
DROP COLUMN effect_positions;

INSERT INTO cards (
    game_id,
    card_name,
    description,
    image_path,
    power,
    pawns_cost
)
SELECT
    g.id,
    d.card_name,
    NULL,
    '',
    d.power,
    d.pawns_cost
FROM games g
CROSS JOIN (
    SELECT 'Security Officer' AS card_name, 1 AS power, 1 AS pawns_cost
    UNION ALL SELECT 'Riot Trooper', 3, 2
    UNION ALL SELECT 'J-Unit Sweeper', 2, 2
    UNION ALL SELECT 'Queen Bee', 1, 1
    UNION ALL SELECT 'Levrikon', 2, 1
    UNION ALL SELECT 'Grasslands Wolf', 2, 1
    UNION ALL SELECT 'Elphadunk', 4, 2
    UNION ALL SELECT 'Quetzalcoatl', 3, 2
    UNION ALL SELECT 'Zu', 2, 2
    UNION ALL SELECT 'Devil Rider', 4, 2
    UNION ALL SELECT 'Flan', 2, 1
    UNION ALL SELECT 'Crawler', 2, 1
    UNION ALL SELECT 'Fleetwing', 3, 1
    UNION ALL SELECT 'Thug', 4, 2
    UNION ALL SELECT 'Screamer', 1, 3
    UNION ALL SELECT 'Ogre', 5, 2
    UNION ALL SELECT 'Crystalline Crab', 1, 1
    UNION ALL SELECT 'Mu', 1, 2
    UNION ALL SELECT 'Cactuar', 1, 1
    UNION ALL SELECT 'Archdragon', 3, 1
) AS d
WHERE g.game_slug = 'queens-blood'
AND NOT EXISTS (
    SELECT 1
    FROM cards c
    WHERE c.game_id = g.id
    AND c.card_name = d.card_name
);

INSERT INTO card_pawn_positions
    (card_id, position_order, row_offset, column_offset)

SELECT
    c.id,
    p.position_order,
    p.row_offset,
    p.column_offset

FROM cards c

JOIN games g ON c.game_id = g.id

CROSS JOIN (
    SELECT 1 AS position_order, -1 AS row_offset, 0 AS column_offset
    UNION ALL
    SELECT 2, 1, 0
    UNION ALL
    SELECT 3, 0, -1
    UNION ALL
    SELECT 4, 0, 1
) p

WHERE g.game_slug = 'queens-blood';

INSERT INTO card_effects
    (card_id, effect_value, target, trigger_type)

SELECT
    c.id,
    1,
    'ally',
    'on_play'

FROM cards c
JOIN games g ON g.id = c.game_id

WHERE g.game_slug = 'queens-blood'
AND c.card_name = 'Queen Bee'
AND NOT EXISTS (
    SELECT 1
    FROM card_effects e
    WHERE e.card_id = c.id
);

INSERT INTO card_effects
    (card_id, effect_value, target, trigger_type)

SELECT
    c.id,
    1,
    'enemy',
    'on_play'

FROM cards c
JOIN games g ON g.id = c.game_id

WHERE g.game_slug = 'queens-blood'
AND c.card_name = 'Archdragon'
AND NOT EXISTS (
    SELECT 1
    FROM card_effects e
    WHERE e.card_id = c.id
);

INSERT INTO card_effect_positions
    (effect_id, position_order, row_offset, column_offset)

SELECT
    e.id,
    p.position_order,
    p.row_offset,
    p.column_offset

FROM card_effects e

JOIN (
    SELECT 1 AS position_order, -1 AS row_offset, 0 AS column_offset
    UNION ALL SELECT 2, 1, 0
    UNION ALL SELECT 3, 0, -1
    UNION ALL SELECT 4, 0, 1
) p

JOIN cards c ON c.id = e.card_id
JOIN games g ON g.id = c.game_id

WHERE g.game_slug = 'queens-blood'
AND e.trigger_type = 'on_play'
AND NOT EXISTS (
    SELECT 1
    FROM card_effect_positions ep
    WHERE ep.effect_id = e.id
      AND ep.position_order = p.position_order
);

ALTER TABLE deck_cards
DROP INDEX deck_id_2;

UPDATE cards SET image_path = 'assets/cards/queens-blood/01 Security Officer.png' WHERE id = 1;
UPDATE cards SET image_path = 'assets/cards/queens-blood/02 Riot Trooper.png' WHERE id = 2;
UPDATE cards SET image_path = 'assets/cards/queens-blood/04 J-Unit Sweeper.png' WHERE id = 3;
UPDATE cards SET image_path = 'assets/cards/queens-blood/05 Queen Bee.png' WHERE id = 4;
UPDATE cards SET image_path = 'assets/cards/queens-blood/07 Levikron.png' WHERE id = 5;
UPDATE cards SET image_path = 'assets/cards/queens-blood/08 Grasslands Wolf.png' WHERE id = 6;
UPDATE cards SET image_path = 'assets/cards/queens-blood/09 Elphadunk.png' WHERE id = 7;
UPDATE cards SET image_path = 'assets/cards/queens-blood/10 Quetzalcoatl.png' WHERE id = 8;
UPDATE cards SET image_path = 'assets/cards/queens-blood/11 Zu.png' WHERE id = 9;
UPDATE cards SET image_path = 'assets/cards/queens-blood/12 Devil Rider.png' WHERE id = 10;

UPDATE cards SET image_path = 'assets/cards/queens-blood/01 Security Officer.png'
WHERE card_name = 'Security Officer';

UPDATE cards SET image_path = 'assets/cards/queens-blood/02 Riot Trooper.png'
WHERE card_name = 'Riot Trooper';

UPDATE cards SET image_path = 'assets/cards/queens-blood/04 J-Unit Sweeper.png'
WHERE card_name = 'J-Unit Sweeper';

UPDATE cards SET image_path = 'assets/cards/queens-blood/05 Queen Bee.png'
WHERE card_name = 'Queen Bee';

UPDATE cards SET image_path = 'assets/cards/queens-blood/07 Levikron.png'
WHERE card_name = 'Levrikon';

UPDATE cards SET image_path = 'assets/cards/queens-blood/08 Grasslands Wolf.png'
WHERE card_name = 'Grasslands Wolf';

UPDATE cards SET image_path = 'assets/cards/queens-blood/11 Elphadunk.png'
WHERE card_name = 'Elphadunk';

UPDATE cards SET image_path = 'assets/cards/queens-blood/14 Quetzalcoatl.png'
WHERE card_name = 'Quetzalcoatl';

UPDATE cards SET image_path = 'assets/cards/queens-blood/15 Zu.png'
WHERE card_name = 'Zu';

UPDATE cards SET image_path = 'assets/cards/queens-blood/16 Devil Rider.png'
WHERE card_name = 'Devil Rider';

UPDATE cards SET image_path = 'assets/cards/queens-blood/01 Security Officer.png'
WHERE card_name = 'Security Officer';

UPDATE cards SET image_path = 'assets/cards/queens-blood/02 Riot Trooper.png'
WHERE card_name = 'Riot Trooper';

UPDATE cards SET image_path = 'assets/cards/queens-blood/04 J-Unit Sweeper.png'
WHERE card_name = 'J-Unit Sweeper';

UPDATE cards SET image_path = 'assets/cards/queens-blood/05 Queen Bee.png'
WHERE card_name = 'Queen Bee';

UPDATE cards SET image_path = 'assets/cards/queens-blood/07 Levikron.png'
WHERE card_name = 'Levrikon';

UPDATE cards SET image_path = 'assets/cards/queens-blood/08 Grasslands Wolf.png'
WHERE card_name = 'Grasslands Wolf';

UPDATE cards SET image_path = 'assets/cards/queens-blood/11 Elphadunk.png'
WHERE card_name = 'Elphadunk';

UPDATE cards SET image_path = 'assets/cards/queens-blood/14 Quetzalcoatl.png'
WHERE card_name = 'Quetzalcoatl';

UPDATE cards SET image_path = 'assets/cards/queens-blood/15 Zu.png'
WHERE card_name = 'Zu';

UPDATE cards SET image_path = 'assets/cards/queens-blood/16 Devil Rider.png'
WHERE card_name = 'Devil Rider';

UPDATE cards SET image_path = 'assets/cards/queens-blood/18 Flan.png'
WHERE card_name = 'Flan';

UPDATE cards SET image_path = 'assets/cards/queens-blood/19 Crawler.png'
WHERE card_name = 'Crawler';

UPDATE cards SET image_path = 'assets/cards/queens-blood/23 Fleetwing.png'
WHERE card_name = 'Fleetwing';

UPDATE cards SET image_path = 'assets/cards/queens-blood/42 Thug.png'
WHERE card_name = 'Thug';

UPDATE cards SET image_path = 'assets/cards/queens-blood/17 Screamer.png'
WHERE card_name = 'Screamer';

UPDATE cards SET image_path = 'assets/cards/queens-blood/21 Ogre.png'
WHERE card_name = 'Ogre';

UPDATE cards SET image_path = 'assets/cards/queens-blood/13 Crystalline Crab.png'
WHERE card_name = 'Crystalline Crab';

UPDATE cards SET image_path = 'assets/cards/queens-blood/09 Mu.png'
WHERE card_name = 'Mu';

UPDATE cards SET image_path = 'assets/cards/queens-blood/12 Cactuar.png'
WHERE card_name = 'Cactuar';

UPDATE cards SET image_path = 'assets/cards/queens-blood/20 Archdragon.png'
WHERE card_name = 'Archdragon';

CREATE TABLE match_board_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    snapshot_id INT NOT NULL,
    board_row TINYINT NOT NULL,
    board_column TINYINT NOT NULL,
    placed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_board_cell (
        match_id,
        board_row,
        board_column
    ),

    UNIQUE KEY unique_placed_card (snapshot_id),

    CONSTRAINT fk_board_match
        FOREIGN KEY (match_id)
        REFERENCES matches(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_board_snapshot
        FOREIGN KEY (snapshot_id)
        REFERENCES match_card_snapshots(id)
        ON DELETE CASCADE
);

-- Pola pawn untuk 20 kartu yang tersedia pada referensi React fan-made.
-- Perhatian: referensi tersebut tidak menyediakan pola untuk seluruh 145 kartu.
-- Jalankan pada database multi_card_simulation.

DELETE p
FROM card_pawn_positions p
JOIN cards c ON c.id = p.card_id
JOIN games g ON g.id = c.game_id
WHERE g.game_slug = 'queens-blood';

INSERT INTO card_pawn_positions
    (card_id, position_order, row_offset, column_offset)
SELECT c.id, p.position_order, p.row_offset, p.column_offset
FROM cards c
JOIN games g ON g.id = c.game_id
JOIN (
    SELECT 'Security Officer' AS card_name, 1 AS position_order, -1 AS row_offset, 0 AS column_offset
    UNION ALL SELECT 'Security Officer', 2, 0, 1
    UNION ALL SELECT 'Security Officer', 3, 0, -1
    UNION ALL SELECT 'Security Officer', 4, 1, 0
    UNION ALL SELECT 'Riot Trooper', 1, -2, 0
    UNION ALL SELECT 'Riot Trooper', 2, -1, 0
    UNION ALL SELECT 'Riot Trooper', 3, 0, 1
    UNION ALL SELECT 'Riot Trooper', 4, 1, 0
    UNION ALL SELECT 'Riot Trooper', 5, 2, 0
    UNION ALL SELECT 'J-Unit Sweeper', 1, -1, 0
    UNION ALL SELECT 'J-Unit Sweeper', 2, -1, 1
    UNION ALL SELECT 'J-Unit Sweeper', 3, 1, 0
    UNION ALL SELECT 'J-Unit Sweeper', 4, 1, 1
    UNION ALL SELECT 'Queen Bee', 1, -2, 0
    UNION ALL SELECT 'Queen Bee', 2, 2, 0
    UNION ALL SELECT 'Levrikon', 1, 0, 1
    UNION ALL SELECT 'Levrikon', 2, 1, 0
    UNION ALL SELECT 'Grasslands Wolf', 1, 0, 1
    UNION ALL SELECT 'Grasslands Wolf', 2, -1, 0
    UNION ALL SELECT 'Elphadunk', 1, -1, 0
    UNION ALL SELECT 'Elphadunk', 2, 0, -1
    UNION ALL SELECT 'Elphadunk', 3, 1, 0
    UNION ALL SELECT 'Quetzalcoatl', 1, -2, 0
    UNION ALL SELECT 'Quetzalcoatl', 2, -1, 1
    UNION ALL SELECT 'Quetzalcoatl', 3, 1, 1
    UNION ALL SELECT 'Quetzalcoatl', 4, 2, 0
    UNION ALL SELECT 'Zu', 1, -1, -1
    UNION ALL SELECT 'Zu', 2, -1, 1
    UNION ALL SELECT 'Zu', 3, 1, -1
    UNION ALL SELECT 'Zu', 4, 1, 1
    UNION ALL SELECT 'Devil Rider', 1, -1, -2
    UNION ALL SELECT 'Devil Rider', 2, 0, -2
    UNION ALL SELECT 'Devil Rider', 3, 0, -1
    UNION ALL SELECT 'Devil Rider', 4, 1, -2
    UNION ALL SELECT 'Flan', 1, -1, -1
    UNION ALL SELECT 'Flan', 2, 0, -1
    UNION ALL SELECT 'Flan', 3, 1, -1
    UNION ALL SELECT 'Crawler', 1, -1, -1
    UNION ALL SELECT 'Crawler', 2, -1, 0
    UNION ALL SELECT 'Crawler', 3, 1, -1
    UNION ALL SELECT 'Crawler', 4, 1, 0
    UNION ALL SELECT 'Fleetwing', 1, -2, -2
    UNION ALL SELECT 'Fleetwing', 2, -1, -1
    UNION ALL SELECT 'Fleetwing', 3, 1, -1
    UNION ALL SELECT 'Fleetwing', 4, 2, -2
    UNION ALL SELECT 'Thug', 1, -2, 1
    UNION ALL SELECT 'Thug', 2, 0, -1
    UNION ALL SELECT 'Thug', 3, 0, 1
    UNION ALL SELECT 'Thug', 4, 2, 1
    UNION ALL SELECT 'Screamer', 1, -1, -1
    UNION ALL SELECT 'Screamer', 2, -1, 0
    UNION ALL SELECT 'Screamer', 3, -1, 1
    UNION ALL SELECT 'Screamer', 4, 0, -1
    UNION ALL SELECT 'Screamer', 5, 0, 1
    UNION ALL SELECT 'Screamer', 6, 1, -1
    UNION ALL SELECT 'Screamer', 7, 1, 0
    UNION ALL SELECT 'Screamer', 8, 1, 1
    UNION ALL SELECT 'Ogre', 1, -2, 0
    UNION ALL SELECT 'Ogre', 2, -2, 1
    UNION ALL SELECT 'Ogre', 3, 2, 0
    UNION ALL SELECT 'Ogre', 4, 2, 1
    UNION ALL SELECT 'Crystalline Crab', 1, 0, -1
    UNION ALL SELECT 'Crystalline Crab', 2, -1, 0
    UNION ALL SELECT 'Crystalline Crab', 3, 0, 1
    UNION ALL SELECT 'Mu', 1, -1, 1
    UNION ALL SELECT 'Mu', 2, 0, 1
    UNION ALL SELECT 'Cactuar', 1, 0, 1
    UNION ALL SELECT 'Cactuar', 2, 1, 0
    UNION ALL SELECT 'Archdragon', 1, -1, -1
    UNION ALL SELECT 'Archdragon', 2, 1, -1
    UNION ALL SELECT 'Archdragon', 3, 0, 1
) p ON p.card_name = c.card_name
WHERE g.game_slug = 'queens-blood';
