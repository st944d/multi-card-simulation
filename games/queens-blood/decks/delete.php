
<?php

require_once __DIR__ . "/../../../includes/auth-check.php";
require_once __DIR__ . "/../../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$token = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    die("Permintaan tidak valid.");
}

$userId = (int) $_SESSION["user_id"];
$deckId = filter_input(INPUT_POST, "deck_id", FILTER_VALIDATE_INT);

if (!$deckId) {
    die("ID deck tidak valid.");
}

// Pastikan deck milik pengguna dan game-nya Queen's Blood
$stmt = $pdo->prepare("
    DELETE d
    FROM decks d
    JOIN games g ON g.id = d.game_id
    WHERE d.id = ?
      AND d.user_id = ?
      AND g.game_slug = 'queens-blood'
");

$stmt->execute([$deckId, $userId]);

if ($stmt->rowCount() > 0) {
    header("Location: index.php?status=deleted");
    exit;
}

die("Deck tidak ditemukan atau bukan milikmu.");
