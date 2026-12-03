
<?php
session_start();

require_once __DIR__ . "/config/database.php";

$error = "";

// Jika sudah login, kembali ke lobby
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Email dan password wajib diisi.";
    } else {
        $stmt = $pdo->prepare(
            "SELECT id, username, email, password
             FROM users
             WHERE email = ?"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["email"] = $user["email"];

            header("Location: index.php");
            exit;
        } else {
            $error = "Email atau password salah.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Login ke Multi Card Simulation dan jelajahi berbagai permainan kartu digital.">

    <title>Login - Multi Card Simulation</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/main.js" defer></script>
</head>

<body class="auth-page">

    <main class="auth-container">

        <!-- BRANDING PANEL -->
        <section class="auth-brand-panel">

            <a href="index.php" class="brand auth-brand">
                <span class="brand-icon">M</span>
                <span>Multi Card <strong>Simulation</strong></span>
            </a>

            <div class="auth-brand-content">
                <span class="eyebrow">WELCOME BACK, PLAYER</span>

                <h1>
                    Your Next<br>
                    <span>Move Awaits.</span>
                </h1>

                <p>
                    Return to your favorite card games,
                    explore new challenges, and continue
                    building your strategies.
                </p>

                <div class="auth-decoration">
                    <span>♠</span>
                    <span>♥</span>
                    <span>♣</span>
                    <span>♦</span>
                </div>
            </div>

            <span class="auth-brand-footer">
                ONE PLATFORM. MULTIPLE CARD GAMES.
            </span>

        </section>


        <!-- LOGIN FORM -->
        <section class="auth-form-panel">

            <div class="auth-form-wrapper">

                <a href="index.php" class="back-home">
                    ← Back to Home
                </a>

                <div class="auth-heading">
                    <span class="eyebrow">YOUR ACCOUNT</span>
                    <h2>Welcome Back!</h2>
                    <p>Enter your account details to continue.</p>
                </div>

                <?php if (isset($_GET["registered"])): ?>
                    <div class="alert alert-success">
                        <span>✓</span>
                        Registrasi berhasil. Silakan login.
                    </div>
                <?php endif; ?>

                <?php if ($error !== ""): ?>
                    <div class="alert alert-error">
                        <span>!</span>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form">

                    <div class="form-group">
                        <label for="email">Email Address</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="name@example.com"
                            value="<?= htmlspecialchars($_POST["email"] ?? "") ?>"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-primary auth-submit">
                        Login to Your Account
                        <span>→</span>
                    </button>

                </form>

                <p class="auth-switch">
                    Don't have an account?
                    <a href="register.php">Create an account</a>
                </p>

                <div class="auth-divider">
                    <span>Multi Card Simulation</span>
                </div>

                <p class="auth-note">
                    Discover. Strategize. Play.
                </p>

            </div>

        </section>

    </main>

</body>
</html>
