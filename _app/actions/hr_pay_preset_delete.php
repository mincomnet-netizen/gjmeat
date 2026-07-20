<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=hr-settings');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '인사관리 설정은 관리자만 삭제할 수 있습니다.';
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
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 급여 프리셋을 선택하세요.';
    header('Location: /?page=hr-settings');
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_hr_pay_presets WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
}

$_SESSION['flash_success'] = '급여 프리셋을 삭제했습니다.';
header('Location: /?page=hr-settings');
exit;
