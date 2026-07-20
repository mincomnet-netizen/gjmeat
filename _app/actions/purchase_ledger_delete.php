<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=purchases');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '매입 기록 삭제는 관리자만 사용할 수 있습니다.';
    header('Location: /?page=purchases');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=purchases');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 매입 기록을 선택하세요.';
    header('Location: /?page=purchases');
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_purchase_ledger_entries WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
}

$_SESSION['flash_success'] = '매입 기록을 삭제했습니다.';
header('Location: /?page=purchases');
exit;
