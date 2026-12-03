<?php
require_once __DIR__ . "/../../includes/auth-check.php";
require_once __DIR__ . "/../../config/database.php";

$userId = (int) ($_SESSION["user_id"] ?? 0);
$matchId = (int) ($_SESSION["qb_active_match_id"] ?? 0);

if ($matchId <= 0) {
    header("Location: start.php");
    exit;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function getCardImageUrl($imagePath): string
{
    if (empty($imagePath)) {
        return "";
    }

    return "../../" . ltrim((string) $imagePath, "/");
}

function getBoardState(PDO $pdo, int $matchId): array
{
    $pawnCounts = ["player" => [], "bot" => []];
    for ($row = 1; $row <= 3; $row++) {
        for ($column = 1; $column <= 5; $column++) {
            // Player starts from the left edge; bot starts from the right edge.
            $pawnCounts["player"][$row][$column] = ($column === 1) ? 1 : 0;
            $pawnCounts["bot"][$row][$column] = ($column === 5) ? 1 : 0;
        }
    }

    $stmt = $pdo->prepare("
        SELECT
            b.board_row,
            b.board_column,
            s.card_owner,
            s.card_id
        FROM match_board_cards b
        JOIN match_card_snapshots s ON s.id = b.snapshot_id
        WHERE b.match_id = ?
    ");
    $stmt->execute([$matchId]);
    $placed = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $occupied = [];
    foreach ($placed as $card) {
        $key = (int) $card["board_row"] . "-" . (int) $card["board_column"];
        $occupied[$key] = $card["card_owner"];

        if (empty($card["card_id"])) {
            continue;
        }

        $patternStmt = $pdo->prepare("
            SELECT row_offset, column_offset
            FROM card_pawn_positions
            WHERE card_id = ?
            ORDER BY position_order
        ");
        $patternStmt->execute([(int) $card["card_id"]]);

        foreach ($patternStmt->fetchAll(PDO::FETCH_ASSOC) as $pawn) {
            $targetRow = (int) $card["board_row"] + (int) $pawn["row_offset"];

            // Pawn patterns are stored from the player's perspective.
            // Mirror horizontal movement for the bot, which advances right-to-left.
            $columnOffset = (int) $pawn["column_offset"];
            if ($card["card_owner"] === "bot") {
                $columnOffset *= -1;
            }
            $targetColumn = (int) $card["board_column"] + $columnOffset;

            if ($targetRow >= 1 && $targetRow <= 3 && $targetColumn >= 1 && $targetColumn <= 5) {
                $pawnCounts[$card["card_owner"]][$targetRow][$targetColumn]++;
            }
        }
    }

    return [$pawnCounts, $occupied, $placed];
}

function getLegalMoves(array $cards, string $owner, array $pawnCounts, array $occupied): array
{
    $moves = [];

    foreach ($cards as $card) {
        $cost = max(1, (int) ($card["pawns_cost"] ?? 1));

        for ($row = 1; $row <= 3; $row++) {
            for ($column = 1; $column <= 5; $column++) {
                $key = $row . "-" . $column;
                if (isset($occupied[$key])) {
                    continue;
                }

                $ownPawn = (int) ($pawnCounts[$owner][$row][$column] ?? 0);
                $enemy = ($owner === "player") ? "bot" : "player";
                $enemyPawn = (int) ($pawnCounts[$enemy][$row][$column] ?? 0);

                if ($ownPawn >= $cost && $enemyPawn === 0) {
                    $moves[] = [
                        "snapshot_id" => (int) $card["id"],
                        "power" => (int) $card["power"],
                        "cost" => $cost,
                        "row" => $row,
                        "column" => $column,
                        "card_name" => $card["card_name"]
                    ];
                }
            }
        }
    }

    return $moves;
}

function placeSnapshot(PDO $pdo, int $matchId, int $snapshotId, int $row, int $column): void
{
    $stmt = $pdo->prepare("
        INSERT INTO match_board_cards
            (match_id, snapshot_id, board_row, board_column)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$matchId, $snapshotId, $row, $column]);
}

function calculateScores(PDO $pdo, int $matchId): array
{
    $scores = [
        "player" => [1 => 0, 2 => 0, 3 => 0],
        "bot" => [1 => 0, 2 => 0, 3 => 0]
    ];

    $stmt = $pdo->prepare("
        SELECT b.board_row, s.card_owner, SUM(s.power) AS row_power
        FROM match_board_cards b
        JOIN match_card_snapshots s ON s.id = b.snapshot_id
        WHERE b.match_id = ?
        GROUP BY b.board_row, s.card_owner
    ");
    $stmt->execute([$matchId]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $owner = $row["card_owner"];
        $scores[$owner][(int) $row["board_row"]] = (int) $row["row_power"];
    }

    $playerTotal = array_sum($scores["player"]);
    $botTotal = array_sum($scores["bot"]);
    $playerRows = 0;
    $botRows = 0;

    for ($row = 1; $row <= 3; $row++) {
        if ($scores["player"][$row] > $scores["bot"][$row]) {
            $playerRows++;
        } elseif ($scores["bot"][$row] > $scores["player"][$row]) {
            $botRows++;
        }
    }

    $winner = null;
    if ($playerRows >= 2) {
        $winner = "player";
    } elseif ($botRows >= 2) {
        $winner = "bot";
    } elseif ($playerRows + $botRows === 3) {
        $winner = "draw";
    }

    return [$scores, $playerTotal, $botTotal, $winner, $playerRows, $botRows];
}

// Pastikan pertandingan milik pengguna dan masih berlangsung.
$stmt = $pdo->prepare("
    SELECT m.id, m.difficulty, m.player_score, m.bot_score, m.winner,
           COALESCE(d.deck_name, 'Deck dihapus') AS deck_name
    FROM matches m
    LEFT JOIN decks d ON d.id = m.deck_id
    JOIN games g ON g.id = m.game_id
    WHERE m.id = ? AND m.user_id = ? AND g.game_slug = ?
");
$stmt->execute([$matchId, $userId, "queens-blood"]);
$match = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$match) {
    unset($_SESSION["qb_active_match_id"], $_SESSION["qb_selected_deck_id"]);
    header("Location: start.php");
    exit;
}

if ($match["winner"] !== null) {
    header("Location: result.php?id=" . $matchId);
    exit;
}

if (empty($_SESSION["qb_csrf"])) {
    $_SESSION["qb_csrf"] = bin2hex(random_bytes(32));
}

$errors = [];

// Kartu di tangan kedua pemain.
$cardsStmt = $pdo->prepare("
    SELECT s.id, s.card_name, s.image_path, s.power, s.card_position,
           s.card_id, COALESCE(c.pawns_cost, 1) AS pawns_cost
    FROM match_card_snapshots s
    LEFT JOIN cards c ON c.id = s.card_id
    LEFT JOIN match_board_cards b ON b.snapshot_id = s.id
    WHERE s.match_id = ? AND s.card_owner = ? AND b.id IS NULL
    ORDER BY s.card_position
");
$cardsStmt->execute([$matchId, "player"]);
$playerCards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);
$cardsStmt->execute([$matchId, "bot"]);
$botCards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);

[$pawnCounts, $occupied, $placedCards] = getBoardState($pdo, $matchId);
$playerMoves = getLegalMoves($playerCards, "player", $pawnCounts, $occupied);
$botMoves = getLegalMoves($botCards, "bot", $pawnCounts, $occupied);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "place";

    if (!is_string($token) || !hash_equals($_SESSION["qb_csrf"], $token)) {
        http_response_code(403);
        exit("Token keamanan tidak valid.");
    }

    try {
        $pdo->beginTransaction();

        // Kunci pertandingan untuk mengurangi risiko dua aksi bersamaan.
        $lockStmt = $pdo->prepare("SELECT id FROM matches WHERE id = ? AND user_id = ? FOR UPDATE");
        $lockStmt->execute([$matchId, $userId]);
        if (!$lockStmt->fetch()) {
            throw new RuntimeException("Pertandingan tidak ditemukan.");
        }

        [$pawnCounts, $occupied] = getBoardState($pdo, $matchId);

        $cardsStmt->execute([$matchId, "player"]);
        $playerCards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);
        $cardsStmt->execute([$matchId, "bot"]);
        $botCards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);

        $playerMoves = getLegalMoves($playerCards, "player", $pawnCounts, $occupied);

        if ($action === "place") {
            $rawSnapshotId = $_POST["snapshot_id"] ?? "";
            $rawRow = $_POST["board_row"] ?? "";
            $rawColumn = $_POST["board_column"] ?? "";

            $snapshotId = is_scalar($rawSnapshotId) ? filter_var((string) $rawSnapshotId, FILTER_VALIDATE_INT) : false;
            $row = is_scalar($rawRow) ? filter_var((string) $rawRow, FILTER_VALIDATE_INT) : false;
            $column = is_scalar($rawColumn) ? filter_var((string) $rawColumn, FILTER_VALIDATE_INT) : false;

            if (!$snapshotId || !$row || !$column) {
                throw new RuntimeException("Pilih kartu dan kotak papan terlebih dahulu.");
            }

            $isLegal = false;
            foreach ($playerMoves as $move) {
                if ($move["snapshot_id"] === (int) $snapshotId &&
                    $move["row"] === (int) $row &&
                    $move["column"] === (int) $column) {
                    $isLegal = true;
                    break;
                }
            }

            if (!$isLegal) {
                throw new RuntimeException("Kartu tidak dapat ditempatkan pada kotak tersebut.");
            }

            placeSnapshot($pdo, $matchId, (int) $snapshotId, (int) $row, (int) $column);
        } elseif ($action === "pass") {
            if (!empty($playerMoves)) {
                throw new RuntimeException("Kamu masih memiliki langkah yang dapat dimainkan.");
            }
        } else {
            throw new RuntimeException("Aksi tidak dikenal.");
        }

        // Hitung ulang wilayah pawn setelah langkah pemain.
        [$pawnCounts, $occupied] = getBoardState($pdo, $matchId);
        $botMoves = getLegalMoves($botCards, "bot", $pawnCounts, $occupied);

        // Bot memainkan satu kartu sesuai tingkat kesulitan.
        if (!empty($botMoves)) {
            if ($match["difficulty"] === "easy") {
                $botMove = $botMoves[array_rand($botMoves)];
            } elseif ($match["difficulty"] === "hard") {
                usort($botMoves, function ($a, $b) {
                    $aValue = $a["power"] * 2 - $a["cost"];
                    $bValue = $b["power"] * 2 - $b["cost"];
                    return $bValue <=> $aValue;
                });
                $botMove = $botMoves[0];
            } else {
                usort($botMoves, fn($a, $b) => $b["power"] <=> $a["power"]);
                $botMove = $botMoves[0];
            }

            placeSnapshot(
                $pdo,
                $matchId,
                $botMove["snapshot_id"],
                $botMove["row"],
                $botMove["column"]
            );
        }

        // Hitung skor dan periksa apakah papan/semua langkah sudah habis.
        [$pawnCounts, $occupied] = getBoardState($pdo, $matchId);
        $cardsStmt->execute([$matchId, "player"]);
        $remainingPlayerCards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);
        $cardsStmt->execute([$matchId, "bot"]);
        $remainingBotCards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);
        $remainingPlayerMoves = getLegalMoves($remainingPlayerCards, "player", $pawnCounts, $occupied);
        $remainingBotMoves = getLegalMoves($remainingBotCards, "bot", $pawnCounts, $occupied);
        $boardFull = count($occupied) >= 15;

        [$rowScores, $playerTotal, $botTotal, $winner, $playerRows, $botRows] = calculateScores($pdo, $matchId);

        if ($boardFull || (empty($remainingPlayerMoves) && empty($remainingBotMoves))) {
            if ($winner === null) {
                $winner = "draw";
            }
            $update = $pdo->prepare("UPDATE matches SET player_score = ?, bot_score = ?, winner = ? WHERE id = ?");
            $update->execute([$playerTotal, $botTotal, $winner, $matchId]);
        } else {
            $update = $pdo->prepare("UPDATE matches SET player_score = ?, bot_score = ? WHERE id = ?");
            $update->execute([$playerTotal, $botTotal, $matchId]);
        }

        $pdo->commit();

        if ($winner !== null || $boardFull || (empty($remainingPlayerMoves) && empty($remainingBotMoves))) {
            header("Location: result.php?id=" . $matchId);
        } else {
            header("Location: game.php");
        }
        exit;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = $error instanceof PDOException
            ? "Langkah gagal disimpan. Silakan coba lagi."
            : $error->getMessage();
    }

    // Refresh state after a rejected action.
    $cardsStmt->execute([$matchId, "player"]);
    $playerCards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);
    $cardsStmt->execute([$matchId, "bot"]);
    $botCards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);
    [$pawnCounts, $occupied, $placedCards] = getBoardState($pdo, $matchId);
    $playerMoves = getLegalMoves($playerCards, "player", $pawnCounts, $occupied);
    $botMoves = getLegalMoves($botCards, "bot", $pawnCounts, $occupied);
}

