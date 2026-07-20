<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=cost-history&cost_history_type=product');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '비용 이력은 관리자만 저장할 수 있습니다.';
    header('Location: /?page=cost-history&cost_history_type=product');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=cost-history&cost_history_type=product');
    exit;
}

ensureProductTables($appDb);
ensureCostHistoryTables($appDb);

$id = max(0, (int) ($_POST['id'] ?? 0));
$productId = max(0, (int) ($_POST['product_id'] ?? 0));
$effectiveDate = normalizeEffectiveDate((string) ($_POST['effective_date'] ?? initialCostEffectiveDate()));
$salePrice = max(0, (float) ($_POST['sale_price'] ?? 0));
$purchaseUnitPrice = max(0, (float) ($_POST['purchase_unit_price'] ?? 0));
$costRate = max(0, (float) ($_POST['cost_rate'] ?? 0));
$memo = trim((string) ($_POST['memo'] ?? ''));
$memoValue = $memo !== '' ? $memo : null;

if ($productId < 1) {
    $_SESSION['flash_error'] = '상품을 선택하세요.';
    header('Location: /?page=cost-history&cost_history_type=product' . ($id > 0 ? '&edit_product_history=' . $id : ''));
    exit;
}

$stmt = $appDb->prepare('SELECT id, product_code, product_name, major_category, middle_category FROM app_products WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) {
    $_SESSION['flash_error'] = '이력을 저장할 상품을 찾을 수 없습니다.';
    header('Location: /?page=cost-history&cost_history_type=product');
    exit;
}

if ($salePrice > 0) {
    if ($purchaseUnitPrice > 0 && $costRate <= 0) {
        $costRate = round(($purchaseUnitPrice / $salePrice) * 100, 2);
    } elseif ($costRate > 0 && $purchaseUnitPrice <= 0) {
        $purchaseUnitPrice = round($salePrice * ($costRate / 100), 2);
    }
}

$createdBy = (int) ($currentUser['id'] ?? 0) ?: null;
if ($id > 0) {
    $stmt = $appDb->prepare(
        'UPDATE app_product_cost_history
         SET product_id = ?, product_code = ?, product_name = ?, major_category = ?, middle_category = ?,
             sale_price = ?, purchase_unit_price = ?, cost_rate = ?, effective_date = ?, memo = ?, created_by = ?
         WHERE id = ?'
    );
    if (!$stmt) {
        $_SESSION['flash_error'] = '상품 원가 이력 저장 준비 중 오류가 발생했습니다.';
        header('Location: /?page=cost-history&cost_history_type=product&edit_product_history=' . $id);
        exit;
    }
    $productCode = (string) $product['product_code'];
    $productName = (string) $product['product_name'];
    $majorCategory = (string) $product['major_category'];
    $middleCategory = (string) $product['middle_category'];
    $stmt->bind_param(
        'issssdddssii',
        $productId,
        $productCode,
        $productName,
        $majorCategory,
        $middleCategory,
        $salePrice,
        $purchaseUnitPrice,
        $costRate,
        $effectiveDate,
        $memoValue,
        $createdBy,
        $id
    );
    $ok = $stmt->execute();
    $stmt->close();
    if (!$ok) {
        $_SESSION['flash_error'] = '같은 상품과 적용일의 이력이 이미 있는지 확인하세요.';
        header('Location: /?page=cost-history&cost_history_type=product&edit_product_history=' . $id);
        exit;
    }
} else {
    saveProductCostHistory(
        $appDb,
        $productId,
        (string) $product['product_code'],
        (string) $product['product_name'],
        (string) $product['major_category'],
        (string) $product['middle_category'],
        $salePrice,
        $purchaseUnitPrice,
        $costRate,
        $effectiveDate,
        $memoValue,
        $createdBy
    );
}

syncProductCurrentCostFromHistory($appDb, $productId);

$_SESSION['flash_success'] = $id > 0 ? '상품 원가 이력을 수정했습니다.' : '상품 원가 이력을 등록했습니다.';
header('Location: /?page=cost-history&cost_history_type=product');
exit;
