<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=employees');
    exit;
}

$currentUser = currentUser();
if (!$currentUser) {
    header('Location: /');
    exit;
}

if ((int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '직원 관리는 관리자만 저장할 수 있습니다.';
    header('Location: /?page=employees');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=employees');
    exit;
}

ensureEmployeeTables($appDb);

$id = max(0, (int) ($_POST['id'] ?? 0));
$employeeCode = trim((string) ($_POST['employee_code'] ?? ''));
$name = trim((string) ($_POST['name'] ?? ''));
$restaurantName = trim((string) ($_POST['restaurant_name'] ?? ''));
$department = trim((string) ($_POST['department'] ?? ''));
$positionName = trim((string) ($_POST['position_name'] ?? ''));
$employmentType = trim((string) ($_POST['employment_type'] ?? 'part_time'));
$linkedUserId = max(0, (int) ($_POST['linked_user_id'] ?? 0));
$phone = trim((string) ($_POST['phone'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$birthDate = trim((string) ($_POST['birth_date'] ?? ''));
$hireDate = trim((string) ($_POST['hire_date'] ?? ''));
$salaryType = trim((string) ($_POST['salary_type'] ?? 'hourly'));
$hourlyWage = max(0, (float) ($_POST['hourly_wage'] ?? 0));
$weeklySalary = max(0, (float) ($_POST['weekly_salary'] ?? 0));
$dailySalary = max(0, (float) ($_POST['daily_salary'] ?? 0));
$monthlySalary = max(0, (float) ($_POST['monthly_salary'] ?? 0));
$allowanceName = trim((string) ($_POST['allowance_name'] ?? ''));
$allowanceAmount = max(0, (float) ($_POST['allowance_amount'] ?? 0));
$payEffectiveDate = normalizeEffectiveDate((string) ($_POST['pay_effective_date'] ?? initialCostEffectiveDate()));
$bankName = trim((string) ($_POST['bank_name'] ?? ''));
$bankAccountNo = trim((string) ($_POST['bank_account_no'] ?? ''));
$accountHolder = trim((string) ($_POST['account_holder'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$emergencyContact = trim((string) ($_POST['emergency_contact'] ?? ''));
$status = trim((string) ($_POST['status'] ?? 'active'));
$memo = trim((string) ($_POST['memo'] ?? ''));

if ($employeeCode === '' || $name === '') {
    $_SESSION['flash_error'] = '사원번호와 이름을 확인하세요.';
    header('Location: /?page=employees' . ($id > 0 ? '&edit_employee=' . $id : ''));
    exit;
}

$allowedEmploymentTypes = array_keys(employeeTypeLabels());
$allowedSalaryTypes = array_keys(employeeSalaryTypeLabels());
$allowedStatuses = array_keys(employeeStatusLabels());
if (!in_array($employmentType, $allowedEmploymentTypes, true)) {
    $employmentType = 'part_time';
}
if (!in_array($salaryType, $allowedSalaryTypes, true)) {
    $salaryType = 'hourly';
}
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'active';
}

$linkedUserIdValue = $linkedUserId > 0 ? $linkedUserId : null;
$phoneValue = $phone !== '' ? $phone : null;
$emailValue = $email !== '' ? $email : null;
$birthDateValue = $birthDate !== '' ? $birthDate : null;
$hireDateValue = $hireDate !== '' ? $hireDate : null;
$allowanceNameValue = $allowanceName !== '' ? $allowanceName : null;
$bankNameValue = $bankName !== '' ? $bankName : null;
$bankAccountNoValue = $bankAccountNo !== '' ? $bankAccountNo : null;
$accountHolderValue = $accountHolder !== '' ? $accountHolder : null;
$addressValue = $address !== '' ? $address : null;
$emergencyContactValue = $emergencyContact !== '' ? $emergencyContact : null;
$memoValue = $memo !== '' ? $memo : null;

if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_employees
         SET employee_code = ?, name = ?, restaurant_name = ?, department = ?, position_name = ?,
             employment_type = ?, linked_user_id = ?, phone = ?, email = ?, birth_date = ?, hire_date = ?,
             salary_type = ?, hourly_wage = ?, weekly_salary = ?, daily_salary = ?, monthly_salary = ?, allowance_name = ?, allowance_amount = ?,
             bank_name = ?, bank_account_no = ?,
             account_holder = ?, address = ?, emergency_contact = ?, status = ?, memo = ?
         WHERE id = ?'
    );
    $stmt->bind_param(
        'ssssssisssssddddsdsssssssi',
        $employeeCode,
        $name,
        $restaurantName,
        $department,
        $positionName,
        $employmentType,
        $linkedUserIdValue,
        $phoneValue,
        $emailValue,
        $birthDateValue,
        $hireDateValue,
        $salaryType,
        $hourlyWage,
        $weeklySalary,
        $dailySalary,
        $monthlySalary,
        $allowanceNameValue,
        $allowanceAmount,
        $bankNameValue,
        $bankAccountNoValue,
        $accountHolderValue,
        $addressValue,
        $emergencyContactValue,
        $status,
        $memoValue,
        $id
    );
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_employees
            (employee_code, name, restaurant_name, department, position_name, employment_type, linked_user_id,
             phone, email, birth_date, hire_date, salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary,
             allowance_name, allowance_amount, bank_name,
             bank_account_no, account_holder, address, emergency_contact, status, memo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssssisssssddddsdsssssss',
        $employeeCode,
        $name,
        $restaurantName,
        $department,
        $positionName,
        $employmentType,
        $linkedUserIdValue,
        $phoneValue,
        $emailValue,
        $birthDateValue,
        $hireDateValue,
        $salaryType,
        $hourlyWage,
        $weeklySalary,
        $dailySalary,
        $monthlySalary,
        $allowanceNameValue,
        $allowanceAmount,
        $bankNameValue,
        $bankAccountNoValue,
        $accountHolderValue,
        $addressValue,
        $emergencyContactValue,
        $status,
        $memoValue
    );
}

if (!$stmt || !$stmt->execute()) {
    $_SESSION['flash_error'] = '직원 정보 저장 중 오류가 발생했습니다. 사원번호와 소속업소가 중복되지 않는지 확인하세요.';
    if ($stmt) {
        $stmt->close();
    }
    header('Location: /?page=employees' . ($id > 0 ? '&edit_employee=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

saveEmployeePayHistory(
    $appDb,
    $savedId,
    $employeeCode,
    $name,
    $restaurantName,
    $salaryType,
    $hourlyWage,
    $weeklySalary,
    $dailySalary,
    $monthlySalary,
    $payEffectiveDate,
    $memoValue,
    (int) ($currentUser['id'] ?? 0) ?: null,
    $allowanceNameValue,
    $allowanceAmount
);

$_SESSION['flash_success'] = $id > 0 ? '직원 정보를 수정했습니다.' : '직원을 등록했습니다.';
header('Location: /?page=employees&edit_employee=' . $savedId);
exit;
