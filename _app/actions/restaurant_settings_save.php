<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=restaurant-settings');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '식당별 설정을 관리할 권한이 없습니다.';
    header('Location: /?page=restaurant-settings');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=restaurant-settings');
    exit;
}

ensureRestaurantTables($appDb);

$restaurantId = max(0, (int) ($_POST['restaurant_id'] ?? 0));
$openTime = normalizeRestaurantSettingTime((string) ($_POST['open_time'] ?? '10:00'));
$closeTime = normalizeRestaurantSettingTime((string) ($_POST['close_time'] ?? '22:00'));
$closeDeadlineTime = normalizeRestaurantSettingTime((string) ($_POST['close_deadline_time'] ?? '23:00'));
$taxRate = max(0, min(100, (float) ($_POST['tax_rate'] ?? 10)));
$serviceRate = max(0, min(100, (float) ($_POST['service_rate'] ?? 0)));
$cashEnabled = isset($_POST['cash_enabled']) ? 1 : 0;
$cardEnabled = isset($_POST['card_enabled']) ? 1 : 0;
$transferEnabled = isset($_POST['transfer_enabled']) ? 1 : 0;
$easyPayEnabled = isset($_POST['easy_pay_enabled']) ? 1 : 0;
$deliveryEnabled = isset($_POST['delivery_enabled']) ? 1 : 0;
$takeoutEnabled = isset($_POST['takeout_enabled']) ? 1 : 0;
$autoCloseEnabled = isset($_POST['auto_close_enabled']) ? 1 : 0;
$stockDeductEnabled = isset($_POST['stock_deduct_enabled']) ? 1 : 0;
$memo = trim((string) ($_POST['memo'] ?? ''));
$memoValue = $memo !== '' ? $memo : null;

if ($restaurantId < 1) {
    $_SESSION['flash_error'] = '설정할 식당을 선택하세요.';
    header('Location: /?page=restaurant-settings');
    exit;
}

$stmt = $appDb->prepare('SELECT id FROM app_restaurants WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $restaurantId);
$stmt->execute();
$restaurant = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$restaurant) {
    $_SESSION['flash_error'] = '설정할 식당을 찾을 수 없습니다.';
    header('Location: /?page=restaurant-settings');
    exit;
}

$stmt = $appDb->prepare(
    'INSERT INTO app_restaurant_settings
        (restaurant_id, open_time, close_time, close_deadline_time, tax_rate, service_rate,
         cash_enabled, card_enabled, transfer_enabled, easy_pay_enabled,
         delivery_enabled, takeout_enabled, auto_close_enabled, stock_deduct_enabled, memo)
     VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        open_time = VALUES(open_time),
        close_time = VALUES(close_time),
        close_deadline_time = VALUES(close_deadline_time),
        tax_rate = VALUES(tax_rate),
        service_rate = VALUES(service_rate),
        cash_enabled = VALUES(cash_enabled),
        card_enabled = VALUES(card_enabled),
        transfer_enabled = VALUES(transfer_enabled),
        easy_pay_enabled = VALUES(easy_pay_enabled),
        delivery_enabled = VALUES(delivery_enabled),
        takeout_enabled = VALUES(takeout_enabled),
        auto_close_enabled = VALUES(auto_close_enabled),
        stock_deduct_enabled = VALUES(stock_deduct_enabled),
        memo = VALUES(memo)'
);

if (!$stmt) {
    $_SESSION['flash_error'] = '식당별 설정 저장 준비 중 오류가 발생했습니다.';
    header('Location: /?page=restaurant-settings&restaurant_id=' . $restaurantId);
    exit;
}

$stmt->bind_param(
    'isssddiiiiiiiis',
    $restaurantId,
    $openTime,
    $closeTime,
    $closeDeadlineTime,
    $taxRate,
    $serviceRate,
    $cashEnabled,
    $cardEnabled,
    $transferEnabled,
    $easyPayEnabled,
    $deliveryEnabled,
    $takeoutEnabled,
    $autoCloseEnabled,
    $stockDeductEnabled,
    $memoValue
);

if (!$stmt->execute()) {
    $_SESSION['flash_error'] = '식당별 설정 저장 중 오류가 발생했습니다.';
    $stmt->close();
    header('Location: /?page=restaurant-settings&restaurant_id=' . $restaurantId);
    exit;
}

$stmt->close();

$_SESSION['flash_success'] = '식당별 설정을 저장했습니다.';
header('Location: /?page=restaurant-settings&restaurant_id=' . $restaurantId);
exit;

function normalizeRestaurantSettingTime(string $value): string
{
    $value = trim($value);
    if (preg_match('/^\d{2}:\d{2}$/', $value)) {
        return $value . ':00';
    }
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $value)) {
        return $value;
    }

    return '00:00:00';
}
