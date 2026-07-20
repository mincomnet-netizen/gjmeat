<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?action=signup');
    exit;
}

$username = trim((string) ($_POST['username'] ?? ''));
$name = trim((string) ($_POST['name'] ?? ''));
$restaurantId = max(0, (int) ($_POST['restaurant_id'] ?? 0));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$memo = trim((string) ($_POST['memo'] ?? ''));
$requestedRoleCode = (string) ($_POST['requested_role_code'] ?? 'employee');

$old = [
    'username' => $username,
    'name' => $name,
    'restaurant_id' => $restaurantId,
    'email' => $email,
    'phone' => $phone,
    'memo' => $memo,
    'requested_role_code' => $requestedRoleCode,
];

$fail = static function (string $message) use ($old): void {
    $_SESSION['signup_error'] = $message;
    $_SESSION['signup_old'] = $old;
    header('Location: /?action=signup');
    exit;
};

if (!($appDb instanceof mysqli) || $setupError) {
    $fail('현재 DB 연결을 확인할 수 없어 가입 신청을 저장하지 못했습니다.');
}

if (!preg_match('/^[A-Za-z0-9_.-]{4,60}$/', $username)) {
    $fail('아이디는 영문, 숫자, 점, 밑줄, 하이픈 조합으로 4자 이상 입력해 주세요.');
}

if ($name === '') {
    $fail('이름을 입력해 주세요.');
}

if ($restaurantId < 1) {
    $fail('근무 식당을 선택해 주세요.');
}

if ($email === '' && $phone === '') {
    $fail('연락 받을 이메일 또는 휴대폰 번호를 입력해 주세요.');
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $fail('이메일 형식이 올바르지 않습니다.');
}

if (!in_array($requestedRoleCode, ['admin', 'employee'], true)) {
    $requestedRoleCode = 'employee';
}

$restaurantCheck = $appDb->prepare("SELECT id FROM app_restaurants WHERE id = ? AND status = 'active' LIMIT 1");
$restaurantCheck->bind_param('i', $restaurantId);
$restaurantCheck->execute();
$restaurantExists = (bool) $restaurantCheck->get_result()->fetch_assoc();
$restaurantCheck->close();
if (!$restaurantExists) {
    $fail('선택한 식당을 찾을 수 없습니다.');
}

$stmt = $appDb->prepare('SELECT id FROM app_users WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$existingUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existingUser) {
    $fail('이미 사용 중인 아이디입니다.');
}

$stmt = $appDb->prepare(
    "SELECT id FROM app_signup_requests WHERE username = ? AND status = 'pending' LIMIT 1"
);
$stmt->bind_param('s', $username);
$stmt->execute();
$pendingRequest = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($pendingRequest) {
    $fail('이미 대기 중인 가입 신청이 있습니다.');
}

$emailValue = $email !== '' ? $email : null;
$phoneValue = $phone !== '' ? $phone : null;
$memoValue = $memo !== '' ? $memo : null;
$stmt = $appDb->prepare(
    'INSERT INTO app_signup_requests
        (requested_role_code, restaurant_id, username, name, email, phone, memo, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, "pending")'
);
$stmt->bind_param('sisssss', $requestedRoleCode, $restaurantId, $username, $name, $emailValue, $phoneValue, $memoValue);
$stmt->execute();
$stmt->close();

header('Location: /?action=signup&submitted=1');
exit;
