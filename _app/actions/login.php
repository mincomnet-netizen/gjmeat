<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /');
    exit;
}

if ($appDb instanceof mysqli && !$setupError) {
    $loginError = handleLogin(
        $appDb,
        trim((string) ($_POST['username'] ?? '')),
        (string) ($_POST['password'] ?? '')
    );
} else {
    $loginError = 'DB 연결을 먼저 확인하세요.';
}
