<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=restaurants');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '식당을 관리할 권한이 없습니다.';
    header('Location: /?page=restaurants');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=restaurants');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$code = strtolower(trim((string) ($_POST['code'] ?? '')));
$name = trim((string) ($_POST['name'] ?? ''));
$businessNo = trim((string) ($_POST['business_no'] ?? ''));
$ownerName = trim((string) ($_POST['owner_name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$memo = trim((string) ($_POST['memo'] ?? ''));
$status = (string) ($_POST['status'] ?? 'active');
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$allowedStatuses = array_keys(restaurantStatusLabels());

if (!preg_match('/^[a-z0-9_]{2,60}$/', $code) || $name === '' || !in_array($status, $allowedStatuses, true)) {
    $_SESSION['flash_error'] = '식당코드, 식당명, 상태를 확인하세요. 식당코드는 영문 소문자, 숫자, 밑줄만 사용할 수 있습니다.';
    header('Location: /?page=restaurants' . ($id > 0 ? '&edit_restaurant=' . $id : ''));
    exit;
}

if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_restaurants
         SET code = ?, name = ?, business_no = ?, owner_name = ?, phone = ?, address = ?, memo = ?, status = ?, sort_order = ?
         WHERE id = ?'
    );
    $stmt->bind_param('ssssssssii', $code, $name, $businessNo, $ownerName, $phone, $address, $memo, $status, $sortOrder, $id);
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_restaurants
            (code, name, business_no, owner_name, phone, address, memo, status, sort_order)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('ssssssssi', $code, $name, $businessNo, $ownerName, $phone, $address, $memo, $status, $sortOrder);
}

if (!$stmt || !$stmt->execute()) {
    $_SESSION['flash_error'] = ($stmt && str_contains($stmt->error, 'Duplicate'))
        ? '이미 사용 중인 식당코드 또는 식당명입니다.'
        : '식당 저장 중 오류가 발생했습니다.';
    if ($stmt) {
        $stmt->close();
    }
    header('Location: /?page=restaurants' . ($id > 0 ? '&edit_restaurant=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

$_SESSION['flash_success'] = $id > 0 ? '식당 정보를 수정했습니다.' : '식당을 등록했습니다.';
header('Location: /?page=restaurants&edit_restaurant=' . $savedId);
exit;
