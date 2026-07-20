<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=menu-management');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 100) {
    $_SESSION['flash_error'] = '메뉴를 삭제할 권한이 없습니다.';
    header('Location: /?page=menu-management');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=menu-management');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 메뉴를 선택하세요.';
    header('Location: /?page=menu-management');
    exit;
}

$stmt = $appDb->prepare('SELECT page_key FROM app_menus WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$menu = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$menu) {
    $_SESSION['flash_error'] = '삭제할 메뉴를 찾을 수 없습니다.';
    header('Location: /?page=menu-management');
    exit;
}

$pageKey = (string) $menu['page_key'];
if (in_array($pageKey, ['dashboard', 'menu-management'], true)) {
    $_SESSION['flash_error'] = '대시보드와 메뉴관리 메뉴는 삭제할 수 없습니다.';
    header('Location: /?page=menu-management&edit_menu=' . $id);
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_role_permissions WHERE page_key = ?');
$stmt->bind_param('s', $pageKey);
$stmt->execute();
$stmt->close();

$stmt = $appDb->prepare('DELETE FROM app_menus WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

syncRoleMenuPermissions($appDb);

$_SESSION['flash_success'] = '메뉴를 삭제했습니다.';
header('Location: /?page=menu-management');
exit;
