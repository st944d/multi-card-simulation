
<?php
session_start();

require_once __DIR__ . "/config/database.php";

// Ambil daftar game dari database
$stmt = $pdo->query(
    "SELECT id, game_name, game_slug, description
     FROM games
     ORDER BY id ASC"
);

$games = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multi Card Simulation</title>
</head>
<body>

    <header>
        <h1>Multi Card Simulation</h1>
        <p>Choose your game and start playing!</p>

        <?php if (isset($_SESSION["user_id"])): ?>
            <p>
                Halo, <?= htmlspecialchars($_SESSION["username"]) ?>!
                | <a href="dashboard.php">Dashboard</a>
                | <a href="logout.php">Logout</a>
            </p>
        <?php else: ?>
            <a href="login.php">Login</a>
            |
            <a href="register.php">Register</a>
        <?php endif; ?>
    </header>

    <hr>

    <main>
        <h2>Available Games</h2>

        <?php foreach ($games as $game): ?>
            <section>
                <h3>
                    <?= htmlspecialchars($game["game_name"]) ?>
                </h3>

                <p>
                    <?= htmlspecialchars($game["description"] ?? "") ?>
                </p>

                <?php if ($game["game_slug"] === "queens-blood"): ?>
                    <a href="queens-blood.php">Play Now</a>
                <?php else: ?>
                    <button disabled>Coming Soon</button>
                <?php endif; ?>

            </section>

            <hr>
        <?php endforeach; ?>

    </main>

    <footer>
        <p>Multi Card Simulation &copy; 2026</p>
    </footer>

</body>
</html>
