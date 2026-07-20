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
if ($id < 1) {
    header('Location: /?page=restaurants');
    exit;
}

$userCount = 0;
$stmt = $appDb->prepare('SELECT COUNT(*) AS cnt FROM app_users WHERE restaurant_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$userCount += (int) ($row['cnt'] ?? 0);
$stmt->close();

$stmt = $appDb->prepare('SELECT COUNT(*) AS cnt FROM app_signup_requests WHERE restaurant_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$userCount += (int) ($row['cnt'] ?? 0);
$stmt->close();

if ($userCount > 0) {
    $_SESSION['flash_error'] = '회원 또는 가입신청에 연결된 식당은 삭제할 수 없습니다. 상태를 휴점 또는 폐점으로 변경하세요.';
    header('Location: /?page=restaurants&edit_restaurant=' . $id);
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_restaurants WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = '식당을 삭제했습니다.';
header('Location: /?page=restaurants');
exit;
