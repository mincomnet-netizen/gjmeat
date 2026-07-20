<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=users');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '회원을 저장할 권한이 없습니다.';
    header('Location: /?page=users');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=users');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$roleId = max(0, (int) ($_POST['role_id'] ?? 0));
$restaurantId = max(0, (int) ($_POST['restaurant_id'] ?? 0));
$username = trim((string) ($_POST['username'] ?? ''));
$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$status = (string) ($_POST['status'] ?? 'active');
$password = (string) ($_POST['password'] ?? '');
$allowedStatuses = ['active', 'pending', 'blocked', 'retired'];

if ($username === '' || $name === '' || $roleId < 1 || $restaurantId < 1 || !in_array($status, $allowedStatuses, true)) {
    $_SESSION['flash_error'] = '필수 항목을 확인하세요.';
    header('Location: /?page=users' . ($id > 0 ? '&edit=' . $id : ''));
    exit;
}

if ($id === 0 && $password === '') {
    $_SESSION['flash_error'] = '신규 회원은 초기 비밀번호가 필요합니다.';
    header('Location: /?page=users');
    exit;
}

if ($id > 0 && $id === (int) $currentUser['id'] && $status !== 'active') {
    $_SESSION['flash_error'] = '현재 로그인한 본인 계정은 비활성화할 수 없습니다.';
    header('Location: /?page=users&edit=' . $id);
    exit;
}

$roleCheck = $appDb->prepare('SELECT id FROM app_roles WHERE id = ? LIMIT 1');
$roleCheck->bind_param('i', $roleId);
$roleCheck->execute();
$roleExists = (bool) $roleCheck->get_result()->fetch_assoc();
$roleCheck->close();
if (!$roleExists) {
    $_SESSION['flash_error'] = '선택한 회원등급을 찾을 수 없습니다.';
    header('Location: /?page=users' . ($id > 0 ? '&edit=' . $id : ''));
    exit;
}

$restaurantCheck = $appDb->prepare("SELECT id FROM app_restaurants WHERE id = ? AND status = 'active' LIMIT 1");
$restaurantCheck->bind_param('i', $restaurantId);
$restaurantCheck->execute();
$restaurantExists = (bool) $restaurantCheck->get_result()->fetch_assoc();
$restaurantCheck->close();
if (!$restaurantExists) {
    $_SESSION['flash_error'] = '근무 식당을 선택하세요.';
    header('Location: /?page=users' . ($id > 0 ? '&edit=' . $id : ''));
    exit;
}

if ($id > 0) {
    if ($password !== '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $appDb->prepare(
            'UPDATE app_users
             SET role_id = ?, restaurant_id = ?, username = ?, password_hash = ?, name = ?, email = ?, phone = ?, status = ?, must_change_password = 1
             WHERE id = ?'
        );
        $stmt->bind_param('iissssssi', $roleId, $restaurantId, $username, $passwordHash, $name, $email, $phone, $status, $id);
    } else {
        $stmt = $appDb->prepare(
            'UPDATE app_users
             SET role_id = ?, restaurant_id = ?, username = ?, name = ?, email = ?, phone = ?, status = ?
             WHERE id = ?'
        );
        $stmt->bind_param('iisssssi', $roleId, $restaurantId, $username, $name, $email, $phone, $status, $id);
    }
} else {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $mustChange = 1;
    $stmt = $appDb->prepare(
        'INSERT INTO app_users (role_id, restaurant_id, username, password_hash, name, email, phone, status, must_change_password)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('iissssssi', $roleId, $restaurantId, $username, $passwordHash, $name, $email, $phone, $status, $mustChange);
}

if (!$stmt->execute()) {
    $_SESSION['flash_error'] = str_contains($stmt->error, 'Duplicate')
        ? '이미 사용 중인 아이디입니다.'
        : '회원 저장 중 오류가 발생했습니다.';
    $stmt->close();
    header('Location: /?page=users' . ($id > 0 ? '&edit=' . $id : ''));
    exit;
}
$stmt->close();

$_SESSION['flash_success'] = $id > 0 ? '회원 정보가 수정되었습니다.' : '회원이 등록되었습니다.';
header('Location: /?page=users');
exit;
