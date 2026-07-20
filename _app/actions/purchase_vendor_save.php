<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=vendors');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '거래처 저장은 관리자만 사용할 수 있습니다.';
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
$categoryName = trim((string) ($_POST['category_name'] ?? '기타'));
$vendorName = trim((string) ($_POST['vendor_name'] ?? ''));
$businessNo = trim((string) ($_POST['business_no'] ?? ''));
$contactName = trim((string) ($_POST['contact_name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$paymentTerms = trim((string) ($_POST['payment_terms'] ?? ''));
$memo = trim((string) ($_POST['memo'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$isActive = (int) ($_POST['is_active'] ?? 1) === 1 ? 1 : 0;

if ($vendorName === '') {
    $_SESSION['flash_error'] = '거래처명을 입력하세요.';
    header('Location: /?page=vendors' . ($id > 0 ? '&edit_vendor=' . $id : ''));
    exit;
}

try {
    $savedId = purchaseVendorSave(
        $appDb,
        $id,
        $restaurantName,
        $categoryName,
        $vendorName,
        $businessNo !== '' ? $businessNo : null,
        $contactName !== '' ? $contactName : null,
        $phone !== '' ? $phone : null,
        $address !== '' ? $address : null,
        $paymentTerms !== '' ? $paymentTerms : null,
        $memo !== '' ? $memo : null,
        $sortOrder,
        $isActive
    );
} catch (Throwable $e) {
    $_SESSION['flash_error'] = '거래처 저장 중 오류가 발생했습니다: ' . $e->getMessage();
    header('Location: /?page=vendors' . ($id > 0 ? '&edit_vendor=' . $id : ''));
    exit;
}

$_SESSION['flash_success'] = $id > 0 ? '거래처 정보를 수정했습니다.' : '거래처를 등록했습니다.';
header('Location: /?page=vendors&edit_vendor=' . $savedId);
exit;
