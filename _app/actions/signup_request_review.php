<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=signup-requests');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '가입신청을 처리할 권한이 없습니다.';
    header('Location: /?page=signup-requests');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=signup-requests');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$decision = (string) ($_POST['decision'] ?? '');
$roleId = max(0, (int) ($_POST['role_id'] ?? 0));
$initialPassword = (string) ($_POST['initial_password'] ?? '');

if ($id < 1 || !in_array($decision, ['approved', 'rejected'], true)) {
    $_SESSION['flash_error'] = '처리할 가입신청과 승인 여부를 확인하세요.';
    header('Location: /?page=signup-requests' . ($id > 0 ? '&review=' . $id : ''));
    exit;
}

$stmt = $appDb->prepare(
    'SELECT id, requested_role_code, restaurant_id, username, name, email, phone, status
     FROM app_signup_requests
     WHERE id = ?
     LIMIT 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    $_SESSION['flash_error'] = '가입신청을 찾을 수 없습니다.';
    header('Location: /?page=signup-requests');
    exit;
}

if ((string) $request['status'] !== 'pending') {
    $_SESSION['flash_error'] = '이미 처리된 가입신청입니다.';
    header('Location: /?page=signup-requests&review=' . $id);
    exit;
}

if ($decision === 'rejected') {
    $stmt = $appDb->prepare(
        "UPDATE app_signup_requests
         SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW()
         WHERE id = ?"
    );
    $reviewerId = (int) $currentUser['id'];
    $stmt->bind_param('ii', $reviewerId, $id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['flash_success'] = '가입신청을 반려했습니다.';
    header('Location: /?page=signup-requests');
    exit;
}

if ($initialPassword === '') {
    $_SESSION['flash_error'] = '승인 시 초기 비밀번호를 입력하세요.';
    header('Location: /?page=signup-requests&review=' . $id);
    exit;
}

if ($roleId < 1) {
    $stmt = $appDb->prepare('SELECT id FROM app_roles WHERE code = ? LIMIT 1');
    $requestedRoleCode = (string) $request['requested_role_code'];
    $stmt->bind_param('s', $requestedRoleCode);
    $stmt->execute();
    $role = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $roleId = (int) ($role['id'] ?? 0);
}

$stmt = $appDb->prepare('SELECT id FROM app_roles WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $roleId);
$stmt->execute();
$roleExists = (bool) $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$roleExists) {
    $_SESSION['flash_error'] = '승인할 회원등급을 선택하세요.';
    header('Location: /?page=signup-requests&review=' . $id);
    exit;
}

$username = (string) $request['username'];
$stmt = $appDb->prepare('SELECT id FROM app_users WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$existingUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existingUser) {
    $_SESSION['flash_error'] = '이미 같은 아이디의 회원이 등록되어 있습니다.';
    header('Location: /?page=signup-requests&review=' . $id);
    exit;
}

$passwordHash = password_hash($initialPassword, PASSWORD_DEFAULT);
$name = (string) $request['name'];
$email = $request['email'] !== null && $request['email'] !== '' ? (string) $request['email'] : null;
$phone = $request['phone'] !== null && $request['phone'] !== '' ? (string) $request['phone'] : null;
$restaurantId = (int) ($request['restaurant_id'] ?? 0);
if ($restaurantId < 1) {
    $restaurantResult = $appDb->query("SELECT id FROM app_restaurants WHERE status = 'active' ORDER BY sort_order, id LIMIT 1");
    $restaurantId = (int) ($restaurantResult ? ($restaurantResult->fetch_assoc()['id'] ?? 0) : 0);
    if ($restaurantResult) {
        $restaurantResult->free();
    }
}
$mustChange = 1;

$stmt = $appDb->prepare(
    "INSERT INTO app_users
        (role_id, restaurant_id, username, password_hash, name, email, phone, status, must_change_password)
     VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?)"
);
$stmt->bind_param('iisssssi', $roleId, $restaurantId, $username, $passwordHash, $name, $email, $phone, $mustChange);

if (!$stmt->execute()) {
    $_SESSION['flash_error'] = '회원 등록 중 오류가 발생했습니다.';
    $stmt->close();
    header('Location: /?page=signup-requests&review=' . $id);
    exit;
}
$stmt->close();

$stmt = $appDb->prepare(
    "UPDATE app_signup_requests
     SET status = 'approved', reviewed_by = ?, reviewed_at = NOW()
     WHERE id = ?"
);
$reviewerId = (int) $currentUser['id'];
$stmt->bind_param('ii', $reviewerId, $id);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = '가입신청을 승인하고 회원을 등록했습니다. 초기 비밀번호를 신청자에게 안내하세요.';
header('Location: /?page=signup-requests&review=' . $id);
exit;
