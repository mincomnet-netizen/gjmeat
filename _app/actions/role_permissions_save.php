<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=roles');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 100) {
    $_SESSION['flash_error'] = '등급별 권한을 설정할 권한이 없습니다.';
    header('Location: /?page=roles');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=roles');
    exit;
}

$roleId = max(0, (int) ($_POST['role_id'] ?? 0));
$viewPages = array_map('strval', (array) ($_POST['can_view'] ?? []));
$managePages = array_map('strval', (array) ($_POST['can_manage'] ?? []));

$stmt = $appDb->prepare('SELECT code FROM app_roles WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $roleId);
$stmt->execute();
$role = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$role) {
    $_SESSION['flash_error'] = '권한을 설정할 회원등급을 찾을 수 없습니다.';
    header('Location: /?page=roles');
    exit;
}

$menus = [];
$result = $appDb->query('SELECT page_key FROM app_menus WHERE is_active = 1 ORDER BY sort_order, id');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $menus[] = (string) $row['page_key'];
    }
    $result->free();
}

$stmt = $appDb->prepare(
    'INSERT INTO app_role_permissions (role_id, page_key, can_view, can_manage)
     VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE can_view = VALUES(can_view), can_manage = VALUES(can_manage)'
);

foreach ($menus as $pageKey) {
    if ((string) $role['code'] === 'super_admin') {
        $canView = 1;
        $canManage = 1;
    } else {
        $canManage = in_array($pageKey, $managePages, true) ? 1 : 0;
        $canView = $canManage || in_array($pageKey, $viewPages, true) ? 1 : 0;
        if ($pageKey === 'dashboard') {
            $canView = 1;
        }
    }
    $stmt->bind_param('isii', $roleId, $pageKey, $canView, $canManage);
    $stmt->execute();
}
$stmt->close();

$_SESSION['flash_success'] = '등급별 권한이 저장되었습니다.';
header('Location: /?page=roles&perm_role=' . $roleId . '&edit_role=' . $roleId);
exit;
