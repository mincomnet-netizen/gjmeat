<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=vendors');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '매입 분류 저장은 관리자만 사용할 수 있습니다.';
    header('Location: /?page=vendors');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=vendors');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$restaurantName = trim((string) ($_POST['restaurant_name'] ?? '경주고기'));
$categoryName = trim((string) ($_POST['category_name'] ?? ''));
$memo = trim((string) ($_POST['memo'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$isActive = (int) ($_POST['is_active'] ?? 1) === 1 ? 1 : 0;

if ($categoryName === '') {
    $_SESSION['flash_error'] = '분류명을 입력하세요.';
    header('Location: /?page=vendors' . ($id > 0 ? '&edit_category=' . $id : ''));
    exit;
}

try {
    $savedId = purchaseCategorySave(
        $appDb,
        $id,
        $restaurantName,
        $categoryName,
        $memo !== '' ? $memo : null,
        $sortOrder,
        $isActive
    );
} catch (Throwable $e) {
    $_SESSION['flash_error'] = '분류 저장 중 오류가 발생했습니다: ' . $e->getMessage();
    header('Location: /?page=vendors' . ($id > 0 ? '&edit_category=' . $id : ''));
    exit;
}

$_SESSION['flash_success'] = $id > 0 ? '매입 분류를 수정했습니다.' : '매입 분류를 등록했습니다.';
header('Location: /?page=vendors&edit_category=' . $savedId);
exit;
