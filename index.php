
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

// Informasi pengguna
$isLoggedIn = isset($_SESSION["user_id"]);
$username = $_SESSION["username"] ?? "Player";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Multi Card Simulation adalah platform permainan kartu digital yang menghadirkan berbagai jenis card game dalam satu tempat. Jelajahi, susun strategi, dan mainkan game favoritmu.">

    <meta name="theme-color" content="#f8f9fc">

    <title>Multi Card Simulation - Discover. Strategize. Play.</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/main.js" defer></script>
</head>

<body>

    <!-- NAVBAR -->
    <header class="navbar">
        <?php require_once __DIR__ . "/includes/header.php"; ?>
    </header>


    <main>

        <!-- HERO SECTION -->
        <section class="hero" id="home">
            <div class="container hero-content">

                <div class="hero-text reveal">

                    <span class="eyebrow">
                        <span class="eyebrow-dot"></span>
                        YOUR CARD GAME DESTINATION
                    </span>

                    <h1>
                        One Platform.<br>
                        <span>Multiple Card Games.</span>
                    </h1>

                    <p class="hero-description">
                        Discover different card games, develop your strategies,
                        and experience unique challenges — all in one platform.
                    </p>

                    <div class="hero-buttons">
                        <a href="#games" class="btn btn-primary btn-large">
                            Explore Games
                            <span aria-hidden="true">→</span>
                        </a>

                        <a href="#about" class="btn btn-outline btn-large">
                            Discover More
                        </a>
                    </div>

                    <div class="hero-caption">
                        <span>DISCOVER</span>
                        <span class="caption-divider">/</span>
                        <span>STRATEGIZE</span>
                        <span class="caption-divider">/</span>
                        <span>PLAY</span>
                    </div>

                </div>

                <div class="hero-visual reveal">

                    <div class="visual-glow"></div>

                    <div class="floating-card card-one">
                        <span class="card-symbol">♠</span>
                    </div>

                    <div class="floating-card card-two">
                        <span class="card-symbol red-symbol">♥</span>
                    </div>

                    <div class="floating-card card-three">
                        <span class="card-symbol">♣</span>
                    </div>

                    <div class="floating-card card-four">
                        <span class="card-symbol red-symbol">♦</span>
                    </div>

                    <div class="visual-label">
                        <span class="visual-label-dot"></span>
                        YOUR NEXT GAME STARTS HERE
                    </div>

                </div>

            </div>
        </section>


        <!-- GAME LIBRARY -->
        <section class="games-section" id="games">
            <div class="container">

                <div class="section-heading reveal">
                    <div>
                        <span class="eyebrow">GAME COLLECTION</span>
                        <h2>Explore Our Games</h2>
                        <p>
                            Find your next challenge and discover
                            different ways to play.
                        </p>
                    </div>

                    <span class="game-count">
                        <?= count($games) ?> Games
                    </span>
                </div>


                <div class="game-grid">

                    <?php if (count($games) > 0): ?>
                        
                        <?php foreach ($games as $game): ?>

                            <article class="game-card reveal">

                                <div class="game-card-visual">

                                    <?php if ($game["game_slug"] === "queens-blood"): ?>

                                        <img
                                            src="assets/images/queens-blood/queens-blood_board.webp"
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
                                        href="games/detail.php?slug=<?= urlencode($game["game_slug"]) ?>"
                                        class="btn btn-primary game-card-button"
                                    >
                                        View Details <span>→</span>
                                    </a>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="empty-games">
                            <span>✦</span>
                            <h3>No games available yet</h3>
                            <p>New card games will appear here soon.</p>
                        </div>

                    <?php endif; ?>

                </div>

            </div>
        </section>


        <!-- ABOUT SECTION -->
        <section class="about-section" id="about">
            <div class="container about-content reveal">

                <div class="about-label">
                    <span class="eyebrow">ABOUT THE PLATFORM</span>
                </div>

                <div class="about-text">
                    <h2>
                        More Than Just<br>
                        <span>One Card Game.</span>
                    </h2>

                    <p>
                        Multi Card Simulation is a digital platform that
                        brings different card games together in one place.
                        Explore game collections, learn their rules,
                        build your strategies, and enjoy unique challenges.
                    </p>

                    <p>
                        Our platform is designed to grow, bringing
                        more games and experiences for card game enthusiasts.
                    </p>
                </div>

            </div>

            <div class="container feature-grid">

                <div class="feature-item reveal">
                    <span class="feature-icon">✧</span>
                    <h3>Multiple Games</h3>
                    <p>Discover different card games in one platform.</p>
                </div>

                <div class="feature-item reveal">
                    <span class="feature-icon">♟</span>
                    <h3>Strategy & Creativity</h3>
                    <p>Explore different mechanics and develop your strategies.</p>
                </div>

                <div class="feature-item reveal">
                    <span class="feature-icon">↗</span>
                    <h3>Growing Platform</h3>
                    <p>More games and experiences can be added over time.</p>
                </div>

            </div>
        </section>

    </main>


    <!-- FOOTER -->
    <footer class="footer">
        <?php require_once __DIR__ . "/includes/footer.php"; ?>
    </footer>

</body>
</html>
