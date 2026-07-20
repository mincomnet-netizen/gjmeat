<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=menu-management');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 100) {
    $_SESSION['flash_error'] = '메뉴를 관리할 권한이 없습니다.';
    header('Location: /?page=menu-management');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=menu-management');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$groupId = max(0, (int) ($_POST['group_id'] ?? 0));
$pageKey = strtolower(trim((string) ($_POST['page_key'] ?? '')));
$label = trim((string) ($_POST['label'] ?? ''));
$badge = strtoupper(trim((string) ($_POST['badge'] ?? '')));
$iconName = trim((string) ($_POST['icon'] ?? 'menu'));
$title = trim((string) ($_POST['title'] ?? ''));
$summary = trim((string) ($_POST['summary'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$minRoleLevel = max(0, min(100, (int) ($_POST['min_role_level'] ?? 0)));
$isActive = isset($_POST['is_active']) ? 1 : 0;
$cardsText = trim((string) ($_POST['cards'] ?? ''));
$tasksText = trim((string) ($_POST['tasks'] ?? ''));

$splitText = static function (string $value): array {
    if ($value === '') {
        return [];
    }
    $parts = preg_split('/[\r\n,]+/', $value) ?: [];
    $items = [];
    foreach ($parts as $part) {
        $part = trim((string) $part);
        if ($part !== '') {
            $items[] = $part;
        }
    }
    return array_values(array_slice($items, 0, 12));
};

if ($groupId < 1 || !preg_match('/^[a-z0-9_-]{2,80}$/', $pageKey) || $label === '' || $title === '') {
    $_SESSION['flash_error'] = '메뉴그룹, 페이지키, 메뉴명, 화면명을 확인하세요.';
    header('Location: /?page=menu-management' . ($id > 0 ? '&edit_menu=' . $id : ''));
    exit;
}

if ($id > 0) {
    $stmt = $appDb->prepare('SELECT page_key FROM app_menus WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $existingMenu = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$existingMenu) {
        $_SESSION['flash_error'] = '수정할 메뉴를 찾을 수 없습니다.';
        header('Location: /?page=menu-management');
        exit;
    }

    if (in_array((string) $existingMenu['page_key'], ['dashboard', 'menu-management'], true)) {
        $pageKey = (string) $existingMenu['page_key'];
        $isActive = 1;
    }
}

$stmt = $appDb->prepare('SELECT id FROM app_menu_groups WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $groupId);
$stmt->execute();
$groupExists = (bool) $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$groupExists) {
    $_SESSION['flash_error'] = '선택한 메뉴그룹을 찾을 수 없습니다.';
    header('Location: /?page=menu-management' . ($id > 0 ? '&edit_menu=' . $id : ''));
    exit;
}

$cardsJson = json_encode($splitText($cardsText), JSON_UNESCAPED_UNICODE);
$tasksJson = json_encode($splitText($tasksText), JSON_UNESCAPED_UNICODE);

if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_menus
         SET group_id = ?, page_key = ?, label = ?, badge = ?, icon = ?, title = ?, summary = ?,
             cards_json = ?, tasks_json = ?, sort_order = ?, min_role_level = ?, is_active = ?
         WHERE id = ?'
    );
    $stmt->bind_param(
        'issssssssiiii',
        $groupId,
        $pageKey,
        $label,
        $badge,
        $iconName,
        $title,
        $summary,
        $cardsJson,
        $tasksJson,
        $sortOrder,
        $minRoleLevel,
        $isActive,
        $id
    );
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'issssssssiii',
        $groupId,
        $pageKey,
        $label,
        $badge,
        $iconName,
        $title,
        $summary,
        $cardsJson,
        $tasksJson,
        $sortOrder,
        $minRoleLevel,
        $isActive
    );
}

if (!$stmt->execute()) {
    $_SESSION['flash_error'] = str_contains($stmt->error, 'Duplicate')
        ? '이미 사용 중인 페이지키입니다.'
        : '메뉴 저장 중 오류가 발생했습니다.';
    $stmt->close();
    header('Location: /?page=menu-management' . ($id > 0 ? '&edit_menu=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

syncRoleMenuPermissions($appDb);

$_SESSION['flash_success'] = $id > 0 ? '메뉴를 수정했습니다.' : '메뉴를 추가했습니다.';
header('Location: /?page=menu-management&edit_menu=' . $savedId);
exit;
