<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=cost-history&cost_history_type=employee');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '급여 이력은 관리자만 저장할 수 있습니다.';
    header('Location: /?page=cost-history&cost_history_type=employee');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=cost-history&cost_history_type=employee');
    exit;
}

ensureEmployeeTables($appDb);
ensureCostHistoryTables($appDb);

$id = max(0, (int) ($_POST['id'] ?? 0));
$employeeId = max(0, (int) ($_POST['employee_id'] ?? 0));
$salaryType = trim((string) ($_POST['salary_type'] ?? 'weekly'));
$effectiveDate = normalizeEffectiveDate((string) ($_POST['effective_date'] ?? initialCostEffectiveDate()));
$hourlyWage = max(0, (float) ($_POST['hourly_wage'] ?? 0));
$weeklySalary = max(0, (float) ($_POST['weekly_salary'] ?? 0));
$dailySalary = max(0, (float) ($_POST['daily_salary'] ?? 0));
$monthlySalary = max(0, (float) ($_POST['monthly_salary'] ?? 0));
$memo = trim((string) ($_POST['memo'] ?? ''));
$memoValue = $memo !== '' ? $memo : null;

if (!in_array($salaryType, array_keys(employeeSalaryTypeLabels()), true)) {
    $salaryType = 'weekly';
}
if ($employeeId < 1) {
    $_SESSION['flash_error'] = '직원을 선택하세요.';
    header('Location: /?page=cost-history&cost_history_type=employee' . ($id > 0 ? '&edit_employee_history=' . $id : ''));
    exit;
}

$stmt = $appDb->prepare('SELECT id, employee_code, name, restaurant_name FROM app_employees WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $employeeId);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$employee) {
    $_SESSION['flash_error'] = '이력을 저장할 직원을 찾을 수 없습니다.';
    header('Location: /?page=cost-history&cost_history_type=employee');
    exit;
}

$createdBy = (int) ($currentUser['id'] ?? 0) ?: null;
if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_employee_pay_history
         SET employee_id = ?, employee_code = ?, employee_name = ?, restaurant_name = ?, salary_type = ?,
             hourly_wage = ?, weekly_salary = ?, daily_salary = ?, monthly_salary = ?,
             effective_date = ?, memo = ?, created_by = ?
         WHERE id = ?'
    );
    if (!$stmt) {
        $_SESSION['flash_error'] = '직원 급여 이력 저장 준비 중 오류가 발생했습니다.';
        header('Location: /?page=cost-history&cost_history_type=employee&edit_employee_history=' . $id);
        exit;
    }
    $employeeCode = (string) $employee['employee_code'];
    $employeeName = (string) $employee['name'];
    $restaurantName = (string) $employee['restaurant_name'];
    $stmt->bind_param(
        'issssddddssii',
        $employeeId,
        $employeeCode,
        $employeeName,
        $restaurantName,
        $salaryType,
        $hourlyWage,
        $weeklySalary,
        $dailySalary,
        $monthlySalary,
        $effectiveDate,
        $memoValue,
        $createdBy,
        $id
    );
    $ok = $stmt->execute();
    $stmt->close();
    if (!$ok) {
        $_SESSION['flash_error'] = '같은 직원과 적용일의 이력이 이미 있는지 확인하세요.';
        header('Location: /?page=cost-history&cost_history_type=employee&edit_employee_history=' . $id);
        exit;
    }
} else {
    saveEmployeePayHistory(
        $appDb,
        $employeeId,
        (string) $employee['employee_code'],
        (string) $employee['name'],
        (string) $employee['restaurant_name'],
        $salaryType,
        $hourlyWage,
        $weeklySalary,
        $dailySalary,
        $monthlySalary,
        $effectiveDate,
        $memoValue,
        $createdBy
    );
}

syncEmployeeCurrentPayFromHistory($appDb, $employeeId);

$_SESSION['flash_success'] = $id > 0 ? '직원 급여 이력을 수정했습니다.' : '직원 급여 이력을 등록했습니다.';
header('Location: /?page=cost-history&cost_history_type=employee');
exit;
