<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=cashbook');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '현금출납 저장은 관리자만 사용할 수 있습니다.';
    header('Location: /?page=cashbook');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=cashbook');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$restaurantName = trim((string) ($_POST['restaurant_name'] ?? '경주고기'));
$entryDate = expenseNormalizeDate((string) ($_POST['entry_date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
$transactionType = (string) ($_POST['transaction_type'] ?? 'out');
$accountId = max(0, (int) ($_POST['account_id'] ?? 0));
$amount = max(0, (float) str_replace(',', '', (string) ($_POST['amount'] ?? '0')));
$memo = trim((string) ($_POST['memo'] ?? ''));
$allocationPeriod = expenseNormalizeAllocationPeriod((string) ($_POST['allocation_period'] ?? 'once'));

try {
    $savedId = cashbookEntrySave(
        $appDb,
        $id,
        $restaurantName,
        $entryDate,
        $transactionType,
        $accountId > 0 ? $accountId : null,
        $amount,
        $memo !== '' ? $memo : null,
        (int) ($currentUser['id'] ?? 0) ?: null,
        $allocationPeriod
    );
} catch (Throwable $e) {
    $_SESSION['flash_error'] = '현금출납 저장 중 오류가 발생했습니다: ' . $e->getMessage();
    header('Location: /?page=cashbook' . ($id > 0 ? '&edit_cashbook=' . $id : ''));
    exit;
}

$_SESSION['flash_success'] = $id > 0 ? '현금출납 기록을 수정했습니다.' : '현금출납 기록을 등록했습니다.';
header('Location: /?page=cashbook&entry_date=' . rawurlencode($entryDate) . '&edit_cashbook=' . $savedId);
exit;
