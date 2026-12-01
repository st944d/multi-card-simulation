
<?php

require_once __DIR__ . "/includes/auth-check.php";
require_once __DIR__ . "/config/database.php";

// Ambil data game Queen's Blood
$stmt = $pdo->prepare(
    "SELECT id, game_name, description
     FROM games
     WHERE game_slug = ?"
);

$stmt->execute(["queens-blood"]);
$game = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika game tidak ditemukan
if (!$game) {
    die("Game tidak ditemukan.");
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queen's Blood - Multi Card Simulation</title>
</head>
<body>

    <header>
        <h1><?= htmlspecialchars($game["game_name"]) ?></h1>

        <p>
            <?= htmlspecialchars($game["description"]) ?>
        </p>

        <p>
            Pemain:
            <?= htmlspecialchars($_SESSION["username"]) ?>
        </p>

        <a href="index.php">Kembali ke Lobby</a>
    </header>

    <hr>

    <main>
        <h2>Queen's Blood Lobby</h2>

        <section>
            <h3>Deck Management</h3>
            <p>Buat dan kelola deck kartu milikmu.</p>
            <a href="games/queens-blood/cards.php">Card Collection</a>
        </section>

        <hr>

        <section>
            <h3>Play Game</h3>
            <p>Mulai pertandingan melawan bot.</p>
            <button disabled>Coming Soon</button>
        </section>

        <hr>

        <section>
            <h3>Match History</h3>
            <p>Lihat riwayat pertandinganmu.</p>
            <button disabled>Coming Soon</button>
        </section>
    </main>

</body>
</html>
