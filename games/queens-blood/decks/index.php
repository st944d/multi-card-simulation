
<?php
require_once __DIR__ . "/../../../includes/auth-check.php";
require_once __DIR__ . "/../../../config/database.php";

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
    http_response_code(404);
    die("Game Queen's Blood tidak ditemukan.");
}

$gameId = (int) $game["id"];

// CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Normalisasi lokasi gambar
function getCardImageUrl($path)
{
    $path = str_replace("\\", "/", trim($path ?? ""));

    $position = strpos($path, "assets/");

    if ($position !== false) {
        $path = substr($path, $position);
    }

    return "/multi-card-simulation/" . ltrim($path, "/");
}

// Ambil daftar deck milik pemain
$stmt = $pdo->prepare("
    SELECT
        d.id,
        d.deck_name,
        d.deck_description,
        d.created_at,
        d.updated_at,
        COUNT(dc.id) AS card_count
    FROM decks d
    LEFT JOIN deck_cards dc ON dc.deck_id = d.id
    WHERE d.user_id = ? AND d.game_id = ?
    GROUP BY
        d.id,
        d.deck_name,
        d.deck_description,
        d.created_at,
        d.updated_at
    ORDER BY d.updated_at DESC, d.id DESC
");

$stmt->execute([$userId, $gameId]);
$decks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Siapkan tempat penyimpanan kartu setiap deck
$deckCards = [];
$pawnPositions = [];

foreach ($decks as $deck) {
    $deckCards[(int) $deck["id"]] = [];
}

// Ambil seluruh kartu dari deck milik pemain
if (!empty($decks)) {

    $stmt = $pdo->prepare("
        SELECT
            d.id AS deck_id,
            dc.id AS deck_card_id,
            dc.card_position,
            c.id AS card_id,
            c.card_name,
            c.description,
            c.image_path,
            c.power,
            c.pawns_cost
        FROM decks d
        JOIN deck_cards dc ON dc.deck_id = d.id
        JOIN cards c ON c.id = dc.card_id
        WHERE d.user_id = ?
          AND d.game_id = ?
          AND c.game_id = ?
        ORDER BY d.id, dc.card_position ASC
    ");

    $stmt->execute([$userId, $gameId, $gameId]);
    $allCards = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($allCards as $card) {
        $deckId = (int) $card["deck_id"];

        $deckCards[$deckId][] = $card;
    }

    // Ambil pola pawn untuk kartu-kartu dalam deck
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            cpp.card_id,
            cpp.row_offset,
            cpp.column_offset
        FROM card_pawn_positions cpp
        JOIN cards c ON c.id = cpp.card_id
        JOIN deck_cards dc ON dc.card_id = c.id
        JOIN decks d ON d.id = dc.deck_id
        WHERE d.user_id = ?
          AND d.game_id = ?
          AND c.game_id = ?
        ORDER BY cpp.card_id
    ");

    $stmt->execute([$userId, $gameId, $gameId]);
    $pawnRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($pawnRows as $pawn) {

        $cardId = (int) $pawn["card_id"];

        $pawnPositions[$cardId][] = [
            "row" => (int) $pawn["row_offset"],
            "column" => (int) $pawn["column_offset"]
        ];
    }
}

// Pesan status
$message = "";

if (isset($_GET["status"])) {

    $messages = [
        "created" => "Deck berhasil dibuat.",
        "updated" => "Deck berhasil diperbarui.",
        "deleted" => "Deck berhasil dihapus."
    ];

    $message = $messages[$_GET["status"]] ?? "";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Deck Management - Queen's Blood</title>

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
            max-width: 1200px;
            margin: auto;
        }

        header {
            max-width: 1200px;
            margin: 0 auto 30px;
        }

        a {
            color: #78b7ff;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        h1, h2, h3 {
            margin-top: 0;
        }

        .top-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .create-button {
            display: inline-block;
            padding: 12px 18px;
            background: #2376c9;
            color: white;
            border-radius: 7px;
            font-weight: bold;
        }

        .create-button:hover {
            background: #328be3;
            text-decoration: none;
        }

        .success-message {
            padding: 12px;
            margin-bottom: 20px;
            background: #204735;
            color: #a5efc1;
            border-radius: 7px;
        }

        .deck-item {
            margin-bottom: 25px;
            padding: 22px;
            background: #1b2230;
            border: 1px solid #303a4d;
            border-radius: 12px;
        }

        .deck-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }

        .deck-header h3 {
            margin-bottom: 8px;
        }

        .deck-description {
            margin: 0;
            color: #aebbd0;
            font-size: 13px;
            line-height: 1.5;
        }

        .deck-count {
            color: #75c7ff;
            font-weight: bold;
            white-space: nowrap;
        }

        .deck-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 18px;
        }

        .edit-button,
        .delete-button {
            display: inline-block;
            padding: 9px 14px;
            border: 0;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
        }

        .edit-button {
            background: #2376c9;
            color: white;
        }

        .edit-button:hover {
            background: #328be3;
            text-decoration: none;
        }

        .delete-button {
            background: #a83d48;
            color: white;
        }

        .delete-button:hover {
            background: #c34b57;
        }

        .deck-cards-wrapper {
            margin-top: 18px;
        }

        .deck-cards-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }

        .deck-cards-heading h4 {
            margin: 0;
        }

        .scroll-hint {
            color: #8998ae;
            font-size: 12px;
        }

        /* Baris kartu horizontal */
        .card-container {
            display: flex;
            gap: 14px;
            overflow-x: auto;
            overflow-y: hidden;
            padding: 5px 4px 16px;
            scroll-behavior: smooth;
            scrollbar-width: thin;
            scrollbar-color: #52647e #202a39;
        }

        .card-container::-webkit-scrollbar {
            height: 8px;
        }

        .card-container::-webkit-scrollbar-track {
            background: #202a39;
            border-radius: 10px;
        }

        .card-container::-webkit-scrollbar-thumb {
            background: #52647e;
            border-radius: 10px;
        }

        .card-item {
            flex: 0 0 155px;
            width: 155px;
            min-width: 155px;
            padding: 10px;
            background: #252e3e;
            border: 1px solid #3a465b;
            border-radius: 10px;
            text-align: center;
        }

        .card-image {
            display: block;
            width: 100%;
            aspect-ratio: 3 / 4;
            object-fit: contain;
            background: #111722;
            border-radius: 6px;
        }

        .card-name {
            margin: 10px 0 6px;
            font-size: 14px;
            font-weight: bold;
            line-height: 1.4;
        }

        .card-stats {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            margin: 8px 0;
            font-size: 12px;
            color: #c4d0df;
        }

        .pawn-pattern {
            display: grid;
            grid-template-columns: repeat(5, 13px);
            grid-template-rows: repeat(5, 13px);
            gap: 3px;
            justify-content: center;
            margin: 10px auto;
        }

        .pawn-cell {
            width: 13px;
            height: 13px;
            background: #111722;
            border: 1px solid #46536a;
            border-radius: 3px;
        }

        .pawn-cell.active {
            background: #75baff;
            border-color: #75baff;
        }

        .pawn-cell.origin {
            background: #e5b94b;
            border-color: #e5b94b;
        }

        .card-description {
            min-height: 34px;
            margin: 8px 0 0;
            font-size: 11px;
            line-height: 1.4;
            color: #aebbd0;
            overflow-wrap: anywhere;
        }

        .empty-deck {
            padding: 25px 15px;
            color: #9eacc0;
            text-align: center;
            border: 2px dashed #46536a;
            border-radius: 10px;
        }

        .empty-cards {
            padding: 20px;
            color: #9eacc0;
            text-align: center;
            background: #202a39;
            border-radius: 8px;
        }

        .delete-form {
            margin: 0;
        }

        @media (max-width: 600px) {
            body {
                padding: 14px;
            }

            .deck-item {
                padding: 15px;
            }

            .card-item {
                flex-basis: 145px;
                width: 145px;
                min-width: 145px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Deck Management</h1>
    <a href="../index.php">← Kembali ke Queen's Blood</a>
</header>

<main>

    <?php if ($message !== ""): ?>
        <div class="success-message">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <div class="top-actions">
        <h2>Deck Milikmu</h2>

        <a href="create.php" class="create-button">
            + Create New Deck
        </a>
    </div>

    <?php if (empty($decks)): ?>

        <div class="empty-deck">
            <p>Kamu belum memiliki deck.</p>

            <a href="create.php">
                Buat deck pertamamu sekarang.
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($decks as $deck): ?>

            <?php
                $deckId = (int) $deck["id"];
                $cards = $deckCards[$deckId] ?? [];
            ?>

            <article class="deck-item">

                <div class="deck-header">

                    <div>
                        <h3>
                            <?= htmlspecialchars(
                                $deck["deck_name"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </h3>

                        <?php if (!empty($deck["deck_description"])): ?>
                            <p class="deck-description">
                                <?= nl2br(htmlspecialchars(
                                    $deck["deck_description"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                )) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <span class="deck-count">
                        <?= (int) $deck["card_count"] ?> / 15 Cards
                    </span>

                </div>

                <div class="deck-cards-wrapper">

                    <div class="deck-cards-heading">
                        <h4>Cards in Deck</h4>

                        <?php if (count($cards) > 4): ?>
                            <span class="scroll-hint">
                                Geser untuk melihat kartu lainnya →
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($cards)): ?>

                        <div class="empty-cards">
                            Deck ini belum memiliki kartu.
                        </div>

                    <?php else: ?>

                        <div class="card-container">

                            <?php foreach ($cards as $card): ?>

                                <?php
                                    $cardId = (int) $card["card_id"];

                                    $imageUrl = getCardImageUrl(
                                        $card["image_path"]
                                    );

                                    $cardPawnPositions =
                                        $pawnPositions[$cardId] ?? [];
                                ?>

                                <div class="card-item">

                                    <?php if (!empty($card["image_path"])): ?>

                                        <img
                                            src="<?= htmlspecialchars(
                                                $imageUrl,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>"
                                            alt="<?= htmlspecialchars(
                                                $card["card_name"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>"
                                            class="card-image"
                                            loading="lazy"
                                            onerror="this.style.display='none';"
                                        >

                                    <?php else: ?>

                                        <div
                                            class="card-image"
                                            style="display:flex;align-items:center;justify-content:center;"
                                        >
                                            No Image
                                        </div>

                                    <?php endif; ?>

                                    <h3 class="card-name">
                                        <?= htmlspecialchars(
                                            $card["card_name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </h3>

                                    <div class="card-stats">

                                        <span>
                                            Power: <?= (int) $card["power"] ?>
                                        </span>

                                        <span>
                                            Pawn: <?= (int) $card["pawns_cost"] ?>
                                        </span>

                                    </div>

                                    <div class="pawn-pattern">

                                        <?php for ($row = -2; $row <= 2; $row++): ?>

                                            <?php for ($column = -2; $column <= 2; $column++): ?>

                                                <?php
                                                    $isActive = false;

                                                    foreach ($cardPawnPositions as $position) {

                                                        if (
                                                            $position["row"] === $row &&
                                                            $position["column"] === $column
                                                        ) {
                                                            $isActive = true;
                                                            break;
                                                        }
                                                    }

                                                    $class = "pawn-cell";

                                                    if ($row === 0 && $column === 0) {
                                                        $class .= " origin";
                                                    } elseif ($isActive) {
                                                        $class .= " active";
                                                    }
                                                ?>

                                                <span class="<?= $class ?>"></span>

                                            <?php endfor; ?>

                                        <?php endfor; ?>

                                    </div>

                                    <p class="card-description">
                                        <?= htmlspecialchars(
                                            $card["description"] ?? "",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </p>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>

                <div class="deck-actions">

                    <a
                        href="edit.php?id=<?= $deckId ?>"
                        class="edit-button"
                    >
                        Edit Deck
                    </a>

                    <form
                        action="delete.php"
                        method="POST"
                        class="delete-form"
                        onsubmit="return confirm('Yakin ingin menghapus deck ini?');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $_SESSION["csrf_token"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="deck_id"
                            value="<?= $deckId ?>"
                        >

                        <button type="submit" class="delete-button">
                            Delete Deck
                        </button>

                    </form>

                </div>

            </article>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

</body>
</html>
