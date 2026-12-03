
<?php

session_start();

require_once __DIR__ . "/../config/database.php";

// Ambil slug game dari URL
$slug = trim($_GET["slug"] ?? "");

if ($slug === "") {
    header("Location: index.php");
    exit;
}

// Ambil informasi game
$stmt = $pdo->prepare(
    "SELECT id, game_name, game_slug, description
     FROM games
     WHERE game_slug = ?"
);

$stmt->execute([$slug]);
$game = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika game tidak ditemukan
if (!$game) {
    http_response_code(404);
    die("Game tidak ditemukan.");
}

// Tentukan status dan tujuan game
$isAvailable = $game["game_slug"] === "queens-blood";

$playUrl = $isAvailable
    ? "queens-blood/index.php"
    : null;

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="<?= htmlspecialchars($game["description"] ?? "") ?>">

    <title><?= htmlspecialchars($game["game_name"]) ?> - Multi Card Simulation</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/main.js" defer></script>
</head>

<body>

    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main>

        <section class="detail-hero">

            <div class="container">

                <a href="index.php" class="back-home">
                    ← Back to Game Library
                </a>

                <div class="detail-content">

                    <div class="detail-visual">
                        <?php if ($game["game_slug"] === "queens-blood"): ?>

                            <img
                                src="../assets/images/queens-blood/queens-blood_board.webp"
                                alt="Queen's Blood game board"
                                class="detail-cover-image"
                            >

                        <?php else: ?>

                            <span>♠</span>
                            <span>♥</span>
                            <span>♣</span>
                            <span>♦</span>

                        <?php endif; ?>
                    </div>

                    <div class="detail-information">

                        <span class="eyebrow">
                            CARD GAME
                        </span>

                        <h1>
                            <?= htmlspecialchars($game["game_name"]) ?>
                        </h1>

                        <p>
                            <?= htmlspecialchars(
                                $game["description"] ?? "Discover this card game."
                            ) ?>
                        </p>

                        <span class="game-status <?= $isAvailable ? "status-available" : "status-coming" ?>">
                            <?= $isAvailable ? "Available" : "Coming Soon" ?>
                        </span>

                        <div class="detail-actions">

                            <?php if ($isAvailable): ?>

                                <a href="<?= htmlspecialchars($playUrl) ?>" class="btn btn-primary">
                                    Enter Game <span>→</span>
                                </a>

                            <?php else: ?>

                                <button class="btn btn-secondary" disabled>
                                    Coming Soon
                                </button>

                            <?php endif; ?>

                            <a href="index.php" class="btn btn-outline">
                                Explore Other Games
                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <section class="detail-about">

            <div class="container">

                <span class="eyebrow">ABOUT THE GAME</span>

                <h2>Discover the Experience</h2>

                <p>
                    <?= htmlspecialchars(
                        $game["description"] ?? "More information about this game will be available soon."
                    ) ?>
                </p>

            </div>

        </section>

    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

</body>
</html>
