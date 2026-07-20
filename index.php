<?php
declare(strict_types=1);

require __DIR__ . '/_app/bootstrap.php';

ob_start('csrfInjectPostForms');

$action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');
if ($action !== '') {
    if (!preg_match('/^[a-z0-9_]+$/', $action)) {
        http_response_code(400);
        echo 'Invalid action.';
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        rejectInvalidPostRequest();
    } elseif (!in_array($action, ['signup'], true)) {
        header('Location: /');
        exit;
    }

    $actionFile = __DIR__ . '/_app/actions/' . $action . '.php';
    if (is_file($actionFile)) {
        require $actionFile;
    }
}

$user = currentUser();
if (!$user) {
    require __DIR__ . '/_app/views/login_main.php';
    exit;
}

require __DIR__ . '/_app/views/app_main.php';
exit;
