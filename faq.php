
<?php
session_start();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Frequently asked questions about Multi Card Simulation.">

    <title>FAQ - Multi Card Simulation</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/main.js" defer></script>
</head>

<body>

    <?php include __DIR__ . "/includes/header.php"; ?>

    <main>

        <section class="info-hero faq-hero">
            <div class="container">

                <span class="eyebrow">HELP CENTER</span>

                <h1>
                    Frequently Asked<br>
                    <span>Questions.</span>
                </h1>

                <p>
                    Find answers to common questions about
                    Multi Card Simulation.
                </p>

            </div>
        </section>


        <section class="faq-section">
            <div class="container">

                <div class="faq-heading">
                    <span class="eyebrow">NEED HELP?</span>
                    <h2>How Can We Help?</h2>
                    <p>
                        Here are some things you might want to know.
                    </p>
                </div>


                <div class="faq-list">

                    <details class="faq-item">
                        <summary>What is Multi Card Simulation?</summary>
                        <p>
                            Multi Card Simulation is a platform that brings
                            multiple digital card games together in one
                            website. Players can explore different games
                            and their unique gameplay experiences.
                        </p>
                    </details>


                    <details class="faq-item">
                        <summary>Is Multi Card Simulation free to use?</summary>
                        <p>
                            The platform is designed to provide access
                            to its available game experiences. Availability
                            and access may depend on each game's
                            implementation.
                        </p>
                    </details>


                    <details class="faq-item">
                        <summary>Do I need an account to play?</summary>
                        <p>
                            An account is required to access protected
                            game areas. You can create an account through
                            the registration page.
                        </p>
                    </details>


                    <details class="faq-item">
                        <summary>What games are available?</summary>
                        <p>
                            The Game Library displays the games registered
                            on the platform. Queen's Blood is currently
                            the game with an implemented game lobby.
                            Other games may be marked as Coming Soon.
                        </p>
                    </details>


                    <details class="faq-item">
                        <summary>Can more games be added?</summary>
                        <p>
                            Yes. Multi Card Simulation is designed to
                            support an expanding collection of different
                            card games.
                        </p>
                    </details>


                    <details class="faq-item">
                        <summary>Where can I find my account information?</summary>
                        <p>
                            After logging in, open the My Profile page
                            to view your username, email address,
                            and account ID.
                        </p>
                    </details>

                </div>


                <div class="faq-contact">
                    <h3>Still Have Questions?</h3>
                    <p>
                        Return to the Game Library and explore
                        what the platform has to offer.
                    </p>

                    <a href="games/index.php" class="btn btn-primary">
                        Explore Games <span>→</span>
                    </a>
                </div>

            </div>
        </section>

    </main>

    <?php include __DIR__ . "/includes/footer.php"; ?>

</body>
</html>
