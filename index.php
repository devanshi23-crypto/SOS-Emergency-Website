<?php
// index.php - Entry point: redirect to dashboard if logged in, else login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    if (($_SESSION['user_role'] ?? '') === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: dashboard.php");
    }
} else {
    header("Location: login.php");
}
exit;
