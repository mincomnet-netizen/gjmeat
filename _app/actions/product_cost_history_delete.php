<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=cost-history&cost_history_type=product');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '비용 이력은 관리자만 삭제할 수 있습니다.';
    header('Location: /?page=cost-history&cost_history_type=product');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=cost-history&cost_history_type=product');
    exit;
}

ensureCostHistoryTables($appDb);

$id = max(0, (int) ($_POST['id'] ?? 0));
$redirectUrl = '/?page=cost-history&cost_history_type=product';
if ((string) ($_POST['return_page'] ?? '') === 'products') {
    $redirectParams = ['page' => 'products'];
    $productStore = (string) ($_POST['product_store'] ?? '');
    if ($productStore !== '') {
        $redirectParams['product_store'] = $productStore;
    }
    $redirectUrl = '/?' . http_build_query($redirectParams);
}
if ($id < 1) {
    $_SESSION['flash_error'] = '삭제할 상품 원가 이력을 선택하세요.';
    header('Location: ' . $redirectUrl);
    exit;
}

$stmt = $appDb->prepare('SELECT product_id FROM app_product_cost_history WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) {
    $_SESSION['flash_error'] = '삭제할 상품 원가 이력을 찾을 수 없습니다.';
    header('Location: ' . $redirectUrl);
    exit;
}

$productId = (int) $row['product_id'];
$stmt = $appDb->prepare('DELETE FROM app_product_cost_history WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
syncProductCurrentCostFromHistory($appDb, $productId);

$_SESSION['flash_success'] = '상품 원가 이력을 삭제했습니다.';
header('Location: ' . $redirectUrl);
exit;
