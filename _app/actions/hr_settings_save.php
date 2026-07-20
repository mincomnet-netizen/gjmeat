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

$enabledKeys = $_POST['enabled'] ?? [];
if (!is_array($enabledKeys)) {
    $enabledKeys = [];
}
$effectiveDate = normalizeEffectiveDate((string) ($_POST['allowance_effective_date'] ?? date('Y-m-d')));
$historyMemo = trim((string) ($_POST['allowance_history_memo'] ?? ''));
$historyMemoValue = $historyMemo !== '' ? $historyMemo : null;
$createdBy = (int) ($currentUser['id'] ?? 0) ?: null;

$stmt = $appDb->prepare('UPDATE app_hr_settings SET is_enabled = ? WHERE setting_key = ?');
if (!$stmt) {
    $_SESSION['flash_error'] = '인사관리 설정 저장 준비 중 오류가 발생했습니다.';
    header('Location: /?page=hr-settings');
    exit;
}

foreach (hrSettingDefinitions() as $setting) {
    $key = (string) $setting['key'];
    $isEnabled = isset($enabledKeys[$key]) ? 1 : 0;
    $stmt->bind_param('is', $isEnabled, $key);
    $stmt->execute();

    if ((string) ($setting['group'] ?? '') === 'payroll_allowance') {
        recordHrAllowanceSettingHistory(
            $appDb,
            $key,
            (string) $setting['group'],
            (string) $setting['label'],
            $isEnabled,
            $effectiveDate,
            $historyMemoValue,
            $createdBy
        );
    }
}
$stmt->close();

$_SESSION['flash_success'] = '인사관리 설정을 저장하고 수당/공제 이력을 기록했습니다.';
header('Location: /?page=hr-settings');
exit;
