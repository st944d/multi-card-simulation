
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
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    // Validasi input
    if ($username === "" || $email === "" || $password === "" || $confirmPassword === "") {
        $error = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($username) < 3) {
        $error = "Username minimal 3 karakter.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $confirmPassword) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        // Periksa username dan email
        $check = $pdo->prepare(
            "SELECT id FROM users
             WHERE username = ? OR email = ?"
        );

        $check->execute([$username, $email]);

        if ($check->fetch()) {
            $error = "Username atau email sudah digunakan.";
        } else {
            // Hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Simpan pengguna
            $insert = $pdo->prepare(
                "INSERT INTO users (username, email, password)
                 VALUES (?, ?, ?)"
            );

            $insert->execute([
                $username,
                $email,
                $hashedPassword
            ]);

            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Buat akun Multi Card Simulation dan mulai menjelajahi berbagai permainan kartu digital.">

    <title>Create Account - Multi Card Simulation</title>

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

                <span class="eyebrow">JOIN THE EXPERIENCE</span>

                <h1>
                    Start Your<br>
                    <span>Next Adventure.</span>
                </h1>

                <p>
                    Create your account and discover a world
                    of different card games, unique challenges,
                    and exciting strategies.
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


        <!-- REGISTER FORM -->
        <section class="auth-form-panel">

            <div class="auth-form-wrapper">

                <a href="index.php" class="back-home">
                    ← Back to Home
                </a>

                <div class="auth-heading">

                    <span class="eyebrow">CREATE YOUR ACCOUNT</span>

                    <h2>Join Us Today!</h2>

                    <p>
                        Fill in your details to get started.
                    </p>

                </div>


                <?php if ($error !== ""): ?>

                    <div class="alert alert-error">
                        <span>!</span>
                        <?= htmlspecialchars($error) ?>
                    </div>

                <?php endif; ?>


                <form method="POST" class="auth-form">

                    <div class="form-group">

                        <label for="username">
                            Username
                        </label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Choose a username"
                            value="<?= htmlspecialchars($_POST["username"] ?? "") ?>"
                            minlength="3"
                            autocomplete="username"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="email">
                            Email Address
                        </label>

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

                        <label for="password">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Minimum 8 characters"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="confirm_password">
                            Confirm Password
                        </label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Re-enter your password"
                            autocomplete="new-password"
                            required
                        >

                    </div>


                    <button type="submit" class="btn btn-primary auth-submit">
                        Create Account
                        <span>→</span>
                    </button>

                </form>


                <p class="auth-switch">
                    Already have an account?
                    <a href="login.php">Login here</a>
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
