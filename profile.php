
<?php

require_once __DIR__ . "/includes/auth-check.php";
require_once __DIR__ . "/config/database.php";

// Ambil informasi pengguna dari database
$stmt = $pdo->prepare(
    "SELECT id, username, email
     FROM users
     WHERE id = ?"
);

$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    die("Pengguna tidak ditemukan.");
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - Multi Card Simulation</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/main.js" defer></script>
</head>

<body>

    <?php include __DIR__ . "/includes/header.php"; ?>

    <main class="profile-page">

        <section class="profile-hero">
            <div class="container">
                <span class="eyebrow">YOUR ACCOUNT</span>
                <h1>My Profile</h1>
                <p>Manage and view your account information.</p>
            </div>
        </section>

        <section class="profile-section">
            <div class="container">

                <div class="profile-card">

                    <div class="profile-avatar">
                        <?= strtoupper(substr($user["username"], 0, 1)) ?>
                    </div>

                    <div class="profile-heading">
                        <span class="eyebrow">PLAYER PROFILE</span>
                        <h2><?= htmlspecialchars($user["username"]) ?></h2>
                        <p><?= htmlspecialchars($user["email"]) ?></p>
                    </div>

                    <div class="profile-divider"></div>

                    <div class="profile-information">

                        <div class="profile-field">
                            <span>Username</span>
                            <strong><?= htmlspecialchars($user["username"]) ?></strong>
                        </div>

                        <div class="profile-field">
                            <span>Email Address</span>
                            <strong><?= htmlspecialchars($user["email"]) ?></strong>
                        </div>

                        <div class="profile-field">
                            <span>Account ID</span>
                            <strong>#<?= htmlspecialchars((string) $user["id"]) ?></strong>
                        </div>

                    </div>

                    <a href="games/index.php" class="btn btn-primary profile-button">
                        Explore Games <span>→</span>
                    </a>

                </div>

            </div>
        </section>

    </main>

    <?php include __DIR__ . "/includes/footer.php"; ?>

</body>
</html>
