<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=menu-management');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 100) {
    $_SESSION['flash_error'] = '메뉴그룹을 관리할 권한이 없습니다.';
    header('Location: /?page=menu-management');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=menu-management');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$code = strtolower(trim((string) ($_POST['code'] ?? '')));
$label = trim((string) ($_POST['label'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$minRoleLevel = max(0, min(100, (int) ($_POST['min_role_level'] ?? 0)));
$isActive = isset($_POST['is_active']) ? 1 : 0;

if (!preg_match('/^[a-z0-9_]{2,60}$/', $code) || $label === '') {
    $_SESSION['flash_error'] = '그룹코드와 그룹명을 확인하세요. 코드는 영문 소문자, 숫자, 밑줄만 사용할 수 있습니다.';
    header('Location: /?page=menu-management' . ($id > 0 ? '&edit_group=' . $id : ''));
    exit;
}

if ($id > 0) {
    $stmt = $appDb->prepare(
        "SELECT COUNT(*) AS cnt
         FROM app_menus
         WHERE group_id = ?
           AND page_key IN ('dashboard', 'menu-management')"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ((int) ($row['cnt'] ?? 0) > 0) {
        $isActive = 1;
    }
}

if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_menu_groups
         SET code = ?, label = ?, sort_order = ?, min_role_level = ?, is_active = ?
         WHERE id = ?'
    );
    $stmt->bind_param('ssiiii', $code, $label, $sortOrder, $minRoleLevel, $isActive, $id);
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_menu_groups (code, label, sort_order, min_role_level, is_active)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('ssiii', $code, $label, $sortOrder, $minRoleLevel, $isActive);
}

if (!$stmt->execute()) {
    $_SESSION['flash_error'] = str_contains($stmt->error, 'Duplicate')
        ? '이미 사용 중인 그룹코드입니다.'
        : '메뉴그룹 저장 중 오류가 발생했습니다.';
    $stmt->close();
    header('Location: /?page=menu-management' . ($id > 0 ? '&edit_group=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

$_SESSION['flash_success'] = $id > 0 ? '메뉴그룹을 수정했습니다.' : '메뉴그룹을 추가했습니다.';
header('Location: /?page=menu-management&edit_group=' . $savedId);
exit;
