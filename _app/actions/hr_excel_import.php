<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=attendance');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '엑셀 업로드는 관리자만 사용할 수 있습니다.';
    header('Location: /?page=attendance');
    exit;
}

$redirectPage = (string) ($_POST['redirect_page'] ?? 'attendance');
if (!in_array($redirectPage, ['attendance', 'schedule', 'payroll'], true)) {
    $redirectPage = 'attendance';
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=' . $redirectPage);
    exit;
}

$file = $_FILES['hr_excel_file'] ?? null;
if (!is_array($file)) {
    $_SESSION['flash_error'] = '엑셀 파일을 선택하세요.';
    header('Location: /?page=' . $redirectPage);
    exit;
}

$error = hrValidateExcelUpload($file);
if ($error !== null) {
    $_SESSION['flash_error'] = $error;
    header('Location: /?page=' . $redirectPage);
    exit;
}

$replaceSamePeriod = isset($_POST['replace_same_period']);
$result = hrImportExcelFile(
    $appDb,
    (string) $file['tmp_name'],
    (string) $file['name'],
    (int) $currentUser['id'],
    $replaceSamePeriod
);

if (!($result['ok'] ?? false)) {
    $_SESSION['flash_error'] = (string) ($result['message'] ?? '엑셀 등록 중 오류가 발생했습니다.');
    header('Location: /?page=' . $redirectPage);
    exit;
}

$_SESSION['flash_success'] = (string) $result['message'];
header('Location: /?page=' . $redirectPage . '&import_id=' . (int) ($result['batch_id'] ?? 0));
exit;
