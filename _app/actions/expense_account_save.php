<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=expense');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '경비 계정 저장은 관리자만 사용할 수 있습니다.';
    header('Location: /?page=expense');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=expense');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$expenseType = (string) ($_POST['expense_type'] ?? 'general');
$redirectPage = $expenseType === 'fixed' ? 'fixed-expense' : 'expense';
$restaurantName = trim((string) ($_POST['restaurant_name'] ?? '경주고기'));
$accountName = trim((string) ($_POST['account_name'] ?? ''));
$dataAction = (string) ($_POST['data_action'] ?? 'include');
$returnToList = (string) ($_POST['return_to_list'] ?? '') === '1';
$redirectQuery = ['page' => $redirectPage];
if ($dataAction === 'ignore') {
    $redirectPage = 'expense';
    $redirectQuery = ['page' => 'expense', 'expense_view' => 'ignored'];
}
$memo = trim((string) ($_POST['memo'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$isActive = (int) ($_POST['is_active'] ?? 1) === 1 ? 1 : 0;

try {
    $savedId = expenseAccountSave(
        $appDb,
        $id,
        $restaurantName,
        $accountName,
        $expenseType,
        $dataAction,
        $memo !== '' ? $memo : null,
        $sortOrder,
        $isActive
    );
} catch (Throwable $e) {
    $_SESSION['flash_error'] = '경비 계정 저장 중 오류가 발생했습니다: ' . $e->getMessage();
    if ($id > 0 && !$returnToList) {
        $redirectQuery['edit_expense_account'] = $id;
    }
    header('Location: /?' . http_build_query($redirectQuery));
    exit;
}

$_SESSION['flash_success'] = $id > 0 ? '경비 계정을 수정했습니다.' : '경비 계정을 등록했습니다.';
if (!$returnToList) {
    $redirectQuery['edit_expense_account'] = $savedId;
}
header('Location: /?' . http_build_query($redirectQuery));
exit;
