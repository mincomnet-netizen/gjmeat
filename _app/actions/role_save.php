<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=roles');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 100) {
    $_SESSION['flash_error'] = '회원등급을 관리할 권한이 없습니다.';
    header('Location: /?page=roles');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=roles');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$code = strtolower(trim((string) ($_POST['code'] ?? '')));
$name = trim((string) ($_POST['name'] ?? ''));
$level = max(0, min(99, (int) ($_POST['level'] ?? 0)));
$description = trim((string) ($_POST['description'] ?? ''));

if (!preg_match('/^[a-z0-9_]{2,40}$/', $code) || $name === '') {
    $_SESSION['flash_error'] = '등급코드와 등급명을 확인하세요. 코드는 영문 소문자, 숫자, 밑줄만 사용할 수 있습니다.';
    header('Location: /?page=roles' . ($id > 0 ? '&edit_role=' . $id : ''));
    exit;
}

if ($id > 0) {
    $stmt = $appDb->prepare('SELECT code FROM app_roles WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$existing) {
        $_SESSION['flash_error'] = '수정할 회원등급을 찾을 수 없습니다.';
        header('Location: /?page=roles');
        exit;
    }

    if ((string) $existing['code'] === 'super_admin') {
        $code = 'super_admin';
        $level = 100;
    }

    $stmt = $appDb->prepare(
        'UPDATE app_roles SET code = ?, name = ?, level = ?, description = ? WHERE id = ?'
    );
    $stmt->bind_param('ssisi', $code, $name, $level, $description, $id);
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_roles (code, name, level, description) VALUES (?, ?, ?, ?)'
    );
    $stmt->bind_param('ssis', $code, $name, $level, $description);
}

if (!$stmt->execute()) {
    $_SESSION['flash_error'] = str_contains($stmt->error, 'Duplicate')
        ? '이미 사용 중인 등급코드입니다.'
        : '회원등급 저장 중 오류가 발생했습니다.';
    $stmt->close();
    header('Location: /?page=roles' . ($id > 0 ? '&edit_role=' . $id : ''));
    exit;
}

$newRoleId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

syncRoleMenuPermissions($appDb);

$_SESSION['flash_success'] = $id > 0 ? '회원등급이 수정되었습니다.' : '회원등급이 추가되었습니다.';
header('Location: /?page=roles&edit_role=' . $newRoleId);
exit;
