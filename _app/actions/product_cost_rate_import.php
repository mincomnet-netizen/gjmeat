<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=excel-imports');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '원가율 엑셀 반영은 관리자만 사용할 수 있습니다.';
    header('Location: /?page=excel-imports');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=excel-imports');
    exit;
}

$file = $_FILES['cost_rate_excel_file'] ?? null;
if (!is_array($file)) {
    $_SESSION['flash_error'] = '원가율 엑셀 파일을 선택하세요.';
    header('Location: /?page=excel-imports');
    exit;
}

$error = excelValidateUpload($file);
if ($error !== null) {
    $_SESSION['flash_error'] = $error;
    header('Location: /?page=excel-imports');
    exit;
}

try {
    $result = productImportCostRateExcel(
        $appDb,
        (string) ($file['tmp_name'] ?? ''),
        (string) ($file['name'] ?? ''),
        (int) ($currentUser['id'] ?? 0) ?: null
    );
} catch (Throwable $e) {
    $result = ['ok' => false, 'message' => '원가율 엑셀 반영 중 오류가 발생했습니다: ' . $e->getMessage()];
}

if (!($result['ok'] ?? false)) {
    $_SESSION['flash_error'] = (string) ($result['message'] ?? '원가율 엑셀 반영 중 오류가 발생했습니다.');
    header('Location: /?page=excel-imports');
    exit;
}

$_SESSION['flash_success'] = (string) $result['message'];
header('Location: /?page=products');
exit;
