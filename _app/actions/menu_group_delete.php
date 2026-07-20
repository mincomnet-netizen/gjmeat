<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=menu-management');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 100) {
    $_SESSION['flash_error'] = '메뉴그룹을 삭제할 권한이 없습니다.';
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
    $_SESSION['flash_error'] = '삭제할 메뉴그룹을 선택하세요.';
    header('Location: /?page=menu-management');
    exit;
}

$stmt = $appDb->prepare('SELECT COUNT(*) AS cnt FROM app_menus WHERE group_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ((int) ($row['cnt'] ?? 0) > 0) {
    $_SESSION['flash_error'] = '하위 메뉴가 있는 그룹은 삭제할 수 없습니다. 메뉴를 먼저 이동하거나 삭제하세요.';
    header('Location: /?page=menu-management&edit_group=' . $id);
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_menu_groups WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = '메뉴그룹을 삭제했습니다.';
header('Location: /?page=menu-management');
exit;
