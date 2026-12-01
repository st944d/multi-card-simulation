<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cegah halaman menampilkan cache setelah logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Periksa status login
if (!isset($_SESSION["user_id"])) {
    header("Location: /multi-card-simulation/login.php");
    exit;
}
