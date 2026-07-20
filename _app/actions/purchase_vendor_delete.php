<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=vendors');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '거래처 삭제는 관리자만 사용할 수 있습니다.';
    header('Location: /?page=vendors');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=vendors');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 거래처를 선택하세요.';
    header('Location: /?page=vendors');
    exit;
}

purchaseVendorDeleteOrDeactivate($appDb, $id);

$_SESSION['flash_success'] = '거래처를 삭제 또는 비활성 처리했습니다.';
header('Location: /?page=vendors');
exit;
