<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=expense');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '경비 지출 저장은 관리자만 사용할 수 있습니다.';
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
$expensePeriod = (string) ($_POST['expense_period'] ?? 'week');
if (!in_array($expensePeriod, ['day', 'week', 'month'], true)) {
    $expensePeriod = 'week';
}
$expenseDateFilter = expenseNormalizeDate((string) ($_POST['expense_date_filter'] ?? ''));
$expenseRestaurantFilter = trim((string) ($_POST['expense_restaurant'] ?? 'all'));
if ($expenseRestaurantFilter === '') {
    $expenseRestaurantFilter = 'all';
}
$expenseStartDateFilter = expenseNormalizeDate((string) ($_POST['start_date'] ?? ''));
$expenseEndDateFilter = expenseNormalizeDate((string) ($_POST['end_date'] ?? ''));
$openExpenseAccountId = max(0, (int) ($_POST['open_expense_account'] ?? 0));
$restaurantName = trim((string) ($_POST['restaurant_name'] ?? '경주고기'));
$expenseDate = expenseNormalizeDate((string) ($_POST['expense_date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
$accountId = max(0, (int) ($_POST['account_id'] ?? 0));
$amount = max(0, (float) str_replace(',', '', (string) ($_POST['amount'] ?? '0')));
$memo = trim((string) ($_POST['memo'] ?? ''));
$allocationPeriod = expenseNormalizeAllocationPeriod((string) ($_POST['allocation_period'] ?? 'once'));

if (in_array($redirectPage, ['expense', 'fixed-expense'], true)) {
    $redirectQuery['expense_period'] = $expensePeriod;
    $redirectQuery['expense_date'] = $expenseDateFilter ?: $expenseDate;
    $redirectQuery['expense_restaurant'] = $expenseRestaurantFilter;
    if ($expenseStartDateFilter !== null && $expenseEndDateFilter !== null && $expenseStartDateFilter <= $expenseEndDateFilter) {
        $redirectQuery['start_date'] = $expenseStartDateFilter;
        $redirectQuery['end_date'] = $expenseEndDateFilter;
    }
    $redirectQuery['open_expense_account'] = $accountId > 0 ? $accountId : $openExpenseAccountId;
}

try {
    $savedId = expenseEntrySave(
        $appDb,
        $id,
        $restaurantName,
        $expenseDate,
        $accountId,
        $amount,
        $memo !== '' ? $memo : null,
        'manual',
        null,
        null,
        null,
        (int) ($currentUser['id'] ?? 0) ?: null,
        0,
        $allocationPeriod
    );
} catch (Throwable $e) {
    $_SESSION['flash_error'] = '경비 지출 저장 중 오류가 발생했습니다: ' . $e->getMessage();
    if ($id > 0) {
        $redirectQuery[$redirectPage === 'cashbook' ? 'edit_cashbook_expense' : 'edit_expense_entry'] = $id;
    }
    header('Location: /?' . http_build_query($redirectQuery));
    exit;
}

$_SESSION['flash_success'] = $id > 0 ? '경비 지출을 수정했습니다.' : '경비 지출을 등록했습니다.';
if ($redirectPage === 'cashbook') {
    header('Location: /?page=cashbook&entry_date=' . rawurlencode($expenseDate) . '&edit_cashbook_expense=' . $savedId);
} else {
    $redirectQuery['edit_expense_entry'] = $savedId;
    header('Location: /?' . http_build_query($redirectQuery));
}
exit;
