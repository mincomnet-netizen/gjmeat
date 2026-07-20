<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=daily-sales');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '매출 엑셀 등록은 관리자만 사용할 수 있습니다.';
    header('Location: /?page=daily-sales');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=daily-sales');
    exit;
}

$restaurantName = trim((string) ($_POST['restaurant_name'] ?? '경주고기'));
$salesPeriod = trim((string) ($_POST['sales_period'] ?? 'week'));
$returnPage = (string) ($_POST['return_page'] ?? 'daily-sales');
$errorRedirect = $returnPage === 'excel-imports' ? '/?page=excel-imports' : '/?page=daily-sales';
if (!in_array($salesPeriod, ['day', 'week', 'month'], true)) {
    $salesPeriod = 'week';
}

$file = $_FILES['sales_excel_file'] ?? null;
if (!is_array($file)) {
    $_SESSION['flash_error'] = '포스 매출 엑셀 파일을 선택하세요.';
    header('Location: ' . $errorRedirect);
    exit;
}

$stored = salesStoreUploadedFile($file);
if (!($stored['ok'] ?? false)) {
    $_SESSION['flash_error'] = (string) ($stored['message'] ?? '매출 엑셀 파일 저장 중 오류가 발생했습니다.');
    header('Location: ' . $errorRedirect);
    exit;
}

$importPath = (string) ($stored['import_path'] ?? $stored['stored_path'] ?? '');
$salesDate = salesDetectDateForImport($importPath, (string) ($file['name'] ?? ''), date('Y'));
if ($salesDate === null) {
    $_SESSION['flash_error'] = '엑셀 파일에서 매출일자를 찾지 못했습니다. 파일명은 0602.xlsx 또는 20260602.xlsx 형식으로 올려주세요.';
    header('Location: ' . $errorRedirect);
    exit;
}
$errorRedirectWithDate = $errorRedirect . (str_contains($errorRedirect, '?') ? '&' : '?') . 'sales_date=' . rawurlencode($salesDate);

$result = salesImportPosExcel(
    $appDb,
    $importPath,
    (string) ($file['name'] ?? ''),
    $restaurantName,
    $salesDate,
    (int) $currentUser['id'],
    isset($_POST['replace_same_day']),
    (string) $stored['stored_path'],
    (string) $stored['stored_filename'],
    (int) $stored['file_size']
);

if (!($result['ok'] ?? false)) {
    $_SESSION['flash_error'] = (string) ($result['message'] ?? '매출 엑셀 등록 중 오류가 발생했습니다.');
    header('Location: ' . $errorRedirectWithDate);
    exit;
}

$_SESSION['flash_success'] = (string) $result['message'] . (!empty($stored['warning']) ? ' ' . (string) $stored['warning'] : '');
header('Location: /?page=daily-sales&sales_period=' . rawurlencode($salesPeriod) . '&sales_date=' . rawurlencode($salesDate) . '&sales_restaurant=' . rawurlencode($restaurantName));
exit;
