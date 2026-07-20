<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /');
    exit;
}

$currentUser = currentUser();
$redirectPage = preg_replace('/[^a-z0-9_-]/', '', (string) ($_POST['redirect_page'] ?? 'dashboard'));
$redirect = '/?page=' . ($redirectPage !== '' ? $redirectPage : 'dashboard');
$errorRedirect = $redirect . '&password=change';

if (!$currentUser) {
    header('Location: /');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: ' . $errorRedirect);
    exit;
}

$currentPassword = (string) ($_POST['current_password'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');
$newPasswordConfirm = (string) ($_POST['new_password_confirm'] ?? '');

if ($currentPassword === '' || $newPassword === '' || $newPasswordConfirm === '') {
    $_SESSION['flash_error'] = '비밀번호 변경 항목을 모두 입력하세요.';
    header('Location: ' . $errorRedirect);
    exit;
}

if (strlen($newPassword) < 8) {
    $_SESSION['flash_error'] = '새 비밀번호는 8자 이상으로 입력하세요.';
    header('Location: ' . $errorRedirect);
    exit;
}

if ($newPassword !== $newPasswordConfirm) {
    $_SESSION['flash_error'] = '새 비밀번호와 확인 비밀번호가 일치하지 않습니다.';
    header('Location: ' . $errorRedirect);
    exit;
}

$userId = (int) ($currentUser['id'] ?? 0);
$stmt = $appDb->prepare('SELECT password_hash FROM app_users WHERE id = ? AND status = "active" LIMIT 1');
if (!$stmt) {
    $_SESSION['flash_error'] = '비밀번호 변경 준비 중 오류가 발생했습니다.';
    header('Location: ' . $errorRedirect);
    exit;
}
$stmt->bind_param('i', $userId);
$stmt->execute();
$userRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$userRow || !password_verify($currentPassword, (string) $userRow['password_hash'])) {
    $_SESSION['flash_error'] = '현재 비밀번호를 확인하세요.';
    header('Location: ' . $errorRedirect);
    exit;
}

if (password_verify($newPassword, (string) $userRow['password_hash'])) {
    $_SESSION['flash_error'] = '새 비밀번호는 현재 비밀번호와 다르게 입력하세요.';
    header('Location: ' . $errorRedirect);
    exit;
}

$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
$mustChange = 0;
$stmt = $appDb->prepare('UPDATE app_users SET password_hash = ?, must_change_password = ?, updated_at = NOW() WHERE id = ?');
if (!$stmt) {
    $_SESSION['flash_error'] = '비밀번호 변경 준비 중 오류가 발생했습니다.';
    header('Location: ' . $errorRedirect);
    exit;
}
$stmt->bind_param('sii', $passwordHash, $mustChange, $userId);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
    $_SESSION['flash_error'] = '비밀번호 변경 중 오류가 발생했습니다.';
    header('Location: ' . $errorRedirect);
    exit;
}

$_SESSION['user']['must_change_password'] = false;
$_SESSION['flash_success'] = '비밀번호를 변경했습니다.';
header('Location: ' . $redirect);
exit;
