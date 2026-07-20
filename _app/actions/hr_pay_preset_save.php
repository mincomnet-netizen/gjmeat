<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=hr-settings');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '인사관리 설정은 관리자만 저장할 수 있습니다.';
    header('Location: /?page=hr-settings');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=hr-settings');
    exit;
}

ensureHrSettingTables($appDb);

$id = max(0, (int) ($_POST['id'] ?? 0));
$presetName = trim((string) ($_POST['preset_name'] ?? ''));
$employmentType = trim((string) ($_POST['employment_type'] ?? 'part_time'));
$salaryType = trim((string) ($_POST['salary_type'] ?? 'hourly'));
$hourlyWage = max(0, (float) ($_POST['hourly_wage'] ?? 0));
$weeklySalary = max(0, (float) ($_POST['weekly_salary'] ?? 0));
$dailySalary = max(0, (float) ($_POST['daily_salary'] ?? 0));
$monthlySalary = max(0, (float) ($_POST['monthly_salary'] ?? 0));
$effectiveDate = normalizeEffectiveDate((string) ($_POST['effective_date'] ?? initialCostEffectiveDate()));
$allowanceName = trim((string) ($_POST['allowance_name'] ?? ''));
$allowanceAmount = max(0, (float) ($_POST['allowance_amount'] ?? 0));
$memo = trim((string) ($_POST['memo'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$isActive = isset($_POST['is_active']) ? 1 : 0;

if ($presetName === '') {
    $_SESSION['flash_error'] = '프리셋명을 입력하세요.';
    header('Location: /?page=hr-settings' . ($id > 0 ? '&edit_pay_preset=' . $id : ''));
    exit;
}

if (!in_array($employmentType, array_keys(employeeTypeLabels()), true)) {
    $employmentType = 'part_time';
}
if (!in_array($salaryType, array_keys(employeeSalaryTypeLabels()), true)) {
    $salaryType = 'hourly';
}

$allowanceNameValue = $allowanceName !== '' ? $allowanceName : null;
$memoValue = $memo !== '' ? $memo : null;

if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_hr_pay_presets
         SET preset_name = ?, employment_type = ?, salary_type = ?, hourly_wage = ?, weekly_salary = ?,
             daily_salary = ?, monthly_salary = ?, effective_date = ?, allowance_name = ?, allowance_amount = ?, memo = ?,
             sort_order = ?, is_active = ?
         WHERE id = ?'
    );
    if ($stmt) {
        $stmt->bind_param(
            'sssddddssdsiii',
            $presetName,
            $employmentType,
            $salaryType,
            $hourlyWage,
            $weeklySalary,
            $dailySalary,
            $monthlySalary,
            $effectiveDate,
            $allowanceNameValue,
            $allowanceAmount,
            $memoValue,
            $sortOrder,
            $isActive,
            $id
        );
    }
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_hr_pay_presets
            (preset_name, employment_type, salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary,
             effective_date, allowance_name, allowance_amount, memo, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if ($stmt) {
        $stmt->bind_param(
            'sssddddssdsii',
            $presetName,
            $employmentType,
            $salaryType,
            $hourlyWage,
            $weeklySalary,
            $dailySalary,
            $monthlySalary,
            $effectiveDate,
            $allowanceNameValue,
            $allowanceAmount,
            $memoValue,
            $sortOrder,
            $isActive
        );
    }
}

if (!$stmt || !$stmt->execute()) {
    $_SESSION['flash_error'] = '급여 프리셋 저장 중 오류가 발생했습니다.';
    if ($stmt) {
        $stmt->close();
    }
    header('Location: /?page=hr-settings' . ($id > 0 ? '&edit_pay_preset=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

$_SESSION['flash_success'] = $id > 0 ? '급여 프리셋을 수정했습니다.' : '급여 프리셋을 등록했습니다.';
header('Location: /?page=hr-settings&edit_pay_preset=' . $savedId);
exit;
