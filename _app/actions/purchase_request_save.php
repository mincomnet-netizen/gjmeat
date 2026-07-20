<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=orders');
    exit;
}

$currentUser = currentUser();
if (!$currentUser) {
    header('Location: /');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=orders');
    exit;
}

ensurePurchaseRequestTables($appDb);

$statusLabels = purchaseRequestStatusLabels();
$priorityLabels = purchaseRequestPriorityLabels();
$id = max(0, (int) ($_POST['id'] ?? 0));
$restaurantName = trim((string) ($_POST['restaurant_name'] ?? ''));
$requestDate = trim((string) ($_POST['request_date'] ?? date('Y-m-d')));
$category = trim((string) ($_POST['category'] ?? '식자재'));
$itemName = trim((string) ($_POST['item_name'] ?? ''));
$quantity = max(0.01, (float) ($_POST['quantity'] ?? 1));
$unit = trim((string) ($_POST['unit'] ?? '개'));
$desiredDate = trim((string) ($_POST['desired_date'] ?? ''));
$vendorName = trim((string) ($_POST['vendor_name'] ?? ''));
$estimatedAmount = max(0, (float) ($_POST['estimated_amount'] ?? 0));
$priority = (string) ($_POST['priority'] ?? 'normal');
$status = (string) ($_POST['status'] ?? 'requested');
$memo = trim((string) ($_POST['memo'] ?? ''));
$requestedBy = (int) $currentUser['id'];
$isManager = (int) ($currentUser['role_level'] ?? 0) >= 50;

if ($restaurantName === '' || $itemName === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestDate)) {
    $_SESSION['flash_error'] = '식당명, 신청일, 품목명을 확인하세요.';
    header('Location: /?page=orders' . ($id > 0 ? '&edit_request=' . $id : ''));
    exit;
}

if ($desiredDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $desiredDate)) {
    $desiredDate = '';
}

if (!isset($priorityLabels[$priority])) {
    $priority = 'normal';
}

if (!isset($statusLabels[$status])) {
    $status = 'requested';
}

if (!$isManager) {
    $status = 'requested';
}

$desiredDateValue = $desiredDate !== '' ? $desiredDate : null;
$vendorNameValue = $vendorName !== '' ? $vendorName : null;
$memoValue = $memo !== '' ? $memo : null;

if ($id > 0) {
    $stmt = $appDb->prepare('SELECT requested_by FROM app_purchase_requests WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$existing) {
        $_SESSION['flash_error'] = '수정할 사입신청을 찾을 수 없습니다.';
        header('Location: /?page=orders');
        exit;
    }

    if (!$isManager && (int) ($existing['requested_by'] ?? 0) !== $requestedBy) {
        $_SESSION['flash_error'] = '본인이 등록한 사입신청만 수정할 수 있습니다.';
        header('Location: /?page=orders');
        exit;
    }

    $stmt = $appDb->prepare(
        'UPDATE app_purchase_requests
         SET restaurant_name = ?, request_date = ?, category = ?, item_name = ?, quantity = ?, unit = ?,
             desired_date = ?, vendor_name = ?, estimated_amount = ?, priority = ?, status = ?, memo = ?
         WHERE id = ?'
    );
    $stmt->bind_param(
        'ssssdsssdsssi',
        $restaurantName,
        $requestDate,
        $category,
        $itemName,
        $quantity,
        $unit,
        $desiredDateValue,
        $vendorNameValue,
        $estimatedAmount,
        $priority,
        $status,
        $memoValue,
        $id
    );
} else {
    $stmt = $appDb->prepare(
        'INSERT INTO app_purchase_requests
            (restaurant_name, request_date, category, item_name, quantity, unit, desired_date, vendor_name,
             estimated_amount, priority, status, memo, requested_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssdsssdsssi',
        $restaurantName,
        $requestDate,
        $category,
        $itemName,
        $quantity,
        $unit,
        $desiredDateValue,
        $vendorNameValue,
        $estimatedAmount,
        $priority,
        $status,
        $memoValue,
        $requestedBy
    );
}

if (!$stmt->execute()) {
    $_SESSION['flash_error'] = '사입신청 저장 중 오류가 발생했습니다.';
    $stmt->close();
    header('Location: /?page=orders' . ($id > 0 ? '&edit_request=' . $id : ''));
    exit;
}

$savedId = $id > 0 ? $id : (int) $appDb->insert_id;
$stmt->close();

$_SESSION['flash_success'] = $id > 0 ? '사입신청을 수정했습니다.' : '사입신청을 등록했습니다.';
header('Location: /?page=orders&edit_request=' . $savedId);
exit;