// Ambil data kartu yang sudah diletakkan untuk ditampilkan.
$placedStmt = $pdo->prepare("
    SELECT b.board_row, b.board_column, s.card_name, s.image_path,
           s.power, s.card_owner
    FROM match_board_cards b
    JOIN match_card_snapshots s ON s.id = b.snapshot_id
    WHERE b.match_id = ?
");
$placedStmt->execute([$matchId]);
$placedCards = $placedStmt->fetchAll(PDO::FETCH_ASSOC);
$boardCards = [];
foreach ($placedCards as $card) {
    $boardCards[(int) $card["board_row"] . "-" . (int) $card["board_column"]] = $card;
}

[$rowScores, $playerTotal, $botTotal, $currentWinner, $playerRows, $botRows] = calculateScores($pdo, $matchId);

// Ambil pola pawn untuk preview kartu pemain.
$pawnStmt = $pdo->prepare("
    SELECT s.id AS snapshot_id, p.row_offset, p.column_offset
    FROM match_card_snapshots s
    LEFT JOIN card_pawn_positions p ON p.card_id = s.card_id
    WHERE s.match_id = ? AND s.card_owner = 'player'
");
$pawnStmt->execute([$matchId]);
$pawnMap = [];
foreach ($pawnStmt->fetchAll(PDO::FETCH_ASSOC) as $pawn) {
    if ($pawn["row_offset"] !== null) {
        $pawnMap[(int) $pawn["snapshot_id"]][] = [(int) $pawn["row_offset"], (int) $pawn["column_offset"]];
    }
}
foreach ($playerCards as &$card) {
    $card["pawn_positions"] = $pawnMap[(int) $card["id"]] ?? [];
}
unset($card);

$legalMap = [];
foreach ($playerMoves as $move) {
    $key = $move["snapshot_id"];
    $legalMap[$key][] = $move["row"] . "-" . $move["column"];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queen's Blood - Game</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #101827; color: white; margin: 0; padding: 24px; }
        h1, h2 { text-align: center; }
        .match-info { max-width: 850px; margin: 20px auto; padding: 16px; background: #1b293c; border: 1px solid #34445d; border-radius: 10px; display: flex; justify-content: space-around; flex-wrap: wrap; gap: 15px; }
        .match-info div { display: flex; flex-direction: column; gap: 5px; }
        .match-info span { color: #9ca3af; font-size: 12px; }
        .score-summary { max-width: 850px; margin: 15px auto; display: flex; justify-content: center; gap: 25px; color: #cbd5e1; }
        .score-summary strong { color: #93c5fd; }
        .board { display: grid; grid-template-columns: minmax(55px, .65fr) repeat(5, minmax(0, 1fr)) minmax(55px, .65fr); gap: 8px; max-width: 850px; margin: 25px auto; }
        .row-score, .cell { aspect-ratio: 3 / 4; min-width: 0; background: #263449; border: 2px solid #526176; border-radius: 8px; display: flex; align-items: center; justify-content: center; }
        .row-score { flex-direction: column; gap: 5px; opacity: .45; }
        .row-score.player.leading { opacity: 1; background: #14532d; border-color: #4ade80; box-shadow: 0 0 12px rgba(74,222,128,.3); }
        .row-score.bot.leading { opacity: 1; background: #7f1d1d; border-color: #f87171; box-shadow: 0 0 12px rgba(248,113,113,.3); }
        .score-number { font-size: 22px; font-weight: bold; }
        .score-label { font-size: 10px; text-transform: uppercase; color: #d1d5db; }
        .cell { overflow: hidden; padding: 3px; position: relative; isolation: isolate; transition: transform .22s ease, border-color .22s ease, box-shadow .22s ease, background .22s ease; animation: tileEnter .45s both; }
        .cell img { width: 100%; height: 100%; object-fit: contain; transition: transform .35s ease, filter .35s ease; }
        .cell:not(.empty):hover img { transform: scale(1.045); filter: brightness(1.08); }
        .cell.empty { color: #9ca3af; font-size: 13px; background: linear-gradient(145deg, #263449, #1c293b); border-style: dashed; cursor: pointer; }
        .cell.empty:hover, .cell.empty.legal { background: #3b506b; border-color: #93c5fd; transform: translateY(-3px); box-shadow: 0 0 18px rgba(147,197,253,.2); }
        .cell.empty.legal::before { content: ''; position: absolute; inset: 5px; border: 1px solid rgba(147,197,253,.35); border-radius: 5px; animation: legalPulse 1.5s ease-in-out infinite; pointer-events: none; }
        .cell.bot-card { border-color: #f87171; }
        .cell.player-card { border-color: #4ade80; }
        .pawn-overlay { position: absolute; z-index: 3; left: 3px; right: 3px; bottom: 4px; display: flex; justify-content: center; align-items: center; gap: 4px; pointer-events: none; }
        .pawn-token { min-width: 23px; padding: 3px 5px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; gap: 3px; color: #fff; font-size: 10px; line-height: 1; font-weight: 800; border: 1px solid rgba(255,255,255,.55); box-shadow: 0 3px 9px rgba(0,0,0,.4); backdrop-filter: blur(5px); animation: pawnAppear .45s cubic-bezier(.2,.8,.2,1) both, pawnFloat 2.8s ease-in-out infinite; }
        .pawn-token.player { background: rgba(22,163,74,.94); }
        .pawn-token.bot { background: rgba(220,38,38,.94); animation-delay: .08s, .2s; }
        .pawn-token .pawn-icon { font-size: 12px; }
        .cell.empty .pawn-overlay { bottom: auto; top: 50%; transform: translateY(-50%); }
        .cell.empty .pawn-token { font-size: 11px; padding: 5px 7px; }
        .board-legend { max-width: 850px; margin: -12px auto 18px; display: flex; justify-content: center; flex-wrap: wrap; gap: 15px; color: #cbd5e1; font-size: 12px; }
        .board-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .legend-dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
        .legend-dot.player { background: #4ade80; box-shadow: 0 0 8px #4ade80; }
        .legend-dot.bot { background: #f87171; box-shadow: 0 0 8px #f87171; }
        @keyframes tileEnter { from { opacity: 0; transform: translateY(8px) scale(.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
        @keyframes pawnAppear { from { opacity: 0; transform: scale(.45) translateY(8px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        @keyframes pawnFloat { 0%,100% { filter: brightness(1); } 50% { filter: brightness(1.18); } }
        @keyframes legalPulse { 0%,100% { opacity: .25; transform: scale(.96); } 50% { opacity: .8; transform: scale(1); } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; scroll-behavior: auto !important; transition-duration: .01ms !important; } }
        .bot-area { max-width: 650px; margin: 20px auto; padding: 15px; text-align: center; background: #1b293c; border-radius: 10px; color: #cbd5e1; }
        .hand { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; max-width: 1100px; margin: 20px auto; }
        .hand-card { width: 115px; padding: 7px; background: linear-gradient(155deg, #1b293c, #172235); border: 1px solid #526176; border-radius: 8px; text-align: center; cursor: pointer; transition: transform .22s ease, border-color .22s ease, box-shadow .22s ease; animation: tileEnter .5s both; }
        .hand-card:hover { transform: translateY(-5px); border-color: #93c5fd; box-shadow: 0 10px 22px rgba(0,0,0,.22); }
        .hand-card img { display: block; width: 100%; aspect-ratio: 3 / 4; object-fit: contain; border-radius: 5px; }
        .hand-card.selected { transform: translateY(-5px); border: 2px solid #4ade80; box-shadow: 0 0 18px rgba(74,222,128,.4); }
        .hand-card.disabled { opacity: .4; cursor: not-allowed; }
        .card-name { font-size: 12px; font-weight: bold; margin: 7px 0; min-height: 28px; }
        .card-power { font-size: 13px; color: #93c5fd; }
        .card-cost { font-size: 11px; color: #facc15; margin-top: 4px; }
        .pawn-preview { display: grid; grid-template-columns: repeat(5, 9px); grid-template-rows: repeat(5, 9px); gap: 2px; justify-content: center; margin: 9px auto; }
        .pawn-cell { width: 9px; height: 9px; background: #475569; border-radius: 2px; }
        .pawn-cell.center { background: white; }
        .pawn-cell.active { background: #facc15; box-shadow: 0 0 4px rgba(250,204,21,.5); }
        .pawn-unavailable { color: #fca5a5; font-size: 10px; margin: 8px 0; }
        .actions { max-width: 850px; margin: 15px auto; display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .action-button { border: 0; border-radius: 7px; padding: 11px 18px; background: #2563eb; color: white; font-weight: bold; cursor: pointer; }
        .action-button:disabled { opacity: .4; cursor: not-allowed; }
        .pass-button { background: #475569; }
        .notice { max-width: 850px; margin: 12px auto; padding: 12px; border-radius: 8px; background: #3f1d25; color: #fecaca; text-align: center; }
        .back-link { display: block; text-align: center; color: #93c5fd; margin: 30px auto 10px; }
        @media (max-width: 600px) { body { padding: 12px; } .board { gap: 4px; grid-template-columns: minmax(35px,.65fr) repeat(5,minmax(0,1fr)) minmax(35px,.65fr); } .hand-card { width: 95px; } .score-number { font-size: 15px; } .score-label { font-size: 8px; } }
    </style>
</head>
<body>
    <h1>Queen's Blood</h1>

    <div class="match-info">
        <div><span>Deck</span><strong><?= e($match["deck_name"]) ?></strong></div>
        <div><span>Difficulty</span><strong><?= e(ucfirst($match["difficulty"])) ?></strong></div>
        <div><span>Cards on Board</span><strong><?= count($occupied) ?>/15</strong></div>
    </div>

    <div class="score-summary">
        <div>Player Power: <strong><?= $playerTotal ?></strong></div>
        <div>Bot Power: <strong><?= $botTotal ?></strong></div>
    </div>

    <?php foreach ($errors as $error): ?>
        <div class="notice"><?= e($error) ?></div>
    <?php endforeach; ?>

    <h2>Bot's Hand</h2>
    <div class="bot-area">Bot berada di sisi kanan papan dan bergerak menuju sisi kiri. Kartu bot tersisa: <?= count($botCards) ?> kartu. Kartu bot disembunyikan.</div>

    <h2>Game Board</h2>
    <form method="POST" id="placementForm">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["qb_csrf"]) ?>">
        <input type="hidden" name="action" id="formAction" value="place">
        <input type="hidden" name="snapshot_id" id="selectedSnapshot">
        <input type="hidden" name="board_row" id="selectedRow">
        <input type="hidden" name="board_column" id="selectedColumn">

        <div class="board">
            <?php for ($row = 1; $row <= 3; $row++): ?>
                <?php
                    $playerLeading = $rowScores["player"][$row] > $rowScores["bot"][$row];
                    $botLeading = $rowScores["bot"][$row] > $rowScores["player"][$row];
                ?>
                <div class="row-score player <?= $playerLeading ? "leading" : "" ?>">
                    <span class="score-number"><?= $rowScores["player"][$row] ?></span>
                    <span class="score-label">Player</span>
                </div>

                <?php for ($column = 1; $column <= 5; $column++): ?>
                    <?php
                        $position = $row . "-" . $column;
                        $card = $boardCards[$position] ?? null;
                    ?>
                    <?php
                        $playerPawnCount = (int) ($pawnCounts["player"][$row][$column] ?? 0);
                        $botPawnCount = (int) ($pawnCounts["bot"][$row][$column] ?? 0);
                    ?>
                    <?php if ($card): ?>
                        <div class="cell <?= $card["card_owner"] === "bot" ? "bot-card" : "player-card" ?>" title="<?= e($card["card_name"]) ?> - Power <?= (int) $card["power"] ?>">
                            <img src="<?= e(getCardImageUrl($card["image_path"])) ?>" alt="<?= e($card["card_name"]) ?>">
                            <?php if ($playerPawnCount > 0 || $botPawnCount > 0): ?>
                                <div class="pawn-overlay" aria-label="Pawn influence">
                                    <?php if ($playerPawnCount > 0): ?><span class="pawn-token player"><span class="pawn-icon">♟</span><?= $playerPawnCount ?></span><?php endif; ?>
                                    <?php if ($botPawnCount > 0): ?><span class="pawn-token bot"><span class="pawn-icon">♟</span><?= $botPawnCount ?></span><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <button type="button" class="cell empty" data-row="<?= $row ?>" data-column="<?= $column ?>" aria-label="Baris <?= $row ?> kolom <?= $column ?>, pawn player <?= $playerPawnCount ?>, pawn bot <?= $botPawnCount ?>">
                            <?php if ($playerPawnCount > 0 || $botPawnCount > 0): ?>
                                <span class="pawn-overlay">
                                    <?php if ($playerPawnCount > 0): ?><span class="pawn-token player"><span class="pawn-icon">♟</span><?= $playerPawnCount ?></span><?php endif; ?>
                                    <?php if ($botPawnCount > 0): ?><span class="pawn-token bot"><span class="pawn-icon">♟</span><?= $botPawnCount ?></span><?php endif; ?>
                                </span>
                            <?php else: ?>
                                <span><?= $row ?>-<?= $column ?></span>
                            <?php endif; ?>
                        </button>
                    <?php endif; ?>
                <?php endfor; ?>

                <div class="row-score bot <?= $botLeading ? "leading" : "" ?>">
                    <span class="score-number"><?= $rowScores["bot"][$row] ?></span>
                    <span class="score-label">Bot</span>
                </div>
            <?php endfor; ?>
        </div>
        <div class="board-legend">
            <span><i class="legend-dot player"></i> Pawn Player</span>
            <span><i class="legend-dot bot"></i> Pawn Bot</span>
            <span>Angka menunjukkan jumlah pawn yang menguasai kotak</span>
        </div>

        <h2>Your Hand</h2>
        <div class="hand">
            <?php foreach ($playerCards as $card): ?>
                <?php $hasMove = !empty($legalMap[(int) $card["id"]]); ?>
                <div class="hand-card <?= !$hasMove ? "disabled" : "" ?>"
                     data-snapshot="<?= (int) $card["id"] ?>"
                     data-legal='<?= e(json_encode($legalMap[(int) $card["id"]] ?? [])) ?>'
                     onclick="selectCard(this)">
                    <img src="<?= e(getCardImageUrl($card["image_path"])) ?>" alt="<?= e($card["card_name"]) ?>">
                    <?php if (!empty($card["pawn_positions"])): ?>
                        <div class="pawn-preview">
                            <?php for ($r = -2; $r <= 2; $r++): ?>
                                <?php for ($c = -2; $c <= 2; $c++): ?>
                                    <?php
                                        $isCenter = ($r === 0 && $c === 0);
                                        $isPawn = in_array([$r, $c], $card["pawn_positions"], true);
                                    ?>
                                    <span class="pawn-cell <?= $isCenter ? "center" : "" ?> <?= $isPawn ? "active" : "" ?>"></span>
                                <?php endfor; ?>
                            <?php endfor; ?>
                        </div>
                    <?php else: ?>
                        <div class="pawn-unavailable">Pola belum tersedia</div>
                    <?php endif; ?>
                    <div class="card-name"><?= e($card["card_name"]) ?></div>
                    <div class="card-power">Power: <?= (int) $card["power"] ?></div>
                    <div class="card-cost">Pawn Cost: <?= (int) $card["pawns_cost"] ?></div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($playerCards)): ?>
                <p>Tidak ada kartu tersisa di tangan.</p>
            <?php endif; ?>
        </div>

        <div class="actions">
            <button type="submit" class="action-button" id="placeButton" disabled>Tempatkan Kartu</button>
            <?php if (empty($playerMoves)): ?>
                <button type="submit" class="action-button pass-button" onclick="document.getElementById('formAction').value='pass'">Lewati Giliran</button>
            <?php endif; ?>
        </div>
    </form>

    <a class="back-link" href="index.php">Kembali ke Menu Queen's Blood</a>

    <script>
        let selectedCard = null;
        let selectedCell = null;

        function selectCard(element) {
            if (element.classList.contains('disabled')) return;

            document.querySelectorAll('.hand-card').forEach(card => card.classList.remove('selected'));
            element.classList.add('selected');
            selectedCard = element;
            document.getElementById('selectedSnapshot').value = element.dataset.snapshot;

            document.querySelectorAll('.cell.empty').forEach(cell => {
                cell.classList.remove('legal');
                const key = cell.dataset.row + '-' + cell.dataset.column;
                const legal = JSON.parse(element.dataset.legal || '[]');
                if (legal.includes(key)) cell.classList.add('legal');
            });

            updatePlaceButton();
        }

        document.querySelectorAll('.cell.empty').forEach(cell => {
            cell.addEventListener('click', () => {
                if (!selectedCard) {
                    alert('Pilih kartu terlebih dahulu!');
                    return;
                }

                const key = cell.dataset.row + '-' + cell.dataset.column;
                const legal = JSON.parse(selectedCard.dataset.legal || '[]');
                if (!legal.includes(key)) {
                    alert('Kartu ini tidak dapat ditempatkan di kotak tersebut.');
                    return;
                }

                document.querySelectorAll('.cell.empty').forEach(item => item.style.outline = '');
                cell.style.outline = '3px solid #4ade80';
                selectedCell = cell;
                document.getElementById('selectedRow').value = cell.dataset.row;
                document.getElementById('selectedColumn').value = cell.dataset.column;
                updatePlaceButton();
            });
        });

        function updatePlaceButton() {
            document.getElementById('placeButton').disabled = !(selectedCard && selectedCell);
        }

        document.getElementById('placementForm').addEventListener('submit', function(event) {
            const action = document.getElementById('formAction').value;
            if (action === 'place' && !(selectedCard && selectedCell)) {
                event.preventDefault();
                alert('Pilih kartu dan kotak yang valid terlebih dahulu!');
            }
        });
    </script>
</body>
</html>
