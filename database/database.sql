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

INSERT INTO cards (
    game_id,
    card_name,
    description,
    image_path,
    power,
    pawns_cost,
    card_pattern,
    effect,
    effect_positions
)
SELECT
    g.id,
    d.card_name,
    d.description,
    NULL,
    d.power,
    d.pawns_cost,
    d.card_pattern,
    d.effect,
    d.effect_positions
FROM games g
CROSS JOIN (
    SELECT
        'Security Officer' AS card_name,
        'This card has no abilities.' AS description,
        1 AS power,
        1 AS pawns_cost,
        JSON_ARRAY(JSON_ARRAY(0,1),JSON_ARRAY(1,0),JSON_ARRAY(-1,0),JSON_ARRAY(0,-1)) AS card_pattern,
        NULL AS effect,
        NULL AS effect_positions

    UNION ALL SELECT
        'Riot Trooper', 'This card has no abilities.', 3, 2,
        JSON_ARRAY(JSON_ARRAY(0,2),JSON_ARRAY(0,1),JSON_ARRAY(1,0),JSON_ARRAY(0,-1),JSON_ARRAY(0,-2)),
        NULL, NULL

    UNION ALL SELECT
        'J-Unit Sweeper', 'This card has no abilities.', 2, 2,
        JSON_ARRAY(JSON_ARRAY(0,1),JSON_ARRAY(1,1),JSON_ARRAY(0,-1),JSON_ARRAY(1,-1)),
        NULL, NULL

    UNION ALL SELECT
        'Queen Bee', 'This card has no abilities.', 1, 1,
        JSON_ARRAY(JSON_ARRAY(0,2),JSON_ARRAY(0,-2)),
        NULL, NULL

    UNION ALL SELECT
        'Levrikon', 'This card has no abilities.', 2, 1,
        JSON_ARRAY(JSON_ARRAY(1,0),JSON_ARRAY(0,-1)),
        NULL, NULL

    UNION ALL SELECT
        'Grasslands Wolf', 'This card has no abilities.', 2, 1,
        JSON_ARRAY(JSON_ARRAY(1,0),JSON_ARRAY(0,1)),
        NULL, NULL

    UNION ALL SELECT
        'Elphadunk', 'This card has no abilities.', 4, 2,
        JSON_ARRAY(JSON_ARRAY(0,1),JSON_ARRAY(-1,0),JSON_ARRAY(0,-1)),
        NULL, NULL

    UNION ALL SELECT
        'Quetzalcoatl', 'This card has no abilities.', 3, 2,
        JSON_ARRAY(JSON_ARRAY(0,2),JSON_ARRAY(1,1),JSON_ARRAY(1,-1),JSON_ARRAY(0,-2)),
        NULL, NULL

    UNION ALL SELECT
        'Zu', 'This card has no abilities.', 2, 2,
        JSON_ARRAY(JSON_ARRAY(-1,1),JSON_ARRAY(1,1),JSON_ARRAY(-1,-1),JSON_ARRAY(1,-1)),
        NULL, NULL

    UNION ALL SELECT
        'Devil Rider', 'This card has no abilities.', 4, 2,
        JSON_ARRAY(JSON_ARRAY(-2,1),JSON_ARRAY(-2,0),JSON_ARRAY(-1,0),JSON_ARRAY(-2,-1)),
        NULL, NULL

    UNION ALL SELECT
        'Flan', 'This card has no abilities.', 2, 1,
        JSON_ARRAY(JSON_ARRAY(-1,1),JSON_ARRAY(-1,0),JSON_ARRAY(-1,-1)),
        NULL, NULL

    UNION ALL SELECT
        'Crawler', 'This card has no abilities.', 2, 1,
        JSON_ARRAY(JSON_ARRAY(-1,1),JSON_ARRAY(0,1),JSON_ARRAY(-1,-1),JSON_ARRAY(0,-1)),
        NULL, NULL

    UNION ALL SELECT
        'Fleetwing', 'This card has no abilities.', 3, 1,
        JSON_ARRAY(JSON_ARRAY(-2,2),JSON_ARRAY(-1,1),JSON_ARRAY(-1,-1),JSON_ARRAY(-2,-2)),
        NULL, NULL

    UNION ALL SELECT
        'Thug', 'This card has no abilities.', 4, 2,
        JSON_ARRAY(JSON_ARRAY(1,2),JSON_ARRAY(-1,0),JSON_ARRAY(1,0),JSON_ARRAY(1,-2)),
        NULL, NULL

    UNION ALL SELECT
        'Screamer', 'This card has no abilities.', 1, 3,
        JSON_ARRAY(JSON_ARRAY(-1,1),JSON_ARRAY(0,1),JSON_ARRAY(1,1),JSON_ARRAY(-1,0),JSON_ARRAY(1,0),JSON_ARRAY(-1,-1),JSON_ARRAY(0,-1),JSON_ARRAY(1,-1)),
        NULL, NULL

    UNION ALL SELECT
        'Ogre', 'This card has no abilities.', 5, 2,
        JSON_ARRAY(JSON_ARRAY(0,2),JSON_ARRAY(1,2),JSON_ARRAY(0,-2),JSON_ARRAY(1,-2)),
        NULL, NULL

    UNION ALL SELECT
        'Crystalline Crab',
        'Raise the power of allied cards on affected tiles by 2 while this card is in play.',
        1, 1,
        JSON_ARRAY(JSON_ARRAY(-1,0),JSON_ARRAY(0,1),JSON_ARRAY(1,0)),
        JSON_OBJECT('value',2,'target','ally','trigger','continuous'),
        JSON_ARRAY(JSON_ARRAY(0,1))

    UNION ALL SELECT
        'Mu',
        'Raise the power of allied cards on affected tiles by 1 while this card is in play.',
        1, 2,
        JSON_ARRAY(JSON_ARRAY(1,1),JSON_ARRAY(1,0)),
        JSON_OBJECT('value',1,'target','ally','trigger','continuous'),
        JSON_ARRAY(JSON_ARRAY(0,-1))

    UNION ALL SELECT
        'Cactuar',
        'Raise the power of allied cards on affected tiles by 3 while this card is in play.',
        1, 1,
        JSON_ARRAY(JSON_ARRAY(1,0),JSON_ARRAY(0,-1)),
        JSON_OBJECT('value',3,'target','ally','trigger','continuous'),
        JSON_ARRAY(JSON_ARRAY(1,-2))

    UNION ALL SELECT
        'Archdragon',
        'When played, lower the power of enemy cards on affected tiles by 3.',
        3, 1,
        JSON_ARRAY(JSON_ARRAY(-1,1),JSON_ARRAY(-1,-1),JSON_ARRAY(1,0)),
        JSON_OBJECT('value',-3,'target','enemy','trigger','onPlace'),
        JSON_ARRAY(JSON_ARRAY(1,0))
) AS d
WHERE g.game_slug = 'queens-blood';