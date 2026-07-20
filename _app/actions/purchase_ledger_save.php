<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=purchases');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '매입 기록은 관리자만 저장할 수 있습니다.';
    header('Location: /?page=purchases');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=purchases');
    exit;
}

$id = max(0, (int) ($_POST['id'] ?? 0));
$restaurantName = trim((string) ($_POST['restaurant_name'] ?? '경주고기'));
$purchaseDate = purchaseLedgerNormalizeDate((string) ($_POST['purchase_date'] ?? date('Y-m-d')));
$categoryName = trim((string) ($_POST['category_name'] ?? ''));
$vendorId = max(0, (int) ($_POST['vendor_id'] ?? 0));
$vendorName = trim((string) ($_POST['vendor_name'] ?? ''));
$amount = max(0, (float) str_replace(',', '', (string) ($_POST['amount'] ?? '0')));
$memo = trim((string) ($_POST['memo'] ?? ''));
$memoValue = $memo !== '' ? $memo : null;

if ($vendorId > 0) {
    $stmt = $appDb->prepare('SELECT restaurant_name, category_name, vendor_name FROM app_purchase_vendors WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $vendorId);
        $stmt->execute();
        $vendorRow = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
        if ($vendorRow) {
            $restaurantName = (string) ($vendorRow['restaurant_name'] ?? $restaurantName);
            $categoryName = $categoryName !== '' ? $categoryName : (string) ($vendorRow['category_name'] ?? '');
            $vendorName = (string) ($vendorRow['vendor_name'] ?? $vendorName);
        }
    }
}

if ($vendorName === '' || $amount <= 0) {
    $_SESSION['flash_error'] = '매입처와 매입금액을 확인하세요.';
    header('Location: /?page=purchases' . ($id > 0 ? '&edit_purchase=' . $id : ''));
    exit;
}

try {
    $savedId = purchaseLedgerSaveEntry(
        $appDb,
        $id,
        $restaurantName,
        $purchaseDate,
        $categoryName,
        $vendorName,
        $amount,
        $memoValue,
        'manual',
        null,
        (int) ($currentUser['id'] ?? 0) ?: null
    );
} catch (Throwable $e) {
    $_SESSION['flash_error'] = '매입 기록 저장 중 오류가 발생했습니다: ' . $e->getMessage();
    header('Location: /?page=purchases' . ($id > 0 ? '&edit_purchase=' . $id : ''));
    exit;
}

$_SESSION['flash_success'] = $id > 0 ? '매입 기록을 수정했습니다.' : '매입 기록을 등록했습니다.';
header('Location: /?page=purchases&purchase_period=day&purchase_date=' . rawurlencode($purchaseDate) . '&purchase_restaurant=' . rawurlencode($restaurantName) . '&edit_purchase=' . $savedId);
exit;
