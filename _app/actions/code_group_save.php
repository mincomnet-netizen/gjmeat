<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=codes');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 100) {
    $_SESSION['flash_error'] = '공통코드를 관리할 권한이 없습니다.';
    header('Location: /?page=codes');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=codes');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$groupCode = strtolower(trim((string) ($_POST['group_code'] ?? '')));
$groupName = trim((string) ($_POST['group_name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$isActive = isset($_POST['is_active']) ? 1 : 0;

if (!preg_match('/^[a-z0-9_]{2,60}$/', $groupCode) || $groupName === '') {
    $_SESSION['flash_error'] = '그룹코드와 그룹명을 확인하세요. 그룹코드는 영문 소문자, 숫자, 밑줄만 사용할 수 있습니다.';
    header('Location: /?page=codes' . ($id > 0 ? '&edit_group=' . $id : ''));
    exit;
}

if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_code_groups
         SET group_code = ?, group_name = ?, description = ?, sort_order = ?, is_active = ?
         WHERE id = ?'
    );
    $stmt->bind_param('sssiii', $groupCode, $groupName, $description, $sortOrder, $isActive, $id);
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_code_groups (group_code, group_name, description, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('sssii', $groupCode, $groupName, $description, $sortOrder, $isActive);
}

if (!$stmt || !$stmt->execute()) {
    $_SESSION['flash_error'] = ($stmt && str_contains($stmt->error, 'Duplicate'))
        ? '이미 사용 중인 그룹코드입니다.'
        : '공통코드 그룹 저장 중 오류가 발생했습니다.';
    if ($stmt) {
        $stmt->close();
    }
    header('Location: /?page=codes' . ($id > 0 ? '&edit_group=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

$_SESSION['flash_success'] = $id > 0 ? '공통코드 그룹을 수정했습니다.' : '공통코드 그룹을 추가했습니다.';
header('Location: /?page=codes&edit_group=' . $savedId);
exit;
