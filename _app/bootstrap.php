<?php
declare(strict_types=1);

require __DIR__ . '/common/helpers.php';
require __DIR__ . '/common/auth.php';
require __DIR__ . '/common/restaurants.php';
require __DIR__ . '/common/purchase_requests.php';
require __DIR__ . '/common/cost_history.php';
require __DIR__ . '/common/products.php';
require __DIR__ . '/common/employees.php';
require __DIR__ . '/common/purchase_ledger.php';
require __DIR__ . '/common/expenses.php';
require __DIR__ . '/common/excel_imports.php';
require __DIR__ . '/common/sales.php';
require __DIR__ . '/common/profit.php';
require __DIR__ . '/common/codes.php';
require __DIR__ . '/config/menu.php';

appSendSecurityHeaders();
appConfigureSessionCookie();

$sessionPath = getenv('GJMEAT_SESSION_PATH') ?: 'C:/dev/_sessions/gjmeat';
if (!is_dir($sessionPath)) {
    @mkdir($sessionPath, 0775, true);
}
if (is_dir($sessionPath)) {
    session_save_path($sessionPath);
}
session_start();

$dbReady = false;
$dbError = null;
$setupError = null;
$loginError = null;
$initialAdminPassword = null;
$appDb = null;

if (is_file(dirname(__DIR__) . '/_var/dbinfo.php')) {
    require dirname(__DIR__) . '/_var/dbinfo.php';

    mysqli_report(MYSQLI_REPORT_OFF);
    $appDb = @new mysqli($db_host ?? '', $db_user ?? '', $db_pass ?? '', $db_name ?? '');
    if ($appDb->connect_errno) {
        $dbError = $appDb->connect_error;
        $appDb = null;
    } else {
        $dbReady = true;
        $appDb->set_charset('utf8mb4');
    }
} else {
    $dbError = 'dbinfo.php 파일을 찾을 수 없습니다.';
}

if ($appDb instanceof mysqli) {
    try {
        $bootstrapVersion = 2026070604;
        if (appSetupIsComplete($appDb, 'bootstrap', $bootstrapVersion)) {
            ensureSalesTables($appDb);
            ensurePurchaseLedgerTables($appDb);
            ensureExpenseTables($appDb);
            normalizeExcelImportMenu($appDb);
            normalizeEmployeeStatsMenu($appDb);
            normalizeReportMenu($appDb);
            normalizeSalesManagementMenu($appDb);
            normalizePurchaseRequestMenu($appDb);
            normalizePurchaseLedgerMenu($appDb);
            syncRoleMenuPermissions($appDb);
            [$menuGroups, $pages] = loadMenuConfigFromDb($appDb, $menuGroups, $pages);
        } else {
            $initialAdminPassword = initializeAuth($appDb);
            ensureRestaurantTables($appDb);
            ensureCommonCodeTables($appDb);
            ensurePurchaseRequestTables($appDb);
            ensureCostHistoryTables($appDb);
            ensureProductTables($appDb);
            ensureEmployeeTables($appDb);
            ensurePurchaseLedgerTables($appDb);
            ensureExpenseTables($appDb);
            ensureExcelImportTables($appDb);
            ensureSalesTables($appDb);
            seedCurrentCostHistoryBaselines($appDb);
            normalizeCurrentCostHistoryEffectiveDates($appDb);
            [$menuGroups, $pages] = initializeMenuConfig($appDb, $menuGroups, $pages);
            appSetupMarkComplete($appDb, 'bootstrap', $bootstrapVersion);
        }
    } catch (Throwable $e) {
        $setupError = $e->getMessage();
        $dbReady = false;
    }
}
