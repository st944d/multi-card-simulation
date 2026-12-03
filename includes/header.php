
<?php
$isLoggedIn = isset($_SESSION["user_id"]);
$username = $_SESSION["username"] ?? "Player";

// Sesuaikan dengan nama folder proyek di localhost
$baseUrl = "/multi-card-simulation";
?>

<header class="navbar">
    <div class="container navbar-inner">

        <a href="<?= $baseUrl ?>/index.php" class="brand">
            <span class="brand-icon">M</span>
            <span>Multi Card <strong>Simulation</strong></span>
        </a>

        <nav class="nav-links" id="mainNav">
            <a href="<?= $baseUrl ?>/index.php#home" class="nav-link">
                Home
            </a>

            <a href="<?= $baseUrl ?>/games/index.php" class="nav-link">
                Explore Games
            </a>

            <a href="<?= $baseUrl ?>/about.php" class="nav-link">
                About
            </a>

            <a href="<?= $baseUrl ?>/faq.php" class="nav-link">
                FAQ
            </a>
        </nav>

        <div class="nav-actions">

            <?php if ($isLoggedIn): ?>

                <a href="<?= $baseUrl ?>/profile.php" class="welcome-user">
                    Hi, <?= htmlspecialchars($username) ?>
                </a>

                <a href="<?= $baseUrl ?>/logout.php" class="btn btn-outline">
                    Logout
                </a>

            <?php else: ?>

                <a href="<?= $baseUrl ?>/login.php" class="btn btn-text">
                    Login
                </a>

                <a href="<?= $baseUrl ?>/register.php" class="btn btn-primary">
                    Get Started
                </a>

            <?php endif; ?>

        </div>

        <button
            type="button"
            class="menu-toggle"
            id="menuToggle"
            aria-label="Toggle navigation"
            aria-expanded="false"
            aria-controls="mainNav"
        >
        >
            <span></span>
            <span></span>
            <span></span>
        </button>

    </div>
</header>
