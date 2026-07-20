<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=expense');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '경비 지출 삭제는 관리자만 사용할 수 있습니다.';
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
$redirectPage = in_array($redirectPage, ['expense', 'fixed-expense', 'cashbook'], true) ? $redirectPage : 'expense';
$redirectQuery = ['page' => $redirectPage];
if ((string) ($_POST['expense_view'] ?? '') === 'ignored') {
    $redirectQuery = ['page' => 'expense', 'expense_view' => 'ignored'];
}
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 지출 기록을 찾지 못했습니다.';
    header('Location: /?' . http_build_query($redirectQuery));
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_expense_entries WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
}

$_SESSION['flash_success'] = '경비 지출 기록을 삭제했습니다.';
header('Location: /?' . http_build_query($redirectQuery));
exit;
