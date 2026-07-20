<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=orders');
    exit;
}

$currentUser = currentUser();
if (!$currentUser) {
    header('Location: /');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=orders');
    exit;
}

ensurePurchaseRequestTables($appDb);

$id = max(0, (int) ($_POST['id'] ?? 0));
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 사입신청을 선택하세요.';
    header('Location: /?page=orders');
    exit;
}

$stmt = $appDb->prepare('SELECT requested_by FROM app_purchase_requests WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    $_SESSION['flash_error'] = '삭제할 사입신청을 찾을 수 없습니다.';
    header('Location: /?page=orders');
    exit;
}

$isManager = (int) ($currentUser['role_level'] ?? 0) >= 50;
if (!$isManager && (int) ($row['requested_by'] ?? 0) !== (int) $currentUser['id']) {
    $_SESSION['flash_error'] = '본인이 등록한 사입신청만 삭제할 수 있습니다.';
    header('Location: /?page=orders');
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_purchase_requests WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = '사입신청을 삭제했습니다.';
header('Location: /?page=orders');
exit;
