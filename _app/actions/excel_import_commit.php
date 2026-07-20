<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=excel-imports');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '엑셀 등록은 관리자만 사용할 수 있습니다.';
    header('Location: /?page=excel-imports');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=excel-imports');
    exit;
}

$token = preg_replace('/[^a-f0-9]/', '', (string) ($_POST['preview_token'] ?? '')) ?: '';
$sessionKey = excelImportPreviewSessionKey();
$pending = $_SESSION[$sessionKey][$token] ?? null;
if (!is_array($pending) || !is_file((string) ($pending['stored_path'] ?? ''))) {
    $_SESSION['flash_error'] = '등록할 엑셀 미리보기 파일을 찾을 수 없습니다. 다시 업로드하세요.';
    header('Location: /?page=excel-imports');
    exit;
}

$importType = (string) ($pending['import_type'] ?? '');
if ($importType === 'employee') {
    $result = hrImportExcelFile(
        $appDb,
        (string) $pending['stored_path'],
        (string) $pending['original_filename'],
        (int) $currentUser['id'],
        (bool) ($pending['replace_same_period'] ?? true)
    );
    if ($result['ok'] ?? false) {
        excelRemovePreviewFile($pending);
    }
} else {
    $result = excelStoreFileFromPath(
        $appDb,
        (string) $pending['stored_path'],
        (string) $pending['original_filename'],
        (int) ($pending['file_size'] ?? 0),
        $importType,
        (int) $currentUser['id'],
        (string) ($pending['memo'] ?? '')
    );
}

if (!($result['ok'] ?? false)) {
    $_SESSION['flash_error'] = (string) ($result['message'] ?? '엑셀 등록 중 오류가 발생했습니다.');
    header('Location: /?page=excel-imports&preview=' . rawurlencode($token));
    exit;
}

unset($_SESSION[$sessionKey][$token]);
$_SESSION['flash_success'] = (string) $result['message'];
$redirect = '/?page=excel-imports';
if ($importType === 'employee' && (int) ($result['batch_id'] ?? 0) > 0) {
    $redirect .= '&import_id=' . (int) $result['batch_id'];
}
header('Location: ' . $redirect);
exit;
