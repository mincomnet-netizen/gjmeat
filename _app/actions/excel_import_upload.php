<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=excel-imports');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '엑셀업로드는 관리자만 사용할 수 있습니다.';
    header('Location: /?page=excel-imports');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=excel-imports');
    exit;
}

$importType = (string) ($_POST['import_type'] ?? '');
$labels = excelImportTypeLabels();
if (!isset($labels[$importType])) {
    $_SESSION['flash_error'] = '엑셀 구분을 확인하세요.';
    header('Location: /?page=excel-imports');
    exit;
}

$file = $_FILES['excel_file'] ?? null;
if (!is_array($file)) {
    $_SESSION['flash_error'] = '엑셀 파일을 선택하세요.';
    header('Location: /?page=excel-imports');
    exit;
}

$error = $importType === 'employee' ? hrValidateExcelUpload($file) : excelValidateUpload($file);
if ($error !== null) {
    $_SESSION['flash_error'] = $error;
    header('Location: /?page=excel-imports');
    exit;
}

if ($importType === 'employee') {
    try {
        $result = hrImportExcelFile(
            $appDb,
            (string) ($file['tmp_name'] ?? ''),
            (string) ($file['name'] ?? ''),
            (int) $currentUser['id'],
            isset($_POST['replace_same_period'])
        );
    } catch (Throwable $e) {
        $result = ['ok' => false, 'message' => '엑셀 등록 중 오류가 발생했습니다: ' . $e->getMessage()];
    }

    if (!($result['ok'] ?? false)) {
        $_SESSION['flash_error'] = (string) ($result['message'] ?? '엑셀 등록 중 오류가 발생했습니다.');
        header('Location: /?page=excel-imports');
        exit;
    }

    $_SESSION['flash_success'] = (string) $result['message'];
    $redirect = '/?page=excel-imports';
    if ((int) ($result['batch_id'] ?? 0) > 0) {
        $redirect .= '&import_id=' . (int) $result['batch_id'];
    }
    header('Location: ' . $redirect);
    exit;
}

$pendingFile = excelMoveUploadedFileToPreview($file, $importType);
if (!($pendingFile['ok'] ?? false)) {
    $_SESSION['flash_error'] = (string) ($pendingFile['message'] ?? '엑셀 미리보기 파일 저장 중 오류가 발생했습니다.');
    header('Location: /?page=excel-imports');
    exit;
}

$storedPath = (string) $pendingFile['stored_path'];
$preview = $importType === 'employee'
    ? hrPreviewExcelFile($storedPath)
    : excelBuildGenericPreview($storedPath);
if (!($preview['ok'] ?? false)) {
    excelRemovePreviewFile($pendingFile);
    $_SESSION['flash_error'] = (string) ($preview['message'] ?? '엑셀 미리보기 생성 중 오류가 발생했습니다.');
    header('Location: /?page=excel-imports');
    exit;
}

$token = (string) $pendingFile['token'];
$_SESSION[excelImportPreviewSessionKey()][$token] = [
    'token' => $token,
    'import_type' => $importType,
    'import_label' => $labels[$importType],
    'original_filename' => (string) ($file['name'] ?? ''),
    'file_size' => (int) ($file['size'] ?? 0),
    'stored_filename' => (string) $pendingFile['stored_filename'],
    'stored_path' => $storedPath,
    'memo' => trim((string) ($_POST['memo'] ?? '')),
    'replace_same_period' => isset($_POST['replace_same_period']),
    'created_at' => date('Y-m-d H:i:s'),
    'preview' => $preview,
];

$_SESSION['flash_success'] = $labels[$importType] . ' 미리보기를 생성했습니다. 내용을 확인한 뒤 등록하세요.';
header('Location: /?page=excel-imports&preview=' . rawurlencode($token));
exit;
