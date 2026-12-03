
<?php

require_once __DIR__ . "/../../includes/auth-check.php";
require_once __DIR__ . "/../../config/database.php";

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
    http_response_code(404);
    die("Game tidak ditemukan.");
}

$username = $_SESSION["username"] ?? "Player";

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Enter the Queen's Blood lobby and manage your cards, decks, and matches.">

    <title>Queen's Blood Lobby - Multi Card Simulation</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/main.js" defer></script>
</head>

<body>

    <?php include __DIR__ . "/../../includes/header.php"; ?>

    <main class="qb-lobby">

        <!-- GAME HERO -->
        <section class="qb-hero">

            <div class="container qb-hero-inner">

                <div class="qb-hero-content">

                    <span class="eyebrow">
                        MULTI CARD SIMULATION / GAME LOBBY
                    </span>

                    <h1>
                        Queen's <span>Blood.</span>
                    </h1>

                    <p>
                        <?= htmlspecialchars($game["description"] ?? "Build your deck, plan your moves, and challenge your opponent.") ?>
                    </p>

                    <div class="qb-player-info">
                        <span class="qb-player-icon">♟</span>

                        <div>
                            <span>WELCOME BACK</span>
                            <strong><?= htmlspecialchars($username) ?></strong>
                        </div>
                    </div>

                    <a href="start.php" class="btn btn-primary">
                        Start Playing <span>→</span>
                    </a>

                </div>

                <div class="qb-hero-image">
                    <img
                        src="../../assets/images/queens-blood/queens-blood_board.webp"
                        alt="Queen's Blood game board"
                    >
                </div>

            </div>

        </section>


        <!-- GAME MENU -->
        <section class="qb-menu-section">

            <div class="container">

                <div class="qb-section-heading">

                    <div>
                        <span class="eyebrow">YOUR GAME CENTER</span>
                        <h2>What would you like to do?</h2>
                        <p>
                            Prepare your cards and get ready for your next match.
                        </p>
                    </div>

                </div>


                <div class="qb-menu-grid">

                    <!-- DECK MANAGEMENT -->
                    <a href="decks/index.php" class="qb-menu-card">

                        <div class="qb-menu-icon">
                            <span>▤</span>
                        </div>

                        <div class="qb-menu-card-content">

                            <span class="qb-menu-label">CUSTOMIZATION</span>

                            <h3>Deck Management</h3>

                            <p>
                                Build, customize, and manage your card decks
                                before entering a match.
                            </p>

                            <span class="qb-menu-link">
                                Manage Decks <span>→</span>
                            </span>

                        </div>

                    </a>


                    <!-- CARD COLLECTION -->
                    <a href="cards.php" class="qb-menu-card">

                        <div class="qb-menu-icon">
                            <span>♠</span>
                        </div>

                        <div class="qb-menu-card-content">

                            <span class="qb-menu-label">COLLECTION</span>

                            <h3>Card Collection</h3>

                            <p>
                                Explore the cards available in your
                                Queen's Blood collection.
                            </p>

                            <span class="qb-menu-link">
                                View Cards <span>→</span>
                            </span>

                        </div>

                    </a>


                    <!-- PLAY GAME -->
                    <a href="start.php" class="qb-menu-card qb-featured-card">

                        <div class="qb-menu-icon">
                            <span>⚔</span>
                        </div>

                        <div class="qb-menu-card-content">

                            <span class="qb-menu-label">GAMEPLAY</span>

                            <h3>Play Game</h3>

                            <p>
                                Choose your deck and prepare to challenge
                                your opponent in a match.
                            </p>

                            <span class="qb-menu-link">
                                Play Now <span>→</span>
                            </span>

                        </div>

                    </a>


                    <!-- MATCH HISTORY -->
                    <div class="qb-menu-card qb-disabled-card">

                        <div class="qb-menu-icon">
                            <span>◷</span>
                        </div>

                        <div class="qb-menu-card-content">

                            <span class="qb-menu-label">YOUR PROGRESS</span>

                            <h3>Match History</h3>

                            <p>
                                Review your previous matches and
                                track your gameplay progress.
                            </p>

                            <span class="qb-coming-soon">
                                Coming Soon
                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- BACK TO LIBRARY -->
        <section class="qb-back-section">

            <div class="container">

                <a href="../../games/index.php">
                    ← Back to Game Library
                </a>

            </div>

        </section>

    </main>

    <?php include __DIR__ . "/../../includes/footer.php"; ?>

</body>
</html>
