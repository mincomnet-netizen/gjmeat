<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=cashbook');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '현금출납 삭제는 관리자만 사용할 수 있습니다.';
    header('Location: /?page=cashbook');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=cashbook');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$redirectPage = (string) ($_POST['redirect_page'] ?? 'cashbook');
$redirectPage = in_array($redirectPage, ['cashbook', 'expense', 'fixed-expense'], true) ? $redirectPage : 'cashbook';
$redirectQuery = ['page' => $redirectPage];
if ((string) ($_POST['expense_view'] ?? '') === 'ignored') {
    $redirectQuery = ['page' => 'expense', 'expense_view' => 'ignored'];
}
cashbookEntryDelete($appDb, $id);

$_SESSION['flash_success'] = '현금출납 기록을 삭제했습니다.';
header('Location: /?' . http_build_query($redirectQuery));
exit;
