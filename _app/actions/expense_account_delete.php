<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=expense');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '경비 계정 삭제는 관리자만 사용할 수 있습니다.';
    header('Location: /?page=expense');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=expense');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$redirectPage = (string) ($_POST['redirect_page'] ?? 'expense');
$redirectPage = $redirectPage === 'fixed-expense' ? 'fixed-expense' : 'expense';
$redirectQuery = ['page' => $redirectPage];
if ((string) ($_POST['expense_view'] ?? '') === 'ignored') {
    $redirectQuery = ['page' => 'expense', 'expense_view' => 'ignored'];
}
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 계정을 찾지 못했습니다.';
    header('Location: /?' . http_build_query($redirectQuery));
    exit;
}

expenseAccountDeleteOrDeactivate($appDb, $id);

$_SESSION['flash_success'] = '경비 계정을 삭제 또는 사용중지 처리했습니다.';
header('Location: /?' . http_build_query($redirectQuery));
exit;
