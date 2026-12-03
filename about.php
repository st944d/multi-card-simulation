
<?php
session_start();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Learn about Multi Card Simulation, a platform for exploring digital card games.">

    <title>About Us - Multi Card Simulation</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/main.js" defer></script>
</head>

<body>

    <?php include __DIR__ . "/includes/header.php"; ?>

    <main>

        <section class="info-hero">
            <div class="container">

                <span class="eyebrow">ABOUT OUR PLATFORM</span>

                <h1>
                    One Platform.<br>
                    <span>Multiple Card Games.</span>
                </h1>

                <p>
                    Multi Card Simulation brings different digital card
                    games together in one place, creating a space for
                    players to explore, learn, and enjoy strategic gameplay.
                </p>

            </div>
        </section>


        <section class="about-section">
            <div class="container">

                <div class="about-content">

                    <div>
                        <span class="eyebrow">OUR PURPOSE</span>
                        <h2>More Than Just Card Games.</h2>
                    </div>

                    <p>
                        Our platform is designed to bring various card game
                        experiences into a single accessible environment.
                        Each game offers its own mechanics, challenges,
                        and strategies.
                    </p>

                    <p>
                        We aim to continuously expand the collection,
                        giving players more opportunities to discover
                        different ways to play.
                    </p>

                </div>

            </div>
        </section>


        <section class="about-values">
            <div class="container">

                <div class="section-heading">
                    <span class="eyebrow">WHAT WE OFFER</span>
                    <h2>Explore. Learn. Strategize.</h2>
                </div>

                <div class="about-grid">

                    <article class="about-card">
                        <span class="about-icon">♠</span>
                        <h3>Multiple Games</h3>
                        <p>
                            Discover different card games
                            through one platform.
                        </p>
                    </article>

                    <article class="about-card">
                        <span class="about-icon">◇</span>
                        <h3>Unique Strategies</h3>
                        <p>
                            Learn the mechanics and explore
                            different ways to play.
                        </p>
                    </article>

                    <article class="about-card">
                        <span class="about-icon">✦</span>
                        <h3>Growing Collection</h3>
                        <p>
                            A platform designed to welcome
                            more card games in the future.
                        </p>
                    </article>

                </div>

            </div>
        </section>


        <section class="about-cta">
            <div class="container">
                <h2>Ready for Your Next Move?</h2>
                <p>Explore the collection and find your next card game.</p>

                <a href="games/index.php" class="btn btn-primary">
                    Explore Games <span>→</span>
                </a>
            </div>
        </section>

    </main>

    <?php include __DIR__ . "/includes/footer.php"; ?>

</body>
</html>
