<?php
require_once __DIR__ . "/../../includes/auth-check.php";
require_once __DIR__ . "/../../config/database.php";

$userId = (int) ($_SESSION["user_id"] ?? 0);
$matchId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$matchId || $matchId <= 0) {
    $matchId = (int) ($_SESSION["qb_active_match_id"] ?? 0);
}

if ($matchId <= 0) {
    header("Location: start.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT m.id, m.difficulty, m.player_score, m.bot_score, m.winner,
           m.played_at, COALESCE(d.deck_name, 'Deck dihapus') AS deck_name
    FROM matches m
    LEFT JOIN decks d ON d.id = m.deck_id
    JOIN games g ON g.id = m.game_id
    WHERE m.id = ? AND m.user_id = ? AND g.game_slug = 'queens-blood'
");
$stmt->execute([$matchId, $userId]);
$match = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$match) {
    header("Location: start.php");
    exit;
}

if ($match["winner"] === null) {
    $_SESSION["qb_active_match_id"] = $matchId;
    header("Location: game.php");
    exit;
}

$winnerText = [
    "player" => "Kamu Menang!",
    "bot" => "Bot Menang",
    "draw" => "Pertandingan Seri"
];
$winnerClass = $match["winner"] === "player" ? "win" : ($match["winner"] === "bot" ? "lose" : "draw");

// Lepaskan penanda pertandingan aktif, tetapi simpan ID untuk halaman hasil.
unset($_SESSION["qb_active_match_id"], $_SESSION["qb_selected_deck_id"]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queen's Blood - Hasil Pertandingan</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; padding: 24px; display: flex; align-items: center; justify-content: center; background: #101827; color: white; font-family: Arial, sans-serif; }
        .result-card { width: 100%; max-width: 560px; padding: 32px; text-align: center; background: #1b293c; border: 1px solid #34445d; border-radius: 14px; }
        h1 { margin-top: 0; }
        .win { color: #4ade80; } .lose { color: #f87171; } .draw { color: #facc15; }
        .scores { display: flex; justify-content: center; gap: 35px; margin: 28px 0; }
        .scores div { display: flex; flex-direction: column; gap: 8px; color: #cbd5e1; }
        .scores strong { color: #93c5fd; font-size: 32px; }
        .details { color: #9ca3af; line-height: 1.8; }
        a { display: inline-block; margin-top: 18px; padding: 12px 20px; border-radius: 7px; background: #2563eb; color: white; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <main class="result-card">
        <h1 class="<?= $winnerClass ?>"><?= htmlspecialchars($winnerText[$match["winner"]] ?? "Pertandingan Selesai", ENT_QUOTES, "UTF-8") ?></h1>
        <p class="details">
            Deck: <strong><?= htmlspecialchars($match["deck_name"], ENT_QUOTES, "UTF-8") ?></strong><br>
            Difficulty: <strong><?= htmlspecialchars(ucfirst($match["difficulty"]), ENT_QUOTES, "UTF-8") ?></strong>
        </p>
        <div class="scores">
            <div><span>Player</span><strong><?= (int) $match["player_score"] ?></strong></div>
            <div><span>Bot</span><strong><?= (int) $match["bot_score"] ?></strong></div>
        </div>
        <a href="start.php">Main Lagi</a>
        <a href="index.php" style="background:#475569;">Menu Queen's Blood</a>
    </main>
</body>
</html>
