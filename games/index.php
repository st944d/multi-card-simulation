
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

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

    <meta name="description" content="Explore multiple digital card games in Multi Card Simulation.">

    <title>Game Library - Multi Card Simulation</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/main.js" defer></script>
</head>

<body>

    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main>

        <!-- PAGE HERO -->
        <section class="library-hero">

            <div class="container">

                <span class="eyebrow">EXPLORE OUR COLLECTION</span>

                <h1>
                    Discover Your Next
                    <span>Card Game.</span>
                </h1>

                <p>
                    Explore different card games, learn their mechanics,
                    and find your next strategic challenge.
                </p>

            </div>

        </section>


        <!-- GAME LIBRARY -->
        <section class="library-section">

            <div class="container">

                <div class="section-heading">

                    <div>
                        <span class="eyebrow">THE COLLECTION</span>
                        <h2>Game Library</h2>
                        <p>
                            Browse the games available on our platform.
                        </p>
                    </div>

                    <span class="game-count">
                        <?= count($games) ?> Games
                    </span>

                </div>


                <?php if (count($games) > 0): ?>

                    <div class="game-grid">

                        <?php foreach ($games as $game): ?>

                            <article class="game-card reveal">

                                <div class="game-card-visual">
                                    <?php if ($game["game_slug"] === "queens-blood"): ?>

                                        <img
                                            src="../assets/images/queens-blood/queens-blood_board.webp"
                                            alt="Queen's Blood game board"
                                            class="game-cover-image"
                                        >

                                    <?php else: ?>

                                        <span class="game-symbol">♠</span>

                                    <?php endif; ?>

                                    <span class="game-card-label">
                                        CARD GAME
                                    </span>
                                </div>

                                <div class="game-card-content">

                                    <h3>
                                        <?= htmlspecialchars($game["game_name"]) ?>
                                    </h3>

                                    <p>
                                        <?= htmlspecialchars($game["description"] ?? "Discover this card game.") ?>
                                    </p>

                                    <a
                                        href="detail.php?slug=<?= urlencode($game["game_slug"]) ?>"
                                        class="btn btn-primary game-card-button"
                                    >
                                        View Details <span>→</span>
                                    </a>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-library">
                        <span>🃏</span>
                        <h3>No Games Available Yet</h3>
                        <p>
                            Our game collection is currently being prepared.
                            Please check back later.
                        </p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

</body>
</html>
