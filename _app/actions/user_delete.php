<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=users');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '회원을 삭제할 권한이 없습니다.';
    header('Location: /?page=users');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=users');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 회원을 선택하세요.';
    header('Location: /?page=users');
    exit;
}

if ($id === (int) $currentUser['id']) {
    $_SESSION['flash_error'] = '현재 로그인한 본인 계정은 삭제할 수 없습니다.';
    header('Location: /?page=users&edit=' . $id);
    exit;
}

$stmt = $appDb->prepare('SELECT id FROM app_users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$exists = (bool) $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$exists) {
    $_SESSION['flash_error'] = '삭제할 회원을 찾을 수 없습니다.';
    header('Location: /?page=users');
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_users WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = '회원이 삭제되었습니다.';
header('Location: /?page=users');
exit;
