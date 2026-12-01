<?php

require_once __DIR__ . "/includes/auth-check.php";

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Multi Card Simulation</title>
</head>
<body>

    <h1>Dashboard</h1>

    <p>
        Selamat datang,
        <?= htmlspecialchars($_SESSION["username"]) ?>!
    </p>

    <p>Login berhasil.</p>

    <a href="logout.php">Logout</a>

</body>
</html>
