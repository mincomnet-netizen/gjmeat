<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=excel-imports');
    exit;
}

$token = preg_replace('/[^a-f0-9]/', '', (string) ($_POST['preview_token'] ?? '')) ?: '';
$sessionKey = excelImportPreviewSessionKey();
$pending = $_SESSION[$sessionKey][$token] ?? null;
if (is_array($pending)) {
    excelRemovePreviewFile($pending);
    unset($_SESSION[$sessionKey][$token]);
}

$_SESSION['flash_success'] = '엑셀 미리보기를 취소했습니다.';
header('Location: /?page=excel-imports');
exit;
