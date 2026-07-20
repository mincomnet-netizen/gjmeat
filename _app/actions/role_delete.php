<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=roles');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 100) {
    $_SESSION['flash_error'] = '회원등급을 삭제할 권한이 없습니다.';
    header('Location: /?page=roles');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=roles');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 회원등급을 선택하세요.';
    header('Location: /?page=roles');
    exit;
}

$stmt = $appDb->prepare(
    'SELECT r.code, COUNT(u.id) AS user_count
     FROM app_roles r
     LEFT JOIN app_users u ON u.role_id = r.id
     WHERE r.id = ?
     GROUP BY r.id, r.code
     LIMIT 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$role = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$role) {
    $_SESSION['flash_error'] = '삭제할 회원등급을 찾을 수 없습니다.';
    header('Location: /?page=roles');
    exit;
}

if ((string) $role['code'] === 'super_admin') {
    $_SESSION['flash_error'] = '최고관리자 등급은 삭제할 수 없습니다.';
    header('Location: /?page=roles&edit_role=' . $id);
    exit;
}

if ((int) $role['user_count'] > 0) {
    $_SESSION['flash_error'] = '해당 등급을 사용하는 회원이 있어 삭제할 수 없습니다.';
    header('Location: /?page=roles&edit_role=' . $id);
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_roles WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = '회원등급이 삭제되었습니다.';
header('Location: /?page=roles');
exit;
