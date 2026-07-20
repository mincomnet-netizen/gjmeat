<?php
declare(strict_types=1);

if (currentUser()) {
    header('Location: /');
    exit;
}

$signupError = $_SESSION['signup_error'] ?? null;
$signupOld = $_SESSION['signup_old'] ?? [];
unset($_SESSION['signup_error'], $_SESSION['signup_old']);

$signupDone = isset($_GET['submitted']);
$restaurantRows = $appDb instanceof mysqli ? restaurantOptions($appDb) : [];

require __DIR__ . '/../views/signup.php';
exit;
