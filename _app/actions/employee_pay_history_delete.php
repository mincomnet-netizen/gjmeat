<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=cost-history&cost_history_type=employee');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '급여 이력은 관리자만 삭제할 수 있습니다.';
    header('Location: /?page=cost-history&cost_history_type=employee');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=cost-history&cost_history_type=employee');
    exit;
}

ensureCostHistoryTables($appDb);

$id = max(0, (int) ($_POST['id'] ?? 0));
$redirectUrl = '/?page=cost-history&cost_history_type=employee';
if ((string) ($_POST['return_page'] ?? '') === 'employees') {
    $redirectParams = ['page' => 'employees'];
    $employeeStore = (string) ($_POST['employee_store'] ?? '');
    if ($employeeStore !== '') {
        $redirectParams['employee_store'] = $employeeStore;
    }
    $redirectUrl = '/?' . http_build_query($redirectParams);
}
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 직원 급여 이력을 선택하세요.';
    header('Location: ' . $redirectUrl);
    exit;
}

$stmt = $appDb->prepare('SELECT employee_id FROM app_employee_pay_history WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) {
    $_SESSION['flash_error'] = '삭제할 직원 급여 이력을 찾을 수 없습니다.';
    header('Location: ' . $redirectUrl);
    exit;
}

$employeeId = (int) $row['employee_id'];
$stmt = $appDb->prepare('DELETE FROM app_employee_pay_history WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
syncEmployeeCurrentPayFromHistory($appDb, $employeeId);

$_SESSION['flash_success'] = '직원 급여 이력을 삭제했습니다.';
header('Location: ' . $redirectUrl);
exit;
