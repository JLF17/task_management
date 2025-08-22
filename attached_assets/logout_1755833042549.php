<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    // Set user offline by clearing last_activity
    $stmt = $pdo->prepare("UPDATE users SET last_activity = NULL WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header("Location: login.php");
exit;
