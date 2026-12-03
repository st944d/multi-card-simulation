
<?php
require_once __DIR__ . "/../../includes/auth-check.php";
require_once __DIR__ . "/../../config/database.php";

$userId = (int) $_SESSION["user_id"];

// Ambil ID game Queen's Blood
$stmt = $pdo->prepare("
    SELECT id
    FROM games
    WHERE game_slug = ?
");

$stmt->execute(["queens-blood"]);
$game = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$game) {
    die("Game Queen's Blood tidak ditemukan.");
}

$gameId = (int) $game["id"];

// CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Ambil deck milik pemain
$stmt = $pdo->prepare("
    SELECT
        d.id,
        d.deck_name,
        COUNT(dc.id) AS card_count
    FROM decks d
    LEFT JOIN deck_cards dc ON dc.deck_id = d.id
    WHERE d.user_id = ?
      AND d.game_id = ?
    GROUP BY d.id, d.deck_name
    ORDER BY d.updated_at DESC, d.id DESC
");

$stmt->execute([$userId, $gameId]);
$decks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

// Proses mulai pertandingan
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $deckId = filter_var(
        $_POST["deck_id"] ?? "",
        FILTER_VALIDATE_INT
    );

    $difficulty = $_POST["difficulty"] ?? "";

    // Validasi CSRF
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {
        $errors[] = "Permintaan tidak valid. Silakan coba lagi.";
    }

    // Validasi deck
    if (!$deckId || $deckId <= 0) {
        $errors[] = "Silakan pilih deck terlebih dahulu.";
    }

    // Validasi difficulty
    $allowedDifficulties = ["easy", "normal", "hard"];

    if (!in_array($difficulty, $allowedDifficulties, true)) {
        $errors[] = "Tingkat kesulitan tidak valid.";
    }

    if (empty($errors)) {

        try {

            // Pastikan deck benar-benar milik pemain
            $stmt = $pdo->prepare("
                SELECT
                    d.id,
                    d.deck_name,
                    COUNT(dc.id) AS card_count
                FROM decks d
                LEFT JOIN deck_cards dc ON dc.deck_id = d.id
                WHERE d.id = ?
                  AND d.user_id = ?
                  AND d.game_id = ?
                GROUP BY d.id, d.deck_name
            ");

            $stmt->execute([$deckId, $userId, $gameId]);
            $selectedDeck = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$selectedDeck) {
                throw new Exception(
                    "Deck tidak ditemukan atau bukan milikmu."
                );
            }

            if ((int) $selectedDeck["card_count"] !== 15) {
                throw new Exception(
                    "Deck harus berisi tepat 15 kartu."
                );
            }

            // Ambil 15 kartu pemain
            $stmt = $pdo->prepare("
                SELECT
                    c.id,
                    c.card_name,
                    c.image_path,
                    c.power,
                    dc.card_position
                FROM deck_cards dc
                JOIN cards c ON dc.card_id = c.id
                WHERE dc.deck_id = ?
                  AND c.game_id = ?
                ORDER BY dc.card_position ASC
            ");

            $stmt->execute([$deckId, $gameId]);
            $playerCards = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($playerCards) !== 15) {
                throw new Exception(
                    "Data kartu deck tidak valid."
                );
            }

            // Ambil 15 kartu bot secara acak
            $stmt = $pdo->prepare("
                SELECT
                    id,
                    card_name,
                    image_path,
                    power
                FROM cards
                WHERE game_id = ?
                ORDER BY RAND()
                LIMIT 15
            ");

            $stmt->execute([$gameId]);
            $botCards = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($botCards) !== 15) {
                throw new Exception(
                    "Jumlah kartu dalam katalog belum mencukupi."
                );
            }

            // Mulai transaksi database
            $pdo->beginTransaction();

            // Buat pertandingan
            $stmt = $pdo->prepare("
                INSERT INTO matches (
                    user_id,
                    deck_id,
                    difficulty,
                    player_score,
                    bot_score,
                    winner,
                    game_id
                ) VALUES (?, ?, ?, 0, 0, NULL, ?)
            ");

            $stmt->execute([
                $userId,
                $deckId,
                $difficulty,
                $gameId
            ]);

            $matchId = (int) $pdo->lastInsertId();

            // Query untuk menyimpan snapshot kartu
            $snapshotStmt = $pdo->prepare("
                INSERT INTO match_card_snapshots (
                    match_id,
                    card_id,
                    card_owner,
                    card_name,
                    image_path,
                    power,
                    card_position
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            // Simpan snapshot kartu pemain
            foreach ($playerCards as $card) {

                $snapshotStmt->execute([
                    $matchId,
                    $card["id"],
                    "player",
                    $card["card_name"],
                    $card["image_path"],
                    $card["power"],
                    $card["card_position"]
                ]);
            }

            // Simpan snapshot kartu bot
            foreach ($botCards as $index => $card) {

                $snapshotStmt->execute([
                    $matchId,
                    $card["id"],
                    "bot",
                    $card["card_name"],
                    $card["image_path"],
                    $card["power"],
                    $index + 1
                ]);
            }

            // Simpan semua perubahan
            $pdo->commit();

            // Simpan pertandingan aktif di session
            $_SESSION["qb_selected_deck_id"] = $deckId;
            $_SESSION["qb_active_match_id"] = $matchId;

            header("Location: game.php");
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Queen's Blood database error: " . $e->getMessage());

            $errors[] = "Terjadi kesalahan saat menyimpan pertandingan.";

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Choose Deck - Queen's Blood</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #10141c;
            color: #f1f3f5;
            font-family: Arial, sans-serif;
        }

        main {
            max-width: 800px;
            margin: auto;
        }

        a {
            color: #78b7ff;
            text-decoration: none;
        }

        .deck-list {
            display: grid;
            gap: 14px;
            margin-top: 24px;
        }

        .deck-item {
            padding: 18px;
            background: #1b2230;
            border: 1px solid #303a4d;
            border-radius: 10px;
        }

        .deck-item h3 {
            margin-top: 0;
        }

        select {
            display: block;
            width: 100%;
            max-width: 250px;
            padding: 10px;
            margin-top: 8px;
            background: #263449;
            color: white;
            border: 1px solid #526176;
            border-radius: 6px;
        }

        button {
            margin-top: 15px;
            padding: 10px 16px;
            background: #2376c9;
            color: white;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
        }

        button:disabled {
            background: #46536a;
            cursor: not-allowed;
        }

        .valid {
            color: #75d69c;
        }

        .invalid {
            color: #ff9292;
        }

        .error-message {
            padding: 12px;
            margin-top: 15px;
            background: #51272d;
            color: #ffb9b9;
            border-radius: 7px;
        }

        .empty {
            padding: 20px;
            background: #1b2230;
            border-radius: 10px;
            color: #aebbd0;
        }
    </style>
</head>

<body>

<main>

    <h1>Choose Your Deck</h1>

    <p>Pilih deck dan tingkat kesulitan bot.</p>

    <p>
        <a href="index.php">← Kembali ke Queen's Blood</a>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endforeach; ?>

    <?php if (empty($decks)): ?>

        <div class="empty">
            Kamu belum memiliki deck.
            <a href="decks/create.php">Buat deck terlebih dahulu.</a>
        </div>

    <?php else: ?>

        <div class="deck-list">

            <?php foreach ($decks as $deck): ?>

                <?php
                    $cardCount = (int) $deck["card_count"];
                    $isValid = $cardCount === 15;
                ?>

                <div class="deck-item">

                    <h3>
                        <?= htmlspecialchars($deck["deck_name"]) ?>
                    </h3>

                    <p>
                        Jumlah kartu: <?= $cardCount ?> / 15
                    </p>

                    <?php if ($isValid): ?>

                        <p class="valid">
                            Deck siap digunakan.
                        </p>

                    <?php else: ?>

                        <p class="invalid">
                            Deck belum memenuhi persyaratan.
                        </p>

                    <?php endif; ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                        >

                        <input
                            type="hidden"
                            name="deck_id"
                            value="<?= (int) $deck["id"] ?>"
                        >

                        <label for="difficulty-<?= (int) $deck["id"] ?>">
                            Tingkat Kesulitan
                        </label>

                        <select
                            name="difficulty"
                            id="difficulty-<?= (int) $deck["id"] ?>"
                            required
                        >
                            <option value="easy">Easy</option>
                            <option value="normal" selected>Normal</option>
                            <option value="hard">Hard</option>
                        </select>

                        <button
                            type="submit"
                            <?= !$isValid ? "disabled" : "" ?>
                        >
                            Start Match
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html> 