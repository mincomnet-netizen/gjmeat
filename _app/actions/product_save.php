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
    $_SESSION['flash_error'] = '상품 관리는 관리자만 저장할 수 있습니다.';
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
$productCode = trim((string) ($_POST['product_code'] ?? ''));
$majorCategory = trim((string) ($_POST['major_category'] ?? ''));
$middleCategory = trim((string) ($_POST['middle_category'] ?? ''));
$subCategory = trim((string) ($_POST['sub_category'] ?? ''));
$productName = trim((string) ($_POST['product_name'] ?? ''));
$salePrice = max(0, (float) ($_POST['sale_price'] ?? 0));
$purchaseRaw = trim((string) ($_POST['purchase_unit_price'] ?? ''));
$costRateRaw = trim((string) ($_POST['cost_rate'] ?? ''));
$purchaseUnitPrice = $purchaseRaw === '' ? 0.0 : max(0, (float) $purchaseRaw);
$costRate = $costRateRaw === '' ? 0.0 : max(0, (float) $costRateRaw);
$unitName = trim((string) ($_POST['unit_name'] ?? ''));
$productType = trim((string) ($_POST['product_type'] ?? ''));
$taxType = trim((string) ($_POST['tax_type'] ?? ''));
$vatType = trim((string) ($_POST['vat_type'] ?? ''));
$isActive = (int) ($_POST['is_active'] ?? 1) === 1 ? 1 : 0;
$memo = trim((string) ($_POST['memo'] ?? ''));
$memoValue = $memo !== '' ? $memo : null;

if ($productCode === '' || $productName === '') {
    $_SESSION['flash_error'] = '상품코드와 상품명을 확인하세요.';
    header('Location: /?page=products' . ($id > 0 ? '&edit_product=' . $id : ''));
    exit;
}

if ($salePrice > 0) {
    if ($purchaseUnitPrice > 0 && $costRate <= 0) {
        $costRate = round(($purchaseUnitPrice / $salePrice) * 100, 2);
    } elseif ($costRate > 0 && $purchaseUnitPrice <= 0) {
        $purchaseUnitPrice = round($salePrice * ($costRate / 100), 2);
    }
}

if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_products
         SET product_code = ?, major_category = ?, middle_category = ?, sub_category = ?, product_name = ?,
             sale_price = ?, purchase_unit_price = ?, cost_rate = ?, unit_name = ?, product_type = ?,
             tax_type = ?, vat_type = ?, is_active = ?, memo = ?
         WHERE id = ?'
    );
    $stmt->bind_param(
        'sssssdddssssisi',
        $productCode,
        $majorCategory,
        $middleCategory,
        $subCategory,
        $productName,
        $salePrice,
        $purchaseUnitPrice,
        $costRate,
        $unitName,
        $productType,
        $taxType,
        $vatType,
        $isActive,
        $memoValue,
        $id
    );
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_products
            (product_code, major_category, middle_category, sub_category, product_name, sale_price,
             purchase_unit_price, cost_rate, unit_name, product_type, tax_type, vat_type, is_active, memo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'sssssdddssssis',
        $productCode,
        $majorCategory,
        $middleCategory,
        $subCategory,
        $productName,
        $salePrice,
        $purchaseUnitPrice,
        $costRate,
        $unitName,
        $productType,
        $taxType,
        $vatType,
        $isActive,
        $memoValue
    );
}

if (!$stmt->execute()) {
    $_SESSION['flash_error'] = '상품 저장 중 오류가 발생했습니다. 상품코드가 중복되지 않았는지 확인하세요.';
    $stmt->close();
    header('Location: /?page=products' . ($id > 0 ? '&edit_product=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

$_SESSION['flash_success'] = $id > 0 ? '상품 정보를 수정했습니다.' : '상품을 등록했습니다.';
header('Location: /?page=products&edit_product=' . $savedId);
exit;
