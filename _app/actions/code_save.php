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
$groupId = max(0, (int) ($_POST['group_id'] ?? 0));
$code = strtolower(trim((string) ($_POST['code'] ?? '')));
$codeName = trim((string) ($_POST['code_name'] ?? ''));
$codeValue = trim((string) ($_POST['code_value'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$isActive = isset($_POST['is_active']) ? 1 : 0;

if ($groupId < 1 || !preg_match('/^[a-z0-9_\\-]{1,60}$/', $code) || $codeName === '') {
    $_SESSION['flash_error'] = '코드그룹, 코드, 코드명을 확인하세요.';
    header('Location: /?page=codes' . ($id > 0 ? '&edit_code=' . $id : ''));
    exit;
}

if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_codes
         SET group_id = ?, code = ?, code_name = ?, code_value = ?, description = ?, sort_order = ?, is_active = ?
         WHERE id = ?'
    );
    $stmt->bind_param('issssiii', $groupId, $code, $codeName, $codeValue, $description, $sortOrder, $isActive, $id);
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_codes (group_id, code, code_name, code_value, description, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('issssii', $groupId, $code, $codeName, $codeValue, $description, $sortOrder, $isActive);
}

if (!$stmt || !$stmt->execute()) {
    $_SESSION['flash_error'] = ($stmt && str_contains($stmt->error, 'Duplicate'))
        ? '같은 그룹에 이미 등록된 코드입니다.'
        : '공통코드 저장 중 오류가 발생했습니다.';
    if ($stmt) {
        $stmt->close();
    }
    header('Location: /?page=codes' . ($id > 0 ? '&edit_code=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

$_SESSION['flash_success'] = $id > 0 ? '공통코드를 수정했습니다.' : '공통코드를 추가했습니다.';
header('Location: /?page=codes&edit_code=' . $savedId);
exit;
