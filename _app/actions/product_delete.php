<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=products');
    exit;
}

$currentUser = currentUser();
if (!$currentUser) {
    header('Location: /');
    exit;
}

if ((int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '상품 관리는 관리자만 삭제할 수 있습니다.';
    header('Location: /?page=products');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=products');
    exit;
}

ensureProductTables($appDb);

$id = max(0, (int) ($_POST['id'] ?? 0));
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 상품을 선택하세요.';
    header('Location: /?page=products');
    exit;
}

$stmt = $appDb->prepare('DELETE FROM app_products WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = '상품을 삭제했습니다.';
header('Location: /?page=products');
exit;
