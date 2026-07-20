<?php
$requestedPageKey = (string) ($_GET['page'] ?? 'dashboard');
$currentRoleId = (int) ($user['role_id'] ?? 0);
if ($currentRoleId < 1 && $appDb instanceof mysqli && isset($user['id'])) {
    $currentUserId = (int) $user['id'];
    $stmt = $appDb->prepare('SELECT role_id FROM app_users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $currentUserId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $currentRoleId = (int) ($row['role_id'] ?? 0);
    $_SESSION['user']['role_id'] = $currentRoleId;
}

if (($user['role_code'] ?? '') !== 'super_admin' && $currentRoleId > 0 && $appDb instanceof mysqli) {
    $allowed = [];
    $hasPermissionRows = false;
    $stmt = $appDb->prepare('SELECT page_key, can_view FROM app_role_permissions WHERE role_id = ?');
    $stmt->bind_param('i', $currentRoleId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $hasPermissionRows = true;
        if ((int) $row['can_view'] === 1) {
            $allowed[(string) $row['page_key']] = true;
        }
    }
    $stmt->close();

    if ($hasPermissionRows) {
        $allowed['dashboard'] = true;
        foreach ($menuGroups as $groupIndex => $group) {
            foreach ($group['items'] as $key => $item) {
                if (!isset($allowed[$key])) {
                    unset($menuGroups[$groupIndex]['items'][$key], $pages[$key]);
                }
            }
            if (!$menuGroups[$groupIndex]['items']) {
                unset($menuGroups[$groupIndex]);
            }
        }
        $menuGroups = array_values($menuGroups);
    }
}

$hiddenMenuKeys = [
    'business-days' => true,
    'tables' => true,
];
foreach ($menuGroups as $groupIndex => $group) {
    foreach ($group['items'] as $key => $item) {
        if (isset($hiddenMenuKeys[$key])) {
            unset($menuGroups[$groupIndex]['items'][$key]);
        }
    }
    if (!$menuGroups[$groupIndex]['items']) {
        unset($menuGroups[$groupIndex]);
    }
}
$menuGroups = array_values($menuGroups);

$pageKey = isset($pages[$requestedPageKey]) ? $requestedPageKey : 'dashboard';
if (!isset($pages[$pageKey])) {
    $pageKey = (string) array_key_first($pages);
}
$page = $pages[$pageKey];
$metricCards = [];
foreach ($page['cards'] as $cardLabel) {
    $metricCards[] = [
        'label' => (string) $cardLabel,
        'value' => '-',
        'note' => '준비중',
    ];
}
$dashboardStartDate = date('Y-m-01');
$dashboardEndDate = date('Y-m-d');
$dashboardDisplayRange = str_replace('-', '.', $dashboardStartDate) . ' ~ ' . str_replace('-', '.', $dashboardEndDate);
$dashboardRows = [];
$dashboardSummary = [];
$dashboardRecentImports = [];
$dashboardLatestSalesDate = null;
$dashboardMaxSales = 1.0;
$dashboardMaxLaborCost = 1.0;
$dashboardMaxProfitAbs = 1.0;
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$statusLabels = [
    'active' => '사용중',
    'pending' => '승인대기',
    'blocked' => '차단',
    'retired' => '퇴사/중지',
];

$menuGroupRows = [];
$menuRows = [];
$menuRowsByGroup = [];
$codeGroupRows = [];
$codeRows = [];
$codeRowsByGroup = [];
$roleRows = [];
$rolePermissionGroups = [];
$userRows = [];
$restaurantListRows = [];
$restaurantSettingRows = [];
$purchaseRequestRows = [];
$purchaseVendorRows = [];
$purchaseVendorSummary = [];
$purchaseCategoryNameOptions = ['고기', '채소&식품', '주류&기타', '기타'];
$purchaseCategoryManageRows = [];
$purchaseLedgerRows = [];
$purchaseLedgerVendorRows = [];
$purchaseLedgerVendorOptions = [];
$purchaseLedgerCategoryRows = [];
$purchaseLedgerDailyRows = [];
$purchaseLedgerSummary = [];
$purchaseLedgerPeriod = 'week';
$purchaseLedgerSelectedDate = date('Y-m-d');
$purchaseLedgerStartDate = '';
$purchaseLedgerEndDate = '';
$purchaseLedgerRestaurant = '경주고기';
$purchaseLedgerRestaurantOptions = [];
$purchaseLedgerVendorFilter = 'all';
$purchaseLedgerVendorFilterOptions = [];
$purchaseLedgerSelectedVendorLabel = '전체 거래처';
$purchaseLedgerPeriodLinks = [];
$purchaseLedgerPrevPeriodLink = '#';
$purchaseLedgerNextPeriodLink = '#';
$purchaseLedgerDisplayRange = '';
$editPurchaseLedgerEntry = null;
$productRows = [];
$productStoreOptions = [];
$productStoreRowCounts = [];
$selectedProductStore = 'all';
$employeeRows = [];
$employeeStoreOptions = [];
$selectedEmployeeStore = 'all';
$employeeLinkedUserOptions = [];
$hrSettingRows = [];
$hrSettingRowsByGroup = [];
$hrPayPresetRows = [];
$hrAllowanceSettingHistoryRows = [];
$employeePayPresetRows = [];
$editHrPayPreset = null;
$hrOperationalPages = ['attendance', 'schedule', 'payroll'];
$hrReportPages = ['employee-stats'];
$hrDataPages = array_merge($hrOperationalPages, $hrReportPages);
$hrImportRows = [];
$hrCurrentImport = null;
$hrWorkRows = [];
$hrSummary = [];
$employeeStatsRows = [];
$employeeStatsDailyRows = [];
$employeeStatsRestaurantRows = [];
$employeeStatsMonthCompareRows = [];
$employeeStatsMonthCompareLabels = [];
$employeeStatsYearAgoLabel = '';
$employeeStatsMaxMonthPay = 1.0;
$employeeStatsHasDailyData = false;
$employeeStatsMax = [
    'work_days' => 1,
    'record_count' => 1,
    'total_minutes' => 1,
    'total_pay' => 1,
];
$salesSelectedDate = '';
$salesPeriodMode = 'month';
$salesPeriodStartDate = '';
$salesPeriodEndDate = '';
$salesPeriodLabel = '월간매출';
$salesRangeSub = '';
$salesPeriodLinks = [];
$salesPrevPeriodLink = '#';
$salesNextPeriodLink = '#';
$salesDisplayRange = '';
$salesSelectedRestaurant = '경주고기';
$salesRestaurantOptions = [];
$salesSummary = [];
$salesProductRows = [];
$salesStatsDailyRows = [];
$salesStatsWeekdayRows = [];
$salesStatsRestaurantRows = [];
$salesStatsRestaurantMonthRows = [];
$salesStatsRestaurantMonthLabels = [];
$menuReportCompareRows = [];
$menuReportCompareMonthLabels = [];
$menuReportCompareYearAgoLabel = '';
$menuReportCategoryRows = [];
$menuReportTasteRows = [];
$menuReportUnitCompareRows = [];
$menuReportTasteTitle = '메뉴 계열 비교';
$menuReportMaxCategorySales = 1.0;
$menuReportMaxTasteSales = 1.0;
$salesStatsMonthCompareRows = [];
$salesStatsYearAgoMonthRow = [];
$salesStatsMaxDailySales = 1.0;
$salesStatsMaxWeekdaySales = 1.0;
$salesStatsMaxRestaurantSales = 1.0;
$salesStatsMaxRestaurantMonthSales = 1.0;
$menuReportMaxCompareSales = 1.0;
$menuReportMaxQuantity = 1.0;
$menuReportMaxSales = 1.0;
$salesStatsMaxTopMenuSales = 1.0;
$salesStatsMaxMonthCompareSales = 1.0;
$salesStatsAverageDailySales = 0.0;
$salesStatsBestDayLabel = '-';
$salesStatsGrowthRate = 0.0;
$salesStatsPreviousNetSales = 0.0;
$salesStatsRestaurantTotalSales = 0.0;
$salesStatsRestaurantTotalQuantity = 0.0;
$salesStatsTopRestaurantName = '-';
$salesStatsTopRestaurantSales = 0.0;
$salesStatsTopMenuName = '-';
$salesReportPages = ['sales-report', 'daily-sales', 'menu-sales', 'menu-report'];
$profitSelectedDate = '';
$profitPeriodMode = 'month';
$profitPeriodStartDate = '';
$profitPeriodEndDate = '';
$profitPeriodLabel = '월간손익';
$profitRangeSub = '';
$profitPeriodLinks = [];
$profitPrevPeriodLink = '#';
$profitNextPeriodLink = '#';
$profitDisplayRange = '';
$profitRestaurant = 'all';
$profitRestaurantOptions = [];
$profitRows = [];
$profitSummary = [];
$foodCostSelectedDate = '';
$foodCostPeriodMode = 'month';
$foodCostPeriodStartDate = '';
$foodCostPeriodEndDate = '';
$foodCostPeriodLabel = '월간원가율';
$foodCostRangeSub = '';
$foodCostPeriodLinks = [];
$foodCostPrevPeriodLink = '#';
$foodCostNextPeriodLink = '#';
$foodCostDisplayRange = '';
$foodCostRestaurant = 'all';
$foodCostRestaurantOptions = [];
$foodCostRows = [];
$foodCostSummary = [];
$foodCostProductRowsByRestaurant = [];
$foodCostReportProductRows = [];
$foodCostReportCompareRows = [];
$foodCostReportMonthLabels = [];
$foodCostReportYearAgoLabel = '';
$foodCostReportCategoryRows = [];
$foodCostReportMaxRate = 1.0;
$foodCostReportMaxCategoryRate = 1.0;
$laborCostSelectedDate = '';
$laborCostPeriodMode = 'month';
$laborCostPeriodStartDate = '';
$laborCostPeriodEndDate = '';
$laborCostPeriodLabel = '월간인건비율';
$laborCostRangeSub = '';
$laborCostPeriodLinks = [];
$laborCostPrevPeriodLink = '#';
$laborCostNextPeriodLink = '#';
$laborCostDisplayRange = '';
$laborCostRestaurant = 'all';
$laborCostRestaurantOptions = [];
$laborCostRows = [];
$laborCostSummary = [];
$laborCostDetailRowsByRestaurant = [];
$expenseRatioSelectedDate = '';
$expenseRatioPeriodMode = 'month';
$expenseRatioPeriodStartDate = '';
$expenseRatioPeriodEndDate = '';
$expenseRatioPeriodLabel = '월간경비율';
$expenseRatioRangeSub = '';
$expenseRatioPeriodLinks = [];
$expenseRatioPrevPeriodLink = '#';
$expenseRatioNextPeriodLink = '#';
$expenseRatioDisplayRange = '';
$expenseRatioRestaurant = 'all';
$expenseRatioRestaurantOptions = [];
$expenseRatioRows = [];
$expenseRatioSummary = [];
$expenseRatioDetailRowsByRestaurant = [];
$expenseRatioAccountRows = [];
$expenseRatioTypeRows = [];
$expenseRatioMaxAccountAmount = 1.0;
$integratedStatsSelectedDate = '';
$integratedStatsPeriodMode = 'month';
$integratedStatsPeriodStartDate = '';
$integratedStatsPeriodEndDate = '';
$integratedStatsPeriodLabel = '월간통합통계';
$integratedStatsRangeSub = '';
$integratedStatsPeriodLinks = [];
$integratedStatsPrevPeriodLink = '#';
$integratedStatsNextPeriodLink = '#';
$integratedStatsDisplayRange = '';
$integratedStatsRestaurant = 'all';
$integratedStatsRestaurantOptions = [];
$integratedStatsRows = [];
$integratedStatsSummary = [];
$integratedStatsDailyRows = [];
$integratedStatsCategoryRows = [];
$integratedStatsTopRows = [];
$integratedStatsMaxDailyTotal = 1.0;
$integratedStatsMaxRowTotal = 1.0;
$integratedStatsMaxCategoryTotal = 1.0;
$selectedHrImportId = 0;
$hrFilterMode = 'month';
$hrFilterStartDate = '';
$hrFilterEndDate = '';
$hrFilterRestaurant = 'all';
$hrRestaurantOptions = [];
$hrPeriodLinks = [];
$hrScheduleCalendarWeeks = [];
$hrScheduleCalendarWeekdays = ['일', '월', '화', '수', '목', '금', '토'];
$attendanceGridDays = [];
$attendanceEmployeeRows = [];
$attendanceAlerts = [];
$attendanceLiveCards = [];
$scheduleLiveCards = [];
$attendanceSummaryRows = [];
$payrollSortKey = 'employee';
$payrollSortDir = 'asc';
$payrollSortLinks = [];
$hrAllowanceEnabled = false;
$attendancePrevLink = '#';
$attendanceNextLink = '#';
$attendanceRangeTitle = '';
$attendanceRangeSub = '';
$hrPrevLink = '#';
$hrNextLink = '#';
$hrRangeTitle = '';
$hrRangeSub = '';
$hrPageTableTitles = [
    'attendance' => '출퇴근 기록',
    'schedule' => '근무표 집계',
    'payroll' => '급여 산정',
];
$excelImportTypeLabels = excelImportTypeLabels();
$excelEmployeeImportRows = [];
$excelFileImportRows = [];
$excelFileImportRowsByType = [
    'sales' => [],
    'expense' => [],
];
$excelImportPreview = null;
$expenseRows = [];
$expenseAccountRows = [];
$expenseAccountOptions = [];
$expenseSummary = [];
$expensePageType = 'general';
$expenseView = 'include';
$expenseIsIgnoredView = false;
$expenseDataAction = 'include';
$expenseCategoryLinks = [];
$expenseViewLabel = '일반경비';
$expensePeriod = 'week';
$expenseSelectedDate = date('Y-m-d');
$expenseStartDate = '';
$expenseEndDate = '';
$expenseRestaurant = 'all';
$expenseRestaurantOptions = [];
$expensePeriodLinks = [];
$expensePrevPeriodLink = '#';
$expenseNextPeriodLink = '#';
$expenseDisplayRange = '';
$editExpenseAccount = null;
$editExpenseEntry = null;
$cashbookRows = [];
$cashbookAccountOptions = [];
$cashbookSummary = [];
$cashbookSelectedDate = date('Y-m-d');
$cashbookStartDate = date('Y-m-01');
$cashbookEndDate = date('Y-m-t');
$cashbookPeriod = 'month';
$cashbookRestaurant = 'all';
$cashbookAccountFilter = 'all';
$cashbookAccountFilterOptions = [];
$cashbookSelectedAccountLabel = '전체 계정';
$cashbookRestaurantOptions = [];
$cashbookPeriodLinks = [];
$cashbookPrevPeriodLink = '#';
$cashbookNextPeriodLink = '#';
$cashbookDisplayRange = '';
$editCashbookEntry = null;
$editCashbookExpenseEntry = null;
$costHistoryType = 'product';
$productHistoryOptions = [];
$employeeHistoryOptions = [];
$productCostHistoryRows = [];
$employeePayHistoryRows = [];
$signupRequestRows = [];
$editUser = null;
$editRole = null;
$editRestaurant = null;
$editRestaurantSetting = null;
$editPurchaseRequest = null;
$editPurchaseVendor = null;
$editPurchaseCategory = null;
$editPurchaseLedgerEntry = null;
$editProduct = null;
$editEmployee = null;
$editProductCostHistory = null;
$editEmployeePayHistory = null;
$editMenuGroup = null;
$editMenu = null;
$editCodeGroup = null;
$editCode = null;
$reviewSignupRequest = null;
$permissionRoleId = 0;
$purchaseRequestStatusLabels = purchaseRequestStatusLabels();
$purchaseRequestPriorityLabels = purchaseRequestPriorityLabels();
$productActiveLabels = productActiveLabels();
$employeeStatusLabels = employeeStatusLabels();
$employeeTypeLabels = employeeTypeLabels();
$employeeSalaryTypeLabels = employeeSalaryTypeLabels();
$hrSettingGroupLabels = hrSettingGroupLabels();
$purchaseCategoryLabels = [];
$purchaseUnitLabels = [];
$needsPurchaseCodes = $pageKey === 'orders';
if ($needsPurchaseCodes && $appDb instanceof mysqli) {
    $purchaseRequestStatusLabels = commonCodeOptions($appDb, 'purchase_status') ?: $purchaseRequestStatusLabels;
    $purchaseRequestPriorityLabels = commonCodeOptions($appDb, 'purchase_priority') ?: $purchaseRequestPriorityLabels;
    $purchaseCategoryLabels = commonCodeOptions($appDb, 'purchase_category');
    $purchaseUnitLabels = commonCodeOptions($appDb, 'unit');
}
if ($pageKey === 'dashboard' && $appDb instanceof mysqli) {
    profitEnsureTables($appDb);

    $dashboardLatestSalesDate = salesLatestDate($appDb);
    $dashboardBasisDate = $dashboardLatestSalesDate ?: date('Y-m-d');
    $dashboardRange = salesPeriodRange('month', $dashboardBasisDate);
    $dashboardStartDate = (string) $dashboardRange['start_date'];
    $dashboardEndDate = $dashboardLatestSalesDate ?: (string) $dashboardRange['end_date'];
    $dashboardDisplayRange = str_replace('-', '.', $dashboardStartDate) . ' ~ ' . str_replace('-', '.', $dashboardEndDate);

    $dashboardRows = profitEstimateRows($appDb, $dashboardStartDate, $dashboardEndDate, 'all');
    $dashboardSummary = profitEstimateSummary($dashboardRows);
    $dashboardSalesAmount = (float) ($dashboardSummary['sales_amount'] ?? 0);
    $dashboardProfitAmount = (float) ($dashboardSummary['profit_amount'] ?? 0);
    $dashboardProfitRate = (float) ($dashboardSummary['profit_rate'] ?? 0);
    $dashboardFoodCostRate = (float) ($dashboardSummary['food_cost_rate'] ?? 0);
    $dashboardLaborCostAmount = (float) ($dashboardSummary['labor_cost_amount'] ?? 0);
    $dashboardLaborCostRate = (float) ($dashboardSummary['labor_cost_rate'] ?? 0);
    $dashboardExpenseAmount = (float) ($dashboardSummary['expense_amount'] ?? 0);
    $dashboardExpenseRate = (float) ($dashboardSummary['expense_rate'] ?? 0);

    foreach ($dashboardRows as $dashboardMetricRow) {
        $dashboardMaxSales = max($dashboardMaxSales, (float) ($dashboardMetricRow['sales_amount'] ?? 0));
        $dashboardMaxLaborCost = max($dashboardMaxLaborCost, (float) ($dashboardMetricRow['labor_cost_amount'] ?? 0));
        $dashboardMaxProfitAbs = max($dashboardMaxProfitAbs, abs((float) ($dashboardMetricRow['profit_amount'] ?? 0)));
    }

    $metricCards = [
        [
            'label' => '월 매출',
            'value' => number_format($dashboardSalesAmount) . '원',
            'note' => $dashboardDisplayRange,
        ],
        [
            'label' => '추산 순익',
            'value' => number_format($dashboardProfitAmount) . '원',
            'note' => '순익률 ' . rtrim(rtrim(number_format($dashboardProfitRate, 1), '0'), '.') . '%',
        ],
        [
            'label' => '원가율',
            'value' => rtrim(rtrim(number_format($dashboardFoodCostRate, 1), '0'), '.') . '%',
            'note' => '원가 적용 매출 기준',
        ],
        [
            'label' => '인건비/경비',
            'value' => rtrim(rtrim(number_format($dashboardLaborCostRate + $dashboardExpenseRate, 1), '0'), '.') . '%',
            'note' => '인건비 ' . rtrim(rtrim(number_format($dashboardLaborCostRate, 1), '0'), '.') . '% · 경비 ' . rtrim(rtrim(number_format($dashboardExpenseRate, 1), '0'), '.') . '%',
        ],
    ];

    $metricCards = [
        [
            'label' => '전체 매출',
            'value' => number_format($dashboardSalesAmount) . '원',
            'note' => $dashboardDisplayRange,
        ],
        [
            'label' => '추산 영업이익',
            'value' => number_format($dashboardProfitAmount) . '원',
            'note' => '영업이익률 ' . rtrim(rtrim(number_format($dashboardProfitRate, 1), '0'), '.') . '%',
        ],
        [
            'label' => '식자재율',
            'value' => rtrim(rtrim(number_format($dashboardFoodCostRate, 1), '0'), '.') . '%',
            'note' => '식자재 적용 매출 기준',
        ],
        [
            'label' => '인건비',
            'value' => number_format($dashboardLaborCostAmount) . '원',
            'note' => '매출 대비 ' . rtrim(rtrim(number_format($dashboardLaborCostRate, 1), '0'), '.') . '%',
        ],
        [
            'label' => '경비',
            'value' => number_format($dashboardExpenseAmount) . '원',
            'note' => '매출 대비 ' . rtrim(rtrim(number_format($dashboardExpenseRate, 1), '0'), '.') . '%',
        ],
    ];

    $recentImportResult = $appDb->query(
        "SELECT restaurant_name, sales_date, original_filename, row_count, net_sales, imported_at
         FROM app_sales_import_batches
         ORDER BY imported_at DESC, sales_date DESC, id DESC
         LIMIT 5"
    );
    if ($recentImportResult) {
        while ($row = $recentImportResult->fetch_assoc()) {
            $dashboardRecentImports[] = $row;
        }
        $recentImportResult->free();
    }
}

$signupRequestStatusLabels = [
    'pending' => '대기',
    'approved' => '승인',
    'rejected' => '반려',
];
$restaurantRows = ($pageKey === 'users' && $appDb instanceof mysqli) ? restaurantOptions($appDb) : [];
$restaurantStatusLabels = restaurantStatusLabels();
$restaurantPaymentLabels = restaurantPaymentLabels();
$restaurantSettingOptionLabels = restaurantSettingOptionLabels();

if ($pageKey === 'restaurants' && $appDb instanceof mysqli) {
    ensureRestaurantTables($appDb);

    $restaurantResult = $appDb->query(
        "SELECT
            r.*,
            COUNT(u.id) AS user_count
         FROM app_restaurants r
         LEFT JOIN app_users u ON u.restaurant_id = r.id
         GROUP BY r.id, r.code, r.name, r.business_no, r.owner_name, r.phone, r.address, r.memo, r.status, r.sort_order, r.created_at, r.updated_at
         ORDER BY r.sort_order, r.id"
    );
    if ($restaurantResult) {
        while ($row = $restaurantResult->fetch_assoc()) {
            $restaurantListRows[] = $row;
        }
        $restaurantResult->free();
    }

    $editRestaurantId = max(0, (int) ($_GET['edit_restaurant'] ?? 0));
    if ($editRestaurantId > 0) {
        $stmt = $appDb->prepare(
            'SELECT id, code, name, business_no, owner_name, phone, address, memo, status, sort_order
             FROM app_restaurants
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->bind_param('i', $editRestaurantId);
        $stmt->execute();
        $editRestaurant = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    $restaurantCounts = [
        'active' => 0,
        'paused' => 0,
        'closed' => 0,
        'users' => 0,
    ];
    foreach ($restaurantListRows as $restaurantRow) {
        $status = (string) $restaurantRow['status'];
        if (isset($restaurantCounts[$status])) {
            $restaurantCounts[$status]++;
        }
        $restaurantCounts['users'] += (int) $restaurantRow['user_count'];
    }

    $metricCards = [
        [
            'label' => '등록 식당',
            'value' => number_format(count($restaurantListRows)) . '개',
            'note' => '전체 사업장',
        ],
        [
            'label' => '운영중',
            'value' => number_format($restaurantCounts['active']) . '개',
            'note' => '사용 가능한 식당',
        ],
        [
            'label' => '휴점/폐점',
            'value' => number_format($restaurantCounts['paused'] + $restaurantCounts['closed']) . '개',
            'note' => '비운영 상태',
        ],
        [
            'label' => '근무자',
            'value' => number_format($restaurantCounts['users']) . '명',
            'note' => '식당 배정 회원',
        ],
    ];
}

if ($pageKey === 'restaurant-settings' && $appDb instanceof mysqli) {
    ensureRestaurantTables($appDb);
    seedRestaurantSettings($appDb);

    $settingResult = $appDb->query(
        "SELECT
            r.id AS restaurant_id,
            r.code AS restaurant_code,
            r.name AS restaurant_name,
            r.status AS restaurant_status,
            COALESCE(s.open_time, '10:00:00') AS open_time,
            COALESCE(s.close_time, '22:00:00') AS close_time,
            COALESCE(s.close_deadline_time, '23:00:00') AS close_deadline_time,
            COALESCE(s.tax_rate, 10.00) AS tax_rate,
            COALESCE(s.service_rate, 0.00) AS service_rate,
            COALESCE(s.cash_enabled, 1) AS cash_enabled,
            COALESCE(s.card_enabled, 1) AS card_enabled,
            COALESCE(s.transfer_enabled, 1) AS transfer_enabled,
            COALESCE(s.easy_pay_enabled, 1) AS easy_pay_enabled,
            COALESCE(s.delivery_enabled, 0) AS delivery_enabled,
            COALESCE(s.takeout_enabled, 1) AS takeout_enabled,
            COALESCE(s.auto_close_enabled, 0) AS auto_close_enabled,
            COALESCE(s.stock_deduct_enabled, 1) AS stock_deduct_enabled,
            COALESCE(s.memo, '') AS memo,
            s.updated_at
         FROM app_restaurants r
         LEFT JOIN app_restaurant_settings s ON s.restaurant_id = r.id
         ORDER BY r.sort_order, r.id"
    );
    if ($settingResult) {
        while ($row = $settingResult->fetch_assoc()) {
            $restaurantSettingRows[] = $row;
        }
        $settingResult->free();
    }

    $editRestaurantId = max(0, (int) ($_GET['restaurant_id'] ?? 0));
    if ($editRestaurantId < 1 && $restaurantSettingRows) {
        $editRestaurantId = (int) $restaurantSettingRows[0]['restaurant_id'];
    }
    foreach ($restaurantSettingRows as $settingRow) {
        if ((int) $settingRow['restaurant_id'] === $editRestaurantId) {
            $editRestaurantSetting = $settingRow;
            break;
        }
    }

    $activeSettingCount = 0;
    $paymentReadyCount = 0;
    $autoCloseCount = 0;
    $taxRateTotal = 0.0;
    foreach ($restaurantSettingRows as $settingRow) {
        if ((string) $settingRow['restaurant_status'] === 'active') {
            $activeSettingCount++;
        }
        $taxRateTotal += (float) $settingRow['tax_rate'];
        $hasPayment = false;
        foreach (array_keys($restaurantPaymentLabels) as $paymentKey) {
            if ((int) $settingRow[$paymentKey] === 1) {
                $hasPayment = true;
                break;
            }
        }
        if ($hasPayment) {
            $paymentReadyCount++;
        }
        if ((int) $settingRow['auto_close_enabled'] === 1) {
            $autoCloseCount++;
        }
    }
    $averageTaxRate = $restaurantSettingRows ? $taxRateTotal / count($restaurantSettingRows) : 0;

    $metricCards = [
        [
            'label' => '운영 설정',
            'value' => number_format($activeSettingCount) . '개',
            'note' => '운영중 식당',
        ],
        [
            'label' => '결제수단',
            'value' => number_format($paymentReadyCount) . '개',
            'note' => '결제 가능 식당',
        ],
        [
            'label' => '세금 기준',
            'value' => rtrim(rtrim(number_format($averageTaxRate, 2), '0'), '.') . '%',
            'note' => '평균 부가세율',
        ],
        [
            'label' => '마감 기준',
            'value' => number_format($autoCloseCount) . '개',
            'note' => '자동마감 사용',
        ],
    ];
}

if ($pageKey === 'employees' && $appDb instanceof mysqli) {
    ensureEmployeeTables($appDb);

    $presetResult = $appDb->query(
        "SELECT id, preset_name, employment_type, salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary,
                effective_date, allowance_name, allowance_amount, memo
         FROM app_hr_pay_presets
         WHERE is_active = 1
         ORDER BY sort_order, preset_name, id"
    );
    if ($presetResult) {
        while ($row = $presetResult->fetch_assoc()) {
            $employeePayPresetRows[] = $row;
        }
        $presetResult->free();
    }

    $selectedEmployeeStore = (string) ($_GET['employee_store'] ?? 'all');
    $storeResult = $appDb->query(
        "SELECT restaurant_name, COUNT(id) AS employee_count
         FROM app_employees
         GROUP BY restaurant_name
         ORDER BY restaurant_name"
    );
    if ($storeResult) {
        while ($row = $storeResult->fetch_assoc()) {
            $storeKey = (string) ($row['restaurant_name'] ?: '미지정');
            $employeeStoreOptions[$storeKey] = [
                'label' => $storeKey,
                'count' => (int) $row['employee_count'],
            ];
        }
        $storeResult->free();
    }
    if ($selectedEmployeeStore !== 'all' && !isset($employeeStoreOptions[$selectedEmployeeStore])) {
        $selectedEmployeeStore = 'all';
    }

    $userResult = $appDb->query(
        "SELECT u.id, u.username, u.name, COALESCE(r.name, '') AS role_name
         FROM app_users u
         LEFT JOIN app_roles r ON r.id = u.role_id
         ORDER BY u.name, u.username"
    );
    if ($userResult) {
        while ($row = $userResult->fetch_assoc()) {
            $employeeLinkedUserOptions[] = $row;
        }
        $userResult->free();
    }

    $editEmployeeId = max(0, (int) ($_GET['edit_employee'] ?? 0));
    if ($editEmployeeId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_employees WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editEmployeeId);
        $stmt->execute();
        $editEmployee = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    if ($selectedEmployeeStore === 'all') {
        $employeeResult = $appDb->query(
            "SELECT e.*, u.username AS linked_username
             FROM app_employees e
             LEFT JOIN app_users u ON u.id = e.linked_user_id
             ORDER BY e.restaurant_name, e.name, e.employee_code, e.id
             LIMIT 500"
        );
    } else {
        $employeeStmt = $appDb->prepare(
            "SELECT e.*, u.username AS linked_username
             FROM app_employees e
             LEFT JOIN app_users u ON u.id = e.linked_user_id
             WHERE e.restaurant_name = ?
             ORDER BY e.name, e.employee_code, e.id
             LIMIT 500"
        );
        $employeeStmt->bind_param('s', $selectedEmployeeStore);
        $employeeStmt->execute();
        $employeeResult = $employeeStmt->get_result();
    }
    if ($employeeResult) {
        while ($row = $employeeResult->fetch_assoc()) {
            $employeeRows[] = $row;
        }
        $employeeResult->free();
    }
    if (isset($employeeStmt) && $employeeStmt instanceof mysqli_stmt) {
        $employeeStmt->close();
    }

    ensureCostHistoryTables($appDb);
    $employeeHistoryResult = null;
    if ($selectedEmployeeStore === 'all') {
        $employeeHistoryResult = $appDb->query(
            "SELECT *
             FROM app_employee_pay_history
             ORDER BY effective_date DESC, id DESC
             LIMIT 120"
        );
    } else {
        $employeeHistoryStmt = $appDb->prepare(
            "SELECT *
             FROM app_employee_pay_history
             WHERE restaurant_name = ?
             ORDER BY effective_date DESC, id DESC
             LIMIT 120"
        );
        if ($employeeHistoryStmt) {
            $employeeHistoryStmt->bind_param('s', $selectedEmployeeStore);
            $employeeHistoryStmt->execute();
            $employeeHistoryResult = $employeeHistoryStmt->get_result();
        }
    }
    if ($employeeHistoryResult) {
        while ($row = $employeeHistoryResult->fetch_assoc()) {
            $employeePayHistoryRows[] = $row;
        }
        $employeeHistoryResult->free();
    }
    if (isset($employeeHistoryStmt) && $employeeHistoryStmt instanceof mysqli_stmt) {
        $employeeHistoryStmt->close();
    }

    $employeeCounts = [
        'total' => 0,
        'active' => 0,
        'linked' => 0,
        'hourly' => 0,
    ];
    if ($selectedEmployeeStore === 'all') {
        $countResult = $appDb->query(
            "SELECT
                COUNT(*) AS total_count,
                SUM(status = 'active') AS active_count,
                SUM(linked_user_id IS NOT NULL AND linked_user_id > 0) AS linked_count,
                SUM(hourly_wage > 0) AS hourly_count
             FROM app_employees"
        );
        if ($countResult) {
            $countRow = $countResult->fetch_assoc() ?: [];
            $employeeCounts['total'] = (int) ($countRow['total_count'] ?? 0);
            $employeeCounts['active'] = (int) ($countRow['active_count'] ?? 0);
            $employeeCounts['linked'] = (int) ($countRow['linked_count'] ?? 0);
            $employeeCounts['hourly'] = (int) ($countRow['hourly_count'] ?? 0);
            $countResult->free();
        }
    } else {
        $countStmt = $appDb->prepare(
            "SELECT
                COUNT(*) AS total_count,
                SUM(status = 'active') AS active_count,
                SUM(linked_user_id IS NOT NULL AND linked_user_id > 0) AS linked_count,
                SUM(hourly_wage > 0) AS hourly_count
             FROM app_employees
             WHERE restaurant_name = ?"
        );
        if ($countStmt) {
            $countStmt->bind_param('s', $selectedEmployeeStore);
            $countStmt->execute();
            $countRow = $countStmt->get_result()->fetch_assoc() ?: [];
            $employeeCounts['total'] = (int) ($countRow['total_count'] ?? 0);
            $employeeCounts['active'] = (int) ($countRow['active_count'] ?? 0);
            $employeeCounts['linked'] = (int) ($countRow['linked_count'] ?? 0);
            $employeeCounts['hourly'] = (int) ($countRow['hourly_count'] ?? 0);
            $countStmt->close();
        }
    }

    $metricCards = [
        [
            'label' => '등록 직원',
            'value' => number_format($employeeCounts['total']) . '명',
            'note' => $selectedEmployeeStore === 'all' ? '현재 목록 기준' : $selectedEmployeeStore,
        ],
        [
            'label' => '재직',
            'value' => number_format($employeeCounts['active']) . '명',
            'note' => '근태/급여 집계 대상',
        ],
        [
            'label' => '회원연계',
            'value' => number_format($employeeCounts['linked']) . '명',
            'note' => '로그인 계정 연결',
        ],
        [
            'label' => '시급등록',
            'value' => number_format($employeeCounts['hourly']) . '명',
            'note' => '급여 산정 기준',
        ],
    ];
}

if ($pageKey === 'excel-imports' && $appDb instanceof mysqli) {
    $salesRestaurantOptions = salesRestaurantOptions($appDb);
}

if (in_array($pageKey, $salesReportPages, true) && $appDb instanceof mysqli) {
    ensureSalesTables($appDb);
    $latestSalesDate = salesLatestDate($appDb);
    $requestedSalesDate = trim((string) ($_GET['sales_date'] ?? ''));
    $salesSelectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedSalesDate)
        ? $requestedSalesDate
        : ($latestSalesDate ?: '2026-06-01');
    $requestedSalesPeriod = trim((string) ($_GET['sales_period'] ?? 'month'));
    $salesRange = salesPeriodRange($requestedSalesPeriod, $salesSelectedDate);
    $salesPeriodMode = (string) $salesRange['mode'];
    $salesSelectedDate = (string) $salesRange['basis_date'];
    $salesPeriodStartDate = (string) $salesRange['start_date'];
    $salesPeriodEndDate = (string) $salesRange['end_date'];
    $salesPeriodLabel = (string) $salesRange['label'];
    $requestedSalesStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedSalesEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedSalesStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedSalesEndDate)
        && $requestedSalesStartDate <= $requestedSalesEndDate
    ) {
        $salesPeriodStartDate = $requestedSalesStartDate;
        $salesPeriodEndDate = $requestedSalesEndDate;
        $salesSelectedDate = $requestedSalesStartDate;
    }
    $salesRestaurantOptions = salesRestaurantOptions($appDb);
    if (!in_array('경주고기', $salesRestaurantOptions, true)) {
        array_unshift($salesRestaurantOptions, '경주고기');
    }
    $salesRestaurantOptions = array_values(array_unique(array_filter($salesRestaurantOptions)));
    $requestedSalesRestaurant = trim((string) ($_GET['sales_restaurant'] ?? 'all'));
    $salesSelectedRestaurant = $requestedSalesRestaurant === 'all' || in_array($requestedSalesRestaurant, $salesRestaurantOptions, true)
        ? $requestedSalesRestaurant
        : 'all';
    foreach (['day', 'week', 'month', 'year'] as $periodMode) {
        $salesPeriodLinks[$periodMode] = '/?' . http_build_query([
            'page' => $pageKey,
            'sales_period' => $periodMode,
            'sales_date' => $salesSelectedDate,
            'sales_restaurant' => $salesSelectedRestaurant,
        ]);
    }
    $salesShiftUnit = $salesPeriodMode === 'year' ? 'year' : ($salesPeriodMode === 'month' ? 'month' : ($salesPeriodMode === 'day' ? 'day' : 'days'));
    $salesShiftAmount = $salesPeriodMode === 'week' ? 7 : 1;
    $salesPrevBasisDate = (new DateTimeImmutable($salesPeriodStartDate))
        ->modify('-' . $salesShiftAmount . ' ' . $salesShiftUnit)
        ->format('Y-m-d');
    $salesNextBasisDate = (new DateTimeImmutable($salesPeriodStartDate))
        ->modify('+' . $salesShiftAmount . ' ' . $salesShiftUnit)
        ->format('Y-m-d');
    $salesPrevPeriodLink = '/?' . http_build_query([
        'page' => $pageKey,
        'sales_period' => $salesPeriodMode,
        'sales_date' => $salesPrevBasisDate,
        'sales_restaurant' => $salesSelectedRestaurant,
    ]);
    $salesNextPeriodLink = '/?' . http_build_query([
        'page' => $pageKey,
        'sales_period' => $salesPeriodMode,
        'sales_date' => $salesNextBasisDate,
        'sales_restaurant' => $salesSelectedRestaurant,
    ]);
    $salesSummary = salesSummaryForRange($appDb, $salesPeriodStartDate, $salesPeriodEndDate, $salesSelectedRestaurant);
    $salesProductRows = salesProductRowsForRange($appDb, $salesPeriodStartDate, $salesPeriodEndDate, $salesSelectedRestaurant);
    $grossSales = (float) ($salesSummary['gross_sales'] ?? 0);
    $discountAmount = (float) ($salesSummary['discount_amount'] ?? 0);
    $netSales = (float) ($salesSummary['net_sales'] ?? max(0, $grossSales - $discountAmount));
    $totalQuantity = (float) ($salesSummary['total_quantity'] ?? 0);
    $salesRowCount = count($salesProductRows);
    $avgPrice = $totalQuantity > 0 ? round($netSales / $totalQuantity) : 0;
    if ($pageKey === 'menu-report') {
        $menuReportCategoryRowsByName = [];
        $menuReportTasteRowsByName = [];
        $menuReportFamilySalesByName = [];
        $menuReportUnitRowsByName = [
            '고기 메뉴' => ['label' => '고기 메뉴 평균 단가', 'net_sales' => 0.0, 'sales_quantity' => 0.0, 'menu_count' => 0],
            '치킨 메뉴' => ['label' => '치킨 메뉴 평균 단가', 'net_sales' => 0.0, 'sales_quantity' => 0.0, 'menu_count' => 0],
            '식사 메뉴' => ['label' => '식사 메뉴 평균 단가', 'net_sales' => 0.0, 'sales_quantity' => 0.0, 'menu_count' => 0],
            '주류/음료' => ['label' => '주류/음료 평균 단가', 'net_sales' => 0.0, 'sales_quantity' => 0.0, 'menu_count' => 0],
            '사이드/기타' => ['label' => '사이드/기타 평균 단가', 'net_sales' => 0.0, 'sales_quantity' => 0.0, 'menu_count' => 0],
        ];
        $menuReportMenuFamilyClassifier = static function (string $name, string $category, string $restaurantName): string {
            $target = $category . ' ' . $name;
            if (preg_match('/주류|음료|소주|맥주|콜라|사이다|환타|제로|생맥|병맥|막걸리|하이볼|와인|커피|아메리카노/u', $target)) {
                return '주류/음료';
            }
            if (preg_match('/배달비|이용료|셀프바|봉투|포장|할인|쿠폰|서비스/u', $target)) {
                return '사이드/기타';
            }
            if (preg_match('/멕시카나/u', $restaurantName) || preg_match('/치킨|순살|후라이드|프라이드|후라|닭|윙|봉|콤보|텐더|통닭|강정/u', $target)) {
                return '치킨 메뉴';
            }
            if (preg_match('/밥|국|찌개|탕|전골|냉면|라면|국수|면|덮밥|볶음밥|비빔|된장|김치|칼국수|우동|파스타|떡볶이|죽/u', $target)) {
                return '식사 메뉴';
            }
            if (preg_match('/고기|한돈|대패|한우|소고기|쇠고기|돼지|삼겹|오겹|목살|항정|가브리|갈매기|갈비|등심|안심|살치|육회|불고기|우삼겹|차돌|곱창|막창|대창|수육|제육|오리|훈제|껍데기/u', $target)) {
                return '고기 메뉴';
            }
            return '사이드/기타';
        };
        $menuReportTasteClassifier = static function (string $name, string $category, string $restaurantName, string $menuFamily) use ($menuReportMenuFamilyClassifier): ?string {
            $target = $category . ' ' . $name;
            if ($menuFamily === '주류/음료' || $menuFamily === '사이드/기타' || preg_match('/사이드|소스|추가|포장|배달|봉투|이용료|셀프바|할인|쿠폰|서비스/u', $target)) {
                return null;
            }
            if ($menuFamily === '치킨 메뉴') {
                if (preg_match('/반반/u', $target)) {
                    return '반반 계열';
                }
                if (preg_match('/후라이드|프라이드|후라/u', $target)) {
                    return '후라이드 계열';
                }
                if (preg_match('/양념|간장|갈릭|마늘|매운|핫|청양|고추|깐풍|스파이시/u', $target)) {
                    return '양념·간장 계열';
                }
                if (preg_match('/순살/u', $target)) {
                    return '순살 계열';
                }
                return '기타 치킨 메뉴';
            }
            if ($menuFamily === '고기 메뉴') {
                if (preg_match('/모듬|모둠|세트|한판|반판/u', $target)) {
                    return '세트·모둠';
                }
                if (preg_match('/한우|소고기|쇠고기|등심|안심|살치|갈비살|육회|차돌|우삼겹/u', $target)) {
                    return '한우·소고기';
                }
                if (preg_match('/삼겹|오겹|목살|항정|가브리|갈매기|돼지/u', $target)) {
                    return '돼지고기 구이';
                }
                if (preg_match('/갈비|양념|불고기|제육/u', $target)) {
                    return '양념·갈비';
                }
                if (preg_match('/오리|훈제/u', $target)) {
                    return '오리 메뉴';
                }
                return '기타 고기 메뉴';
            }
            if ($menuFamily === '식사 메뉴') {
                if (preg_match('/찌개|탕|전골|국/u', $target)) {
                    return '탕·찌개류';
                }
                if (preg_match('/냉면|라면|국수|면|칼국수|우동/u', $target)) {
                    return '면류';
                }
                if (preg_match('/밥|덮밥|볶음밥|비빔/u', $target)) {
                    return '밥류';
                }
                return '기타 식사 메뉴';
            }
            $detectedFamily = $menuReportMenuFamilyClassifier($name, $category, $restaurantName);
            return $detectedFamily === '사이드/기타' ? '기타 메뉴' : $detectedFamily;
        };
        foreach ($salesProductRows as $salesStatsTopMenuRow) {
            $salesStatsMaxTopMenuSales = max($salesStatsMaxTopMenuSales, (float) ($salesStatsTopMenuRow['net_sales'] ?? 0));
            $menuReportMaxQuantity = max($menuReportMaxQuantity, (float) ($salesStatsTopMenuRow['sales_quantity'] ?? 0));
            $menuReportMaxSales = max($menuReportMaxSales, (float) ($salesStatsTopMenuRow['net_sales'] ?? 0));
            $menuDisplayNameForAnalysis = (string) (($salesStatsTopMenuRow['linked_product_name'] ?? '') !== '' ? $salesStatsTopMenuRow['linked_product_name'] : ($salesStatsTopMenuRow['product_name'] ?? '-'));
            $menuCategoryName = (string) (($salesStatsTopMenuRow['linked_sub_category'] ?? '') ?: ($salesStatsTopMenuRow['sub_category'] ?? ($salesStatsTopMenuRow['middle_category'] ?? '기타')));
            $menuCategoryName = $menuCategoryName !== '' ? $menuCategoryName : '기타';
            $menuRestaurantName = (string) (($salesStatsTopMenuRow['restaurant_name'] ?? '') ?: $salesSelectedRestaurant);
            $menuAnalysisSales = (float) ($salesStatsTopMenuRow['net_sales'] ?? 0);
            $menuAnalysisQuantity = (float) ($salesStatsTopMenuRow['sales_quantity'] ?? 0);
            $menuUnitGroup = $menuReportMenuFamilyClassifier($menuDisplayNameForAnalysis, $menuCategoryName, $menuRestaurantName);
            if (!isset($menuReportFamilySalesByName[$menuUnitGroup])) {
                $menuReportFamilySalesByName[$menuUnitGroup] = 0.0;
            }
            $menuReportFamilySalesByName[$menuUnitGroup] += $menuAnalysisSales;
            if (!isset($menuReportCategoryRowsByName[$menuCategoryName])) {
                $menuReportCategoryRowsByName[$menuCategoryName] = [
                    'category_name' => $menuCategoryName,
                    'net_sales' => 0.0,
                    'sales_quantity' => 0.0,
                    'menu_count' => 0,
                    'sales_rate' => 0.0,
                ];
            }
            $menuReportCategoryRowsByName[$menuCategoryName]['net_sales'] += $menuAnalysisSales;
            $menuReportCategoryRowsByName[$menuCategoryName]['sales_quantity'] += $menuAnalysisQuantity;
            $menuReportCategoryRowsByName[$menuCategoryName]['menu_count']++;
            $menuTasteName = $menuReportTasteClassifier($menuDisplayNameForAnalysis, $menuCategoryName, $menuRestaurantName, $menuUnitGroup);
            if ($menuTasteName !== null) {
                if (!isset($menuReportTasteRowsByName[$menuTasteName])) {
                    $menuReportTasteRowsByName[$menuTasteName] = [
                        'taste_name' => $menuTasteName,
                        'net_sales' => 0.0,
                        'sales_quantity' => 0.0,
                        'menu_count' => 0,
                        'sales_rate' => 0.0,
                    ];
                }
                $menuReportTasteRowsByName[$menuTasteName]['net_sales'] += $menuAnalysisSales;
                $menuReportTasteRowsByName[$menuTasteName]['sales_quantity'] += $menuAnalysisQuantity;
                $menuReportTasteRowsByName[$menuTasteName]['menu_count']++;
                $menuReportMaxTasteSales = max($menuReportMaxTasteSales, $menuReportTasteRowsByName[$menuTasteName]['net_sales']);
            }
            if (!isset($menuReportUnitRowsByName[$menuUnitGroup])) {
                $menuReportUnitRowsByName[$menuUnitGroup] = ['label' => $menuUnitGroup . ' 평균 단가', 'net_sales' => 0.0, 'sales_quantity' => 0.0, 'menu_count' => 0];
            }
            $menuReportUnitRowsByName[$menuUnitGroup]['net_sales'] += $menuAnalysisSales;
            $menuReportUnitRowsByName[$menuUnitGroup]['sales_quantity'] += $menuAnalysisQuantity;
            $menuReportUnitRowsByName[$menuUnitGroup]['menu_count']++;
        }
        arsort($menuReportFamilySalesByName);
        $menuReportPrimaryFamilyName = '';
        foreach ($menuReportFamilySalesByName as $familyName => $familySales) {
            if ($familyName !== '주류/음료' && (float) $familySales > 0) {
                $menuReportPrimaryFamilyName = (string) $familyName;
                break;
            }
        }
        $menuReportTasteTitle = match ($menuReportPrimaryFamilyName) {
            '치킨 메뉴' => '맛 계열 비교 · 치킨 메뉴',
            '고기 메뉴' => '메뉴 계열 비교 · 고기 메뉴',
            '식사 메뉴' => '메뉴 계열 비교 · 식사 메뉴',
            default => $salesSelectedRestaurant === 'all' ? '메뉴 계열 비교 · 전체 식당' : '메뉴 계열 비교',
        };
        foreach ($menuReportCategoryRowsByName as &$menuCategoryRow) {
            $menuCategorySales = (float) ($menuCategoryRow['net_sales'] ?? 0);
            $menuCategoryRow['sales_rate'] = $netSales > 0 ? ($menuCategorySales / $netSales * 100) : 0.0;
            $menuReportMaxCategorySales = max($menuReportMaxCategorySales, $menuCategorySales);
        }
        unset($menuCategoryRow);
        foreach ($menuReportTasteRowsByName as &$menuTasteRow) {
            $menuTasteSales = (float) ($menuTasteRow['net_sales'] ?? 0);
            $menuTasteRow['sales_rate'] = $netSales > 0 ? ($menuTasteSales / $netSales * 100) : 0.0;
        }
        unset($menuTasteRow);
        $menuReportCategoryRows = array_values($menuReportCategoryRowsByName);
        usort($menuReportCategoryRows, static fn (array $left, array $right): int => (float) ($right['net_sales'] ?? 0) <=> (float) ($left['net_sales'] ?? 0));
        $menuReportTasteRows = array_values($menuReportTasteRowsByName);
        usort($menuReportTasteRows, static fn (array $left, array $right): int => (float) ($right['net_sales'] ?? 0) <=> (float) ($left['net_sales'] ?? 0));
        $menuReportTasteRows = array_slice($menuReportTasteRows, 0, 10);
        foreach ($menuReportUnitRowsByName as $unitGroupName => $unitGroupRow) {
            if ((float) ($unitGroupRow['sales_quantity'] ?? 0) <= 0) {
                continue;
            }
            $unitGroupRow['unit_price'] = round((float) ($unitGroupRow['net_sales'] ?? 0) / max(1.0, (float) ($unitGroupRow['sales_quantity'] ?? 0)));
            $menuReportUnitCompareRows[] = $unitGroupRow;
        }
        usort($menuReportUnitCompareRows, static fn (array $left, array $right): int => (float) ($right['net_sales'] ?? 0) <=> (float) ($left['net_sales'] ?? 0));
        $menuReportProductKey = static function (array $row): string {
            $productId = (int) ($row['product_id'] ?? 0);
            if ($productId > 0) {
                return 'id:' . $productId;
            }
            return 'raw:' . (string) ($row['product_code'] ?? '') . '|' . (string) ($row['product_name'] ?? '');
        };
        $menuReportTopRows = array_slice($salesProductRows, 0, 12);
        $menuReportRowsByKey = [];
        foreach ($menuReportTopRows as $menuIndex => $menuTopRow) {
            $menuKey = $menuReportProductKey($menuTopRow);
            $menuName = (string) (($menuTopRow['linked_product_name'] ?? '') !== '' ? $menuTopRow['linked_product_name'] : ($menuTopRow['product_name'] ?? '-'));
            $menuSubCategory = (string) (($menuTopRow['linked_sub_category'] ?? '') !== '' ? $menuTopRow['linked_sub_category'] : ($menuTopRow['sub_category'] ?? '-'));
            $menuReportRowsByKey[$menuKey] = [
                'rank' => $menuIndex + 1,
                'product_name' => $menuName,
                'sub_category' => $menuSubCategory,
                'current_total' => (float) ($menuTopRow['net_sales'] ?? 0),
                'months' => [0.0, 0.0, 0.0],
                'month_quantities' => [0.0, 0.0, 0.0],
                'year_ago' => 0.0,
                'year_ago_quantity' => 0.0,
                'year_over_year_rate' => null,
            ];
        }
        $menuReportMonthBasis = (new DateTimeImmutable($salesSelectedDate))->modify('first day of this month');
        $menuReportMonthRanges = [];
        for ($monthOffset = -2; $monthOffset <= 0; $monthOffset++) {
            $monthStart = $menuReportMonthBasis->modify(($monthOffset >= 0 ? '+' : '') . $monthOffset . ' months')->modify('first day of this month');
            $monthEnd = $monthStart->modify('last day of this month');
            $menuReportMonthRanges[] = [
                'label' => $monthStart->format('Y.m'),
                'start_date' => $monthStart->format('Y-m-d'),
                'end_date' => $monthEnd->format('Y-m-d'),
            ];
        }
        $menuReportCompareMonthLabels = array_map(
            static fn (array $row): string => (string) ($row['label'] ?? '-'),
            $menuReportMonthRanges
        );
        foreach ($menuReportMonthRanges as $monthIndex => $monthRange) {
            $monthProductRows = salesProductRowsForRange($appDb, (string) $monthRange['start_date'], (string) $monthRange['end_date'], $salesSelectedRestaurant);
            foreach ($monthProductRows as $monthProductRow) {
                $menuKey = $menuReportProductKey($monthProductRow);
                if (!isset($menuReportRowsByKey[$menuKey])) {
                    continue;
                }
                $monthMenuSales = (float) ($monthProductRow['net_sales'] ?? 0);
                $menuReportRowsByKey[$menuKey]['months'][$monthIndex] = $monthMenuSales;
                $menuReportRowsByKey[$menuKey]['month_quantities'][$monthIndex] = (float) ($monthProductRow['sales_quantity'] ?? 0);
                $menuReportMaxCompareSales = max($menuReportMaxCompareSales, $monthMenuSales);
            }
        }
        $menuReportYearAgoStart = $menuReportMonthBasis->modify('-1 year')->modify('first day of this month');
        $menuReportYearAgoEnd = $menuReportYearAgoStart->modify('last day of this month');
        $menuReportCompareYearAgoLabel = $menuReportYearAgoStart->format('Y.m');
        $yearAgoProductRows = salesProductRowsForRange($appDb, $menuReportYearAgoStart->format('Y-m-d'), $menuReportYearAgoEnd->format('Y-m-d'), $salesSelectedRestaurant);
        foreach ($yearAgoProductRows as $yearAgoProductRow) {
            $menuKey = $menuReportProductKey($yearAgoProductRow);
            if (!isset($menuReportRowsByKey[$menuKey])) {
                continue;
            }
            $yearAgoMenuSales = (float) ($yearAgoProductRow['net_sales'] ?? 0);
            $menuReportRowsByKey[$menuKey]['year_ago'] = $yearAgoMenuSales;
            $menuReportRowsByKey[$menuKey]['year_ago_quantity'] = (float) ($yearAgoProductRow['sales_quantity'] ?? 0);
            $menuReportMaxCompareSales = max($menuReportMaxCompareSales, $yearAgoMenuSales);
        }
        foreach ($menuReportRowsByKey as &$menuCompareRow) {
            $currentMonthSales = (float) ($menuCompareRow['months'][2] ?? 0);
            $yearAgoSales = (float) ($menuCompareRow['year_ago'] ?? 0);
            $menuCompareRow['year_over_year_rate'] = $yearAgoSales > 0
                ? (($currentMonthSales - $yearAgoSales) / $yearAgoSales * 100)
                : null;
        }
        unset($menuCompareRow);
        $menuReportCompareRows = array_values($menuReportRowsByKey);
    }
    $salesRangeSub = $salesPeriodLabel . ' · ' . $salesPeriodStartDate . ($salesPeriodStartDate === $salesPeriodEndDate ? '' : ' ~ ' . $salesPeriodEndDate);
    $salesDisplayRange = str_replace('-', '.', $salesPeriodStartDate) . ($salesPeriodStartDate === $salesPeriodEndDate ? '' : ' ~ ' . str_replace('-', '.', $salesPeriodEndDate));
    if ($pageKey === 'sales-report') {
        $salesStatsDailyRows = $salesPeriodMode === 'year'
            ? salesMonthlyRowsForRange($appDb, $salesPeriodStartDate, $salesPeriodEndDate, $salesSelectedRestaurant)
            : salesDailyRowsForRange($appDb, $salesPeriodStartDate, $salesPeriodEndDate, $salesSelectedRestaurant);
        $salesStatsRawDailyRows = salesDailyRowsForRange($appDb, $salesPeriodStartDate, $salesPeriodEndDate, $salesSelectedRestaurant);
        $salesStatsRestaurantRows = salesRestaurantRowsForRange($appDb, $salesPeriodStartDate, $salesPeriodEndDate, 'all');
        $salesStatsMaxDailySales = 1.0;
        $salesStatsMaxWeekdaySales = 1.0;
        $salesStatsMaxRestaurantSales = 1.0;
        $salesStatsMaxRestaurantMonthSales = 1.0;
        $salesStatsMaxMonthCompareSales = 1.0;
        $salesStatsBestDaySales = 0.0;
        $salesStatsWeekdayBuckets = [];
        $salesStatsWeekdayLabels = ['일', '월', '화', '수', '목', '금', '토'];
        foreach ($salesStatsWeekdayLabels as $weekdayIndex => $weekdayLabel) {
            $salesStatsWeekdayBuckets[$weekdayIndex] = [
                'weekday' => $weekdayIndex,
                'label' => $weekdayLabel,
                'net_sales' => 0.0,
                'total_quantity' => 0.0,
                'day_count' => 0,
                'average_sales' => 0.0,
            ];
        }
        foreach ($salesStatsRawDailyRows as $rawDailyRow) {
            try {
                $rawDailyDate = new DateTimeImmutable((string) ($rawDailyRow['sales_date'] ?? $salesPeriodStartDate));
            } catch (Throwable $exception) {
                continue;
            }
            $rawWeekdayIndex = (int) $rawDailyDate->format('w');
            $salesStatsWeekdayBuckets[$rawWeekdayIndex]['net_sales'] += (float) ($rawDailyRow['net_sales'] ?? 0);
            $salesStatsWeekdayBuckets[$rawWeekdayIndex]['total_quantity'] += (float) ($rawDailyRow['total_quantity'] ?? 0);
            $salesStatsWeekdayBuckets[$rawWeekdayIndex]['day_count']++;
        }
        foreach ($salesStatsWeekdayBuckets as $weekdayBucket) {
            if ((int) ($weekdayBucket['day_count'] ?? 0) <= 0) {
                continue;
            }
            $weekdayBucket['average_sales'] = (float) ($weekdayBucket['net_sales'] ?? 0) / max(1, (int) ($weekdayBucket['day_count'] ?? 0));
            $salesStatsMaxWeekdaySales = max($salesStatsMaxWeekdaySales, (float) $weekdayBucket['average_sales']);
            $salesStatsWeekdayRows[] = $weekdayBucket;
        }
        $salesStatsMonthBasis = (new DateTimeImmutable($salesSelectedDate))->modify('first day of this month');
        for ($monthOffset = -2; $monthOffset <= 0; $monthOffset++) {
            $monthStart = $salesStatsMonthBasis->modify(($monthOffset >= 0 ? '+' : '') . $monthOffset . ' months')->modify('first day of this month');
            $monthEnd = $monthStart->modify('last day of this month');
            $monthSummary = salesSummaryForRange($appDb, $monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d'), $salesSelectedRestaurant);
            $monthNetSales = (float) ($monthSummary['net_sales'] ?? 0);
            $salesStatsMaxMonthCompareSales = max($salesStatsMaxMonthCompareSales, $monthNetSales);
            $salesStatsMonthCompareRows[] = [
                'label' => $monthStart->format('Y.m'),
                'start_date' => $monthStart->format('Y-m-d'),
                'end_date' => $monthEnd->format('Y-m-d'),
                'net_sales' => $monthNetSales,
                'total_quantity' => (float) ($monthSummary['total_quantity'] ?? 0),
                'batch_count' => (int) ($monthSummary['batch_count'] ?? 0),
            ];
        }
        $salesStatsYearAgoStart = $salesStatsMonthBasis->modify('-1 year')->modify('first day of this month');
        $salesStatsYearAgoEnd = $salesStatsYearAgoStart->modify('last day of this month');
        $salesStatsYearAgoSummary = salesSummaryForRange($appDb, $salesStatsYearAgoStart->format('Y-m-d'), $salesStatsYearAgoEnd->format('Y-m-d'), $salesSelectedRestaurant);
        $salesStatsYearAgoNetSales = (float) ($salesStatsYearAgoSummary['net_sales'] ?? 0);
        $salesStatsMaxMonthCompareSales = max($salesStatsMaxMonthCompareSales, $salesStatsYearAgoNetSales);
        $salesStatsYearAgoMonthRow = [
            'label' => $salesStatsYearAgoStart->format('Y.m'),
            'start_date' => $salesStatsYearAgoStart->format('Y-m-d'),
            'end_date' => $salesStatsYearAgoEnd->format('Y-m-d'),
            'net_sales' => $salesStatsYearAgoNetSales,
            'total_quantity' => (float) ($salesStatsYearAgoSummary['total_quantity'] ?? 0),
            'batch_count' => (int) ($salesStatsYearAgoSummary['batch_count'] ?? 0),
        ];
        $salesStatsRestaurantMonthRowsByName = [];
        $salesStatsRestaurantMonthLabels = array_map(
            static fn (array $row): string => (string) ($row['label'] ?? '-'),
            $salesStatsMonthCompareRows
        );
        $salesStatsRestaurantMonthCount = count($salesStatsMonthCompareRows);
        foreach ($salesStatsMonthCompareRows as $monthIndex => $monthCompareRow) {
            $restaurantMonthRows = salesRestaurantRowsForRange(
                $appDb,
                (string) ($monthCompareRow['start_date'] ?? $salesPeriodStartDate),
                (string) ($monthCompareRow['end_date'] ?? $salesPeriodEndDate),
                'all'
            );
            foreach ($restaurantMonthRows as $restaurantMonthRow) {
                $restaurantName = (string) ($restaurantMonthRow['restaurant_name'] ?? '-');
                if (!isset($salesStatsRestaurantMonthRowsByName[$restaurantName])) {
                    $salesStatsRestaurantMonthRowsByName[$restaurantName] = [
                        'restaurant_name' => $restaurantName,
                        'months' => array_fill(0, $salesStatsRestaurantMonthCount, 0.0),
                        'month_quantities' => array_fill(0, $salesStatsRestaurantMonthCount, 0.0),
                        'year_ago' => 0.0,
                        'year_ago_quantity' => 0.0,
                        'current' => 0.0,
                        'year_over_year_rate' => null,
                    ];
                }
                $restaurantMonthSales = (float) ($restaurantMonthRow['net_sales'] ?? 0);
                $salesStatsRestaurantMonthRowsByName[$restaurantName]['months'][$monthIndex] = $restaurantMonthSales;
                $salesStatsRestaurantMonthRowsByName[$restaurantName]['month_quantities'][$monthIndex] = (float) ($restaurantMonthRow['total_quantity'] ?? 0);
                $salesStatsMaxRestaurantMonthSales = max($salesStatsMaxRestaurantMonthSales, $restaurantMonthSales);
            }
        }
        $restaurantYearAgoRows = salesRestaurantRowsForRange(
            $appDb,
            $salesStatsYearAgoStart->format('Y-m-d'),
            $salesStatsYearAgoEnd->format('Y-m-d'),
            'all'
        );
        foreach ($restaurantYearAgoRows as $restaurantYearAgoRow) {
            $restaurantName = (string) ($restaurantYearAgoRow['restaurant_name'] ?? '-');
            if (!isset($salesStatsRestaurantMonthRowsByName[$restaurantName])) {
                $salesStatsRestaurantMonthRowsByName[$restaurantName] = [
                    'restaurant_name' => $restaurantName,
                    'months' => array_fill(0, $salesStatsRestaurantMonthCount, 0.0),
                    'month_quantities' => array_fill(0, $salesStatsRestaurantMonthCount, 0.0),
                    'year_ago' => 0.0,
                    'year_ago_quantity' => 0.0,
                    'current' => 0.0,
                    'year_over_year_rate' => null,
                ];
            }
            $restaurantYearAgoSales = (float) ($restaurantYearAgoRow['net_sales'] ?? 0);
            $salesStatsRestaurantMonthRowsByName[$restaurantName]['year_ago'] = $restaurantYearAgoSales;
            $salesStatsRestaurantMonthRowsByName[$restaurantName]['year_ago_quantity'] = (float) ($restaurantYearAgoRow['total_quantity'] ?? 0);
            $salesStatsMaxRestaurantMonthSales = max($salesStatsMaxRestaurantMonthSales, $restaurantYearAgoSales);
        }
        $salesStatsRestaurantCurrentIndex = max(0, $salesStatsRestaurantMonthCount - 1);
        foreach ($salesStatsRestaurantMonthRowsByName as &$restaurantMonthCompareRow) {
            $restaurantCurrentSales = (float) ($restaurantMonthCompareRow['months'][$salesStatsRestaurantCurrentIndex] ?? 0);
            $restaurantYearAgoSales = (float) ($restaurantMonthCompareRow['year_ago'] ?? 0);
            $restaurantMonthCompareRow['current'] = $restaurantCurrentSales;
            $restaurantMonthCompareRow['year_over_year_rate'] = $restaurantYearAgoSales > 0
                ? (($restaurantCurrentSales - $restaurantYearAgoSales) / $restaurantYearAgoSales * 100)
                : null;
        }
        unset($restaurantMonthCompareRow);
        $salesStatsRestaurantMonthRows = array_values($salesStatsRestaurantMonthRowsByName);
        usort($salesStatsRestaurantMonthRows, static function (array $left, array $right): int {
            $salesCompare = (float) ($right['current'] ?? 0) <=> (float) ($left['current'] ?? 0);
            return $salesCompare !== 0 ? $salesCompare : strcmp((string) ($left['restaurant_name'] ?? ''), (string) ($right['restaurant_name'] ?? ''));
        });
        foreach ($salesStatsDailyRows as $salesStatsDailyRow) {
            $dailyNetSales = (float) ($salesStatsDailyRow['net_sales'] ?? 0);
            $salesStatsMaxDailySales = max($salesStatsMaxDailySales, $dailyNetSales);
            if ($dailyNetSales >= $salesStatsBestDaySales) {
                $salesStatsBestDaySales = $dailyNetSales;
                $salesStatsBestDayLabel = (string) ($salesStatsDailyRow['sales_date'] ?? '-');
            }
        }
        foreach ($salesStatsRestaurantRows as $salesStatsRestaurantRow) {
            $restaurantNetSales = (float) ($salesStatsRestaurantRow['net_sales'] ?? 0);
            $salesStatsRestaurantTotalSales += $restaurantNetSales;
            $salesStatsRestaurantTotalQuantity += (float) ($salesStatsRestaurantRow['total_quantity'] ?? 0);
            $salesStatsMaxRestaurantSales = max($salesStatsMaxRestaurantSales, $restaurantNetSales);
            if ($restaurantNetSales > $salesStatsTopRestaurantSales) {
                $salesStatsTopRestaurantSales = $restaurantNetSales;
                $salesStatsTopRestaurantName = (string) ($salesStatsRestaurantRow['restaurant_name'] ?? '-');
            }
        }
        foreach (array_slice($salesProductRows, 0, 10) as $salesStatsTopMenuRow) {
            $salesStatsMaxTopMenuSales = max($salesStatsMaxTopMenuSales, (float) ($salesStatsTopMenuRow['net_sales'] ?? 0));
        }
        $salesStatsTopMenuRow = $salesProductRows[0] ?? [];
        $salesStatsTopMenuName = (string) (($salesStatsTopMenuRow['linked_product_name'] ?? '') !== '' ? $salesStatsTopMenuRow['linked_product_name'] : ($salesStatsTopMenuRow['product_name'] ?? '-'));
        $salesStatsAverageDailySales = count($salesStatsDailyRows) > 0 ? ($netSales / count($salesStatsDailyRows)) : 0.0;
        $salesStatsTimelineUnitLabel = $salesPeriodMode === 'year' ? '월' : '일';
        $salesStatsAverageLabel = $salesPeriodMode === 'year' ? '월평균 매출' : '일평균 매출';
        $salesStatsBestLabel = $salesPeriodMode === 'year' ? '최고 매출월' : '최고 매출일';
        $salesPeriodDays = max(1, (new DateTimeImmutable($salesPeriodStartDate))->diff(new DateTimeImmutable($salesPeriodEndDate))->days + 1);
        $previousStartDate = (new DateTimeImmutable($salesPeriodStartDate))->modify('-' . $salesPeriodDays . ' days')->format('Y-m-d');
        $previousEndDate = (new DateTimeImmutable($salesPeriodStartDate))->modify('-1 day')->format('Y-m-d');
        $previousSalesSummary = salesSummaryForRange($appDb, $previousStartDate, $previousEndDate, $salesSelectedRestaurant);
        $salesStatsPreviousNetSales = (float) ($previousSalesSummary['net_sales'] ?? 0);
        $salesStatsGrowthRate = $salesStatsPreviousNetSales > 0 ? (($netSales - $salesStatsPreviousNetSales) / $salesStatsPreviousNetSales * 100) : 0.0;
        $metricCards = [
            ['label' => '총매출', 'value' => number_format($netSales) . '원', 'note' => '할인 차감 매출 · ' . $salesRangeSub],
            ['label' => $salesStatsAverageLabel, 'value' => number_format($salesStatsAverageDailySales) . '원', 'note' => number_format(count($salesStatsDailyRows)) . $salesStatsTimelineUnitLabel . ' 집계'],
            ['label' => $salesStatsBestLabel, 'value' => h($salesStatsBestDayLabel), 'note' => number_format($salesStatsBestDaySales) . '원'],
            ['label' => '전기간 대비', 'value' => rtrim(rtrim(number_format($salesStatsGrowthRate, 1), '0'), '.') . '%', 'note' => '이전 ' . number_format($salesPeriodDays) . '일 대비'],
            ['label' => '판매수량', 'value' => number_format($totalQuantity) . '개', 'note' => '평균단가 ' . number_format($avgPrice) . '원'],
        ];
    } else {
        if ($pageKey === 'menu-report') {
            $topMenuRow = $salesProductRows[0] ?? [];
            $topMenuName = (string) (($topMenuRow['linked_product_name'] ?? '') !== '' ? $topMenuRow['linked_product_name'] : ($topMenuRow['product_name'] ?? '-'));
            $topMenuSales = (float) ($topMenuRow['net_sales'] ?? 0);
            $topMenuQuantity = (float) ($topMenuRow['sales_quantity'] ?? 0);
            $topMenuRate = $netSales > 0 ? ($topMenuSales / $netSales * 100) : 0.0;
            $metricCards = [
                ['label' => '총 메뉴매출', 'value' => number_format($netSales) . '원', 'note' => $salesRangeSub],
                ['label' => '판매수량', 'value' => number_format($totalQuantity) . '개', 'note' => number_format($salesRowCount) . '개 메뉴 집계'],
                ['label' => '최고매출 메뉴', 'value' => $topMenuName, 'note' => number_format($topMenuSales) . '원 · ' . number_format($topMenuQuantity) . '개 · ' . rtrim(rtrim(number_format($topMenuRate, 1), '0'), '.') . '%'],
            ];
        } else {
        $metricCards = [
            ['label' => $salesPeriodLabel, 'value' => number_format($netSales) . '원', 'note' => '할인 차감 매출 · ' . $salesRangeSub],
            ['label' => '할인액', 'value' => number_format($discountAmount) . '원', 'note' => '할인 전 ' . number_format($grossSales) . '원'],
            ['label' => '판매수량', 'value' => number_format($totalQuantity) . '개', 'note' => '상품별 합산'],
            ['label' => '상품수', 'value' => number_format($salesRowCount) . '개', 'note' => '판매 상품'],
            ['label' => '평균단가', 'value' => number_format($avgPrice) . '원', 'note' => '할인차감 매출/수량'],
        ];
        }
    }
}

if ($pageKey === 'profit' && $appDb instanceof mysqli) {
    profitEnsureTables($appDb);
    $latestProfitDate = salesLatestDate($appDb) ?: date('Y-m-d');
    $requestedProfitDate = trim((string) ($_GET['profit_date'] ?? ''));
    $profitSelectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedProfitDate)
        ? $requestedProfitDate
        : $latestProfitDate;
    $requestedProfitPeriod = trim((string) ($_GET['profit_period'] ?? 'month'));
    $profitRange = salesPeriodRange($requestedProfitPeriod, $profitSelectedDate);
    $profitPeriodMode = (string) $profitRange['mode'];
    $profitSelectedDate = (string) $profitRange['basis_date'];
    $profitPeriodStartDate = (string) $profitRange['start_date'];
    $profitPeriodEndDate = (string) $profitRange['end_date'];
    $profitPeriodLabel = $profitPeriodMode === 'day' ? '일간손익' : ($profitPeriodMode === 'month' ? '월간손익' : '주간손익');

    $requestedProfitStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedProfitEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedProfitStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedProfitEndDate)
        && $requestedProfitStartDate <= $requestedProfitEndDate
    ) {
        $profitPeriodStartDate = $requestedProfitStartDate;
        $profitPeriodEndDate = $requestedProfitEndDate;
        $profitSelectedDate = $requestedProfitStartDate;
    }

    $profitRestaurantOptions = profitRestaurantOptions($appDb);
    $profitRestaurantNames = array_column($profitRestaurantOptions, 'restaurant_name');
    $requestedProfitRestaurant = trim((string) ($_GET['profit_restaurant'] ?? 'all'));
    $profitRestaurant = $requestedProfitRestaurant === 'all' || in_array($requestedProfitRestaurant, $profitRestaurantNames, true)
        ? $requestedProfitRestaurant
        : 'all';

    foreach (['week', 'day', 'month'] as $periodMode) {
        $profitPeriodLinks[$periodMode] = '/?' . http_build_query([
            'page' => 'profit',
            'profit_period' => $periodMode,
            'profit_date' => $profitSelectedDate,
            'profit_restaurant' => $profitRestaurant,
        ]);
    }

    $profitShiftUnit = $profitPeriodMode === 'month' ? 'month' : ($profitPeriodMode === 'day' ? 'day' : 'days');
    $profitShiftAmount = $profitPeriodMode === 'week' ? 7 : 1;
    $profitPrevBasisDate = (new DateTimeImmutable($profitPeriodStartDate))
        ->modify('-' . $profitShiftAmount . ' ' . $profitShiftUnit)
        ->format('Y-m-d');
    $profitNextBasisDate = (new DateTimeImmutable($profitPeriodStartDate))
        ->modify('+' . $profitShiftAmount . ' ' . $profitShiftUnit)
        ->format('Y-m-d');
    $profitPrevPeriodLink = '/?' . http_build_query([
        'page' => 'profit',
        'profit_period' => $profitPeriodMode,
        'profit_date' => $profitPrevBasisDate,
        'profit_restaurant' => $profitRestaurant,
    ]);
    $profitNextPeriodLink = '/?' . http_build_query([
        'page' => 'profit',
        'profit_period' => $profitPeriodMode,
        'profit_date' => $profitNextBasisDate,
        'profit_restaurant' => $profitRestaurant,
    ]);

    $profitRows = profitEstimateRows($appDb, $profitPeriodStartDate, $profitPeriodEndDate, $profitRestaurant);
    $profitSummary = profitEstimateSummary($profitRows);
    $profitRangeSub = $profitPeriodLabel . ' · ' . $profitPeriodStartDate . ($profitPeriodStartDate === $profitPeriodEndDate ? '' : ' ~ ' . $profitPeriodEndDate);
    $profitDisplayRange = str_replace('-', '.', $profitPeriodStartDate) . ($profitPeriodStartDate === $profitPeriodEndDate ? '' : ' ~ ' . str_replace('-', '.', $profitPeriodEndDate));
    $metricCards = [
        ['label' => '매출', 'value' => number_format((float) ($profitSummary['sales_amount'] ?? 0)) . '원', 'note' => $profitRangeSub],
        ['label' => '추산 원가', 'value' => number_format((float) ($profitSummary['food_cost_amount'] ?? 0)) . '원', 'note' => '원가율 ' . rtrim(rtrim(number_format((float) ($profitSummary['food_cost_rate'] ?? 0), 1), '0'), '.') . '%'],
        ['label' => '인건비', 'value' => number_format((float) ($profitSummary['labor_cost_amount'] ?? 0)) . '원', 'note' => '매출 대비 ' . rtrim(rtrim(number_format((float) ($profitSummary['labor_cost_rate'] ?? 0), 1), '0'), '.') . '%'],
        ['label' => '경비지출', 'value' => number_format((float) ($profitSummary['expense_amount'] ?? 0)) . '원', 'note' => '반영 경비 ' . number_format((int) ($profitSummary['expense_count'] ?? 0)) . '건'],
        ['label' => '추산 순익', 'value' => number_format((float) ($profitSummary['profit_amount'] ?? 0)) . '원', 'note' => '순익률 ' . rtrim(rtrim(number_format((float) ($profitSummary['profit_rate'] ?? 0), 1), '0'), '.') . '%'],
    ];
}

if ($pageKey === 'food-cost' && $appDb instanceof mysqli) {
    profitEnsureTables($appDb);
    $latestFoodCostDate = salesLatestDate($appDb) ?: date('Y-m-d');
    $requestedFoodCostDate = trim((string) ($_GET['food_cost_date'] ?? ''));
    $foodCostSelectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedFoodCostDate)
        ? $requestedFoodCostDate
        : $latestFoodCostDate;
    $requestedFoodCostPeriod = trim((string) ($_GET['food_cost_period'] ?? 'month'));
    $foodCostRange = salesPeriodRange($requestedFoodCostPeriod, $foodCostSelectedDate);
    $foodCostPeriodMode = (string) $foodCostRange['mode'];
    $foodCostSelectedDate = (string) $foodCostRange['basis_date'];
    $foodCostPeriodStartDate = (string) $foodCostRange['start_date'];
    $foodCostPeriodEndDate = (string) $foodCostRange['end_date'];
    $foodCostPeriodLabel = $foodCostPeriodMode === 'day' ? '일간원가율' : ($foodCostPeriodMode === 'month' ? '월간원가율' : '주간원가율');

    $requestedFoodCostStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedFoodCostEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedFoodCostStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedFoodCostEndDate)
        && $requestedFoodCostStartDate <= $requestedFoodCostEndDate
    ) {
        $foodCostPeriodStartDate = $requestedFoodCostStartDate;
        $foodCostPeriodEndDate = $requestedFoodCostEndDate;
        $foodCostSelectedDate = $requestedFoodCostStartDate;
    }

    $foodCostRestaurantOptions = profitRestaurantOptions($appDb);
    $foodCostRestaurantNames = array_column($foodCostRestaurantOptions, 'restaurant_name');
    $requestedFoodCostRestaurant = trim((string) ($_GET['food_cost_restaurant'] ?? 'all'));
    $foodCostRestaurant = $requestedFoodCostRestaurant === 'all' || in_array($requestedFoodCostRestaurant, $foodCostRestaurantNames, true)
        ? $requestedFoodCostRestaurant
        : 'all';

    foreach (['week', 'day', 'month'] as $periodMode) {
        $foodCostPeriodLinks[$periodMode] = '/?' . http_build_query([
            'page' => 'food-cost',
            'food_cost_period' => $periodMode,
            'food_cost_date' => $foodCostSelectedDate,
            'food_cost_restaurant' => $foodCostRestaurant,
        ]);
    }

    $foodCostShiftUnit = $foodCostPeriodMode === 'month' ? 'month' : ($foodCostPeriodMode === 'day' ? 'day' : 'days');
    $foodCostShiftAmount = $foodCostPeriodMode === 'week' ? 7 : 1;
    $foodCostPrevBasisDate = (new DateTimeImmutable($foodCostPeriodStartDate))
        ->modify('-' . $foodCostShiftAmount . ' ' . $foodCostShiftUnit)
        ->format('Y-m-d');
    $foodCostNextBasisDate = (new DateTimeImmutable($foodCostPeriodStartDate))
        ->modify('+' . $foodCostShiftAmount . ' ' . $foodCostShiftUnit)
        ->format('Y-m-d');
    $foodCostPrevPeriodLink = '/?' . http_build_query([
        'page' => 'food-cost',
        'food_cost_period' => $foodCostPeriodMode,
        'food_cost_date' => $foodCostPrevBasisDate,
        'food_cost_restaurant' => $foodCostRestaurant,
    ]);
    $foodCostNextPeriodLink = '/?' . http_build_query([
        'page' => 'food-cost',
        'food_cost_period' => $foodCostPeriodMode,
        'food_cost_date' => $foodCostNextBasisDate,
        'food_cost_restaurant' => $foodCostRestaurant,
    ]);

    $foodCostRows = profitEstimateRows($appDb, $foodCostPeriodStartDate, $foodCostPeriodEndDate, $foodCostRestaurant);
    usort($foodCostRows, static function (array $a, array $b): int {
        return ((float) ($b['food_cost_rate'] ?? 0) <=> (float) ($a['food_cost_rate'] ?? 0))
            ?: ((float) ($b['food_cost_amount'] ?? 0) <=> (float) ($a['food_cost_amount'] ?? 0))
            ?: ((float) ($b['sales_amount'] ?? 0) <=> (float) ($a['sales_amount'] ?? 0))
            ?: strcmp((string) ($a['restaurant_name'] ?? ''), (string) ($b['restaurant_name'] ?? ''));
    });
    foreach ($foodCostRows as $foodCostRow) {
        $restaurantName = (string) ($foodCostRow['restaurant_name'] ?? '');
        if ($restaurantName === '') {
            continue;
        }
        $foodCostProductRowsByRestaurant[$restaurantName] = foodCostProductRows(
            $appDb,
            $foodCostPeriodStartDate,
            $foodCostPeriodEndDate,
            $restaurantName
        );
    }
    $foodCostSummary = profitEstimateSummary($foodCostRows);
    $foodCostReportProductRows = foodCostProductRows($appDb, $foodCostPeriodStartDate, $foodCostPeriodEndDate, $foodCostRestaurant);
    $foodCostReportProductKey = static function (array $row): string {
        $productId = (int) ($row['product_id'] ?? 0);
        if ($productId > 0) {
            return 'id:' . $productId;
        }
        return 'raw:' . (string) ($row['product_code'] ?? '') . '|' . (string) ($row['product_name'] ?? '');
    };
    $foodCostReportRowsByKey = [];
    $foodCostReportCategoryRowsByName = [];
    foreach (array_slice($foodCostReportProductRows, 0, 10) as $productCostRow) {
        $productSales = (float) ($productCostRow['net_sales'] ?? 0);
        $productCostAmount = (float) ($productCostRow['food_cost_amount'] ?? 0);
        $productRate = $productSales > 0 ? ($productCostAmount / $productSales * 100) : (float) ($productCostRow['applied_cost_rate'] ?? 0);
        $foodCostReportMaxRate = max($foodCostReportMaxRate, $productRate);
        $productKey = $foodCostReportProductKey($productCostRow);
        $foodCostReportRowsByKey[$productKey] = [
            'product_name' => (string) (($productCostRow['linked_product_name'] ?? '') ?: ($productCostRow['product_name'] ?? '-')),
            'category_name' => (string) (($productCostRow['middle_category'] ?? '') ?: ($productCostRow['major_category'] ?? '기타')),
            'product_code' => (string) ($productCostRow['product_code'] ?? ''),
            'current_rate' => $productRate,
            'current_sales' => $productSales,
            'current_cost' => $productCostAmount,
            'current_quantity' => (float) ($productCostRow['sales_quantity'] ?? 0),
            'sale_price' => (float) ($productCostRow['sale_price'] ?? 0),
            'purchase_unit_price' => (float) ($productCostRow['purchase_unit_price'] ?? 0),
            'months' => [null, null, null],
            'month_sales' => [0.0, 0.0, 0.0],
            'month_costs' => [0.0, 0.0, 0.0],
            'year_ago' => null,
            'year_ago_sales' => 0.0,
            'year_ago_cost' => 0.0,
        ];
        $categoryName = (string) (($productCostRow['middle_category'] ?? '') ?: ($productCostRow['major_category'] ?? '기타'));
        $categoryName = $categoryName !== '' ? $categoryName : '기타';
        if (!isset($foodCostReportCategoryRowsByName[$categoryName])) {
            $foodCostReportCategoryRowsByName[$categoryName] = [
                'category_name' => $categoryName,
                'sales_amount' => 0.0,
                'food_cost_amount' => 0.0,
                'product_count' => 0,
                'rate' => 0.0,
            ];
        }
        $foodCostReportCategoryRowsByName[$categoryName]['sales_amount'] += $productSales;
        $foodCostReportCategoryRowsByName[$categoryName]['food_cost_amount'] += $productCostAmount;
        $foodCostReportCategoryRowsByName[$categoryName]['product_count']++;
    }
    foreach ($foodCostReportCategoryRowsByName as &$foodCostCategoryRow) {
        $categorySales = (float) ($foodCostCategoryRow['sales_amount'] ?? 0);
        $categoryCost = (float) ($foodCostCategoryRow['food_cost_amount'] ?? 0);
        $foodCostCategoryRow['rate'] = $categorySales > 0 ? ($categoryCost / $categorySales * 100) : 0.0;
        $foodCostReportMaxCategoryRate = max($foodCostReportMaxCategoryRate, (float) $foodCostCategoryRow['rate']);
    }
    unset($foodCostCategoryRow);
    $foodCostReportCategoryRows = array_values($foodCostReportCategoryRowsByName);
    usort($foodCostReportCategoryRows, static fn (array $left, array $right): int => (float) ($right['rate'] ?? 0) <=> (float) ($left['rate'] ?? 0));
    $foodCostMonthBasis = (new DateTimeImmutable($foodCostSelectedDate))->modify('first day of this month');
    $foodCostMonthRanges = [];
    for ($monthOffset = -2; $monthOffset <= 0; $monthOffset++) {
        $monthStart = $foodCostMonthBasis->modify(($monthOffset >= 0 ? '+' : '') . $monthOffset . ' months')->modify('first day of this month');
        $foodCostMonthRanges[] = [
            'label' => $monthStart->format('Y.m'),
            'start_date' => $monthStart->format('Y-m-d'),
            'end_date' => $monthStart->modify('last day of this month')->format('Y-m-d'),
        ];
    }
    $foodCostReportMonthLabels = array_map(static fn (array $row): string => (string) ($row['label'] ?? '-'), $foodCostMonthRanges);
    foreach ($foodCostMonthRanges as $monthIndex => $monthRange) {
        foreach (foodCostProductRows($appDb, (string) $monthRange['start_date'], (string) $monthRange['end_date'], $foodCostRestaurant) as $monthProductRow) {
            $productKey = $foodCostReportProductKey($monthProductRow);
            if (!isset($foodCostReportRowsByKey[$productKey])) {
                continue;
            }
            $monthProductSales = (float) ($monthProductRow['net_sales'] ?? 0);
            $monthProductCost = (float) ($monthProductRow['food_cost_amount'] ?? 0);
            $monthProductRate = $monthProductSales > 0 ? ($monthProductCost / $monthProductSales * 100) : null;
            $foodCostReportRowsByKey[$productKey]['months'][$monthIndex] = $monthProductRate;
            $foodCostReportRowsByKey[$productKey]['month_sales'][$monthIndex] = $monthProductSales;
            $foodCostReportRowsByKey[$productKey]['month_costs'][$monthIndex] = $monthProductCost;
            if ($monthProductRate !== null) {
                $foodCostReportMaxRate = max($foodCostReportMaxRate, $monthProductRate);
            }
        }
    }
    $foodCostYearAgoStart = $foodCostMonthBasis->modify('-1 year')->modify('first day of this month');
    $foodCostYearAgoEnd = $foodCostYearAgoStart->modify('last day of this month');
    $foodCostReportYearAgoLabel = $foodCostYearAgoStart->format('Y.m');
    foreach (foodCostProductRows($appDb, $foodCostYearAgoStart->format('Y-m-d'), $foodCostYearAgoEnd->format('Y-m-d'), $foodCostRestaurant) as $yearAgoProductRow) {
        $productKey = $foodCostReportProductKey($yearAgoProductRow);
        if (!isset($foodCostReportRowsByKey[$productKey])) {
            continue;
        }
        $yearAgoSales = (float) ($yearAgoProductRow['net_sales'] ?? 0);
        $yearAgoCost = (float) ($yearAgoProductRow['food_cost_amount'] ?? 0);
        $yearAgoRate = $yearAgoSales > 0 ? ($yearAgoCost / $yearAgoSales * 100) : null;
        $foodCostReportRowsByKey[$productKey]['year_ago'] = $yearAgoRate;
        $foodCostReportRowsByKey[$productKey]['year_ago_sales'] = $yearAgoSales;
        $foodCostReportRowsByKey[$productKey]['year_ago_cost'] = $yearAgoCost;
        if ($yearAgoRate !== null) {
            $foodCostReportMaxRate = max($foodCostReportMaxRate, $yearAgoRate);
        }
    }
    $foodCostReportCompareRows = array_values($foodCostReportRowsByKey);
    usort($foodCostReportCompareRows, static fn (array $left, array $right): int => (float) ($right['current_rate'] ?? 0) <=> (float) ($left['current_rate'] ?? 0));
    $foodCostRangeSub = $foodCostPeriodLabel . ' · ' . $foodCostPeriodStartDate . ($foodCostPeriodStartDate === $foodCostPeriodEndDate ? '' : ' ~ ' . $foodCostPeriodEndDate);
    $foodCostDisplayRange = str_replace('-', '.', $foodCostPeriodStartDate) . ($foodCostPeriodStartDate === $foodCostPeriodEndDate ? '' : ' ~ ' . str_replace('-', '.', $foodCostPeriodEndDate));
    $metricCards = [
        ['label' => '매출', 'value' => number_format((float) ($foodCostSummary['sales_amount'] ?? 0)) . '원', 'note' => $foodCostRangeSub],
        ['label' => '추산 원가', 'value' => number_format((float) ($foodCostSummary['food_cost_amount'] ?? 0)) . '원', 'note' => '원가율 ' . rtrim(rtrim(number_format((float) ($foodCostSummary['food_cost_rate'] ?? 0), 1), '0'), '.') . '%'],
        ['label' => '원가 적용 매출', 'value' => number_format((float) ($foodCostSummary['food_cost_base_sales'] ?? 0)) . '원', 'note' => '적용률 ' . rtrim(rtrim(number_format((float) ($foodCostSummary['food_cost_coverage_rate'] ?? 0), 1), '0'), '.') . '%'],
        ['label' => '적용 상품', 'value' => number_format((int) ($foodCostSummary['costed_product_count'] ?? 0)) . '개', 'note' => '원가 정보가 있는 판매 상품'],
    ];
}

if ($pageKey === 'labor-cost' && $appDb instanceof mysqli) {
    profitEnsureTables($appDb);
    $latestLaborCostDate = salesLatestDate($appDb) ?: date('Y-m-d');
    $requestedLaborCostDate = trim((string) ($_GET['labor_cost_date'] ?? ''));
    $laborCostSelectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedLaborCostDate)
        ? $requestedLaborCostDate
        : $latestLaborCostDate;
    $requestedLaborCostPeriod = trim((string) ($_GET['labor_cost_period'] ?? 'month'));
    $laborCostRange = salesPeriodRange($requestedLaborCostPeriod, $laborCostSelectedDate);
    $laborCostPeriodMode = (string) $laborCostRange['mode'];
    $laborCostSelectedDate = (string) $laborCostRange['basis_date'];
    $laborCostPeriodStartDate = (string) $laborCostRange['start_date'];
    $laborCostPeriodEndDate = (string) $laborCostRange['end_date'];
    $laborCostPeriodLabel = $laborCostPeriodMode === 'day' ? '일간인건비율' : ($laborCostPeriodMode === 'month' ? '월간인건비율' : '주간인건비율');

    $requestedLaborCostStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedLaborCostEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedLaborCostStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedLaborCostEndDate)
        && $requestedLaborCostStartDate <= $requestedLaborCostEndDate
    ) {
        $laborCostPeriodStartDate = $requestedLaborCostStartDate;
        $laborCostPeriodEndDate = $requestedLaborCostEndDate;
        $laborCostSelectedDate = $requestedLaborCostStartDate;
    }

    $laborCostRestaurantOptions = profitRestaurantOptions($appDb);
    $laborCostRestaurantNames = array_column($laborCostRestaurantOptions, 'restaurant_name');
    $requestedLaborCostRestaurant = trim((string) ($_GET['labor_cost_restaurant'] ?? 'all'));
    $laborCostRestaurant = $requestedLaborCostRestaurant === 'all' || in_array($requestedLaborCostRestaurant, $laborCostRestaurantNames, true)
        ? $requestedLaborCostRestaurant
        : 'all';

    foreach (['week', 'day', 'month'] as $periodMode) {
        $laborCostPeriodLinks[$periodMode] = '/?' . http_build_query([
            'page' => 'labor-cost',
            'labor_cost_period' => $periodMode,
            'labor_cost_date' => $laborCostSelectedDate,
            'labor_cost_restaurant' => $laborCostRestaurant,
        ]);
    }

    $laborCostShiftUnit = $laborCostPeriodMode === 'month' ? 'month' : ($laborCostPeriodMode === 'day' ? 'day' : 'days');
    $laborCostShiftAmount = $laborCostPeriodMode === 'week' ? 7 : 1;
    $laborCostPrevBasisDate = (new DateTimeImmutable($laborCostPeriodStartDate))
        ->modify('-' . $laborCostShiftAmount . ' ' . $laborCostShiftUnit)
        ->format('Y-m-d');
    $laborCostNextBasisDate = (new DateTimeImmutable($laborCostPeriodStartDate))
        ->modify('+' . $laborCostShiftAmount . ' ' . $laborCostShiftUnit)
        ->format('Y-m-d');
    $laborCostPrevPeriodLink = '/?' . http_build_query([
        'page' => 'labor-cost',
        'labor_cost_period' => $laborCostPeriodMode,
        'labor_cost_date' => $laborCostPrevBasisDate,
        'labor_cost_restaurant' => $laborCostRestaurant,
    ]);
    $laborCostNextPeriodLink = '/?' . http_build_query([
        'page' => 'labor-cost',
        'labor_cost_period' => $laborCostPeriodMode,
        'labor_cost_date' => $laborCostNextBasisDate,
        'labor_cost_restaurant' => $laborCostRestaurant,
    ]);

    $laborCostRows = profitEstimateRows($appDb, $laborCostPeriodStartDate, $laborCostPeriodEndDate, $laborCostRestaurant);
    usort($laborCostRows, static function (array $a, array $b): int {
        return ((float) ($b['labor_cost_rate'] ?? 0) <=> (float) ($a['labor_cost_rate'] ?? 0))
            ?: ((float) ($b['labor_cost_amount'] ?? 0) <=> (float) ($a['labor_cost_amount'] ?? 0))
            ?: ((float) ($b['sales_amount'] ?? 0) <=> (float) ($a['sales_amount'] ?? 0))
            ?: strcmp((string) ($a['restaurant_name'] ?? ''), (string) ($b['restaurant_name'] ?? ''));
    });
    foreach ($laborCostRows as $laborCostRow) {
        $restaurantName = (string) ($laborCostRow['restaurant_name'] ?? '');
        if ($restaurantName === '') {
            continue;
        }
        $laborCostDetailRowsByRestaurant[$restaurantName] = laborCostDetailRows(
            $appDb,
            $laborCostPeriodStartDate,
            $laborCostPeriodEndDate,
            $restaurantName
        );
    }
    $laborCostSummary = profitEstimateSummary($laborCostRows);
    $laborCostRangeSub = $laborCostPeriodLabel . ' · ' . $laborCostPeriodStartDate . ($laborCostPeriodStartDate === $laborCostPeriodEndDate ? '' : ' ~ ' . $laborCostPeriodEndDate);
    $laborCostDisplayRange = str_replace('-', '.', $laborCostPeriodStartDate) . ($laborCostPeriodStartDate === $laborCostPeriodEndDate ? '' : ' ~ ' . str_replace('-', '.', $laborCostPeriodEndDate));
    $metricCards = [
        ['label' => '인건비율', 'value' => rtrim(rtrim(number_format((float) ($laborCostSummary['labor_cost_rate'] ?? 0), 1), '0'), '.') . '%', 'note' => $laborCostRangeSub],
        ['label' => '인건비', 'value' => number_format((float) ($laborCostSummary['labor_cost_amount'] ?? 0)) . '원', 'note' => '매출 대비 인건비'],
        ['label' => '근무시간', 'value' => hrFormatMinutes((int) ($laborCostSummary['labor_minutes'] ?? 0)), 'note' => '집계 근무시간'],
        ['label' => '근무기록', 'value' => number_format((int) ($laborCostSummary['labor_record_count'] ?? 0)) . '건', 'note' => '급여 산정 기록'],
    ];
}

if ($pageKey === 'expense-ratio' && $appDb instanceof mysqli) {
    profitEnsureTables($appDb);
    $latestExpenseRatioDate = salesLatestDate($appDb) ?: date('Y-m-d');
    $requestedExpenseRatioDate = trim((string) ($_GET['expense_ratio_date'] ?? ''));
    $expenseRatioSelectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedExpenseRatioDate)
        ? $requestedExpenseRatioDate
        : $latestExpenseRatioDate;
    $requestedExpenseRatioPeriod = trim((string) ($_GET['expense_ratio_period'] ?? 'month'));
    $expenseRatioRange = salesPeriodRange($requestedExpenseRatioPeriod, $expenseRatioSelectedDate);
    $expenseRatioPeriodMode = (string) $expenseRatioRange['mode'];
    $expenseRatioSelectedDate = (string) $expenseRatioRange['basis_date'];
    $expenseRatioPeriodStartDate = (string) $expenseRatioRange['start_date'];
    $expenseRatioPeriodEndDate = (string) $expenseRatioRange['end_date'];
    $expenseRatioPeriodLabel = $expenseRatioPeriodMode === 'day' ? '일간경비율' : ($expenseRatioPeriodMode === 'month' ? '월간경비율' : '주간경비율');

    $requestedExpenseRatioStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedExpenseRatioEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedExpenseRatioStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedExpenseRatioEndDate)
        && $requestedExpenseRatioStartDate <= $requestedExpenseRatioEndDate
    ) {
        $expenseRatioPeriodStartDate = $requestedExpenseRatioStartDate;
        $expenseRatioPeriodEndDate = $requestedExpenseRatioEndDate;
        $expenseRatioSelectedDate = $requestedExpenseRatioStartDate;
    }

    $expenseRatioRestaurantOptions = profitRestaurantOptions($appDb);
    $expenseRatioRestaurantNames = array_column($expenseRatioRestaurantOptions, 'restaurant_name');
    $requestedExpenseRatioRestaurant = trim((string) ($_GET['expense_ratio_restaurant'] ?? 'all'));
    $expenseRatioRestaurant = $requestedExpenseRatioRestaurant === 'all' || in_array($requestedExpenseRatioRestaurant, $expenseRatioRestaurantNames, true)
        ? $requestedExpenseRatioRestaurant
        : 'all';

    foreach (['week', 'day', 'month'] as $periodMode) {
        $expenseRatioPeriodLinks[$periodMode] = '/?' . http_build_query([
            'page' => 'expense-ratio',
            'expense_ratio_period' => $periodMode,
            'expense_ratio_date' => $expenseRatioSelectedDate,
            'expense_ratio_restaurant' => $expenseRatioRestaurant,
        ]);
    }

    $expenseRatioShiftUnit = $expenseRatioPeriodMode === 'month' ? 'month' : ($expenseRatioPeriodMode === 'day' ? 'day' : 'days');
    $expenseRatioShiftAmount = $expenseRatioPeriodMode === 'week' ? 7 : 1;
    $expenseRatioPrevBasisDate = (new DateTimeImmutable($expenseRatioPeriodStartDate))
        ->modify('-' . $expenseRatioShiftAmount . ' ' . $expenseRatioShiftUnit)
        ->format('Y-m-d');
    $expenseRatioNextBasisDate = (new DateTimeImmutable($expenseRatioPeriodStartDate))
        ->modify('+' . $expenseRatioShiftAmount . ' ' . $expenseRatioShiftUnit)
        ->format('Y-m-d');
    $expenseRatioPrevPeriodLink = '/?' . http_build_query([
        'page' => 'expense-ratio',
        'expense_ratio_period' => $expenseRatioPeriodMode,
        'expense_ratio_date' => $expenseRatioPrevBasisDate,
        'expense_ratio_restaurant' => $expenseRatioRestaurant,
    ]);
    $expenseRatioNextPeriodLink = '/?' . http_build_query([
        'page' => 'expense-ratio',
        'expense_ratio_period' => $expenseRatioPeriodMode,
        'expense_ratio_date' => $expenseRatioNextBasisDate,
        'expense_ratio_restaurant' => $expenseRatioRestaurant,
    ]);

    $expenseRatioRows = profitEstimateRows($appDb, $expenseRatioPeriodStartDate, $expenseRatioPeriodEndDate, $expenseRatioRestaurant);
    usort($expenseRatioRows, static function (array $a, array $b): int {
        return ((float) ($b['expense_rate'] ?? 0) <=> (float) ($a['expense_rate'] ?? 0))
            ?: ((float) ($b['expense_amount'] ?? 0) <=> (float) ($a['expense_amount'] ?? 0))
            ?: ((float) ($b['sales_amount'] ?? 0) <=> (float) ($a['sales_amount'] ?? 0))
            ?: strcmp((string) ($a['restaurant_name'] ?? ''), (string) ($b['restaurant_name'] ?? ''));
    });
    foreach ($expenseRatioRows as $expenseRatioRow) {
        $restaurantName = (string) ($expenseRatioRow['restaurant_name'] ?? '');
        if ($restaurantName === '') {
            continue;
        }
        $expenseRatioDetailRowsByRestaurant[$restaurantName] = expenseRatioDetailRows(
            $appDb,
            $expenseRatioPeriodStartDate,
            $expenseRatioPeriodEndDate,
            $restaurantName
        );
    }
    $expenseRatioSummary = profitEstimateSummary($expenseRatioRows);
    $expenseRatioAccountRowsByName = [];
    $expenseRatioTypeRowsByName = [
        'fixed' => ['label' => '고정경비', 'amount' => 0.0, 'entry_count' => 0],
        'general' => ['label' => '일반경비', 'amount' => 0.0, 'entry_count' => 0],
    ];
    foreach ($expenseRatioDetailRowsByRestaurant as $restaurantName => $expenseDetailRows) {
        foreach ($expenseDetailRows as $expenseDetailRow) {
            $accountName = (string) (($expenseDetailRow['account_name'] ?? '') ?: '기타');
            $expenseType = (string) (($expenseDetailRow['expense_type'] ?? '') === 'fixed' ? 'fixed' : 'general');
            $appliedAmount = (float) ($expenseDetailRow['applied_amount'] ?? 0);
            $entryCount = (int) ($expenseDetailRow['entry_count'] ?? 0);
            if (!isset($expenseRatioAccountRowsByName[$accountName])) {
                $expenseRatioAccountRowsByName[$accountName] = [
                    'account_name' => $accountName,
                    'applied_amount' => 0.0,
                    'entry_count' => 0,
                    'fixed_count' => 0,
                    'general_count' => 0,
                    'restaurant_names' => [],
                ];
            }
            $expenseRatioAccountRowsByName[$accountName]['applied_amount'] += $appliedAmount;
            $expenseRatioAccountRowsByName[$accountName]['entry_count'] += $entryCount;
            $expenseRatioAccountRowsByName[$accountName][$expenseType === 'fixed' ? 'fixed_count' : 'general_count'] += $entryCount;
            $expenseRatioAccountRowsByName[$accountName]['restaurant_names'][(string) $restaurantName] = true;
            $expenseRatioTypeRowsByName[$expenseType]['amount'] += $appliedAmount;
            $expenseRatioTypeRowsByName[$expenseType]['entry_count'] += $entryCount;
            $expenseRatioMaxAccountAmount = max($expenseRatioMaxAccountAmount, $expenseRatioAccountRowsByName[$accountName]['applied_amount']);
        }
    }
    $expenseRatioAccountRows = array_values($expenseRatioAccountRowsByName);
    usort($expenseRatioAccountRows, static fn (array $left, array $right): int => (float) ($right['applied_amount'] ?? 0) <=> (float) ($left['applied_amount'] ?? 0));
    $expenseRatioTypeRows = array_values($expenseRatioTypeRowsByName);
    usort($expenseRatioTypeRows, static fn (array $left, array $right): int => (float) ($right['amount'] ?? 0) <=> (float) ($left['amount'] ?? 0));
    $expenseRatioRangeSub = $expenseRatioPeriodLabel . ' · ' . $expenseRatioPeriodStartDate . ($expenseRatioPeriodStartDate === $expenseRatioPeriodEndDate ? '' : ' ~ ' . $expenseRatioPeriodEndDate);
    $expenseRatioDisplayRange = str_replace('-', '.', $expenseRatioPeriodStartDate) . ($expenseRatioPeriodStartDate === $expenseRatioPeriodEndDate ? '' : ' ~ ' . str_replace('-', '.', $expenseRatioPeriodEndDate));
    $metricCards = [
        ['label' => '경비율', 'value' => rtrim(rtrim(number_format((float) ($expenseRatioSummary['expense_rate'] ?? 0), 1), '0'), '.') . '%', 'note' => $expenseRatioRangeSub],
        ['label' => '경비지출', 'value' => number_format((float) ($expenseRatioSummary['expense_amount'] ?? 0)) . '원', 'note' => '매출 대비 경비'],
        ['label' => '매출', 'value' => number_format((float) ($expenseRatioSummary['sales_amount'] ?? 0)) . '원', 'note' => '경비율 산정 기준'],
        ['label' => '반영 건수', 'value' => number_format((int) ($expenseRatioSummary['expense_count'] ?? 0)) . '건', 'note' => '적용 경비 내역'],
    ];
}

if ($pageKey === 'integrated-stats' && $appDb instanceof mysqli) {
    profitEnsureTables($appDb);
    ensurePurchaseLedgerTables($appDb);
    ensureExpenseTables($appDb);

    $latestIntegratedStatsDate = salesLatestDate($appDb) ?: date('Y-m-d');
    $latestDateResult = $appDb->query(
        "SELECT MAX(latest_date) AS latest_date
         FROM (
            SELECT MAX(purchase_date) AS latest_date FROM app_purchase_ledger_entries
            UNION ALL
            SELECT MAX(expense_date) AS latest_date FROM app_expense_entries
         ) latest_dates"
    );
    if ($latestDateResult) {
        $latestDateRow = $latestDateResult->fetch_assoc();
        $latestDataDate = (string) ($latestDateRow['latest_date'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $latestDataDate) && $latestDataDate > $latestIntegratedStatsDate) {
            $latestIntegratedStatsDate = $latestDataDate;
        }
        $latestDateResult->free();
    }

    $requestedIntegratedStatsDate = trim((string) ($_GET['integrated_stats_date'] ?? ''));
    $integratedStatsSelectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedIntegratedStatsDate)
        ? $requestedIntegratedStatsDate
        : $latestIntegratedStatsDate;
    $requestedIntegratedStatsPeriod = trim((string) ($_GET['integrated_stats_period'] ?? 'month'));
    $integratedStatsRange = salesPeriodRange($requestedIntegratedStatsPeriod, $integratedStatsSelectedDate);
    $integratedStatsPeriodMode = (string) $integratedStatsRange['mode'];
    $integratedStatsSelectedDate = (string) $integratedStatsRange['basis_date'];
    $integratedStatsPeriodStartDate = (string) $integratedStatsRange['start_date'];
    $integratedStatsPeriodEndDate = (string) $integratedStatsRange['end_date'];
    $integratedStatsPeriodLabel = $integratedStatsPeriodMode === 'day' ? '일간통합통계' : ($integratedStatsPeriodMode === 'month' ? '월간통합통계' : '주간통합통계');

    $requestedIntegratedStatsStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedIntegratedStatsEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedIntegratedStatsStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedIntegratedStatsEndDate)
        && $requestedIntegratedStatsStartDate <= $requestedIntegratedStatsEndDate
    ) {
        $integratedStatsPeriodStartDate = $requestedIntegratedStatsStartDate;
        $integratedStatsPeriodEndDate = $requestedIntegratedStatsEndDate;
        $integratedStatsSelectedDate = $requestedIntegratedStatsStartDate;
    }

    $integratedStatsRestaurantMap = [];
    foreach (profitRestaurantOptions($appDb) as $restaurantOption) {
        $restaurantName = trim((string) ($restaurantOption['restaurant_name'] ?? ''));
        if ($restaurantName !== '') {
            $integratedStatsRestaurantMap[$restaurantName] = true;
        }
    }
    foreach (['app_purchase_ledger_entries', 'app_expense_entries'] as $sourceTable) {
        $sourceResult = $appDb->query("SELECT DISTINCT restaurant_name FROM {$sourceTable} WHERE restaurant_name <> '' ORDER BY restaurant_name");
        if ($sourceResult) {
            while ($sourceRow = $sourceResult->fetch_assoc()) {
                $restaurantName = trim((string) ($sourceRow['restaurant_name'] ?? ''));
                if ($restaurantName !== '') {
                    $integratedStatsRestaurantMap[$restaurantName] = true;
                }
            }
            $sourceResult->free();
        }
    }
    $integratedStatsRestaurantNames = array_keys($integratedStatsRestaurantMap);
    sort($integratedStatsRestaurantNames, SORT_NATURAL);
    $integratedStatsRestaurantOptions = array_map(
        static fn (string $restaurantName): array => ['restaurant_name' => $restaurantName],
        $integratedStatsRestaurantNames
    );
    $requestedIntegratedStatsRestaurant = trim((string) ($_GET['integrated_stats_restaurant'] ?? 'all'));
    $integratedStatsRestaurant = $requestedIntegratedStatsRestaurant === 'all' || in_array($requestedIntegratedStatsRestaurant, $integratedStatsRestaurantNames, true)
        ? $requestedIntegratedStatsRestaurant
        : 'all';

    foreach (['week', 'day', 'month'] as $periodMode) {
        $integratedStatsPeriodLinks[$periodMode] = '/?' . http_build_query([
            'page' => 'integrated-stats',
            'integrated_stats_period' => $periodMode,
            'integrated_stats_date' => $integratedStatsSelectedDate,
            'integrated_stats_restaurant' => $integratedStatsRestaurant,
        ]);
    }

    $integratedStatsShiftUnit = $integratedStatsPeriodMode === 'month' ? 'month' : ($integratedStatsPeriodMode === 'day' ? 'day' : 'days');
    $integratedStatsShiftAmount = $integratedStatsPeriodMode === 'week' ? 7 : 1;
    $integratedStatsPrevBasisDate = (new DateTimeImmutable($integratedStatsPeriodStartDate))
        ->modify('-' . $integratedStatsShiftAmount . ' ' . $integratedStatsShiftUnit)
        ->format('Y-m-d');
    $integratedStatsNextBasisDate = (new DateTimeImmutable($integratedStatsPeriodStartDate))
        ->modify('+' . $integratedStatsShiftAmount . ' ' . $integratedStatsShiftUnit)
        ->format('Y-m-d');
    $integratedStatsPrevPeriodLink = '/?' . http_build_query([
        'page' => 'integrated-stats',
        'integrated_stats_period' => $integratedStatsPeriodMode,
        'integrated_stats_date' => $integratedStatsPrevBasisDate,
        'integrated_stats_restaurant' => $integratedStatsRestaurant,
    ]);
    $integratedStatsNextPeriodLink = '/?' . http_build_query([
        'page' => 'integrated-stats',
        'integrated_stats_period' => $integratedStatsPeriodMode,
        'integrated_stats_date' => $integratedStatsNextBasisDate,
        'integrated_stats_restaurant' => $integratedStatsRestaurant,
    ]);

    $integratedStatsProfitRows = profitEstimateRows($appDb, $integratedStatsPeriodStartDate, $integratedStatsPeriodEndDate, $integratedStatsRestaurant);
    $integratedStatsProfitRowsByRestaurant = [];
    foreach ($integratedStatsProfitRows as $profitRow) {
        $restaurantName = (string) ($profitRow['restaurant_name'] ?? '');
        if ($restaurantName !== '') {
            $integratedStatsProfitRowsByRestaurant[$restaurantName] = $profitRow;
        }
    }

    $integratedStatsPurchaseRowsByRestaurant = [];
    $purchaseStatsStmt = $appDb->prepare(
        "SELECT
            restaurant_name,
            COALESCE(SUM(amount), 0) AS purchase_amount,
            COUNT(*) AS purchase_count,
            COUNT(DISTINCT vendor_name) AS vendor_count
         FROM app_purchase_ledger_entries
         WHERE purchase_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
         GROUP BY restaurant_name"
    );
    if ($purchaseStatsStmt) {
        $purchaseStatsStmt->bind_param('ssss', $integratedStatsPeriodStartDate, $integratedStatsPeriodEndDate, $integratedStatsRestaurant, $integratedStatsRestaurant);
        $purchaseStatsStmt->execute();
        $purchaseStatsResult = $purchaseStatsStmt->get_result();
        while ($purchaseRow = $purchaseStatsResult->fetch_assoc()) {
            $restaurantName = (string) ($purchaseRow['restaurant_name'] ?? '');
            if ($restaurantName !== '') {
                $integratedStatsPurchaseRowsByRestaurant[$restaurantName] = $purchaseRow;
            }
        }
        $purchaseStatsStmt->close();
    }

    $integratedStatsRestaurantKeys = array_unique(array_merge(
        array_keys($integratedStatsProfitRowsByRestaurant),
        array_keys($integratedStatsPurchaseRowsByRestaurant)
    ));
    sort($integratedStatsRestaurantKeys, SORT_NATURAL);
    foreach ($integratedStatsRestaurantKeys as $restaurantName) {
        $profitRow = $integratedStatsProfitRowsByRestaurant[$restaurantName] ?? [];
        $purchaseRow = $integratedStatsPurchaseRowsByRestaurant[$restaurantName] ?? [];
        $salesAmount = (float) ($profitRow['sales_amount'] ?? 0);
        $foodCostAmount = (float) ($profitRow['food_cost_amount'] ?? 0);
        $laborCostAmount = (float) ($profitRow['labor_cost_amount'] ?? 0);
        $purchaseAmount = (float) ($purchaseRow['purchase_amount'] ?? 0);
        $expenseAmount = (float) ($profitRow['expense_amount'] ?? 0);
        $operatingCostAmount = $foodCostAmount + $laborCostAmount + $expenseAmount;
        $profitAmount = $salesAmount - $operatingCostAmount;
        $integratedStatsRows[] = [
            'restaurant_name' => $restaurantName,
            'sales_amount' => $salesAmount,
            'food_cost_amount' => $foodCostAmount,
            'food_cost_rate' => $salesAmount > 0 ? ($foodCostAmount / $salesAmount * 100) : 0.0,
            'labor_cost_amount' => $laborCostAmount,
            'labor_cost_rate' => $salesAmount > 0 ? ($laborCostAmount / $salesAmount * 100) : 0.0,
            'purchase_amount' => $purchaseAmount,
            'expense_amount' => $expenseAmount,
            'expense_rate' => $salesAmount > 0 ? ($expenseAmount / $salesAmount * 100) : 0.0,
            'total_amount' => $operatingCostAmount,
            'spending_rate' => $salesAmount > 0 ? ($operatingCostAmount / $salesAmount * 100) : 0.0,
            'profit_amount' => $profitAmount,
            'profit_rate' => $salesAmount > 0 ? ($profitAmount / $salesAmount * 100) : 0.0,
            'purchase_reference_rate' => $salesAmount > 0 ? ($purchaseAmount / $salesAmount * 100) : 0.0,
            'purchase_count' => (int) ($purchaseRow['purchase_count'] ?? 0),
            'expense_count' => (int) ($profitRow['expense_count'] ?? 0),
            'vendor_count' => (int) ($purchaseRow['vendor_count'] ?? 0),
        ];
        $integratedStatsMaxRowTotal = max($integratedStatsMaxRowTotal, $salesAmount, $operatingCostAmount, $purchaseAmount);
    }
    usort($integratedStatsRows, static function (array $left, array $right): int {
        return ((float) ($right['sales_amount'] ?? 0) <=> (float) ($left['sales_amount'] ?? 0))
            ?: strcmp((string) ($left['restaurant_name'] ?? ''), (string) ($right['restaurant_name'] ?? ''));
    });

    $integratedStatsSummary = [
        'sales_amount' => array_sum(array_map(static fn (array $row): float => (float) ($row['sales_amount'] ?? 0), $integratedStatsRows)),
        'food_cost_amount' => array_sum(array_map(static fn (array $row): float => (float) ($row['food_cost_amount'] ?? 0), $integratedStatsRows)),
        'labor_cost_amount' => array_sum(array_map(static fn (array $row): float => (float) ($row['labor_cost_amount'] ?? 0), $integratedStatsRows)),
        'purchase_amount' => array_sum(array_map(static fn (array $row): float => (float) ($row['purchase_amount'] ?? 0), $integratedStatsRows)),
        'expense_amount' => array_sum(array_map(static fn (array $row): float => (float) ($row['expense_amount'] ?? 0), $integratedStatsRows)),
        'purchase_count' => array_sum(array_map(static fn (array $row): int => (int) ($row['purchase_count'] ?? 0), $integratedStatsRows)),
        'expense_count' => array_sum(array_map(static fn (array $row): int => (int) ($row['expense_count'] ?? 0), $integratedStatsRows)),
    ];
    $integratedStatsSummary['total_amount'] = (float) $integratedStatsSummary['food_cost_amount'] + (float) $integratedStatsSummary['labor_cost_amount'] + (float) $integratedStatsSummary['expense_amount'];
    $integratedStatsSummary['spending_rate'] = (float) $integratedStatsSummary['sales_amount'] > 0
        ? ((float) $integratedStatsSummary['total_amount'] / (float) $integratedStatsSummary['sales_amount'] * 100)
        : 0.0;
    $integratedStatsSummary['food_cost_rate'] = (float) $integratedStatsSummary['sales_amount'] > 0
        ? ((float) $integratedStatsSummary['food_cost_amount'] / (float) $integratedStatsSummary['sales_amount'] * 100)
        : 0.0;
    $integratedStatsSummary['labor_cost_rate'] = (float) $integratedStatsSummary['sales_amount'] > 0
        ? ((float) $integratedStatsSummary['labor_cost_amount'] / (float) $integratedStatsSummary['sales_amount'] * 100)
        : 0.0;
    $integratedStatsSummary['expense_rate'] = (float) $integratedStatsSummary['sales_amount'] > 0
        ? ((float) $integratedStatsSummary['expense_amount'] / (float) $integratedStatsSummary['sales_amount'] * 100)
        : 0.0;
    $integratedStatsSummary['profit_amount'] = (float) $integratedStatsSummary['sales_amount'] - (float) $integratedStatsSummary['total_amount'];
    $integratedStatsSummary['profit_rate'] = (float) $integratedStatsSummary['sales_amount'] > 0
        ? ((float) $integratedStatsSummary['profit_amount'] / (float) $integratedStatsSummary['sales_amount'] * 100)
        : 0.0;
    $integratedStatsSummary['purchase_reference_rate'] = (float) $integratedStatsSummary['sales_amount'] > 0
        ? ((float) $integratedStatsSummary['purchase_amount'] / (float) $integratedStatsSummary['sales_amount'] * 100)
        : 0.0;

    $dailyPurchaseRows = [];
    $dailyPurchaseStmt = $appDb->prepare(
        "SELECT purchase_date AS stat_date, COALESCE(SUM(amount), 0) AS amount
         FROM app_purchase_ledger_entries
         WHERE purchase_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
         GROUP BY purchase_date"
    );
    if ($dailyPurchaseStmt) {
        $dailyPurchaseStmt->bind_param('ssss', $integratedStatsPeriodStartDate, $integratedStatsPeriodEndDate, $integratedStatsRestaurant, $integratedStatsRestaurant);
        $dailyPurchaseStmt->execute();
        $dailyPurchaseResult = $dailyPurchaseStmt->get_result();
        while ($dailyPurchaseRow = $dailyPurchaseResult->fetch_assoc()) {
            $statDate = (string) ($dailyPurchaseRow['stat_date'] ?? '');
            $dailyPurchaseRows[$statDate] = (float) ($dailyPurchaseRow['amount'] ?? 0);
        }
        $dailyPurchaseStmt->close();
    }

    $dailyExpenseRows = [];
    $dailyExpenseStmt = $appDb->prepare(
        "SELECT e.expense_date AS stat_date, COALESCE(SUM(e.amount), 0) AS amount
         FROM app_expense_entries e
         INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'include'
         WHERE e.expense_date BETWEEN ? AND ?
           AND (? = 'all' OR e.restaurant_name = ?)
         GROUP BY e.expense_date"
    );
    if ($dailyExpenseStmt) {
        $dailyExpenseStmt->bind_param('ssss', $integratedStatsPeriodStartDate, $integratedStatsPeriodEndDate, $integratedStatsRestaurant, $integratedStatsRestaurant);
        $dailyExpenseStmt->execute();
        $dailyExpenseResult = $dailyExpenseStmt->get_result();
        while ($dailyExpenseRow = $dailyExpenseResult->fetch_assoc()) {
            $statDate = (string) ($dailyExpenseRow['stat_date'] ?? '');
            $dailyExpenseRows[$statDate] = (float) ($dailyExpenseRow['amount'] ?? 0);
        }
        $dailyExpenseStmt->close();
    }
    $dailyDates = array_unique(array_merge(array_keys($dailyPurchaseRows), array_keys($dailyExpenseRows)));
    sort($dailyDates);
    foreach ($dailyDates as $statDate) {
        $purchaseAmount = (float) ($dailyPurchaseRows[$statDate] ?? 0);
        $expenseAmount = (float) ($dailyExpenseRows[$statDate] ?? 0);
        $totalAmount = $purchaseAmount + $expenseAmount;
        $integratedStatsDailyRows[] = [
            'stat_date' => $statDate,
            'purchase_amount' => $purchaseAmount,
            'expense_amount' => $expenseAmount,
            'total_amount' => $totalAmount,
        ];
        $integratedStatsMaxDailyTotal = max($integratedStatsMaxDailyTotal, $totalAmount);
    }

    $integratedStatsCategoryRows = [
        [
            'type' => '원가율',
            'label' => '추산 원가',
            'amount' => (float) ($integratedStatsSummary['food_cost_amount'] ?? 0),
            'rate' => (float) ($integratedStatsSummary['food_cost_rate'] ?? 0),
            'note' => '매출 대비 식자재 원가',
        ],
        [
            'type' => '급여',
            'label' => '급여/인건비',
            'amount' => (float) ($integratedStatsSummary['labor_cost_amount'] ?? 0),
            'rate' => (float) ($integratedStatsSummary['labor_cost_rate'] ?? 0),
            'note' => '근무기록 기준 급여',
        ],
        [
            'type' => '경비',
            'label' => '일반/고정 경비',
            'amount' => (float) ($integratedStatsSummary['expense_amount'] ?? 0),
            'rate' => (float) ($integratedStatsSummary['expense_rate'] ?? 0),
            'note' => number_format((int) ($integratedStatsSummary['expense_count'] ?? 0)) . '건 반영',
        ],
    ];
    foreach ($integratedStatsCategoryRows as $costMixRow) {
        $integratedStatsMaxCategoryTotal = max($integratedStatsMaxCategoryTotal, (float) ($costMixRow['amount'] ?? 0));
    }

    $expenseDetailRows = expenseRatioDetailRows($appDb, $integratedStatsPeriodStartDate, $integratedStatsPeriodEndDate, $integratedStatsRestaurant);

    $topPurchaseStmt = $appDb->prepare(
        "SELECT COALESCE(NULLIF(vendor_name, ''), '미등록 거래처') AS label, COALESCE(SUM(amount), 0) AS amount, COUNT(*) AS entry_count
         FROM app_purchase_ledger_entries
         WHERE purchase_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
         GROUP BY COALESCE(NULLIF(vendor_name, ''), '미등록 거래처')
         ORDER BY amount DESC
         LIMIT 12"
    );
    if ($topPurchaseStmt) {
        $topPurchaseStmt->bind_param('ssss', $integratedStatsPeriodStartDate, $integratedStatsPeriodEndDate, $integratedStatsRestaurant, $integratedStatsRestaurant);
        $topPurchaseStmt->execute();
        $topPurchaseResult = $topPurchaseStmt->get_result();
        while ($topPurchaseRow = $topPurchaseResult->fetch_assoc()) {
            $integratedStatsTopRows[] = [
                'type' => '구매 참고',
                'label' => (string) ($topPurchaseRow['label'] ?? '미등록 거래처'),
                'amount' => (float) ($topPurchaseRow['amount'] ?? 0),
                'entry_count' => (int) ($topPurchaseRow['entry_count'] ?? 0),
            ];
        }
        $topPurchaseStmt->close();
    }
    usort($integratedStatsTopRows, static fn (array $left, array $right): int => (float) ($right['amount'] ?? 0) <=> (float) ($left['amount'] ?? 0));
    $integratedStatsTopRows = array_slice($integratedStatsTopRows, 0, 12);

    $integratedStatsRangeSub = $integratedStatsPeriodLabel . ' · ' . $integratedStatsPeriodStartDate . ($integratedStatsPeriodStartDate === $integratedStatsPeriodEndDate ? '' : ' ~ ' . $integratedStatsPeriodEndDate);
    $integratedStatsDisplayRange = str_replace('-', '.', $integratedStatsPeriodStartDate) . ($integratedStatsPeriodStartDate === $integratedStatsPeriodEndDate ? '' : ' ~ ' . str_replace('-', '.', $integratedStatsPeriodEndDate));
    $metricCards = [
        ['label' => '매출', 'value' => number_format((float) ($integratedStatsSummary['sales_amount'] ?? 0)) . '원', 'note' => $integratedStatsRangeSub],
        ['label' => '원가율', 'value' => rtrim(rtrim(number_format((float) ($integratedStatsSummary['food_cost_rate'] ?? 0), 1), '0'), '.') . '%', 'note' => number_format((float) ($integratedStatsSummary['food_cost_amount'] ?? 0)) . '원'],
        ['label' => '급여', 'value' => number_format((float) ($integratedStatsSummary['labor_cost_amount'] ?? 0)) . '원', 'note' => rtrim(rtrim(number_format((float) ($integratedStatsSummary['labor_cost_rate'] ?? 0), 1), '0'), '.') . '%'],
        ['label' => '경비', 'value' => number_format((float) ($integratedStatsSummary['expense_amount'] ?? 0)) . '원', 'note' => rtrim(rtrim(number_format((float) ($integratedStatsSummary['expense_rate'] ?? 0), 1), '0'), '.') . '%'],
    ];
}

if ($pageKey === 'hr-settings' && $appDb instanceof mysqli) {
    ensureHrSettingTables($appDb);

    $result = $appDb->query(
        "SELECT setting_key, setting_group, label, description, is_enabled, sort_order
         FROM app_hr_settings
         ORDER BY sort_order, id"
    );
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $hrSettingRows[] = $row;
            $hrSettingRowsByGroup[(string) $row['setting_group']][] = $row;
        }
        $result->free();
    }

    $historyResult = $appDb->query(
        "SELECT setting_key, setting_group, label, is_enabled, effective_date, memo, created_at
         FROM app_hr_allowance_setting_history
         ORDER BY effective_date DESC, id DESC
         LIMIT 80"
    );
    if ($historyResult) {
        while ($row = $historyResult->fetch_assoc()) {
            $hrAllowanceSettingHistoryRows[] = $row;
        }
        $historyResult->free();
    }

    $presetResult = $appDb->query(
        "SELECT id, preset_name, employment_type, salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary,
                effective_date, allowance_name, allowance_amount, memo, sort_order, is_active
         FROM app_hr_pay_presets
         ORDER BY sort_order, preset_name, id"
    );
    if ($presetResult) {
        while ($row = $presetResult->fetch_assoc()) {
            $hrPayPresetRows[] = $row;
        }
        $presetResult->free();
    }

    $editPresetId = max(0, (int) ($_GET['edit_pay_preset'] ?? 0));
    if ($editPresetId > 0) {
        $stmt = $appDb->prepare(
            'SELECT id, preset_name, employment_type, salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary,
                    effective_date, allowance_name, allowance_amount, memo, sort_order, is_active
             FROM app_hr_pay_presets
             WHERE id = ?
             LIMIT 1'
        );
        if ($stmt) {
            $stmt->bind_param('i', $editPresetId);
            $stmt->execute();
            $editHrPayPreset = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }

    $enabledCount = 0;
    $payrollCount = 0;
    $disabledCount = 0;
    foreach ($hrSettingRows as $settingRow) {
        if ((int) $settingRow['is_enabled'] === 1) {
            $enabledCount++;
        } else {
            $disabledCount++;
        }
        if (in_array((string) $settingRow['setting_group'], ['payroll', 'payroll_allowance'], true)) {
            $payrollCount++;
        }
    }

    $metricCards = [
        [
            'label' => '전체 항목',
            'value' => number_format(count($hrSettingRows)) . '개',
            'note' => '인사/근태/급여 설정',
        ],
        [
            'label' => '사용 항목',
            'value' => number_format($enabledCount) . '개',
            'note' => '현재 켜진 기능',
        ],
        [
            'label' => '급여 항목',
            'value' => number_format($payrollCount) . '개',
            'note' => '급여 계산 관련',
        ],
        [
            'label' => '미사용 항목',
            'value' => number_format($disabledCount) . '개',
            'note' => '추후 적용 후보',
        ],
    ];
}

if (in_array($pageKey, $hrDataPages, true) && $appDb instanceof mysqli) {
    ensureHrWorkTables($appDb);
    ensureHrSettingTables($appDb);

    $allowanceEnabledResult = $appDb->query(
        "SELECT COUNT(*) AS enabled_count
         FROM app_hr_settings
         WHERE setting_group = 'payroll_allowance'
           AND setting_key LIKE 'allowance_%'
           AND is_enabled = 1"
    );
    if ($allowanceEnabledResult) {
        $allowanceEnabledRow = $allowanceEnabledResult->fetch_assoc() ?: [];
        $hrAllowanceEnabled = (int) ($allowanceEnabledRow['enabled_count'] ?? 0) > 0;
        $allowanceEnabledResult->free();
    }

    $importResult = $appDb->query(
        "SELECT id, original_filename, source_sheet, restaurant_name, period_start, period_end, row_count, imported_at
         FROM app_hr_import_batches
         ORDER BY imported_at DESC, id DESC
         LIMIT 24"
    );
    if ($importResult) {
        while ($row = $importResult->fetch_assoc()) {
            $hrImportRows[] = $row;
        }
        $importResult->free();
    }

    $restaurantResult = $appDb->query(
        "SELECT restaurant_name, COUNT(*) AS record_count
         FROM app_hr_work_records
         WHERE restaurant_name <> ''
         GROUP BY restaurant_name
         ORDER BY restaurant_name"
    );
    if ($restaurantResult) {
        while ($row = $restaurantResult->fetch_assoc()) {
            $hrRestaurantOptions[] = $row;
        }
        $restaurantResult->free();
    }

    $latestWorkDate = date('Y-m-d');
    $dateBoundsResult = $appDb->query(
        "SELECT MIN(work_date) AS first_date, MAX(work_date) AS last_date
         FROM app_hr_work_records
         WHERE work_date IS NOT NULL"
    );
    if ($dateBoundsResult) {
        $dateBounds = $dateBoundsResult->fetch_assoc() ?: [];
        if (!empty($dateBounds['last_date'])) {
            $latestWorkDate = (string) $dateBounds['last_date'];
        }
        $dateBoundsResult->free();
    }

    $parseHrDate = static function (mixed $value): ?string {
        $date = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        try {
            return (new DateTimeImmutable($date))->format('Y-m-d');
        } catch (Exception) {
            return null;
        }
    };

    $defaultHrMode = in_array($pageKey, ['attendance', 'payroll'], true) ? 'week' : 'month';
    $requestedHrMode = (string) ($_GET['hr_period'] ?? $defaultHrMode);
    $hrFilterMode = in_array($requestedHrMode, ['day', 'week', 'month', 'custom'], true) ? $requestedHrMode : $defaultHrMode;
    $requestedStartDate = $parseHrDate($_GET['start_date'] ?? null);
    $requestedEndDate = $parseHrDate($_GET['end_date'] ?? null);
    $baseHrDate = $requestedEndDate ?: ($requestedStartDate ?: $latestWorkDate);
    if ($hrFilterMode === 'week' && $requestedStartDate) {
        $baseHrDate = $requestedStartDate;
    }
    $baseHrDateObject = new DateTimeImmutable($baseHrDate);
    $makeSundayWeekRange = static function (DateTimeImmutable $baseDate): array {
        $weekStart = $baseDate->modify('-' . (int) $baseDate->format('w') . ' days');
        return [$weekStart, $weekStart->modify('+6 days')];
    };

    if ($hrFilterMode === 'day') {
        $hrFilterStartDate = $baseHrDateObject->format('Y-m-d');
        $hrFilterEndDate = $hrFilterStartDate;
    } elseif ($hrFilterMode === 'week') {
        [$weekStart, $weekEnd] = $makeSundayWeekRange($baseHrDateObject);
        $hrFilterStartDate = $weekStart->format('Y-m-d');
        $hrFilterEndDate = $weekEnd->format('Y-m-d');
    } elseif ($hrFilterMode === 'month') {
        $hrFilterStartDate = $baseHrDateObject->modify('first day of this month')->format('Y-m-d');
        $hrFilterEndDate = $baseHrDateObject->modify('last day of this month')->format('Y-m-d');
    } else {
        $hrFilterStartDate = $requestedStartDate ?: $baseHrDateObject->modify('first day of this month')->format('Y-m-d');
        $hrFilterEndDate = $requestedEndDate ?: $baseHrDateObject->format('Y-m-d');
    }
    if (strcmp($hrFilterStartDate, $hrFilterEndDate) > 0) {
        [$hrFilterStartDate, $hrFilterEndDate] = [$hrFilterEndDate, $hrFilterStartDate];
    }

    $allowedHrRestaurants = array_column($hrRestaurantOptions, 'restaurant_name');
    $hrFilterRestaurant = (string) ($_GET['hr_restaurant'] ?? 'all');
    if ($hrFilterRestaurant !== 'all' && !in_array($hrFilterRestaurant, $allowedHrRestaurants, true)) {
        $hrFilterRestaurant = 'all';
    }

    $makeHrPeriodLink = static function (string $mode, string $baseDate, string $restaurant, string $pageKey) use ($makeSundayWeekRange): string {
        $base = new DateTimeImmutable($baseDate);
        if ($mode === 'day') {
            $start = $base->format('Y-m-d');
            $end = $start;
        } elseif ($mode === 'week') {
            [$weekStart, $weekEnd] = $makeSundayWeekRange($base);
            $start = $weekStart->format('Y-m-d');
            $end = $weekEnd->format('Y-m-d');
        } else {
            $start = $base->modify('first day of this month')->format('Y-m-d');
            $end = $base->modify('last day of this month')->format('Y-m-d');
        }

        return '/?' . http_build_query([
            'page' => $pageKey,
            'hr_period' => $mode,
            'start_date' => $start,
            'end_date' => $end,
            'hr_restaurant' => $restaurant,
        ]);
    };
    $hrPeriodLinks = [
        'day' => $makeHrPeriodLink('day', $baseHrDate, $hrFilterRestaurant, $pageKey),
        'week' => $makeHrPeriodLink('week', $baseHrDate, $hrFilterRestaurant, $pageKey),
        'month' => $makeHrPeriodLink('month', $baseHrDate, $hrFilterRestaurant, $pageKey),
    ];

    $makeHrRangeLink = static function (string $startDate, string $endDate, string $mode, string $restaurant, string $pageKey): string {
        return '/?' . http_build_query([
            'page' => $pageKey,
            'hr_period' => $mode,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'hr_restaurant' => $restaurant,
        ]);
    };
    $hrRangeStart = new DateTimeImmutable($hrFilterStartDate ?: $baseHrDate);
    $hrRangeEnd = new DateTimeImmutable($hrFilterEndDate ?: $baseHrDate);
    if ($hrFilterMode === 'day') {
        $prevStart = $hrRangeStart->modify('-1 day');
        $nextStart = $hrRangeStart->modify('+1 day');
        $hrPrevLink = $makeHrRangeLink($prevStart->format('Y-m-d'), $prevStart->format('Y-m-d'), 'day', $hrFilterRestaurant, $pageKey);
        $hrNextLink = $makeHrRangeLink($nextStart->format('Y-m-d'), $nextStart->format('Y-m-d'), 'day', $hrFilterRestaurant, $pageKey);
    } elseif ($hrFilterMode === 'month') {
        $prevMonth = $hrRangeStart->modify('first day of previous month');
        $nextMonth = $hrRangeStart->modify('first day of next month');
        $hrPrevLink = $makeHrRangeLink($prevMonth->format('Y-m-d'), $prevMonth->modify('last day of this month')->format('Y-m-d'), 'month', $hrFilterRestaurant, $pageKey);
        $hrNextLink = $makeHrRangeLink($nextMonth->format('Y-m-d'), $nextMonth->modify('last day of this month')->format('Y-m-d'), 'month', $hrFilterRestaurant, $pageKey);
    } else {
        $shiftDays = $hrFilterMode === 'week' ? 7 : max(1, $hrRangeStart->diff($hrRangeEnd)->days + 1);
        $prevStart = $hrRangeStart->modify("-{$shiftDays} days");
        $prevEnd = $hrRangeEnd->modify("-{$shiftDays} days");
        $nextStart = $hrRangeStart->modify("+{$shiftDays} days");
        $nextEnd = $hrRangeEnd->modify("+{$shiftDays} days");
        $hrPrevLink = $makeHrRangeLink($prevStart->format('Y-m-d'), $prevEnd->format('Y-m-d'), $hrFilterMode, $hrFilterRestaurant, $pageKey);
        $hrNextLink = $makeHrRangeLink($nextStart->format('Y-m-d'), $nextEnd->format('Y-m-d'), $hrFilterMode, $hrFilterRestaurant, $pageKey);
    }
    $hrModeLabel = ['day' => '일간', 'week' => '주간', 'month' => '월간', 'custom' => '지정기간'][$hrFilterMode] ?? '지정기간';
    $hrBasisLabel = $pageKey === 'schedule' ? '근무표 기준' : ($pageKey === 'payroll' ? '급여 기준' : ($pageKey === 'employee-stats' ? '직원 통계 기준' : '근태 기준'));
    $hrRangeTitle = $hrRangeStart->format('Y.m.d') . ' ~ ' . $hrRangeEnd->format('Y.m.d');
    $hrRangeSub = $hrModeLabel . ' ' . $hrBasisLabel . ' · ' . ($hrFilterRestaurant === 'all' ? '전체 업체' : $hrFilterRestaurant);

    $hrWhereSql = 'work_date IS NOT NULL AND work_date BETWEEN ? AND ?';
    $hrWhereTypes = 'ss';
    $hrWhereParams = [$hrFilterStartDate, $hrFilterEndDate];
    if ($hrFilterRestaurant !== 'all') {
        $hrWhereSql .= ' AND restaurant_name = ?';
        $hrWhereTypes .= 's';
        $hrWhereParams[] = $hrFilterRestaurant;
    }

    $summaryStmt = $appDb->prepare(
        "SELECT
            COUNT(*) AS record_count,
            COUNT(DISTINCT employee_code) AS employee_count,
            COUNT(DISTINCT work_date) AS work_day_count,
            COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
            COALESCE(SUM(overtime_minutes), 0) AS overtime_minutes,
            COALESCE(SUM(night_minutes), 0) AS night_minutes,
            COALESCE(SUM(holiday_minutes), 0) AS holiday_minutes,
            COALESCE(SUM(base_pay), 0) AS base_pay,
            COALESCE(SUM(overtime_pay + night_pay + holiday_pay + extra_allowance), 0) AS allowance_pay,
            COALESCE(SUM(total_pay), 0) AS total_pay,
            SUM(CASE WHEN scheduled_start_at IS NOT NULL AND clock_in_at IS NOT NULL AND clock_in_at > scheduled_start_at THEN 1 ELSE 0 END) AS late_count
         FROM app_hr_work_records
         WHERE {$hrWhereSql}"
    );
    if ($summaryStmt) {
        $summaryStmt->bind_param($hrWhereTypes, ...$hrWhereParams);
        $summaryStmt->execute();
        $hrSummary = $summaryStmt->get_result()->fetch_assoc() ?: [];
        $summaryStmt->close();
    }

    if ($pageKey === 'attendance') {
        $stmt = $appDb->prepare(
            "SELECT *
             FROM app_hr_work_records
             WHERE {$hrWhereSql}
             ORDER BY work_date DESC, clock_in_at DESC, employee_name, id
             LIMIT 500"
        );
    } elseif ($pageKey === 'schedule') {
        $stmt = $appDb->prepare(
            "SELECT
                *
             FROM app_hr_work_records
             WHERE {$hrWhereSql}
             ORDER BY work_date ASC, restaurant_name, scheduled_start_at, employee_name, id
             LIMIT 2000"
        );
    } elseif ($pageKey === 'employee-stats') {
        $stmt = $appDb->prepare(
            "SELECT
                employee_code,
                employee_name,
                GROUP_CONCAT(DISTINCT restaurant_name ORDER BY restaurant_name SEPARATOR ', ') AS restaurant_name,
                COUNT(DISTINCT work_date) AS work_days,
                COUNT(*) AS record_count,
                COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
                COALESCE(SUM(overtime_minutes), 0) AS overtime_minutes,
                COALESCE(SUM(night_minutes), 0) AS night_minutes,
                COALESCE(SUM(holiday_minutes), 0) AS holiday_minutes,
                COALESCE(SUM(base_pay), 0) AS base_pay,
                COALESCE(SUM(overtime_pay + night_pay + holiday_pay + extra_allowance), 0) AS allowance_pay,
                COALESCE(SUM(total_pay), 0) AS total_pay,
                SUM(CASE WHEN scheduled_start_at IS NOT NULL AND clock_in_at IS NOT NULL AND clock_in_at > scheduled_start_at THEN 1 ELSE 0 END) AS late_count,
                MIN(work_date) AS first_work_date,
                MAX(work_date) AS last_work_date
             FROM app_hr_work_records
             WHERE {$hrWhereSql}
             GROUP BY employee_code, employee_name
             ORDER BY total_pay DESC, total_minutes DESC, employee_name
             LIMIT 50"
        );
    } else {
        $stmt = $appDb->prepare(
            "SELECT
                employee_code,
                employee_name,
                restaurant_name,
                COUNT(DISTINCT work_date) AS work_days,
                COUNT(*) AS record_count,
                MAX(hourly_wage) AS hourly_wage,
                COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
                COALESCE(SUM(overtime_minutes), 0) AS overtime_minutes,
                COALESCE(SUM(night_minutes), 0) AS night_minutes,
                COALESCE(SUM(holiday_minutes), 0) AS holiday_minutes,
                COALESCE(SUM(base_pay), 0) AS base_pay,
                COALESCE(SUM(overtime_pay), 0) AS overtime_pay,
                COALESCE(SUM(night_pay), 0) AS night_pay,
                COALESCE(SUM(holiday_pay), 0) AS holiday_pay,
                COALESCE(SUM(extra_allowance), 0) AS extra_allowance,
                COALESCE(SUM(overtime_pay + night_pay + holiday_pay + extra_allowance), 0) AS allowance_pay,
                COALESCE(SUM(total_pay), 0) AS total_pay
             FROM app_hr_work_records
             WHERE {$hrWhereSql}
             GROUP BY employee_code, employee_name, restaurant_name
             ORDER BY restaurant_name, employee_name, employee_code
             LIMIT 500"
        );
    }
    if ($stmt) {
        $stmt->bind_param($hrWhereTypes, ...$hrWhereParams);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            if ($pageKey === 'employee-stats') {
                $employeeStatsRows[] = $row;
            } else {
                $hrWorkRows[] = $row;
            }
        }
        $stmt->close();
    }

    if ($pageKey === 'employee-stats') {
        $dailyStmt = $appDb->prepare(
            "SELECT
                work_date,
                COUNT(*) AS record_count,
                COUNT(DISTINCT employee_code) AS employee_count,
                COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
                COALESCE(SUM(total_pay), 0) AS total_pay
             FROM app_hr_work_records
             WHERE {$hrWhereSql}
             GROUP BY work_date
             ORDER BY work_date ASC
             LIMIT 120"
        );
        if ($dailyStmt) {
            $dailyStmt->bind_param($hrWhereTypes, ...$hrWhereParams);
            $dailyStmt->execute();
            $dailyResult = $dailyStmt->get_result();
            while ($row = $dailyResult->fetch_assoc()) {
                $employeeStatsDailyRows[] = $row;
            }
            $dailyStmt->close();
        }

        $dailyRowsByDate = [];
        foreach ($employeeStatsDailyRows as $dailyRow) {
            $dateKey = (string) ($dailyRow['work_date'] ?? '');
            if ($dateKey === '') {
                continue;
            }
            $dailyRowsByDate[$dateKey] = $dailyRow;
            if ((int) ($dailyRow['record_count'] ?? 0) > 0) {
                $employeeStatsHasDailyData = true;
            }
        }
        $employeeStatsDailyRows = [];
        $statsDayCursor = new DateTimeImmutable($hrFilterStartDate ?: $baseHrDate);
        $statsDayEnd = new DateTimeImmutable($hrFilterEndDate ?: $baseHrDate);
        while ($statsDayCursor <= $statsDayEnd) {
            $dateKey = $statsDayCursor->format('Y-m-d');
            $employeeStatsDailyRows[] = [
                'work_date' => $dateKey,
                'day_label' => $statsDayCursor->format('m.d'),
                'weekday_label' => ['일', '월', '화', '수', '목', '금', '토'][(int) $statsDayCursor->format('w')],
                'record_count' => (int) ($dailyRowsByDate[$dateKey]['record_count'] ?? 0),
                'employee_count' => (int) ($dailyRowsByDate[$dateKey]['employee_count'] ?? 0),
                'total_minutes' => (int) ($dailyRowsByDate[$dateKey]['total_minutes'] ?? 0),
                'total_pay' => (float) ($dailyRowsByDate[$dateKey]['total_pay'] ?? 0),
            ];
            $statsDayCursor = $statsDayCursor->modify('+1 day');
        }

        $restaurantStmt = $appDb->prepare(
            "SELECT
                restaurant_name,
                COUNT(*) AS record_count,
                COUNT(DISTINCT employee_code) AS employee_count,
                COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
                COALESCE(SUM(total_pay), 0) AS total_pay
             FROM app_hr_work_records
             WHERE {$hrWhereSql}
             GROUP BY restaurant_name
             ORDER BY total_pay DESC, total_minutes DESC
             LIMIT 12"
        );
        if ($restaurantStmt) {
            $restaurantStmt->bind_param($hrWhereTypes, ...$hrWhereParams);
            $restaurantStmt->execute();
            $restaurantResult = $restaurantStmt->get_result();
            while ($row = $restaurantResult->fetch_assoc()) {
                $employeeStatsRestaurantRows[] = $row;
            }
            $restaurantStmt->close();
        }

        foreach ($employeeStatsRows as $statsRow) {
            $employeeStatsMax['work_days'] = max($employeeStatsMax['work_days'], (int) ($statsRow['work_days'] ?? 0));
            $employeeStatsMax['record_count'] = max($employeeStatsMax['record_count'], (int) ($statsRow['record_count'] ?? 0));
            $employeeStatsMax['total_minutes'] = max($employeeStatsMax['total_minutes'], (int) ($statsRow['total_minutes'] ?? 0));
            $employeeStatsMax['total_pay'] = max($employeeStatsMax['total_pay'], (float) ($statsRow['total_pay'] ?? 0));
        }

        $employeeStatsEmployeeKey = static function (array $row): string {
            return (string) ($row['employee_code'] ?? '') . "\n" . (string) ($row['employee_name'] ?? '') . "\n" . (string) ($row['restaurant_name'] ?? '');
        };
        $employeeStatsRowsByKey = [];
        foreach ($employeeStatsRows as $statsRow) {
            $employeeStatsRowsByKey[$employeeStatsEmployeeKey($statsRow)] = [
                'employee_code' => (string) ($statsRow['employee_code'] ?? ''),
                'employee_name' => (string) (($statsRow['employee_name'] ?? '') ?: '-'),
                'restaurant_name' => (string) (($statsRow['restaurant_name'] ?? '') ?: '-'),
                'months' => [0.0, 0.0, 0.0],
                'month_minutes' => [0, 0, 0],
                'month_days' => [0, 0, 0],
                'year_ago' => 0.0,
                'year_ago_minutes' => 0,
                'year_ago_days' => 0,
                'current' => (float) ($statsRow['total_pay'] ?? 0),
            ];
        }
        $employeeStatsMonthBasis = (new DateTimeImmutable($hrFilterStartDate ?: $baseHrDate))->modify('first day of this month');
        $employeeStatsMonthRanges = [];
        for ($monthOffset = -2; $monthOffset <= 0; $monthOffset++) {
            $monthStart = $employeeStatsMonthBasis->modify(($monthOffset >= 0 ? '+' : '') . $monthOffset . ' months')->modify('first day of this month');
            $employeeStatsMonthRanges[] = [
                'label' => $monthStart->format('Y.m'),
                'start_date' => $monthStart->format('Y-m-d'),
                'end_date' => $monthStart->modify('last day of this month')->format('Y-m-d'),
            ];
        }
        $employeeStatsMonthCompareLabels = array_map(static fn (array $row): string => (string) ($row['label'] ?? '-'), $employeeStatsMonthRanges);
        $employeeStatsMonthQuery = static function (mysqli $db, string $startDate, string $endDate, string $restaurantName) {
            $where = 'work_date BETWEEN ? AND ?';
            $types = 'ss';
            $params = [$startDate, $endDate];
            if ($restaurantName !== 'all') {
                $where .= ' AND restaurant_name = ?';
                $types .= 's';
                $params[] = $restaurantName;
            }
            $stmt = $db->prepare(
                "SELECT
                    employee_code,
                    employee_name,
                    restaurant_name,
                    COUNT(DISTINCT work_date) AS work_days,
                    COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
                    COALESCE(SUM(total_pay), 0) AS total_pay
                 FROM app_hr_work_records
                 WHERE {$where}
                 GROUP BY employee_code, employee_name, restaurant_name"
            );
            if (!$stmt) {
                return [];
            }
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $rows = [];
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $stmt->close();
            return $rows;
        };
        foreach ($employeeStatsMonthRanges as $monthIndex => $monthRange) {
            foreach ($employeeStatsMonthQuery($appDb, (string) $monthRange['start_date'], (string) $monthRange['end_date'], $hrFilterRestaurant) as $monthRow) {
                $employeeKey = $employeeStatsEmployeeKey($monthRow);
                if (!isset($employeeStatsRowsByKey[$employeeKey])) {
                    $employeeStatsRowsByKey[$employeeKey] = [
                        'employee_code' => (string) ($monthRow['employee_code'] ?? ''),
                        'employee_name' => (string) (($monthRow['employee_name'] ?? '') ?: '-'),
                        'restaurant_name' => (string) (($monthRow['restaurant_name'] ?? '') ?: '-'),
                        'months' => [0.0, 0.0, 0.0],
                        'month_minutes' => [0, 0, 0],
                        'month_days' => [0, 0, 0],
                        'year_ago' => 0.0,
                        'year_ago_minutes' => 0,
                        'year_ago_days' => 0,
                        'current' => 0.0,
                    ];
                }
                $monthPay = (float) ($monthRow['total_pay'] ?? 0);
                $employeeStatsRowsByKey[$employeeKey]['months'][$monthIndex] = $monthPay;
                $employeeStatsRowsByKey[$employeeKey]['month_minutes'][$monthIndex] = (int) ($monthRow['total_minutes'] ?? 0);
                $employeeStatsRowsByKey[$employeeKey]['month_days'][$monthIndex] = (int) ($monthRow['work_days'] ?? 0);
                $employeeStatsMaxMonthPay = max($employeeStatsMaxMonthPay, $monthPay);
            }
        }
        $employeeStatsYearAgoStart = $employeeStatsMonthBasis->modify('-1 year')->modify('first day of this month');
        $employeeStatsYearAgoEnd = $employeeStatsYearAgoStart->modify('last day of this month');
        $employeeStatsYearAgoLabel = $employeeStatsYearAgoStart->format('Y.m');
        foreach ($employeeStatsMonthQuery($appDb, $employeeStatsYearAgoStart->format('Y-m-d'), $employeeStatsYearAgoEnd->format('Y-m-d'), $hrFilterRestaurant) as $yearAgoRow) {
            $employeeKey = $employeeStatsEmployeeKey($yearAgoRow);
            if (!isset($employeeStatsRowsByKey[$employeeKey])) {
                continue;
            }
            $yearAgoPay = (float) ($yearAgoRow['total_pay'] ?? 0);
            $employeeStatsRowsByKey[$employeeKey]['year_ago'] = $yearAgoPay;
            $employeeStatsRowsByKey[$employeeKey]['year_ago_minutes'] = (int) ($yearAgoRow['total_minutes'] ?? 0);
            $employeeStatsRowsByKey[$employeeKey]['year_ago_days'] = (int) ($yearAgoRow['work_days'] ?? 0);
            $employeeStatsMaxMonthPay = max($employeeStatsMaxMonthPay, $yearAgoPay);
        }
        $employeeStatsMonthCompareRows = array_values($employeeStatsRowsByKey);
        usort($employeeStatsMonthCompareRows, static function (array $left, array $right): int {
            $compare = (float) ($right['current'] ?? 0) <=> (float) ($left['current'] ?? 0);
            return $compare !== 0 ? $compare : strcmp((string) ($left['employee_name'] ?? ''), (string) ($right['employee_name'] ?? ''));
        });
    }

    $selectedHrImportId = 0;
    if (false && $selectedHrImportId < 1 && $hrImportRows) {
        $selectedHrImportId = (int) $hrImportRows[0]['id'];
    }
    foreach ($hrImportRows as $importRow) {
        if ((int) $importRow['id'] === $selectedHrImportId) {
            $hrCurrentImport = $importRow;
            break;
        }
    }

    if ($selectedHrImportId > 0) {
        $summaryStmt = $appDb->prepare(
            "SELECT
                COUNT(*) AS record_count,
                COUNT(DISTINCT employee_code) AS employee_count,
                COUNT(DISTINCT work_date) AS work_day_count,
                COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
                COALESCE(SUM(overtime_minutes), 0) AS overtime_minutes,
                COALESCE(SUM(night_minutes), 0) AS night_minutes,
                COALESCE(SUM(holiday_minutes), 0) AS holiday_minutes,
                COALESCE(SUM(base_pay), 0) AS base_pay,
                COALESCE(SUM(overtime_pay + night_pay + holiday_pay + extra_allowance), 0) AS allowance_pay,
                COALESCE(SUM(total_pay), 0) AS total_pay,
                SUM(CASE WHEN scheduled_start_at IS NOT NULL AND clock_in_at IS NOT NULL AND clock_in_at > scheduled_start_at THEN 1 ELSE 0 END) AS late_count
             FROM app_hr_work_records
             WHERE batch_id = ?"
        );
        if ($summaryStmt) {
            $summaryStmt->bind_param('i', $selectedHrImportId);
            $summaryStmt->execute();
            $hrSummary = $summaryStmt->get_result()->fetch_assoc() ?: [];
            $summaryStmt->close();
        }

        if ($pageKey === 'attendance') {
            $stmt = $appDb->prepare(
                "SELECT *
                 FROM app_hr_work_records
                 WHERE batch_id = ?
                 ORDER BY work_date DESC, clock_in_at DESC, employee_name, id
                 LIMIT 500"
            );
            if ($stmt) {
                $stmt->bind_param('i', $selectedHrImportId);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $hrWorkRows[] = $row;
                }
                $stmt->close();
            }
        } elseif ($pageKey === 'schedule') {
            $stmt = $appDb->prepare(
                "SELECT
                    work_date,
                    restaurant_name,
                    COUNT(*) AS shift_count,
                    COUNT(DISTINCT employee_code) AS employee_count,
                    MIN(scheduled_start_at) AS first_start,
                    MAX(scheduled_end_at) AS last_end,
                    COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
                    COALESCE(SUM(total_pay), 0) AS total_pay
                 FROM app_hr_work_records
                 WHERE batch_id = ?
                 GROUP BY work_date, restaurant_name
                 ORDER BY work_date DESC, restaurant_name
                 LIMIT 500"
            );
            if ($stmt) {
                $stmt->bind_param('i', $selectedHrImportId);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $hrWorkRows[] = $row;
                }
                $stmt->close();
            }
        } else {
            $stmt = $appDb->prepare(
                "SELECT
                    employee_code,
                    employee_name,
                    restaurant_name,
                    COUNT(DISTINCT work_date) AS work_days,
                    COUNT(*) AS record_count,
                    MAX(hourly_wage) AS hourly_wage,
                    COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
                    COALESCE(SUM(overtime_minutes), 0) AS overtime_minutes,
                    COALESCE(SUM(night_minutes), 0) AS night_minutes,
                    COALESCE(SUM(holiday_minutes), 0) AS holiday_minutes,
                    COALESCE(SUM(base_pay), 0) AS base_pay,
                    COALESCE(SUM(overtime_pay + night_pay + holiday_pay + extra_allowance), 0) AS allowance_pay,
                    COALESCE(SUM(total_pay), 0) AS total_pay
                 FROM app_hr_work_records
                 WHERE batch_id = ?
                 GROUP BY employee_code, employee_name, restaurant_name
                 ORDER BY restaurant_name, employee_name, employee_code
                 LIMIT 500"
            );
            if ($stmt) {
                $stmt->bind_param('i', $selectedHrImportId);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $hrWorkRows[] = $row;
                }
                $stmt->close();
            }
        }
    }

    if ($pageKey === 'payroll') {
        $payrollSortMap = [
            'employee' => static fn(array $row): string => (string) ($row['employee_name'] ?? ''),
            'work' => static fn(array $row): int => (int) ($row['work_days'] ?? 0) * 100000 + (int) ($row['total_minutes'] ?? 0),
            'base' => static fn(array $row): float => (float) ($row['base_pay'] ?? 0),
            'total' => static fn(array $row): float => (float) ($row['total_pay'] ?? 0),
        ];
        if ($hrAllowanceEnabled) {
            $payrollSortMap = array_slice($payrollSortMap, 0, 3, true)
                + ['allowance' => static fn(array $row): float => (float) ($row['allowance_pay'] ?? 0)]
                + array_slice($payrollSortMap, 3, null, true);
        }
        $requestedPayrollSort = (string) ($_GET['payroll_sort'] ?? 'employee');
        $payrollSortKey = array_key_exists($requestedPayrollSort, $payrollSortMap) ? $requestedPayrollSort : 'employee';
        $payrollSortDir = (string) ($_GET['payroll_dir'] ?? ($payrollSortKey === 'employee' ? 'asc' : 'desc'));
        $payrollSortDir = $payrollSortDir === 'desc' ? 'desc' : 'asc';
        usort($hrWorkRows, static function (array $a, array $b) use ($payrollSortMap, $payrollSortKey, $payrollSortDir): int {
            $valueA = $payrollSortMap[$payrollSortKey]($a);
            $valueB = $payrollSortMap[$payrollSortKey]($b);
            $compare = $valueA <=> $valueB;
            if ($compare === 0) {
                $compare = [(string) ($a['restaurant_name'] ?? ''), (string) ($a['employee_name'] ?? ''), (string) ($a['employee_code'] ?? '')]
                    <=> [(string) ($b['restaurant_name'] ?? ''), (string) ($b['employee_name'] ?? ''), (string) ($b['employee_code'] ?? '')];
            }

            return $payrollSortDir === 'desc' ? -$compare : $compare;
        });
        foreach (array_keys($payrollSortMap) as $sortKey) {
            $nextSortDir = $payrollSortKey === $sortKey && $payrollSortDir === 'asc' ? 'desc' : 'asc';
            $payrollSortLinks[$sortKey] = '/?' . http_build_query([
                'page' => 'payroll',
                'hr_period' => $hrFilterMode,
                'start_date' => $hrFilterStartDate,
                'end_date' => $hrFilterEndDate,
                'hr_restaurant' => $hrFilterRestaurant,
                'payroll_sort' => $sortKey,
                'payroll_dir' => $nextSortDir,
            ]);
        }
    }

    if ($pageKey === 'attendance') {
        $metricCards = [
            ['label' => '근태기록', 'value' => number_format((int) ($hrSummary['record_count'] ?? 0)) . '건', 'note' => $hrCurrentImport ? '업로드 기준' : '엑셀 업로드 필요'],
            ['label' => '직원', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명', 'note' => '사원번호 기준'],
            ['label' => '근무시간', 'value' => hrFormatMinutes((int) ($hrSummary['total_minutes'] ?? 0)), 'note' => '시급계산단위 우선'],
            ['label' => '지각', 'value' => number_format((int) ($hrSummary['late_count'] ?? 0)) . '건', 'note' => '예정 시작 대비'],
        ];
    } elseif ($pageKey === 'schedule') {
        $metricCards = [
            ['label' => '근무일', 'value' => number_format((int) ($hrSummary['work_day_count'] ?? 0)) . '일', 'note' => '업로드 기간'],
            ['label' => '근무표', 'value' => number_format((int) ($hrSummary['record_count'] ?? 0)) . '건', 'note' => '일자별 배치'],
            ['label' => '투입직원', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명', 'note' => '중복 제외'],
            ['label' => '실근무', 'value' => hrFormatMinutes((int) ($hrSummary['total_minutes'] ?? 0)), 'note' => '근태 연동'],
        ];
    } elseif ($pageKey === 'employee-stats') {
        $metricCards = [
            ['label' => '통계 직원', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명', 'note' => '사원번호 기준'],
            ['label' => '출근 기록', 'value' => number_format((int) ($hrSummary['record_count'] ?? 0)) . '건', 'note' => '근무 기록 합계'],
            ['label' => '총 근무시간', 'value' => hrFormatMinutes((int) ($hrSummary['total_minutes'] ?? 0)), 'note' => '시급계산단위 우선'],
            ['label' => '급여 합계', 'value' => number_format((float) ($hrSummary['total_pay'] ?? 0)) . '원', 'note' => '기간 내 총 급여'],
        ];
    } else {
        $metricCards = [
            ['label' => '급여대상', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명', 'note' => '사원번호 기준'],
            ['label' => '총 급여', 'value' => number_format((float) ($hrSummary['total_pay'] ?? 0)) . '원', 'note' => '엑셀 총 급여 합계'],
            ['label' => '기본급', 'value' => number_format((float) ($hrSummary['base_pay'] ?? 0)) . '원', 'note' => '기본 급여 합계'],
        ];
        if ($hrAllowanceEnabled) {
            $metricCards[] = ['label' => '수당', 'value' => number_format((float) ($hrSummary['allowance_pay'] ?? 0)) . '원', 'note' => '연장/야간/휴일/추가'];
        }
    }

    $hrMetricNote = $hrFilterStartDate . ' ~ ' . $hrFilterEndDate;
    $hrRestaurantNote = $hrFilterRestaurant === 'all' ? '전체 업체' : $hrFilterRestaurant;
    if ($pageKey === 'attendance') {
        $metricCards = [
            ['label' => '근태기록', 'value' => number_format((int) ($hrSummary['record_count'] ?? 0)) . '건', 'note' => $hrMetricNote],
            ['label' => '직원', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명', 'note' => $hrRestaurantNote],
            ['label' => '근무시간', 'value' => hrFormatMinutes((int) ($hrSummary['total_minutes'] ?? 0)), 'note' => '시급계산단위 우선'],
            ['label' => '지각', 'value' => number_format((int) ($hrSummary['late_count'] ?? 0)) . '건', 'note' => '예정 시작 대비'],
        ];
    } elseif ($pageKey === 'schedule') {
        $metricCards = [
            ['label' => '근무일', 'value' => number_format((int) ($hrSummary['work_day_count'] ?? 0)) . '일', 'note' => $hrMetricNote],
            ['label' => '근무건', 'value' => number_format((int) ($hrSummary['record_count'] ?? 0)) . '건', 'note' => $hrRestaurantNote],
            ['label' => '투입직원', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명', 'note' => '중복 제외'],
            ['label' => '실근무', 'value' => hrFormatMinutes((int) ($hrSummary['total_minutes'] ?? 0)), 'note' => '근태 연동'],
        ];
    } elseif ($pageKey === 'employee-stats') {
        $metricCards = [
            ['label' => '통계 직원', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명', 'note' => $hrMetricNote],
            ['label' => '출근 기록', 'value' => number_format((int) ($hrSummary['record_count'] ?? 0)) . '건', 'note' => $hrRestaurantNote],
            ['label' => '총 근무시간', 'value' => hrFormatMinutes((int) ($hrSummary['total_minutes'] ?? 0)), 'note' => '시급계산단위 우선'],
            ['label' => '급여 합계', 'value' => number_format((float) ($hrSummary['total_pay'] ?? 0)) . '원', 'note' => '기간 내 총 급여'],
        ];
    } else {
        $metricCards = [
            ['label' => '급여대상', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명', 'note' => $hrMetricNote],
            ['label' => '총 급여', 'value' => number_format((float) ($hrSummary['total_pay'] ?? 0)) . '원', 'note' => $hrRestaurantNote],
            ['label' => '기본급', 'value' => number_format((float) ($hrSummary['base_pay'] ?? 0)) . '원', 'note' => '기본 급여 합계'],
        ];
        if ($hrAllowanceEnabled) {
            $metricCards[] = ['label' => '수당', 'value' => number_format((float) ($hrSummary['allowance_pay'] ?? 0)) . '원', 'note' => '연장/야간/휴일/추가'];
        }
    }
    if ($pageKey === 'schedule') {
        $scheduleLiveCards = [
            ['tone' => 'l1', 'icon' => 'calendar', 'value' => (string) ($metricCards[0]['value'] ?? '-'), 'unit' => '', 'label' => (string) ($metricCards[0]['label'] ?? '')],
            ['tone' => 'l2', 'icon' => 'clock', 'value' => (string) ($metricCards[1]['value'] ?? '-'), 'unit' => '', 'label' => (string) ($metricCards[1]['label'] ?? '')],
            ['tone' => 'l3', 'icon' => 'users', 'value' => (string) ($metricCards[2]['value'] ?? '-'), 'unit' => '', 'label' => (string) ($metricCards[2]['label'] ?? '')],
            ['tone' => 'l4', 'icon' => 'calendar', 'value' => (string) ($metricCards[3]['value'] ?? '-'), 'unit' => '', 'label' => (string) ($metricCards[3]['label'] ?? '')],
        ];

        $scheduleRowsByDate = [];
        foreach ($hrWorkRows as $scheduleRow) {
            $scheduleDate = (string) ($scheduleRow['work_date'] ?? '');
            if ($scheduleDate === '') {
                continue;
            }
            $scheduleRowsByDate[$scheduleDate][] = $scheduleRow;
        }

        $calendarStart = new DateTimeImmutable($hrFilterStartDate ?: date('Y-m-01'));
        $calendarEnd = new DateTimeImmutable($hrFilterEndDate ?: $calendarStart->format('Y-m-t'));
        $startOffset = (int) $calendarStart->format('w');
        $endOffset = 6 - (int) $calendarEnd->format('w');
        $calendarCursor = $calendarStart->modify("-{$startOffset} days");
        $calendarLastDate = $calendarEnd->modify("+{$endOffset} days");
        $todayDate = date('Y-m-d');

        while ($calendarCursor <= $calendarLastDate) {
            $weekDays = [];
            for ($weekdayIndex = 0; $weekdayIndex < 7; $weekdayIndex++) {
                $dateKey = $calendarCursor->format('Y-m-d');
                $weekDays[] = [
                    'date' => $dateKey,
                    'day' => $calendarCursor->format('j'),
                    'weekday' => $hrScheduleCalendarWeekdays[(int) $calendarCursor->format('w')] ?? '',
                    'is_current_range' => $dateKey >= $hrFilterStartDate && $dateKey <= $hrFilterEndDate,
                    'is_today' => $dateKey === $todayDate,
                    'items' => $scheduleRowsByDate[$dateKey] ?? [],
                ];
                $calendarCursor = $calendarCursor->modify('+1 day');
            }
            $hrScheduleCalendarWeeks[] = $weekDays;
        }
    }

    if ($pageKey === 'attendance') {
        $weekdayLabels = ['일', '월', '화', '수', '목', '금', '토'];
        $attendanceStart = new DateTimeImmutable($hrFilterStartDate ?: date('Y-m-d'));
        $attendanceEnd = new DateTimeImmutable($hrFilterEndDate ?: $attendanceStart->format('Y-m-d'));
        $attendanceCursor = $attendanceStart;
        $todayDate = date('Y-m-d');

        while ($attendanceCursor <= $attendanceEnd) {
            $dateKey = $attendanceCursor->format('Y-m-d');
            $attendanceGridDays[] = [
                'date' => $dateKey,
                'name' => $weekdayLabels[(int) $attendanceCursor->format('w')],
                'label' => $attendanceCursor->format('n.j'),
                'is_today' => $dateKey === $todayDate,
                'is_sunday' => (int) $attendanceCursor->format('w') === 0,
                'is_saturday' => (int) $attendanceCursor->format('w') === 6,
            ];
            $attendanceCursor = $attendanceCursor->modify('+1 day');
        }

        $rangeDayCount = max(1, count($attendanceGridDays));
        $makeAttendanceLink = static function (string $startDate, string $endDate, string $mode, string $restaurant, string $pageKey): string {
            return '/?' . http_build_query([
                'page' => $pageKey,
                'hr_period' => $mode,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'hr_restaurant' => $restaurant,
            ]);
        };
        if ($hrFilterMode === 'day') {
            $prevStart = $attendanceStart->modify('-1 day');
            $nextStart = $attendanceStart->modify('+1 day');
            $attendancePrevLink = $makeAttendanceLink($prevStart->format('Y-m-d'), $prevStart->format('Y-m-d'), 'day', $hrFilterRestaurant, $pageKey);
            $attendanceNextLink = $makeAttendanceLink($nextStart->format('Y-m-d'), $nextStart->format('Y-m-d'), 'day', $hrFilterRestaurant, $pageKey);
        } elseif ($hrFilterMode === 'month') {
            $prevMonth = $attendanceStart->modify('first day of previous month');
            $nextMonth = $attendanceStart->modify('first day of next month');
            $attendancePrevLink = $makeAttendanceLink($prevMonth->format('Y-m-d'), $prevMonth->modify('last day of this month')->format('Y-m-d'), 'month', $hrFilterRestaurant, $pageKey);
            $attendanceNextLink = $makeAttendanceLink($nextMonth->format('Y-m-d'), $nextMonth->modify('last day of this month')->format('Y-m-d'), 'month', $hrFilterRestaurant, $pageKey);
        } else {
            $shiftDays = $hrFilterMode === 'week' ? 7 : $rangeDayCount;
            $prevStart = $attendanceStart->modify("-{$shiftDays} days");
            $prevEnd = $attendanceEnd->modify("-{$shiftDays} days");
            $nextStart = $attendanceStart->modify("+{$shiftDays} days");
            $nextEnd = $attendanceEnd->modify("+{$shiftDays} days");
            $attendancePrevLink = $makeAttendanceLink($prevStart->format('Y-m-d'), $prevEnd->format('Y-m-d'), $hrFilterMode, $hrFilterRestaurant, $pageKey);
            $attendanceNextLink = $makeAttendanceLink($nextStart->format('Y-m-d'), $nextEnd->format('Y-m-d'), $hrFilterMode, $hrFilterRestaurant, $pageKey);
        }

        $attendanceModeLabel = ['day' => '일간', 'week' => '주간', 'month' => '월간', 'custom' => '지정기간'][$hrFilterMode] ?? '지정기간';
        $attendanceRangeTitle = $attendanceStart->format('Y.m.d') . ' ~ ' . $attendanceEnd->format('Y.m.d');
        $attendanceRangeSub = $attendanceModeLabel . ' 근태 기준 · ' . ($hrFilterRestaurant === 'all' ? '전체 업체' : $hrFilterRestaurant);
        $attendanceDateKeys = array_fill_keys(array_column($attendanceGridDays, 'date'), true);
        $attendanceWorkingNow = 0;
        $attendanceTodayClockIn = 0;
        $nowDateTime = date('Y-m-d H:i:s');

        foreach ($hrWorkRows as $workRow) {
            $workDate = (string) ($workRow['work_date'] ?? '');
            if ($workDate === '' || !isset($attendanceDateKeys[$workDate])) {
                continue;
            }

            $employeeCode = (string) ($workRow['employee_code'] ?? '');
            $restaurantName = (string) ($workRow['restaurant_name'] ?? '');
            $rowKey = $employeeCode . '|' . $restaurantName;
            if (!isset($attendanceEmployeeRows[$rowKey])) {
                $attendanceEmployeeRows[$rowKey] = [
                    'employee_code' => $employeeCode,
                    'employee_name' => (string) ($workRow['employee_name'] ?? ''),
                    'restaurant_name' => $restaurantName,
                    'job_name' => (string) ($workRow['job_name'] ?? ''),
                    'initial' => mb_substr((string) ($workRow['employee_name'] ?? '?'), 0, 1),
                    'days' => [],
                    'total_minutes' => 0,
                    'total_pay' => 0.0,
                ];
            }

            $clockIn = (string) ($workRow['clock_in_at'] ?? '');
            $clockOut = (string) ($workRow['clock_out_at'] ?? '');
            $scheduledStart = (string) ($workRow['scheduled_start_at'] ?? '');
            $scheduledEnd = (string) ($workRow['scheduled_end_at'] ?? '');
            $workMinutes = (int) (($workRow['rounded_total_minutes'] ?? 0) ?: ($workRow['total_minutes'] ?? 0));
            $breakMinutes = (int) (($workRow['rounded_break_minutes'] ?? 0) ?: ($workRow['total_break_minutes'] ?? 0));
            $overtimeMinutes = (int) ($workRow['overtime_minutes'] ?? 0);
            $nightMinutes = (int) ($workRow['night_minutes'] ?? 0);
            $isLate = $scheduledStart !== '' && $clockIn !== '' && $clockIn > $scheduledStart;
            $isAbsent = $scheduledStart !== '' && $clockIn === '';
            $status = $isAbsent ? 'absent' : ($isLate ? 'late' : ($overtimeMinutes > 0 ? 'over' : 'normal'));

            if ($workDate === $todayDate && $clockIn !== '') {
                $attendanceTodayClockIn++;
                if ($clockIn <= $nowDateTime && ($clockOut === '' || $clockOut > $nowDateTime)) {
                    $attendanceWorkingNow++;
                }
            }

            $cell = $attendanceEmployeeRows[$rowKey]['days'][$workDate] ?? [
                'minutes' => 0,
                'break_minutes' => 0,
                'pay' => 0.0,
                'status' => 'normal',
                'clock_in' => '',
                'clock_out' => '',
                'scheduled_start' => '',
                'scheduled_end' => '',
                'overtime_minutes' => 0,
                'night_minutes' => 0,
            ];
            $cell['minutes'] += $workMinutes;
            $cell['break_minutes'] += $breakMinutes;
            $cell['pay'] += (float) ($workRow['total_pay'] ?? 0);
            $cell['overtime_minutes'] += $overtimeMinutes;
            $cell['night_minutes'] += $nightMinutes;
            $cell['clock_in'] = $cell['clock_in'] === '' || ($clockIn !== '' && $clockIn < $cell['clock_in']) ? $clockIn : $cell['clock_in'];
            $cell['clock_out'] = $cell['clock_out'] === '' || ($clockOut !== '' && $clockOut > $cell['clock_out']) ? $clockOut : $cell['clock_out'];
            $cell['scheduled_start'] = $cell['scheduled_start'] === '' || ($scheduledStart !== '' && $scheduledStart < $cell['scheduled_start']) ? $scheduledStart : $cell['scheduled_start'];
            $cell['scheduled_end'] = $cell['scheduled_end'] === '' || ($scheduledEnd !== '' && $scheduledEnd > $cell['scheduled_end']) ? $scheduledEnd : $cell['scheduled_end'];
            $statusRank = ['normal' => 1, 'over' => 2, 'late' => 3, 'absent' => 4];
            if (($statusRank[$status] ?? 0) > ($statusRank[$cell['status']] ?? 0)) {
                $cell['status'] = $status;
            }
            $attendanceEmployeeRows[$rowKey]['days'][$workDate] = $cell;
            $attendanceEmployeeRows[$rowKey]['total_minutes'] += $workMinutes;
            $attendanceEmployeeRows[$rowKey]['total_pay'] += (float) ($workRow['total_pay'] ?? 0);

            if ($status !== 'normal') {
                $attendanceAlerts[] = [
                    'type' => $status,
                    'name' => (string) ($workRow['employee_name'] ?? ''),
                    'date' => $workDate,
                    'desc' => $status === 'late'
                        ? '예정 ' . ($scheduledStart !== '' ? substr($scheduledStart, 11, 5) : '-') . ' / 출근 ' . ($clockIn !== '' ? substr($clockIn, 11, 5) : '-')
                        : ($status === 'over' ? '초과 ' . hrFormatMinutes($overtimeMinutes) : '출근 기록 없음'),
                    'tag' => $status === 'late' ? '지각' : ($status === 'over' ? '초과' : '미출근'),
                ];
            }
        }

        uasort($attendanceEmployeeRows, static function (array $a, array $b): int {
            return [$a['restaurant_name'], $a['employee_name'], $a['employee_code']] <=> [$b['restaurant_name'], $b['employee_name'], $b['employee_code']];
        });
        usort($attendanceAlerts, static fn(array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date']));
        $attendanceAlerts = array_slice($attendanceAlerts, 0, 8);
        $attendanceAlertCount = (int) ($hrSummary['late_count'] ?? 0);
        foreach ($attendanceEmployeeRows as $attendanceRow) {
            foreach ($attendanceRow['days'] as $dayCell) {
                if (($dayCell['status'] ?? 'normal') !== 'normal') {
                    $attendanceAlertCount++;
                }
            }
        }
        $attendanceAlertCount = count($attendanceAlerts) ?: (int) ($hrSummary['late_count'] ?? 0);

        $attendanceLiveCards = [
            ['tone' => 'l1', 'icon' => 'users', 'value' => number_format($attendanceWorkingNow), 'unit' => '명', 'label' => '현재 근무중', 'pulse' => true],
            ['tone' => 'l2', 'icon' => 'clock', 'value' => number_format((int) ($hrSummary['record_count'] ?? 0)), 'unit' => '건', 'label' => '선택기간 출근'],
            ['tone' => 'l3', 'icon' => 'calendar', 'value' => hrFormatMinutes((int) ($hrSummary['total_minutes'] ?? 0)), 'unit' => '', 'label' => '누적 근무시간'],
            ['tone' => 'l4', 'icon' => 'alert', 'value' => number_format($attendanceAlertCount), 'unit' => '건', 'label' => '이상근무'],
        ];
        $attendanceSummaryRows = [
            ['icon' => 'users', 'label' => '정산 대상', 'value' => number_format((int) ($hrSummary['employee_count'] ?? 0)) . '명'],
            ['icon' => 'clock', 'label' => '총 근무시간', 'value' => hrFormatMinutes((int) ($hrSummary['total_minutes'] ?? 0))],
            ['icon' => 'alert', 'label' => '초과근무', 'value' => hrFormatMinutes((int) ($hrSummary['overtime_minutes'] ?? 0))],
            ['icon' => 'wallet', 'label' => '예상 급여 합계', 'value' => number_format((float) ($hrSummary['total_pay'] ?? 0)) . '원', 'strong' => true],
        ];
    }
}

if ($pageKey === 'excel-imports' && $appDb instanceof mysqli) {
    ensureHrWorkTables($appDb);
    ensureExcelImportTables($appDb);

    $previewToken = preg_replace('/[^a-f0-9]/', '', (string) ($_GET['preview'] ?? '')) ?: '';
    if ($previewToken !== '') {
        $previewSession = $_SESSION[excelImportPreviewSessionKey()][$previewToken] ?? null;
        if (is_array($previewSession)) {
            $excelImportPreview = $previewSession;
        }
    }

    $employeeImportCount = 0;
    $salesImportCount = 0;
    $expenseImportCount = 0;
    $latestImportAt = null;

    $countResult = $appDb->query('SELECT COUNT(*) AS total_count, MAX(imported_at) AS latest_imported_at FROM app_hr_import_batches');
    if ($countResult) {
        $row = $countResult->fetch_assoc();
        $employeeImportCount = (int) ($row['total_count'] ?? 0);
        $latestImportAt = $row['latest_imported_at'] ?? null;
        $countResult->free();
    }

    $fileCountResult = $appDb->query(
        "SELECT import_type, COUNT(*) AS total_count, MAX(imported_at) AS latest_imported_at
         FROM app_excel_import_files
         GROUP BY import_type"
    );
    if ($fileCountResult) {
        while ($row = $fileCountResult->fetch_assoc()) {
            $type = (string) ($row['import_type'] ?? '');
            if ($type === 'expense') {
                $expenseImportCount = (int) ($row['total_count'] ?? 0);
            }
            $rowLatest = $row['latest_imported_at'] ?? null;
            if ($rowLatest && (!$latestImportAt || strcmp((string) $rowLatest, (string) $latestImportAt) > 0)) {
                $latestImportAt = $rowLatest;
            }
        }
        $fileCountResult->free();
    }

    ensureSalesTables($appDb);
    $salesCountResult = $appDb->query('SELECT COUNT(*) AS total_count, MAX(imported_at) AS latest_imported_at FROM app_sales_import_batches');
    if ($salesCountResult) {
        $row = $salesCountResult->fetch_assoc();
        $salesImportCount = (int) ($row['total_count'] ?? 0);
        $rowLatest = $row['latest_imported_at'] ?? null;
        if ($rowLatest && (!$latestImportAt || strcmp((string) $rowLatest, (string) $latestImportAt) > 0)) {
            $latestImportAt = $rowLatest;
        }
        $salesCountResult->free();
    }

    $employeeImportResult = $appDb->query(
        "SELECT id, original_filename, source_sheet, restaurant_name, period_start, period_end, row_count, imported_at
         FROM app_hr_import_batches
         ORDER BY imported_at DESC, id DESC
         LIMIT 20"
    );
    if ($employeeImportResult) {
        while ($row = $employeeImportResult->fetch_assoc()) {
            $excelEmployeeImportRows[] = $row;
        }
        $employeeImportResult->free();
    }

    $fileImportResult = $appDb->query(
        "SELECT id, import_type, original_filename, file_size, status, memo, imported_at
         FROM app_excel_import_files
         ORDER BY imported_at DESC, id DESC
         LIMIT 40"
    );
    if ($fileImportResult) {
        while ($row = $fileImportResult->fetch_assoc()) {
            $excelFileImportRows[] = $row;
            $type = (string) ($row['import_type'] ?? '');
            if (isset($excelFileImportRowsByType[$type])) {
                $excelFileImportRowsByType[$type][] = $row;
            }
        }
        $fileImportResult->free();
    }

    $metricCards = [
        ['label' => '직원 엑셀', 'value' => number_format($employeeImportCount) . '건', 'note' => '근태/근무표/급여 반영'],
        ['label' => '판매매출 엑셀', 'value' => number_format($salesImportCount) . '건', 'note' => '판매관리 DB 반영'],
        ['label' => '경비관리 엑셀', 'value' => number_format($expenseImportCount) . '건', 'note' => '원본 파일 보관'],
        ['label' => '최근 등록', 'value' => $latestImportAt ? substr((string) $latestImportAt, 0, 10) : '-', 'note' => '전체 엑셀 기준'],
    ];
}

if ($pageKey === 'cost-history' && $appDb instanceof mysqli) {
    ensureProductTables($appDb);
    ensureEmployeeTables($appDb);
    ensureCostHistoryTables($appDb);
    seedCurrentCostHistoryBaselines($appDb);

    $costHistoryType = (string) ($_GET['cost_history_type'] ?? 'product');
    if (!in_array($costHistoryType, ['product', 'employee'], true)) {
        $costHistoryType = 'product';
    }
    if (max(0, (int) ($_GET['edit_product_history'] ?? 0)) > 0) {
        $costHistoryType = 'product';
    }
    if (max(0, (int) ($_GET['edit_employee_history'] ?? 0)) > 0) {
        $costHistoryType = 'employee';
    }

    if ($costHistoryType === 'product') {
        $productOptionResult = $appDb->query(
            "SELECT id, product_code, product_name, major_category, middle_category
             FROM app_products
             ORDER BY major_category, middle_category, product_name, product_code
             LIMIT 1000"
        );
        if ($productOptionResult) {
            while ($row = $productOptionResult->fetch_assoc()) {
                $productHistoryOptions[] = $row;
            }
            $productOptionResult->free();
        }
    }

    if ($costHistoryType === 'employee') {
        $employeeOptionResult = $appDb->query(
            "SELECT id, employee_code, name, restaurant_name
             FROM app_employees
             ORDER BY restaurant_name, name, employee_code
             LIMIT 1000"
        );
        if ($employeeOptionResult) {
            while ($row = $employeeOptionResult->fetch_assoc()) {
                $employeeHistoryOptions[] = $row;
            }
            $employeeOptionResult->free();
        }
    }

    $editProductCostHistoryId = max(0, (int) ($_GET['edit_product_history'] ?? 0));
    if ($editProductCostHistoryId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_product_cost_history WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editProductCostHistoryId);
        $stmt->execute();
        $editProductCostHistory = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
        if ($editProductCostHistory) {
            $costHistoryType = 'product';
        }
    }

    $editEmployeePayHistoryId = max(0, (int) ($_GET['edit_employee_history'] ?? 0));
    if ($editEmployeePayHistoryId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_employee_pay_history WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editEmployeePayHistoryId);
        $stmt->execute();
        $editEmployeePayHistory = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
        if ($editEmployeePayHistory) {
            $costHistoryType = 'employee';
        }
    }

    if ($costHistoryType === 'product') {
        $productHistoryResult = $appDb->query(
            "SELECT *
             FROM app_product_cost_history
             ORDER BY effective_date DESC, id DESC
             LIMIT 500"
        );
        if ($productHistoryResult) {
            while ($row = $productHistoryResult->fetch_assoc()) {
                $productCostHistoryRows[] = $row;
            }
            $productHistoryResult->free();
        }
    }

    if ($costHistoryType === 'employee') {
        $employeeHistoryResult = $appDb->query(
            "SELECT *
             FROM app_employee_pay_history
             ORDER BY effective_date DESC, id DESC
             LIMIT 500"
        );
        if ($employeeHistoryResult) {
            while ($row = $employeeHistoryResult->fetch_assoc()) {
                $employeePayHistoryRows[] = $row;
            }
            $employeeHistoryResult->free();
        }
    }

    $productHistoryCount = 0;
    $employeeHistoryCount = 0;
    $latestDates = [];
    $countResult = $appDb->query('SELECT COUNT(*) AS cnt, MAX(effective_date) AS latest_date FROM app_product_cost_history');
    if ($countResult) {
        $countRow = $countResult->fetch_assoc() ?: [];
        $productHistoryCount = (int) ($countRow['cnt'] ?? 0);
        if (!empty($countRow['latest_date'])) {
            $latestDates[] = (string) $countRow['latest_date'];
        }
        $countResult->free();
    }
    $countResult = $appDb->query('SELECT COUNT(*) AS cnt, MAX(effective_date) AS latest_date FROM app_employee_pay_history');
    if ($countResult) {
        $countRow = $countResult->fetch_assoc() ?: [];
        $employeeHistoryCount = (int) ($countRow['cnt'] ?? 0);
        if (!empty($countRow['latest_date'])) {
            $latestDates[] = (string) $countRow['latest_date'];
        }
        $countResult->free();
    }
    rsort($latestDates);

    $metricCards = [
        [
            'label' => '상품 원가 이력',
            'value' => number_format($productHistoryCount) . '건',
            'note' => '적용일별 판매가/매입가/원가율',
        ],
        [
            'label' => '직원 급여 이력',
            'value' => number_format($employeeHistoryCount) . '건',
            'note' => '시급/주급/일급/월급 기준',
        ],
        [
            'label' => '최근 적용일',
            'value' => $latestDates[0] ?? '-',
            'note' => '보고서 산출 기준일',
        ],
        [
            'label' => '현재 보기',
            'value' => $costHistoryType === 'product' ? '상품' : '직원',
            'note' => '수정/삭제 가능',
        ],
    ];
}

if ($pageKey === 'menu-management' && $appDb instanceof mysqli) {
    $groupResult = $appDb->query(
        "SELECT
            g.id,
            g.code,
            g.label,
            g.sort_order,
            g.min_role_level,
            g.is_active,
            COUNT(m.id) AS menu_count
         FROM app_menu_groups g
         LEFT JOIN app_menus m ON m.group_id = g.id
         GROUP BY g.id, g.code, g.label, g.sort_order, g.min_role_level, g.is_active
         ORDER BY g.sort_order, g.id"
    );
    if ($groupResult) {
        while ($row = $groupResult->fetch_assoc()) {
            $menuGroupRows[] = $row;
        }
        $groupResult->free();
    }

    $result = $appDb->query(
        "SELECT
            m.id,
            m.group_id,
            g.label AS group_label,
            m.page_key,
            m.label AS menu_label,
            m.badge,
            m.icon,
            m.title,
            m.summary,
            m.cards_json,
            m.tasks_json,
            m.sort_order,
            m.min_role_level,
            m.is_active
         FROM app_menu_groups g
         JOIN app_menus m ON m.group_id = g.id
         ORDER BY g.sort_order, g.id, m.sort_order, m.id"
    );
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $menuRows[] = $row;
            $menuRowsByGroup[(int) $row['group_id']][] = $row;
        }
        $result->free();
    }

    $editGroupId = max(0, (int) ($_GET['edit_group'] ?? 0));
    if ($editGroupId > 0) {
        $stmt = $appDb->prepare('SELECT id, code, label, sort_order, min_role_level, is_active FROM app_menu_groups WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editGroupId);
        $stmt->execute();
        $editMenuGroup = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    $editMenuId = max(0, (int) ($_GET['edit_menu'] ?? 0));
    if ($editMenuId > 0) {
        $stmt = $appDb->prepare(
            'SELECT id, group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active
             FROM app_menus
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->bind_param('i', $editMenuId);
        $stmt->execute();
        $editMenu = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    $activeMenus = 0;
    $inactiveMenus = 0;
    foreach ($menuRows as $menuRow) {
        if ((int) $menuRow['is_active'] === 1) {
            $activeMenus++;
        } else {
            $inactiveMenus++;
        }
    }
    $metricCards = [
        [
            'label' => '메뉴그룹',
            'value' => number_format(count($menuGroupRows)) . '개',
            'note' => '좌측 1차 구분',
        ],
        [
            'label' => '메뉴',
            'value' => number_format(count($menuRows)) . '개',
            'note' => '등록 화면 수',
        ],
        [
            'label' => '활성',
            'value' => number_format($activeMenus) . '개',
            'note' => '사용 중 메뉴',
        ],
        [
            'label' => '비활성',
            'value' => number_format($inactiveMenus) . '개',
            'note' => '숨김 메뉴',
        ],
    ];
}

if ($pageKey === 'codes' && $appDb instanceof mysqli) {
    ensureCommonCodeTables($appDb);

    $groupResult = $appDb->query(
        "SELECT
            g.id,
            g.group_code,
            g.group_name,
            g.description,
            g.sort_order,
            g.is_active,
            COUNT(c.id) AS code_count
         FROM app_code_groups g
         LEFT JOIN app_codes c ON c.group_id = g.id
         GROUP BY g.id, g.group_code, g.group_name, g.description, g.sort_order, g.is_active
         ORDER BY g.sort_order, g.id"
    );
    if ($groupResult) {
        while ($row = $groupResult->fetch_assoc()) {
            $codeGroupRows[] = $row;
        }
        $groupResult->free();
    }

    $result = $appDb->query(
        "SELECT
            c.id,
            c.group_id,
            g.group_name,
            g.group_code,
            c.code,
            c.code_name,
            c.code_value,
            c.description,
            c.sort_order,
            c.is_active
         FROM app_code_groups g
         JOIN app_codes c ON c.group_id = g.id
         ORDER BY g.sort_order, g.id, c.sort_order, c.id"
    );
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $codeRows[] = $row;
            $codeRowsByGroup[(int) $row['group_id']][] = $row;
        }
        $result->free();
    }

    $editGroupId = max(0, (int) ($_GET['edit_group'] ?? 0));
    if ($editGroupId > 0) {
        $stmt = $appDb->prepare('SELECT id, group_code, group_name, description, sort_order, is_active FROM app_code_groups WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editGroupId);
        $stmt->execute();
        $editCodeGroup = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    $editCodeId = max(0, (int) ($_GET['edit_code'] ?? 0));
    if ($editCodeId > 0) {
        $stmt = $appDb->prepare(
            'SELECT id, group_id, code, code_name, code_value, description, sort_order, is_active
             FROM app_codes
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->bind_param('i', $editCodeId);
        $stmt->execute();
        $editCode = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    $activeCodes = 0;
    $inactiveCodes = 0;
    foreach ($codeRows as $codeRow) {
        if ((int) $codeRow['is_active'] === 1) {
            $activeCodes++;
        } else {
            $inactiveCodes++;
        }
    }

    $metricCards = [
        [
            'label' => '코드그룹',
            'value' => number_format(count($codeGroupRows)) . '개',
            'note' => '업무 기준 분류',
        ],
        [
            'label' => '상세코드',
            'value' => number_format(count($codeRows)) . '개',
            'note' => '등록된 기준값',
        ],
        [
            'label' => '사용중',
            'value' => number_format($activeCodes) . '개',
            'note' => '선택 가능 코드',
        ],
        [
            'label' => '미사용',
            'value' => number_format($inactiveCodes) . '개',
            'note' => '숨김 처리 코드',
        ],
    ];
}

if ($pageKey === 'products' && $appDb instanceof mysqli) {
    ensureProductTables($appDb);

    $selectedProductStore = (string) ($_GET['product_store'] ?? 'all');
    $storeResult = $appDb->query(
        "SELECT
            major_category,
            middle_category,
            COUNT(id) AS product_count
         FROM app_products
         GROUP BY major_category, middle_category
         ORDER BY major_category, middle_category"
    );
    if ($storeResult) {
        while ($row = $storeResult->fetch_assoc()) {
            $storeKey = (string) $row['major_category'] . '|' . (string) $row['middle_category'];
            $storeLabel = (string) $row['major_category'];
            if ((string) $row['middle_category'] !== '' && (string) $row['middle_category'] !== (string) $row['major_category']) {
                $storeLabel .= ' / ' . (string) $row['middle_category'];
            }
            $productStoreOptions[$storeKey] = [
                'major_category' => (string) $row['major_category'],
                'middle_category' => (string) $row['middle_category'],
                'label' => $storeLabel,
                'count' => (int) $row['product_count'],
            ];
        }
        $storeResult->free();
    }
    if ($selectedProductStore !== 'all' && !isset($productStoreOptions[$selectedProductStore])) {
        $selectedProductStore = 'all';
    }

    $editProductId = max(0, (int) ($_GET['edit_product'] ?? 0));
    if ($editProductId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_products WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editProductId);
        $stmt->execute();
        $editProduct = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    if ($selectedProductStore === 'all') {
        $productResult = $appDb->query(
            "SELECT *
             FROM app_products
             ORDER BY major_category, middle_category, sub_category, product_code, id
             LIMIT 500"
        );
    } else {
        $selectedStore = $productStoreOptions[$selectedProductStore];
        $productStmt = $appDb->prepare(
            "SELECT *
             FROM app_products
             WHERE major_category = ?
               AND middle_category = ?
             ORDER BY sub_category, product_code, id
             LIMIT 500"
        );
        $productStmt->bind_param('ss', $selectedStore['major_category'], $selectedStore['middle_category']);
        $productStmt->execute();
        $productResult = $productStmt->get_result();
    }
    if ($productResult) {
        while ($row = $productResult->fetch_assoc()) {
            $productRows[] = $row;
            $storeKey = (string) $row['major_category'] . '|' . (string) $row['middle_category'];
            $productStoreRowCounts[$storeKey] = (int) ($productStoreOptions[$storeKey]['count'] ?? (($productStoreRowCounts[$storeKey] ?? 0) + 1));
        }
        $productResult->free();
    }
    if (isset($productStmt) && $productStmt instanceof mysqli_stmt) {
        $productStmt->close();
    }

    ensureCostHistoryTables($appDb);
    $productHistoryResult = null;
    if ($selectedProductStore === 'all') {
        $productHistoryResult = $appDb->query(
            "SELECT *
             FROM app_product_cost_history
             ORDER BY effective_date DESC, id DESC
             LIMIT 120"
        );
    } else {
        $selectedStore = $productStoreOptions[$selectedProductStore];
        $productHistoryStmt = $appDb->prepare(
            "SELECT *
             FROM app_product_cost_history
             WHERE major_category = ?
               AND middle_category = ?
             ORDER BY effective_date DESC, id DESC
             LIMIT 120"
        );
        if ($productHistoryStmt) {
            $productHistoryStmt->bind_param('ss', $selectedStore['major_category'], $selectedStore['middle_category']);
            $productHistoryStmt->execute();
            $productHistoryResult = $productHistoryStmt->get_result();
        }
    }
    if ($productHistoryResult) {
        while ($row = $productHistoryResult->fetch_assoc()) {
            $productCostHistoryRows[] = $row;
        }
        $productHistoryResult->free();
    }
    if (isset($productHistoryStmt) && $productHistoryStmt instanceof mysqli_stmt) {
        $productHistoryStmt->close();
    }

    $productCounts = [
        'total' => 0,
        'active' => 0,
        'priced' => 0,
        'costed' => 0,
    ];
    if ($selectedProductStore === 'all') {
        $countResult = $appDb->query(
            "SELECT
                COUNT(*) AS total_count,
                SUM(is_active = 1) AS active_count,
                SUM(sale_price > 0) AS priced_count,
                SUM(purchase_unit_price > 0 OR cost_rate > 0) AS costed_count
             FROM app_products"
        );
        if ($countResult) {
            $countRow = $countResult->fetch_assoc() ?: [];
            $productCounts['total'] = (int) ($countRow['total_count'] ?? 0);
            $productCounts['active'] = (int) ($countRow['active_count'] ?? 0);
            $productCounts['priced'] = (int) ($countRow['priced_count'] ?? 0);
            $productCounts['costed'] = (int) ($countRow['costed_count'] ?? 0);
            $countResult->free();
        }
    } else {
        $selectedStore = $productStoreOptions[$selectedProductStore];
        $countStmt = $appDb->prepare(
            "SELECT
                COUNT(*) AS total_count,
                SUM(is_active = 1) AS active_count,
                SUM(sale_price > 0) AS priced_count,
                SUM(purchase_unit_price > 0 OR cost_rate > 0) AS costed_count
             FROM app_products
             WHERE major_category = ?
               AND middle_category = ?"
        );
        if ($countStmt) {
            $countStmt->bind_param('ss', $selectedStore['major_category'], $selectedStore['middle_category']);
            $countStmt->execute();
            $countRow = $countStmt->get_result()->fetch_assoc() ?: [];
            $productCounts['total'] = (int) ($countRow['total_count'] ?? 0);
            $productCounts['active'] = (int) ($countRow['active_count'] ?? 0);
            $productCounts['priced'] = (int) ($countRow['priced_count'] ?? 0);
            $productCounts['costed'] = (int) ($countRow['costed_count'] ?? 0);
            $countStmt->close();
        }
    }

    $metricCards = [
        [
            'label' => '전체 상품',
            'value' => number_format($productCounts['total']) . '개',
            'note' => '엑셀 기준 상품',
        ],
        [
            'label' => '사용 상품',
            'value' => number_format($productCounts['active']) . '개',
            'note' => '매출 집계 대상',
        ],
        [
            'label' => '판매가 등록',
            'value' => number_format($productCounts['priced']) . '개',
            'note' => '판매가 0원 초과',
        ],
        [
            'label' => '원가 등록',
            'value' => number_format($productCounts['costed']) . '개',
            'note' => '매입단가 또는 원가율',
        ],
    ];
}

if ($pageKey === 'orders' && $appDb instanceof mysqli) {
    ensurePurchaseRequestTables($appDb);

    $editRequestId = max(0, (int) ($_GET['edit_request'] ?? 0));
    if ($editRequestId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_purchase_requests WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editRequestId);
        $stmt->execute();
        $editPurchaseRequest = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    $requestResult = $appDb->query(
        "SELECT
            pr.*,
            u.name AS requester_name
         FROM app_purchase_requests pr
         LEFT JOIN app_users u ON u.id = pr.requested_by
         ORDER BY pr.request_date DESC, pr.id DESC
         LIMIT 80"
    );
    if ($requestResult) {
        while ($row = $requestResult->fetch_assoc()) {
            $purchaseRequestRows[] = $row;
        }
        $requestResult->free();
    }

    $requestCounts = [
        'requested' => 0,
        'approved' => 0,
        'ordered' => 0,
        'canceled' => 0,
    ];
    $result = $appDb->query(
        "SELECT status, COUNT(*) AS cnt
         FROM app_purchase_requests
         GROUP BY status"
    );
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $requestCounts[(string) $row['status']] = (int) $row['cnt'];
        }
        $result->free();
    }

    $metricCards = [
        [
            'label' => '신청대기',
            'value' => number_format($requestCounts['requested']) . '건',
            'note' => '검토 전 요청',
        ],
        [
            'label' => '승인완료',
            'value' => number_format($requestCounts['approved']) . '건',
            'note' => '구매 가능',
        ],
        [
            'label' => '입고예정',
            'value' => number_format($requestCounts['ordered']) . '건',
            'note' => '발주 처리',
        ],
        [
            'label' => '취소',
            'value' => number_format($requestCounts['canceled']) . '건',
            'note' => '취소 요청',
        ],
    ];
}

if (in_array($pageKey, ['vendors', 'purchases'], true) && $appDb instanceof mysqli) {
    ensurePurchaseLedgerTables($appDb);

    $categoryResult = $appDb->query(
        "SELECT category_name
         FROM (
             SELECT category_name, sort_order
             FROM app_purchase_categories
             WHERE is_active = 1 AND category_name <> ''
             UNION
             SELECT DISTINCT category_name, 1000 AS sort_order
             FROM app_purchase_vendors
             WHERE category_name <> ''
         ) category_options
         ORDER BY sort_order, category_name"
    );
    if ($categoryResult) {
        while ($row = $categoryResult->fetch_assoc()) {
            $categoryName = trim((string) ($row['category_name'] ?? ''));
            if ($categoryName !== '' && !in_array($categoryName, $purchaseCategoryNameOptions, true)) {
                $purchaseCategoryNameOptions[] = $categoryName;
            }
        }
        $categoryResult->free();
    }
}

if ($pageKey === 'vendors' && $appDb instanceof mysqli) {
    ensurePurchaseLedgerTables($appDb);

    $editVendorId = max(0, (int) ($_GET['edit_vendor'] ?? 0));
    if ($editVendorId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_purchase_vendors WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $editVendorId);
            $stmt->execute();
            $editPurchaseVendor = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }

    $editCategoryId = max(0, (int) ($_GET['edit_category'] ?? 0));
    if ($editCategoryId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_purchase_categories WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $editCategoryId);
            $stmt->execute();
            $editPurchaseCategory = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }

    $summaryResult = $appDb->query(
        "SELECT
            COUNT(*) AS total_count,
            SUM(is_active = 1) AS active_count,
            COUNT(DISTINCT category_name) AS category_count,
            COUNT(DISTINCT restaurant_name) AS restaurant_count
         FROM app_purchase_vendors"
    );
    if ($summaryResult) {
        $purchaseVendorSummary = $summaryResult->fetch_assoc() ?: [];
        $summaryResult->free();
    }

    $categoryManageResult = $appDb->query(
        "SELECT
            c.*,
            (SELECT COUNT(*)
             FROM app_purchase_vendors v
             WHERE v.restaurant_name = c.restaurant_name AND v.category_name = c.category_name) AS vendor_count,
            (SELECT COUNT(*)
             FROM app_purchase_ledger_entries e
             WHERE e.restaurant_name = c.restaurant_name AND e.category_name = c.category_name) AS entry_count,
            (SELECT COALESCE(SUM(e.amount), 0)
             FROM app_purchase_ledger_entries e
             WHERE e.restaurant_name = c.restaurant_name AND e.category_name = c.category_name) AS total_amount
         FROM app_purchase_categories c
         ORDER BY c.is_active DESC, c.sort_order, c.restaurant_name, c.category_name
         LIMIT 200"
    );
    if ($categoryManageResult) {
        while ($row = $categoryManageResult->fetch_assoc()) {
            $purchaseCategoryManageRows[] = $row;
        }
        $categoryManageResult->free();
    }

    $vendorResult = $appDb->query(
        "SELECT
            v.*,
            COUNT(e.id) AS entry_count,
            COALESCE(SUM(e.amount), 0) AS total_amount,
            MAX(e.purchase_date) AS last_purchase_date
         FROM app_purchase_vendors v
         LEFT JOIN app_purchase_ledger_entries e ON e.vendor_id = v.id
         GROUP BY v.id, v.restaurant_name, v.category_name, v.vendor_name, v.business_no, v.contact_name,
                  v.phone, v.address, v.payment_terms, v.memo, v.is_active, v.sort_order, v.created_at, v.updated_at
         ORDER BY v.is_active DESC, v.sort_order, v.category_name, v.vendor_name
         LIMIT 300"
    );
    if ($vendorResult) {
        while ($row = $vendorResult->fetch_assoc()) {
            $purchaseVendorRows[] = $row;
        }
        $vendorResult->free();
    }

    $metricCards = [
        [
            'label' => '거래처',
            'value' => number_format((int) ($purchaseVendorSummary['total_count'] ?? 0)) . '곳',
            'note' => '등록 거래처',
        ],
        [
            'label' => '사용중',
            'value' => number_format((int) ($purchaseVendorSummary['active_count'] ?? 0)) . '곳',
            'note' => '매입장 선택 가능',
        ],
        [
            'label' => '분류',
            'value' => number_format((int) ($purchaseVendorSummary['category_count'] ?? 0)) . '개',
            'note' => '고기/채소/주류 등',
        ],
        [
            'label' => '업체',
            'value' => number_format((int) ($purchaseVendorSummary['restaurant_count'] ?? 0)) . '개',
            'note' => '거래처 연결 업체',
        ],
    ];
}

if ($pageKey === 'purchases' && $appDb instanceof mysqli) {
    ensurePurchaseLedgerTables($appDb);

    $purchaseLedgerPeriod = (string) ($_GET['purchase_period'] ?? 'week');
    if (!in_array($purchaseLedgerPeriod, ['day', 'week', 'month', 'custom'], true)) {
        $purchaseLedgerPeriod = 'week';
    }
    $purchaseLedgerSelectedDate = purchaseLedgerNormalizeDate((string) ($_GET['purchase_date'] ?? date('Y-m-d')));
    [$purchaseLedgerStartDate, $purchaseLedgerEndDate, $purchaseLedgerPeriod] = purchaseLedgerPeriodRange(
        $purchaseLedgerPeriod,
        $purchaseLedgerSelectedDate,
        $_GET['start_date'] ?? null,
        $_GET['end_date'] ?? null
    );
    $requestedPurchaseStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedPurchaseEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedPurchaseStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedPurchaseEndDate)
        && $requestedPurchaseStartDate <= $requestedPurchaseEndDate
    ) {
        $purchaseLedgerStartDate = $requestedPurchaseStartDate;
        $purchaseLedgerEndDate = $requestedPurchaseEndDate;
        $purchaseLedgerSelectedDate = $requestedPurchaseStartDate;
    }
    $purchaseLedgerRestaurant = trim((string) ($_GET['purchase_restaurant'] ?? '경주고기'));
    if ($purchaseLedgerRestaurant === '') {
        $purchaseLedgerRestaurant = '경주고기';
    }
    $purchaseLedgerVendorFilter = trim((string) ($_GET['purchase_vendor'] ?? 'all'));
    if ($purchaseLedgerVendorFilter === '') {
        $purchaseLedgerVendorFilter = 'all';
    }
    $purchaseLedgerPeriodLinks = [
        'week' => '/?' . http_build_query([
            'page' => 'purchases',
            'purchase_period' => 'week',
            'purchase_date' => $purchaseLedgerSelectedDate,
            'purchase_restaurant' => $purchaseLedgerRestaurant,
            'purchase_vendor' => $purchaseLedgerVendorFilter,
        ]),
        'day' => '/?' . http_build_query([
            'page' => 'purchases',
            'purchase_period' => 'day',
            'purchase_date' => $purchaseLedgerSelectedDate,
            'purchase_restaurant' => $purchaseLedgerRestaurant,
            'purchase_vendor' => $purchaseLedgerVendorFilter,
        ]),
        'month' => '/?' . http_build_query([
            'page' => 'purchases',
            'purchase_period' => 'month',
            'purchase_date' => $purchaseLedgerSelectedDate,
            'purchase_restaurant' => $purchaseLedgerRestaurant,
            'purchase_vendor' => $purchaseLedgerVendorFilter,
        ]),
    ];
    $purchaseShiftStart = new DateTimeImmutable($purchaseLedgerStartDate);
    $purchaseShiftEnd = new DateTimeImmutable($purchaseLedgerEndDate);
    if ($purchaseLedgerPeriod === 'day') {
        $purchasePrevStart = $purchaseShiftStart->modify('-1 day');
        $purchasePrevEnd = $purchasePrevStart;
        $purchaseNextStart = $purchaseShiftStart->modify('+1 day');
        $purchaseNextEnd = $purchaseNextStart;
    } elseif ($purchaseLedgerPeriod === 'month') {
        $purchasePrevStart = $purchaseShiftStart->modify('first day of previous month');
        $purchasePrevEnd = $purchasePrevStart->modify('last day of this month');
        $purchaseNextStart = $purchaseShiftStart->modify('first day of next month');
        $purchaseNextEnd = $purchaseNextStart->modify('last day of this month');
    } else {
        $purchasePrevStart = $purchaseShiftStart->modify('-7 days');
        $purchasePrevEnd = $purchaseShiftEnd->modify('-7 days');
        $purchaseNextStart = $purchaseShiftStart->modify('+7 days');
        $purchaseNextEnd = $purchaseShiftEnd->modify('+7 days');
    }
    $makePurchasePeriodLink = static function (DateTimeImmutable $start, DateTimeImmutable $end) use ($purchaseLedgerPeriod, $purchaseLedgerRestaurant, $purchaseLedgerVendorFilter): string {
        return '/?' . http_build_query([
            'page' => 'purchases',
            'purchase_period' => $purchaseLedgerPeriod,
            'purchase_date' => $start->format('Y-m-d'),
            'purchase_restaurant' => $purchaseLedgerRestaurant,
            'purchase_vendor' => $purchaseLedgerVendorFilter,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ]);
    };
    $purchaseLedgerPrevPeriodLink = $makePurchasePeriodLink($purchasePrevStart, $purchasePrevEnd);
    $purchaseLedgerNextPeriodLink = $makePurchasePeriodLink($purchaseNextStart, $purchaseNextEnd);
    $purchaseLedgerDisplayRange = str_replace('-', '.', $purchaseLedgerStartDate)
        . ($purchaseLedgerStartDate === $purchaseLedgerEndDate ? '' : ' ~ ' . str_replace('-', '.', $purchaseLedgerEndDate));

    $restaurantResult = $appDb->query(
        "SELECT restaurant_name, SUM(entry_count) AS entry_count
         FROM (
            SELECT name AS restaurant_name, 0 AS entry_count
            FROM app_restaurants
            WHERE status = 'active'
            UNION ALL
            SELECT restaurant_name, COUNT(*) AS entry_count
            FROM app_purchase_ledger_entries
            WHERE restaurant_name <> ''
            GROUP BY restaurant_name
         ) r
         WHERE restaurant_name <> ''
         GROUP BY restaurant_name
         ORDER BY restaurant_name"
    );
    if ($restaurantResult) {
        while ($row = $restaurantResult->fetch_assoc()) {
            $name = (string) ($row['restaurant_name'] ?? '');
            if ($name !== '') {
                $purchaseLedgerRestaurantOptions[] = $row;
            }
        }
        $restaurantResult->free();
    }
    if (!$purchaseLedgerRestaurantOptions) {
        $purchaseLedgerRestaurantOptions[] = ['restaurant_name' => '경주고기', 'entry_count' => 0];
    }
    if ($purchaseLedgerRestaurant !== 'all') {
        $hasSelectedPurchaseRestaurant = false;
        foreach ($purchaseLedgerRestaurantOptions as $restaurantOption) {
            if ((string) ($restaurantOption['restaurant_name'] ?? '') === $purchaseLedgerRestaurant) {
                $hasSelectedPurchaseRestaurant = true;
                break;
            }
        }
        if (!$hasSelectedPurchaseRestaurant) {
            $purchaseLedgerRestaurantOptions[] = ['restaurant_name' => $purchaseLedgerRestaurant, 'entry_count' => 0];
        }
    }

    $vendorOptionStmt = $appDb->prepare(
        "SELECT id, restaurant_name, category_name, vendor_name
         FROM app_purchase_vendors
         WHERE is_active = 1
           AND (? = 'all' OR restaurant_name = ?)
         ORDER BY category_name, vendor_name"
    );
    if ($vendorOptionStmt) {
        $vendorOptionStmt->bind_param('ss', $purchaseLedgerRestaurant, $purchaseLedgerRestaurant);
        $vendorOptionStmt->execute();
        $vendorOptionResult = $vendorOptionStmt->get_result();
        while ($row = $vendorOptionResult->fetch_assoc()) {
            $purchaseLedgerVendorOptions[] = $row;
        }
        $vendorOptionStmt->close();
    }
    $purchaseVendorButtonQueryBase = [
        'page' => 'purchases',
        'purchase_period' => $purchaseLedgerPeriod,
        'purchase_date' => $purchaseLedgerSelectedDate,
        'purchase_restaurant' => $purchaseLedgerRestaurant,
        'start_date' => $purchaseLedgerStartDate,
        'end_date' => $purchaseLedgerEndDate,
    ];
    $purchaseLedgerVendorFilterOptions = [
        [
            'key' => 'all',
            'label' => '전체',
            'entry_count' => 0,
            'total_amount' => 0,
            'link' => '/?' . http_build_query($purchaseVendorButtonQueryBase + ['purchase_vendor' => 'all']),
        ],
    ];
    $vendorFilterStmt = $appDb->prepare(
        "SELECT
            vendor_name,
            COALESCE(SUM(entry_count), 0) AS entry_count,
            COALESCE(SUM(total_amount), 0) AS total_amount
         FROM (
            SELECT vendor_name, category_name, 0 AS entry_count, 0 AS total_amount
            FROM app_purchase_vendors
            WHERE is_active = 1
              AND vendor_name <> ''
              AND (? = 'all' OR restaurant_name = ?)
            UNION ALL
            SELECT vendor_name, MIN(category_name) AS category_name, COUNT(*) AS entry_count, COALESCE(SUM(amount), 0) AS total_amount
            FROM app_purchase_ledger_entries
            WHERE purchase_date BETWEEN ? AND ?
              AND vendor_name <> ''
              AND (? = 'all' OR restaurant_name = ?)
            GROUP BY vendor_name
         ) purchase_vendors
         GROUP BY vendor_name
         ORDER BY MIN(category_name), vendor_name"
    );
    if ($vendorFilterStmt) {
        $vendorFilterStmt->bind_param(
            'ssssss',
            $purchaseLedgerRestaurant,
            $purchaseLedgerRestaurant,
            $purchaseLedgerStartDate,
            $purchaseLedgerEndDate,
            $purchaseLedgerRestaurant,
            $purchaseLedgerRestaurant
        );
        $vendorFilterStmt->execute();
        $vendorFilterResult = $vendorFilterStmt->get_result();
        while ($row = $vendorFilterResult->fetch_assoc()) {
            $vendorName = (string) ($row['vendor_name'] ?? '');
            if ($vendorName === '') {
                continue;
            }
            $entryCount = (int) ($row['entry_count'] ?? 0);
            $totalAmount = (float) ($row['total_amount'] ?? 0);
            $purchaseLedgerVendorFilterOptions[0]['entry_count'] += $entryCount;
            $purchaseLedgerVendorFilterOptions[0]['total_amount'] += $totalAmount;
            $purchaseLedgerVendorFilterOptions[] = [
                'key' => $vendorName,
                'label' => $vendorName,
                'entry_count' => $entryCount,
                'total_amount' => $totalAmount,
                'link' => '/?' . http_build_query($purchaseVendorButtonQueryBase + ['purchase_vendor' => $vendorName]),
            ];
            if ($purchaseLedgerVendorFilter === $vendorName) {
                $purchaseLedgerSelectedVendorLabel = $vendorName;
            }
        }
        $vendorFilterStmt->close();
    }
    if ($purchaseLedgerVendorFilter === 'all') {
        $purchaseLedgerSelectedVendorLabel = '전체 거래처';
    } elseif ($purchaseLedgerSelectedVendorLabel === '전체 거래처') {
        $purchaseLedgerSelectedVendorLabel = $purchaseLedgerVendorFilter;
        $purchaseLedgerVendorFilterOptions[] = [
            'key' => $purchaseLedgerVendorFilter,
            'label' => $purchaseLedgerVendorFilter,
            'entry_count' => 0,
            'total_amount' => 0,
            'link' => '/?' . http_build_query($purchaseVendorButtonQueryBase + ['purchase_vendor' => $purchaseLedgerVendorFilter]),
        ];
    }

    $editPurchaseId = max(0, (int) ($_GET['edit_purchase'] ?? 0));
    if ($editPurchaseId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_purchase_ledger_entries WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $editPurchaseId);
            $stmt->execute();
            $editPurchaseLedgerEntry = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }

    $summaryStmt = $appDb->prepare(
        "SELECT
            COUNT(*) AS entry_count,
            COALESCE(SUM(amount), 0) AS total_amount,
            COUNT(DISTINCT vendor_id) AS vendor_count,
            COUNT(DISTINCT category_name) AS category_count
         FROM app_purchase_ledger_entries
         WHERE purchase_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
           AND (? = 'all' OR vendor_name = ?)"
    );
    if ($summaryStmt) {
        $summaryStmt->bind_param('ssssss', $purchaseLedgerStartDate, $purchaseLedgerEndDate, $purchaseLedgerRestaurant, $purchaseLedgerRestaurant, $purchaseLedgerVendorFilter, $purchaseLedgerVendorFilter);
        $summaryStmt->execute();
        $purchaseLedgerSummary = $summaryStmt->get_result()->fetch_assoc() ?: [];
        $summaryStmt->close();
    }

    $vendorStmt = $appDb->prepare(
        "SELECT vendor_name, category_name, COALESCE(SUM(amount), 0) AS total_amount, COUNT(*) AS entry_count
         FROM app_purchase_ledger_entries
         WHERE purchase_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
           AND (? = 'all' OR vendor_name = ?)
         GROUP BY vendor_name, category_name
         ORDER BY total_amount DESC, vendor_name
         LIMIT 12"
    );
    if ($vendorStmt) {
        $vendorStmt->bind_param('ssssss', $purchaseLedgerStartDate, $purchaseLedgerEndDate, $purchaseLedgerRestaurant, $purchaseLedgerRestaurant, $purchaseLedgerVendorFilter, $purchaseLedgerVendorFilter);
        $vendorStmt->execute();
        $vendorResult = $vendorStmt->get_result();
        while ($row = $vendorResult->fetch_assoc()) {
            $purchaseLedgerVendorRows[] = $row;
        }
        $vendorStmt->close();
    }

    $categoryStmt = $appDb->prepare(
        "SELECT category_name, COALESCE(SUM(amount), 0) AS total_amount, COUNT(*) AS entry_count
         FROM app_purchase_ledger_entries
         WHERE purchase_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
           AND (? = 'all' OR vendor_name = ?)
         GROUP BY category_name
         ORDER BY total_amount DESC, category_name"
    );
    if ($categoryStmt) {
        $categoryStmt->bind_param('ssssss', $purchaseLedgerStartDate, $purchaseLedgerEndDate, $purchaseLedgerRestaurant, $purchaseLedgerRestaurant, $purchaseLedgerVendorFilter, $purchaseLedgerVendorFilter);
        $categoryStmt->execute();
        $categoryResult = $categoryStmt->get_result();
        while ($row = $categoryResult->fetch_assoc()) {
            $purchaseLedgerCategoryRows[] = $row;
        }
        $categoryStmt->close();
    }

    $dailyStmt = $appDb->prepare(
        "SELECT purchase_date, COALESCE(SUM(amount), 0) AS total_amount, COUNT(*) AS entry_count
         FROM app_purchase_ledger_entries
         WHERE purchase_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
           AND (? = 'all' OR vendor_name = ?)
         GROUP BY purchase_date
         ORDER BY purchase_date"
    );
    if ($dailyStmt) {
        $dailyStmt->bind_param('ssssss', $purchaseLedgerStartDate, $purchaseLedgerEndDate, $purchaseLedgerRestaurant, $purchaseLedgerRestaurant, $purchaseLedgerVendorFilter, $purchaseLedgerVendorFilter);
        $dailyStmt->execute();
        $dailyResult = $dailyStmt->get_result();
        while ($row = $dailyResult->fetch_assoc()) {
            $purchaseLedgerDailyRows[] = $row;
        }
        $dailyStmt->close();
    }

    $rowStmt = $appDb->prepare(
        "SELECT *
         FROM app_purchase_ledger_entries
         WHERE purchase_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
           AND (? = 'all' OR vendor_name = ?)
         ORDER BY purchase_date DESC, category_name, vendor_name
         LIMIT 300"
    );
    if ($rowStmt) {
        $rowStmt->bind_param('ssssss', $purchaseLedgerStartDate, $purchaseLedgerEndDate, $purchaseLedgerRestaurant, $purchaseLedgerRestaurant, $purchaseLedgerVendorFilter, $purchaseLedgerVendorFilter);
        $rowStmt->execute();
        $rowResult = $rowStmt->get_result();
        while ($row = $rowResult->fetch_assoc()) {
            $purchaseLedgerRows[] = $row;
        }
        $rowStmt->close();
    }

    $metricCards = [
        [
            'label' => '매입합계',
            'value' => number_format((float) ($purchaseLedgerSummary['total_amount'] ?? 0)) . '원',
            'note' => $purchaseLedgerDisplayRange,
        ],
        [
            'label' => '매입건수',
            'value' => number_format((int) ($purchaseLedgerSummary['entry_count'] ?? 0)) . '건',
            'note' => ($purchaseLedgerRestaurant === 'all' ? '전체 업체' : $purchaseLedgerRestaurant) . ' · ' . $purchaseLedgerSelectedVendorLabel,
        ],
        [
            'label' => '매입처',
            'value' => number_format((int) ($purchaseLedgerSummary['vendor_count'] ?? 0)) . '곳',
            'note' => '선택 기간 거래처',
        ],
        [
            'label' => '분류',
            'value' => number_format((int) ($purchaseLedgerSummary['category_count'] ?? 0)) . '개',
            'note' => '고기/채소/주류 등',
        ],
    ];
}

if (in_array($pageKey, ['expense', 'fixed-expense'], true) && $appDb instanceof mysqli) {
    ensureExpenseTables($appDb);

    $expensePageType = $pageKey === 'fixed-expense' ? 'fixed' : 'general';
    $expenseView = (string) ($_GET['expense_view'] ?? 'include');
    $expenseView = $expenseView === 'ignored' ? 'ignored' : 'include';
    $expenseIsIgnoredView = $expenseView === 'ignored';
    $expenseDataAction = $expenseIsIgnoredView ? 'ignore' : 'include';
    $expenseViewLabel = $expenseIsIgnoredView ? '적용 제외' : ($expensePageType === 'fixed' ? '고정경비' : '일반경비');
    $expensePeriod = (string) ($_GET['expense_period'] ?? 'week');
    if (!in_array($expensePeriod, ['day', 'week', 'month'], true)) {
        $expensePeriod = 'week';
    }
    $requestedExpenseDate = trim((string) ($_GET['expense_date'] ?? ''));
    if ($requestedExpenseDate === '') {
        if ($expenseIsIgnoredView) {
            $latestDateStmt = $appDb->prepare(
                "SELECT MAX(e.expense_date) AS latest_date
                 FROM app_expense_entries e
                 INNER JOIN app_expense_accounts a ON a.id = e.account_id
                 WHERE a.data_action = 'ignore'"
            );
        } else {
            $latestDateStmt = $appDb->prepare(
                "SELECT MAX(e.expense_date) AS latest_date
                 FROM app_expense_entries e
                 INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'include'
                 WHERE a.expense_type = ?"
            );
        }
        if ($latestDateStmt) {
            if (!$expenseIsIgnoredView) {
                $latestDateStmt->bind_param('s', $expensePageType);
            }
            $latestDateStmt->execute();
            $latestDateRow = $latestDateStmt->get_result()->fetch_assoc() ?: [];
            $latestDateStmt->close();
            $requestedExpenseDate = (string) ($latestDateRow['latest_date'] ?? '');
        }
    }
    $expenseSelectedDate = expenseNormalizeDate($requestedExpenseDate !== '' ? $requestedExpenseDate : date('Y-m-d')) ?: date('Y-m-d');
    $expenseTimestamp = strtotime($expenseSelectedDate) ?: time();
    if ($expensePeriod === 'day') {
        $expenseStartDate = date('Y-m-d', $expenseTimestamp);
        $expenseEndDate = $expenseStartDate;
    } elseif ($expensePeriod === 'month') {
        $expenseStartDate = date('Y-m-01', $expenseTimestamp);
        $expenseEndDate = date('Y-m-t', $expenseTimestamp);
    } else {
        $expenseWeekStart = strtotime('monday this week', $expenseTimestamp) ?: $expenseTimestamp;
        $expenseStartDate = date('Y-m-d', $expenseWeekStart);
        $expenseEndDate = date('Y-m-d', strtotime('+6 days', $expenseWeekStart) ?: $expenseWeekStart);
    }
    $requestedExpenseStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedExpenseEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedExpenseStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedExpenseEndDate)
        && $requestedExpenseStartDate <= $requestedExpenseEndDate
    ) {
        $expenseStartDate = $requestedExpenseStartDate;
        $expenseEndDate = $requestedExpenseEndDate;
        $expenseSelectedDate = $requestedExpenseStartDate;
    }
    if ($expenseStartDate > $expenseEndDate) {
        [$expenseStartDate, $expenseEndDate] = [$expenseEndDate, $expenseStartDate];
    }
    $expenseRestaurant = trim((string) ($_GET['expense_restaurant'] ?? 'all'));
    if ($expenseRestaurant === '') {
        $expenseRestaurant = 'all';
    }

    $expensePeriodQueryBase = [
        'page' => $pageKey,
        'expense_date' => $expenseSelectedDate,
        'expense_restaurant' => $expenseRestaurant,
    ];
    if ($expenseIsIgnoredView) {
        $expensePeriodQueryBase['expense_view'] = 'ignored';
    }
    $expensePeriodLinks = [
        'week' => '/?' . http_build_query($expensePeriodQueryBase + ['expense_period' => 'week']),
        'day' => '/?' . http_build_query($expensePeriodQueryBase + ['expense_period' => 'day']),
        'month' => '/?' . http_build_query($expensePeriodQueryBase + ['expense_period' => 'month']),
    ];
    $expenseShiftStart = new DateTimeImmutable($expenseStartDate);
    $expenseShiftEnd = new DateTimeImmutable($expenseEndDate);
    if ($expensePeriod === 'day') {
        $expensePrevStart = $expenseShiftStart->modify('-1 day');
        $expensePrevEnd = $expensePrevStart;
        $expenseNextStart = $expenseShiftStart->modify('+1 day');
        $expenseNextEnd = $expenseNextStart;
    } elseif ($expensePeriod === 'month') {
        $expensePrevStart = $expenseShiftStart->modify('first day of previous month');
        $expensePrevEnd = $expensePrevStart->modify('last day of this month');
        $expenseNextStart = $expenseShiftStart->modify('first day of next month');
        $expenseNextEnd = $expenseNextStart->modify('last day of this month');
    } else {
        $expensePrevStart = $expenseShiftStart->modify('-7 days');
        $expensePrevEnd = $expenseShiftEnd->modify('-7 days');
        $expenseNextStart = $expenseShiftStart->modify('+7 days');
        $expenseNextEnd = $expenseShiftEnd->modify('+7 days');
    }
    $makeExpensePeriodLink = static function (DateTimeImmutable $start, DateTimeImmutable $end) use ($pageKey, $expensePeriod, $expenseRestaurant, $expenseIsIgnoredView): string {
        $query = [
            'page' => $pageKey,
            'expense_period' => $expensePeriod,
            'expense_date' => $start->format('Y-m-d'),
            'expense_restaurant' => $expenseRestaurant,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ];
        if ($expenseIsIgnoredView) {
            $query['expense_view'] = 'ignored';
        }
        return '/?' . http_build_query($query);
    };
    $expensePrevPeriodLink = $makeExpensePeriodLink($expensePrevStart, $expensePrevEnd);
    $expenseNextPeriodLink = $makeExpensePeriodLink($expenseNextStart, $expenseNextEnd);
    $expenseDisplayRange = str_replace('-', '.', $expenseStartDate)
        . ($expenseStartDate === $expenseEndDate ? '' : ' ~ ' . str_replace('-', '.', $expenseEndDate));
    $expenseCategoryQueryBase = [
        'expense_period' => $expensePeriod,
        'expense_date' => $expenseSelectedDate,
        'expense_restaurant' => $expenseRestaurant,
        'start_date' => $expenseStartDate,
        'end_date' => $expenseEndDate,
    ];
    $expenseCategoryLinks = [
        'general' => '/?' . http_build_query($expenseCategoryQueryBase + ['page' => 'expense']),
        'fixed' => '/?' . http_build_query($expenseCategoryQueryBase + ['page' => 'fixed-expense']),
        'ignored' => '/?' . http_build_query($expenseCategoryQueryBase + ['page' => 'expense', 'expense_view' => 'ignored']),
    ];

    $restaurantResult = $appDb->query(
        "SELECT restaurant_name, SUM(entry_count) AS entry_count
         FROM (
            SELECT name AS restaurant_name, 0 AS entry_count
            FROM app_restaurants
            WHERE status = 'active'
            UNION ALL
            SELECT restaurant_name, COUNT(*) AS entry_count
            FROM app_expense_entries
            WHERE restaurant_name <> ''
            GROUP BY restaurant_name
            UNION ALL
            SELECT restaurant_name, 0 AS entry_count
            FROM app_expense_accounts
            WHERE restaurant_name <> ''
         ) r
         WHERE restaurant_name <> ''
         GROUP BY restaurant_name
         ORDER BY restaurant_name"
    );
    if ($restaurantResult) {
        while ($row = $restaurantResult->fetch_assoc()) {
            $expenseRestaurantOptions[] = $row;
        }
        $restaurantResult->free();
    }
    if (!$expenseRestaurantOptions) {
        $expenseRestaurantOptions[] = ['restaurant_name' => '경주고기', 'entry_count' => 0];
    }
    if ($expenseRestaurant !== 'all') {
        $hasSelectedExpenseRestaurant = false;
        foreach ($expenseRestaurantOptions as $restaurantOption) {
            if ((string) ($restaurantOption['restaurant_name'] ?? '') === $expenseRestaurant) {
                $hasSelectedExpenseRestaurant = true;
                break;
            }
        }
        if (!$hasSelectedExpenseRestaurant) {
            $expenseRestaurantOptions[] = ['restaurant_name' => $expenseRestaurant, 'entry_count' => 0];
        }
    }

    if ($expenseIsIgnoredView) {
        $accountStmt = $appDb->prepare(
            "SELECT
                a.*,
                COUNT(e.id) AS entry_count,
                COALESCE(SUM(e.amount), 0) AS total_amount
             FROM app_expense_accounts a
             LEFT JOIN app_expense_entries e ON e.account_id = a.id
                AND e.expense_date BETWEEN ? AND ?
                AND (? = 'all' OR e.restaurant_name = ?)
             WHERE a.data_action = 'ignore'
               AND (? = 'all' OR a.restaurant_name = ?)
             GROUP BY a.id, a.restaurant_name, a.account_name, a.source_name, a.expense_type, a.data_action,
                      a.memo, a.sort_order, a.is_active, a.created_at, a.updated_at
             ORDER BY a.expense_type, a.is_active DESC, a.sort_order, a.account_name"
        );
    } else {
        $accountStmt = $appDb->prepare(
            "SELECT
                a.*,
                COUNT(e.id) AS entry_count,
                COALESCE(SUM(e.amount), 0) AS total_amount
             FROM app_expense_accounts a
             LEFT JOIN app_expense_entries e ON e.account_id = a.id
                AND e.expense_date BETWEEN ? AND ?
                AND (? = 'all' OR e.restaurant_name = ?)
             WHERE a.expense_type = ?
               AND a.data_action = 'include'
               AND (? = 'all' OR a.restaurant_name = ?)
             GROUP BY a.id, a.restaurant_name, a.account_name, a.source_name, a.expense_type, a.data_action,
                      a.memo, a.sort_order, a.is_active, a.created_at, a.updated_at
             ORDER BY a.is_active DESC, a.sort_order, a.account_name"
        );
    }
    if ($accountStmt) {
        if ($expenseIsIgnoredView) {
            $accountStmt->bind_param(
                'ssssss',
                $expenseStartDate,
                $expenseEndDate,
                $expenseRestaurant,
                $expenseRestaurant,
                $expenseRestaurant,
                $expenseRestaurant
            );
        } else {
            $accountStmt->bind_param(
                'sssssss',
                $expenseStartDate,
                $expenseEndDate,
                $expenseRestaurant,
                $expenseRestaurant,
                $expensePageType,
                $expenseRestaurant,
                $expenseRestaurant
            );
        }
        $accountStmt->execute();
        $accountResult = $accountStmt->get_result();
        while ($row = $accountResult->fetch_assoc()) {
            $expenseAccountRows[] = $row;
            if ((int) ($row['is_active'] ?? 0) === 1 && ((string) ($row['data_action'] ?? '') === 'include' || $expenseIsIgnoredView)) {
                $expenseAccountOptions[] = $row;
            }
        }
        $accountStmt->close();
    }

    if ($expenseIsIgnoredView) {
        $entryStmt = $appDb->prepare(
            "SELECT
                e.id, e.restaurant_name, e.expense_date, e.account_id, e.account_name,
                e.amount, e.allocation_period, e.memo, e.source_type, e.source_sheet, e.source_row, e.source_column,
                a.data_action, a.expense_type
             FROM app_expense_entries e
             INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'ignore'
             WHERE e.expense_date BETWEEN ? AND ?
               AND (? = 'all' OR e.restaurant_name = ?)
             ORDER BY e.expense_date DESC, e.id DESC"
        );
    } else {
        $entryStmt = $appDb->prepare(
            "SELECT
                e.id, e.restaurant_name, e.expense_date, e.account_id, e.account_name,
                e.amount, e.allocation_period, e.memo, e.source_type, e.source_sheet, e.source_row, e.source_column,
                a.data_action, a.expense_type
             FROM app_expense_entries e
             INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'include'
             WHERE a.expense_type = ?
               AND e.expense_date BETWEEN ? AND ?
               AND (? = 'all' OR e.restaurant_name = ?)
             ORDER BY e.expense_date DESC, e.id DESC"
        );
    }
    if ($entryStmt) {
        if ($expenseIsIgnoredView) {
            $entryStmt->bind_param('ssss', $expenseStartDate, $expenseEndDate, $expenseRestaurant, $expenseRestaurant);
        } else {
            $entryStmt->bind_param('sssss', $expensePageType, $expenseStartDate, $expenseEndDate, $expenseRestaurant, $expenseRestaurant);
        }
        $entryStmt->execute();
        $entryResult = $entryStmt->get_result();
        while ($row = $entryResult->fetch_assoc()) {
            $expenseRows[(int) ($row['account_id'] ?? 0)][] = $row;
        }
        $entryStmt->close();
    }

    $editExpenseAccountId = max(0, (int) ($_GET['edit_expense_account'] ?? 0));
    if ($editExpenseAccountId > 0) {
        $stmt = $expenseIsIgnoredView
            ? $appDb->prepare("SELECT * FROM app_expense_accounts WHERE id = ? AND data_action = 'ignore' LIMIT 1")
            : $appDb->prepare('SELECT * FROM app_expense_accounts WHERE id = ? AND expense_type = ? AND data_action = ? LIMIT 1');
        if ($stmt) {
            if ($expenseIsIgnoredView) {
                $stmt->bind_param('i', $editExpenseAccountId);
            } else {
                $stmt->bind_param('iss', $editExpenseAccountId, $expensePageType, $expenseDataAction);
            }
            $stmt->execute();
            $editExpenseAccount = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }

    $editExpenseEntryId = max(0, (int) ($_GET['edit_expense_entry'] ?? 0));
    if ($editExpenseEntryId > 0) {
        $stmt = $expenseIsIgnoredView
            ? $appDb->prepare(
                "SELECT e.*
                 FROM app_expense_entries e
                 INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'ignore'
                 WHERE e.id = ? LIMIT 1"
            )
            : $appDb->prepare(
                "SELECT e.*
                 FROM app_expense_entries e
                 INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'include'
                 WHERE e.id = ? AND a.expense_type = ? LIMIT 1"
            );
        if ($stmt) {
            if ($expenseIsIgnoredView) {
                $stmt->bind_param('i', $editExpenseEntryId);
            } else {
                $stmt->bind_param('is', $editExpenseEntryId, $expensePageType);
            }
            $stmt->execute();
            $editExpenseEntry = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }

    $expenseOpenAccountId = max(0, (int) ($_GET['open_expense_account'] ?? 0));
    if ($editExpenseEntry) {
        $expenseOpenAccountId = (int) ($editExpenseEntry['account_id'] ?? $expenseOpenAccountId);
    } elseif ($editExpenseAccount) {
        $expenseOpenAccountId = (int) ($editExpenseAccount['id'] ?? $expenseOpenAccountId);
    }

    if ($expenseIsIgnoredView) {
        $summaryStmt = $appDb->prepare(
            "SELECT COUNT(e.id) AS entry_count, COALESCE(SUM(e.amount), 0) AS total_amount, COUNT(DISTINCT e.account_id) AS account_count
             FROM app_expense_entries e
             INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'ignore'
             WHERE e.expense_date BETWEEN ? AND ?
               AND (? = 'all' OR e.restaurant_name = ?)"
        );
    } else {
        $summaryStmt = $appDb->prepare(
            "SELECT COUNT(e.id) AS entry_count, COALESCE(SUM(e.amount), 0) AS total_amount, COUNT(DISTINCT e.account_id) AS account_count
             FROM app_expense_entries e
             INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'include'
             WHERE a.expense_type = ? AND e.expense_date BETWEEN ? AND ?
               AND (? = 'all' OR e.restaurant_name = ?)"
        );
    }
    if ($summaryStmt) {
        if ($expenseIsIgnoredView) {
            $summaryStmt->bind_param('ssss', $expenseStartDate, $expenseEndDate, $expenseRestaurant, $expenseRestaurant);
        } else {
            $summaryStmt->bind_param('sssss', $expensePageType, $expenseStartDate, $expenseEndDate, $expenseRestaurant, $expenseRestaurant);
        }
        $summaryStmt->execute();
        $expenseSummary = $summaryStmt->get_result()->fetch_assoc() ?: [];
        $summaryStmt->close();
    }

    $metricCards = [
        ['label' => $expensePageType === 'fixed' ? '고정경비' : '일반경비', 'value' => number_format((float) ($expenseSummary['total_amount'] ?? 0)) . '원', 'note' => $expenseDisplayRange],
        ['label' => '지출건수', 'value' => number_format((int) ($expenseSummary['entry_count'] ?? 0)) . '건', 'note' => ($expenseRestaurant === 'all' ? '전체 업체' : $expenseRestaurant) . ' · 반영 기준'],
        ['label' => '사용계정', 'value' => number_format((int) ($expenseSummary['account_count'] ?? 0)) . '개', 'note' => '반영 지출 발생 계정'],
        ['label' => '등록계정', 'value' => number_format(count($expenseAccountRows)) . '개', 'note' => '반영/제외 포함'],
    ];
    $metricCards = [
        ['label' => $expenseViewLabel, 'value' => number_format((float) ($expenseSummary['total_amount'] ?? 0)) . '원', 'note' => $expenseDisplayRange],
        ['label' => '지출건수', 'value' => number_format((int) ($expenseSummary['entry_count'] ?? 0)) . '건', 'note' => ($expenseRestaurant === 'all' ? '전체 업체' : $expenseRestaurant) . ' · ' . ($expenseIsIgnoredView ? '제외 기준' : '반영 기준')],
        ['label' => '사용계정', 'value' => number_format((int) ($expenseSummary['account_count'] ?? 0)) . '개', 'note' => ($expenseIsIgnoredView ? '제외' : '반영') . ' 지출 발생 계정'],
        ['label' => '등록계정', 'value' => number_format(count($expenseAccountRows)) . '개', 'note' => $expenseViewLabel . ' 계정'],
    ];
}

if ($pageKey === 'cashbook' && $appDb instanceof mysqli) {
    ensureExpenseTables($appDb);

    $cashbookPeriod = (string) ($_GET['cashbook_period'] ?? 'month');
    if (!in_array($cashbookPeriod, ['day', 'week', 'month'], true)) {
        $cashbookPeriod = 'month';
    }
    $cashbookSelectedDate = expenseNormalizeDate((string) ($_GET['entry_date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
    $cashbookTimestamp = strtotime($cashbookSelectedDate) ?: time();
    if ($cashbookPeriod === 'day') {
        $cashbookStartDate = date('Y-m-d', $cashbookTimestamp);
        $cashbookEndDate = $cashbookStartDate;
    } elseif ($cashbookPeriod === 'week') {
        $cashbookWeekStart = strtotime('monday this week', $cashbookTimestamp) ?: $cashbookTimestamp;
        $cashbookStartDate = date('Y-m-d', $cashbookWeekStart);
        $cashbookEndDate = date('Y-m-d', strtotime('+6 days', $cashbookWeekStart) ?: $cashbookWeekStart);
    } else {
        $cashbookStartDate = date('Y-m-01', $cashbookTimestamp);
        $cashbookEndDate = date('Y-m-t', $cashbookTimestamp);
    }
    $requestedCashbookStartDate = trim((string) ($_GET['start_date'] ?? ''));
    $requestedCashbookEndDate = trim((string) ($_GET['end_date'] ?? ''));
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedCashbookStartDate)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedCashbookEndDate)
        && $requestedCashbookStartDate <= $requestedCashbookEndDate
    ) {
        $cashbookStartDate = $requestedCashbookStartDate;
        $cashbookEndDate = $requestedCashbookEndDate;
        $cashbookSelectedDate = $requestedCashbookStartDate;
    }
    if ($cashbookStartDate > $cashbookEndDate) {
        [$cashbookStartDate, $cashbookEndDate] = [$cashbookEndDate, $cashbookStartDate];
    }
    $cashbookRestaurant = trim((string) ($_GET['cashbook_restaurant'] ?? 'all'));
    if ($cashbookRestaurant === '') {
        $cashbookRestaurant = 'all';
    }
    $cashbookAccountFilter = trim((string) ($_GET['cashbook_account'] ?? 'all'));
    if (!in_array($cashbookAccountFilter, ['all', 'sales', 'income', 'none'], true) && !preg_match('/^\d+$/', $cashbookAccountFilter)) {
        $cashbookAccountFilter = 'all';
    }
    $cashbookPeriodQueryBase = [
        'page' => 'cashbook',
        'entry_date' => $cashbookSelectedDate,
        'cashbook_restaurant' => $cashbookRestaurant,
        'cashbook_account' => $cashbookAccountFilter,
    ];
    $cashbookPeriodLinks = [
        'week' => '/?' . http_build_query($cashbookPeriodQueryBase + ['cashbook_period' => 'week']),
        'day' => '/?' . http_build_query($cashbookPeriodQueryBase + ['cashbook_period' => 'day']),
        'month' => '/?' . http_build_query($cashbookPeriodQueryBase + ['cashbook_period' => 'month']),
    ];
    $cashbookShiftStart = new DateTimeImmutable($cashbookStartDate);
    $cashbookShiftEnd = new DateTimeImmutable($cashbookEndDate);
    if ($cashbookPeriod === 'day') {
        $cashbookPrevStart = $cashbookShiftStart->modify('-1 day');
        $cashbookPrevEnd = $cashbookPrevStart;
        $cashbookNextStart = $cashbookShiftStart->modify('+1 day');
        $cashbookNextEnd = $cashbookNextStart;
    } elseif ($cashbookPeriod === 'week') {
        $cashbookPrevStart = $cashbookShiftStart->modify('-7 days');
        $cashbookPrevEnd = $cashbookShiftEnd->modify('-7 days');
        $cashbookNextStart = $cashbookShiftStart->modify('+7 days');
        $cashbookNextEnd = $cashbookShiftEnd->modify('+7 days');
    } else {
        $cashbookPrevStart = $cashbookShiftStart->modify('first day of previous month');
        $cashbookPrevEnd = $cashbookPrevStart->modify('last day of this month');
        $cashbookNextStart = $cashbookShiftStart->modify('first day of next month');
        $cashbookNextEnd = $cashbookNextStart->modify('last day of this month');
    }
    $makeCashbookPeriodLink = static function (DateTimeImmutable $start, DateTimeImmutable $end) use ($cashbookPeriod, $cashbookRestaurant, $cashbookAccountFilter): string {
        return '/?' . http_build_query([
            'page' => 'cashbook',
            'cashbook_period' => $cashbookPeriod,
            'entry_date' => $start->format('Y-m-d'),
            'cashbook_restaurant' => $cashbookRestaurant,
            'cashbook_account' => $cashbookAccountFilter,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ]);
    };
    $cashbookPrevPeriodLink = $makeCashbookPeriodLink($cashbookPrevStart, $cashbookPrevEnd);
    $cashbookNextPeriodLink = $makeCashbookPeriodLink($cashbookNextStart, $cashbookNextEnd);
    $cashbookDisplayRange = str_replace('-', '.', $cashbookStartDate)
        . ($cashbookStartDate === $cashbookEndDate ? '' : ' ~ ' . str_replace('-', '.', $cashbookEndDate));

    $restaurantResult = $appDb->query(
        "SELECT restaurant_name, SUM(entry_count) AS entry_count
         FROM (
            SELECT name AS restaurant_name, 0 AS entry_count
            FROM app_restaurants
            WHERE status = 'active'
            UNION ALL
            SELECT restaurant_name, COUNT(*) AS entry_count
            FROM app_cashbook_entries
            WHERE restaurant_name <> ''
            GROUP BY restaurant_name
            UNION ALL
            SELECT restaurant_name, COUNT(*) AS entry_count
            FROM app_expense_entries
            WHERE restaurant_name <> ''
              AND source_type <> 'cashbook'
            GROUP BY restaurant_name
         ) r
         WHERE restaurant_name <> ''
         GROUP BY restaurant_name
         ORDER BY restaurant_name"
    );
    if ($restaurantResult) {
        while ($row = $restaurantResult->fetch_assoc()) {
            $cashbookRestaurantOptions[] = $row;
        }
        $restaurantResult->free();
    }
    if (!$cashbookRestaurantOptions) {
        $cashbookRestaurantOptions[] = ['restaurant_name' => '경주고기', 'entry_count' => 0];
    }
    if ($cashbookRestaurant !== 'all') {
        $hasSelectedCashbookRestaurant = false;
        foreach ($cashbookRestaurantOptions as $restaurantOption) {
            if ((string) ($restaurantOption['restaurant_name'] ?? '') === $cashbookRestaurant) {
                $hasSelectedCashbookRestaurant = true;
                break;
            }
        }
        if (!$hasSelectedCashbookRestaurant) {
            $cashbookRestaurantOptions[] = ['restaurant_name' => $cashbookRestaurant, 'entry_count' => 0];
        }
    }

    $accountFilterStmt = $appDb->prepare(
        "SELECT
            account_key,
            SUBSTRING_INDEX(GROUP_CONCAT(account_name ORDER BY sort_bucket, sort_order, account_name SEPARATOR '||'), '||', 1) AS account_name,
            SUBSTRING_INDEX(GROUP_CONCAT(data_action ORDER BY sort_bucket, sort_order, account_name SEPARATOR '||'), '||', 1) AS data_action,
            SUBSTRING_INDEX(GROUP_CONCAT(expense_type ORDER BY sort_bucket, sort_order, account_name SEPARATOR '||'), '||', 1) AS expense_type,
            COALESCE(SUM(entry_count), 0) AS entry_count,
            COALESCE(SUM(total_amount), 0) AS total_amount
         FROM (
            SELECT
                CASE
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'sales'
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                    ELSE CAST(id AS CHAR)
                END AS account_key,
                CASE
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN '매출'
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN '입금계정'
                    ELSE account_name
                END AS account_name,
                CASE
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'sales'
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                    ELSE data_action
                END AS data_action,
                CASE
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                    ELSE expense_type
                END AS expense_type,
                0 AS entry_count,
                0 AS total_amount,
                CASE
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 7
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 8
                    WHEN data_action = 'include' AND expense_type = 'general' THEN 0
                    WHEN data_action = 'include' AND expense_type = 'fixed' THEN 1
                    WHEN data_action = 'ignore' AND expense_type = 'general' THEN 2
                    WHEN data_action = 'ignore' AND expense_type = 'fixed' THEN 3
                    ELSE 4
                END AS sort_bucket,
                sort_order
            FROM app_expense_accounts
            WHERE is_active = 1
              AND account_name <> ''
            UNION ALL
            SELECT
                account_key,
                account_name,
                data_action,
                expense_type,
                COUNT(*) AS entry_count,
                COALESCE(SUM(amount), 0) AS total_amount,
                sort_bucket,
                9999 AS sort_order
            FROM (
                SELECT
                    c.restaurant_name,
                    c.entry_date,
                    c.account_id,
                    CASE
                        WHEN INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'sales'
                        WHEN c.transaction_type = 'in' OR INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                        WHEN c.account_id IS NULL OR c.account_id = 0 THEN 'none'
                        ELSE CAST(c.account_id AS CHAR)
                    END AS account_key,
                    CASE
                        WHEN INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN '매출'
                        WHEN c.transaction_type = 'in' OR INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN '입금계정'
                        ELSE COALESCE(NULLIF(c.account_name, ''), '계정 없음')
                    END AS account_name,
                    CASE
                        WHEN INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'sales'
                        WHEN c.transaction_type = 'in' OR INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                        ELSE COALESCE(a.data_action, 'include')
                    END AS data_action,
                    CASE
                        WHEN INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 OR c.transaction_type = 'in' OR INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                        ELSE COALESCE(a.expense_type, 'general')
                    END AS expense_type,
                    CASE
                        WHEN INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 7
                        WHEN c.transaction_type = 'in' OR INSTR(COALESCE(c.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 8
                        WHEN c.account_id IS NULL OR c.account_id = 0 THEN 9
                        WHEN COALESCE(a.data_action, 'include') = 'include' AND COALESCE(a.expense_type, 'general') = 'general' THEN 0
                        WHEN COALESCE(a.data_action, 'include') = 'include' AND COALESCE(a.expense_type, 'general') = 'fixed' THEN 1
                        WHEN COALESCE(a.data_action, 'include') = 'ignore' AND COALESCE(a.expense_type, 'general') = 'general' THEN 2
                        WHEN COALESCE(a.data_action, 'include') = 'ignore' AND COALESCE(a.expense_type, 'general') = 'fixed' THEN 3
                        ELSE 4
                    END AS sort_bucket,
                    c.amount
                FROM app_cashbook_entries c
                LEFT JOIN app_expense_accounts a ON a.id = c.account_id
                UNION ALL
                SELECT
                    e.restaurant_name,
                    e.expense_date AS entry_date,
                    e.account_id,
                    CASE
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'sales'
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                        WHEN e.account_id IS NULL OR e.account_id = 0 THEN 'none'
                        ELSE CAST(e.account_id AS CHAR)
                    END AS account_key,
                    CASE
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN '매출'
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN '입금계정'
                        ELSE COALESCE(NULLIF(e.account_name, ''), '계정 없음')
                    END AS account_name,
                    CASE
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'sales'
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                        ELSE COALESCE(a.data_action, 'include')
                    END AS data_action,
                    CASE
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 OR INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 'income'
                        ELSE COALESCE(a.expense_type, 'general')
                    END AS expense_type,
                    CASE
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 7
                        WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN 8
                        WHEN e.account_id IS NULL OR e.account_id = 0 THEN 9
                        WHEN COALESCE(a.data_action, 'include') = 'include' AND COALESCE(a.expense_type, 'general') = 'general' THEN 0
                        WHEN COALESCE(a.data_action, 'include') = 'include' AND COALESCE(a.expense_type, 'general') = 'fixed' THEN 1
                        WHEN COALESCE(a.data_action, 'include') = 'ignore' AND COALESCE(a.expense_type, 'general') = 'general' THEN 2
                        WHEN COALESCE(a.data_action, 'include') = 'ignore' AND COALESCE(a.expense_type, 'general') = 'fixed' THEN 3
                        ELSE 4
                    END AS sort_bucket,
                    e.amount
                FROM app_expense_entries e
                LEFT JOIN app_expense_accounts a ON a.id = e.account_id
                WHERE e.source_type <> 'cashbook'
            ) cashbook_entries
            WHERE entry_date BETWEEN ? AND ?
              AND (? = 'all' OR restaurant_name = ?)
            GROUP BY account_key, account_name, data_action, expense_type, sort_bucket
         ) cashbook_accounts
         GROUP BY account_key
         ORDER BY CASE WHEN account_key = 'none' THEN 1 ELSE 0 END, MIN(sort_bucket), MIN(sort_order), account_name"
    );
    $accountButtonQueryBase = [
        'page' => 'cashbook',
        'cashbook_period' => $cashbookPeriod,
        'entry_date' => $cashbookSelectedDate,
        'cashbook_restaurant' => $cashbookRestaurant,
        'start_date' => $cashbookStartDate,
        'end_date' => $cashbookEndDate,
    ];
    $cashbookAccountFilterOptions = [
        [
            'key' => 'all',
            'label' => '전체',
            'data_action' => 'all',
            'expense_type' => 'all',
            'entry_count' => 0,
            'total_amount' => 0,
            'link' => '/?' . http_build_query($accountButtonQueryBase + ['cashbook_account' => 'all']),
        ],
    ];
    if ($accountFilterStmt) {
        $accountFilterStmt->bind_param('ssss', $cashbookStartDate, $cashbookEndDate, $cashbookRestaurant, $cashbookRestaurant);
        $accountFilterStmt->execute();
        $accountFilterResult = $accountFilterStmt->get_result();
        while ($row = $accountFilterResult->fetch_assoc()) {
            $accountKey = (string) ($row['account_key'] ?? 'none');
            $accountLabel = (string) ($row['account_name'] ?? '계정 없음');
            $accountDataAction = (string) ($row['data_action'] ?? 'include');
            $accountExpenseType = (string) ($row['expense_type'] ?? 'general');
            $entryCount = (int) ($row['entry_count'] ?? 0);
            $totalAmount = (float) ($row['total_amount'] ?? 0);
            $cashbookAccountFilterOptions[0]['entry_count'] += $entryCount;
            $cashbookAccountFilterOptions[0]['total_amount'] += $totalAmount;
            $cashbookAccountFilterOptions[] = [
                'key' => $accountKey,
                'label' => $accountLabel,
                'data_action' => $accountDataAction,
                'expense_type' => $accountExpenseType,
                'entry_count' => $entryCount,
                'total_amount' => $totalAmount,
                'link' => '/?' . http_build_query($accountButtonQueryBase + ['cashbook_account' => $accountKey]),
            ];
            if ($cashbookAccountFilter === $accountKey) {
                $cashbookSelectedAccountLabel = $accountLabel;
            }
        }
        $accountFilterStmt->close();
    }
    if ($cashbookAccountFilter === 'all') {
        $cashbookSelectedAccountLabel = '전체 계정';
    } elseif ($cashbookAccountFilter === 'sales') {
        $cashbookSelectedAccountLabel = '매출';
    } elseif ($cashbookAccountFilter === 'income') {
        $cashbookSelectedAccountLabel = '입금계정';
    } elseif ($cashbookAccountFilter === 'none') {
        $cashbookSelectedAccountLabel = '계정 없음';
    }

    $accountResult = $appDb->query(
        "SELECT id, account_name, expense_type, data_action
         FROM app_expense_accounts
         WHERE is_active = 1
         ORDER BY CASE
            WHEN data_action = 'include' AND expense_type = 'general' THEN 0
            WHEN data_action = 'include' AND expense_type = 'fixed' THEN 1
            WHEN data_action = 'ignore' AND expense_type = 'general' THEN 2
            WHEN data_action = 'ignore' AND expense_type = 'fixed' THEN 3
            ELSE 4
         END, sort_order, account_name"
    );
    if ($accountResult) {
        while ($row = $accountResult->fetch_assoc()) {
            $cashbookAccountOptions[] = $row;
        }
        $accountResult->free();
    }

    $editCashbookId = max(0, (int) ($_GET['edit_cashbook'] ?? 0));
    if ($editCashbookId > 0) {
        $stmt = $appDb->prepare('SELECT * FROM app_cashbook_entries WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $editCashbookId);
            $stmt->execute();
            $editCashbookEntry = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }
    $editCashbookExpenseId = max(0, (int) ($_GET['edit_cashbook_expense'] ?? 0));
    if ($editCashbookExpenseId > 0) {
        $stmt = $appDb->prepare("SELECT * FROM app_expense_entries WHERE id = ? AND source_type <> 'cashbook' LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $editCashbookExpenseId);
            $stmt->execute();
            $editCashbookExpenseEntry = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }

    $summaryStmt = $appDb->prepare(
        "SELECT
            COUNT(*) AS entry_count,
            COALESCE(SUM(CASE WHEN transaction_type = 'in' THEN amount ELSE 0 END), 0) AS total_in,
            COALESCE(SUM(CASE WHEN transaction_type = 'out' THEN amount ELSE 0 END), 0) AS total_out
         FROM (
            SELECT restaurant_name, entry_date, transaction_type, account_id, account_name, amount
            FROM app_cashbook_entries
            UNION ALL
            SELECT
                restaurant_name,
                expense_date AS entry_date,
                CASE WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 OR INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'in' ELSE 'out' END AS transaction_type,
                account_id,
                account_name,
                amount
            FROM app_expense_entries
            WHERE source_type <> 'cashbook'
         ) cashbook_all
         WHERE entry_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
           AND (
                ? = 'all'
                OR (? = 'sales' AND INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0)
                OR (? = 'income' AND transaction_type = 'in' AND INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) = 0)
                OR (? = 'none' AND transaction_type <> 'in' AND (account_id IS NULL OR account_id = 0))
                OR (? REGEXP '^[0-9]+$' AND account_id = CAST(? AS UNSIGNED))
           )"
    );
    if ($summaryStmt) {
        $summaryStmt->bind_param(
            'ssssssssss',
            $cashbookStartDate,
            $cashbookEndDate,
            $cashbookRestaurant,
            $cashbookRestaurant,
            $cashbookAccountFilter,
            $cashbookAccountFilter,
            $cashbookAccountFilter,
            $cashbookAccountFilter,
            $cashbookAccountFilter,
            $cashbookAccountFilter
        );
        $summaryStmt->execute();
        $cashbookSummary = $summaryStmt->get_result()->fetch_assoc() ?: [];
        $summaryStmt->close();
    }

    $rowStmt = $appDb->prepare(
        "SELECT *
         FROM (
            SELECT
                id,
                restaurant_name,
                entry_date,
                CASE WHEN transaction_type = 'in' OR INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 OR INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'in' ELSE transaction_type END AS transaction_type,
                account_id,
                CASE
                    WHEN INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN '매출'
                    WHEN transaction_type = 'in' OR INSTR(COALESCE(account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN '입금계정'
                    ELSE account_name
                END AS account_name,
                account_name AS raw_account_name,
                amount,
                allocation_period,
                memo,
                'cashbook' AS record_origin,
                '현금출납' AS source_label,
                NULL AS source_sheet,
                NULL AS source_row,
                NULL AS expense_type
            FROM app_cashbook_entries
            UNION ALL
            SELECT
                e.id,
                e.restaurant_name,
                e.expense_date AS entry_date,
                CASE WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 OR INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN 'in' ELSE 'out' END AS transaction_type,
                e.account_id,
                CASE
                    WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0 THEN '매출'
                    WHEN INSTR(COALESCE(e.account_name, '') COLLATE utf8mb4_unicode_ci, '입금' COLLATE utf8mb4_unicode_ci) > 0 THEN '입금계정'
                    ELSE e.account_name
                END AS account_name,
                e.account_name AS raw_account_name,
                e.amount,
                e.allocation_period,
                e.memo,
                'expense' AS record_origin,
                CASE
                    WHEN e.source_type = 'excel' THEN '엑셀'
                    WHEN e.source_type = 'manual' THEN '수기경비'
                    ELSE e.source_type
                END AS source_label,
                e.source_sheet,
                e.source_row,
                COALESCE(a.expense_type, 'general') AS expense_type
            FROM app_expense_entries e
            LEFT JOIN app_expense_accounts a ON a.id = e.account_id
            WHERE e.source_type <> 'cashbook'
         ) cashbook_all
         WHERE entry_date BETWEEN ? AND ?
           AND (? = 'all' OR restaurant_name = ?)
           AND (
                ? = 'all'
                OR (? = 'sales' AND INSTR(COALESCE(raw_account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) > 0)
                OR (? = 'income' AND transaction_type = 'in' AND INSTR(COALESCE(raw_account_name, '') COLLATE utf8mb4_unicode_ci, '총매출액' COLLATE utf8mb4_unicode_ci) = 0)
                OR (? = 'none' AND transaction_type <> 'in' AND (account_id IS NULL OR account_id = 0))
                OR (? REGEXP '^[0-9]+$' AND account_id = CAST(? AS UNSIGNED))
           )
         ORDER BY entry_date DESC, id DESC
         LIMIT 200"
    );
    if ($rowStmt) {
        $rowStmt->bind_param(
            'ssssssssss',
            $cashbookStartDate,
            $cashbookEndDate,
            $cashbookRestaurant,
            $cashbookRestaurant,
            $cashbookAccountFilter,
            $cashbookAccountFilter,
            $cashbookAccountFilter,
            $cashbookAccountFilter,
            $cashbookAccountFilter,
            $cashbookAccountFilter
        );
        $rowStmt->execute();
        $rowResult = $rowStmt->get_result();
        while ($row = $rowResult->fetch_assoc()) {
            $cashbookRows[] = $row;
        }
        $rowStmt->close();
    }

    $cashbookBalance = (float) ($cashbookSummary['total_in'] ?? 0) - (float) ($cashbookSummary['total_out'] ?? 0);
    $metricCards = [
        ['label' => '현금입금', 'value' => number_format((float) ($cashbookSummary['total_in'] ?? 0)) . '원', 'note' => $cashbookDisplayRange],
        ['label' => '현금출금', 'value' => number_format((float) ($cashbookSummary['total_out'] ?? 0)) . '원', 'note' => '경비 계정 연결 가능'],
        ['label' => '현금증감', 'value' => number_format($cashbookBalance) . '원', 'note' => '입금 - 출금'],
        ['label' => '기록건수', 'value' => number_format((int) ($cashbookSummary['entry_count'] ?? 0)) . '건', 'note' => ($cashbookRestaurant === 'all' ? '전체 업체' : $cashbookRestaurant) . ' · ' . $cashbookSelectedAccountLabel],
    ];
}

if ($pageKey === 'signup-requests' && $appDb instanceof mysqli) {
    $roleResult = $appDb->query("SELECT id, code, name, level FROM app_roles WHERE code <> 'super_admin' ORDER BY level DESC, id");
    if ($roleResult) {
        while ($row = $roleResult->fetch_assoc()) {
            $roleRows[] = $row;
        }
        $roleResult->free();
    }

    $reviewId = max(0, (int) ($_GET['review'] ?? 0));
    if ($reviewId > 0) {
        $stmt = $appDb->prepare(
            'SELECT sr.*, reviewer.name AS reviewer_name, restaurant.name AS restaurant_name
             FROM app_signup_requests sr
             LEFT JOIN app_users reviewer ON reviewer.id = sr.reviewed_by
             LEFT JOIN app_restaurants restaurant ON restaurant.id = sr.restaurant_id
             WHERE sr.id = ?
             LIMIT 1'
        );
        $stmt->bind_param('i', $reviewId);
        $stmt->execute();
        $reviewSignupRequest = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    $requestResult = $appDb->query(
        'SELECT sr.*, reviewer.name AS reviewer_name, restaurant.name AS restaurant_name
         FROM app_signup_requests sr
         LEFT JOIN app_users reviewer ON reviewer.id = sr.reviewed_by
         LEFT JOIN app_restaurants restaurant ON restaurant.id = sr.restaurant_id
         ORDER BY FIELD(sr.status, "pending", "approved", "rejected"), sr.created_at DESC, sr.id DESC
         LIMIT 100'
    );
    if ($requestResult) {
        while ($row = $requestResult->fetch_assoc()) {
            $signupRequestRows[] = $row;
        }
        $requestResult->free();
    }

    $signupCounts = [
        'pending' => 0,
        'approved' => 0,
        'rejected' => 0,
        'today' => 0,
    ];
    $result = $appDb->query('SELECT status, COUNT(*) AS cnt FROM app_signup_requests GROUP BY status');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $signupCounts[(string) $row['status']] = (int) $row['cnt'];
        }
        $result->free();
    }
    $result = $appDb->query('SELECT COUNT(*) AS cnt FROM app_signup_requests WHERE created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY');
    if ($result) {
        $row = $result->fetch_assoc();
        $signupCounts['today'] = (int) ($row['cnt'] ?? 0);
        $result->free();
    }

    $metricCards = [
        [
            'label' => '대기',
            'value' => number_format($signupCounts['pending']) . '건',
            'note' => '검토 필요',
        ],
        [
            'label' => '승인',
            'value' => number_format($signupCounts['approved']) . '건',
            'note' => '회원 등록 완료',
        ],
        [
            'label' => '반려',
            'value' => number_format($signupCounts['rejected']) . '건',
            'note' => '가입 보류',
        ],
        [
            'label' => '오늘 신청',
            'value' => number_format($signupCounts['today']) . '건',
            'note' => date('Y-m-d'),
        ],
    ];
}

if ($pageKey === 'users' && $appDb instanceof mysqli) {
    $roleResult = $appDb->query('SELECT id, code, name, level FROM app_roles ORDER BY level DESC, id');
    if ($roleResult) {
        while ($row = $roleResult->fetch_assoc()) {
            $roleRows[] = $row;
        }
        $roleResult->free();
    }

    $userResult = $appDb->query(
        "SELECT
            u.id, u.restaurant_id, u.username, u.name, u.email, u.phone, u.status, u.last_login_at, u.created_at,
            r.name AS role_name, r.code AS role_code, r.level AS role_level,
            restaurant.name AS restaurant_name
         FROM app_users u
         JOIN app_roles r ON r.id = u.role_id
         LEFT JOIN app_restaurants restaurant ON restaurant.id = u.restaurant_id
         ORDER BY r.level DESC, u.id"
    );
    if ($userResult) {
        while ($row = $userResult->fetch_assoc()) {
            $userRows[] = $row;
        }
        $userResult->free();
    }

    $totalUsers = count($userRows);
    $activeUsers = 0;
    $blockedUsers = 0;
    $adminUsers = 0;
    foreach ($userRows as $userRow) {
        if ((string) $userRow['status'] === 'active') {
            $activeUsers++;
        }
        if ((string) $userRow['status'] === 'blocked') {
            $blockedUsers++;
        }
        if ((int) $userRow['role_level'] >= 50) {
            $adminUsers++;
        }
    }
    $metricCards = [
        [
            'label' => '사용자',
            'value' => number_format($totalUsers) . '명',
            'note' => '전체 등록 회원',
        ],
        [
            'label' => '활성',
            'value' => number_format($activeUsers) . '명',
            'note' => '로그인 가능',
        ],
        [
            'label' => '잠금',
            'value' => number_format($blockedUsers) . '명',
            'note' => '차단 상태',
        ],
        [
            'label' => '관리자',
            'value' => number_format($adminUsers) . '명',
            'note' => '관리 권한 보유',
        ],
    ];

    $editId = max(0, (int) ($_GET['edit'] ?? 0));
    if ($editId > 0) {
        $stmt = $appDb->prepare(
            "SELECT id, role_id, restaurant_id, username, name, email, phone, status
             FROM app_users
             WHERE id = ?
             LIMIT 1"
        );
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $editUser = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }
}

if ($pageKey === 'roles' && $appDb instanceof mysqli) {
    syncRoleMenuPermissions($appDb);

    $roleResult = $appDb->query(
        "SELECT r.id, r.code, r.name, r.level, r.description, COUNT(u.id) AS user_count
         FROM app_roles r
         LEFT JOIN app_users u ON u.role_id = r.id
         GROUP BY r.id, r.code, r.name, r.level, r.description
         ORDER BY r.level DESC, r.id"
    );
    if ($roleResult) {
        while ($row = $roleResult->fetch_assoc()) {
            $roleRows[] = $row;
        }
        $roleResult->free();
    }

    $editRoleId = max(0, (int) ($_GET['edit_role'] ?? 0));
    if ($editRoleId > 0) {
        $stmt = $appDb->prepare('SELECT id, code, name, level, description FROM app_roles WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editRoleId);
        $stmt->execute();
        $editRole = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    $permissionRoleId = max(0, (int) ($_GET['perm_role'] ?? ($editRole['id'] ?? ($roleRows[0]['id'] ?? 0))));
    if ($permissionRoleId > 0) {
        $stmt = $appDb->prepare(
            "SELECT
                g.label AS group_label,
                m.page_key,
                m.label AS menu_label,
                COALESCE(p.can_view, 0) AS can_view,
                COALESCE(p.can_manage, 0) AS can_manage
             FROM app_menu_groups g
             JOIN app_menus m ON m.group_id = g.id
             LEFT JOIN app_role_permissions p ON p.page_key = m.page_key AND p.role_id = ?
             WHERE g.is_active = 1
               AND m.is_active = 1
             ORDER BY g.sort_order, g.id, m.sort_order, m.id"
        );
        $stmt->bind_param('i', $permissionRoleId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $rolePermissionGroups[(string) $row['group_label']][] = $row;
        }
        $stmt->close();
    }

    $metricCards = [
        [
            'label' => '등급',
            'value' => number_format(count($roleRows)) . '개',
            'note' => '등록된 회원등급',
        ],
        [
            'label' => '메뉴권한',
            'value' => '0건',
            'note' => '보기 권한 설정',
        ],
        [
            'label' => '등록권한',
            'value' => '0개',
            'note' => '회원등록 가능 등급',
        ],
        [
            'label' => '승인권한',
            'value' => '0개',
            'note' => '가입승인 가능 등급',
        ],
    ];

    $result = $appDb->query('SELECT COUNT(*) AS cnt FROM app_role_permissions WHERE can_view = 1');
    if ($result) {
        $row = $result->fetch_assoc();
        $metricCards[1]['value'] = number_format((int) ($row['cnt'] ?? 0)) . '건';
        $result->free();
    }

    $result = $appDb->query("SELECT COUNT(DISTINCT role_id) AS cnt FROM app_role_permissions WHERE page_key = 'users' AND can_manage = 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $metricCards[2]['value'] = number_format((int) ($row['cnt'] ?? 0)) . '개';
        $result->free();
    }

    $result = $appDb->query("SELECT COUNT(DISTINCT role_id) AS cnt FROM app_role_permissions WHERE page_key = 'signup-requests' AND can_manage = 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $metricCards[3]['value'] = number_format((int) ($row['cnt'] ?? 0)) . '개';
        $result->free();
    }
}
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GJMEAT 식당관리</title>
    <link rel="icon" href="/assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/app.css?v=20260715-password-change-button-01">
    <link rel="stylesheet" href="/assets/css/hr.css?v=20260714-payroll-scroll-10">
</head>
<body class="page-<?= h($pageKey) ?>">
<div class="app-shell">
    <aside class="sidebar" id="app-sidebar">
        <div class="brand">
            <span class="brand-mark favicon-mark"><img src="/assets/images/favicon.svg" alt=""></span>
            <div>
                <strong>GJMEAT</strong>
                <span>Restaurant Office</span>
            </div>
            <button class="mobile-nav-close" type="button" data-mobile-nav-close aria-label="메뉴 닫기">
                <?= icon('x') ?>
            </button>
        </div>

        <nav class="nav">
            <?php foreach ($menuGroups as $groupIndex => $group): ?>
                <?php $isGroupOpen = array_key_exists($pageKey, $group['items']); ?>
                <section class="nav-group <?= $isGroupOpen ? 'open' : 'collapsed' ?>" data-nav-group="group-<?= (int) $groupIndex ?>">
                    <button class="nav-group-toggle" type="button" aria-expanded="<?= $isGroupOpen ? 'true' : 'false' ?>">
                        <span><?= h($group['label']) ?></span>
                        <?= icon('menu') ?>
                    </button>
                    <div class="nav-items">
                        <?php foreach ($group['items'] as $key => $item): ?>
                            <a class="<?= $key === $pageKey ? 'active' : '' ?>" href="/?page=<?= h($key) ?>">
                                <span class="nav-label">
                                    <?= icon(menuIcon($key)) ?>
                                    <span><?= h($item['label']) ?></span>
                                </span>
                                <em><?= h($item['badge']) ?></em>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </nav>
    </aside>
    <button class="mobile-nav-backdrop" type="button" data-mobile-nav-close aria-label="메뉴 닫기"></button>

    <main class="main">
        <header class="topbar">
            <button class="mobile-nav-toggle" type="button" data-mobile-nav-toggle aria-controls="app-sidebar" aria-expanded="false">
                <?= icon('menu') ?>
                <span>메뉴</span>
            </button>
            <div>
                <p class="eyebrow">다중 식당 운영관리</p>
                <h1><?= h($page['title']) ?></h1>
            </div>
            <div class="user-state topbar-logout">
                <button class="topbar-password-link" type="button" data-password-modal-open><?= icon('settings') ?><span>비번변경</span></button>
                <form class="logout-form" method="post" action="/">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit"><?= icon('key') ?><span>로그아웃</span></button>
                </form>
            </div>
        </header>

        <?php if (!in_array($pageKey, ['integrated-stats', 'sales-report', 'menu-report', 'employee-stats', 'food-cost'], true)): ?>
            <section class="summary-band">
                <div>
                    <p><?= h($page['summary']) ?></p>
                    <?php if (!$dbReady): ?>
                        <small><?= h((string) $dbError) ?></small>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($flashSuccess || $flashError): ?>
            <div class="notice <?= $flashSuccess ? 'ok' : 'warn' ?>">
                <?= icon($flashSuccess ? 'check' : 'alert') ?>
                <span><?= h((string) ($flashSuccess ?: $flashError)) ?></span>
            </div>
        <?php endif; ?>

        <div class="password-change-modal<?= (($_GET['password'] ?? '') === 'change') ? ' is-open' : '' ?>" data-password-modal aria-hidden="<?= (($_GET['password'] ?? '') === 'change') ? 'false' : 'true' ?>">
            <button class="password-change-backdrop" type="button" data-password-modal-close aria-label="비밀번호 변경 닫기"></button>
            <section class="password-change-card" role="dialog" aria-modal="true" aria-label="비밀번호 변경">
                <div class="password-change-head">
                    <div>
                        <h2>비밀번호 변경</h2>
                        <p>현재 비밀번호를 확인한 뒤 새 비밀번호로 변경합니다.</p>
                    </div>
                    <button type="button" data-password-modal-close aria-label="비밀번호 변경 닫기"><?= icon('x') ?></button>
                </div>
                <form class="admin-form password-change-form" method="post" action="/">
                    <input type="hidden" name="action" value="password_change">
                    <input type="hidden" name="redirect_page" value="<?= h($pageKey) ?>">
                    <label>
                        <span>현재 비밀번호</span>
                        <input type="password" name="current_password" autocomplete="current-password" required>
                    </label>
                    <label>
                        <span>새 비밀번호</span>
                        <input type="password" name="new_password" autocomplete="new-password" minlength="8" required>
                    </label>
                    <label>
                        <span>새 비밀번호 확인</span>
                        <input type="password" name="new_password_confirm" autocomplete="new-password" minlength="8" required>
                    </label>
                    <div class="form-actions password-change-actions">
                        <button type="submit"><?= icon('check') ?><span>변경</span></button>
                        <button class="secondary-action" type="button" data-password-modal-close>취소</button>
                    </div>
                </form>
            </section>
        </div>

        <?php if (in_array($pageKey, $hrDataPages, true)): ?>
            <?php $latestHrImport = $hrImportRows[0] ?? null; ?>
            <section class="hr-import-inline" aria-label="엑셀 업로드 기준">
                <?= icon('file') ?>
                <strong>엑셀 기준</strong>
                <span><?= h($hrFilterStartDate) ?> ~ <?= h($hrFilterEndDate) ?></span>
                <span><?= h($hrFilterRestaurant === 'all' ? '전체 업체' : $hrFilterRestaurant) ?></span>
                <span><?= number_format((int) ($hrSummary['record_count'] ?? 0)) ?>건 조회</span>
                <?php if ($latestHrImport): ?>
                    <span><?= h((string) ($latestHrImport['original_filename'] ?? '직원 엑셀')) ?></span>
                    <span><?= h((string) ($latestHrImport['imported_at'] ?? '')) ?></span>
                <?php else: ?>
                    <span>등록된 직원 엑셀 없음</span>
                <?php endif; ?>
                <a href="/?page=excel-imports"><?= icon('file') ?><span>엑셀등록/관리</span></a>
            </section>
        <?php endif; ?>

        <?php
        $hrLiveCards = $pageKey === 'attendance'
            ? $attendanceLiveCards
            : ($pageKey === 'schedule' ? $scheduleLiveCards : []);
        ?>
        <?php if ($hrLiveCards): ?>
            <section class="attendance-live-strip <?= $pageKey === 'schedule' ? 'schedule-live-strip' : '' ?>" aria-label="<?= $pageKey === 'schedule' ? '근무표 현황' : '근태 현황' ?>">
                <?php foreach ($hrLiveCards as $card): ?>
                    <article class="attendance-live-card <?= h((string) ($card['tone'] ?? '')) ?>">
                        <div class="attendance-live-icon"><?= icon((string) ($card['icon'] ?? 'clock')) ?></div>
                        <div>
                            <strong><?= h((string) ($card['value'] ?? '0')) ?><span><?= h((string) ($card['unit'] ?? '')) ?></span></strong>
                            <small><?php if (!empty($card['pulse'])): ?><i aria-hidden="true"></i><?php endif; ?><?= h((string) ($card['label'] ?? '')) ?></small>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php elseif (!in_array($pageKey, ['integrated-stats', 'sales-report', 'menu-report', 'employee-stats', 'food-cost'], true)): ?>
            <section class="metric-grid" aria-label="주요 지표">
                <?php foreach ($metricCards as $index => $card): ?>
                    <article class="metric-card">
                        <div class="metric-icon"><?= icon(metricIcon($index)) ?></div>
                        <span><?= h($card['label']) ?></span>
                        <strong><?= h($card['value']) ?></strong>
                        <small><?= h($card['note']) ?></small>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <section class="work-area <?= $pageKey === 'dashboard' ? 'dashboard-area' : ($pageKey === 'users' ? 'user-management-area' : ($pageKey === 'roles' ? 'roles-management-area' : ($pageKey === 'orders' ? 'purchase-request-area' : ($pageKey === 'vendors' ? 'purchase-vendor-area' : ($pageKey === 'purchases' ? 'purchase-ledger-area' : ($pageKey === 'cashbook' ? 'cashbook-management-area' : (in_array($pageKey, ['expense', 'fixed-expense'], true) ? 'expense-management-area' : ($pageKey === 'products' ? 'products-management-area' : ($pageKey === 'employees' ? 'employees-management-area' : ($pageKey === 'hr-settings' ? 'hr-settings-management-area' : (in_array($pageKey, $hrOperationalPages, true) ? 'hr-work-management-area' : ($pageKey === 'employee-stats' ? 'employee-stats-report-area' : ($pageKey === 'excel-imports' ? 'excel-import-management-area' : ($pageKey === 'cost-history' ? 'cost-history-management-area' : ($pageKey === 'signup-requests' ? 'signup-request-area' : ($pageKey === 'menu-management' ? 'menu-management-area' : ($pageKey === 'codes' ? 'codes-management-area' : ($pageKey === 'restaurants' ? 'restaurants-management-area' : ($pageKey === 'restaurant-settings' ? 'restaurant-settings-area' : (in_array($pageKey, $salesReportPages, true) || in_array($pageKey, ['integrated-stats', 'profit', 'food-cost', 'labor-cost', 'expense-ratio'], true) ? 'sales-management-area' : '')))))))))))))))))))) ?> <?= $pageKey === 'schedule' ? 'schedule-calendar-area' : '' ?> <?= in_array($pageKey, ['integrated-stats', 'sales-report', 'menu-report', 'profit', 'food-cost', 'labor-cost', 'expense-ratio'], true) ? 'no-side-panel' : '' ?>">
            <?php if ($pageKey === 'products'): ?>
                <?php $productMobileActiveTab = $editProduct ? 'form' : 'list'; ?>
                <div class="product-mobile-tabs" data-product-mobile-tabs role="tablist" aria-label="상품관리 보기">
                    <button type="button" class="<?= $productMobileActiveTab === 'list' ? 'active' : '' ?>" data-product-tab-button="list" role="tab" aria-selected="<?= $productMobileActiveTab === 'list' ? 'true' : 'false' ?>">상품목록</button>
                    <button type="button" class="<?= $productMobileActiveTab === 'form' ? 'active' : '' ?>" data-product-tab-button="form" role="tab" aria-selected="<?= $productMobileActiveTab === 'form' ? 'true' : 'false' ?>">상품등록</button>
                    <button type="button" class="<?= $productMobileActiveTab === 'history' ? 'active' : '' ?>" data-product-tab-button="history" role="tab" aria-selected="<?= $productMobileActiveTab === 'history' ? 'true' : 'false' ?>">원가이력</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'excel-imports'): ?>
                <?php
                    $excelMobileActiveTab = 'history';
                    if ($excelImportPreview) {
                        $excelPreviewImportType = (string) ($excelImportPreview['import_type'] ?? '');
                        $excelMobileActiveTab = $excelPreviewImportType === 'employee' ? 'employee' : 'expense';
                    }
                ?>
                <div class="excel-mobile-tabs" data-excel-mobile-tabs role="tablist" aria-label="신규데이터 등록 보기">
                    <button type="button" class="<?= $excelMobileActiveTab === 'history' ? 'active' : '' ?>" data-excel-tab-button="history" role="tab" aria-selected="<?= $excelMobileActiveTab === 'history' ? 'true' : 'false' ?>">등록내역</button>
                    <button type="button" class="<?= $excelMobileActiveTab === 'employee' ? 'active' : '' ?>" data-excel-tab-button="employee" role="tab" aria-selected="<?= $excelMobileActiveTab === 'employee' ? 'true' : 'false' ?>">직원</button>
                    <button type="button" class="<?= $excelMobileActiveTab === 'sales' ? 'active' : '' ?>" data-excel-tab-button="sales" role="tab" aria-selected="<?= $excelMobileActiveTab === 'sales' ? 'true' : 'false' ?>">매출</button>
                    <button type="button" class="<?= $excelMobileActiveTab === 'cost' ? 'active' : '' ?>" data-excel-tab-button="cost" role="tab" aria-selected="<?= $excelMobileActiveTab === 'cost' ? 'true' : 'false' ?>">원가</button>
                    <button type="button" class="<?= $excelMobileActiveTab === 'expense' ? 'active' : '' ?>" data-excel-tab-button="expense" role="tab" aria-selected="<?= $excelMobileActiveTab === 'expense' ? 'true' : 'false' ?>">경비</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'employees'): ?>
                <?php $employeeMobileActiveTab = $editEmployee ? 'form' : 'list'; ?>
                <div class="employee-mobile-tabs" data-employee-mobile-tabs role="tablist" aria-label="직원관리 보기">
                    <button type="button" class="<?= $employeeMobileActiveTab === 'list' ? 'active' : '' ?>" data-employee-tab-button="list" role="tab" aria-selected="<?= $employeeMobileActiveTab === 'list' ? 'true' : 'false' ?>">직원목록</button>
                    <button type="button" class="<?= $employeeMobileActiveTab === 'form' ? 'active' : '' ?>" data-employee-tab-button="form" role="tab" aria-selected="<?= $employeeMobileActiveTab === 'form' ? 'true' : 'false' ?>">직원등록</button>
                    <button type="button" class="<?= $employeeMobileActiveTab === 'history' ? 'active' : '' ?>" data-employee-tab-button="history" role="tab" aria-selected="<?= $employeeMobileActiveTab === 'history' ? 'true' : 'false' ?>">급여이력</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'vendors'): ?>
                <?php $vendorMobileActiveTab = $editPurchaseVendor || $editPurchaseCategory ? 'form' : 'list'; ?>
                <div class="vendor-mobile-tabs" data-vendor-mobile-tabs role="tablist" aria-label="거래처 관리 보기">
                    <button type="button" class="<?= $vendorMobileActiveTab === 'list' ? 'active' : '' ?>" data-vendor-tab-button="list" role="tab" aria-selected="<?= $vendorMobileActiveTab === 'list' ? 'true' : 'false' ?>">거래처 목록</button>
                    <button type="button" class="<?= $vendorMobileActiveTab === 'form' ? 'active' : '' ?>" data-vendor-tab-button="form" role="tab" aria-selected="<?= $vendorMobileActiveTab === 'form' ? 'true' : 'false' ?>">등록/수정</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'purchases'): ?>
                <?php $purchaseMobileActiveTab = $editPurchaseLedgerEntry ? 'form' : 'list'; ?>
                <div class="purchase-mobile-tabs" data-purchase-mobile-tabs role="tablist" aria-label="매입장 보기">
                    <button type="button" class="<?= $purchaseMobileActiveTab === 'list' ? 'active' : '' ?>" data-purchase-tab-button="list" role="tab" aria-selected="<?= $purchaseMobileActiveTab === 'list' ? 'true' : 'false' ?>">매입 내역</button>
                    <button type="button" class="<?= $purchaseMobileActiveTab === 'form' ? 'active' : '' ?>" data-purchase-tab-button="form" role="tab" aria-selected="<?= $purchaseMobileActiveTab === 'form' ? 'true' : 'false' ?>">매입 등록</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'cashbook'): ?>
                <?php $cashbookMobileActiveTab = $editCashbookEntry || $editCashbookExpenseEntry ? 'form' : 'list'; ?>
                <div class="cashbook-mobile-tabs" data-cashbook-mobile-tabs role="tablist" aria-label="현금출납 보기">
                    <button type="button" class="<?= $cashbookMobileActiveTab === 'list' ? 'active' : '' ?>" data-cashbook-tab-button="list" role="tab" aria-selected="<?= $cashbookMobileActiveTab === 'list' ? 'true' : 'false' ?>">현금출납 내역</button>
                    <button type="button" class="<?= $cashbookMobileActiveTab === 'form' ? 'active' : '' ?>" data-cashbook-tab-button="form" role="tab" aria-selected="<?= $cashbookMobileActiveTab === 'form' ? 'true' : 'false' ?>">현금출납 등록</button>
                </div>
            <?php endif; ?>
            <?php if (in_array($pageKey, ['expense', 'fixed-expense'], true)): ?>
                <?php $expenseMobileActiveTab = $editExpenseEntry || $editExpenseAccount ? 'form' : 'list'; ?>
                <div class="expense-mobile-tabs" data-expense-mobile-tabs role="tablist" aria-label="<?= $pageKey === 'fixed-expense' ? '고정경비' : '경비' ?> 보기">
                    <button type="button" class="<?= $expenseMobileActiveTab === 'list' ? 'active' : '' ?>" data-expense-tab-button="list" role="tab" aria-selected="<?= $expenseMobileActiveTab === 'list' ? 'true' : 'false' ?>"><?= $pageKey === 'fixed-expense' ? '고정경비 내역' : '경비 내역' ?></button>
                    <button type="button" class="<?= $expenseMobileActiveTab === 'form' ? 'active' : '' ?>" data-expense-tab-button="form" role="tab" aria-selected="<?= $expenseMobileActiveTab === 'form' ? 'true' : 'false' ?>"><?= $pageKey === 'fixed-expense' ? '고정경비 등록' : '경비 등록' ?></button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'users'): ?>
                <?php $userMobileActiveTab = $editUser ? 'form' : 'list'; ?>
                <div class="user-mobile-tabs" data-user-mobile-tabs role="tablist" aria-label="회원관리 보기">
                    <button type="button" class="<?= $userMobileActiveTab === 'list' ? 'active' : '' ?>" data-user-tab-button="list" role="tab" aria-selected="<?= $userMobileActiveTab === 'list' ? 'true' : 'false' ?>">회원목록</button>
                    <button type="button" class="<?= $userMobileActiveTab === 'form' ? 'active' : '' ?>" data-user-tab-button="form" role="tab" aria-selected="<?= $userMobileActiveTab === 'form' ? 'true' : 'false' ?>">회원 등록</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'roles'): ?>
                <?php $roleMobileActiveTab = $editRole ? 'form' : (isset($_GET['perm_role']) ? 'permissions' : 'list'); ?>
                <div class="role-mobile-tabs" data-role-mobile-tabs role="tablist" aria-label="회원등급 관리 보기">
                    <button type="button" class="<?= $roleMobileActiveTab === 'list' ? 'active' : '' ?>" data-role-tab-button="list" role="tab" aria-selected="<?= $roleMobileActiveTab === 'list' ? 'true' : 'false' ?>">등급목록</button>
                    <button type="button" class="<?= $roleMobileActiveTab === 'form' ? 'active' : '' ?>" data-role-tab-button="form" role="tab" aria-selected="<?= $roleMobileActiveTab === 'form' ? 'true' : 'false' ?>">등급 추가</button>
                    <button type="button" class="<?= $roleMobileActiveTab === 'permissions' ? 'active' : '' ?>" data-role-tab-button="permissions" role="tab" aria-selected="<?= $roleMobileActiveTab === 'permissions' ? 'true' : 'false' ?>">권한 설정</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'menu-management'): ?>
                <?php $menuManagementActiveTab = $editMenuGroup ? 'group' : ($editMenu ? 'menu' : 'list'); ?>
                <div class="menu-management-tabs" data-menu-management-tabs role="tablist" aria-label="메뉴관리 보기">
                    <button type="button" class="<?= $menuManagementActiveTab === 'list' ? 'active' : '' ?>" data-menu-management-tab-button="list" role="tab" aria-selected="<?= $menuManagementActiveTab === 'list' ? 'true' : 'false' ?>">메뉴구성</button>
                    <button type="button" class="<?= $menuManagementActiveTab === 'group' ? 'active' : '' ?>" data-menu-management-tab-button="group" role="tab" aria-selected="<?= $menuManagementActiveTab === 'group' ? 'true' : 'false' ?>">그룹 등록</button>
                    <button type="button" class="<?= $menuManagementActiveTab === 'menu' ? 'active' : '' ?>" data-menu-management-tab-button="menu" role="tab" aria-selected="<?= $menuManagementActiveTab === 'menu' ? 'true' : 'false' ?>">메뉴 등록</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'codes'): ?>
                <?php $codeManagementActiveTab = $editCodeGroup ? 'group' : ($editCode ? 'code' : 'list'); ?>
                <div class="code-management-tabs" data-code-management-tabs role="tablist" aria-label="공통코드 보기">
                    <button type="button" class="<?= $codeManagementActiveTab === 'list' ? 'active' : '' ?>" data-code-management-tab-button="list" role="tab" aria-selected="<?= $codeManagementActiveTab === 'list' ? 'true' : 'false' ?>">코드구성</button>
                    <button type="button" class="<?= $codeManagementActiveTab === 'group' ? 'active' : '' ?>" data-code-management-tab-button="group" role="tab" aria-selected="<?= $codeManagementActiveTab === 'group' ? 'true' : 'false' ?>">그룹 등록</button>
                    <button type="button" class="<?= $codeManagementActiveTab === 'code' ? 'active' : '' ?>" data-code-management-tab-button="code" role="tab" aria-selected="<?= $codeManagementActiveTab === 'code' ? 'true' : 'false' ?>">코드 등록</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'cost-history'): ?>
                <?php $costHistoryMobileActiveTab = $editProductCostHistory || $editEmployeePayHistory ? 'form' : 'list'; ?>
                <div class="cost-history-mobile-tabs" data-cost-history-mobile-tabs role="tablist" aria-label="비용이력관리 보기">
                    <button type="button" class="<?= $costHistoryMobileActiveTab === 'list' ? 'active' : '' ?>" data-cost-history-tab-button="list" role="tab" aria-selected="<?= $costHistoryMobileActiveTab === 'list' ? 'true' : 'false' ?>">이력목록</button>
                    <button type="button" class="<?= $costHistoryMobileActiveTab === 'form' ? 'active' : '' ?>" data-cost-history-tab-button="form" role="tab" aria-selected="<?= $costHistoryMobileActiveTab === 'form' ? 'true' : 'false' ?>">이력 등록</button>
                </div>
            <?php endif; ?>
            <?php if ($pageKey === 'signup-requests'): ?>
                <?php
                $hasSignupRequestReviewTarget = (bool) $reviewSignupRequest || (bool) $signupRequestRows;
                $signupRequestMobileActiveTab = $hasSignupRequestReviewTarget && ((int) ($_GET['review'] ?? 0)) > 0 ? 'review' : 'list';
                ?>
                <?php if ($hasSignupRequestReviewTarget): ?>
                    <div class="signup-request-mobile-tabs" data-signup-request-mobile-tabs role="tablist" aria-label="가입신청 보기">
                        <button type="button" class="<?= $signupRequestMobileActiveTab === 'list' ? 'active' : '' ?>" data-signup-request-tab-button="list" role="tab" aria-selected="<?= $signupRequestMobileActiveTab === 'list' ? 'true' : 'false' ?>">신청목록</button>
                        <button type="button" class="<?= $signupRequestMobileActiveTab === 'review' ? 'active' : '' ?>" data-signup-request-tab-button="review" role="tab" aria-selected="<?= $signupRequestMobileActiveTab === 'review' ? 'true' : 'false' ?>">검토처리</button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <div class="panel<?= $pageKey === 'products' ? ' product-tab-panel' . (($productMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'excel-imports' ? ' excel-tab-panel' . (($excelMobileActiveTab ?? 'history') === 'history' ? ' is-active' : '') : '' ?><?= $pageKey === 'employees' ? ' employee-tab-panel' . (($employeeMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'users' ? ' user-tab-panel' . (($userMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'roles' ? ' role-tab-panel' . (($roleMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'menu-management' ? ' menu-management-tab-panel' . (($menuManagementActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'codes' ? ' code-management-tab-panel' . (($codeManagementActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'cost-history' ? ' cost-history-tab-panel' . (($costHistoryMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'signup-requests' ? ' signup-request-tab-panel' . (($signupRequestMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'vendors' ? ' vendor-tab-panel' . (($vendorMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'purchases' ? ' purchase-tab-panel' . (($purchaseMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= $pageKey === 'cashbook' ? ' cashbook-tab-panel' . (($cashbookMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?><?= in_array($pageKey, ['expense', 'fixed-expense'], true) ? ' expense-tab-panel' . (($expenseMobileActiveTab ?? 'list') === 'list' ? ' is-active' : '') : '' ?>"<?= $pageKey === 'products' ? ' data-product-tab-panel="list"' : '' ?><?= $pageKey === 'excel-imports' ? ' data-excel-tab-panel="history"' : '' ?><?= $pageKey === 'employees' ? ' data-employee-tab-panel="list"' : '' ?><?= $pageKey === 'users' ? ' data-user-tab-panel="list"' : '' ?><?= $pageKey === 'roles' ? ' data-role-tab-panel="list"' : '' ?><?= $pageKey === 'menu-management' ? ' data-menu-management-tab-panel="list"' : '' ?><?= $pageKey === 'codes' ? ' data-code-management-tab-panel="list"' : '' ?><?= $pageKey === 'cost-history' ? ' data-cost-history-tab-panel="list"' : '' ?><?= $pageKey === 'signup-requests' ? ' data-signup-request-tab-panel="list"' : '' ?><?= $pageKey === 'vendors' ? ' data-vendor-tab-panel="list"' : '' ?><?= $pageKey === 'purchases' ? ' data-purchase-tab-panel="list"' : '' ?><?= $pageKey === 'cashbook' ? ' data-cashbook-tab-panel="list"' : '' ?><?= in_array($pageKey, ['expense', 'fixed-expense'], true) ? ' data-expense-tab-panel="list"' : '' ?>>
                <div class="panel-head">
                    <?php if ($pageKey === 'integrated-stats'): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($integratedStatsPrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($integratedStatsDisplayRange ?: $integratedStatsSelectedDate) ?></strong>
                                <small><?= h(($integratedStatsPeriodMode === 'day' ? '일간' : ($integratedStatsPeriodMode === 'month' ? '월간' : '주간')) . ' 손익 기준 · ' . ($integratedStatsRestaurant === 'all' ? '전체 업체' : $integratedStatsRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($integratedStatsNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php elseif ($pageKey === 'purchases'): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($purchaseLedgerPrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($purchaseLedgerDisplayRange ?: $purchaseLedgerSelectedDate) ?></strong>
                                <small><?= h(($purchaseLedgerPeriod === 'day' ? '일간' : ($purchaseLedgerPeriod === 'month' ? '월간' : '주간')) . ' 매입 기준 · ' . ($purchaseLedgerRestaurant === 'all' ? '전체 업체' : $purchaseLedgerRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($purchaseLedgerNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php elseif (in_array($pageKey, ['expense', 'fixed-expense'], true)): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($expensePrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($expenseDisplayRange ?: $expenseSelectedDate) ?></strong>
                                <small><?= h(($expensePeriod === 'day' ? '일간' : ($expensePeriod === 'month' ? '월간' : '주간')) . ' 경비 기준 · ' . ($expenseRestaurant === 'all' ? '전체 업체' : $expenseRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($expenseNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php elseif ($pageKey === 'cashbook'): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($cashbookPrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($cashbookDisplayRange ?: $cashbookSelectedDate) ?></strong>
                                <small><?= h(($cashbookPeriod === 'day' ? '일간' : ($cashbookPeriod === 'week' ? '주간' : '월간')) . ' 현금출납 기준 · ' . ($cashbookRestaurant === 'all' ? '전체 업체' : $cashbookRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($cashbookNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php elseif ($pageKey === 'profit'): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($profitPrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($profitDisplayRange ?: $profitSelectedDate) ?></strong>
                                <small><?= h(($profitPeriodMode === 'day' ? '일간' : ($profitPeriodMode === 'month' ? '월간' : '주간')) . ' 손익 기준 · ' . ($profitRestaurant === 'all' ? '전체 식당' : $profitRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($profitNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php elseif ($pageKey === 'food-cost'): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($foodCostPrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($foodCostDisplayRange ?: $foodCostSelectedDate) ?></strong>
                                <small><?= h(($foodCostPeriodMode === 'day' ? '일간' : ($foodCostPeriodMode === 'month' ? '월간' : '주간')) . ' 원가율 기준 · ' . ($foodCostRestaurant === 'all' ? '전체 식당' : $foodCostRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($foodCostNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php elseif ($pageKey === 'labor-cost'): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($laborCostPrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($laborCostDisplayRange ?: $laborCostSelectedDate) ?></strong>
                                <small><?= h(($laborCostPeriodMode === 'day' ? '일간' : ($laborCostPeriodMode === 'month' ? '월간' : '주간')) . ' 인건비율 기준 · ' . ($laborCostRestaurant === 'all' ? '전체 식당' : $laborCostRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($laborCostNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php elseif ($pageKey === 'expense-ratio'): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($expenseRatioPrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($expenseRatioDisplayRange ?: $expenseRatioSelectedDate) ?></strong>
                                <small><?= h(($expenseRatioPeriodMode === 'day' ? '일간' : ($expenseRatioPeriodMode === 'month' ? '월간' : '주간')) . ' 경비율 기준 · ' . ($expenseRatioRestaurant === 'all' ? '전체 식당' : $expenseRatioRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($expenseRatioNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php elseif (in_array($pageKey, $salesReportPages, true)): ?>
                        <div class="sales-period-heading">
                            <a class="sales-period-nav-button" href="<?= h($salesPrevPeriodLink) ?>" aria-label="이전 기간">&lt;</a>
                            <span>
                                <strong><?= h($salesDisplayRange ?: $salesSelectedDate) ?></strong>
                                <small><?= h(($salesPeriodMode === 'day' ? '일간' : ($salesPeriodMode === 'month' ? '월간' : ($salesPeriodMode === 'year' ? '연간' : '주간'))) . ' 매출 기준 · ' . ($salesSelectedRestaurant === 'all' ? '전체 업체' : $salesSelectedRestaurant)) ?></small>
                            </span>
                            <a class="sales-period-nav-button next" href="<?= h($salesNextPeriodLink) ?>" aria-label="다음 기간">&gt;</a>
                        </div>
                    <?php else: ?>
                        <h2><?= h($pageKey === 'dashboard' ? '식당별 월간 그래프' : (in_array($pageKey, $hrDataPages, true) ? ($hrPageTableTitles[$pageKey] ?? (string) $page['title']) : ((string) $page['title'] . ' 항목'))) ?></h2>
                    <?php endif; ?>
                    <?php if ($pageKey === 'products'): ?>
                        <form class="product-store-filter" method="get" action="/">
                            <input type="hidden" name="page" value="products">
                            <select name="product_store" onchange="this.form.submit()" aria-label="업소 선택">
                                <option value="all" <?= $selectedProductStore === 'all' ? 'selected' : '' ?>>
                                    전체 업소 (<?= number_format(array_sum(array_column($productStoreOptions, 'count'))) ?>)
                                </option>
                                <?php foreach ($productStoreOptions as $storeKey => $storeOption): ?>
                                    <option value="<?= h($storeKey) ?>" <?= $selectedProductStore === $storeKey ? 'selected' : '' ?>>
                                        <?= h($storeOption['label']) ?> (<?= number_format((int) $storeOption['count']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    <?php elseif ($pageKey === 'employees'): ?>
                        <form class="product-store-filter" method="get" action="/">
                            <input type="hidden" name="page" value="employees">
                            <select name="employee_store" onchange="this.form.submit()" aria-label="업소 선택">
                                <option value="all" <?= $selectedEmployeeStore === 'all' ? 'selected' : '' ?>>
                                    전체 업소 (<?= number_format(array_sum(array_column($employeeStoreOptions, 'count'))) ?>)
                                </option>
                                <?php foreach ($employeeStoreOptions as $storeKey => $storeOption): ?>
                                    <option value="<?= h($storeKey) ?>" <?= $selectedEmployeeStore === $storeKey ? 'selected' : '' ?>>
                                        <?= h($storeOption['label']) ?> (<?= number_format((int) $storeOption['count']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <a class="panel-link employee-register-link" href="#employee-register-card" data-employee-tab-link="form"><?= icon('plus') ?><span>직원등록</span></a>
                    <?php elseif ($pageKey === 'cost-history'): ?>
                        <form class="product-store-filter" method="get" action="/">
                            <input type="hidden" name="page" value="cost-history">
                            <select name="cost_history_type" onchange="this.form.submit()" aria-label="이력 구분 선택">
                                <option value="product" <?= $costHistoryType === 'product' ? 'selected' : '' ?>>상품 원가 이력</option>
                                <option value="employee" <?= $costHistoryType === 'employee' ? 'selected' : '' ?>>직원 급여 이력</option>
                            </select>
                        </form>
                    <?php elseif ($pageKey === 'attendance'): ?>
                        <span class="panel-subtitle"><?= h($attendanceRangeSub) ?></span>
                    <?php elseif ($pageKey === 'schedule'): ?>
                        <span class="panel-subtitle"><?= h($hrRangeSub) ?></span>
                    <?php elseif ($pageKey === 'payroll'): ?>
                        <span class="panel-subtitle"><?= h($hrRangeSub) ?></span>
                    <?php elseif ($pageKey === 'employee-stats'): ?>
                        <span class="panel-subtitle"><?= h($hrRangeSub) ?></span>
                    <?php elseif ($pageKey === 'integrated-stats'): ?>
                        <form class="product-store-filter sales-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="integrated-stats">
                            <input type="hidden" name="integrated_stats_period" value="<?= h($integratedStatsPeriodMode) ?>">
                            <input type="hidden" name="integrated_stats_date" value="<?= h($integratedStatsSelectedDate) ?>">
                            <select name="integrated_stats_restaurant" aria-label="업체 선택">
                                <option value="all" <?= $integratedStatsRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                <?php foreach ($integratedStatsRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <option value="<?= h($restaurantName) ?>" <?= $integratedStatsRestaurant === $restaurantName ? 'selected' : '' ?>>
                                        <?= h($restaurantName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="hr-period-tabs sales-period-tabs" aria-label="통합통계 기간 선택">
                                <a class="<?= $integratedStatsPeriodMode === 'week' ? 'active' : '' ?>" href="<?= h($integratedStatsPeriodLinks['week'] ?? '#') ?>">주간</a>
                                <a class="<?= $integratedStatsPeriodMode === 'day' ? 'active' : '' ?>" href="<?= h($integratedStatsPeriodLinks['day'] ?? '#') ?>">일간</a>
                                <a class="<?= $integratedStatsPeriodMode === 'month' ? 'active' : '' ?>" href="<?= h($integratedStatsPeriodLinks['month'] ?? '#') ?>">월간</a>
                            </div>
                            <label class="sales-date-field">
                                <span>시작일</span>
                                <input type="date" name="start_date" value="<?= h($integratedStatsPeriodStartDate) ?>">
                            </label>
                            <label class="sales-date-field">
                                <span>종료일</span>
                                <input type="date" name="end_date" value="<?= h($integratedStatsPeriodEndDate) ?>">
                            </label>
                            <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                        </form>
                    <?php elseif ($pageKey === 'purchases'): ?>
                        <form class="product-store-filter sales-top-filter purchase-ledger-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="purchases">
                            <input type="hidden" name="purchase_period" value="<?= h($purchaseLedgerPeriod) ?>">
                            <input type="hidden" name="purchase_date" value="<?= h($purchaseLedgerSelectedDate) ?>">
                            <input type="hidden" name="purchase_vendor" value="<?= h($purchaseLedgerVendorFilter) ?>">
                            <div class="purchase-ledger-filter-main">
                                <select name="purchase_restaurant" aria-label="업체 선택">
                                    <option value="all" <?= $purchaseLedgerRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                    <?php foreach ($purchaseLedgerRestaurantOptions as $restaurantOption): ?>
                                        <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                        <option value="<?= h($restaurantName) ?>" <?= $purchaseLedgerRestaurant === $restaurantName ? 'selected' : '' ?>>
                                            <?= h($restaurantName) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="hr-period-tabs sales-period-tabs" aria-label="매입 기간 선택">
                                    <a class="<?= $purchaseLedgerPeriod === 'week' ? 'active' : '' ?>" href="<?= h($purchaseLedgerPeriodLinks['week'] ?? '#') ?>">주간</a>
                                    <a class="<?= $purchaseLedgerPeriod === 'day' ? 'active' : '' ?>" href="<?= h($purchaseLedgerPeriodLinks['day'] ?? '#') ?>">일간</a>
                                    <a class="<?= $purchaseLedgerPeriod === 'month' ? 'active' : '' ?>" href="<?= h($purchaseLedgerPeriodLinks['month'] ?? '#') ?>">월간</a>
                                </div>
                                <label class="sales-date-field">
                                    <span>시작일</span>
                                    <input type="date" name="start_date" value="<?= h($purchaseLedgerStartDate) ?>">
                                </label>
                                <label class="sales-date-field">
                                    <span>종료일</span>
                                    <input type="date" name="end_date" value="<?= h($purchaseLedgerEndDate) ?>">
                                </label>
                                <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                            </div>
                            <div class="purchase-vendor-filter" aria-label="거래처별 매입 선택">
                                <?php foreach ($purchaseLedgerVendorFilterOptions as $vendorFilterOption): ?>
                                    <?php
                                    $vendorFilterKey = (string) ($vendorFilterOption['key'] ?? 'all');
                                    $vendorFilterLabel = (string) ($vendorFilterOption['label'] ?? '거래처');
                                    $vendorFilterCount = (int) ($vendorFilterOption['entry_count'] ?? 0);
                                    ?>
                                    <a class="<?= $purchaseLedgerVendorFilter === $vendorFilterKey ? 'active' : '' ?>" href="<?= h((string) ($vendorFilterOption['link'] ?? '#')) ?>">
                                        <span><?= h($vendorFilterLabel) ?></span>
                                        <em><?= number_format($vendorFilterCount) ?>건</em>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </form>
                    <?php elseif ($pageKey === 'cashbook'): ?>
                        <form class="product-store-filter sales-top-filter expense-top-filter cashbook-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="cashbook">
                            <input type="hidden" name="cashbook_period" value="<?= h($cashbookPeriod) ?>">
                            <input type="hidden" name="entry_date" value="<?= h($cashbookSelectedDate) ?>">
                            <input type="hidden" name="cashbook_account" value="<?= h($cashbookAccountFilter) ?>">
                            <div class="cashbook-filter-main">
                                <select name="cashbook_restaurant" aria-label="업체 선택">
                                    <option value="all" <?= $cashbookRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                    <?php foreach ($cashbookRestaurantOptions as $restaurantOption): ?>
                                        <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                        <option value="<?= h($restaurantName) ?>" <?= $cashbookRestaurant === $restaurantName ? 'selected' : '' ?>>
                                            <?= h($restaurantName) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="hr-period-tabs sales-period-tabs" aria-label="현금출납 기간 선택">
                                    <a class="<?= $cashbookPeriod === 'week' ? 'active' : '' ?>" href="<?= h($cashbookPeriodLinks['week'] ?? '#') ?>">주간</a>
                                    <a class="<?= $cashbookPeriod === 'day' ? 'active' : '' ?>" href="<?= h($cashbookPeriodLinks['day'] ?? '#') ?>">일간</a>
                                    <a class="<?= $cashbookPeriod === 'month' ? 'active' : '' ?>" href="<?= h($cashbookPeriodLinks['month'] ?? '#') ?>">월간</a>
                                </div>
                                <label class="sales-date-field">
                                    <span>시작일</span>
                                    <input type="date" name="start_date" value="<?= h($cashbookStartDate) ?>">
                                </label>
                                <label class="sales-date-field">
                                    <span>종료일</span>
                                    <input type="date" name="end_date" value="<?= h($cashbookEndDate) ?>">
                                </label>
                                <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                            </div>
                            <div class="cashbook-account-filter" aria-label="계정별 내역 선택">
                                <?php foreach ($cashbookAccountFilterOptions as $accountFilterOption): ?>
                                    <?php
                                    $accountFilterKey = (string) ($accountFilterOption['key'] ?? 'all');
                                    $accountFilterLabel = (string) ($accountFilterOption['label'] ?? '계정');
                                    $accountFilterAction = preg_replace('/[^a-z0-9_-]/i', '', (string) ($accountFilterOption['data_action'] ?? 'include')) ?: 'include';
                                    $accountFilterType = preg_replace('/[^a-z0-9_-]/i', '', (string) ($accountFilterOption['expense_type'] ?? 'general')) ?: 'general';
                                    $accountFilterCount = (int) ($accountFilterOption['entry_count'] ?? 0);
                                    $accountFilterClasses = [
                                        'cashbook-account-button',
                                        'cashbook-account-' . $accountFilterAction,
                                        'cashbook-account-type-' . $accountFilterType,
                                    ];
                                    if ($cashbookAccountFilter === $accountFilterKey) {
                                        $accountFilterClasses[] = 'active';
                                    }
                                    ?>
                                    <a class="<?= h(implode(' ', $accountFilterClasses)) ?>" href="<?= h((string) ($accountFilterOption['link'] ?? '#')) ?>">
                                        <span><?= h($accountFilterLabel) ?></span>
                                        <em><?= number_format($accountFilterCount) ?>건</em>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </form>
                    <?php elseif ($pageKey === 'profit'): ?>
                        <form class="product-store-filter sales-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="profit">
                            <input type="hidden" name="profit_period" value="<?= h($profitPeriodMode) ?>">
                            <input type="hidden" name="profit_date" value="<?= h($profitSelectedDate) ?>">
                            <select name="profit_restaurant" aria-label="식당 선택">
                                <option value="all" <?= $profitRestaurant === 'all' ? 'selected' : '' ?>>전체 식당</option>
                                <?php foreach ($profitRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <option value="<?= h($restaurantName) ?>" <?= $profitRestaurant === $restaurantName ? 'selected' : '' ?>>
                                        <?= h($restaurantName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="hr-period-tabs sales-period-tabs" aria-label="손익 기간 선택">
                                <a class="<?= $profitPeriodMode === 'week' ? 'active' : '' ?>" href="<?= h($profitPeriodLinks['week'] ?? '#') ?>">주간</a>
                                <a class="<?= $profitPeriodMode === 'day' ? 'active' : '' ?>" href="<?= h($profitPeriodLinks['day'] ?? '#') ?>">일간</a>
                                <a class="<?= $profitPeriodMode === 'month' ? 'active' : '' ?>" href="<?= h($profitPeriodLinks['month'] ?? '#') ?>">월간</a>
                            </div>
                            <label class="sales-date-field">
                                <span>시작일</span>
                                <input type="date" name="start_date" value="<?= h($profitPeriodStartDate) ?>">
                            </label>
                            <label class="sales-date-field">
                                <span>종료일</span>
                                <input type="date" name="end_date" value="<?= h($profitPeriodEndDate) ?>">
                            </label>
                            <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                        </form>
                    <?php elseif ($pageKey === 'food-cost'): ?>
                        <form class="product-store-filter sales-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="food-cost">
                            <input type="hidden" name="food_cost_period" value="<?= h($foodCostPeriodMode) ?>">
                            <input type="hidden" name="food_cost_date" value="<?= h($foodCostSelectedDate) ?>">
                            <select name="food_cost_restaurant" aria-label="식당 선택">
                                <option value="all" <?= $foodCostRestaurant === 'all' ? 'selected' : '' ?>>전체 식당</option>
                                <?php foreach ($foodCostRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <option value="<?= h($restaurantName) ?>" <?= $foodCostRestaurant === $restaurantName ? 'selected' : '' ?>>
                                        <?= h($restaurantName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="hr-period-tabs sales-period-tabs" aria-label="원가율 기간 선택">
                                <a class="<?= $foodCostPeriodMode === 'week' ? 'active' : '' ?>" href="<?= h($foodCostPeriodLinks['week'] ?? '#') ?>">주간</a>
                                <a class="<?= $foodCostPeriodMode === 'day' ? 'active' : '' ?>" href="<?= h($foodCostPeriodLinks['day'] ?? '#') ?>">일간</a>
                                <a class="<?= $foodCostPeriodMode === 'month' ? 'active' : '' ?>" href="<?= h($foodCostPeriodLinks['month'] ?? '#') ?>">월간</a>
                            </div>
                            <label class="sales-date-field">
                                <span>시작일</span>
                                <input type="date" name="start_date" value="<?= h($foodCostPeriodStartDate) ?>">
                            </label>
                            <label class="sales-date-field">
                                <span>종료일</span>
                                <input type="date" name="end_date" value="<?= h($foodCostPeriodEndDate) ?>">
                            </label>
                            <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                        </form>
                    <?php elseif ($pageKey === 'labor-cost'): ?>
                        <form class="product-store-filter sales-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="labor-cost">
                            <input type="hidden" name="labor_cost_period" value="<?= h($laborCostPeriodMode) ?>">
                            <input type="hidden" name="labor_cost_date" value="<?= h($laborCostSelectedDate) ?>">
                            <select name="labor_cost_restaurant" aria-label="식당 선택">
                                <option value="all" <?= $laborCostRestaurant === 'all' ? 'selected' : '' ?>>전체 식당</option>
                                <?php foreach ($laborCostRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <option value="<?= h($restaurantName) ?>" <?= $laborCostRestaurant === $restaurantName ? 'selected' : '' ?>>
                                        <?= h($restaurantName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="hr-period-tabs sales-period-tabs" aria-label="인건비율 기간 선택">
                                <a class="<?= $laborCostPeriodMode === 'week' ? 'active' : '' ?>" href="<?= h($laborCostPeriodLinks['week'] ?? '#') ?>">주간</a>
                                <a class="<?= $laborCostPeriodMode === 'day' ? 'active' : '' ?>" href="<?= h($laborCostPeriodLinks['day'] ?? '#') ?>">일간</a>
                                <a class="<?= $laborCostPeriodMode === 'month' ? 'active' : '' ?>" href="<?= h($laborCostPeriodLinks['month'] ?? '#') ?>">월간</a>
                            </div>
                            <label class="sales-date-field">
                                <span>시작일</span>
                                <input type="date" name="start_date" value="<?= h($laborCostPeriodStartDate) ?>">
                            </label>
                            <label class="sales-date-field">
                                <span>종료일</span>
                                <input type="date" name="end_date" value="<?= h($laborCostPeriodEndDate) ?>">
                            </label>
                            <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                        </form>
                    <?php elseif ($pageKey === 'expense-ratio'): ?>
                        <form class="product-store-filter sales-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="expense-ratio">
                            <input type="hidden" name="expense_ratio_period" value="<?= h($expenseRatioPeriodMode) ?>">
                            <input type="hidden" name="expense_ratio_date" value="<?= h($expenseRatioSelectedDate) ?>">
                            <select name="expense_ratio_restaurant" aria-label="식당 선택">
                                <option value="all" <?= $expenseRatioRestaurant === 'all' ? 'selected' : '' ?>>전체 식당</option>
                                <?php foreach ($expenseRatioRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <option value="<?= h($restaurantName) ?>" <?= $expenseRatioRestaurant === $restaurantName ? 'selected' : '' ?>>
                                        <?= h($restaurantName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="hr-period-tabs sales-period-tabs" aria-label="경비율 기간 선택">
                                <a class="<?= $expenseRatioPeriodMode === 'week' ? 'active' : '' ?>" href="<?= h($expenseRatioPeriodLinks['week'] ?? '#') ?>">주간</a>
                                <a class="<?= $expenseRatioPeriodMode === 'day' ? 'active' : '' ?>" href="<?= h($expenseRatioPeriodLinks['day'] ?? '#') ?>">일간</a>
                                <a class="<?= $expenseRatioPeriodMode === 'month' ? 'active' : '' ?>" href="<?= h($expenseRatioPeriodLinks['month'] ?? '#') ?>">월간</a>
                            </div>
                            <label class="sales-date-field">
                                <span>시작일</span>
                                <input type="date" name="start_date" value="<?= h($expenseRatioPeriodStartDate) ?>">
                            </label>
                            <label class="sales-date-field">
                                <span>종료일</span>
                                <input type="date" name="end_date" value="<?= h($expenseRatioPeriodEndDate) ?>">
                            </label>
                            <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                        </form>
                    <?php elseif (in_array($pageKey, ['expense', 'fixed-expense'], true)): ?>
                        <form class="product-store-filter sales-top-filter expense-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="<?= h($pageKey) ?>">
                            <input type="hidden" name="expense_period" value="<?= h($expensePeriod) ?>">
                            <input type="hidden" name="expense_date" value="<?= h($expenseSelectedDate) ?>">
                            <?php if ($expenseIsIgnoredView): ?>
                                <input type="hidden" name="expense_view" value="ignored">
                            <?php endif; ?>
                            <div class="hr-period-tabs sales-period-tabs expense-type-tabs" aria-label="경비 구분 선택">
                                <a class="<?= !$expenseIsIgnoredView && $pageKey === 'expense' ? 'active' : '' ?>" href="<?= h($expenseCategoryLinks['general'] ?? '#') ?>">경비</a>
                                <a class="<?= !$expenseIsIgnoredView && $pageKey === 'fixed-expense' ? 'active' : '' ?>" href="<?= h($expenseCategoryLinks['fixed'] ?? '#') ?>">고정경비</a>
                                <a class="<?= $expenseIsIgnoredView ? 'active' : '' ?>" href="<?= h($expenseCategoryLinks['ignored'] ?? '#') ?>">적용 제외</a>
                            </div>
                            <select name="expense_restaurant" aria-label="업체 선택">
                                <option value="all" <?= $expenseRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                <?php foreach ($expenseRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <option value="<?= h($restaurantName) ?>" <?= $expenseRestaurant === $restaurantName ? 'selected' : '' ?>>
                                        <?= h($restaurantName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="hr-period-tabs sales-period-tabs" aria-label="경비 기간 선택">
                                <a class="<?= $expensePeriod === 'week' ? 'active' : '' ?>" href="<?= h($expensePeriodLinks['week'] ?? '#') ?>">주간</a>
                                <a class="<?= $expensePeriod === 'day' ? 'active' : '' ?>" href="<?= h($expensePeriodLinks['day'] ?? '#') ?>">일간</a>
                                <a class="<?= $expensePeriod === 'month' ? 'active' : '' ?>" href="<?= h($expensePeriodLinks['month'] ?? '#') ?>">월간</a>
                            </div>
                            <label class="sales-date-field">
                                <span>시작일</span>
                                <input type="date" name="start_date" value="<?= h($expenseStartDate) ?>">
                            </label>
                            <label class="sales-date-field">
                                <span>종료일</span>
                                <input type="date" name="end_date" value="<?= h($expenseEndDate) ?>">
                            </label>
                            <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                        </form>
                    <?php elseif (in_array($pageKey, $salesReportPages, true)): ?>
                        <form class="product-store-filter sales-top-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="<?= h($pageKey) ?>">
                            <input type="hidden" name="sales_period" value="<?= h($salesPeriodMode) ?>">
                            <input type="hidden" name="sales_date" value="<?= h($salesSelectedDate) ?>">
                            <select name="sales_restaurant" aria-label="업체 선택">
                                <option value="all" <?= $salesSelectedRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                <?php foreach ($salesRestaurantOptions as $restaurantOption): ?>
                                    <option value="<?= h((string) $restaurantOption) ?>" <?= $salesSelectedRestaurant === (string) $restaurantOption ? 'selected' : '' ?>><?= h((string) $restaurantOption) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="hr-period-tabs sales-period-tabs" aria-label="매출 기간 선택">
                                <a class="<?= $salesPeriodMode === 'week' ? 'active' : '' ?>" href="<?= h($salesPeriodLinks['week'] ?? '#') ?>">주간</a>
                                <a class="<?= $salesPeriodMode === 'day' ? 'active' : '' ?>" href="<?= h($salesPeriodLinks['day'] ?? '#') ?>">일간</a>
                                <a class="<?= $salesPeriodMode === 'month' ? 'active' : '' ?>" href="<?= h($salesPeriodLinks['month'] ?? '#') ?>">월간</a>
                                <a class="<?= $salesPeriodMode === 'year' ? 'active' : '' ?>" href="<?= h($salesPeriodLinks['year'] ?? '#') ?>">연간</a>
                            </div>
                            <label class="sales-date-field">
                                <span>시작일</span>
                                <input type="date" name="start_date" value="<?= h($salesPeriodStartDate) ?>">
                            </label>
                            <label class="sales-date-field">
                                <span>종료일</span>
                                <input type="date" name="end_date" value="<?= h($salesPeriodEndDate) ?>">
                            </label>
                            <button class="sales-search-button" type="submit"><?= icon('filter') ?><span>조회</span></button>
                        </form>
                        <?php if ($pageKey === 'menu-sales'): ?>
                            <div class="menu-sales-sort-actions" aria-label="메뉴별 판매내역 정렬">
                                <button type="button" class="active" data-menu-sales-sort="amount">판매액순</button>
                                <button type="button" data-menu-sales-sort="quantity">수량순</button>
                            </div>
                        <?php endif; ?>
                    <?php elseif (in_array($pageKey, $hrDataPages, true)): ?>
                        <form class="hr-range-filter" method="get" action="/" data-auto-submit-filter>
                            <input type="hidden" name="page" value="<?= h($pageKey) ?>">
                            <input type="hidden" name="hr_period" value="custom">
                            <div class="hr-period-tabs" aria-label="기간 빠른 선택">
                                <a class="<?= $hrFilterMode === 'day' ? 'active' : '' ?>" href="<?= h($hrPeriodLinks['day'] ?? '#') ?>">일</a>
                                <a class="<?= $hrFilterMode === 'week' ? 'active' : '' ?>" href="<?= h($hrPeriodLinks['week'] ?? '#') ?>">주간</a>
                                <a class="<?= $hrFilterMode === 'month' ? 'active' : '' ?>" href="<?= h($hrPeriodLinks['month'] ?? '#') ?>">월</a>
                            </div>
                            <label>
                                <span>시작일</span>
                                <input type="date" name="start_date" value="<?= h($hrFilterStartDate) ?>">
                            </label>
                            <label>
                                <span>종료일</span>
                                <input type="date" name="end_date" value="<?= h($hrFilterEndDate) ?>">
                            </label>
                            <label>
                                <span>업체</span>
                                <select name="hr_restaurant">
                                    <option value="all" <?= $hrFilterRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                    <?php foreach ($hrRestaurantOptions as $restaurantOption): ?>
                                        <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                        <option value="<?= h($restaurantName) ?>" <?= $hrFilterRestaurant === $restaurantName ? 'selected' : '' ?>>
                                            <?= h($restaurantName) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit"><?= icon('filter') ?><span>조회</span></button>
                        </form>
                    <?php elseif ($pageKey !== 'restaurants'): ?>
                        <button type="button"><?= icon('filter') ?><span>필터</span></button>
                    <?php endif; ?>
                </div>
                <?php if ($pageKey === 'hr-settings'): ?>
                    <?php
                    $payPresetForm = $editHrPayPreset ?: [
                        'id' => 0,
                        'preset_name' => '',
                        'employment_type' => 'part_time',
                        'salary_type' => 'hourly',
                        'hourly_wage' => '13000',
                        'weekly_salary' => '0',
                        'daily_salary' => '0',
                        'monthly_salary' => '0',
                        'effective_date' => initialCostEffectiveDate(),
                        'allowance_name' => '',
                        'allowance_amount' => '0',
                        'memo' => '',
                        'sort_order' => '0',
                        'is_active' => 1,
                    ];
                    ?>
                    <form id="hr-pay-preset-form" class="admin-form hr-pay-preset-form" method="post" action="/">
                        <input type="hidden" name="action" value="hr_pay_preset_save">
                        <input type="hidden" name="id" value="<?= (int) ($payPresetForm['id'] ?? 0) ?>">
                        <label>
                            <span>프리셋명</span>
                            <input type="text" name="preset_name" value="<?= h((string) ($payPresetForm['preset_name'] ?? '')) ?>" placeholder="예: 평일 고정 시급" required>
                        </label>
                        <label>
                            <span>고용형태</span>
                            <select name="employment_type">
                                <?php foreach ($employeeTypeLabels as $typeCode => $typeLabel): ?>
                                    <option value="<?= h((string) $typeCode) ?>" <?= (string) ($payPresetForm['employment_type'] ?? '') === (string) $typeCode ? 'selected' : '' ?>><?= h((string) $typeLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>급여유형</span>
                            <select name="salary_type">
                                <?php foreach ($employeeSalaryTypeLabels as $salaryCode => $salaryLabel): ?>
                                    <option value="<?= h((string) $salaryCode) ?>" <?= (string) ($payPresetForm['salary_type'] ?? '') === (string) $salaryCode ? 'selected' : '' ?>><?= h((string) $salaryLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label><span>시급</span><input type="number" name="hourly_wage" min="0" step="1" value="<?= h((string) ($payPresetForm['hourly_wage'] ?? '0')) ?>"></label>
                        <label><span>주급</span><input type="number" name="weekly_salary" min="0" step="1" value="<?= h((string) ($payPresetForm['weekly_salary'] ?? '0')) ?>"></label>
                        <label><span>일급</span><input type="number" name="daily_salary" min="0" step="1" value="<?= h((string) ($payPresetForm['daily_salary'] ?? '0')) ?>"></label>
                        <label><span>월급</span><input type="number" name="monthly_salary" min="0" step="1" value="<?= h((string) ($payPresetForm['monthly_salary'] ?? '0')) ?>"></label>
                        <label><span>수당명</span><input type="text" name="allowance_name" value="<?= h((string) ($payPresetForm['allowance_name'] ?? '')) ?>" placeholder="주휴수당, 식대 등"></label>
                        <label><span>수당금액</span><input type="number" name="allowance_amount" min="0" step="1" value="<?= h((string) ($payPresetForm['allowance_amount'] ?? '0')) ?>"></label>
                        <label><span>정렬</span><input type="number" name="sort_order" value="<?= (int) ($payPresetForm['sort_order'] ?? 0) ?>"></label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="is_active" value="1" <?= (int) ($payPresetForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">사용</span>
                        </label>
                        <label><span>메모</span><input type="text" name="memo" value="<?= h((string) ($payPresetForm['memo'] ?? '')) ?>"></label>
                        <label><span>적용일</span><input type="date" name="effective_date" value="<?= h((string) ($payPresetForm['effective_date'] ?? initialCostEffectiveDate())) ?>" required></label>
                    </form>
                    <div class="form-actions hr-pay-preset-actions">
                        <button type="submit" form="hr-pay-preset-form"><?= icon('check') ?><span>프리셋 저장</span></button>
                        <?php if ($editHrPayPreset): ?>
                            <a href="/?page=hr-settings">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('급여 프리셋을 삭제할까요?');">
                                <input type="hidden" name="action" value="hr_pay_preset_delete">
                                <input type="hidden" name="id" value="<?= (int) $editHrPayPreset['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="pay-preset-list">
                        <?php foreach ($hrPayPresetRows as $presetRow): ?>
                            <div class="pay-preset-row">
                                <span>
                                    <strong><?= h((string) $presetRow['preset_name']) ?></strong>
                                    <small><?= h($employeeTypeLabels[$presetRow['employment_type']] ?? (string) $presetRow['employment_type']) ?> / <?= h($employeeSalaryTypeLabels[$presetRow['salary_type']] ?? (string) $presetRow['salary_type']) ?></small>
                                </span>
                                <span>
                                    <strong>시 <?= number_format((float) $presetRow['hourly_wage']) ?> / 주 <?= number_format((float) $presetRow['weekly_salary']) ?></strong>
                                    <small>일 <?= number_format((float) $presetRow['daily_salary']) ?> / 월 <?= number_format((float) $presetRow['monthly_salary']) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($presetRow['allowance_name'] ?: '수당 없음')) ?></strong>
                                    <small><?= number_format((float) $presetRow['allowance_amount']) ?>원</small>
                                </span>
                                <span>
                                    <strong>적용일</strong>
                                    <small><?= h((string) ($presetRow['effective_date'] ?? '')) ?></small>
                                </span>
                                <span class="row-actions">
                                    <em class="status-pill status-<?= (int) $presetRow['is_active'] === 1 ? 'approved' : 'canceled' ?>"><?= (int) $presetRow['is_active'] === 1 ? '사용' : '미사용' ?></em>
                                    <a class="row-action" href="/?page=hr-settings&edit_pay_preset=<?= (int) $presetRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('급여 프리셋을 삭제할까요?');">
                                        <input type="hidden" name="action" value="hr_pay_preset_delete">
                                        <input type="hidden" name="id" value="<?= (int) $presetRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                <?php
                $tableClass = '';
                if ($pageKey === 'users') {
                    $tableClass = 'user-table';
                } elseif ($pageKey === 'roles') {
                    $tableClass = 'role-table';
                } elseif ($pageKey === 'orders') {
                    $tableClass = 'purchase-request-table';
                } elseif ($pageKey === 'vendors') {
                    $tableClass = 'purchase-vendor-table';
                } elseif ($pageKey === 'purchases') {
                    $tableClass = 'purchase-ledger-table';
                } elseif ($pageKey === 'cashbook') {
                    $tableClass = 'cashbook-table';
                } elseif (in_array($pageKey, ['expense', 'fixed-expense'], true)) {
                    $tableClass = 'expense-table';
                } elseif ($pageKey === 'products') {
                    $tableClass = 'product-table';
                } elseif ($pageKey === 'dashboard') {
                    $tableClass = 'dashboard-table';
                } elseif ($pageKey === 'employees') {
                    $tableClass = 'employee-table';
                } elseif ($pageKey === 'hr-settings') {
                    $tableClass = 'hr-setting-table';
                } elseif (in_array($pageKey, $hrOperationalPages, true)) {
                    $tableClass = 'hr-work-table hr-' . $pageKey . '-table';
                } elseif ($pageKey === 'employee-stats') {
                    $tableClass = 'employee-stats-table';
                } elseif ($pageKey === 'profit') {
                    $tableClass = 'profit-table';
                } elseif ($pageKey === 'food-cost') {
                    $tableClass = 'food-cost-table';
                } elseif ($pageKey === 'labor-cost') {
                    $tableClass = 'labor-cost-table';
                } elseif ($pageKey === 'expense-ratio') {
                    $tableClass = 'expense-ratio-table';
                } elseif ($pageKey === 'integrated-stats') {
                    $tableClass = 'integrated-stats-table';
                } elseif (in_array($pageKey, $salesReportPages, true)) {
                    $tableClass = $pageKey === 'menu-report' ? 'sales-table menu-report-table' : 'sales-table';
                } elseif ($pageKey === 'excel-imports') {
                    $tableClass = 'excel-import-table';
                } elseif ($pageKey === 'cost-history') {
                    $tableClass = 'cost-history-table';
                } elseif ($pageKey === 'signup-requests') {
                    $tableClass = 'signup-request-table';
                } elseif ($pageKey === 'menu-management') {
                    $tableClass = 'menu-config-table';
                } elseif ($pageKey === 'codes') {
                    $tableClass = 'code-config-table';
                } elseif ($pageKey === 'restaurants') {
                    $tableClass = 'restaurant-table';
                } elseif ($pageKey === 'restaurant-settings') {
                    $tableClass = 'restaurant-settings-table';
                }
                ?>
                <?php if ($pageKey === 'dashboard'): ?>
                    <div class="dashboard-chart-board" aria-label="식당별 월간 그래프">
                        <?php
                        $dashboardChartDefinitions = [
                            [
                                'title' => '식당별 매출 그래프',
                                'class' => 'sales',
                                'max' => $dashboardMaxSales,
                                'value' => static fn (array $row): float => (float) ($row['sales_amount'] ?? 0),
                                'note' => static fn (array $row): string => number_format((int) ($row['sales_row_count'] ?? 0)) . '건 반영',
                            ],
                            [
                                'title' => '식당별 인건비 그래프',
                                'class' => 'labor',
                                'max' => $dashboardMaxLaborCost,
                                'value' => static fn (array $row): float => (float) ($row['labor_cost_amount'] ?? 0),
                                'note' => static function (array $row): string {
                                    $sales = (float) ($row['sales_amount'] ?? 0);
                                    $laborRate = $sales > 0 ? ((float) ($row['labor_cost_amount'] ?? 0) / $sales * 100) : 0.0;
                                    return '매출 대비 ' . rtrim(rtrim(number_format($laborRate, 1), '0'), '.') . '%';
                                },
                            ],
                            [
                                'title' => '식당별 추산수익 그래프',
                                'class' => 'profit',
                                'max' => $dashboardMaxProfitAbs,
                                'value' => static fn (array $row): float => (float) ($row['profit_amount'] ?? 0),
                                'note' => static fn (array $row): string => '순익률 ' . rtrim(rtrim(number_format((float) ($row['profit_rate'] ?? 0), 1), '0'), '.') . '%',
                            ],
                        ];
                        ?>
                        <?php foreach ($dashboardChartDefinitions as $dashboardChart): ?>
                            <section class="dashboard-chart-section dashboard-chart-<?= h((string) $dashboardChart['class']) ?>">
                                <div class="dashboard-chart-head">
                                    <h3><?= h((string) $dashboardChart['title']) ?></h3>
                                    <span><?= h($dashboardDisplayRange) ?></span>
                                </div>
                                <div class="dashboard-chart-bars">
                                    <?php foreach ($dashboardRows as $dashboardChartRow): ?>
                                        <?php
                                        $chartValueCallback = $dashboardChart['value'];
                                        $chartNoteCallback = $dashboardChart['note'];
                                        $chartValue = $chartValueCallback($dashboardChartRow);
                                        $chartMax = max(1.0, (float) $dashboardChart['max']);
                                        $barPercent = min(100, abs($chartValue) / $chartMax * 100);
                                        $barStyle = '--bar: ' . number_format($barPercent, 2, '.', '') . '%;';
                                        $isNegative = $chartValue < 0;
                                        ?>
                                        <div class="dashboard-chart-row <?= $isNegative ? 'is-negative' : '' ?>" style="<?= h($barStyle) ?>">
                                            <span class="dashboard-chart-label"><?= h((string) ($dashboardChartRow['restaurant_name'] ?? '-')) ?></span>
                                            <div class="dashboard-chart-track" aria-hidden="true"><span></span></div>
                                            <span class="dashboard-chart-value">
                                                <strong><?= number_format($chartValue) ?>원</strong>
                                                <small><?= h($chartNoteCallback($dashboardChartRow)) ?></small>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$dashboardRows): ?>
                                        <div class="dashboard-empty">집계할 매출 데이터가 없습니다.</div>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($pageKey === 'integrated-stats'): ?>
                    <?php
                    $formatIntegratedStatsPercent = static fn (float $value): string => rtrim(rtrim(number_format($value, 1), '0'), '.') . '%';
                    $integratedStatsTotalAmount = (float) ($integratedStatsSummary['total_amount'] ?? 0);
                    $integratedStatsPurchaseAmount = (float) ($integratedStatsSummary['purchase_amount'] ?? 0);
                    $integratedStatsFoodCostAmount = (float) ($integratedStatsSummary['food_cost_amount'] ?? 0);
                    $integratedStatsLaborCostAmount = (float) ($integratedStatsSummary['labor_cost_amount'] ?? 0);
                    $integratedStatsExpenseAmount = (float) ($integratedStatsSummary['expense_amount'] ?? 0);
                    $integratedStatsSalesAmount = (float) ($integratedStatsSummary['sales_amount'] ?? 0);
                    $integratedStatsProfitAmount = (float) ($integratedStatsSummary['profit_amount'] ?? 0);
                    $integratedStatsFoodCostRate = (float) ($integratedStatsSummary['food_cost_rate'] ?? 0);
                    $integratedStatsLaborCostRate = (float) ($integratedStatsSummary['labor_cost_rate'] ?? 0);
                    $integratedStatsExpenseRate = (float) ($integratedStatsSummary['expense_rate'] ?? 0);
                    $integratedStatsProfitRate = (float) ($integratedStatsSummary['profit_rate'] ?? 0);
                    $integratedStatsPurchaseReferenceRate = (float) ($integratedStatsSummary['purchase_reference_rate'] ?? 0);
                    $integratedStatsDonutRows = [
                        ['label' => '추산 원가', 'value' => max(0.0, $integratedStatsFoodCostAmount), 'color' => '#315f3d', 'tooltip' => '추산 원가 / ' . number_format($integratedStatsFoodCostAmount) . '원 / ' . $formatIntegratedStatsPercent($integratedStatsFoodCostRate)],
                        ['label' => '급여', 'value' => max(0.0, $integratedStatsLaborCostAmount), 'color' => '#c59b47', 'tooltip' => '급여 / ' . number_format($integratedStatsLaborCostAmount) . '원 / ' . $formatIntegratedStatsPercent($integratedStatsLaborCostRate)],
                        ['label' => '경비', 'value' => max(0.0, $integratedStatsExpenseAmount), 'color' => '#b0554a', 'tooltip' => '경비 / ' . number_format($integratedStatsExpenseAmount) . '원 / ' . $formatIntegratedStatsPercent($integratedStatsExpenseRate)],
                        ['label' => $integratedStatsProfitAmount < 0 ? '추산 손실' : '추산 손익', 'value' => abs($integratedStatsProfitAmount), 'color' => $integratedStatsProfitAmount < 0 ? '#bd6a61' : '#7a9e5f', 'tooltip' => ($integratedStatsProfitAmount < 0 ? '추산 손실 / ' : '추산 손익 / ') . number_format($integratedStatsProfitAmount) . '원 / ' . $formatIntegratedStatsPercent($integratedStatsProfitRate)],
                    ];
                    $integratedStatsDonutConfig = ['rows' => array_values(array_filter($integratedStatsDonutRows, static fn (array $row): bool => (float) ($row['value'] ?? 0) > 0)), 'pieHole' => 0.62, 'height' => 210, 'legend' => ['position' => 'none'], 'pieSliceText' => 'none'];
                    $integratedStatsTopPurchase = $integratedStatsTopRows[0] ?? [];
                    $formatIntegratedStatsManwon = static fn (float $value): string => number_format((int) round($value / 10000));
                    $integratedStatsWaterfallChartRows = [];
                    $integratedStatsWaterfallRunning = 0.0;
                    $integratedStatsWaterfallSteps = [
                        ['label' => '매출', 'amount' => $integratedStatsSalesAmount, 'tone' => 'sales'],
                        ['label' => '원가', 'amount' => -$integratedStatsFoodCostAmount, 'tone' => 'cost'],
                        ['label' => '급여', 'amount' => -$integratedStatsLaborCostAmount, 'tone' => 'cost'],
                        ['label' => '경비', 'amount' => -$integratedStatsExpenseAmount, 'tone' => 'cost'],
                    ];
                    foreach ($integratedStatsWaterfallSteps as $waterfallStep) {
                        $waterfallAmount = (float) ($waterfallStep['amount'] ?? 0);
                        $waterfallRate = $integratedStatsSalesAmount > 0 ? (abs($waterfallAmount) / $integratedStatsSalesAmount * 100) : 0.0;
                        $waterfallAmountLabel = ($waterfallAmount < 0 ? '-' : '') . $formatIntegratedStatsManwon(abs($waterfallAmount));
                        $waterfallRateLabel = $formatIntegratedStatsPercent($waterfallRate);
                        $waterfallStart = $integratedStatsWaterfallRunning;
                        $waterfallEnd = $integratedStatsWaterfallRunning + $waterfallAmount;
                        $integratedStatsWaterfallChartRows[] = [
                            'label' => (string) ($waterfallStep['label'] ?? '-'),
                            'low' => round(min($waterfallStart, $waterfallEnd) / 10000, 1),
                            'open' => round($waterfallStart / 10000, 1),
                            'close' => round($waterfallEnd / 10000, 1),
                            'high' => round(max($waterfallStart, $waterfallEnd) / 10000, 1),
                            'display' => $waterfallAmountLabel,
                            'percent' => $waterfallRateLabel,
                            'tooltip' => $waterfallAmountLabel . '만원 / ' . $waterfallRateLabel,
                            'tone' => (string) ($waterfallStep['tone'] ?? 'cost'),
                        ];
                        $integratedStatsWaterfallRunning = $waterfallEnd;
                    }
                    $integratedStatsProfitAmountLabel = ($integratedStatsProfitAmount < 0 ? '-' : '') . $formatIntegratedStatsManwon(abs($integratedStatsProfitAmount));
                    $integratedStatsProfitRateLabel = $formatIntegratedStatsPercent($integratedStatsProfitRate);
                    $integratedStatsWaterfallChartRows[] = [
                        'label' => '영업이익',
                        'low' => round(min(0.0, $integratedStatsProfitAmount) / 10000, 1),
                        'open' => 0,
                        'close' => round($integratedStatsProfitAmount / 10000, 1),
                        'high' => round(max(0.0, $integratedStatsProfitAmount) / 10000, 1),
                        'display' => $integratedStatsProfitAmountLabel,
                        'percent' => $integratedStatsProfitRateLabel,
                        'tooltip' => $integratedStatsProfitAmountLabel . '만원 / ' . $integratedStatsProfitRateLabel,
                        'tone' => $integratedStatsProfitAmount < 0 ? 'loss' : 'profit',
                    ];
                    $integratedStatsGaugeRows = [
                        ['label' => '원가율', 'rate' => $integratedStatsFoodCostRate, 'amount' => $integratedStatsFoodCostAmount, 'tone' => $integratedStatsFoodCostRate >= 40 ? 'danger' : 'good'],
                        ['label' => '급여율', 'rate' => $integratedStatsLaborCostRate, 'amount' => $integratedStatsLaborCostAmount, 'tone' => $integratedStatsLaborCostRate >= 30 ? 'danger' : 'good'],
                        ['label' => '경비율', 'rate' => $integratedStatsExpenseRate, 'amount' => $integratedStatsExpenseAmount, 'tone' => $integratedStatsExpenseRate >= 20 ? 'danger' : 'good'],
                        ['label' => '구매참고율', 'rate' => $integratedStatsPurchaseReferenceRate, 'amount' => $integratedStatsPurchaseAmount, 'tone' => 'reference'],
                    ];
                    ?>
                    <section class="ops-report-brief integrated-stats-brief" aria-label="통합통계 요약">
                        <div class="ops-report-brief-head">
                            <div>
                                <h2>통합통계 <em>| <?= h($integratedStatsRestaurant === 'all' ? '전체 업체' : $integratedStatsRestaurant) ?></em></h2>
                                <p>보고 기간 <?= h($integratedStatsDisplayRange) ?> · 매출에서 원가, 급여, 경비를 차감한 손익 기준</p>
                            </div>
                            <span>작성일 <?= h(date('Y.m.d')) ?></span>
                        </div>
                        <div class="ops-report-kpis integrated-stats-kpis">
                            <article>
                                <span>매출</span>
                                <strong><?= number_format($integratedStatsSalesAmount) ?>원</strong>
                                <small><?= h($integratedStatsRangeSub) ?></small>
                            </article>
                            <article>
                                <span>원가율</span>
                                <strong class="<?= $integratedStatsFoodCostRate >= 40 ? 'is-danger' : '' ?>"><?= $formatIntegratedStatsPercent($integratedStatsFoodCostRate) ?></strong>
                                <small>추산 원가 <?= number_format($integratedStatsFoodCostAmount) ?>원</small>
                            </article>
                            <article>
                                <span>급여</span>
                                <strong class="<?= $integratedStatsLaborCostRate >= 30 ? 'is-danger' : '' ?>"><?= number_format($integratedStatsLaborCostAmount) ?>원</strong>
                                <small>매출 대비 <?= $formatIntegratedStatsPercent($integratedStatsLaborCostRate) ?></small>
                            </article>
                            <article>
                                <span>경비</span>
                                <strong class="<?= $integratedStatsExpenseRate >= 20 ? 'is-danger' : '' ?>"><?= number_format($integratedStatsExpenseAmount) ?>원</strong>
                                <small>매출 대비 <?= $formatIntegratedStatsPercent($integratedStatsExpenseRate) ?></small>
                            </article>
                        </div>
                    </section>

                    <div class="integrated-stats-mobile-tabs" data-integrated-stats-mobile-tabs role="tablist" aria-label="통합통계 카드 보기">
                        <button type="button" class="active" data-integrated-stats-tab-button="flow" role="tab" aria-selected="true">손익흐름</button>
                        <button type="button" data-integrated-stats-tab-button="composition" role="tab" aria-selected="false">손익구성</button>
                        <button type="button" data-integrated-stats-tab-button="gauge" role="tab" aria-selected="false">지표</button>
                        <button type="button" data-integrated-stats-tab-button="purchase" role="tab" aria-selected="false">매입참고</button>
                        <button type="button" data-integrated-stats-tab-button="restaurants" role="tab" aria-selected="false">식당별</button>
                    </div>
                    <div class="ops-report-board integrated-stats-board">
                        <section class="ops-report-card ops-report-wide">
                            <div class="sales-stats-head">
                                <h3>손익 워터폴 - <?= h($integratedStatsRestaurant === 'all' ? '전체 업체' : $integratedStatsRestaurant) ?></h3>
                                <span>매출에서 경비를 차감해 영업이익까지 - 금액 단위: 만원</span>
                            </div>
                            <div class="integrated-google-waterfall-wrap">
                                <div id="integratedStatsWaterfallChart" class="integrated-google-waterfall" role="img" aria-label="손익 워터폴 차트"></div>
                                <div id="integratedStatsWaterfallLabels" class="integrated-google-waterfall-labels" aria-hidden="true"></div>
                                <div class="integrated-google-waterfall-fallback">Google Charts를 불러오는 중입니다.</div>
                            </div>
                            <script src="https://www.gstatic.com/charts/loader.js"></script>
                            <script>
                            (function () {
                                const rows = <?= json_encode($integratedStatsWaterfallChartRows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
                                const chartEl = document.getElementById('integratedStatsWaterfallChart');
                                const labelsEl = document.getElementById('integratedStatsWaterfallLabels');
                                if (!chartEl || !labelsEl || !rows.length || typeof google === 'undefined') {
                                    return;
                                }
                                let integratedStatsWaterfallReady = false;

                                function drawIntegratedStatsWaterfall() {
                                    if (!google.visualization || !google.visualization.CandlestickChart) {
                                        return;
                                    }
                                    const data = new google.visualization.DataTable();
                                    data.addColumn('string', '항목');
                                    data.addColumn('number', '하한');
                                    data.addColumn('number', '시작');
                                    data.addColumn('number', '종료');
                                    data.addColumn('number', '상한');
                                    data.addColumn({ type: 'string', role: 'tooltip' });
                                    data.addRows(rows.map((row) => [
                                        String(row.label || '-'),
                                        Number(row.low || 0),
                                        Number(row.open || 0),
                                        Number(row.close || 0),
                                        Number(row.high || 0),
                                        String(row.tooltip || ''),
                                    ]));
                                    const values = rows.flatMap((row) => [Number(row.low || 0), Number(row.high || 0), Number(row.close || 0)]);
                                    const minValue = Math.min(0, ...values);
                                    const maxValue = Math.max(1, ...values);
                                    const chart = new google.visualization.CandlestickChart(chartEl);
                                    const options = {
                                        legend: 'none',
                                        backgroundColor: 'transparent',
                                        bar: { groupWidth: '58%' },
                                        chartArea: { left: 54, top: 24, width: '88%', height: '72%' },
                                        candlestick: {
                                            fallingColor: { strokeWidth: 0, fill: '#bd6a61' },
                                            risingColor: { strokeWidth: 0, fill: '#2d6238' },
                                        },
                                        hAxis: {
                                            textStyle: { color: '#695f55', fontSize: 11, bold: true },
                                        },
                                        vAxis: {
                                            minValue,
                                            maxValue,
                                            gridlines: { color: '#eadfce' },
                                            baselineColor: '#d7c7b4',
                                            textStyle: { color: '#756c62', fontSize: 11 },
                                        },
                                        tooltip: { trigger: 'focus' },
                                    };

                                    google.visualization.events.addListener(chart, 'ready', function () {
                                        const fills = ['#2d6238', '#bd6a61', '#bd6a61', '#bd6a61', rows[rows.length - 1].tone === 'loss' ? '#bd6a61' : '#d0a856'];
                                        const bars = Array.from(chartEl.querySelectorAll('svg rect')).filter((rect) => {
                                            const fill = (rect.getAttribute('fill') || '').toLowerCase();
                                            return fill === '#2d6238' || fill === '#bd6a61';
                                        }).sort((left, right) => Number(left.getAttribute('x') || 0) - Number(right.getAttribute('x') || 0));
                                        bars.slice(-rows.length).forEach((bar, index) => {
                                            bar.setAttribute('fill', fills[index] || '#bd6a61');
                                        });
                                        renderIntegratedStatsWaterfallLabels(minValue, maxValue);
                                        chartEl.closest('.integrated-google-waterfall-wrap')?.classList.add('is-loaded');
                                    });
                                    chart.draw(data, options);
                                }

                                function renderIntegratedStatsWaterfallLabels(minValue, maxValue) {
                                    const width = chartEl.clientWidth || 1;
                                    const height = chartEl.clientHeight || 1;
                                    const chartLeft = 54;
                                    const chartTop = 24;
                                    const chartWidth = Math.max(1, width * 0.88);
                                    const chartHeight = Math.max(1, height * 0.72);
                                    const range = Math.max(1, maxValue - minValue);
                                    labelsEl.innerHTML = '';
                                    rows.forEach((row, index) => {
                                        const anchor = Number(row.high || 0);
                                        const label = document.createElement('span');
                                        label.className = 'integrated-google-waterfall-label integrated-google-waterfall-label-' + (row.tone || 'cost');
                                        label.textContent = (row.display || '-') + ' / ' + (row.percent || '0%');
                                        label.style.left = chartLeft + ((index + 0.5) * chartWidth / rows.length) + 'px';
                                        label.style.top = Math.max(4, chartTop + ((maxValue - anchor) / range * chartHeight) - 22) + 'px';
                                        labelsEl.appendChild(label);
                                    });
                                }

                                google.charts.load('current', { packages: ['corechart'] });
                                google.charts.setOnLoadCallback(function () {
                                    integratedStatsWaterfallReady = true;
                                    drawIntegratedStatsWaterfall();
                                });
                                window.addEventListener('resize', function () {
                                    if (integratedStatsWaterfallReady) {
                                        drawIntegratedStatsWaterfall();
                                    }
                                });
                            })();
                            </script>
                        </section>

                        <section class="ops-report-card">
                            <div class="sales-stats-head">
                                <h3>손익 구성</h3>
                                <span>원가 · 급여 · 경비 · 손익</span>
                            </div>
                            <div class="google-donut-layout">
                                <div class="google-donut-shell" aria-label="손익 구성">
                                    <div id="integratedStatsCostDonut" class="google-donut-chart" data-google-donut-chart></div>
                                    <span class="google-donut-center"><strong><?= $formatIntegratedStatsPercent($integratedStatsProfitRate) ?></strong><small>손익률</small></span>
                                    <div class="google-donut-fallback">Google Charts를 불러오는 중입니다.</div>
                                    <script type="application/json" data-google-donut-data="integratedStatsCostDonut"><?= json_encode($integratedStatsDonutConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
                                </div>
                                <div class="ops-legend-list">
                                    <div><span><i style="background:#315f3d"></i>추산 원가</span><strong><?= number_format($integratedStatsFoodCostAmount) ?>원</strong><em><?= $formatIntegratedStatsPercent($integratedStatsFoodCostRate) ?></em></div>
                                    <div><span><i style="background:#c59b47"></i>급여</span><strong><?= number_format($integratedStatsLaborCostAmount) ?>원</strong><em><?= $formatIntegratedStatsPercent($integratedStatsLaborCostRate) ?></em></div>
                                    <div><span><i style="background:#b0554a"></i>경비</span><strong><?= number_format($integratedStatsExpenseAmount) ?>원</strong><em><?= $formatIntegratedStatsPercent($integratedStatsExpenseRate) ?></em></div>
                                    <div><span><i style="background:#7a9e5f"></i>추산 손익</span><strong><?= number_format($integratedStatsProfitAmount) ?>원</strong><em><?= $formatIntegratedStatsPercent($integratedStatsProfitRate) ?></em></div>
                                </div>
                            </div>
                        </section>

                        <section class="ops-report-card">
                            <div class="sales-stats-head">
                                <h3>지표 게이지</h3>
                                <span>막대 = 매출 대비 비율</span>
                            </div>
                            <div class="ops-efficiency-list">
                                <?php foreach ($integratedStatsGaugeRows as $gaugeRow): ?>
                                    <?php
                                    $gaugeRate = (float) ($gaugeRow['rate'] ?? 0);
                                    $gaugeAmount = (float) ($gaugeRow['amount'] ?? 0);
                                    $gaugePercent = min(100, $gaugeRate);
                                    ?>
                                    <div class="ops-efficiency-row integrated-category-row integrated-gauge-<?= h((string) ($gaugeRow['tone'] ?? '')) ?>" style="--bar: <?= h(number_format($gaugePercent, 2, '.', '')) ?>%;">
                                        <span><strong><?= h((string) ($gaugeRow['label'] ?? '-')) ?></strong><small><?= number_format($gaugeAmount) ?>원</small></span>
                                        <i aria-hidden="true"><span></span></i>
                                        <em><?= $formatIntegratedStatsPercent($gaugeRate) ?></em>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="ops-report-card ops-report-wide">
                            <div class="sales-stats-head">
                                <h3>구매 참고: 거래처 상위</h3>
                                <span>손익 계산에는 원가율을 사용하고, 구매는 참고 지표로 표시</span>
                            </div>
                            <div class="ops-rank-list">
                                <?php foreach ($integratedStatsTopRows as $topIndex => $topRow): ?>
                                    <?php
                                    $topAmount = (float) ($topRow['amount'] ?? 0);
                                    $topPercent = min(100, $topAmount / max(1.0, (float) ($integratedStatsTopRows[0]['amount'] ?? 1)) * 100);
                                    ?>
                                    <div class="ops-rank-row integrated-top-row" style="--bar: <?= h(number_format($topPercent, 2, '.', '')) ?>%;">
                                        <span class="ops-rank-name">
                                            <em><?= number_format($topIndex + 1) ?></em>
                                            <strong><?= h((string) ($topRow['label'] ?? '-')) ?></strong>
                                            <small><?= number_format((int) ($topRow['entry_count'] ?? 0)) ?>건 · 매입장 기준</small>
                                        </span>
                                        <i aria-hidden="true"><span></span></i>
                                        <span class="ops-rank-value">
                                            <strong><?= number_format($topAmount) ?>원</strong>
                                            <small><?= $integratedStatsPurchaseAmount > 0 ? $formatIntegratedStatsPercent($topAmount / $integratedStatsPurchaseAmount * 100) : '0%' ?></small>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (!$integratedStatsTopRows): ?>
                                    <div class="sales-stats-empty">구매 참고 데이터가 없습니다.</div>
                                <?php endif; ?>
                            </div>
                        </section>
                    </div>

                    <?php foreach ($integratedStatsRows as $integratedStatsRow): ?>
                        <?php
                        $rowTotalAmount = (float) ($integratedStatsRow['total_amount'] ?? 0);
                        $rowProfitAmount = (float) ($integratedStatsRow['profit_amount'] ?? 0);
                        $rowPercent = min(100, (float) ($integratedStatsRow['sales_amount'] ?? 0) / max(1.0, $integratedStatsMaxRowTotal) * 100);
                        ?>
                        <div class="table-row integrated-stats-row" style="--bar: <?= h(number_format($rowPercent, 2, '.', '')) ?>%;">
                            <span>
                                <strong><?= h((string) (($integratedStatsRow['restaurant_name'] ?? '') ?: '-')) ?></strong>
                                <small>매출 <?= number_format((float) ($integratedStatsRow['sales_amount'] ?? 0)) ?>원</small>
                            </span>
                            <span>
                                <strong><?= number_format((float) ($integratedStatsRow['food_cost_amount'] ?? 0)) ?>원</strong>
                                <small>원가율 <?= $formatIntegratedStatsPercent((float) ($integratedStatsRow['food_cost_rate'] ?? 0)) ?></small>
                            </span>
                            <span>
                                <strong><?= number_format((float) ($integratedStatsRow['labor_cost_amount'] ?? 0)) ?>원</strong>
                                <small>급여율 <?= $formatIntegratedStatsPercent((float) ($integratedStatsRow['labor_cost_rate'] ?? 0)) ?></small>
                            </span>
                            <span>
                                <strong><?= number_format((float) ($integratedStatsRow['expense_amount'] ?? 0)) ?>원</strong>
                                <small>경비율 <?= $formatIntegratedStatsPercent((float) ($integratedStatsRow['expense_rate'] ?? 0)) ?> · 구매참고 <?= number_format((float) ($integratedStatsRow['purchase_amount'] ?? 0)) ?>원</small>
                            </span>
                            <span>
                                <strong class="<?= $rowProfitAmount < 0 ? 'danger-text' : 'green' ?>"><?= number_format($rowProfitAmount) ?>원</strong>
                                <small>손익률 <?= $formatIntegratedStatsPercent((float) ($integratedStatsRow['profit_rate'] ?? 0)) ?></small>
                            </span>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($integratedStatsRows): ?>
                        <div class="table-row integrated-stats-row purchase-ledger-total-row">
                            <span><strong>합계</strong><small><?= h($integratedStatsDisplayRange) ?></small></span>
                            <span><strong><?= number_format($integratedStatsFoodCostAmount) ?>원</strong><small>원가율 <?= $formatIntegratedStatsPercent($integratedStatsFoodCostRate) ?></small></span>
                            <span><strong><?= number_format($integratedStatsLaborCostAmount) ?>원</strong><small>급여율 <?= $formatIntegratedStatsPercent($integratedStatsLaborCostRate) ?></small></span>
                            <span><strong><?= number_format($integratedStatsExpenseAmount) ?>원</strong><small>경비율 <?= $formatIntegratedStatsPercent($integratedStatsExpenseRate) ?> · 구매참고 <?= number_format($integratedStatsPurchaseAmount) ?>원</small></span>
                            <span><strong class="<?= $integratedStatsProfitAmount < 0 ? 'danger-text' : 'green' ?>"><?= number_format($integratedStatsProfitAmount) ?>원</strong><small>손익률 <?= $formatIntegratedStatsPercent($integratedStatsProfitRate) ?></small></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!$integratedStatsRows): ?>
                        <div class="table-row">
                            <span>조회 기간의 통합통계 데이터가 없습니다.</span>
                            <span>-</span>
                            <span>-</span>
                            <span>매출, 원가율, 급여, 경비 데이터가 등록되면 그래프로 표시됩니다.</span>
                            <span>-</span>
                        </div>
                    <?php endif; ?>
                <?php elseif ($pageKey === 'sales-report'): ?>
                    <?php
                    $salesReportPeriodTitle = $salesPeriodMode === 'year'
                        ? (new DateTimeImmutable($salesSelectedDate))->format('Y년')
                        : (new DateTimeImmutable($salesSelectedDate))->format('Y년 n월');
                    if ($salesPeriodMode === 'day') {
                        $salesReportPeriodTitle = (new DateTimeImmutable($salesSelectedDate))->format('Y년 n월 j일');
                    }
                    $salesReportTotalSales = $salesStatsRestaurantTotalSales > 0 ? $salesStatsRestaurantTotalSales : $netSales;
                    $salesReportTotalQuantity = $salesStatsRestaurantTotalQuantity > 0 ? $salesStatsRestaurantTotalQuantity : $totalQuantity;
                    $salesReportTopRestaurantRate = $salesReportTotalSales > 0 ? ($salesStatsTopRestaurantSales / $salesReportTotalSales * 100) : 0.0;
                    $salesReportTopMenuSales = (float) ($salesStatsTopMenuRow['net_sales'] ?? 0);
                    $salesReportTopMenuQuantity = (float) ($salesStatsTopMenuRow['sales_quantity'] ?? 0);
                    $salesStatsTimelineLabel = $salesPeriodMode === 'year' ? '월별 매출 추이' : '일자별 매출 추이';
                    $salesStatsTimelineScope = $salesSelectedRestaurant === 'all' ? '전체 식당' : $salesSelectedRestaurant;
                    $salesReportColors = ['#315f3d', '#c59b47', '#4d8a68', '#6d7f96', '#9d7a48', '#7a9e5f'];
                    $salesReportDonutRows = [];
                    foreach ($salesStatsRestaurantRows as $restaurantColorIndex => $restaurantShareRow) {
                        $restaurantShareSales = (float) ($restaurantShareRow['net_sales'] ?? 0);
                        if ($salesReportTotalSales <= 0 || $restaurantShareSales <= 0) {
                            continue;
                        }
                        $restaurantShareRate = $restaurantShareSales / $salesReportTotalSales * 100;
                        $restaurantShareColor = $salesReportColors[$restaurantColorIndex % count($salesReportColors)];
                        $salesReportDonutRows[] = [
                            'label' => (string) ($restaurantShareRow['restaurant_name'] ?? '-'),
                            'value' => $restaurantShareSales,
                            'color' => $restaurantShareColor,
                            'tooltip' => (string) ($restaurantShareRow['restaurant_name'] ?? '-') . ' / ' . number_format($restaurantShareSales) . '원 / ' . rtrim(rtrim(number_format($restaurantShareRate, 1), '0'), '.') . '%',
                        ];
                    }
                    $salesReportDonutConfig = ['rows' => $salesReportDonutRows, 'pieHole' => 0.62, 'height' => 210, 'legend' => ['position' => 'none'], 'pieSliceText' => 'none'];
                    $salesReportBestWeekday = $salesStatsWeekdayRows ? array_reduce(
                        $salesStatsWeekdayRows,
                        static fn (?array $carry, array $row): array => $carry === null || (float) ($row['average_sales'] ?? 0) > (float) ($carry['average_sales'] ?? 0) ? $row : $carry
                    ) : null;
                    ?>
                    <section class="sales-report-brief" aria-label="매출통계 요약">
                        <div class="sales-report-brief-head">
                            <div>
                                <h2>매출 통계 <em>| <?= h($salesReportPeriodTitle) ?></em></h2>
                                <p>보고 기간 <?= h($salesDisplayRange) ?> · <?= h($salesStatsTimelineScope) ?></p>
                            </div>
                            <span>작성일 <?= h(date('Y.m.d')) ?></span>
                        </div>
                        <div class="sales-report-kpis">
                            <article>
                                <span>전체 매출</span>
                                <strong><?= number_format($salesReportTotalSales) ?>원</strong>
                                <small><?= number_format(count($salesStatsRestaurantRows)) ?>개 식당 합계 · <?= number_format($salesReportTotalQuantity) ?>개 판매</small>
                            </article>
                            <?php foreach ($salesStatsRestaurantRows as $restaurantKpiRow): ?>
                                <?php
                                $restaurantKpiSales = (float) ($restaurantKpiRow['net_sales'] ?? 0);
                                $restaurantKpiRate = $salesReportTotalSales > 0 ? ($restaurantKpiSales / $salesReportTotalSales * 100) : 0.0;
                                ?>
                                <article>
                                    <span><?= h((string) ($restaurantKpiRow['restaurant_name'] ?? '-')) ?></span>
                                    <strong><?= number_format($restaurantKpiSales) ?>원</strong>
                                    <small>비중 <?= rtrim(rtrim(number_format($restaurantKpiRate, 1), '0'), '.') ?>% · <?= number_format((float) ($restaurantKpiRow['total_quantity'] ?? 0)) ?>개</small>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <div class="sales-report-mobile-tabs" data-sales-report-mobile-tabs role="tablist" aria-label="매출통계 카드 보기">
                        <button type="button" class="active" data-sales-report-tab-button="restaurants" role="tab" aria-selected="true">식당비교</button>
                        <button type="button" data-sales-report-tab-button="trend" role="tab" aria-selected="false">매출추이</button>
                        <button type="button" data-sales-report-tab-button="share" role="tab" aria-selected="false">매출비중</button>
                        <button type="button" data-sales-report-tab-button="weekday" role="tab" aria-selected="false">요일분석</button>
                        <button type="button" data-sales-report-tab-button="insight" role="tab" aria-selected="false">핵심분석</button>
                    </div>
                    <div class="sales-report-board" aria-label="매출통계">
                        <section class="sales-stats-section sales-stats-restaurant">
                            <div class="sales-stats-head">
                                <h3>식당별 3개월 · 전년동월</h3>
                                <span>식당 선택과 관계없이 전체 노출</span>
                            </div>
                            <div class="sales-stats-restaurant-compare-list">
                                <?php foreach ($salesStatsRestaurantMonthRows as $restaurantSalesRow): ?>
                                    <?php
                                    $restaurantYearOverYearRate = $restaurantSalesRow['year_over_year_rate'] ?? null;
                                    $restaurantYearOverYearLabel = $restaurantYearOverYearRate === null
                                        ? '전년 자료 없음'
                                        : '전년동월 대비 ' . (($restaurantYearOverYearRate >= 0) ? '+' : '') . rtrim(rtrim(number_format((float) $restaurantYearOverYearRate, 1), '0'), '.') . '%';
                                    ?>
                                    <div class="sales-stats-restaurant-compare-row">
                                        <span class="sales-stats-restaurant-name">
                                            <strong><?= h((string) ($restaurantSalesRow['restaurant_name'] ?? '-')) ?></strong>
                                            <small><?= h($restaurantYearOverYearLabel) ?></small>
                                        </span>
                                        <div class="sales-stats-restaurant-months">
                                            <?php foreach ($salesStatsRestaurantMonthLabels as $monthIndex => $monthLabel): ?>
                                                <?php
                                                $restaurantMonthSales = (float) ($restaurantSalesRow['months'][$monthIndex] ?? 0);
                                                $restaurantMonthBarPercent = min(100, $restaurantMonthSales / max(1.0, $salesStatsMaxRestaurantMonthSales) * 100);
                                                $restaurantMonthBarStyle = '--bar: ' . number_format($restaurantMonthBarPercent, 2, '.', '') . '%;';
                                                ?>
                                                <span class="sales-stats-restaurant-month <?= $monthIndex === count($salesStatsRestaurantMonthLabels) - 1 ? 'is-current' : '' ?>" style="<?= h($restaurantMonthBarStyle) ?>">
                                                    <em><?= h((string) $monthLabel) ?></em>
                                                    <strong><?= number_format($restaurantMonthSales) ?>원</strong>
                                                    <i class="sales-stats-mini-track" aria-hidden="true"><span></span></i>
                                                </span>
                                            <?php endforeach; ?>
                                            <?php
                                            $restaurantYearAgoSales = (float) ($restaurantSalesRow['year_ago'] ?? 0);
                                            $restaurantYearAgoBarPercent = min(100, $restaurantYearAgoSales / max(1.0, $salesStatsMaxRestaurantMonthSales) * 100);
                                            $restaurantYearAgoBarStyle = '--bar: ' . number_format($restaurantYearAgoBarPercent, 2, '.', '') . '%;';
                                            ?>
                                            <span class="sales-stats-restaurant-month is-year-ago" style="<?= h($restaurantYearAgoBarStyle) ?>">
                                                <em>전년 <?= h((string) ($salesStatsYearAgoMonthRow['label'] ?? '-')) ?></em>
                                                <strong><?= number_format($restaurantYearAgoSales) ?>원</strong>
                                                <i class="sales-stats-mini-track" aria-hidden="true"><span></span></i>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (!$salesStatsRestaurantMonthRows): ?>
                                    <div class="sales-stats-empty">조회된 식당별 매출이 없습니다.</div>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="sales-stats-section sales-report-timeline-section">
                            <div class="sales-stats-head">
                                <h3><?= h($salesStatsTimelineLabel) ?> <b><?= h($salesStatsTimelineScope) ?></b></h3>
                                <span><?= h($salesDisplayRange) ?></span>
                            </div>
                            <div class="sales-report-timeline" style="--point-count: <?= max(1, count($salesStatsDailyRows)) ?>;">
                                <?php foreach ($salesStatsDailyRows as $dailySalesRow): ?>
                                    <?php
                                    $dailyNetSales = (float) ($dailySalesRow['net_sales'] ?? 0);
                                    $dailyQuantity = (float) ($dailySalesRow['total_quantity'] ?? 0);
                                    $dailyBarPercent = min(100, $dailyNetSales / max(1.0, $salesStatsMaxDailySales) * 100);
                                    $dailyBarStyle = '--bar: ' . number_format($dailyBarPercent, 2, '.', '') . '%;';
                                    $dailyLabel = (string) ($dailySalesRow['sales_date'] ?? '-');
                                    $dailySubLabel = number_format($dailyQuantity) . '개';
                                    $isWeekend = false;
                                    if ($salesPeriodMode === 'year') {
                                        $dailyShortLabel = preg_replace('/^\d{4}\./', '', $dailyLabel) . '월';
                                    } else {
                                        try {
                                            $dailyDateObject = new DateTimeImmutable($dailyLabel);
                                            $dailyWeekday = (int) $dailyDateObject->format('w');
                                            $dailyShortLabel = $dailyDateObject->format('j일');
                                            $dailySubLabel = ['일', '월', '화', '수', '목', '금', '토'][$dailyWeekday] . ' · ' . $dailySubLabel;
                                            $isWeekend = in_array($dailyWeekday, [0, 6], true);
                                        } catch (Throwable $exception) {
                                            $dailyShortLabel = $dailyLabel;
                                        }
                                    }
                                    ?>
                                    <div class="sales-report-point <?= $isWeekend ? 'is-weekend' : '' ?>" style="<?= h($dailyBarStyle) ?>">
                                        <div class="sales-report-point-bar" aria-hidden="true"><span></span></div>
                                        <span class="sales-report-point-tooltip" role="tooltip">
                                            <strong><?= number_format($dailyNetSales) ?>원</strong>
                                            <small><?= number_format($dailyQuantity) ?>개</small>
                                        </span>
                                        <strong><?= h((string) $dailyShortLabel) ?></strong>
                                        <small><?= h($dailySubLabel) ?></small>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (!$salesStatsDailyRows): ?>
                                    <div class="sales-stats-empty"><?= h($salesPeriodMode === 'year' ? '조회된 월별 매출이 없습니다.' : '조회된 일자별 매출이 없습니다.') ?></div>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="sales-stats-section sales-report-share-section">
                            <div class="sales-stats-head">
                                <h3>식당별 매출 비중</h3>
                                <span>조회 기간 전체</span>
                            </div>
                            <div class="sales-report-share">
                                <div class="google-donut-shell" aria-label="식당별 매출 비중 상세">
                                    <div id="salesReportRestaurantDonut" class="google-donut-chart" data-google-donut-chart></div>
                                    <span class="google-donut-center">
                                        <strong><?= number_format($salesReportTotalSales / 10000, 0) ?></strong>
                                        <small>만원</small>
                                    </span>
                                    <div class="google-donut-fallback">Google Charts를 불러오는 중입니다.</div>
                                    <script type="application/json" data-google-donut-data="salesReportRestaurantDonut"><?= json_encode($salesReportDonutConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
                                </div>
                                <div class="sales-report-legend">
                                    <?php foreach ($salesStatsRestaurantRows as $restaurantLegendIndex => $restaurantLegendRow): ?>
                                        <?php
                                        $restaurantLegendSales = (float) ($restaurantLegendRow['net_sales'] ?? 0);
                                        $restaurantLegendRate = $salesReportTotalSales > 0 ? ($restaurantLegendSales / $salesReportTotalSales * 100) : 0.0;
                                        $restaurantLegendColor = $salesReportColors[$restaurantLegendIndex % count($salesReportColors)];
                                        ?>
                                        <div>
                                            <span><i style="background: <?= h($restaurantLegendColor) ?>"></i><?= h((string) ($restaurantLegendRow['restaurant_name'] ?? '-')) ?></span>
                                            <strong><?= number_format($restaurantLegendSales) ?>원</strong>
                                            <em><?= rtrim(rtrim(number_format($restaurantLegendRate, 1), '0'), '.') ?>%</em>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$salesStatsRestaurantRows): ?>
                                        <div class="sales-stats-empty">조회된 식당 매출이 없습니다.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </section>

                        <section class="sales-stats-section sales-report-weekday-section">
                            <div class="sales-stats-head">
                                <h3>요일별 평균 매출 <b><?= h($salesStatsTimelineScope) ?></b></h3>
                                <span>일자 데이터 기준</span>
                            </div>
                            <div class="sales-report-weekdays">
                                <?php foreach ($salesStatsWeekdayRows as $weekdayRow): ?>
                                    <?php
                                    $weekdayAverage = (float) ($weekdayRow['average_sales'] ?? 0);
                                    $weekdayBarPercent = min(100, $weekdayAverage / max(1.0, $salesStatsMaxWeekdaySales) * 100);
                                    $weekdayBarStyle = '--bar: ' . number_format($weekdayBarPercent, 2, '.', '') . '%;';
                                    $weekdayIsWeekend = in_array((int) ($weekdayRow['weekday'] ?? 0), [0, 6], true);
                                    ?>
                                    <div class="sales-report-weekday <?= $weekdayIsWeekend ? 'is-weekend' : '' ?>" style="<?= h($weekdayBarStyle) ?>">
                                        <strong><?= h((string) ($weekdayRow['label'] ?? '-')) ?></strong>
                                        <i aria-hidden="true"><span></span></i>
                                        <em><?= number_format($weekdayAverage) ?>원</em>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (!$salesStatsWeekdayRows): ?>
                                    <div class="sales-stats-empty">조회된 요일별 매출이 없습니다.</div>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="sales-stats-section sales-report-insight-section">
                            <div class="sales-stats-head">
                                <h3>통합 분석</h3>
                                <span>자동 요약</span>
                            </div>
                            <div class="sales-report-insights">
                                <div>
                                    <strong>식당 비중</strong>
                                    <span><?= h($salesStatsTopRestaurantName) ?>이(가) <?= number_format($salesStatsTopRestaurantSales) ?>원으로 가장 높고, 전체의 <?= rtrim(rtrim(number_format($salesReportTopRestaurantRate, 1), '0'), '.') ?>%를 차지합니다.</span>
                                </div>
                                <div>
                                    <strong><?= h($salesPeriodMode === 'year' ? '최고 월' : '최고 일자') ?></strong>
                                    <span><?= h($salesStatsBestDayLabel) ?> 기준 <?= number_format($salesStatsBestDaySales) ?>원으로 조회 기간 내 최고 매출입니다.</span>
                                </div>
                                <div>
                                    <strong>요일 패턴</strong>
                                    <span><?= $salesReportBestWeekday ? h((string) ($salesReportBestWeekday['label'] ?? '-')) . '요일 평균 ' . number_format((float) ($salesReportBestWeekday['average_sales'] ?? 0)) . '원이 가장 높습니다.' : '요일별 비교 데이터가 아직 없습니다.' ?></span>
                                </div>
                                <div>
                                    <strong>상위 메뉴</strong>
                                    <span><?= h($salesStatsTopMenuName) ?> · <?= number_format($salesReportTopMenuSales) ?>원 · <?= number_format($salesReportTopMenuQuantity) ?>개 판매가 집계되었습니다.</span>
                                </div>
                            </div>
                        </section>
                    </div>
                <?php else: ?>
                <?php if ($pageKey === 'menu-report'): ?>
                    <?php
                    $menuReportTopRow = $salesProductRows[0] ?? [];
                    $menuReportTopName = (string) (($menuReportTopRow['linked_product_name'] ?? '') !== '' ? $menuReportTopRow['linked_product_name'] : ($menuReportTopRow['product_name'] ?? '-'));
                    $menuReportTopSales = (float) ($menuReportTopRow['net_sales'] ?? 0);
                    $menuReportTopQuantity = (float) ($menuReportTopRow['sales_quantity'] ?? 0);
                    $menuReportTopRate = $netSales > 0 ? ($menuReportTopSales / $netSales * 100) : 0.0;
                    ?>
                    <section class="menu-report-brief" aria-label="메뉴통계 요약">
                        <div class="menu-report-brief-head">
                            <div>
                                <h2>메뉴통계 리포트</h2>
                                <p><?= h($salesSelectedRestaurant === 'all' ? '전체 식당' : $salesSelectedRestaurant) ?> · <?= h($salesDisplayRange) ?></p>
                            </div>
                            <span>메뉴 <?= number_format($salesRowCount) ?>개 분석</span>
                        </div>
                        <div class="menu-report-kpis">
                            <article>
                                <span>총 메뉴매출</span>
                                <strong><?= number_format($netSales) ?>원</strong>
                                <small>할인 차감 매출</small>
                            </article>
                            <article>
                                <span>판매수량</span>
                                <strong><?= number_format($totalQuantity) ?>개</strong>
                                <small>전체 메뉴 합계</small>
                            </article>
                            <article>
                                <span>최고매출 메뉴</span>
                                <strong><?= h($menuReportTopName) ?></strong>
                                <small><?= number_format($menuReportTopSales) ?>원 · <?= number_format($menuReportTopQuantity) ?>개 · <?= rtrim(rtrim(number_format($menuReportTopRate, 1), '0'), '.') ?>%</small>
                            </article>
                        </div>
                    </section>
                    <div class="menu-report-mobile-tabs" data-menu-report-mobile-tabs role="tablist" aria-label="메뉴통계 카드 보기">
                        <button type="button" class="active" data-menu-report-tab-button="top-menu" role="tab" aria-selected="true">상위메뉴</button>
                        <button type="button" data-menu-report-tab-button="category" role="tab" aria-selected="false">카테고리</button>
                        <button type="button" data-menu-report-tab-button="taste" role="tab" aria-selected="false">메뉴계열</button>
                        <button type="button" data-menu-report-tab-button="unit" role="tab" aria-selected="false">객단가</button>
                        <button type="button" data-menu-report-tab-button="insight" role="tab" aria-selected="false">분석</button>
                        <button type="button" data-menu-report-tab-button="list" role="tab" aria-selected="false">전체메뉴</button>
                    </div>
                    <div class="sales-stats-board menu-report-chart-board menu-report-tab-panel is-active" data-menu-report-tab-panel="top-menu" aria-label="메뉴통계 그래프">
                        <section class="sales-stats-section sales-stats-top-menu menu-report-chart">
                            <div class="sales-stats-head">
                                <h3>상위 12개 메뉴 매출 비교</h3>
                                <span>3개월 · 전년동월</span>
                            </div>
                            <div class="menu-report-compare-list">
                                <?php foreach ($menuReportCompareRows as $menuCompareRow): ?>
                                    <?php
                                    $menuYearOverYearRate = $menuCompareRow['year_over_year_rate'] ?? null;
                                    $menuYearOverYearLabel = $menuYearOverYearRate === null
                                        ? '전년 자료 없음'
                                        : '전년동월 대비 ' . rtrim(rtrim(number_format((float) $menuYearOverYearRate, 1), '0'), '.') . '%';
                                    ?>
                                    <div class="menu-report-compare-row">
                                        <span class="menu-report-menu-name">
                                            <em class="sales-stats-rank"><?= number_format((int) ($menuCompareRow['rank'] ?? 0)) ?></em>
                                            <strong><?= h((string) ($menuCompareRow['product_name'] ?? '-')) ?></strong>
                                            <small><?= h((string) ($menuCompareRow['sub_category'] ?? '-')) ?> · <?= h($menuYearOverYearLabel) ?></small>
                                        </span>
                                        <div class="menu-report-bars">
                                            <?php foreach ($menuReportCompareMonthLabels as $monthIndex => $monthLabel): ?>
                                                <?php
                                                $menuMonthSales = (float) ($menuCompareRow['months'][$monthIndex] ?? 0);
                                                $menuMonthQuantity = (float) ($menuCompareRow['month_quantities'][$monthIndex] ?? 0);
                                                $menuMonthBarPercent = min(100, $menuMonthSales / max(1.0, $menuReportMaxCompareSales) * 100);
                                                $menuMonthBarStyle = '--bar: ' . number_format($menuMonthBarPercent, 2, '.', '') . '%;';
                                                $menuMonthTooltip = (string) $monthLabel . ' 매출 ' . number_format($menuMonthSales) . '원 / 판매 ' . number_format($menuMonthQuantity) . '개';
                                                ?>
                                                <span class="menu-report-bar" style="<?= h($menuMonthBarStyle) ?>" title="<?= h($menuMonthTooltip) ?>">
                                                    <i class="menu-report-bar-track" aria-hidden="true"><span></span></i>
                                                    <em><?= h((string) $monthLabel) ?></em>
                                                    <span class="menu-report-tooltip">
                                                        <strong><?= number_format($menuMonthSales) ?>원</strong>
                                                        <small><?= number_format($menuMonthQuantity) ?>개</small>
                                                    </span>
                                                </span>
                                            <?php endforeach; ?>
                                            <?php
                                            $menuYearAgoSales = (float) ($menuCompareRow['year_ago'] ?? 0);
                                            $menuYearAgoQuantity = (float) ($menuCompareRow['year_ago_quantity'] ?? 0);
                                            $menuYearAgoBarPercent = min(100, $menuYearAgoSales / max(1.0, $menuReportMaxCompareSales) * 100);
                                            $menuYearAgoBarStyle = '--bar: ' . number_format($menuYearAgoBarPercent, 2, '.', '') . '%;';
                                            $menuYearAgoTooltip = '전년 ' . ($menuReportCompareYearAgoLabel ?: '-') . ' 매출 ' . number_format($menuYearAgoSales) . '원 / 판매 ' . number_format($menuYearAgoQuantity) . '개';
                                            ?>
                                            <span class="menu-report-bar is-year-ago" style="<?= h($menuYearAgoBarStyle) ?>" title="<?= h($menuYearAgoTooltip) ?>">
                                                <i class="menu-report-bar-track" aria-hidden="true"><span></span></i>
                                                <em>전년 <?= h($menuReportCompareYearAgoLabel ?: '-') ?></em>
                                                <span class="menu-report-tooltip">
                                                    <strong><?= number_format($menuYearAgoSales) ?>원</strong>
                                                    <small><?= number_format($menuYearAgoQuantity) ?>개</small>
                                                </span>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (!$menuReportCompareRows): ?>
                                    <div class="sales-stats-empty">조회된 메뉴 매출이 없습니다.</div>
                                <?php endif; ?>
                            </div>
                        </section>
                    </div>
                    <?php
                    $menuReportAnalysisColors = ['#276132', '#789b5f', '#c7a254', '#d0c8b5', '#4d8a68', '#8c7956'];
                    $menuReportCategoryDonutRows = [];
                    foreach ($menuReportCategoryRows as $categoryColorIndex => $categoryDonutRow) {
                        $categoryDonutSales = (float) ($categoryDonutRow['net_sales'] ?? 0);
                        if ($netSales <= 0 || $categoryDonutSales <= 0) {
                            continue;
                        }
                        $categoryDonutRate = $categoryDonutSales / $netSales * 100;
                        $categoryDonutColor = $menuReportAnalysisColors[$categoryColorIndex % count($menuReportAnalysisColors)];
                        $menuReportCategoryDonutRows[] = [
                            'label' => (string) ($categoryDonutRow['category_name'] ?? '기타'),
                            'value' => $categoryDonutSales,
                            'color' => $categoryDonutColor,
                            'tooltip' => (string) ($categoryDonutRow['category_name'] ?? '기타') . ' / ' . number_format($categoryDonutSales) . '원 / ' . rtrim(rtrim(number_format($categoryDonutRate, 1), '0'), '.') . '%',
                        ];
                    }
                    $menuReportCategoryDonutConfig = ['rows' => $menuReportCategoryDonutRows, 'pieHole' => 0.62, 'height' => 210, 'legend' => ['position' => 'none'], 'pieSliceText' => 'none'];
                    $menuReportTopCategoryRow = $menuReportCategoryRows[0] ?? null;
                    $menuReportTopTasteRow = $menuReportTasteRows[0] ?? null;
                    $menuReportTop3CategoryRows = array_slice($menuReportCategoryRows, 0, 3);
                    $menuReportTop3CategorySales = array_reduce($menuReportTop3CategoryRows, static fn (float $carry, array $row): float => $carry + (float) ($row['net_sales'] ?? 0), 0.0);
                    $menuReportTop3CategoryRate = $netSales > 0 ? ($menuReportTop3CategorySales / $netSales * 100) : 0.0;
                    $menuReportAverageCategorySales = count($menuReportCategoryRows) > 0 ? ($netSales / count($menuReportCategoryRows)) : 0.0;
                    $menuReportAverageUnitPrice = $totalQuantity > 0 ? ($netSales / max(1.0, $totalQuantity)) : 0.0;
                    $menuReportPrimaryUnitRow = null;
                    $menuReportDrinkUnitRow = null;
                    foreach ($menuReportUnitCompareRows as $unitCompareRow) {
                        if ($menuReportPrimaryUnitRow === null && (string) ($unitCompareRow['label'] ?? '') !== '주류/음료 평균 단가') {
                            $menuReportPrimaryUnitRow = $unitCompareRow;
                        }
                        if ((string) ($unitCompareRow['label'] ?? '') === '주류/음료 평균 단가') {
                            $menuReportDrinkUnitRow = $unitCompareRow;
                        }
                    }
                    ?>
                    <div class="menu-report-analysis-grid">
                        <section class="menu-report-analysis-card menu-report-category-card menu-report-tab-panel" data-menu-report-tab-panel="category" aria-label="카테고리별 매출 구성">
                            <div class="sales-stats-head">
                                <h3>카테고리별 매출 구성</h3>
                                <span>전체 매출 기준</span>
                            </div>
                            <div class="menu-report-category-summary">
                                <div class="google-donut-shell" aria-label="카테고리별 매출 구성 상세">
                                    <div id="menuReportCategoryDonut" class="google-donut-chart" data-google-donut-chart></div>
                                    <span class="google-donut-center">
                                        <strong><?= number_format($netSales / 10000, 0) ?></strong>
                                        <small>만원</small>
                                    </span>
                                    <div class="google-donut-fallback">Google Charts를 불러오는 중입니다.</div>
                                    <script type="application/json" data-google-donut-data="menuReportCategoryDonut"><?= json_encode($menuReportCategoryDonutConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
                                </div>
                                <div class="menu-report-category-list">
                                    <?php foreach (array_slice($menuReportCategoryRows, 0, 6) as $categoryIndex => $categoryRow): ?>
                                        <?php
                                        $categorySales = (float) ($categoryRow['net_sales'] ?? 0);
                                        $categoryQuantity = (float) ($categoryRow['sales_quantity'] ?? 0);
                                        $categoryBarPercent = min(100, $categorySales / max(1.0, $menuReportMaxCategorySales) * 100);
                                        $categoryBarStyle = '--bar: ' . number_format($categoryBarPercent, 2, '.', '') . '%;';
                                        $categoryColor = $menuReportAnalysisColors[$categoryIndex % count($menuReportAnalysisColors)];
                                        ?>
                                        <div class="menu-report-category-row" style="<?= h($categoryBarStyle) ?>">
                                            <span>
                                                <i style="background: <?= h($categoryColor) ?>"></i>
                                                <strong><?= h((string) ($categoryRow['category_name'] ?? '기타')) ?></strong>
                                                <small><?= number_format($categoryQuantity) ?>개</small>
                                            </span>
                                            <em><?= number_format($categorySales) ?>원</em>
                                            <b><?= rtrim(rtrim(number_format((float) ($categoryRow['sales_rate'] ?? 0), 1), '0'), '.') ?>%</b>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$menuReportCategoryRows): ?>
                                        <div class="sales-stats-empty">조회된 카테고리 매출이 없습니다.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="menu-report-category-extra">
                                <div class="menu-report-category-stat-grid">
                                    <article>
                                        <span>판매수량</span>
                                        <strong><?= number_format($totalQuantity) ?>개</strong>
                                        <small>전체 메뉴 합계</small>
                                    </article>
                                    <article>
                                        <span>평균단가</span>
                                        <strong><?= number_format($menuReportAverageUnitPrice) ?>원</strong>
                                        <small>매출 / 판매수량</small>
                                    </article>
                                    <article>
                                        <span>카테고리 수</span>
                                        <strong><?= number_format(count($menuReportCategoryRows)) ?>개</strong>
                                        <small>평균 <?= number_format($menuReportAverageCategorySales) ?>원</small>
                                    </article>
                                    <article>
                                        <span>상위 3개 비중</span>
                                        <strong><?= rtrim(rtrim(number_format($menuReportTop3CategoryRate, 1), '0'), '.') ?>%</strong>
                                        <small><?= number_format($menuReportTop3CategorySales) ?>원</small>
                                    </article>
                                </div>
                                <div class="menu-report-category-focus">
                                    <div class="menu-report-category-focus-head">
                                        <strong>상위 카테고리 집중도</strong>
                                        <small>매출 기준 TOP 3</small>
                                    </div>
                                    <?php foreach ($menuReportTop3CategoryRows as $focusIndex => $focusCategoryRow): ?>
                                        <?php
                                        $focusCategorySales = (float) ($focusCategoryRow['net_sales'] ?? 0);
                                        $focusCategoryRate = (float) ($focusCategoryRow['sales_rate'] ?? 0);
                                        $focusCategoryBar = min(100, $focusCategorySales / max(1.0, $menuReportMaxCategorySales) * 100);
                                        ?>
                                        <div class="menu-report-category-focus-row" style="--bar: <?= h(number_format($focusCategoryBar, 2, '.', '')) ?>%;">
                                            <span>
                                                <i style="background: <?= h($menuReportAnalysisColors[$focusIndex % count($menuReportAnalysisColors)]) ?>"></i>
                                                <strong><?= h((string) ($focusCategoryRow['category_name'] ?? '-')) ?></strong>
                                            </span>
                                            <em><?= number_format($focusCategorySales) ?>원 · <?= rtrim(rtrim(number_format($focusCategoryRate, 1), '0'), '.') ?>%</em>
                                            <b aria-hidden="true"><span></span></b>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </section>

                        <section class="menu-report-analysis-card menu-report-taste-card menu-report-tab-panel" data-menu-report-tab-panel="taste" aria-label="맛 계열 비교">
                            <div class="sales-stats-head">
                                <h3><?= h($menuReportTasteTitle) ?></h3>
                                <span>상위 10개 내</span>
                            </div>
                            <div class="menu-report-taste-list">
                                <?php foreach ($menuReportTasteRows as $tasteRow): ?>
                                    <?php
                                    $tasteSales = (float) ($tasteRow['net_sales'] ?? 0);
                                    $tasteQuantity = (float) ($tasteRow['sales_quantity'] ?? 0);
                                    $tasteBarPercent = min(100, $tasteSales / max(1.0, $menuReportMaxTasteSales) * 100);
                                    $tasteBarStyle = '--bar: ' . number_format($tasteBarPercent, 2, '.', '') . '%;';
                                    ?>
                                    <div class="menu-report-taste-row" style="<?= h($tasteBarStyle) ?>">
                                        <div>
                                            <strong><?= h((string) ($tasteRow['taste_name'] ?? '-')) ?></strong>
                                            <span><?= number_format($tasteSales) ?>원 · <?= rtrim(rtrim(number_format((float) ($tasteRow['sales_rate'] ?? 0), 1), '0'), '.') ?>%</span>
                                        </div>
                                        <i aria-hidden="true"><span></span></i>
                                        <small><?= number_format($tasteQuantity) ?>개 판매</small>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (!$menuReportTasteRows): ?>
                                    <div class="sales-stats-empty">조회된 맛 계열 매출이 없습니다.</div>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="menu-report-analysis-card menu-report-unit-card menu-report-tab-panel" data-menu-report-tab-panel="unit" aria-label="객단가 비교">
                            <div class="sales-stats-head">
                                <h3>객단가 비교</h3>
                                <span>메뉴 판매 기준</span>
                            </div>
                            <div class="menu-report-unit-grid">
                                <?php foreach ($menuReportUnitCompareRows as $unitCompareRow): ?>
                                    <article>
                                        <span><?= h((string) ($unitCompareRow['label'] ?? '평균 단가')) ?></span>
                                        <strong><?= number_format((float) ($unitCompareRow['unit_price'] ?? 0)) ?>원</strong>
                                        <small><?= number_format((float) ($unitCompareRow['sales_quantity'] ?? 0)) ?>개 · <?= number_format((float) ($unitCompareRow['net_sales'] ?? 0)) ?>원</small>
                                    </article>
                                <?php endforeach; ?>
                                <?php if (!$menuReportUnitCompareRows): ?>
                                    <div class="sales-stats-empty">조회된 객단가 데이터가 없습니다.</div>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="menu-report-analysis-card menu-report-insight-card menu-report-tab-panel" data-menu-report-tab-panel="insight" aria-label="핵심 분석 및 제안">
                            <div class="sales-stats-head">
                                <h3>핵심 분석 및 제안</h3>
                                <span>자동 요약</span>
                            </div>
                            <div class="menu-report-insight-list">
                                <div>
                                    <strong>메뉴 집중</strong>
                                    <span><?= h($menuReportTopName) ?>가 현재 기간 매출의 <?= rtrim(rtrim(number_format($menuReportTopRate, 1), '0'), '.') ?>%를 차지합니다.</span>
                                </div>
                                <div>
                                    <strong>카테고리</strong>
                                    <span><?= $menuReportTopCategoryRow ? h((string) ($menuReportTopCategoryRow['category_name'] ?? '기타')) . ' 매출 ' . number_format((float) ($menuReportTopCategoryRow['net_sales'] ?? 0)) . '원(' . rtrim(rtrim(number_format((float) ($menuReportTopCategoryRow['sales_rate'] ?? 0), 1), '0'), '.') . '%)으로 가장 큽니다.' : '카테고리 비교 데이터가 없습니다.' ?></span>
                                </div>
                                <div>
                                    <strong>메뉴 계열</strong>
                                    <span><?= $menuReportTopTasteRow ? h((string) ($menuReportTopTasteRow['taste_name'] ?? '-')) . '이(가) ' . number_format((float) ($menuReportTopTasteRow['net_sales'] ?? 0)) . '원으로 가장 높습니다.' : '메뉴 계열 비교 데이터가 없습니다.' ?></span>
                                </div>
                                <div>
                                    <strong>평균 단가</strong>
                                    <span><?= $menuReportPrimaryUnitRow ? h((string) ($menuReportPrimaryUnitRow['label'] ?? '주요 메뉴 평균 단가')) . ' ' . number_format((float) ($menuReportPrimaryUnitRow['unit_price'] ?? 0)) . '원입니다.' : '주요 메뉴 평균 단가 데이터가 부족합니다.' ?></span>
                                </div>
                                <div>
                                    <strong>동반율</strong>
                                    <span><?= $menuReportDrinkUnitRow ? '주류/음료 판매 ' . number_format((float) ($menuReportDrinkUnitRow['sales_quantity'] ?? 0)) . '개, 평균 단가 ' . number_format((float) ($menuReportDrinkUnitRow['unit_price'] ?? 0)) . '원입니다.' : '주류/음료 동반 구매 데이터가 부족합니다.' ?></span>
                                </div>
                            </div>
                        </section>
                    </div>
                    <section class="menu-report-full-section menu-report-tab-panel" data-menu-report-tab-panel="list" aria-label="전체 메뉴 판매통계">
                        <div class="sales-stats-head">
                            <h3>전체 메뉴 판매통계</h3>
                            <div class="menu-report-full-head-actions">
                                <span><?= number_format(count($salesProductRows)) ?>개 메뉴</span>
                                <div class="menu-report-full-sort-actions" aria-label="전체 메뉴 판매통계 정렬">
                                    <button type="button" class="active" data-menu-report-sort="sales">매출순</button>
                                    <button type="button" data-menu-report-sort="quantity">수량순</button>
                                </div>
                            </div>
                        </div>
                        <div class="menu-report-full-list" data-menu-report-full-list>
                            <?php foreach ($salesProductRows as $menuIndex => $salesRow): ?>
                                <?php
                                $linkedProductId = (int) ($salesRow['product_id'] ?? 0);
                                $isLinkedProduct = $linkedProductId > 0;
                                $displayProductName = $isLinkedProduct && (string) ($salesRow['linked_product_name'] ?? '') !== ''
                                    ? (string) $salesRow['linked_product_name']
                                    : (string) ($salesRow['product_name'] ?? '-');
                                $displaySubCategory = $isLinkedProduct && (string) ($salesRow['linked_sub_category'] ?? '') !== ''
                                    ? (string) $salesRow['linked_sub_category']
                                    : (string) ($salesRow['sub_category'] ?? '-');
                                $menuQuantity = (float) ($salesRow['sales_quantity'] ?? 0);
                                $menuNetSales = (float) ($salesRow['net_sales'] ?? 0);
                                $menuQuantityPercent = min(100, $menuQuantity / max(1.0, $menuReportMaxQuantity) * 100);
                                $menuSalesPercent = min(100, $menuNetSales / max(1.0, $menuReportMaxSales) * 100);
                                $menuQuantityStyle = '--bar: ' . number_format($menuQuantityPercent, 2, '.', '') . '%;';
                                $menuSalesStyle = '--bar: ' . number_format($menuSalesPercent, 2, '.', '') . '%;';
                                ?>
                                <div class="menu-report-full-row" data-menu-report-full-row data-original-rank="<?= (int) $menuIndex ?>" data-sales="<?= h((string) $menuNetSales) ?>" data-quantity="<?= h((string) $menuQuantity) ?>">
                                    <span class="menu-report-full-rank"><?= number_format($menuIndex + 1) ?></span>
                                    <span class="menu-report-full-name">
                                        <strong><?= h($displayProductName) ?></strong>
                                        <small><?= h($displaySubCategory ?: '-') ?></small>
                                    </span>
                                    <span class="menu-report-full-metric menu-report-full-quantity" style="<?= h($menuQuantityStyle) ?>">
                                        <em>판매수량</em>
                                        <i aria-hidden="true"><span></span></i>
                                        <strong><?= number_format($menuQuantity) ?>개</strong>
                                    </span>
                                    <span class="menu-report-full-metric menu-report-full-sales" style="<?= h($menuSalesStyle) ?>">
                                        <em>매출</em>
                                        <i aria-hidden="true"><span></span></i>
                                        <strong><?= number_format($menuNetSales) ?>원</strong>
                                    </span>
                                    <span class="menu-report-full-rate">
                                        <strong><?= rtrim(rtrim(number_format((float) ($salesRow['net_sales_rate'] ?? 0) * 100, 1), '0'), '.') ?>%</strong>
                                        <small>매출비중</small>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                            <?php if (!$salesProductRows): ?>
                                <div class="sales-stats-empty">조회된 메뉴 판매통계가 없습니다.</div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>
                <div class="empty-table <?= h($tableClass) ?>"<?= $pageKey === 'menu-sales' ? ' data-menu-sales-list' : '' ?>>
                    <div class="table-row table-head">
                        <?php if ($pageKey === 'dashboard'): ?>
                            <span>매장</span>
                            <span>매출</span>
                            <span>비용</span>
                            <span>추산 순익</span>
                        <?php elseif ($pageKey === 'restaurants'): ?>
                            <span>식당</span>
                            <span>연락처</span>
                            <span>주소</span>
                            <span>상태/근무자</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'restaurant-settings'): ?>
                            <span>식당</span>
                            <span>영업/마감</span>
                            <span>결제수단</span>
                            <span>운영옵션</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'menu-management'): ?>
                            <span>구분</span>
                            <span>메뉴정보</span>
                            <span>정렬/권한</span>
                            <span>상태</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'codes'): ?>
                            <span>구분</span>
                            <span>코드정보</span>
                            <span>정렬</span>
                            <span>상태</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'products'): ?>
                            <span>상품</span>
                            <span>분류</span>
                            <span>판매가</span>
                            <span>매입/원가율</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'employees'): ?>
                            <span>직원</span>
                            <span>소속/직급</span>
                            <span>연락/계정</span>
                            <span>급여/계좌</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'profit'): ?>
                            <span>식당</span>
                            <span>매출</span>
                            <span>추산 원가</span>
                            <span>인건비</span>
                            <span>경비지출</span>
                            <span>추산 순익</span>
                        <?php elseif ($pageKey === 'food-cost'): ?>
                            <span>식당</span>
                            <span>매출</span>
                            <span>추산 원가</span>
                            <span>원가율</span>
                            <span>원가 적용 매출</span>
                            <span>적용 상품</span>
                        <?php elseif ($pageKey === 'labor-cost'): ?>
                            <span>식당</span>
                            <span>매출</span>
                            <span>인건비</span>
                            <span>인건비율</span>
                            <span>근무시간</span>
                            <span>근무기록</span>
                        <?php elseif ($pageKey === 'expense-ratio'): ?>
                            <span>식당</span>
                            <span>매출</span>
                            <span>경비지출</span>
                            <span>경비율</span>
                            <span>반영 건수</span>
                            <span>순익 영향</span>
                        <?php elseif (in_array($pageKey, $salesReportPages, true)): ?>
                            <span>상품</span>
                            <span>분류</span>
                            <span>판매수량</span>
                            <span>매출</span>
                            <span>할인</span>
                            <?php if ($pageKey !== 'menu-report'): ?>
                                <span>부가세</span>
                            <?php endif; ?>
                        <?php elseif ($pageKey === 'hr-settings'): ?>
                            <span>영역</span>
                            <span>설정 항목</span>
                            <span>활용 기준</span>
                            <span>상태</span>
                        <?php elseif ($pageKey === 'excel-imports'): ?>
                            <span>구분</span>
                            <span>파일/기간</span>
                            <span>등록정보</span>
                            <span>상태</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'cost-history'): ?>
                            <?php if ($costHistoryType === 'product'): ?>
                                <span>상품</span>
                                <span>적용일</span>
                                <span>판매/원가</span>
                                <span>메모</span>
                                <span>관리</span>
                            <?php else: ?>
                                <span>직원</span>
                                <span>적용일</span>
                                <span>급여기준</span>
                                <span>메모</span>
                                <span>관리</span>
                            <?php endif; ?>
                        <?php elseif ($pageKey === 'employee-stats'): ?>
                            <span>직원</span>
                            <span>출근</span>
                            <span>업무시간</span>
                            <span>급여</span>
                            <span>이상근무</span>
                        <?php elseif (in_array($pageKey, $hrOperationalPages, true)): ?>
                            <?php if ($pageKey === 'attendance'): ?>
                                <span>직원</span>
                                <span>출퇴근</span>
                                <span>실근무</span>
                                <span>근태상태</span>
                                <span>급여참고</span>
                            <?php elseif ($pageKey === 'schedule'): ?>
                                <span>근무일</span>
                                <span>업체</span>
                                <span>예정시간</span>
                                <span>배치현황</span>
                                <span>총근무</span>
                            <?php else: ?>
                                <span>직원</span>
                                <span>근무실적</span>
                                <span>기본급</span>
                                <span>가산수당</span>
                                <span>지급액</span>
                            <?php endif; ?>
                        <?php elseif ($pageKey === 'signup-requests'): ?>
                            <span>신청자</span>
                            <span>요청등급</span>
                            <span>연락처</span>
                            <span>상태</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'orders'): ?>
                            <span>신청정보</span>
                            <span>품목/수량</span>
                            <span>예상금액</span>
                            <span>상태</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'vendors'): ?>
                            <span>거래처</span>
                            <span>분류/업체</span>
                            <span>연락처</span>
                            <span>매입연동</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'purchases'): ?>
                            <span>매입일</span>
                            <span>매입처</span>
                            <span>분류</span>
                            <span>매입금액</span>
                            <span>관리</span>
                        <?php elseif (in_array($pageKey, ['expense', 'fixed-expense'], true)): ?>
                            <span>계정</span>
                            <span>반영</span>
                            <span>건수</span>
                            <span>합계</span>
                            <span>구분</span>
                        <?php elseif ($pageKey === 'cashbook'): ?>
                            <span>일자</span>
                            <span>구분</span>
                            <span>계정</span>
                            <span>내용</span>
                            <span>금액</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'users'): ?>
                            <span>회원</span>
                            <span>권한/식당</span>
                            <span>휴대전화</span>
                            <span>최근 로그인</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'roles'): ?>
                            <span>등급</span>
                            <span>레벨</span>
                            <span>회원수</span>
                            <span>관리</span>
                        <?php elseif ($pageKey === 'menu-management'): ?>
                            <span>구분</span>
                            <span>메뉴명</span>
                            <span>정렬/권한</span>
                            <span>상태</span>
                            <span>관리</span>
                        <?php else: ?>
                            <span>구분</span>
                            <span>상태</span>
                            <span>메모</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($pageKey === 'restaurants'): ?>
                        <?php foreach ($restaurantListRows as $restaurantRow): ?>
                            <div class="table-row restaurant-row">
                                <span>
                                    <strong><?= h((string) $restaurantRow['name']) ?></strong>
                                    <small><?= h((string) ($restaurantRow['code'] ?: '-')) ?> · <?= h((string) ($restaurantRow['business_no'] ?: '사업자번호 미입력')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($restaurantRow['phone'] ?: '-')) ?></strong>
                                    <small><?= h((string) ($restaurantRow['owner_name'] ?: '대표자 미입력')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($restaurantRow['address'] ?: '-')) ?></strong>
                                    <small><?= h((string) ($restaurantRow['memo'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <em class="status-pill status-<?= h((string) $restaurantRow['status']) ?>">
                                        <?= h($restaurantStatusLabels[$restaurantRow['status']] ?? (string) $restaurantRow['status']) ?>
                                    </em>
                                    <small>근무자 <?= (int) $restaurantRow['user_count'] ?>명 · 정렬 <?= (int) $restaurantRow['sort_order'] ?></small>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=restaurants&edit_restaurant=<?= (int) $restaurantRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <?php if ((int) $restaurantRow['user_count'] === 0): ?>
                                        <form method="post" action="/" onsubmit="return confirm('식당을 삭제할까요?');">
                                            <input type="hidden" name="action" value="restaurant_delete">
                                            <input type="hidden" name="id" value="<?= (int) $restaurantRow['id'] ?>">
                                            <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$restaurantListRows): ?>
                            <div class="table-row">
                                <span>등록된 식당이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽에서 첫 식당을 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'restaurant-settings'): ?>
                        <?php foreach ($restaurantSettingRows as $settingRow): ?>
                            <?php
                            $enabledPayments = [];
                            foreach ($restaurantPaymentLabels as $paymentKey => $paymentLabel) {
                                if ((int) $settingRow[$paymentKey] === 1) {
                                    $enabledPayments[] = $paymentLabel;
                                }
                            }
                            $enabledOptions = [];
                            foreach ($restaurantSettingOptionLabels as $optionKey => $optionLabel) {
                                if ((int) $settingRow[$optionKey] === 1) {
                                    $enabledOptions[] = $optionLabel;
                                }
                            }
                            ?>
                            <div class="table-row restaurant-setting-row">
                                <span>
                                    <strong><?= h((string) $settingRow['restaurant_name']) ?></strong>
                                    <small><?= h((string) ($settingRow['restaurant_code'] ?: '-')) ?> · <?= h($restaurantStatusLabels[$settingRow['restaurant_status']] ?? (string) $settingRow['restaurant_status']) ?></small>
                                </span>
                                <span>
                                    <strong><?= h(substr((string) $settingRow['open_time'], 0, 5)) ?> ~ <?= h(substr((string) $settingRow['close_time'], 0, 5)) ?></strong>
                                    <small>마감 기준 <?= h(substr((string) $settingRow['close_deadline_time'], 0, 5)) ?></small>
                                </span>
                                <span>
                                    <strong><?= h($enabledPayments ? implode(', ', $enabledPayments) : '미설정') ?></strong>
                                    <small>세금 <?= rtrim(rtrim(number_format((float) $settingRow['tax_rate'], 2), '0'), '.') ?>% · 봉사료 <?= rtrim(rtrim(number_format((float) $settingRow['service_rate'], 2), '0'), '.') ?>%</small>
                                </span>
                                <span>
                                    <strong><?= h($enabledOptions ? implode(', ', $enabledOptions) : '옵션 없음') ?></strong>
                                    <small><?= h((string) ($settingRow['memo'] ?: '메모 없음')) ?></small>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=restaurant-settings&restaurant_id=<?= (int) $settingRow['restaurant_id'] ?>"><?= icon('settings') ?><span>설정</span></a>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$restaurantSettingRows): ?>
                            <div class="table-row">
                                <span>등록된 식당이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>식당 등록 후 설정할 수 있습니다.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'menu-management'): ?>
                        <?php foreach ($menuGroupRows as $groupRow): ?>
                            <?php $childMenus = $menuRowsByGroup[(int) $groupRow['id']] ?? []; ?>
                            <div class="table-row menu-config-row menu-group-node" data-menu-tree-group="<?= (int) $groupRow['id'] ?>">
                                <span>
                                    <span class="tree-node tree-root">
                                        <button class="tree-toggle" type="button" aria-expanded="true" aria-label="하위 메뉴 접기/펼치기">
                                            <span class="tree-toggle-mark" aria-hidden="true"></span>
                                        </button>
                                        <?= icon('menu') ?>
                                        <em class="status-pill">그룹</em>
                                    </span>
                                </span>
                                <span>
                                    <strong><?= h((string) $groupRow['label']) ?></strong>
                                    <small><?= h((string) $groupRow['code']) ?> · 하위 <?= (int) $groupRow['menu_count'] ?>개</small>
                                </span>
                                <span>
                                    <strong><?= (int) $groupRow['sort_order'] ?></strong>
                                    <small>레벨 <?= (int) $groupRow['min_role_level'] ?> 이상</small>
                                </span>
                                <span>
                                    <em class="status-pill status-<?= (int) $groupRow['is_active'] === 1 ? 'approved' : 'canceled' ?>">
                                        <?= (int) $groupRow['is_active'] === 1 ? '사용' : '숨김' ?>
                                    </em>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=menu-management&edit_group=<?= (int) $groupRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <?php if ((int) $groupRow['menu_count'] === 0): ?>
                                        <form method="post" action="/" onsubmit="return confirm('메뉴그룹을 삭제할까요?');">
                                            <input type="hidden" name="action" value="menu_group_delete">
                                            <input type="hidden" name="id" value="<?= (int) $groupRow['id'] ?>">
                                            <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php foreach ($childMenus as $menuRow): ?>
                                <div class="table-row menu-config-row menu-child-node" data-menu-tree-child="<?= (int) $groupRow['id'] ?>">
                                    <span>
                                        <span class="tree-node tree-child">
                                            <span class="tree-branch" aria-hidden="true"></span>
                                            <?= icon(menuIcon((string) $menuRow['page_key'])) ?>
                                            <em class="status-pill">메뉴</em>
                                        </span>
                                    </span>
                                    <span>
                                        <strong><?= h($menuRow['menu_label']) ?></strong>
                                        <small><?= h($menuRow['page_key']) ?> · <?= h((string) $menuRow['badge']) ?> · <?= h((string) $menuRow['icon']) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= (int) $menuRow['sort_order'] ?></strong>
                                        <small>레벨 <?= (int) $menuRow['min_role_level'] ?> 이상</small>
                                    </span>
                                    <span>
                                        <em class="status-pill status-<?= (int) $menuRow['is_active'] === 1 ? 'approved' : 'canceled' ?>">
                                            <?= (int) $menuRow['is_active'] === 1 ? '사용' : '숨김' ?>
                                        </em>
                                    </span>
                                    <span class="row-actions">
                                        <a class="row-action" href="/?page=menu-management&edit_menu=<?= (int) $menuRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                        <?php if (!in_array((string) $menuRow['page_key'], ['dashboard', 'menu-management'], true)): ?>
                                            <form method="post" action="/" onsubmit="return confirm('메뉴를 삭제할까요?');">
                                                <input type="hidden" name="action" value="menu_delete">
                                                <input type="hidden" name="id" value="<?= (int) $menuRow['id'] ?>">
                                                <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                            </form>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        <?php if (!$menuGroupRows && !$menuRows): ?>
                            <div class="table-row">
                                <span>등록된 메뉴 구성이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽 폼에서 첫 메뉴그룹을 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'codes'): ?>
                        <?php foreach ($codeGroupRows as $groupRow): ?>
                            <?php $childCodes = $codeRowsByGroup[(int) $groupRow['id']] ?? []; ?>
                            <div class="table-row code-config-row code-group-node" data-menu-tree-group="code-<?= (int) $groupRow['id'] ?>">
                                <span>
                                    <span class="tree-node tree-root">
                                        <button class="tree-toggle" type="button" aria-expanded="true" aria-label="상세코드 열고 닫기">
                                            <span class="tree-toggle-mark" aria-hidden="true"></span>
                                        </button>
                                        <?= icon('code') ?>
                                        <em class="status-pill">그룹</em>
                                    </span>
                                </span>
                                <span>
                                    <strong><?= h((string) $groupRow['group_name']) ?></strong>
                                    <small><?= h((string) $groupRow['group_code']) ?> · 상세 <?= (int) $groupRow['code_count'] ?>개 · <?= h((string) ($groupRow['description'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= (int) $groupRow['sort_order'] ?></strong>
                                    <small>그룹 순서</small>
                                </span>
                                <span>
                                    <em class="status-pill status-<?= (int) $groupRow['is_active'] === 1 ? 'approved' : 'canceled' ?>">
                                        <?= (int) $groupRow['is_active'] === 1 ? '사용' : '숨김' ?>
                                    </em>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=codes&edit_group=<?= (int) $groupRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('공통코드 그룹과 상세코드를 삭제할까요?');">
                                        <input type="hidden" name="action" value="code_group_delete">
                                        <input type="hidden" name="id" value="<?= (int) $groupRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                            <?php foreach ($childCodes as $codeRow): ?>
                                <div class="table-row code-config-row code-child-node" data-menu-tree-child="code-<?= (int) $groupRow['id'] ?>">
                                    <span>
                                        <span class="tree-node tree-child">
                                            <span class="tree-branch" aria-hidden="true"></span>
                                            <?= icon('tag') ?>
                                            <em class="status-pill">코드</em>
                                        </span>
                                    </span>
                                    <span>
                                        <strong><?= h((string) $codeRow['code_name']) ?></strong>
                                        <small><?= h((string) $codeRow['code']) ?><?= (string) ($codeRow['code_value'] ?? '') !== '' ? ' · ' . h((string) $codeRow['code_value']) : '' ?> · <?= h((string) ($codeRow['description'] ?: '-')) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= (int) $codeRow['sort_order'] ?></strong>
                                        <small>표시 순서</small>
                                    </span>
                                    <span>
                                        <em class="status-pill status-<?= (int) $codeRow['is_active'] === 1 ? 'approved' : 'canceled' ?>">
                                            <?= (int) $codeRow['is_active'] === 1 ? '사용' : '숨김' ?>
                                        </em>
                                    </span>
                                    <span class="row-actions">
                                        <a class="row-action" href="/?page=codes&edit_code=<?= (int) $codeRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                        <form method="post" action="/" onsubmit="return confirm('공통코드를 삭제할까요?');">
                                            <input type="hidden" name="action" value="code_delete">
                                            <input type="hidden" name="id" value="<?= (int) $codeRow['id'] ?>">
                                            <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                        </form>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        <?php if (!$codeGroupRows && !$codeRows): ?>
                            <div class="table-row">
                                <span>등록된 공통코드가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽에서 첫 코드그룹을 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif (in_array($pageKey, $salesReportPages, true)): ?>
                        <?php foreach ($salesProductRows as $salesIndex => $salesRow): ?>
                            <?php
                                $saleRate = (float) ($salesRow['sale_rate'] ?? 0);
                                $netSaleRate = (float) ($salesRow['net_sales_rate'] ?? 0);
                                $linkedProductId = (int) ($salesRow['product_id'] ?? 0);
                                $isLinkedProduct = $linkedProductId > 0;
                                $displayProductName = $isLinkedProduct && (string) ($salesRow['linked_product_name'] ?? '') !== ''
                                    ? (string) $salesRow['linked_product_name']
                                    : (string) ($salesRow['product_name'] ?? '-');
                                $displaySubCategory = $isLinkedProduct && (string) ($salesRow['linked_sub_category'] ?? '') !== ''
                                    ? (string) $salesRow['linked_sub_category']
                                    : (string) ($salesRow['sub_category'] ?? '-');
                                $rowGrossSales = (float) ($salesRow['gross_sales'] ?? 0);
                                $rowNetSales = (float) ($salesRow['net_sales'] ?? 0);
                                $rowDiscountAmount = (float) ($salesRow['discount_amount'] ?? 0);
                                $rowDiscountRate = $rowGrossSales > 0 ? ($rowDiscountAmount / $rowGrossSales) : 0;
                            ?>
                            <div class="table-row sales-row"<?= $pageKey === 'menu-sales' ? ' data-menu-sales-row data-original-rank="' . (int) $salesIndex . '" data-amount="' . h((string) $rowNetSales) . '" data-quantity="' . h((string) ($salesRow['sales_quantity'] ?? 0)) . '"' : '' ?>>
                                <span>
                                    <strong><?= h($displayProductName) ?></strong>
                                </span>
                                <span>
                                    <strong><?= h($displaySubCategory ?: '-') ?></strong>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($salesRow['sales_quantity'] ?? 0)) ?>개</strong>
                                    <small><?= rtrim(rtrim(number_format($saleRate * 100, 2), '0'), '.') ?>%</small>
                                </span>
                                <span>
                                    <strong><?= number_format($rowNetSales) ?>원</strong>
                                    <small><?= number_format($rowGrossSales) ?>원 · <?= rtrim(rtrim(number_format($netSaleRate * 100, 2), '0'), '.') ?>%</small>
                                </span>
                                <span>
                                    <strong><?= number_format($rowDiscountAmount) ?>원</strong>
                                    <small><?= rtrim(rtrim(number_format($rowDiscountRate * 100, 2), '0'), '.') ?>%</small>
                                </span>
                                <?php if ($pageKey !== 'menu-report'): ?>
                                    <?php $rowVatAmount = (float) ($salesRow['vat_amount'] ?? 0); ?>
                                    <span>
                                        <strong><?= number_format($rowVatAmount) ?>원</strong>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$salesProductRows): ?>
                            <div class="table-row">
                                <span>등록된 매출 데이터가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽에서 POS 엑셀을 등록하세요.</span>
                                <span>-</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'products'): ?>
                        <?php $currentProductStoreKey = ''; ?>
                        <?php foreach ($productRows as $productRow): ?>
                            <?php
                            $rowStoreKey = (string) $productRow['major_category'] . '|' . (string) $productRow['middle_category'];
                            if ($rowStoreKey !== $currentProductStoreKey):
                                $currentProductStoreKey = $rowStoreKey;
                                $storeOption = $productStoreOptions[$rowStoreKey] ?? null;
                                $storeLabel = $storeOption['label'] ?? (string) $productRow['major_category'];
                                $storeCount = $productStoreRowCounts[$rowStoreKey] ?? 0;
                            ?>
                                <div class="table-row product-store-row">
                                    <span>
                                        <strong><?= h((string) $storeLabel) ?></strong>
                                        <small>업소별 상품 그룹</small>
                                    </span>
                                    <span><?= number_format((int) $storeCount) ?>개</span>
                                    <span>-</span>
                                    <span>-</span>
                                    <span>
                                        <a class="row-action" href="/?page=products&product_store=<?= h($rowStoreKey) ?>"><?= icon('filter') ?><span>이 업소만 보기</span></a>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <div class="table-row product-row">
                                <span>
                                    <strong><?= h((string) $productRow['product_name']) ?></strong>
                                    <small><?= h((string) $productRow['product_code']) ?> / <?= h((string) ($productRow['product_type'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($productRow['sub_category'] ?: '-')) ?></strong>
                                    <small><?= h((string) ($productRow['major_category'] ?: '-')) ?> / <?= h((string) ($productRow['middle_category'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) $productRow['sale_price']) ?>원</strong>
                                    <small><?= h((string) ($productRow['tax_type'] ?: '-')) ?> / <?= h((string) ($productRow['vat_type'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) $productRow['purchase_unit_price']) ?>원</strong>
                                    <small>원가율 <?= rtrim(rtrim(number_format((float) $productRow['cost_rate'], 2), '0'), '.') ?>% / <?= h((string) ($productRow['unit_name'] ?: '-')) ?></small>
                                </span>
                                <span class="row-actions">
                                    <em class="status-pill status-<?= (int) $productRow['is_active'] === 1 ? 'approved' : 'canceled' ?>">
                                        <?= h($productActiveLabels[(string) (int) $productRow['is_active']] ?? '-') ?>
                                    </em>
                                    <a class="row-action" href="/?page=products&product_store=<?= h($selectedProductStore) ?>&edit_product=<?= (int) $productRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('상품을 삭제할까요?');">
                                        <input type="hidden" name="action" value="product_delete">
                                        <input type="hidden" name="id" value="<?= (int) $productRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$productRows): ?>
                            <div class="table-row">
                                <span>등록된 상품이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽에서 첫 상품을 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'employees'): ?>
                        <?php $lastEmployeeStore = null; ?>
                        <?php foreach ($employeeRows as $employeeRow): ?>
                            <?php
                                $employeeStoreName = (string) ($employeeRow['restaurant_name'] ?: '-');
                                if ($lastEmployeeStore !== $employeeStoreName):
                                    $lastEmployeeStore = $employeeStoreName;
                                    $storeTone = (hexdec(substr(md5($employeeStoreName), 0, 2)) % 4) + 1;
                            ?>
                                <div class="table-row employee-store-row employee-store-tone-<?= (int) $storeTone ?>">
                                    <span>
                                        <strong><?= h($employeeStoreName) ?></strong>
                                        <small><?= number_format((int) ($employeeStoreOptions[$employeeStoreName]['count'] ?? 0)) ?>명</small>
                                    </span>
                                    <span>-</span>
                                    <span>-</span>
                                    <span>직원 배치 그룹</span>
                                    <span>-</span>
                                </div>
                            <?php endif; ?>
                            <?php
                                $employeeName = (string) $employeeRow['name'];
                                $employeeInitial = mb_substr($employeeName, 0, 1, 'UTF-8') ?: '?';
                                $employeeTone = (hexdec(substr(md5($employeeStoreName), 0, 2)) % 4) + 1;
                            ?>
                            <div class="table-row employee-row">
                                <span class="employee-identity-cell">
                                    <span class="employee-avatar employee-avatar-tone-<?= (int) $employeeTone ?>"><?= h($employeeInitial) ?></span>
                                    <span class="employee-identity-text">
                                        <strong><?= h($employeeName) ?></strong>
                                        <small><?= h((string) $employeeRow['employee_code']) ?> / <?= h($employeeTypeLabels[$employeeRow['employment_type']] ?? (string) $employeeRow['employment_type']) ?></small>
                                    </span>
                                </span>
                                <span>
                                    <strong><?= h((string) ($employeeRow['restaurant_name'] ?: '-')) ?></strong>
                                    <small><?= h((string) ($employeeRow['department'] ?: '-')) ?> / <?= h((string) ($employeeRow['position_name'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($employeeRow['phone'] ?: '-')) ?></strong>
                                    <small><?= h((string) ($employeeRow['linked_username'] ? '계정 ' . $employeeRow['linked_username'] : ($employeeRow['email'] ?: '계정 미연계'))) ?></small>
                                </span>
                                <span>
                                    <?php if ((string) $employeeRow['salary_type'] === 'monthly'): ?>
                                        <strong><?= number_format((float) $employeeRow['monthly_salary']) ?>원</strong>
                                    <?php elseif ((string) $employeeRow['salary_type'] === 'weekly'): ?>
                                        <strong><?= number_format((float) $employeeRow['weekly_salary']) ?>원/주</strong>
                                    <?php elseif ((string) $employeeRow['salary_type'] === 'daily'): ?>
                                        <strong><?= number_format((float) $employeeRow['daily_salary']) ?>원/일</strong>
                                    <?php else: ?>
                                        <strong><?= number_format((float) $employeeRow['hourly_wage']) ?>원/시</strong>
                                    <?php endif; ?>
                                    <small>
                                        <?php if ((float) ($employeeRow['allowance_amount'] ?? 0) > 0): ?>
                                            <?= h((string) ($employeeRow['allowance_name'] ?: '수당')) ?> <?= number_format((float) $employeeRow['allowance_amount']) ?>원
                                        <?php else: ?>
                                            <?= h((string) ($employeeRow['bank_name'] ?: '계좌 미입력')) ?><?= (string) ($employeeRow['bank_account_no'] ?? '') !== '' ? ' / ' . h((string) $employeeRow['bank_account_no']) : '' ?>
                                        <?php endif; ?>
                                    </small>
                                </span>
                                <span class="row-actions">
                                    <em class="status-pill status-<?= h((string) $employeeRow['status']) ?>">
                                        <?= h($employeeStatusLabels[$employeeRow['status']] ?? (string) $employeeRow['status']) ?>
                                    </em>
                                    <a class="row-action" href="/?page=employees&employee_store=<?= h($selectedEmployeeStore) ?>&edit_employee=<?= (int) $employeeRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('직원을 삭제할까요?');">
                                        <input type="hidden" name="action" value="employee_delete">
                                        <input type="hidden" name="id" value="<?= (int) $employeeRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$employeeRows): ?>
                            <div class="table-row">
                                <span>등록된 직원이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽에서 첫 직원을 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'hr-settings'): ?>
                        <?php foreach ($hrSettingRowsByGroup as $groupKey => $groupSettings): ?>
                            <div class="table-row hr-setting-group-row">
                                <span>
                                    <strong><?= h($hrSettingGroupLabels[$groupKey] ?? (string) $groupKey) ?></strong>
                                    <small><?= number_format(count($groupSettings)) ?>개 항목</small>
                                </span>
                                <span>-</span>
                                <span>해당 영역에서 사용할 기능 기준</span>
                                <span>-</span>
                            </div>
                            <?php foreach ($groupSettings as $settingRow): ?>
                                <div class="table-row hr-setting-row">
                                    <span>
                                        <strong><?= h($hrSettingGroupLabels[$groupKey] ?? (string) $groupKey) ?></strong>
                                        <small><?= h((string) $settingRow['setting_key']) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= h((string) $settingRow['label']) ?></strong>
                                        <small><?= h((string) $settingRow['description']) ?></small>
                                    </span>
                                    <span>
                                        <?php if ((string) $groupKey === 'payroll_allowance'): ?>
                                            <strong>급여 계산 확장</strong>
                                            <small>현재 기본급 운영 시 꺼두고, 적용 시 켭니다.</small>
                                        <?php elseif ((string) $groupKey === 'attendance'): ?>
                                            <strong>근태 집계 기준</strong>
                                            <small>근무시간과 급여 산정의 원천값입니다.</small>
                                        <?php elseif ((string) $groupKey === 'schedule'): ?>
                                            <strong>근무표 연동</strong>
                                            <small>예정 근무와 실제 근태 비교에 사용합니다.</small>
                                        <?php else: ?>
                                            <strong>직원 기본정보</strong>
                                            <small>직원관리 입력 항목과 계정 연결에 사용합니다.</small>
                                        <?php endif; ?>
                                    </span>
                                    <span>
                                        <em class="status-pill status-<?= (int) $settingRow['is_enabled'] === 1 ? 'approved' : 'canceled' ?>">
                                            <?= (int) $settingRow['is_enabled'] === 1 ? '사용' : '미사용' ?>
                                        </em>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        <?php if (!$hrSettingRows): ?>
                            <div class="table-row">
                                <span>등록된 설정이 없습니다.</span>
                                <span>-</span>
                                <span>오른쪽에서 설정을 저장하면 기본 항목이 준비됩니다.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'excel-imports'): ?>
                        <?php foreach ($excelEmployeeImportRows as $importRow): ?>
                            <div class="table-row excel-import-row">
                                <span>
                                    <em class="status-pill status-approved"><?= h($excelImportTypeLabels['employee'] ?? '직원관련 엑셀') ?></em>
                                </span>
                                <span>
                                    <strong><?= h((string) $importRow['original_filename']) ?></strong>
                                    <small><?= h((string) ($importRow['period_start'] ?: '-')) ?> ~ <?= h((string) ($importRow['period_end'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($importRow['restaurant_name'] ?: '-')) ?></strong>
                                    <small><?= number_format((int) $importRow['row_count']) ?>건 / <?= h((string) $importRow['imported_at']) ?></small>
                                </span>
                                <span>
                                    <em class="status-pill status-approved">반영완료</em>
                                    <small>근태/근무표/급여</small>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=attendance&import_id=<?= (int) $importRow['id'] ?>"><?= icon('clock') ?><span>보기</span></a>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php foreach ($excelFileImportRows as $importRow): ?>
                            <?php
                                $importType = (string) ($importRow['import_type'] ?? '');
                                $fileSizeKb = max(1, (int) ceil(((int) ($importRow['file_size'] ?? 0)) / 1024));
                            ?>
                            <div class="table-row excel-import-row">
                                <span>
                                    <em class="status-pill status-pending"><?= h($excelImportTypeLabels[$importType] ?? $importType) ?></em>
                                </span>
                                <span>
                                    <strong><?= h((string) $importRow['original_filename']) ?></strong>
                                    <small><?= number_format($fileSizeKb) ?>KB</small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($importRow['memo'] ?: '-')) ?></strong>
                                    <small><?= h((string) $importRow['imported_at']) ?></small>
                                </span>
                                <span>
                                    <em class="status-pill status-approved">보관완료</em>
                                    <small>원본 파일 저장</small>
                                </span>
                                <span>-</span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$excelEmployeeImportRows && !$excelFileImportRows): ?>
                            <div class="table-row">
                                <span>등록된 엑셀 파일이 없습니다.</span>
                                <span>-</span>
                                <span>오른쪽 등록 영역에서 업무별 엑셀을 업로드하세요.</span>
                                <span>-</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'cost-history'): ?>
                        <?php if ($costHistoryType === 'product'): ?>
                            <?php foreach ($productCostHistoryRows as $historyRow): ?>
                                <div class="table-row cost-history-row">
                                    <span>
                                        <strong><?= h((string) $historyRow['product_name']) ?></strong>
                                        <small><?= h((string) $historyRow['product_code']) ?> / <?= h((string) ($historyRow['major_category'] ?: '-')) ?><?= (string) ($historyRow['middle_category'] ?? '') !== '' ? ' / ' . h((string) $historyRow['middle_category']) : '' ?></small>
                                    </span>
                                    <span>
                                        <strong><?= h((string) $historyRow['effective_date']) ?></strong>
                                        <small>수정 <?= h((string) ($historyRow['updated_at'] ?? $historyRow['created_at'] ?? '-')) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= number_format((float) $historyRow['sale_price']) ?>원 / <?= number_format((float) $historyRow['purchase_unit_price']) ?>원</strong>
                                        <small>원가율 <?= rtrim(rtrim(number_format((float) $historyRow['cost_rate'], 2), '0'), '.') ?>%</small>
                                    </span>
                                    <span>
                                        <strong><?= h((string) ($historyRow['memo'] ?: '-')) ?></strong>
                                        <small>ID <?= (int) $historyRow['id'] ?></small>
                                    </span>
                                    <span class="row-actions">
                                        <a class="row-action" href="/?page=cost-history&cost_history_type=product&edit_product_history=<?= (int) $historyRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                        <form method="post" action="/" onsubmit="return confirm('상품 원가 이력을 삭제할까요?');">
                                            <input type="hidden" name="action" value="product_cost_history_delete">
                                            <input type="hidden" name="id" value="<?= (int) $historyRow['id'] ?>">
                                            <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                        </form>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                            <?php if (!$productCostHistoryRows): ?>
                                <div class="table-row">
                                    <span>등록된 상품 원가 이력이 없습니다.</span>
                                    <span>-</span>
                                    <span>-</span>
                                    <span>상품관리에서 원가 기준을 저장하면 이력이 생성됩니다.</span>
                                    <span>-</span>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php foreach ($employeePayHistoryRows as $historyRow): ?>
                                <div class="table-row cost-history-row employee-pay-history-row">
                                    <span>
                                        <strong><?= h((string) $historyRow['employee_name']) ?></strong>
                                        <small><?= h((string) $historyRow['employee_code']) ?> / <?= h((string) ($historyRow['restaurant_name'] ?: '-')) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= h((string) $historyRow['effective_date']) ?></strong>
                                        <small>수정 <?= h((string) ($historyRow['updated_at'] ?? $historyRow['created_at'] ?? '-')) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= h($employeeSalaryTypeLabels[$historyRow['salary_type']] ?? (string) $historyRow['salary_type']) ?></strong>
                                        <small>시 <?= number_format((float) $historyRow['hourly_wage']) ?> / 주 <?= number_format((float) $historyRow['weekly_salary']) ?> / 일 <?= number_format((float) $historyRow['daily_salary']) ?> / 월 <?= number_format((float) $historyRow['monthly_salary']) ?><?= (float) ($historyRow['allowance_amount'] ?? 0) > 0 ? ' / 수당 ' . h((string) ($historyRow['allowance_name'] ?: '추가수당')) . ' ' . number_format((float) $historyRow['allowance_amount']) : '' ?></small>
                                    </span>
                                    <span>
                                        <strong><?= h((string) ($historyRow['memo'] ?: '-')) ?></strong>
                                        <small>ID <?= (int) $historyRow['id'] ?></small>
                                    </span>
                                    <span class="row-actions">
                                        <a class="row-action" href="/?page=cost-history&cost_history_type=employee&edit_employee_history=<?= (int) $historyRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                        <form method="post" action="/" onsubmit="return confirm('직원 급여 이력을 삭제할까요?');">
                                            <input type="hidden" name="action" value="employee_pay_history_delete">
                                            <input type="hidden" name="id" value="<?= (int) $historyRow['id'] ?>">
                                            <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                        </form>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                            <?php if (!$employeePayHistoryRows): ?>
                                <div class="table-row">
                                    <span>등록된 직원 급여 이력이 없습니다.</span>
                                    <span>-</span>
                                    <span>-</span>
                                    <span>직원관리에서 급여 기준을 저장하면 이력이 생성됩니다.</span>
                                    <span>-</span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'employee-stats'): ?>
                        <?php
                            $employeeStatsSortLabels = [
                                'pay' => '급여',
                                'minutes' => '시간',
                                'days' => '근무일',
                            ];
                            $employeeStatsSortKey = (string) ($_GET['employee_stats_sort'] ?? 'pay');
                            if (!isset($employeeStatsSortLabels[$employeeStatsSortKey])) {
                                $employeeStatsSortKey = 'pay';
                            }
                            $employeeStatsSortDir = (string) ($_GET['employee_stats_dir'] ?? 'desc');
                            $employeeStatsSortDir = $employeeStatsSortDir === 'asc' ? 'asc' : 'desc';
                            $employeeStatsSortValueMap = [
                                'pay' => static fn(array $row): float => (float) ($row['total_pay'] ?? 0),
                                'minutes' => static fn(array $row): int => (int) ($row['total_minutes'] ?? 0),
                                'days' => static fn(array $row): int => (int) ($row['work_days'] ?? 0),
                            ];
                            $employeeStatsDetailRows = $employeeStatsRows;
                            usort($employeeStatsDetailRows, static function (array $a, array $b) use ($employeeStatsSortValueMap, $employeeStatsSortKey, $employeeStatsSortDir): int {
                                $valueA = $employeeStatsSortValueMap[$employeeStatsSortKey]($a);
                                $valueB = $employeeStatsSortValueMap[$employeeStatsSortKey]($b);
                                $compare = $valueA <=> $valueB;
                                if ($compare === 0) {
                                    $compare = strcmp((string) ($a['employee_name'] ?? ''), (string) ($b['employee_name'] ?? ''));
                                }

                                return $employeeStatsSortDir === 'desc' ? -$compare : $compare;
                            });
                            $makeEmployeeStatsSortLink = static function (string $sortKey) use ($employeeStatsSortKey, $employeeStatsSortDir, $hrFilterMode, $hrFilterStartDate, $hrFilterEndDate, $hrFilterRestaurant): string {
                                $nextDir = $employeeStatsSortKey === $sortKey && $employeeStatsSortDir === 'desc' ? 'asc' : 'desc';
                                return '/?' . http_build_query([
                                    'page' => 'employee-stats',
                                    'hr_period' => $hrFilterMode,
                                    'start_date' => $hrFilterStartDate,
                                    'end_date' => $hrFilterEndDate,
                                    'hr_restaurant' => $hrFilterRestaurant,
                                    'employee_stats_sort' => $sortKey,
                                    'employee_stats_dir' => $nextDir,
                                ]);
                            };
                        ?>
                        <div class="employee-stats-topbar">
                            <div class="attendance-weeknav employee-stats-weeknav">
                                <a class="attendance-week-btn" href="<?= h($hrPrevLink) ?>" aria-label="이전 기간">&lt;</a>
                                <div>
                                    <strong><?= h($hrRangeTitle) ?></strong>
                                    <small><?= h($hrRangeSub) ?></small>
                                </div>
                                <a class="attendance-week-btn" href="<?= h($hrNextLink) ?>" aria-label="다음 기간">&gt;</a>
                            </div>
                            <form class="attendance-tools employee-stats-tools" method="get" action="/">
                                <input type="hidden" name="page" value="employee-stats">
                                <input type="hidden" name="hr_period" value="<?= h($hrFilterMode) ?>">
                                <select class="attendance-store-select" name="hr_restaurant" aria-label="업체 선택" onchange="this.form.submit()">
                                    <option value="all" <?= $hrFilterRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                    <?php foreach ($hrRestaurantOptions as $restaurantOption): ?>
                                        <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                        <option value="<?= h($restaurantName) ?>" <?= $hrFilterRestaurant === $restaurantName ? 'selected' : '' ?>><?= h($restaurantName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="attendance-segment" aria-label="기간 빠른 선택">
                                    <a class="<?= $hrFilterMode === 'week' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['week'] ?? '#') ?>">주간</a>
                                    <a class="<?= $hrFilterMode === 'day' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['day'] ?? '#') ?>">일간</a>
                                    <a class="<?= $hrFilterMode === 'month' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['month'] ?? '#') ?>">월간</a>
                                </div>
                                <label><span>시작일</span><input type="date" name="start_date" value="<?= h($hrFilterStartDate) ?>"></label>
                                <label><span>종료일</span><input type="date" name="end_date" value="<?= h($hrFilterEndDate) ?>"></label>
                                <button type="submit"><?= icon('filter') ?><span>조회</span></button>
                            </form>
                        </div>
                        <?php
                            $employeeReportRows = $employeeStatsDetailRows;
                            $employeeReportTotalPay = (float) ($hrSummary['total_pay'] ?? 0);
                            $employeeReportTotalMinutes = (int) ($hrSummary['total_minutes'] ?? 0);
                            $employeeReportTotalRecords = (int) ($hrSummary['record_count'] ?? 0);
                            $employeeReportTotalDays = array_reduce($employeeReportRows, static fn (int $carry, array $row): int => $carry + (int) ($row['work_days'] ?? 0), 0);
                            $employeeReportTopPayRow = $employeeReportRows[0] ?? [];
                            $employeeReportTopPay = (float) ($employeeReportTopPayRow['total_pay'] ?? 0);
                            $employeeReportTopName = (string) (($employeeReportTopPayRow['employee_name'] ?? '') ?: '-');
                            $employeeReportTopShare = $employeeReportTotalPay > 0 ? ($employeeReportTopPay / $employeeReportTotalPay * 100) : 0.0;
                            $employeeReportBestRecordRow = $employeeReportRows ? array_reduce($employeeReportRows, static function (?array $carry, array $row): array {
                                $rowRecords = max(1, (int) ($row['record_count'] ?? 0));
                                $rowValue = (float) ($row['total_pay'] ?? 0) / $rowRecords;
                                if ($carry === null) {
                                    return $row + ['_efficiency' => $rowValue];
                                }
                                return $rowValue > (float) ($carry['_efficiency'] ?? 0) ? $row + ['_efficiency' => $rowValue] : $carry;
                            }) : null;
                            $employeeReportBestDayRow = $employeeReportRows ? array_reduce($employeeReportRows, static function (?array $carry, array $row): array {
                                $rowDays = max(1, (int) ($row['work_days'] ?? 0));
                                $rowValue = (float) ($row['total_pay'] ?? 0) / $rowDays;
                                if ($carry === null) {
                                    return $row + ['_day_value' => $rowValue];
                                }
                                return $rowValue > (float) ($carry['_day_value'] ?? 0) ? $row + ['_day_value' => $rowValue] : $carry;
                            }) : null;
                            $employeeReportColors = ['#315f3d', '#c59b47', '#4d8a68', '#7a9e5f', '#6d7f96', '#9d7a48'];
                            $employeeReportDonutRows = [];
                            foreach ($employeeReportRows as $employeeColorIndex => $employeeDonutRow) {
                                $employeePay = (float) ($employeeDonutRow['total_pay'] ?? 0);
                                if ($employeeReportTotalPay <= 0 || $employeePay <= 0) {
                                    continue;
                                }
                                $employeeRate = $employeePay / $employeeReportTotalPay * 100;
                                $employeeColor = $employeeReportColors[$employeeColorIndex % count($employeeReportColors)];
                                $employeeReportDonutRows[] = [
                                    'label' => (string) (($employeeDonutRow['employee_name'] ?? '') ?: '-'),
                                    'value' => $employeePay,
                                    'color' => $employeeColor,
                                    'tooltip' => (string) (($employeeDonutRow['employee_name'] ?? '') ?: '-') . ' / ' . number_format($employeePay) . '원 / ' . rtrim(rtrim(number_format($employeeRate, 1), '0'), '.') . '%',
                                ];
                            }
                            $employeeReportDonutConfig = ['rows' => $employeeReportDonutRows, 'pieHole' => 0.62, 'height' => 210, 'legend' => ['position' => 'none'], 'pieSliceText' => 'none'];
                        ?>
                        <section class="ops-report-brief employee-report-brief" aria-label="직원통계 요약">
                            <div class="ops-report-brief-head">
                                <div>
                                    <h2>직원 통계 <em>| <?= h($hrFilterRestaurant === 'all' ? '전체 업체' : $hrFilterRestaurant) ?></em></h2>
                                    <p>보고 기간 <?= h($hrFilterStartDate) ?> ~ <?= h($hrFilterEndDate) ?> · 직원 <?= number_format((int) ($hrSummary['employee_count'] ?? 0)) ?>명</p>
                                </div>
                                <span>작성일 <?= h(date('Y.m.d')) ?></span>
                            </div>
                            <div class="ops-report-kpis">
                                <article>
                                    <span>급여 합계</span>
                                    <strong><?= number_format($employeeReportTotalPay) ?>원</strong>
                                    <small><?= number_format($employeeReportTotalRecords) ?>건 · <?= h(hrFormatMinutes($employeeReportTotalMinutes)) ?></small>
                                </article>
                                <article>
                                    <span>최고 급여</span>
                                    <strong><?= h($employeeReportTopName) ?></strong>
                                    <small><?= number_format($employeeReportTopPay) ?>원 · 비중 <?= rtrim(rtrim(number_format($employeeReportTopShare, 1), '0'), '.') ?>%</small>
                                </article>
                                <article>
                                    <span>건당 평균 최고</span>
                                    <strong><?= h((string) (($employeeReportBestRecordRow['employee_name'] ?? '') ?: '-')) ?></strong>
                                    <small>건당 <?= number_format((float) ($employeeReportBestRecordRow['_efficiency'] ?? 0)) ?>원</small>
                                </article>
                            </div>
                        </section>

                        <div class="employee-stats-mobile-tabs" data-employee-stats-mobile-tabs role="tablist" aria-label="직원통계 카드 보기">
                            <button type="button" class="active" data-employee-stats-tab-button="ranking" role="tab" aria-selected="true">직원순위</button>
                            <button type="button" data-employee-stats-tab-button="share" role="tab" aria-selected="false">급여비중</button>
                            <button type="button" data-employee-stats-tab-button="efficiency" role="tab" aria-selected="false">효율지표</button>
                            <button type="button" data-employee-stats-tab-button="insight" role="tab" aria-selected="false">분석</button>
                            <button type="button" data-employee-stats-tab-button="detail" role="tab" aria-selected="false">상세정보</button>
                        </div>
                        <div class="ops-report-board employee-report-board">
                            <section class="ops-report-card ops-report-wide">
                                <div class="sales-stats-head">
                                    <h3>직원별 실적 랭킹</h3>
                                    <span>급여 · 근무일 · 기록</span>
                                </div>
                                <div class="ops-rank-list">
                                    <?php foreach (array_slice($employeeReportRows, 0, 12) as $rankIndex => $employeeRankRow): ?>
                                        <?php
                                        $employeeRankPay = (float) ($employeeRankRow['total_pay'] ?? 0);
                                        $employeeRankPercent = min(100, $employeeRankPay / max(1.0, (float) $employeeStatsMax['total_pay']) * 100);
                                        ?>
                                        <div class="ops-rank-row" style="--bar: <?= h(number_format($employeeRankPercent, 2, '.', '')) ?>%;">
                                            <span class="ops-rank-name">
                                                <em><?= number_format($rankIndex + 1) ?></em>
                                                <strong><?= h((string) (($employeeRankRow['employee_name'] ?? '') ?: '-')) ?></strong>
                                                <small><?= h((string) (($employeeRankRow['restaurant_name'] ?? '') ?: '-')) ?></small>
                                            </span>
                                            <i aria-hidden="true"><span></span></i>
                                            <span class="ops-rank-value">
                                                <strong><?= number_format($employeeRankPay) ?>원</strong>
                                                <small><?= number_format((int) ($employeeRankRow['record_count'] ?? 0)) ?>건 · <?= number_format((int) ($employeeRankRow['work_days'] ?? 0)) ?>일</small>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>

                            <section class="ops-report-card">
                                <div class="sales-stats-head">
                                    <h3>직원별 급여 비중</h3>
                                    <span>선택 기간</span>
                                </div>
                                <div class="google-donut-layout">
                                    <div class="google-donut-shell" aria-label="직원별 급여 비중 상세">
                                        <div id="employeeReportPayDonut" class="google-donut-chart" data-google-donut-chart></div>
                                        <span class="google-donut-center"><strong><?= number_format($employeeReportTotalPay / 10000, 0) ?></strong><small>만원</small></span>
                                        <div class="google-donut-fallback">Google Charts를 불러오는 중입니다.</div>
                                        <script type="application/json" data-google-donut-data="employeeReportPayDonut"><?= json_encode($employeeReportDonutConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
                                    </div>
                                    <div class="ops-legend-list">
                                        <?php foreach (array_slice($employeeReportRows, 0, 8) as $employeeLegendIndex => $employeeLegendRow): ?>
                                            <?php
                                            $employeeLegendPay = (float) ($employeeLegendRow['total_pay'] ?? 0);
                                            $employeeLegendRate = $employeeReportTotalPay > 0 ? ($employeeLegendPay / $employeeReportTotalPay * 100) : 0.0;
                                            $employeeLegendColor = $employeeReportColors[$employeeLegendIndex % count($employeeReportColors)];
                                            ?>
                                            <div>
                                                <span><i style="background: <?= h($employeeLegendColor) ?>"></i><?= h((string) (($employeeLegendRow['employee_name'] ?? '') ?: '-')) ?></span>
                                                <strong><?= number_format($employeeLegendPay) ?>원</strong>
                                                <em><?= rtrim(rtrim(number_format($employeeLegendRate, 1), '0'), '.') ?>%</em>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </section>

                            <section class="ops-report-card">
                                <div class="sales-stats-head">
                                    <h3>효율 지표 비교</h3>
                                    <span>건당 · 근무일당 평균</span>
                                </div>
                                <div class="ops-efficiency-list">
                                    <?php foreach (array_slice($employeeReportRows, 0, 8) as $employeeEfficiencyRow): ?>
                                        <?php
                                        $employeePay = (float) ($employeeEfficiencyRow['total_pay'] ?? 0);
                                        $employeeRecordAvg = $employeePay / max(1, (int) ($employeeEfficiencyRow['record_count'] ?? 0));
                                        $employeeDayAvg = $employeePay / max(1, (int) ($employeeEfficiencyRow['work_days'] ?? 0));
                                        $employeeEfficiencyPercent = min(100, $employeeRecordAvg / max(1.0, (float) ($employeeReportBestRecordRow['_efficiency'] ?? 1)) * 100);
                                        ?>
                                        <div class="ops-efficiency-row" style="--bar: <?= h(number_format($employeeEfficiencyPercent, 2, '.', '')) ?>%;">
                                            <span><strong><?= h((string) (($employeeEfficiencyRow['employee_name'] ?? '') ?: '-')) ?></strong><small>일당 <?= number_format($employeeDayAvg) ?>원</small></span>
                                            <i aria-hidden="true"><span></span></i>
                                            <em>건당 <?= number_format($employeeRecordAvg) ?>원</em>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>

                            <section class="ops-report-card ops-report-wide">
                                <div class="sales-stats-head">
                                    <h3>통합 분석</h3>
                                    <span>자동 요약</span>
                                </div>
                                <div class="ops-insight-list">
                                    <div><strong>급여 집중</strong><span><?= h($employeeReportTopName) ?>이(가) <?= number_format($employeeReportTopPay) ?>원으로 가장 높고 전체의 <?= rtrim(rtrim(number_format($employeeReportTopShare, 1), '0'), '.') ?>%를 차지합니다.</span></div>
                                    <div><strong>건당 평균</strong><span><?= h((string) (($employeeReportBestRecordRow['employee_name'] ?? '') ?: '-')) ?>의 건당 평균이 <?= number_format((float) ($employeeReportBestRecordRow['_efficiency'] ?? 0)) ?>원으로 가장 높습니다.</span></div>
                                    <div><strong>근무일 효율</strong><span><?= h((string) (($employeeReportBestDayRow['employee_name'] ?? '') ?: '-')) ?>의 근무일당 평균은 <?= number_format((float) ($employeeReportBestDayRow['_day_value'] ?? 0)) ?>원입니다.</span></div>
                                    <div><strong>확인 포인트</strong><span>급여 비중과 근무일/기록 건수를 함께 보고 특정 직원에게 업무가 과도하게 집중되는지 확인하세요.</span></div>
                                </div>
                            </section>
                        </div>

                        <div class="employee-stats-detail-head">
                            <span class="employee-stats-detail-title">
                                <strong>상세정보</strong>
                                <small><?= h($hrRangeTitle) ?> · <?= h($hrFilterRestaurant === 'all' ? '전체 업체' : $hrFilterRestaurant) ?></small>
                            </span>
                            <nav class="employee-stats-sort-actions" aria-label="상세정보 정렬">
                                <?php foreach ($employeeStatsSortLabels as $sortKey => $sortLabel): ?>
                                    <?php $isActiveSort = $employeeStatsSortKey === $sortKey; ?>
                                    <a class="<?= $isActiveSort ? 'active' : '' ?>" href="<?= h($makeEmployeeStatsSortLink((string) $sortKey)) ?>">
                                        <span><?= h((string) $sortLabel) ?></span>
                                        <b><?= $isActiveSort ? ($employeeStatsSortDir === 'desc' ? '↓' : '↑') : '↕' ?></b>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                        <?php foreach ($employeeStatsDetailRows as $statsRow): ?>
                            <?php
                                $workDays = (int) ($statsRow['work_days'] ?? 0);
                                $recordCount = (int) ($statsRow['record_count'] ?? 0);
                                $totalMinutes = (int) ($statsRow['total_minutes'] ?? 0);
                                $totalPay = (float) ($statsRow['total_pay'] ?? 0);
                                $lateCount = (int) ($statsRow['late_count'] ?? 0);
                                $overtimeMinutes = (int) ($statsRow['overtime_minutes'] ?? 0);
                                $nightMinutes = (int) ($statsRow['night_minutes'] ?? 0);
                                $avatarTone = (hexdec(substr(md5((string) ($statsRow['restaurant_name'] ?? '')), 0, 2)) % 6) + 1;
                                $employeeName = (string) ($statsRow['employee_name'] ?: '-');
                            ?>
                            <div class="table-row employee-stats-row">
                                <span class="employee-identity-cell">
                                    <span class="attendance-avatar tone-<?= (int) $avatarTone ?>"><?= h(mb_substr($employeeName, 0, 1)) ?></span>
                                    <span>
                                        <strong><?= h($employeeName) ?></strong>
                                        <small><?= h((string) ($statsRow['employee_code'] ?: '-')) ?> · <?= h((string) ($statsRow['restaurant_name'] ?: '-')) ?></small>
                                    </span>
                                </span>
                                <span>
                                    <strong><?= number_format($workDays) ?>일</strong>
                                    <small>기록 <?= number_format($recordCount) ?>건</small>
                                </span>
                                <span>
                                    <strong><?= h(hrFormatMinutes($totalMinutes)) ?></strong>
                                    <small><?= h((string) ($statsRow['first_work_date'] ?: '-')) ?> ~ <?= h((string) ($statsRow['last_work_date'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format($totalPay) ?>원</strong>
                                    <small>기본 <?= number_format((float) ($statsRow['base_pay'] ?? 0)) ?> / 수당 <?= number_format((float) ($statsRow['allowance_pay'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format($lateCount) ?>건</strong>
                                    <small>초과 <?= h(hrFormatMinutes($overtimeMinutes)) ?> · 야간 <?= h(hrFormatMinutes($nightMinutes)) ?></small>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$employeeStatsDetailRows): ?>
                            <div class="table-row">
                                <span>조회된 직원 통계가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>엑셀업로드에서 직원 엑셀을 먼저 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif (in_array($pageKey, $hrOperationalPages, true)): ?>
                        <?php if ($pageKey === 'attendance'): ?>
                            <div class="attendance-board">
                                <div class="attendance-weekbar">
                                    <div class="attendance-weeknav">
                                        <a class="attendance-week-btn" href="<?= h($attendancePrevLink) ?>" aria-label="이전 기간">&lt;</a>
                                        <div>
                                            <strong><?= h($attendanceRangeTitle) ?></strong>
                                            <small><?= h($attendanceRangeSub) ?></small>
                                        </div>
                                        <a class="attendance-week-btn" href="<?= h($attendanceNextLink) ?>" aria-label="다음 기간">&gt;</a>
                                    </div>
                                    <form class="attendance-tools" method="get" action="/">
                                        <input type="hidden" name="page" value="attendance">
                                        <input type="hidden" name="hr_period" value="custom">
                                        <select class="attendance-store-select" name="hr_restaurant" aria-label="업체 선택">
                                            <option value="all" <?= $hrFilterRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                            <?php foreach ($hrRestaurantOptions as $restaurantOption): ?>
                                                <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                                <option value="<?= h($restaurantName) ?>" <?= $hrFilterRestaurant === $restaurantName ? 'selected' : '' ?>><?= h($restaurantName) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="attendance-segment" aria-label="기간 빠른 선택">
                                            <a class="<?= $hrFilterMode === 'week' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['week'] ?? '#') ?>">주간</a>
                                            <a class="<?= $hrFilterMode === 'day' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['day'] ?? '#') ?>">일간</a>
                                            <a class="<?= $hrFilterMode === 'month' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['month'] ?? '#') ?>">월간</a>
                                        </div>
                                        <label><span>시작일</span><input type="date" name="start_date" value="<?= h($hrFilterStartDate) ?>"></label>
                                        <label><span>종료일</span><input type="date" name="end_date" value="<?= h($hrFilterEndDate) ?>"></label>
                                        <button type="submit"><?= icon('filter') ?><span>조회</span></button>
                                    </form>
                                </div>

                                <div class="attendance-grid-wrap">
                                    <section class="attendance-grid-panel">
                                        <div class="attendance-grid-scroll">
                                            <table class="attendance-grid">
                                                <thead>
                                                    <tr>
                                                        <th class="employee-col">직원</th>
                                                        <?php foreach ($attendanceGridDays as $day): ?>
                                                            <th class="<?= $day['is_sunday'] ? 'sun' : ($day['is_saturday'] ? 'sat' : '') ?> <?= $day['is_today'] ? 'today' : '' ?>">
                                                                <span><?= h((string) $day['name']) ?></span>
                                                                <small><?= h((string) $day['label']) ?></small>
                                                            </th>
                                                        <?php endforeach; ?>
                                                        <th class="total-col">합계</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($attendanceEmployeeRows as $employeeRow): ?>
                                                        <?php $avatarTone = (hexdec(substr(md5((string) $employeeRow['restaurant_name']), 0, 2)) % 6) + 1; ?>
                                                        <tr>
                                                            <td class="employee-cell">
                                                                <div class="attendance-employee">
                                                                    <span class="attendance-avatar tone-<?= (int) $avatarTone ?>"><?= h((string) $employeeRow['initial']) ?></span>
                                                                    <span>
                                                                        <strong><?= h((string) $employeeRow['employee_name']) ?></strong>
                                                                        <small><?= h((string) $employeeRow['restaurant_name']) ?></small>
                                                                    </span>
                                                                </div>
                                                            </td>
                                                            <?php foreach ($attendanceGridDays as $day): ?>
                                                                <?php
                                                                    $dateKey = (string) $day['date'];
                                                                    $cell = $employeeRow['days'][$dateKey] ?? null;
                                                                    $cellStatus = $cell ? (string) ($cell['status'] ?? 'normal') : 'off';
                                                                    $cellMinutes = $cell ? (int) ($cell['minutes'] ?? 0) : 0;
                                                                    $cellClockIn = $cell ? (string) ($cell['clock_in'] ?? '') : '';
                                                                    $cellClockOut = $cell ? (string) ($cell['clock_out'] ?? '') : '';
                                                                    $timeLabel = $cellClockIn !== '' || $cellClockOut !== ''
                                                                        ? (($cellClockIn !== '' ? substr($cellClockIn, 11, 5) : '-') . '–' . ($cellClockOut !== '' ? substr($cellClockOut, 11, 5) : '-'))
                                                                        : '기록 없음';
                                                                ?>
                                                                <td class="day-cell <?= $day['is_today'] ? 'today-col' : '' ?>">
                                                                    <?php if ($cell): ?>
                                                                        <span class="attendance-work-cell status-<?= h($cellStatus) ?>">
                                                                            <strong><?= h($cellStatus === 'absent' ? '미출근' : hrFormatMinutes($cellMinutes)) ?></strong>
                                                                            <small><?= h($timeLabel) ?></small>
                                                                        </span>
                                                                    <?php else: ?>
                                                                        <span class="attendance-work-cell status-off"><strong>-</strong><small>휴무</small></span>
                                                                    <?php endif; ?>
                                                                </td>
                                                            <?php endforeach; ?>
                                                            <td class="total-cell">
                                                                <strong><?= h(hrFormatMinutes((int) $employeeRow['total_minutes'])) ?></strong>
                                                                <small><?= number_format((float) $employeeRow['total_pay']) ?>원</small>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    <?php if (!$attendanceEmployeeRows): ?>
                                                        <tr>
                                                            <td class="attendance-empty" colspan="<?= count($attendanceGridDays) + 2 ?>">조회된 근태 데이터가 없습니다. 엑셀업로드에서 직원 엑셀을 먼저 등록하세요.</td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="attendance-legend">
                                            <span><i class="sw-normal"></i>정상</span>
                                            <span><i class="sw-late"></i>지각</span>
                                            <span><i class="sw-over"></i>초과근무</span>
                                            <span><i class="sw-absent"></i>미출근</span>
                                            <span><i class="sw-off"></i>휴무</span>
                                        </div>
                                    </section>

                                    <aside class="attendance-side">
                                        <section class="attendance-side-panel">
                                            <div class="attendance-side-head">
                                                <?= icon('alert') ?>
                                                <strong>이상근무</strong>
                                                <em><?= number_format(count($attendanceAlerts)) ?>건</em>
                                            </div>
                                            <?php foreach ($attendanceAlerts as $alertRow): ?>
                                                <div class="attendance-alert-row type-<?= h((string) $alertRow['type']) ?>">
                                                    <span><?= icon((string) $alertRow['type'] === 'over' ? 'clock' : 'alert') ?></span>
                                                    <div>
                                                        <strong><?= h((string) $alertRow['name']) ?></strong>
                                                        <small><?= h(substr((string) $alertRow['date'], 5)) ?> · <?= h((string) $alertRow['desc']) ?></small>
                                                    </div>
                                                    <em><?= h((string) $alertRow['tag']) ?></em>
                                                </div>
                                            <?php endforeach; ?>
                                            <?php if (!$attendanceAlerts): ?>
                                                <div class="attendance-empty-side">이상근무가 없습니다.</div>
                                            <?php endif; ?>
                                        </section>

                                        <section class="attendance-side-panel">
                                            <div class="attendance-side-head is-summary">
                                                <?= icon('chart') ?>
                                                <strong>정산 요약</strong>
                                            </div>
                                            <div class="attendance-summary-list">
                                                <?php foreach ($attendanceSummaryRows as $summaryRow): ?>
                                                    <div>
                                                        <span><?= icon((string) $summaryRow['icon']) ?><?= h((string) $summaryRow['label']) ?></span>
                                                        <strong class="<?= !empty($summaryRow['strong']) ? 'green' : '' ?>"><?= h((string) $summaryRow['value']) ?></strong>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </section>
                                    </aside>
                                </div>
                            </div>
                        <?php elseif ($pageKey === 'schedule'): ?>
                            <div class="schedule-top-board">
                                <div class="attendance-weekbar schedule-weekbar">
                                    <div class="attendance-weeknav">
                                        <a class="attendance-week-btn" href="<?= h($hrPrevLink) ?>" aria-label="이전 기간">&lt;</a>
                                        <div>
                                            <strong><?= h($hrRangeTitle) ?></strong>
                                            <small><?= h($hrRangeSub) ?></small>
                                        </div>
                                        <a class="attendance-week-btn" href="<?= h($hrNextLink) ?>" aria-label="다음 기간">&gt;</a>
                                    </div>
                                    <form class="attendance-tools schedule-tools" method="get" action="/">
                                        <input type="hidden" name="page" value="schedule">
                                        <input type="hidden" name="hr_period" value="custom">
                                        <select class="attendance-store-select" name="hr_restaurant" aria-label="업체 선택">
                                            <option value="all" <?= $hrFilterRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                            <?php foreach ($hrRestaurantOptions as $restaurantOption): ?>
                                                <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                                <option value="<?= h($restaurantName) ?>" <?= $hrFilterRestaurant === $restaurantName ? 'selected' : '' ?>><?= h($restaurantName) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="attendance-segment" aria-label="기간 빠른 선택">
                                            <a class="<?= $hrFilterMode === 'week' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['week'] ?? '#') ?>">주간</a>
                                            <a class="<?= $hrFilterMode === 'day' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['day'] ?? '#') ?>">일간</a>
                                            <a class="<?= $hrFilterMode === 'month' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['month'] ?? '#') ?>">월간</a>
                                        </div>
                                        <label><span>시작일</span><input type="date" name="start_date" value="<?= h($hrFilterStartDate) ?>"></label>
                                        <label><span>종료일</span><input type="date" name="end_date" value="<?= h($hrFilterEndDate) ?>"></label>
                                        <button type="submit"><?= icon('filter') ?><span>조회</span></button>
                                    </form>
                                </div>
                            </div>
                            <div class="schedule-calendar" aria-label="근무표 달력">
                                <div class="schedule-calendar-weekdays" aria-hidden="true">
                                    <?php foreach ($hrScheduleCalendarWeekdays as $weekdayLabel): ?>
                                        <span><?= h($weekdayLabel) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <div class="schedule-calendar-grid">
                                    <?php foreach ($hrScheduleCalendarWeeks as $calendarWeek): ?>
                                        <?php foreach ($calendarWeek as $calendarDay): ?>
                                            <?php
                                                $dayItems = $calendarDay['items'] ?? [];
                                                $dayClasses = ['schedule-calendar-day'];
                                                if (!$calendarDay['is_current_range']) {
                                                    $dayClasses[] = 'is-outside-range';
                                                }
                                                if ($calendarDay['is_today']) {
                                                    $dayClasses[] = 'is-today';
                                                }
                                                if ($dayItems) {
                                                    $dayClasses[] = 'has-shift';
                                                }
                                            ?>
                                            <article class="<?= h(implode(' ', $dayClasses)) ?>">
                                                <div class="schedule-day-head">
                                                    <strong><?= h((string) $calendarDay['day']) ?><small class="schedule-day-weekday"><?= h((string) ($calendarDay['weekday'] ?? '')) ?></small></strong>
                                                    <?php if ($calendarDay['is_today']): ?>
                                                        <em>오늘</em>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($dayItems): ?>
                                                    <div class="schedule-day-items">
                                                        <?php foreach ($dayItems as $workRow): ?>
                                                            <?php
                                                                $scheduledStart = (string) ($workRow['scheduled_start_at'] ?? '');
                                                                $scheduledEnd = (string) ($workRow['scheduled_end_at'] ?? '');
                                                                $employeeName = (string) ($workRow['employee_name'] ?? '');
                                                                $employeeInitial = mb_substr($employeeName !== '' ? $employeeName : '?', 0, 1);
                                                                $restaurantName = (string) ($workRow['restaurant_name'] ?? '');
                                                                $restaurantTone = (hexdec(substr(md5($restaurantName), 0, 2)) % 8) + 1;
                                                            ?>
                                                            <section class="schedule-shift schedule-shift-tone-<?= (int) $restaurantTone ?>">
                                                                <div class="schedule-shift-main">
                                                                    <span class="schedule-shift-avatar"><?= h($employeeInitial) ?></span>
                                                                    <div class="schedule-shift-person">
                                                                        <strong><?= h($employeeName) ?></strong>
                                                                        <small><?= h($restaurantName !== '' ? $restaurantName : '-') ?></small>
                                                                    </div>
                                                                    <span class="schedule-shift-time"><?= h($scheduledStart !== '' ? substr($scheduledStart, 11, 5) : '-') ?>~<?= h($scheduledEnd !== '' ? substr($scheduledEnd, 11, 5) : '-') ?></span>
                                                                </div>
                                                            </section>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="schedule-day-empty">근무 없음</span>
                                                <?php endif; ?>
                                            </article>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php if (false): ?>
                            <?php foreach ($hrWorkRows as $workRow): ?>
                                <div class="table-row hr-work-row">
                                    <span>
                                        <strong><?= h((string) ($workRow['work_date'] ?: '-')) ?></strong>
                                        <small><?= h(date('D', strtotime((string) ($workRow['work_date'] ?: 'now')))) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= h((string) $workRow['restaurant_name']) ?></strong>
                                        <small><?= h((string) ($workRow['work_types'] ?: '근무유형 없음')) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= h(substr((string) ($workRow['first_start'] ?: '-'), 11, 5)) ?> ~ <?= h(substr((string) ($workRow['last_end'] ?: '-'), 11, 5)) ?></strong>
                                        <small>예정 근무 범위</small>
                                    </span>
                                    <span>
                                        <strong><?= number_format((int) $workRow['employee_count']) ?>명 배치</strong>
                                        <small>근무 <?= number_format((int) $workRow['shift_count']) ?>건</small>
                                    </span>
                                    <span>
                                        <strong><?= h(hrFormatMinutes((int) $workRow['total_minutes'])) ?></strong>
                                        <small>예상급여 <?= number_format((float) $workRow['total_pay']) ?>원</small>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="payroll-board">
                                <div class="attendance-weekbar payroll-weekbar">
                                    <div class="attendance-weeknav">
                                        <a class="attendance-week-btn" href="<?= h($hrPrevLink) ?>" aria-label="이전 기간">&lt;</a>
                                        <div>
                                            <strong><?= h($hrRangeTitle) ?></strong>
                                            <small>주급 지급 기준 · <?= h($hrFilterRestaurant === 'all' ? '전체 업체' : $hrFilterRestaurant) ?></small>
                                        </div>
                                        <a class="attendance-week-btn" href="<?= h($hrNextLink) ?>" aria-label="다음 기간">&gt;</a>
                                    </div>
                                    <form class="attendance-tools payroll-tools" method="get" action="/">
                                        <input type="hidden" name="page" value="payroll">
                                        <input type="hidden" name="hr_period" value="custom">
                                        <input type="hidden" name="payroll_sort" value="<?= h($payrollSortKey) ?>">
                                        <input type="hidden" name="payroll_dir" value="<?= h($payrollSortDir) ?>">
                                        <select class="attendance-store-select" name="hr_restaurant" aria-label="업체 선택">
                                            <option value="all" <?= $hrFilterRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                            <?php foreach ($hrRestaurantOptions as $restaurantOption): ?>
                                                <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                                <option value="<?= h($restaurantName) ?>" <?= $hrFilterRestaurant === $restaurantName ? 'selected' : '' ?>><?= h($restaurantName) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="attendance-segment" aria-label="지급 기간 선택">
                                            <a class="<?= $hrFilterMode === 'week' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['week'] ?? '#') ?>">주급</a>
                                            <a class="<?= $hrFilterMode === 'day' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['day'] ?? '#') ?>">일급</a>
                                            <a class="<?= $hrFilterMode === 'month' ? 'on' : '' ?>" href="<?= h($hrPeriodLinks['month'] ?? '#') ?>">월급</a>
                                        </div>
                                        <label><span>시작일</span><input type="date" name="start_date" value="<?= h($hrFilterStartDate) ?>"></label>
                                        <label><span>종료일</span><input type="date" name="end_date" value="<?= h($hrFilterEndDate) ?>"></label>
                                        <button type="submit"><?= icon('filter') ?><span>조회</span></button>
                                    </form>
                                </div>

                                <div class="payroll-grid-scroll">
                                    <table class="payroll-grid <?= $hrAllowanceEnabled ? '' : 'without-allowance' ?>">
                                        <thead>
                                            <tr>
                                                <th class="employee-col">
                                                    <a class="payroll-sort-link <?= $payrollSortKey === 'employee' ? 'active' : '' ?>" href="<?= h($payrollSortLinks['employee'] ?? '#') ?>">
                                                        <span>직원</span><b><?= $payrollSortKey === 'employee' ? ($payrollSortDir === 'asc' ? '↑' : '↓') : '↕' ?></b>
                                                    </a>
                                                </th>
                                                <th>
                                                    <a class="payroll-sort-link <?= $payrollSortKey === 'work' ? 'active' : '' ?>" href="<?= h($payrollSortLinks['work'] ?? '#') ?>">
                                                        <span>근무</span><b><?= $payrollSortKey === 'work' ? ($payrollSortDir === 'asc' ? '↑' : '↓') : '↕' ?></b>
                                                    </a>
                                                </th>
                                                <th>
                                                    <a class="payroll-sort-link <?= $payrollSortKey === 'base' ? 'active' : '' ?>" href="<?= h($payrollSortLinks['base'] ?? '#') ?>">
                                                        <span>기본급</span><b><?= $payrollSortKey === 'base' ? ($payrollSortDir === 'asc' ? '↑' : '↓') : '↕' ?></b>
                                                    </a>
                                                </th>
                                                <?php if ($hrAllowanceEnabled): ?>
                                                    <th>
                                                        <a class="payroll-sort-link <?= $payrollSortKey === 'allowance' ? 'active' : '' ?>" href="<?= h($payrollSortLinks['allowance'] ?? '#') ?>">
                                                            <span>수당</span><b><?= $payrollSortKey === 'allowance' ? ($payrollSortDir === 'asc' ? '↑' : '↓') : '↕' ?></b>
                                                        </a>
                                                    </th>
                                                <?php endif; ?>
                                                <th class="total-col">
                                                    <a class="payroll-sort-link <?= $payrollSortKey === 'total' ? 'active' : '' ?>" href="<?= h($payrollSortLinks['total'] ?? '#') ?>">
                                                        <span>주급 지급액</span><b><?= $payrollSortKey === 'total' ? ($payrollSortDir === 'asc' ? '↑' : '↓') : '↕' ?></b>
                                                    </a>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($hrWorkRows as $workRow): ?>
                                                <?php
                                                    $employeeName = (string) ($workRow['employee_name'] ?? '');
                                                    $restaurantName = (string) ($workRow['restaurant_name'] ?? '');
                                                    $avatarTone = (hexdec(substr(md5($restaurantName), 0, 2)) % 6) + 1;
                                                ?>
                                                <tr>
                                                    <td class="employee-cell">
                                                        <div class="attendance-employee">
                                                            <span class="attendance-avatar tone-<?= (int) $avatarTone ?>"><?= h(mb_substr($employeeName !== '' ? $employeeName : '?', 0, 1)) ?></span>
                                                            <span>
                                                                <strong><?= h($employeeName !== '' ? $employeeName : '-') ?></strong>
                                                                <small><?= h((string) ($workRow['employee_code'] ?? '-')) ?> · <?= h($restaurantName !== '' ? $restaurantName : '-') ?></small>
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td class="payroll-work-cell">
                                                        <strong><?= number_format((int) ($workRow['work_days'] ?? 0)) ?>일</strong>
                                                        <strong><?= h(hrFormatMinutes((int) ($workRow['total_minutes'] ?? 0))) ?></strong>
                                                        <small>기록 <?= number_format((int) ($workRow['record_count'] ?? 0)) ?>건</small>
                                                    </td>
                                                    <td>
                                                        <strong><?= number_format((float) ($workRow['base_pay'] ?? 0)) ?>원</strong>
                                                        <small>시급 <?= number_format((float) ($workRow['hourly_wage'] ?? 0)) ?>원</small>
                                                    </td>
                                                    <?php if ($hrAllowanceEnabled): ?>
                                                        <td>
                                                            <strong><?= number_format((float) ($workRow['allowance_pay'] ?? 0)) ?>원</strong>
                                                            <small>연장 <?= number_format((float) ($workRow['overtime_pay'] ?? 0)) ?> / 야간 <?= number_format((float) ($workRow['night_pay'] ?? 0)) ?> / 휴일 <?= number_format((float) ($workRow['holiday_pay'] ?? 0)) ?></small>
                                                        </td>
                                                    <?php endif; ?>
                                                    <td class="payroll-total-cell">
                                                        <strong><?= number_format((float) ($workRow['total_pay'] ?? 0)) ?>원</strong>
                                                        <small>주급 지급</small>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <?php if (!$hrWorkRows): ?>
                                                <tr>
                                                    <td class="attendance-empty" colspan="<?= $hrAllowanceEnabled ? 5 : 4 ?>">조회된 급여 데이터가 없습니다. 엑셀업로드에서 직원 엑셀을 먼저 등록하세요.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php if (false): ?>
                            <?php foreach ($hrWorkRows as $workRow): ?>
                                <div class="table-row hr-work-row">
                                    <span>
                                        <strong><?= h((string) $workRow['employee_name']) ?></strong>
                                        <small><?= h((string) $workRow['employee_code']) ?> / <?= h((string) $workRow['restaurant_name']) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= number_format((int) $workRow['work_days']) ?>일 / <?= h(hrFormatMinutes((int) $workRow['total_minutes'])) ?></strong>
                                        <small>기록 <?= number_format((int) $workRow['record_count']) ?>건</small>
                                    </span>
                                    <span>
                                        <strong><?= number_format((float) $workRow['base_pay']) ?>원</strong>
                                        <small>시급 <?= number_format((float) $workRow['hourly_wage']) ?>원</small>
                                    </span>
                                    <span>
                                        <strong><?= number_format((float) $workRow['allowance_pay']) ?>원</strong>
                                        <small>연장 <?= number_format((float) ($workRow['overtime_pay'] ?? 0)) ?> / 야간 <?= number_format((float) ($workRow['night_pay'] ?? 0)) ?> / 휴일 <?= number_format((float) ($workRow['holiday_pay'] ?? 0)) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= number_format((float) $workRow['total_pay']) ?>원</strong>
                                        <small>엑셀 총 급여</small>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!$hrWorkRows && $pageKey !== 'payroll'): ?>
                            <div class="table-row">
                                <span>등록된 엑셀 근무 데이터가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽에서 .xlsx 파일을 업로드하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'signup-requests'): ?>
                        <?php foreach ($signupRequestRows as $requestRow): ?>
                            <div class="table-row signup-request-row">
                                <span>
                                    <strong><?= h((string) $requestRow['name']) ?></strong>
                                    <small><?= h((string) $requestRow['username']) ?> · <?= h((string) $requestRow['created_at']) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($requestRow['requested_role_code'] === 'admin' ? '관리자' : '직원')) ?></strong>
                                    <small><?= h((string) ($requestRow['restaurant_name'] ?: '식당 미지정')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($requestRow['phone'] ?: '-')) ?></strong>
                                    <small><?= h((string) ($requestRow['email'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <em class="status-pill status-<?= h((string) $requestRow['status']) ?>">
                                        <?= h($signupRequestStatusLabels[$requestRow['status']] ?? (string) $requestRow['status']) ?>
                                    </em>
                                    <small><?= h((string) ($requestRow['reviewed_at'] ?: '미처리')) ?></small>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=signup-requests&review=<?= (int) $requestRow['id'] ?>"><?= icon('clipboard') ?><span>검토</span></a>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$signupRequestRows): ?>
                            <div class="table-row">
                                <span>접수된 가입신청이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>로그인 화면의 신청 버튼으로 접수됩니다.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'orders'): ?>
                        <?php foreach ($purchaseRequestRows as $requestRow): ?>
                            <div class="table-row purchase-request-row">
                                <span>
                                    <strong><?= h((string) $requestRow['restaurant_name']) ?></strong>
                                    <small><?= h((string) $requestRow['request_date']) ?> · <?= h((string) ($requestRow['requester_name'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) $requestRow['item_name']) ?></strong>
                                    <small><?= h($purchaseCategoryLabels[$requestRow['category']] ?? (string) $requestRow['category']) ?> · <?= h(rtrim(rtrim(number_format((float) $requestRow['quantity'], 2), '0'), '.')) ?> <?= h($purchaseUnitLabels[$requestRow['unit']] ?? (string) $requestRow['unit']) ?></small>
                                </span>
                                <span><?= number_format((float) $requestRow['estimated_amount']) ?>원</span>
                                <span>
                                    <em class="status-pill status-<?= h((string) $requestRow['status']) ?>">
                                        <?= h($purchaseRequestStatusLabels[$requestRow['status']] ?? (string) $requestRow['status']) ?>
                                    </em>
                                    <small><?= h($purchaseRequestPriorityLabels[$requestRow['priority']] ?? (string) $requestRow['priority']) ?></small>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=orders&edit_request=<?= (int) $requestRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('사입신청을 삭제할까요?');">
                                        <input type="hidden" name="action" value="purchase_request_delete">
                                        <input type="hidden" name="id" value="<?= (int) $requestRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$purchaseRequestRows): ?>
                            <div class="table-row">
                                <span>등록된 사입신청이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽 폼에서 첫 사입신청을 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'vendors'): ?>
                        <?php foreach ($purchaseVendorRows as $vendorRow): ?>
                            <div class="table-row purchase-vendor-row">
                                <span>
                                    <strong><?= h((string) $vendorRow['vendor_name']) ?></strong>
                                    <small><?= h((string) ($vendorRow['business_no'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) $vendorRow['category_name']) ?></strong>
                                    <small><?= h((string) $vendorRow['restaurant_name']) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($vendorRow['phone'] ?: '-')) ?></strong>
                                    <small><?= h((string) ($vendorRow['contact_name'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) $vendorRow['total_amount']) ?>원</strong>
                                    <small><?= number_format((int) $vendorRow['entry_count']) ?>건 · <?= h((string) ($vendorRow['last_purchase_date'] ?: '-')) ?></small>
                                </span>
                                <span class="row-actions">
                                    <em class="status-pill status-<?= (int) $vendorRow['is_active'] === 1 ? 'approved' : 'canceled' ?>"><?= (int) $vendorRow['is_active'] === 1 ? '사용' : '중지' ?></em>
                                    <a class="row-action" href="/?page=vendors&edit_vendor=<?= (int) $vendorRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('거래처를 삭제 또는 비활성 처리할까요?');">
                                        <input type="hidden" name="action" value="purchase_vendor_delete">
                                        <input type="hidden" name="id" value="<?= (int) $vendorRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$purchaseVendorRows): ?>
                            <div class="table-row">
                                <span>등록된 거래처가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽 폼에서 거래처를 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'purchases'): ?>
                        <?php foreach ($purchaseLedgerRows as $purchaseRow): ?>
                            <div class="table-row purchase-ledger-row">
                                <span>
                                    <strong><?= h((string) $purchaseRow['purchase_date']) ?></strong>
                                    <em class="store-badge" title="<?= h((string) $purchaseRow['restaurant_name']) ?>"><?= h(restaurantBadgeLabel((string) $purchaseRow['restaurant_name'])) ?></em>
                                </span>
                                <span>
                                    <strong><?= h((string) $purchaseRow['vendor_name']) ?></strong>
                                    <?php if (($purchaseRow['memo'] ?? '') !== ''): ?>
                                        <small><?= h((string) $purchaseRow['memo']) ?></small>
                                    <?php endif; ?>
                                </span>
                                <span>
                                    <strong><?= h((string) $purchaseRow['category_name']) ?></strong>
                                </span>
                                <span>
                                    <strong><?= number_format((float) $purchaseRow['amount']) ?>원</strong>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=purchases&edit_purchase=<?= (int) $purchaseRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('매입 기록을 삭제할까요?');">
                                        <input type="hidden" name="action" value="purchase_ledger_delete">
                                        <input type="hidden" name="id" value="<?= (int) $purchaseRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($purchaseLedgerRows): ?>
                            <div class="table-row purchase-ledger-row purchase-ledger-total-row">
                                <span>
                                    <strong>총합계</strong>
                                </span>
                                <span></span>
                                <span></span>
                                <span>
                                    <strong><?= number_format((float) ($purchaseLedgerSummary['total_amount'] ?? 0)) ?>원</strong>
                                </span>
                                <span></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!$purchaseLedgerRows): ?>
                            <div class="table-row">
                                <span>등록된 매입 기록이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽 폼에서 매입 기록을 등록하거나 엑셀을 반영하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif (in_array($pageKey, ['expense', 'fixed-expense'], true)): ?>
                        <?php foreach ($expenseAccountRows as $accountRow): ?>
                            <?php $accountExpenseRows = $expenseRows[(int) $accountRow['id']] ?? []; ?>
                            <details class="expense-accordion" <?= (int) ($accountRow['id'] ?? 0) === (int) ($expenseOpenAccountId ?? 0) ? 'open' : '' ?>>
                                <summary class="table-row expense-row">
                                    <span>
                                        <strong><?= h((string) $accountRow['account_name']) ?></strong>
                                        <?php if (($accountRow['memo'] ?? '') !== ''): ?>
                                            <small><?= h((string) $accountRow['memo']) ?></small>
                                        <?php endif; ?>
                                    </span>
                                    <span>
                                        <em class="status-pill status-<?= (string) $accountRow['data_action'] === 'include' ? 'approved' : 'canceled' ?>"><?= (string) $accountRow['data_action'] === 'include' ? '반영' : '제외' ?></em>
                                    </span>
                                    <span>
                                        <strong><?= number_format((int) $accountRow['entry_count']) ?>건</strong>
                                    </span>
                                    <span>
                                        <strong><?= number_format((float) $accountRow['total_amount']) ?>원</strong>
                                    </span>
                                    <span>
                                        <em class="status-pill status-<?= (string) $accountRow['expense_type'] === 'fixed' ? 'ordered' : 'approved' ?>"><?= (string) $accountRow['expense_type'] === 'fixed' ? '고정' : '일반' ?></em>
                                    </span>
                                </summary>
                                <div class="expense-detail-list">
                                    <?php if ($accountExpenseRows): ?>
                                        <?php foreach ($accountExpenseRows as $expenseRow): ?>
                                            <?php
                                            $expenseRowSourceType = (string) ($expenseRow['source_type'] ?? 'manual');
                                            $expenseRowSourceRow = (int) ($expenseRow['source_row'] ?? 0);
                                            $expenseRowId = (int) ($expenseRow['id'] ?? 0);
                                            if ($expenseRowSourceType === 'cashbook' && $expenseRowSourceRow > 0) {
                                                $expenseEditUrl = '/?page=cashbook&edit_cashbook=' . $expenseRowSourceRow;
                                                $expenseDeleteAction = 'cashbook_entry_delete';
                                                $expenseDeleteId = $expenseRowSourceRow;
                                                $expenseDeleteConfirm = '현금출납 원본과 연결된 경비 기록을 삭제할까요?';
                                            } else {
                                                $expenseEditQuery = [
                                                    'page' => $pageKey,
                                                    'expense_period' => $expensePeriod,
                                                    'expense_date' => $expenseSelectedDate,
                                                    'expense_restaurant' => $expenseRestaurant,
                                                    'start_date' => $expenseStartDate,
                                                    'end_date' => $expenseEndDate,
                                                    'edit_expense_entry' => $expenseRowId,
                                                    'open_expense_account' => (int) ($accountRow['id'] ?? 0),
                                                ];
                                                if ($expenseIsIgnoredView) {
                                                    $expenseEditQuery['expense_view'] = 'ignored';
                                                }
                                                $expenseEditUrl = '/?' . http_build_query($expenseEditQuery);
                                                $expenseDeleteAction = 'expense_entry_delete';
                                                $expenseDeleteId = $expenseRowId;
                                                $expenseDeleteConfirm = '경비 지출 기록을 삭제할까요?';
                                            }
                                            ?>
                                            <div class="expense-detail-row">
                                                <span>
                                                    <em class="store-badge" title="<?= h((string) $expenseRow['restaurant_name']) ?>"><?= h(restaurantBadgeLabel((string) $expenseRow['restaurant_name'])) ?></em>
                                                    <strong><?= h((string) $expenseRow['expense_date']) ?></strong>
                                                </span>
                                                <span>
                                                    <strong><?= number_format((float) $expenseRow['amount']) ?>원</strong>
                                                    <?php if ((string) ($expenseRow['expense_type'] ?? '') === 'fixed'): ?>
                                                        <small><?= h(expenseAllocationLabel((string) ($expenseRow['allocation_period'] ?? 'once'))) ?> 소분</small>
                                                    <?php endif; ?>
                                                </span>
                                                <span>
                                                    <strong><?= h((string) ($expenseRow['memo'] ?: '-')) ?></strong>
                                                </span>
                                                <span class="row-actions expense-detail-actions">
                                                    <a class="row-action" href="<?= h($expenseEditUrl) ?>"><?= icon('settings') ?><span>수정</span></a>
                                                    <form method="post" action="/" onsubmit="return confirm('<?= h($expenseDeleteConfirm) ?>');">
                                                        <input type="hidden" name="action" value="<?= h($expenseDeleteAction) ?>">
                                                        <input type="hidden" name="redirect_page" value="<?= h($pageKey) ?>">
                                                        <?php if ($expenseIsIgnoredView): ?>
                                                            <input type="hidden" name="expense_view" value="ignored">
                                                        <?php endif; ?>
                                                        <input type="hidden" name="id" value="<?= $expenseDeleteId ?>">
                                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                                    </form>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="expense-detail-row expense-detail-empty">
                                            <span>
                                                <strong>상세 내역이 없습니다.</strong>
                                                <small>선택한 기간에 발생한 지출이 없는 계정입니다.</small>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                        <?php if (!$expenseAccountRows): ?>
                            <div class="table-row">
                                <span>등록된 경비 계정이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>현금출납에서 출금 계정을 연결하면 집계됩니다.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'labor-cost'): ?>
                        <?php
                        $formatLaborCostPercent = static fn (float $value): string => rtrim(rtrim(number_format($value, 1), '0'), '.') . '%';
                        ?>
                        <?php foreach ($laborCostRows as $laborCostRow): ?>
                            <?php
                            $laborCostRestaurantName = (string) ($laborCostRow['restaurant_name'] ?? '');
                            $laborCostSalesAmount = (float) ($laborCostRow['sales_amount'] ?? 0);
                            $laborCostAmount = (float) ($laborCostRow['labor_cost_amount'] ?? 0);
                            $laborCostRate = (float) ($laborCostRow['labor_cost_rate'] ?? 0);
                            $laborCostMinutes = (int) ($laborCostRow['labor_minutes'] ?? 0);
                            $laborCostRecords = (int) ($laborCostRow['labor_record_count'] ?? 0);
                            $laborCostPayPerHour = $laborCostMinutes > 0 ? ($laborCostAmount / ($laborCostMinutes / 60)) : 0.0;
                            $laborCostDetailRows = $laborCostDetailRowsByRestaurant[$laborCostRestaurantName] ?? [];
                            ?>
                            <details class="labor-cost-accordion">
                                <summary class="table-row labor-cost-row">
                                    <span>
                                        <strong><?= h($laborCostRestaurantName !== '' ? $laborCostRestaurantName : '-') ?></strong>
                                    </span>
                                    <span>
                                        <strong><?= number_format($laborCostSalesAmount) ?>원</strong>
                                        <small><?= $laborCostSalesAmount > 0 ? '100%' : '0%' ?></small>
                                    </span>
                                    <span>
                                        <strong><?= number_format($laborCostAmount) ?>원</strong>
                                        <small>시간당 <?= number_format($laborCostPayPerHour) ?>원</small>
                                    </span>
                                    <span>
                                        <strong class="<?= $laborCostRate >= 30 ? 'danger-text' : 'green' ?>"><?= $formatLaborCostPercent($laborCostRate) ?></strong>
                                        <small>매출 대비</small>
                                    </span>
                                    <span>
                                        <strong><?= h(hrFormatMinutes($laborCostMinutes)) ?></strong>
                                        <small><?= number_format($laborCostMinutes) ?>분</small>
                                    </span>
                                    <span>
                                        <strong><?= number_format($laborCostRecords) ?>건</strong>
                                        <small>급여 산정</small>
                                    </span>
                                </summary>
                                <div class="labor-cost-detail-list">
                                    <div class="labor-cost-detail-row labor-cost-detail-head">
                                        <span>업체</span>
                                        <span>직원</span>
                                        <span>근무기간</span>
                                        <span>근무시간</span>
                                        <span>근무일수</span>
                                        <span>평균시급</span>
                                        <span>기간총액</span>
                                        <span>가산/수당</span>
                                    </div>
                                    <?php foreach ($laborCostDetailRows as $laborDetailRow): ?>
                                        <?php
                                        $laborDetailMinutes = (int) ($laborDetailRow['detail_minutes'] ?? 0);
                                        $laborDetailBreakMinutes = (int) ($laborDetailRow['detail_break_minutes'] ?? 0);
                                        $laborDetailPremiumPay = (float) ($laborDetailRow['premium_pay'] ?? 0);
                                        ?>
                                        <div class="labor-cost-detail-row">
                                            <span>
                                                <strong><?= h((string) ($laborDetailRow['detail_restaurant_name'] ?: ($laborDetailRow['restaurant_name'] ?? '-'))) ?></strong>
                                            </span>
                                            <span>
                                                <strong><?= h((string) ($laborDetailRow['employee_name'] ?: '-')) ?></strong>
                                                <small><?= h((string) ($laborDetailRow['job_name'] ?: ($laborDetailRow['employee_code'] ?: '직원코드 없음'))) ?></small>
                                            </span>
                                            <span>
                                                <strong><?= h((string) ($laborDetailRow['first_work_date'] ?? '-')) ?></strong>
                                                <small><?= h((string) ($laborDetailRow['last_work_date'] ?? '-')) ?></small>
                                            </span>
                                            <span>
                                                <strong><?= h(hrFormatMinutes($laborDetailMinutes)) ?></strong>
                                                <small><?= number_format($laborDetailMinutes) ?>분</small>
                                            </span>
                                            <span>
                                                <strong><?= number_format((int) ($laborDetailRow['work_day_count'] ?? 0)) ?>일</strong>
                                                <small><?= number_format((int) ($laborDetailRow['work_record_count'] ?? 0)) ?>건 · 휴게 <?= h(hrFormatMinutes($laborDetailBreakMinutes)) ?></small>
                                            </span>
                                            <span>
                                                <strong><?= number_format((float) ($laborDetailRow['hourly_wage'] ?? 0)) ?>원</strong>
                                            </span>
                                            <span>
                                                <strong><?= number_format((float) ($laborDetailRow['total_pay'] ?? 0)) ?>원</strong>
                                                <small>기본 <?= number_format((float) ($laborDetailRow['base_pay'] ?? 0)) ?>원</small>
                                            </span>
                                            <span>
                                                <strong><?= number_format($laborDetailPremiumPay) ?>원</strong>
                                                <small>연장/야간/휴일/수당</small>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$laborCostDetailRows): ?>
                                        <div class="labor-cost-detail-row labor-cost-detail-empty">
                                            <span>
                                                <strong>상세 근무 내역이 없습니다.</strong>
                                                <small>선택한 기간에 급여 산정 근무기록이 없습니다.</small>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                        <?php if ($laborCostRows): ?>
                            <?php
                            $laborCostSummaryMinutes = (int) ($laborCostSummary['labor_minutes'] ?? 0);
                            $laborCostSummaryAmount = (float) ($laborCostSummary['labor_cost_amount'] ?? 0);
                            $laborCostSummaryPayPerHour = $laborCostSummaryMinutes > 0 ? ($laborCostSummaryAmount / ($laborCostSummaryMinutes / 60)) : 0.0;
                            ?>
                            <div class="table-row labor-cost-row purchase-ledger-total-row">
                                <span>
                                    <strong>합계</strong>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($laborCostSummary['sales_amount'] ?? 0)) ?>원</strong>
                                    <small><?= (float) ($laborCostSummary['sales_amount'] ?? 0) > 0 ? '100%' : '0%' ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format($laborCostSummaryAmount) ?>원</strong>
                                    <small>시간당 <?= number_format($laborCostSummaryPayPerHour) ?>원</small>
                                </span>
                                <span>
                                    <strong class="<?= (float) ($laborCostSummary['labor_cost_rate'] ?? 0) >= 30 ? 'danger-text' : 'green' ?>"><?= $formatLaborCostPercent((float) ($laborCostSummary['labor_cost_rate'] ?? 0)) ?></strong>
                                    <small>매출 대비</small>
                                </span>
                                <span>
                                    <strong><?= h(hrFormatMinutes($laborCostSummaryMinutes)) ?></strong>
                                    <small><?= number_format($laborCostSummaryMinutes) ?>분</small>
                                </span>
                                <span>
                                    <strong><?= number_format((int) ($laborCostSummary['labor_record_count'] ?? 0)) ?>건</strong>
                                    <small>급여 산정</small>
                                </span>
                            </div>
                        <?php endif; ?>
                        <?php if (!$laborCostRows): ?>
                            <div class="table-row">
                                <span>조회된 인건비율 데이터가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>매출과 근무/급여 자료를 먼저 등록하면 집계됩니다.</span>
                                <span>-</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'expense-ratio'): ?>
                        <?php
                        $formatExpenseRatioPercent = static fn (float $value): string => rtrim(rtrim(number_format($value, 1), '0'), '.') . '%';
                        $expenseRatioReportTotalSales = (float) ($expenseRatioSummary['sales_amount'] ?? 0);
                        $expenseRatioReportTotalExpense = (float) ($expenseRatioSummary['expense_amount'] ?? 0);
                        $expenseRatioReportRate = (float) ($expenseRatioSummary['expense_rate'] ?? 0);
                        $expenseRatioReportProfitImpact = -$expenseRatioReportTotalExpense;
                        $expenseRatioReportTopRestaurant = $expenseRatioRows[0] ?? [];
                        $expenseRatioReportTopAccount = $expenseRatioAccountRows[0] ?? [];
                        $expenseRatioReportFixedRow = null;
                        $expenseRatioReportGeneralRow = null;
                        foreach ($expenseRatioTypeRows as $expenseTypeRow) {
                            if ((string) ($expenseTypeRow['label'] ?? '') === '고정경비') {
                                $expenseRatioReportFixedRow = $expenseTypeRow;
                            }
                            if ((string) ($expenseTypeRow['label'] ?? '') === '일반경비') {
                                $expenseRatioReportGeneralRow = $expenseTypeRow;
                            }
                        }
                        $expenseRatioReportRemainingSales = max(0.0, $expenseRatioReportTotalSales - $expenseRatioReportTotalExpense);
                        $expenseRatioReportDonutConfig = [
                            'rows' => array_values(array_filter([
                                ['label' => '경비지출', 'value' => max(0.0, $expenseRatioReportTotalExpense), 'color' => '#b0554a', 'tooltip' => '경비지출 / ' . number_format($expenseRatioReportTotalExpense) . '원 / ' . $formatExpenseRatioPercent($expenseRatioReportRate)],
                                ['label' => '매출잔여', 'value' => $expenseRatioReportRemainingSales, 'color' => '#315f3d', 'tooltip' => '매출잔여 / ' . number_format($expenseRatioReportRemainingSales) . '원'],
                            ], static fn (array $row): bool => (float) ($row['value'] ?? 0) > 0)),
                            'pieHole' => 0.62,
                            'height' => 210,
                            'legend' => ['position' => 'none'],
                            'pieSliceText' => 'none',
                        ];
                        ?>
                        <section class="ops-report-brief expense-ratio-report-brief" aria-label="경비통계 요약">
                            <div class="ops-report-brief-head">
                                <div>
                                    <h2>경비 통계 <em>| <?= h($expenseRatioRestaurant === 'all' ? '전체 식당' : $expenseRatioRestaurant) ?></em></h2>
                                    <p>보고 기간 <?= h($expenseRatioDisplayRange) ?> · 계정 <?= number_format(count($expenseRatioAccountRows)) ?>개 기준</p>
                                </div>
                                <span>작성일 <?= h(date('Y.m.d')) ?></span>
                            </div>
                            <div class="ops-report-kpis">
                                <article>
                                    <span>경비율</span>
                                    <strong class="<?= $expenseRatioReportRate >= 20 ? 'is-danger' : '' ?>"><?= $formatExpenseRatioPercent($expenseRatioReportRate) ?></strong>
                                    <small>경비 <?= number_format($expenseRatioReportTotalExpense) ?>원 · 매출 <?= number_format($expenseRatioReportTotalSales) ?>원</small>
                                </article>
                                <article>
                                    <span>최대 계정</span>
                                    <strong><?= h((string) (($expenseRatioReportTopAccount['account_name'] ?? '') ?: '-')) ?></strong>
                                    <small><?= number_format((float) ($expenseRatioReportTopAccount['applied_amount'] ?? 0)) ?>원 · <?= number_format((int) ($expenseRatioReportTopAccount['entry_count'] ?? 0)) ?>건</small>
                                </article>
                                <article>
                                    <span>최고 경비율 식당</span>
                                    <strong><?= h((string) (($expenseRatioReportTopRestaurant['restaurant_name'] ?? '') ?: '-')) ?></strong>
                                    <small><?= $formatExpenseRatioPercent((float) ($expenseRatioReportTopRestaurant['expense_rate'] ?? 0)) ?> · <?= number_format((float) ($expenseRatioReportTopRestaurant['expense_amount'] ?? 0)) ?>원</small>
                                </article>
                            </div>
                        </section>

                        <div class="expense-ratio-mobile-tabs" data-expense-ratio-mobile-tabs role="tablist" aria-label="경비통계 카드 보기">
                            <button type="button" class="active" data-expense-ratio-tab-button="accounts" role="tab" aria-selected="true">계정별</button>
                            <button type="button" data-expense-ratio-tab-button="restaurants" role="tab" aria-selected="false">식당별</button>
                            <button type="button" data-expense-ratio-tab-button="composition" role="tab" aria-selected="false">경비구성</button>
                            <button type="button" data-expense-ratio-tab-button="type" role="tab" aria-selected="false">고정·일반</button>
                            <button type="button" data-expense-ratio-tab-button="insight" role="tab" aria-selected="false">분석</button>
                            <button type="button" data-expense-ratio-tab-button="detail" role="tab" aria-selected="false">상세내역</button>
                        </div>
                        <div class="ops-report-board expense-ratio-report-board">
                            <section class="ops-report-card ops-report-wide">
                                <div class="sales-stats-head">
                                    <h3>계정별 경비 합계</h3>
                                    <span>반영 금액 기준</span>
                                </div>
                                <div class="ops-rank-list">
                                    <?php foreach (array_slice($expenseRatioAccountRows, 0, 12) as $accountIndex => $accountRow): ?>
                                        <?php
                                        $accountAmount = (float) ($accountRow['applied_amount'] ?? 0);
                                        $accountPercent = min(100, $accountAmount / max(1.0, $expenseRatioMaxAccountAmount) * 100);
                                        $accountShare = $expenseRatioReportTotalExpense > 0 ? ($accountAmount / $expenseRatioReportTotalExpense * 100) : 0.0;
                                        ?>
                                        <div class="ops-rank-row" style="--bar: <?= h(number_format($accountPercent, 2, '.', '')) ?>%;">
                                            <span class="ops-rank-name">
                                                <em><?= number_format($accountIndex + 1) ?></em>
                                                <strong><?= h((string) ($accountRow['account_name'] ?? '-')) ?></strong>
                                                <small><?= number_format(count((array) ($accountRow['restaurant_names'] ?? []))) ?>개 식당 · <?= number_format((int) ($accountRow['entry_count'] ?? 0)) ?>건</small>
                                            </span>
                                            <i aria-hidden="true"><span></span></i>
                                            <span class="ops-rank-value">
                                                <strong><?= number_format($accountAmount) ?>원</strong>
                                                <small>비중 <?= $formatExpenseRatioPercent($accountShare) ?></small>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$expenseRatioAccountRows): ?>
                                        <div class="sales-stats-empty">조회된 계정별 경비가 없습니다.</div>
                                    <?php endif; ?>
                                </div>
                            </section>

                            <section class="ops-report-card ops-report-wide">
                                <div class="sales-stats-head">
                                    <h3>식당별 경비율 랭킹</h3>
                                    <span>높은 경비율 순</span>
                                </div>
                                <div class="ops-rank-list">
                                    <?php foreach ($expenseRatioRows as $restaurantIndex => $expenseRankRow): ?>
                                        <?php
                                        $restaurantExpenseRate = (float) ($expenseRankRow['expense_rate'] ?? 0);
                                        $restaurantExpenseAmount = (float) ($expenseRankRow['expense_amount'] ?? 0);
                                        ?>
                                        <div class="ops-rank-row <?= $restaurantExpenseRate >= 20 ? 'is-danger' : '' ?>" style="--bar: <?= h(number_format(min(100, $restaurantExpenseRate), 2, '.', '')) ?>%;">
                                            <span class="ops-rank-name">
                                                <em><?= number_format($restaurantIndex + 1) ?></em>
                                                <strong><?= h((string) (($expenseRankRow['restaurant_name'] ?? '') ?: '-')) ?></strong>
                                                <small>매출 <?= number_format((float) ($expenseRankRow['sales_amount'] ?? 0)) ?>원</small>
                                            </span>
                                            <i aria-hidden="true"><span></span></i>
                                            <span class="ops-rank-value">
                                                <strong><?= $formatExpenseRatioPercent($restaurantExpenseRate) ?></strong>
                                                <small>경비 <?= number_format($restaurantExpenseAmount) ?>원</small>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>

                            <section class="ops-report-card">
                                <div class="sales-stats-head">
                                    <h3>경비 · 순익 영향</h3>
                                    <span>조회 기간 전체</span>
                                </div>
                                <div class="google-donut-layout">
                                    <div class="google-donut-shell" aria-label="경비율 상세">
                                        <div id="expenseRatioReportDonut" class="google-donut-chart" data-google-donut-chart></div>
                                        <span class="google-donut-center"><strong><?= $formatExpenseRatioPercent($expenseRatioReportRate) ?></strong><small>경비율</small></span>
                                        <div class="google-donut-fallback">Google Charts를 불러오는 중입니다.</div>
                                        <script type="application/json" data-google-donut-data="expenseRatioReportDonut"><?= json_encode($expenseRatioReportDonutConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
                                    </div>
                                    <div class="ops-legend-list">
                                        <div><span><i style="background:#b0554a"></i>경비지출</span><strong><?= number_format($expenseRatioReportTotalExpense) ?>원</strong><em><?= $formatExpenseRatioPercent($expenseRatioReportRate) ?></em></div>
                                        <div><span><i style="background:#315f3d"></i>순익 영향</span><strong><?= number_format($expenseRatioReportProfitImpact) ?>원</strong><em><?= $formatExpenseRatioPercent((float) ($expenseRatioSummary['profit_rate'] ?? 0)) ?></em></div>
                                    </div>
                                </div>
                            </section>

                            <section class="ops-report-card">
                                <div class="sales-stats-head">
                                    <h3>고정·일반 경비 구성</h3>
                                    <span>계정 합계 기준</span>
                                </div>
                                <div class="ops-efficiency-list">
                                    <?php foreach ($expenseRatioTypeRows as $typeRow): ?>
                                        <?php
                                        $typeAmount = (float) ($typeRow['amount'] ?? 0);
                                        $typeRate = $expenseRatioReportTotalExpense > 0 ? ($typeAmount / $expenseRatioReportTotalExpense * 100) : 0.0;
                                        ?>
                                        <div class="ops-efficiency-row" style="--bar: <?= h(number_format(min(100, $typeRate), 2, '.', '')) ?>%;">
                                            <span><strong><?= h((string) ($typeRow['label'] ?? '-')) ?></strong><small><?= number_format((int) ($typeRow['entry_count'] ?? 0)) ?>건</small></span>
                                            <i aria-hidden="true"><span></span></i>
                                            <em><?= number_format($typeAmount) ?>원 · <?= $formatExpenseRatioPercent($typeRate) ?></em>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>

                            <section class="ops-report-card ops-report-wide">
                                <div class="sales-stats-head">
                                    <h3>통합 분석</h3>
                                    <span>자동 요약</span>
                                </div>
                                <div class="ops-insight-list">
                                    <div><strong>경비율</strong><span>조회 기간 경비율은 <?= $formatExpenseRatioPercent($expenseRatioReportRate) ?>이며 총 <?= number_format($expenseRatioReportTotalExpense) ?>원이 반영되었습니다.</span></div>
                                    <div><strong>핵심 계정</strong><span><?= h((string) (($expenseRatioReportTopAccount['account_name'] ?? '') ?: '-')) ?> 계정이 <?= number_format((float) ($expenseRatioReportTopAccount['applied_amount'] ?? 0)) ?>원으로 가장 큽니다.</span></div>
                                    <div><strong>식당 비교</strong><span><?= h((string) (($expenseRatioReportTopRestaurant['restaurant_name'] ?? '') ?: '-')) ?>의 경비율이 <?= $formatExpenseRatioPercent((float) ($expenseRatioReportTopRestaurant['expense_rate'] ?? 0)) ?>로 가장 높습니다.</span></div>
                                    <div><strong>확인 포인트</strong><span>고정경비는 배분 기간을, 일반경비는 계정명과 반영 여부를 우선 확인하세요.</span></div>
                                </div>
                            </section>
                        </div>

                        <?php foreach ($expenseRatioRows as $expenseRatioRow): ?>
                            <?php
                            $expenseRatioRestaurantName = (string) ($expenseRatioRow['restaurant_name'] ?? '');
                            $expenseRatioSalesAmount = (float) ($expenseRatioRow['sales_amount'] ?? 0);
                            $expenseRatioAmount = (float) ($expenseRatioRow['expense_amount'] ?? 0);
                            $expenseRatioRate = (float) ($expenseRatioRow['expense_rate'] ?? 0);
                            $expenseRatioCount = (int) ($expenseRatioRow['expense_count'] ?? 0);
                            $expenseRatioProfitRate = (float) ($expenseRatioRow['profit_rate'] ?? 0);
                            $expenseRatioDetailRows = $expenseRatioDetailRowsByRestaurant[$expenseRatioRestaurantName] ?? [];
                            ?>
                            <details class="expense-ratio-accordion">
                                <summary class="table-row expense-ratio-row">
                                    <span>
                                        <strong><?= h($expenseRatioRestaurantName !== '' ? $expenseRatioRestaurantName : '-') ?></strong>
                                    </span>
                                    <span>
                                        <strong><?= number_format($expenseRatioSalesAmount) ?>원</strong>
                                        <small><?= $expenseRatioSalesAmount > 0 ? '100%' : '0%' ?></small>
                                    </span>
                                    <span>
                                        <strong><?= number_format($expenseRatioAmount) ?>원</strong>
                                        <small>반영 경비</small>
                                    </span>
                                    <span>
                                        <strong class="<?= $expenseRatioRate >= 20 ? 'danger-text' : 'green' ?>"><?= $formatExpenseRatioPercent($expenseRatioRate) ?></strong>
                                        <small>매출 대비</small>
                                    </span>
                                    <span>
                                        <strong><?= number_format($expenseRatioCount) ?>건</strong>
                                        <small>일반/고정 경비</small>
                                    </span>
                                    <span>
                                        <strong>-<?= number_format($expenseRatioAmount) ?>원</strong>
                                        <small>순익률 <?= $formatExpenseRatioPercent($expenseRatioProfitRate) ?></small>
                                    </span>
                                </summary>
                                <div class="expense-ratio-detail-list">
                                    <div class="expense-ratio-detail-row expense-ratio-detail-head">
                                        <span>계정</span>
                                        <span>구분</span>
                                        <span>반영합계</span>
                                        <span>원금액합계</span>
                                        <span>건수</span>
                                        <span>기간</span>
                                    </div>
                                    <?php foreach ($expenseRatioDetailRows as $expenseDetailRow): ?>
                                        <?php
                                        $expenseDetailType = (string) ($expenseDetailRow['expense_type'] ?? 'general');
                                        $expenseDetailTypeLabel = $expenseDetailType === 'fixed' ? '고정경비' : '일반경비';
                                        $expenseDetailAppliedAmount = (float) ($expenseDetailRow['applied_amount'] ?? 0);
                                        $expenseDetailAmount = (float) ($expenseDetailRow['amount'] ?? 0);
                                        $expenseDetailEntryCount = (int) ($expenseDetailRow['entry_count'] ?? 0);
                                        $expenseDetailFixedCount = (int) ($expenseDetailRow['fixed_count'] ?? 0);
                                        $expenseDetailGeneralCount = (int) ($expenseDetailRow['general_count'] ?? 0);
                                        $expenseDetailAppliedDays = (int) ($expenseDetailRow['applied_days'] ?? 1);
                                        $expenseDetailAllocationDays = (int) ($expenseDetailRow['allocation_days'] ?? 1);
                                        $expenseDetailFirstDate = (string) ($expenseDetailRow['first_expense_date'] ?? '');
                                        $expenseDetailLastDate = (string) ($expenseDetailRow['last_expense_date'] ?? '');
                                        ?>
                                        <div class="expense-ratio-detail-row">
                                            <span>
                                                <strong><?= h((string) ($expenseDetailRow['account_name'] ?: '-')) ?></strong>
                                                <small><?= h((string) ($expenseDetailRow['account_source_name'] ?: '원본 계정 없음')) ?></small>
                                            </span>
                                            <span>
                                                <small><?= h($expenseDetailTypeLabel) ?></small>
                                            </span>
                                            <span>
                                                <strong><?= number_format($expenseDetailAppliedAmount) ?>원</strong>
                                                <small>경비율 반영</small>
                                            </span>
                                            <span>
                                                <strong><?= number_format($expenseDetailAmount) ?>원</strong>
                                                <small>입력 원금액</small>
                                            </span>
                                            <span>
                                                <strong><?= number_format($expenseDetailEntryCount) ?>건</strong>
                                                <small>일반 <?= number_format($expenseDetailGeneralCount) ?> · 고정 <?= number_format($expenseDetailFixedCount) ?></small>
                                            </span>
                                            <span>
                                                <strong><?= h($expenseDetailFirstDate !== '' ? $expenseDetailFirstDate : '-') ?></strong>
                                                <small><?= h($expenseDetailLastDate !== '' ? $expenseDetailLastDate : '-') ?> · <?= number_format($expenseDetailAppliedDays) ?> / <?= number_format($expenseDetailAllocationDays) ?>일</small>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$expenseRatioDetailRows): ?>
                                        <div class="expense-ratio-detail-row expense-ratio-detail-empty">
                                            <span>
                                                <strong>상세 경비 내역이 없습니다.</strong>
                                                <small>선택한 기간에 반영된 경비가 없습니다.</small>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                        <?php if ($expenseRatioRows): ?>
                            <div class="table-row expense-ratio-row purchase-ledger-total-row">
                                <span>
                                    <strong>합계</strong>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($expenseRatioSummary['sales_amount'] ?? 0)) ?>원</strong>
                                    <small><?= (float) ($expenseRatioSummary['sales_amount'] ?? 0) > 0 ? '100%' : '0%' ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($expenseRatioSummary['expense_amount'] ?? 0)) ?>원</strong>
                                    <small>반영 경비</small>
                                </span>
                                <span>
                                    <strong class="<?= (float) ($expenseRatioSummary['expense_rate'] ?? 0) >= 20 ? 'danger-text' : 'green' ?>"><?= $formatExpenseRatioPercent((float) ($expenseRatioSummary['expense_rate'] ?? 0)) ?></strong>
                                    <small>매출 대비</small>
                                </span>
                                <span>
                                    <strong><?= number_format((int) ($expenseRatioSummary['expense_count'] ?? 0)) ?>건</strong>
                                    <small>일반/고정 경비</small>
                                </span>
                                <span>
                                    <strong>-<?= number_format((float) ($expenseRatioSummary['expense_amount'] ?? 0)) ?>원</strong>
                                    <small>순익률 <?= $formatExpenseRatioPercent((float) ($expenseRatioSummary['profit_rate'] ?? 0)) ?></small>
                                </span>
                            </div>
                        <?php endif; ?>
                        <?php if (!$expenseRatioRows): ?>
                            <div class="table-row">
                                <span>조회된 경비율 데이터가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>매출과 경비 자료를 먼저 등록하면 집계됩니다.</span>
                                <span>-</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'food-cost'): ?>
                        <?php
                        $formatFoodCostPercent = static fn (float $value): string => rtrim(rtrim(number_format($value, 1), '0'), '.') . '%';
                        $foodCostReportThreshold = 40.0;
                        $foodCostReportTotalSales = (float) ($foodCostSummary['sales_amount'] ?? 0);
                        $foodCostReportTotalCost = (float) ($foodCostSummary['food_cost_amount'] ?? 0);
                        $foodCostReportMargin = $foodCostReportTotalSales - $foodCostReportTotalCost;
                        $foodCostReportRate = $foodCostReportTotalSales > 0 ? ($foodCostReportTotalCost / $foodCostReportTotalSales * 100) : 0.0;
                        $foodCostReportWorstRow = $foodCostReportCompareRows[0] ?? [];
                        $foodCostReportBestRow = $foodCostReportCompareRows ? array_reduce($foodCostReportCompareRows, static function (?array $carry, array $row): array {
                            if ($carry === null) {
                                return $row;
                            }
                            return (float) ($row['current_rate'] ?? 999) < (float) ($carry['current_rate'] ?? 999) ? $row : $carry;
                        }) : null;
                        $foodCostReportColors = ['#b0554a', '#315f3d', '#c59b47', '#7a9e5f', '#6d7f96'];
                        $foodCostReportMarginRate = $foodCostReportTotalSales > 0 ? ($foodCostReportMargin / $foodCostReportTotalSales * 100) : 0.0;
                        $foodCostReportDonutConfig = [
                            'rows' => array_values(array_filter([
                                ['label' => '추산 원가', 'value' => max(0.0, $foodCostReportTotalCost), 'color' => '#b0554a', 'tooltip' => '추산 원가 / ' . number_format($foodCostReportTotalCost) . '원 / ' . $formatFoodCostPercent($foodCostReportRate)],
                                ['label' => '추정 마진', 'value' => max(0.0, $foodCostReportMargin), 'color' => '#315f3d', 'tooltip' => '추정 마진 / ' . number_format($foodCostReportMargin) . '원 / ' . $formatFoodCostPercent($foodCostReportMarginRate)],
                            ], static fn (array $row): bool => (float) ($row['value'] ?? 0) > 0)),
                            'pieHole' => 0.62,
                            'height' => 210,
                            'legend' => ['position' => 'none'],
                            'pieSliceText' => 'none',
                        ];
                        ?>
                        <section class="ops-report-brief food-cost-report-brief" aria-label="원가율통계 요약">
                            <div class="ops-report-brief-head">
                                <div>
                                    <h2>원가율 통계 <em>| <?= h($foodCostRestaurant === 'all' ? '전체 식당' : $foodCostRestaurant) ?></em></h2>
                                    <p>보고 기간 <?= h($foodCostDisplayRange) ?> · 메뉴 <?= number_format(count($foodCostReportProductRows)) ?>개 기준</p>
                                </div>
                                <span>작성일 <?= h(date('Y.m.d')) ?></span>
                            </div>
                            <div class="ops-report-kpis">
                                <article>
                                    <span>평균 원가율</span>
                                    <strong class="<?= $foodCostReportRate >= $foodCostReportThreshold ? 'is-danger' : '' ?>"><?= $formatFoodCostPercent($foodCostReportRate) ?></strong>
                                    <small>추산 원가 <?= number_format($foodCostReportTotalCost) ?>원 · 기준 <?= $formatFoodCostPercent($foodCostReportThreshold) ?></small>
                                </article>
                                <article>
                                    <span>추정 마진</span>
                                    <strong><?= number_format($foodCostReportMargin) ?>원</strong>
                                    <small>마진율 <?= $foodCostReportTotalSales > 0 ? $formatFoodCostPercent($foodCostReportMargin / $foodCostReportTotalSales * 100) : '0%' ?></small>
                                </article>
                                <article>
                                    <span>원가율 최고 / 최저</span>
                                    <strong><?= h((string) (($foodCostReportWorstRow['product_name'] ?? '') ?: '-')) ?></strong>
                                    <small>최고 <?= $formatFoodCostPercent((float) ($foodCostReportWorstRow['current_rate'] ?? 0)) ?> · 최저 <?= $formatFoodCostPercent((float) ($foodCostReportBestRow['current_rate'] ?? 0)) ?></small>
                                </article>
                            </div>
                        </section>

                        <div class="food-cost-mobile-tabs" data-food-cost-mobile-tabs role="tablist" aria-label="원가율통계 카드 보기">
                            <button type="button" class="active" data-food-cost-tab-button="rank" role="tab" aria-selected="true">메뉴원가</button>
                            <button type="button" data-food-cost-tab-button="margin" role="tab" aria-selected="false">원가·마진</button>
                            <button type="button" data-food-cost-tab-button="category" role="tab" aria-selected="false">카테고리</button>
                            <button type="button" data-food-cost-tab-button="insight" role="tab" aria-selected="false">분석</button>
                            <button type="button" data-food-cost-tab-button="detail" role="tab" aria-selected="false">식당별</button>
                        </div>
                        <div class="ops-report-board food-cost-report-board">
                            <section class="ops-report-card ops-report-wide">
                                <div class="sales-stats-head">
                                    <h3>메뉴별 원가율 랭킹</h3>
                                    <span>높은 원가율 순</span>
                                </div>
                                <div class="ops-rank-list">
                                    <?php foreach ($foodCostReportCompareRows as $rankIndex => $foodCostRankRow): ?>
                                        <?php
                                        $rankRate = (float) ($foodCostRankRow['current_rate'] ?? 0);
                                        ?>
                                        <div class="ops-rank-row <?= $rankRate >= $foodCostReportThreshold ? 'is-danger' : '' ?>" style="--bar: <?= h(number_format(min(100, $rankRate), 2, '.', '')) ?>%;">
                                            <span class="ops-rank-name">
                                                <em><?= number_format($rankIndex + 1) ?></em>
                                                <strong><?= h((string) ($foodCostRankRow['product_name'] ?? '-')) ?></strong>
                                                <small><?= h((string) ($foodCostRankRow['category_name'] ?? '-')) ?></small>
                                            </span>
                                            <i aria-hidden="true"><span></span></i>
                                            <span class="ops-rank-value">
                                                <strong><?= $formatFoodCostPercent($rankRate) ?></strong>
                                                <small>마진 <?= number_format((float) ($foodCostRankRow['current_sales'] ?? 0) - (float) ($foodCostRankRow['current_cost'] ?? 0)) ?>원</small>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>

                            <section class="ops-report-card">
                                <div class="sales-stats-head">
                                    <h3>원가 · 마진 구성</h3>
                                    <span>조회 기간 전체</span>
                                </div>
                                <div class="google-donut-layout">
                                    <div class="google-donut-shell" aria-label="원가율 상세">
                                        <div id="foodCostReportDonut" class="google-donut-chart" data-google-donut-chart></div>
                                        <span class="google-donut-center"><strong><?= $formatFoodCostPercent($foodCostReportRate) ?></strong><small>원가율</small></span>
                                        <div class="google-donut-fallback">Google Charts를 불러오는 중입니다.</div>
                                        <script type="application/json" data-google-donut-data="foodCostReportDonut"><?= json_encode($foodCostReportDonutConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
                                    </div>
                                    <div class="ops-legend-list">
                                        <div><span><i style="background:#b0554a"></i>추산 원가</span><strong><?= number_format($foodCostReportTotalCost) ?>원</strong><em><?= $formatFoodCostPercent($foodCostReportRate) ?></em></div>
                                        <div><span><i style="background:#315f3d"></i>추정 마진</span><strong><?= number_format($foodCostReportMargin) ?>원</strong><em><?= $foodCostReportTotalSales > 0 ? $formatFoodCostPercent($foodCostReportMargin / $foodCostReportTotalSales * 100) : '0%' ?></em></div>
                                    </div>
                                </div>
                            </section>

                            <section class="ops-report-card">
                                <div class="sales-stats-head">
                                    <h3>카테고리별 평균 원가율</h3>
                                    <span>매출 가중 평균</span>
                                </div>
                                <div class="ops-efficiency-list">
                                    <?php foreach ($foodCostReportCategoryRows as $categoryRow): ?>
                                        <?php $categoryRate = (float) ($categoryRow['rate'] ?? 0); ?>
                                        <div class="ops-efficiency-row <?= $categoryRate >= $foodCostReportThreshold ? 'is-danger' : '' ?>" style="--bar: <?= h(number_format(min(100, $categoryRate), 2, '.', '')) ?>%;">
                                            <span><strong><?= h((string) ($categoryRow['category_name'] ?? '기타')) ?></strong><small>원가 <?= number_format((float) ($categoryRow['food_cost_amount'] ?? 0)) ?>원</small></span>
                                            <i aria-hidden="true"><span></span></i>
                                            <em><?= $formatFoodCostPercent($categoryRate) ?></em>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$foodCostReportCategoryRows): ?>
                                        <div class="sales-stats-empty">조회된 카테고리 원가율이 없습니다.</div>
                                    <?php endif; ?>
                                </div>
                            </section>

                            <section class="ops-report-card ops-report-wide">
                                <div class="sales-stats-head">
                                    <h3>통합 분석</h3>
                                    <span>자동 요약</span>
                                </div>
                                <div class="ops-insight-list">
                                    <div><strong>평균 원가율</strong><span>조회 기간 평균 원가율은 <?= $formatFoodCostPercent($foodCostReportRate) ?>이며 기준 <?= $formatFoodCostPercent($foodCostReportThreshold) ?> <?= $foodCostReportRate >= $foodCostReportThreshold ? '이상입니다.' : '이하입니다.' ?></span></div>
                                    <div><strong>관리 대상</strong><span><?= h((string) (($foodCostReportWorstRow['product_name'] ?? '') ?: '-')) ?>의 원가율이 <?= $formatFoodCostPercent((float) ($foodCostReportWorstRow['current_rate'] ?? 0)) ?>로 가장 높습니다.</span></div>
                                    <div><strong>마진 기여</strong><span>추정 마진은 <?= number_format($foodCostReportMargin) ?>원이며, 원가 적용 매출 기준으로 산출했습니다.</span></div>
                                    <div><strong>확인 포인트</strong><span>원가율이 기준선을 넘는 메뉴는 판매가, 매입단가, 레시피 투입량을 우선 점검하세요.</span></div>
                                </div>
                            </section>
                        </div>

                        <section class="food-cost-detail-section">
                        <div class="employee-stats-detail-head food-cost-detail-summary-head">
                            <span class="employee-stats-detail-title">
                                <strong>식당별 원가율 상세</strong>
                                <small><?= h($foodCostDisplayRange) ?> · <?= h($foodCostRestaurant === 'all' ? '전체 식당' : $foodCostRestaurant) ?></small>
                            </span>
                        </div>
                        <?php foreach ($foodCostRows as $foodCostRow): ?>
                            <?php
                            $foodCostRestaurantName = (string) ($foodCostRow['restaurant_name'] ?? '');
                            $foodCostSalesAmount = (float) ($foodCostRow['sales_amount'] ?? 0);
                            $foodCostAmount = (float) ($foodCostRow['food_cost_amount'] ?? 0);
                            $foodCostRate = (float) ($foodCostRow['food_cost_rate'] ?? 0);
                            $foodCostBaseSales = (float) ($foodCostRow['food_cost_base_sales'] ?? 0);
                            $foodCostCoverageRate = $foodCostSalesAmount > 0 ? ($foodCostBaseSales / $foodCostSalesAmount * 100) : 0.0;
                            $foodCostProductRows = $foodCostProductRowsByRestaurant[$foodCostRestaurantName] ?? [];
                            ?>
                            <details class="food-cost-accordion">
                                <summary class="table-row food-cost-row">
                                    <span>
                                        <strong><?= h($foodCostRestaurantName !== '' ? $foodCostRestaurantName : '-') ?></strong>
                                    </span>
                                    <span>
                                        <strong><?= number_format($foodCostSalesAmount) ?>원</strong>
                                        <small><?= $foodCostSalesAmount > 0 ? '100%' : '0%' ?></small>
                                    </span>
                                    <span>
                                        <strong><?= number_format($foodCostAmount) ?>원</strong>
                                        <small><?= $formatFoodCostPercent($foodCostRate) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= $formatFoodCostPercent($foodCostRate) ?></strong>
                                        <small><?= number_format($foodCostAmount) ?>원</small>
                                    </span>
                                    <span>
                                        <strong><?= number_format($foodCostBaseSales) ?>원</strong>
                                        <small><?= $formatFoodCostPercent($foodCostCoverageRate) ?></small>
                                    </span>
                                    <span>
                                        <strong><?= number_format((int) ($foodCostRow['costed_product_count'] ?? 0)) ?>개</strong>
                                        <small><?= number_format((int) ($foodCostRow['sales_row_count'] ?? 0)) ?>건</small>
                                    </span>
                                </summary>
                                <div class="food-cost-detail-list">
                                    <div class="food-cost-detail-row food-cost-detail-head">
                                        <span>상품</span>
                                        <span>판매</span>
                                        <span>매출</span>
                                        <span>개당 판매가</span>
                                        <span>개당 원가</span>
                                        <span>적용 원가율</span>
                                        <span>추산 원가</span>
                                        <span>상태</span>
                                    </div>
                                    <?php foreach ($foodCostProductRows as $productCostRow): ?>
                                        <?php
                                        $productCostApplied = (bool) ($productCostRow['is_cost_applied'] ?? false);
                                        $productCostRate = (float) ($productCostRow['applied_cost_rate'] ?? 0);
                                        $productCostAmount = (float) ($productCostRow['food_cost_amount'] ?? 0);
                                        $productNetSales = (float) ($productCostRow['net_sales'] ?? 0);
                                        $productSalePrice = (float) ($productCostRow['sale_price'] ?? 0);
                                        $productPurchaseUnitPrice = (float) ($productCostRow['purchase_unit_price'] ?? 0);
                                        ?>
                                        <div class="food-cost-detail-row">
                                            <span>
                                                <strong><?= h((string) ($productCostRow['product_name'] ?: '-')) ?></strong>
                                                <small><?= h((string) ($productCostRow['product_code'] ?: '코드 없음')) ?></small>
                                            </span>
                                            <span>
                                                <strong><?= number_format((int) round((float) ($productCostRow['sales_quantity'] ?? 0))) ?></strong>
                                                <small><?= number_format((int) ($productCostRow['source_row_count'] ?? 0)) ?>건</small>
                                            </span>
                                            <span>
                                                <strong><?= number_format($productNetSales) ?>원</strong>
                                            </span>
                                            <span>
                                                <strong><?= number_format($productSalePrice) ?>원</strong>
                                            </span>
                                            <span>
                                                <strong><?= number_format($productPurchaseUnitPrice) ?>원</strong>
                                            </span>
                                            <span>
                                                <strong><?= $formatFoodCostPercent($productCostRate) ?></strong>
                                            </span>
                                            <span>
                                                <strong><?= number_format($productCostAmount) ?>원</strong>
                                            </span>
                                            <span>
                                                <em class="status-pill status-<?= $productCostApplied ? 'approved' : 'pending' ?>"><?= $productCostApplied ? '적용' : '미적용' ?></em>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$foodCostProductRows): ?>
                                        <div class="food-cost-detail-row food-cost-detail-empty">
                                            <span>
                                                <strong>상품별 판매 내역이 없습니다.</strong>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                        <?php if ($foodCostRows): ?>
                            <div class="table-row food-cost-row purchase-ledger-total-row">
                                <span>
                                    <strong>합계</strong>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($foodCostSummary['sales_amount'] ?? 0)) ?>원</strong>
                                    <small><?= (float) ($foodCostSummary['sales_amount'] ?? 0) > 0 ? '100%' : '0%' ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($foodCostSummary['food_cost_amount'] ?? 0)) ?>원</strong>
                                    <small><?= $formatFoodCostPercent((float) ($foodCostSummary['food_cost_rate'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong><?= $formatFoodCostPercent((float) ($foodCostSummary['food_cost_rate'] ?? 0)) ?></strong>
                                    <small><?= number_format((float) ($foodCostSummary['food_cost_amount'] ?? 0)) ?>원</small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($foodCostSummary['food_cost_base_sales'] ?? 0)) ?>원</strong>
                                    <small><?= $formatFoodCostPercent((float) ($foodCostSummary['food_cost_coverage_rate'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((int) ($foodCostSummary['costed_product_count'] ?? 0)) ?>개</strong>
                                    <small><?= number_format((int) ($foodCostSummary['sales_row_count'] ?? 0)) ?>건</small>
                                </span>
                            </div>
                        <?php endif; ?>
                        <?php if (!$foodCostRows): ?>
                            <div class="table-row">
                                <span>조회된 원가율 데이터가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>매출과 상품 원가 정보를 먼저 등록하면 추산됩니다.</span>
                                <span>-</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                        </section>
                    <?php elseif ($pageKey === 'profit'): ?>
                        <?php
                        $formatProfitPercent = static fn (float $value): string => rtrim(rtrim(number_format($value, 1), '0'), '.') . '%';
                        ?>
                        <?php foreach ($profitRows as $profitRow): ?>
                            <?php
                            $profitAmount = (float) ($profitRow['profit_amount'] ?? 0);
                            $profitRate = (float) ($profitRow['profit_rate'] ?? 0);
                            $salesAmount = (float) ($profitRow['sales_amount'] ?? 0);
                            ?>
                            <div class="table-row profit-row">
                                <span>
                                    <strong><?= h((string) ($profitRow['restaurant_name'] ?: '-')) ?></strong>
                                </span>
                                <span>
                                    <strong><?= number_format($salesAmount) ?>원</strong>
                                    <small><?= $salesAmount > 0 ? '100%' : '0%' ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($profitRow['food_cost_amount'] ?? 0)) ?>원</strong>
                                    <small><?= $formatProfitPercent((float) ($profitRow['food_cost_rate'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($profitRow['labor_cost_amount'] ?? 0)) ?>원</strong>
                                    <small><?= $formatProfitPercent((float) ($profitRow['labor_cost_rate'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($profitRow['expense_amount'] ?? 0)) ?>원</strong>
                                    <small><?= $formatProfitPercent((float) ($profitRow['expense_rate'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong class="<?= $profitAmount < 0 ? 'danger-text' : 'green' ?>"><?= number_format($profitAmount) ?>원</strong>
                                    <small><?= $formatProfitPercent($profitRate) ?></small>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($profitRows): ?>
                            <div class="table-row profit-row purchase-ledger-total-row">
                                <span>
                                    <strong>합계</strong>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($profitSummary['sales_amount'] ?? 0)) ?>원</strong>
                                    <small><?= (float) ($profitSummary['sales_amount'] ?? 0) > 0 ? '100%' : '0%' ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($profitSummary['food_cost_amount'] ?? 0)) ?>원</strong>
                                    <small><?= $formatProfitPercent((float) ($profitSummary['food_cost_rate'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($profitSummary['labor_cost_amount'] ?? 0)) ?>원</strong>
                                    <small><?= $formatProfitPercent((float) ($profitSummary['labor_cost_rate'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) ($profitSummary['expense_amount'] ?? 0)) ?>원</strong>
                                    <small><?= $formatProfitPercent((float) ($profitSummary['expense_rate'] ?? 0)) ?></small>
                                </span>
                                <span>
                                    <strong class="<?= (float) ($profitSummary['profit_amount'] ?? 0) < 0 ? 'danger-text' : 'green' ?>"><?= number_format((float) ($profitSummary['profit_amount'] ?? 0)) ?>원</strong>
                                    <small><?= $formatProfitPercent((float) ($profitSummary['profit_rate'] ?? 0)) ?></small>
                                </span>
                            </div>
                        <?php endif; ?>
                        <?php if (!$profitRows): ?>
                            <div class="table-row">
                                <span>조회된 손익 데이터가 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>매출, 인건비, 경비 자료를 먼저 등록하면 추산됩니다.</span>
                                <span>-</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'cashbook'): ?>
                        <?php foreach ($cashbookRows as $cashbookRow): ?>
                            <?php
                            $cashbookOrigin = (string) ($cashbookRow['record_origin'] ?? 'cashbook');
                            $cashbookSourceLabel = (string) ($cashbookRow['source_label'] ?? '현금출납');
                            $cashbookSourceMeta = $cashbookSourceLabel;
                            if ($cashbookOrigin === 'expense' && (string) ($cashbookRow['source_sheet'] ?? '') !== '') {
                                $cashbookSourceMeta .= ' · ' . (string) $cashbookRow['source_sheet'];
                                if ((int) ($cashbookRow['source_row'] ?? 0) > 0) {
                                    $cashbookSourceMeta .= ' ' . (int) $cashbookRow['source_row'] . '행';
                                }
                            }
                            $cashbookRowId = (int) ($cashbookRow['id'] ?? 0);
                            $cashbookIsExpenseRow = $cashbookOrigin === 'expense';
                            $cashbookEditUrl = $cashbookIsExpenseRow
                                ? '/?page=cashbook&edit_cashbook_expense=' . $cashbookRowId
                                : '/?page=cashbook&edit_cashbook=' . $cashbookRowId;
                            $cashbookDeleteAction = $cashbookIsExpenseRow ? 'expense_entry_delete' : 'cashbook_entry_delete';
                            $cashbookDeleteConfirm = $cashbookIsExpenseRow ? '경비 지출 기록을 삭제할까요?' : '현금출납 기록을 삭제할까요?';
                            $cashbookEntryDate = (string) ($cashbookRow['entry_date'] ?? '');
                            $cashbookEntryDateTimestamp = strtotime($cashbookEntryDate);
                            $cashbookEntryDateLabel = $cashbookEntryDateTimestamp ? date('m-d', $cashbookEntryDateTimestamp) : $cashbookEntryDate;
                            ?>
                            <div class="table-row cashbook-row">
                                <span>
                                    <strong title="<?= h($cashbookEntryDate) ?>"><?= h($cashbookEntryDateLabel) ?></strong>
                                    <em class="store-badge" title="<?= h((string) $cashbookRow['restaurant_name']) ?>"><?= h(restaurantBadgeLabel((string) $cashbookRow['restaurant_name'])) ?></em>
                                </span>
                                <span>
                                    <em class="status-pill status-<?= (string) $cashbookRow['transaction_type'] === 'in' ? 'approved' : 'ordered' ?>"><?= (string) $cashbookRow['transaction_type'] === 'in' ? '입금' : '출금' ?></em>
                                </span>
                                <span>
                                    <strong><?= h((string) ($cashbookRow['account_name'] ?: '계정 없음')) ?></strong>
                                    <?php if ($cashbookSourceLabel !== '엑셀'): ?>
                                        <em class="cashbook-source-badge cashbook-source-<?= h($cashbookOrigin) ?>" title="<?= h($cashbookSourceMeta) ?>"><?= h($cashbookSourceMeta) ?></em>
                                    <?php endif; ?>
                                    <?php if (expenseNormalizeAllocationPeriod((string) ($cashbookRow['allocation_period'] ?? 'once')) !== 'once'): ?>
                                        <em class="cashbook-source-badge cashbook-source-cashbook"><?= h(expenseAllocationLabel((string) ($cashbookRow['allocation_period'] ?? 'once'))) ?> 소분</em>
                                    <?php endif; ?>
                                </span>
                                <span>
                                    <strong><?= h((string) (($cashbookRow['memo'] ?? '') !== '' ? $cashbookRow['memo'] : '-')) ?></strong>
                                </span>
                                <span class="cashbook-amount-cell">
                                    <strong><?= number_format((float) $cashbookRow['amount']) ?>원</strong>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="<?= h($cashbookEditUrl) ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('<?= h($cashbookDeleteConfirm) ?>');">
                                        <input type="hidden" name="action" value="<?= h($cashbookDeleteAction) ?>">
                                        <?php if ($cashbookIsExpenseRow): ?>
                                            <input type="hidden" name="redirect_page" value="cashbook">
                                        <?php endif; ?>
                                        <input type="hidden" name="id" value="<?= $cashbookRowId ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                    <?php if ($cashbookIsExpenseRow): ?>
                                        <em class="cashbook-source-badge cashbook-source-<?= h($cashbookOrigin) ?>" title="<?= h($cashbookSourceMeta) ?>"><?= h($cashbookSourceLabel) ?></em>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($cashbookRows): ?>
                            <?php if ((float) ($cashbookSummary['total_in'] ?? 0) > 0): ?>
                                <div class="table-row cashbook-row cashbook-total-row">
                                    <span>
                                        <strong>입금합계</strong>
                                    </span>
                                    <span>
                                        <em class="status-pill status-approved">입금</em>
                                    </span>
                                    <span></span>
                                    <span></span>
                                    <span class="cashbook-amount-cell">
                                        <strong><?= number_format((float) ($cashbookSummary['total_in'] ?? 0)) ?>원</strong>
                                    </span>
                                    <span></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($cashbookAccountFilter === 'all' && (float) ($cashbookSummary['total_out'] ?? 0) > 0): ?>
                                <div class="table-row cashbook-row cashbook-total-row">
                                    <span>
                                        <strong>출금합계</strong>
                                    </span>
                                    <span>
                                        <em class="status-pill status-ordered">출금</em>
                                    </span>
                                    <span></span>
                                    <span></span>
                                    <span class="cashbook-amount-cell">
                                        <strong><?= number_format((float) ($cashbookSummary['total_out'] ?? 0)) ?>원</strong>
                                    </span>
                                    <span></span>
                                </div>
                            <?php endif; ?>
                            <div class="table-row cashbook-row cashbook-total-row">
                                <span>
                                    <strong>총합계</strong>
                                </span>
                                <span>
                                    <em class="status-pill status-approved">합계</em>
                                </span>
                                <span></span>
                                <span></span>
                                <span class="cashbook-amount-cell">
                                    <strong><?= number_format($cashbookBalance) ?>원</strong>
                                </span>
                                <span></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!$cashbookRows): ?>
                            <div class="table-row">
                                <span>등록된 현금출납 기록이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽 폼에서 기록하세요.</span>
                                <span>-</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'users'): ?>
                        <?php foreach ($userRows as $userRow): ?>
                            <div class="table-row user-row">
                                <span>
                                    <strong><?= h($userRow['name']) ?></strong>
                                    <small><?= h($userRow['username']) ?> · <?= h((string) ($userRow['email'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h($userRow['role_name']) ?> / <?= h($statusLabels[$userRow['status']] ?? $userRow['status']) ?></strong>
                                    <small><?= h((string) ($userRow['restaurant_name'] ?: '식당 미지정')) ?></small>
                                </span>
                                <span><?= h((string) ($userRow['phone'] ?: '-')) ?></span>
                                <span>
                                    <?= h((string) ($userRow['last_login_at'] ?: '-')) ?>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=users&edit=<?= (int) $userRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <?php if ((int) $userRow['id'] !== (int) $user['id']): ?>
                                        <form method="post" action="/" onsubmit="return confirm('회원을 삭제할까요?');">
                                            <input type="hidden" name="action" value="user_delete">
                                            <input type="hidden" name="id" value="<?= (int) $userRow['id'] ?>">
                                            <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$userRows): ?>
                            <div class="table-row">
                                <span>등록된 회원이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽 폼에서 첫 회원을 등록하세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'dashboard'): ?>
                        <?php foreach ($dashboardRows as $dashboardRow): ?>
                            <?php
                            $rowSales = (float) ($dashboardRow['sales_amount'] ?? 0);
                            $rowFoodCost = (float) ($dashboardRow['food_cost_amount'] ?? 0);
                            $rowLaborCost = (float) ($dashboardRow['labor_cost_amount'] ?? 0);
                            $rowExpense = (float) ($dashboardRow['expense_amount'] ?? 0);
                            $rowProfit = (float) ($dashboardRow['profit_amount'] ?? 0);
                            $rowProfitRate = (float) ($dashboardRow['profit_rate'] ?? 0);
                            ?>
                            <div class="table-row dashboard-row">
                                <span>
                                    <strong><?= h((string) ($dashboardRow['restaurant_name'] ?? '-')) ?></strong>
                                    <small><?= h($dashboardDisplayRange) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format($rowSales) ?>원</strong>
                                    <small><?= number_format((int) ($dashboardRow['sales_row_count'] ?? 0)) ?>건 반영</small>
                                </span>
                                <span>
                                    <strong><?= number_format($rowFoodCost + $rowLaborCost + $rowExpense) ?>원</strong>
                                    <small>원가 <?= number_format($rowFoodCost) ?> · 인건비 <?= number_format($rowLaborCost) ?> · 경비 <?= number_format($rowExpense) ?></small>
                                </span>
                                <span>
                                    <strong class="<?= $rowProfit < 0 ? 'negative' : 'positive' ?>"><?= number_format($rowProfit) ?>원</strong>
                                    <small>순익률 <?= rtrim(rtrim(number_format($rowProfitRate, 1), '0'), '.') ?>%</small>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$dashboardRows): ?>
                            <div class="table-row">
                                <span>집계할 매출 데이터가 없습니다.</span>
                                <span>-</span>
                                <span>엑셀 업로드에서 판매매출 자료를 먼저 등록해 주세요.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($pageKey === 'roles'): ?>
                        <?php foreach ($roleRows as $roleRow): ?>
                            <div class="table-row role-row">
                                <span>
                                    <strong><?= h($roleRow['name']) ?></strong>
                                    <small><?= h($roleRow['code']) ?> · <?= h((string) ($roleRow['description'] ?: '-')) ?></small>
                                </span>
                                <span><?= (int) $roleRow['level'] ?></span>
                                <span><?= (int) $roleRow['user_count'] ?>명</span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=roles&edit_role=<?= (int) $roleRow['id'] ?>&perm_role=<?= (int) $roleRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <?php if ($roleRow['code'] !== 'super_admin' && (int) $roleRow['user_count'] === 0): ?>
                                        <form method="post" action="/" onsubmit="return confirm('회원등급을 삭제할까요?');">
                                            <input type="hidden" name="action" value="role_delete">
                                            <input type="hidden" name="id" value="<?= (int) $roleRow['id'] ?>">
                                            <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$roleRows): ?>
                            <div class="table-row">
                                <span>등록된 회원등급이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>오른쪽 폼에서 등급을 추가하세요.</span>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php foreach ($page['tasks'] as $task): ?>
                            <div class="table-row">
                                <span><?= h($task) ?></span>
                                <span>설계중</span>
                                <span>데이터 구조 확정 후 연결</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if (!in_array($pageKey, $hrOperationalPages, true) && !in_array($pageKey, ['employee-stats', 'integrated-stats', 'sales-report', 'menu-report', 'profit', 'food-cost', 'labor-cost', 'expense-ratio'], true)): ?>
            <aside class="panel side-panel <?= $pageKey === 'schedule' ? 'schedule-side-panel' : '' ?> <?= $pageKey === 'products' ? 'product-tab-panel' . (($productMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?> <?= $pageKey === 'excel-imports' ? 'excel-upload-panel' . (($excelMobileActiveTab ?? 'history') !== 'history' ? ' is-active' : '') : '' ?> <?= $pageKey === 'employees' ? 'employee-tab-panel' . (($employeeMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?> <?= $pageKey === 'users' ? 'user-tab-panel' . (($userMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?> <?= $pageKey === 'roles' ? 'role-tab-panel' . (($roleMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?> <?= $pageKey === 'menu-management' ? 'menu-management-tab-panel' . (in_array(($menuManagementActiveTab ?? 'list'), ['group', 'menu'], true) ? ' is-active' : '') : '' ?> <?= $pageKey === 'codes' ? 'code-management-tab-panel' . (in_array(($codeManagementActiveTab ?? 'list'), ['group', 'code'], true) ? ' is-active' : '') : '' ?> <?= $pageKey === 'cost-history' ? 'cost-history-tab-panel' . (($costHistoryMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?> <?= $pageKey === 'signup-requests' ? 'signup-request-tab-panel' . (($signupRequestMobileActiveTab ?? 'list') === 'review' ? ' is-active' : '') : '' ?> <?= $pageKey === 'signup-requests' && empty($hasSignupRequestReviewTarget) ? 'empty-signup-review-panel' : '' ?> <?= $pageKey === 'vendors' ? 'vendor-tab-panel' . (($vendorMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?> <?= $pageKey === 'purchases' ? 'purchase-tab-panel' . (($purchaseMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?> <?= $pageKey === 'cashbook' ? 'cashbook-tab-panel' . (($cashbookMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?> <?= in_array($pageKey, ['expense', 'fixed-expense'], true) ? 'expense-tab-panel' . (($expenseMobileActiveTab ?? 'list') === 'form' ? ' is-active' : '') : '' ?>" <?= $pageKey === 'employees' ? 'id="employee-register-card"' : '' ?><?= $pageKey === 'products' ? ' data-product-tab-panel="form"' : '' ?><?= $pageKey === 'excel-imports' ? ' data-excel-upload-panel' : '' ?><?= $pageKey === 'employees' ? ' data-employee-tab-panel="form"' : '' ?><?= $pageKey === 'users' ? ' data-user-tab-panel="form"' : '' ?><?= $pageKey === 'roles' ? ' data-role-tab-panel="form"' : '' ?><?= $pageKey === 'menu-management' ? ' data-menu-management-tab-panel="group menu"' : '' ?><?= $pageKey === 'codes' ? ' data-code-management-tab-panel="group code"' : '' ?><?= $pageKey === 'cost-history' ? ' data-cost-history-tab-panel="form"' : '' ?><?= $pageKey === 'signup-requests' ? ' data-signup-request-tab-panel="review"' : '' ?><?= $pageKey === 'vendors' ? ' data-vendor-tab-panel="form"' : '' ?><?= $pageKey === 'purchases' ? ' data-purchase-tab-panel="form"' : '' ?><?= $pageKey === 'cashbook' ? ' data-cashbook-tab-panel="form"' : '' ?><?= in_array($pageKey, ['expense', 'fixed-expense'], true) ? ' data-expense-tab-panel="form"' : '' ?>>
                <?php if ($pageKey === 'dashboard'): ?>
                    <h2>최근 매출 업로드</h2>
                    <div class="dashboard-import-list">
                        <?php foreach ($dashboardRecentImports as $importRow): ?>
                            <a class="dashboard-import-item" href="/?page=daily-sales&sales_period=day&sales_date=<?= h((string) ($importRow['sales_date'] ?? '')) ?>&sales_restaurant=<?= h((string) ($importRow['restaurant_name'] ?? 'all')) ?>">
                                <span>
                                    <strong><?= h((string) ($importRow['restaurant_name'] ?? '-')) ?></strong>
                                    <small><?= h((string) ($importRow['sales_date'] ?? '-')) ?> · <?= number_format((int) ($importRow['row_count'] ?? 0)) ?>건</small>
                                </span>
                                <em><?= number_format((float) ($importRow['net_sales'] ?? 0)) ?>원</em>
                            </a>
                        <?php endforeach; ?>
                        <?php if (!$dashboardRecentImports): ?>
                            <div class="dashboard-empty">최근 업로드된 매출 자료가 없습니다.</div>
                        <?php endif; ?>
                    </div>

                    <h2 class="dashboard-side-heading">바로가기</h2>
                    <div class="dashboard-shortcuts">
                        <a href="/?page=daily-sales"><?= icon('receipt') ?><span>일일매출</span></a>
                        <a href="/?page=profit"><?= icon('chart') ?><span>손익관리</span></a>
                        <a href="/?page=food-cost"><?= icon('percent') ?><span>원가율</span></a>
                        <a href="/?page=excel-imports"><?= icon('file') ?><span>엑셀 업로드</span></a>
                    </div>
                <?php elseif ($pageKey === 'employee-stats'): ?>
                    <h2>통계 조건</h2>
                    <form class="admin-form employee-stats-filter-form" method="get" action="/" data-auto-submit-filter>
                        <input type="hidden" name="page" value="employee-stats">
                        <input type="hidden" name="hr_period" value="custom">
                        <label>
                            <span>업체</span>
                            <select name="hr_restaurant">
                                <option value="all" <?= $hrFilterRestaurant === 'all' ? 'selected' : '' ?>>전체 업체</option>
                                <?php foreach ($hrRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <option value="<?= h($restaurantName) ?>" <?= $hrFilterRestaurant === $restaurantName ? 'selected' : '' ?>><?= h($restaurantName) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label><span>시작일</span><input type="date" name="start_date" value="<?= h($hrFilterStartDate) ?>"></label>
                        <label><span>종료일</span><input type="date" name="end_date" value="<?= h($hrFilterEndDate) ?>"></label>
                        <div class="hr-period-tabs employee-stats-tabs" aria-label="기간 빠른 선택">
                            <a class="<?= $hrFilterMode === 'day' ? 'active' : '' ?>" href="<?= h($hrPeriodLinks['day'] ?? '#') ?>">일</a>
                            <a class="<?= $hrFilterMode === 'week' ? 'active' : '' ?>" href="<?= h($hrPeriodLinks['week'] ?? '#') ?>">주간</a>
                            <a class="<?= $hrFilterMode === 'month' ? 'active' : '' ?>" href="<?= h($hrPeriodLinks['month'] ?? '#') ?>">월</a>
                        </div>
                        <div class="form-actions">
                            <button type="submit"><?= icon('filter') ?><span>조회</span></button>
                            <a href="/?page=excel-imports"><?= icon('file') ?><span>엑셀업로드</span></a>
                        </div>
                    </form>

                    <section class="employee-stats-side-summary">
                        <h2>업체별 요약</h2>
                        <?php foreach ($employeeStatsRestaurantRows as $restaurantStatsRow): ?>
                            <div class="employee-stats-side-row">
                                <span>
                                    <strong><?= h((string) ($restaurantStatsRow['restaurant_name'] ?: '-')) ?></strong>
                                    <small><?= number_format((int) ($restaurantStatsRow['employee_count'] ?? 0)) ?>명 · <?= number_format((int) ($restaurantStatsRow['record_count'] ?? 0)) ?>건</small>
                                </span>
                                <span>
                                    <strong><?= h(hrFormatMinutes((int) ($restaurantStatsRow['total_minutes'] ?? 0))) ?></strong>
                                    <small><?= number_format((float) ($restaurantStatsRow['total_pay'] ?? 0)) ?>원</small>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$employeeStatsRestaurantRows): ?>
                            <div class="employee-stats-empty">업체별 요약이 없습니다.</div>
                        <?php endif; ?>
                    </section>
                <?php elseif ($pageKey === 'daily-sales'): ?>
                    <h2>POS 매출 등록</h2>
                    <form id="sales-import-form" class="admin-form sales-import-form" method="post" action="/" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="sales_import_upload">
                        <input type="hidden" name="sales_period" value="<?= h($salesPeriodMode) ?>">
                        <label>
                            <span>식당</span>
                            <?php $salesImportRestaurantValue = $salesSelectedRestaurant === 'all' || $salesSelectedRestaurant === '' ? '경주고기' : $salesSelectedRestaurant; ?>
                            <select name="restaurant_name" required>
                                <?php foreach ($salesRestaurantOptions as $restaurantOption): ?>
                                    <option value="<?= h((string) $restaurantOption) ?>" <?= $salesImportRestaurantValue === (string) $restaurantOption ? 'selected' : '' ?>><?= h((string) $restaurantOption) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="excel-file-dropzone" data-file-dropzone>
                            <input class="excel-file-input" type="file" name="sales_excel_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            <span class="excel-dropzone-icon"><?= icon('file') ?></span>
                            <span class="excel-dropzone-copy">
                                <strong>POS 상품별 매출 엑셀</strong>
                                <small data-file-name>선택된 파일 없음 · .xlsx만 가능</small>
                            </span>
                            <span class="excel-dropzone-badge">XLSX</span>
                        </label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="replace_same_day" value="1" checked>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">같은 날짜 데이터 교체</span>
                        </label>
                        <div class="form-actions">
                            <button type="submit"><?= icon('check') ?><span>등록</span></button>
                        </div>
                    </form>

                    <section class="sales-import-note">
                        <h2>조회 요약</h2>
                        <div class="sales-import-summary-row">
                            <span>매출</span>
                            <strong><?= number_format((float) ($salesSummary['net_sales'] ?? 0)) ?>원</strong>
                        </div>
                        <div class="sales-import-summary-row">
                            <span>할인액</span>
                            <strong><?= number_format((float) ($salesSummary['discount_amount'] ?? 0)) ?>원</strong>
                        </div>
                        <div class="sales-import-summary-row">
                            <span>할인전</span>
                            <strong><?= number_format((float) ($salesSummary['gross_sales'] ?? 0)) ?>원</strong>
                        </div>
                        <div class="sales-import-summary-row">
                            <span>판매수량</span>
                            <strong><?= number_format((float) ($salesSummary['total_quantity'] ?? 0)) ?>개</strong>
                        </div>
                        <div class="sales-import-summary-row">
                            <span>상품수</span>
                            <strong><?= number_format(count($salesProductRows)) ?>개</strong>
                        </div>
                        <small><?= h($salesSelectedRestaurant) ?> / <?= h($salesRangeSub ?: $salesSelectedDate) ?></small>
                    </section>
                <?php elseif ($pageKey === 'menu-sales'): ?>
                    <section class="sales-import-note">
                        <h2>판매 요약</h2>
                        <div class="sales-import-summary-row">
                            <span>매출</span>
                            <strong><?= number_format((float) ($salesSummary['net_sales'] ?? 0)) ?>원</strong>
                        </div>
                        <div class="sales-import-summary-row">
                            <span>판매수량</span>
                            <strong><?= number_format((float) ($salesSummary['total_quantity'] ?? 0)) ?>개</strong>
                        </div>
                        <div class="sales-import-summary-row">
                            <span>판매메뉴</span>
                            <strong><?= number_format(count($salesProductRows)) ?>개</strong>
                        </div>
                        <div class="sales-import-summary-row">
                            <span>할인액</span>
                            <strong><?= number_format((float) ($salesSummary['discount_amount'] ?? 0)) ?>원</strong>
                        </div>
                        <div class="sales-import-summary-row">
                            <span>부가세</span>
                            <strong><?= number_format((float) ($salesSummary['vat_amount'] ?? 0)) ?>원</strong>
                        </div>
                        <small><?= h($salesSelectedRestaurant === 'all' ? '전체 업체' : $salesSelectedRestaurant) ?> / <?= h($salesRangeSub ?: $salesSelectedDate) ?></small>
                    </section>
                <?php elseif ($pageKey === 'restaurants'): ?>
                    <?php
                    $restaurantForm = $editRestaurant ?: [
                        'id' => 0,
                        'code' => '',
                        'name' => '',
                        'business_no' => '',
                        'owner_name' => '',
                        'phone' => '',
                        'address' => '',
                        'memo' => '',
                        'status' => 'active',
                        'sort_order' => ((count($restaurantListRows) + 1) * 10),
                    ];
                    ?>
                    <h2><?= $editRestaurant ? '식당 수정' : '식당 등록' ?></h2>
                    <form id="restaurant-save-form" class="admin-form restaurant-save-form" method="post" action="/">
                        <input type="hidden" name="action" value="restaurant_save">
                        <input type="hidden" name="id" value="<?= (int) ($restaurantForm['id'] ?? 0) ?>">

                        <label>
                            <span>식당코드</span>
                            <input type="text" name="code" value="<?= h((string) ($restaurantForm['code'] ?? '')) ?>" placeholder="예: gyeongju_gogi" required>
                        </label>
                        <label>
                            <span>식당명</span>
                            <input type="text" name="name" value="<?= h((string) ($restaurantForm['name'] ?? '')) ?>" placeholder="예: 경주고기" required>
                        </label>
                        <label>
                            <span>사업자번호</span>
                            <input type="text" name="business_no" value="<?= h((string) ($restaurantForm['business_no'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>대표자</span>
                            <input type="text" name="owner_name" value="<?= h((string) ($restaurantForm['owner_name'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>연락처</span>
                            <input type="text" name="phone" value="<?= h((string) ($restaurantForm['phone'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>상태</span>
                            <select name="status">
                                <?php foreach ($restaurantStatusLabels as $statusCode => $statusLabel): ?>
                                    <option value="<?= h($statusCode) ?>" <?= (string) ($restaurantForm['status'] ?? 'active') === $statusCode ? 'selected' : '' ?>>
                                        <?= h($statusLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>정렬</span>
                            <input type="number" name="sort_order" value="<?= (int) ($restaurantForm['sort_order'] ?? 0) ?>">
                        </label>
                        <label>
                            <span>주소</span>
                            <input type="text" name="address" value="<?= h((string) ($restaurantForm['address'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>메모</span>
                            <textarea name="memo" rows="3"><?= h((string) ($restaurantForm['memo'] ?? '')) ?></textarea>
                        </label>
                    </form>
                    <div class="form-actions restaurant-form-actions">
                        <button type="submit" form="restaurant-save-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editRestaurant): ?>
                            <a href="/?page=restaurants">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('식당을 삭제할까요?');">
                                <input type="hidden" name="action" value="restaurant_delete">
                                <input type="hidden" name="id" value="<?= (int) $editRestaurant['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>식당 삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif ($pageKey === 'restaurant-settings'): ?>
                    <?php
                    $settingForm = $editRestaurantSetting ?: [
                        'restaurant_id' => (int) ($restaurantSettingRows[0]['restaurant_id'] ?? 0),
                        'open_time' => '10:00:00',
                        'close_time' => '22:00:00',
                        'close_deadline_time' => '23:00:00',
                        'tax_rate' => '10.00',
                        'service_rate' => '0.00',
                        'cash_enabled' => 1,
                        'card_enabled' => 1,
                        'transfer_enabled' => 1,
                        'easy_pay_enabled' => 1,
                        'delivery_enabled' => 0,
                        'takeout_enabled' => 1,
                        'auto_close_enabled' => 0,
                        'stock_deduct_enabled' => 1,
                        'memo' => '',
                    ];
                    ?>
                    <h2>식당별 설정</h2>
                    <?php if ($restaurantSettingRows): ?>
                        <form id="restaurant-settings-form" class="admin-form restaurant-settings-form" method="post" action="/">
                            <input type="hidden" name="action" value="restaurant_settings_save">

                            <label>
                                <span>식당</span>
                                <select name="restaurant_id" required>
                                    <?php foreach ($restaurantSettingRows as $settingRow): ?>
                                        <option value="<?= (int) $settingRow['restaurant_id'] ?>" <?= (int) $settingForm['restaurant_id'] === (int) $settingRow['restaurant_id'] ? 'selected' : '' ?>>
                                            <?= h((string) $settingRow['restaurant_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                <span>영업시작</span>
                                <input type="time" name="open_time" value="<?= h(substr((string) ($settingForm['open_time'] ?? '10:00:00'), 0, 5)) ?>" required>
                            </label>
                            <label>
                                <span>영업종료</span>
                                <input type="time" name="close_time" value="<?= h(substr((string) ($settingForm['close_time'] ?? '22:00:00'), 0, 5)) ?>" required>
                            </label>
                            <label>
                                <span>마감기준</span>
                                <input type="time" name="close_deadline_time" value="<?= h(substr((string) ($settingForm['close_deadline_time'] ?? '23:00:00'), 0, 5)) ?>" required>
                            </label>
                            <label>
                                <span>부가세율</span>
                                <input type="number" name="tax_rate" min="0" max="100" step="0.01" value="<?= h((string) ($settingForm['tax_rate'] ?? '10.00')) ?>">
                            </label>
                            <label>
                                <span>봉사료율</span>
                                <input type="number" name="service_rate" min="0" max="100" step="0.01" value="<?= h((string) ($settingForm['service_rate'] ?? '0.00')) ?>">
                            </label>

                            <fieldset class="setting-switches">
                                <legend>결제수단</legend>
                                <?php foreach ($restaurantPaymentLabels as $paymentKey => $paymentLabel): ?>
                                    <label class="switch-control">
                                        <input type="checkbox" name="<?= h($paymentKey) ?>" value="1" <?= (int) ($settingForm[$paymentKey] ?? 0) === 1 ? 'checked' : '' ?>>
                                        <span class="switch-track" aria-hidden="true"></span>
                                        <span class="switch-text"><?= h($paymentLabel) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>

                            <fieldset class="setting-switches">
                                <legend>운영옵션</legend>
                                <?php foreach ($restaurantSettingOptionLabels as $optionKey => $optionLabel): ?>
                                    <label class="switch-control">
                                        <input type="checkbox" name="<?= h($optionKey) ?>" value="1" <?= (int) ($settingForm[$optionKey] ?? 0) === 1 ? 'checked' : '' ?>>
                                        <span class="switch-track" aria-hidden="true"></span>
                                        <span class="switch-text"><?= h($optionLabel) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>

                            <label>
                                <span>메모</span>
                                <textarea name="memo" rows="3"><?= h((string) ($settingForm['memo'] ?? '')) ?></textarea>
                            </label>
                        </form>
                        <div class="form-actions restaurant-settings-actions">
                            <button type="submit" form="restaurant-settings-form"><?= icon('check') ?><span>설정 저장</span></button>
                            <a href="/?page=restaurants">식당 등록</a>
                        </div>
                    <?php else: ?>
                        <ol>
                            <li>먼저 식당 등록 화면에서 식당을 추가하세요.</li>
                            <li>식당이 등록되면 기본 설정이 자동으로 생성됩니다.</li>
                        </ol>
                    <?php endif; ?>
                <?php elseif ($pageKey === 'menu-management'): ?>
                    <?php
                    $groupForm = $editMenuGroup ?: [
                        'id' => 0,
                        'code' => '',
                        'label' => '',
                        'sort_order' => ((count($menuGroupRows) + 1) * 10),
                        'min_role_level' => 0,
                        'is_active' => 1,
                    ];
                    $menuForm = $editMenu ?: [
                        'id' => 0,
                        'group_id' => (int) ($menuGroupRows[0]['id'] ?? 0),
                        'page_key' => '',
                        'label' => '',
                        'badge' => '',
                        'icon' => 'menu',
                        'title' => '',
                        'summary' => '',
                        'cards_json' => '[]',
                        'tasks_json' => '[]',
                        'sort_order' => 10,
                        'min_role_level' => 0,
                        'is_active' => 1,
                    ];
                    $groupMenuCount = 0;
                    if ($editMenuGroup) {
                        foreach ($menuGroupRows as $groupRow) {
                            if ((int) $groupRow['id'] === (int) $editMenuGroup['id']) {
                                $groupMenuCount = (int) $groupRow['menu_count'];
                                break;
                            }
                        }
                    }
                    $cardItems = json_decode((string) ($menuForm['cards_json'] ?? '[]'), true) ?: [];
                    $taskItems = json_decode((string) ($menuForm['tasks_json'] ?? '[]'), true) ?: [];
                    $iconOptions = ['menu', 'chart', 'store', 'settings', 'calendar', 'table', 'users', 'clock', 'clipboard', 'wallet', 'receipt', 'credit-card', 'utensils', 'tag', 'percent', 'package', 'boxes', 'truck', 'database', 'file', 'shield', 'code'];
                    ?>
                    <section class="menu-editor-section menu-management-tab-panel<?= (($menuManagementActiveTab ?? 'list') === 'group' ? ' is-active' : '') ?>" data-menu-management-tab-panel="group">
                        <form id="menu-group-form" class="admin-form menu-group-form" method="post" action="/">
                            <input type="hidden" name="action" value="menu_group_save">
                            <input type="hidden" name="id" value="<?= (int) ($groupForm['id'] ?? 0) ?>">
                            <div class="menu-editor-head">
                                <h2><?= $editMenuGroup ? '메뉴그룹 수정' : '메뉴그룹 추가' ?></h2>
                                <div class="form-actions menu-editor-actions">
                                    <button type="submit"><?= icon('check') ?><span>그룹 저장</span></button>
                                    <?php if ($editMenuGroup): ?>
                                        <a href="/?page=menu-management">그룹 신규</a>
                                        <?php if ($groupMenuCount === 0): ?>
                                            <button class="danger-action" type="submit" form="menu-group-delete-form"><?= icon('alert') ?><span>그룹 삭제</span></button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <label>
                                <span>그룹코드</span>
                                <input type="text" name="code" value="<?= h((string) ($groupForm['code'] ?? '')) ?>" placeholder="예: group_purchase" required>
                            </label>
                            <label>
                                <span>그룹명</span>
                                <input type="text" name="label" value="<?= h((string) ($groupForm['label'] ?? '')) ?>" required>
                            </label>
                            <label>
                                <span>정렬</span>
                                <input type="number" name="sort_order" value="<?= (int) ($groupForm['sort_order'] ?? 0) ?>">
                            </label>
                            <label>
                                <span>최소레벨</span>
                                <input type="number" name="min_role_level" min="0" max="100" value="<?= (int) ($groupForm['min_role_level'] ?? 0) ?>">
                            </label>
                            <label class="switch-control form-switch">
                                <input type="checkbox" name="is_active" value="1" <?= (int) ($groupForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                                <span class="switch-track" aria-hidden="true"></span>
                                <span class="switch-text">사용</span>
                            </label>
                        </form>
                        <?php if ($editMenuGroup && $groupMenuCount === 0): ?>
                            <form id="menu-group-delete-form" class="hidden-action-form" method="post" action="/" onsubmit="return confirm('메뉴그룹을 삭제할까요?');">
                                <input type="hidden" name="action" value="menu_group_delete">
                                <input type="hidden" name="id" value="<?= (int) $editMenuGroup['id'] ?>">
                            </form>
                        <?php endif; ?>
                    </section>

                    <section class="menu-editor-section menu-management-tab-panel<?= (($menuManagementActiveTab ?? 'list') === 'menu' ? ' is-active' : '') ?>" data-menu-management-tab-panel="menu">
                        <form id="menu-item-form" class="admin-form menu-item-form" method="post" action="/">
                            <input type="hidden" name="action" value="menu_save">
                            <input type="hidden" name="id" value="<?= (int) ($menuForm['id'] ?? 0) ?>">
                            <div class="menu-editor-head">
                                <h2><?= $editMenu ? '메뉴 수정' : '메뉴 추가' ?></h2>
                                <div class="form-actions menu-editor-actions">
                                    <button type="submit"><?= icon('check') ?><span>메뉴 저장</span></button>
                                    <?php if ($editMenu): ?>
                                        <a href="/?page=menu-management">메뉴 신규</a>
                                        <?php if (!in_array((string) $editMenu['page_key'], ['dashboard', 'menu-management'], true)): ?>
                                            <button class="danger-action" type="submit" form="menu-delete-form"><?= icon('alert') ?><span>메뉴 삭제</span></button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <label>
                                <span>메뉴그룹</span>
                                <select name="group_id" required>
                                    <?php foreach ($menuGroupRows as $groupRow): ?>
                                        <option value="<?= (int) $groupRow['id'] ?>" <?= (int) ($menuForm['group_id'] ?? 0) === (int) $groupRow['id'] ? 'selected' : '' ?>>
                                            <?= h((string) $groupRow['label']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                <span>페이지키</span>
                                <input type="text" name="page_key" value="<?= h((string) ($menuForm['page_key'] ?? '')) ?>" placeholder="예: purchase-plan" required>
                            </label>
                            <label>
                                <span>메뉴명</span>
                                <input type="text" name="label" value="<?= h((string) ($menuForm['label'] ?? '')) ?>" required>
                            </label>
                            <label>
                                <span>배지</span>
                                <input type="text" name="badge" value="<?= h((string) ($menuForm['badge'] ?? '')) ?>" placeholder="예: BUY">
                            </label>
                            <label>
                                <span>아이콘</span>
                                <select name="icon">
                                    <?php foreach ($iconOptions as $iconOption): ?>
                                        <option value="<?= h($iconOption) ?>" <?= (string) ($menuForm['icon'] ?? 'menu') === $iconOption ? 'selected' : '' ?>><?= h($iconOption) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                <span>화면명</span>
                                <input type="text" name="title" value="<?= h((string) ($menuForm['title'] ?? '')) ?>" required>
                            </label>
                            <label>
                                <span>정렬</span>
                                <input type="number" name="sort_order" value="<?= (int) ($menuForm['sort_order'] ?? 0) ?>">
                            </label>
                            <label>
                                <span>최소레벨</span>
                                <input type="number" name="min_role_level" min="0" max="100" value="<?= (int) ($menuForm['min_role_level'] ?? 0) ?>">
                            </label>
                            <label>
                                <span>요약</span>
                                <textarea name="summary" rows="2"><?= h((string) ($menuForm['summary'] ?? '')) ?></textarea>
                            </label>
                            <label>
                                <span>상단카드</span>
                                <textarea name="cards" rows="3" placeholder="한 줄에 하나씩 입력"><?= h(implode("\n", array_map('strval', $cardItems))) ?></textarea>
                            </label>
                            <label>
                                <span>작업항목</span>
                                <textarea name="tasks" rows="3" placeholder="한 줄에 하나씩 입력"><?= h(implode("\n", array_map('strval', $taskItems))) ?></textarea>
                            </label>
                            <label class="switch-control form-switch">
                                <input type="checkbox" name="is_active" value="1" <?= (int) ($menuForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                                <span class="switch-track" aria-hidden="true"></span>
                                <span class="switch-text">사용</span>
                            </label>
                        </form>
                        <?php if ($editMenu && !in_array((string) $editMenu['page_key'], ['dashboard', 'menu-management'], true)): ?>
                            <form id="menu-delete-form" class="hidden-action-form" method="post" action="/" onsubmit="return confirm('메뉴를 삭제할까요?');">
                                <input type="hidden" name="action" value="menu_delete">
                                <input type="hidden" name="id" value="<?= (int) $editMenu['id'] ?>">
                            </form>
                        <?php endif; ?>
                    </section>
                <?php elseif ($pageKey === 'codes'): ?>
                    <?php
                    $codeGroupForm = $editCodeGroup ?: [
                        'id' => 0,
                        'group_code' => '',
                        'group_name' => '',
                        'description' => '',
                        'sort_order' => ((count($codeGroupRows) + 1) * 10),
                        'is_active' => 1,
                    ];
                    $codeForm = $editCode ?: [
                        'id' => 0,
                        'group_id' => (int) ($codeGroupRows[0]['id'] ?? 0),
                        'code' => '',
                        'code_name' => '',
                        'code_value' => '',
                        'description' => '',
                        'sort_order' => 10,
                        'is_active' => 1,
                    ];
                    ?>
                    <section class="menu-editor-section code-editor-section code-management-tab-panel<?= (($codeManagementActiveTab ?? 'list') === 'group' ? ' is-active' : '') ?>" data-code-management-tab-panel="group">
                        <form id="code-group-form" class="admin-form code-group-form" method="post" action="/">
                            <input type="hidden" name="action" value="code_group_save">
                            <input type="hidden" name="id" value="<?= (int) ($codeGroupForm['id'] ?? 0) ?>">
                            <div class="menu-editor-head">
                                <h2><?= $editCodeGroup ? '코드그룹 수정' : '코드그룹 추가' ?></h2>
                                <div class="form-actions menu-editor-actions">
                                    <button type="submit"><?= icon('check') ?><span>그룹 저장</span></button>
                                    <?php if ($editCodeGroup): ?>
                                        <a href="/?page=codes">그룹 신규</a>
                                        <button class="danger-action" type="submit" form="code-group-delete-form"><?= icon('alert') ?><span>그룹 삭제</span></button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <label>
                                <span>그룹코드</span>
                                <input type="text" name="group_code" value="<?= h((string) ($codeGroupForm['group_code'] ?? '')) ?>" placeholder="예: purchase_status" required>
                            </label>
                            <label>
                                <span>그룹명</span>
                                <input type="text" name="group_name" value="<?= h((string) ($codeGroupForm['group_name'] ?? '')) ?>" required>
                            </label>
                            <label>
                                <span>정렬</span>
                                <input type="number" name="sort_order" value="<?= (int) ($codeGroupForm['sort_order'] ?? 0) ?>">
                            </label>
                            <label>
                                <span>설명</span>
                                <input type="text" name="description" value="<?= h((string) ($codeGroupForm['description'] ?? '')) ?>">
                            </label>
                            <label class="switch-control form-switch">
                                <input type="checkbox" name="is_active" value="1" <?= (int) ($codeGroupForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                                <span class="switch-track" aria-hidden="true"></span>
                                <span class="switch-text">사용</span>
                            </label>
                        </form>
                        <?php if ($editCodeGroup): ?>
                            <form id="code-group-delete-form" class="hidden-action-form" method="post" action="/" onsubmit="return confirm('공통코드 그룹과 상세코드를 삭제할까요?');">
                                <input type="hidden" name="action" value="code_group_delete">
                                <input type="hidden" name="id" value="<?= (int) $editCodeGroup['id'] ?>">
                            </form>
                        <?php endif; ?>
                    </section>

                    <section class="menu-editor-section code-editor-section code-management-tab-panel<?= (($codeManagementActiveTab ?? 'list') === 'code' ? ' is-active' : '') ?>" data-code-management-tab-panel="code">
                        <form id="code-item-form" class="admin-form code-item-form" method="post" action="/">
                            <input type="hidden" name="action" value="code_save">
                            <input type="hidden" name="id" value="<?= (int) ($codeForm['id'] ?? 0) ?>">
                            <div class="menu-editor-head">
                                <h2><?= $editCode ? '상세코드 수정' : '상세코드 추가' ?></h2>
                                <div class="form-actions menu-editor-actions">
                                    <button type="submit"><?= icon('check') ?><span>코드 저장</span></button>
                                    <?php if ($editCode): ?>
                                        <a href="/?page=codes">코드 신규</a>
                                        <button class="danger-action" type="submit" form="code-delete-form"><?= icon('alert') ?><span>코드 삭제</span></button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <label>
                                <span>코드그룹</span>
                                <select name="group_id" required>
                                    <?php foreach ($codeGroupRows as $groupRow): ?>
                                        <option value="<?= (int) $groupRow['id'] ?>" <?= (int) ($codeForm['group_id'] ?? 0) === (int) $groupRow['id'] ? 'selected' : '' ?>>
                                            <?= h((string) $groupRow['group_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                <span>코드</span>
                                <input type="text" name="code" value="<?= h((string) ($codeForm['code'] ?? '')) ?>" placeholder="예: requested" required>
                            </label>
                            <label>
                                <span>코드명</span>
                                <input type="text" name="code_name" value="<?= h((string) ($codeForm['code_name'] ?? '')) ?>" required>
                            </label>
                            <label>
                                <span>값</span>
                                <input type="text" name="code_value" value="<?= h((string) ($codeForm['code_value'] ?? '')) ?>" placeholder="필요 시 별도 값">
                            </label>
                            <label>
                                <span>정렬</span>
                                <input type="number" name="sort_order" value="<?= (int) ($codeForm['sort_order'] ?? 0) ?>">
                            </label>
                            <label>
                                <span>설명</span>
                                <input type="text" name="description" value="<?= h((string) ($codeForm['description'] ?? '')) ?>">
                            </label>
                            <label class="switch-control form-switch">
                                <input type="checkbox" name="is_active" value="1" <?= (int) ($codeForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                                <span class="switch-track" aria-hidden="true"></span>
                                <span class="switch-text">사용</span>
                            </label>
                        </form>
                        <?php if ($editCode): ?>
                            <form id="code-delete-form" class="hidden-action-form" method="post" action="/" onsubmit="return confirm('공통코드를 삭제할까요?');">
                                <input type="hidden" name="action" value="code_delete">
                                <input type="hidden" name="id" value="<?= (int) $editCode['id'] ?>">
                            </form>
                        <?php endif; ?>
                    </section>
                <?php elseif ($pageKey === 'signup-requests'): ?>
                    <?php
                    $selectedSignupRequest = $reviewSignupRequest ?: ($signupRequestRows[0] ?? null);
                    $requestedRoleCode = (string) ($selectedSignupRequest['requested_role_code'] ?? 'employee');
                    $signupInitialPassword = '';
                    if ($selectedSignupRequest) {
                        $signupCreatedDigits = preg_replace('/\D+/', '', substr((string) ($selectedSignupRequest['created_at'] ?? date('Y-m-d')), 0, 10));
                        $signupInitialPassword = 'gj' . substr($signupCreatedDigits !== '' ? $signupCreatedDigits : date('Ymd'), 2) . str_pad((string) ((int) $selectedSignupRequest['id'] % 10000), 4, '0', STR_PAD_LEFT) . '!';
                    }
                    $defaultRoleId = 0;
                    foreach ($roleRows as $roleRow) {
                        if ((string) $roleRow['code'] === $requestedRoleCode) {
                            $defaultRoleId = (int) $roleRow['id'];
                            break;
                        }
                    }
                    ?>
                    <?php if ($selectedSignupRequest): ?>
                        <h2>가입신청 검토</h2>
                        <div class="review-summary">
                            <strong><?= h((string) $selectedSignupRequest['name']) ?></strong>
                            <span><?= h((string) $selectedSignupRequest['username']) ?> · <?= h((string) ($selectedSignupRequest['created_at'] ?? '')) ?></span>
                            <em class="status-pill status-<?= h((string) $selectedSignupRequest['status']) ?>">
                                <?= h($signupRequestStatusLabels[$selectedSignupRequest['status']] ?? (string) $selectedSignupRequest['status']) ?>
                            </em>
                        </div>
                        <dl class="detail-list">
                            <div>
                                <dt>요청등급</dt>
                                <dd><?= h($requestedRoleCode === 'admin' ? '관리자' : '직원') ?></dd>
                            </div>
                            <div>
                                <dt>근무식당</dt>
                                <dd><?= h((string) ($selectedSignupRequest['restaurant_name'] ?: '식당 미지정')) ?></dd>
                            </div>
                            <div>
                                <dt>연락처</dt>
                                <dd><?= h((string) ($selectedSignupRequest['phone'] ?: '-')) ?></dd>
                            </div>
                            <div>
                                <dt>이메일</dt>
                                <dd><?= h((string) ($selectedSignupRequest['email'] ?: '-')) ?></dd>
                            </div>
                            <div>
                                <dt>신청내용</dt>
                                <dd><?= h((string) ($selectedSignupRequest['memo'] ?: '-')) ?></dd>
                            </div>
                            <?php if (($selectedSignupRequest['reviewed_at'] ?? '') !== ''): ?>
                                <div>
                                    <dt>처리자</dt>
                                    <dd><?= h((string) ($selectedSignupRequest['reviewer_name'] ?: '-')) ?> · <?= h((string) $selectedSignupRequest['reviewed_at']) ?></dd>
                                </div>
                            <?php endif; ?>
                        </dl>

                        <?php if ((string) $selectedSignupRequest['status'] === 'pending'): ?>
                            <form class="admin-form signup-review-form" method="post" action="/">
                                <input type="hidden" name="action" value="signup_request_review">
                                <input type="hidden" name="id" value="<?= (int) $selectedSignupRequest['id'] ?>">
                                <label>
                                    <span>승인등급</span>
                                    <select name="role_id">
                                        <?php foreach ($roleRows as $roleRow): ?>
                                            <option value="<?= (int) $roleRow['id'] ?>" <?= (int) $roleRow['id'] === $defaultRoleId ? 'selected' : '' ?>>
                                                <?= h($roleRow['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label>
                                    <span>초기 비밀번호</span>
                                    <input type="text" name="initial_password" value="<?= h($signupInitialPassword) ?>">
                                </label>
                                <div class="form-actions signup-review-actions">
                                    <button type="submit" name="decision" value="approved"><?= icon('check') ?><span>승인</span></button>
                                    <button class="danger-action" type="submit" name="decision" value="rejected" formnovalidate><?= icon('alert') ?><span>반려</span></button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="notice ok compact-notice">
                                <?= icon('check') ?>
                                <span>이미 처리된 가입신청입니다.</span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php elseif ($pageKey === 'hr-settings'): ?>
                    <h2>인사관리 설정</h2>
                    <form id="hr-settings-form" class="admin-form hr-settings-form" method="post" action="/">
                        <input type="hidden" name="action" value="hr_settings_save">
                        <label>
                            <span>수당/공제 적용일</span>
                            <input type="date" name="allowance_effective_date" value="<?= h(date('Y-m-d')) ?>" required>
                        </label>
                        <label>
                            <span>이력 메모</span>
                            <input type="text" name="allowance_history_memo" maxlength="500" placeholder="예: 7월부터 공제항목 사용">
                        </label>
                        <?php foreach ($hrSettingRowsByGroup as $groupKey => $groupSettings): ?>
                            <?php
                            $enabledInGroup = 0;
                            foreach ($groupSettings as $settingRow) {
                                $enabledInGroup += (int) $settingRow['is_enabled'] === 1 ? 1 : 0;
                            }
                            ?>
                            <details class="hr-setting-accordion-item hr-setting-form-accordion">
                                <summary>
                                    <span>
                                        <strong><?= h($hrSettingGroupLabels[$groupKey] ?? (string) $groupKey) ?></strong>
                                        <small><?= number_format($enabledInGroup) ?> / <?= number_format(count($groupSettings)) ?>개 사용</small>
                                    </span>
                                    <span class="accordion-mark" aria-hidden="true"></span>
                                </summary>
                                <div class="hr-setting-accordion-body hr-setting-form-body">
                                    <?php foreach ($groupSettings as $settingRow): ?>
                                        <label class="switch-control">
                                            <input type="checkbox" name="enabled[<?= h((string) $settingRow['setting_key']) ?>]" value="1" <?= (int) $settingRow['is_enabled'] === 1 ? 'checked' : '' ?>>
                                            <span class="switch-track" aria-hidden="true"></span>
                                            <span class="switch-text">
                                                <strong><?= h((string) $settingRow['label']) ?></strong>
                                                <small><?= h((string) $settingRow['description']) ?></small>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </form>
                    <div class="form-actions hr-settings-actions">
                        <button type="submit" form="hr-settings-form"><?= icon('check') ?><span>설정 저장</span></button>
                    </div>
                    <?php if (false): ?>
                    <?php
                    $payPresetForm = $editHrPayPreset ?: [
                        'id' => 0,
                        'preset_name' => '',
                        'employment_type' => 'part_time',
                        'salary_type' => 'hourly',
                        'hourly_wage' => '13000',
                        'weekly_salary' => '0',
                        'daily_salary' => '0',
                        'monthly_salary' => '0',
                        'allowance_name' => '',
                        'allowance_amount' => '0',
                        'memo' => '',
                        'sort_order' => '0',
                        'is_active' => 1,
                    ];
                    ?>
                    <h2><?= $editHrPayPreset ? '급여 프리셋 수정' : '급여 프리셋 등록' ?></h2>
                    <form id="hr-pay-preset-form" class="admin-form hr-pay-preset-form" method="post" action="/">
                        <input type="hidden" name="action" value="hr_pay_preset_save">
                        <input type="hidden" name="id" value="<?= (int) ($payPresetForm['id'] ?? 0) ?>">
                        <label>
                            <span>프리셋명</span>
                            <input type="text" name="preset_name" value="<?= h((string) ($payPresetForm['preset_name'] ?? '')) ?>" placeholder="예: 평일 홀 시급" required>
                        </label>
                        <label>
                            <span>고용형태</span>
                            <select name="employment_type">
                                <?php foreach ($employeeTypeLabels as $typeCode => $typeLabel): ?>
                                    <option value="<?= h((string) $typeCode) ?>" <?= (string) ($payPresetForm['employment_type'] ?? '') === (string) $typeCode ? 'selected' : '' ?>><?= h((string) $typeLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>급여유형</span>
                            <select name="salary_type">
                                <?php foreach ($employeeSalaryTypeLabels as $salaryCode => $salaryLabel): ?>
                                    <option value="<?= h((string) $salaryCode) ?>" <?= (string) ($payPresetForm['salary_type'] ?? '') === (string) $salaryCode ? 'selected' : '' ?>><?= h((string) $salaryLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>시급</span>
                            <input type="number" name="hourly_wage" min="0" step="1" value="<?= h((string) ($payPresetForm['hourly_wage'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>주급</span>
                            <input type="number" name="weekly_salary" min="0" step="1" value="<?= h((string) ($payPresetForm['weekly_salary'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>일급</span>
                            <input type="number" name="daily_salary" min="0" step="1" value="<?= h((string) ($payPresetForm['daily_salary'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>월급</span>
                            <input type="number" name="monthly_salary" min="0" step="1" value="<?= h((string) ($payPresetForm['monthly_salary'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>수당명</span>
                            <input type="text" name="allowance_name" value="<?= h((string) ($payPresetForm['allowance_name'] ?? '')) ?>" placeholder="주휴수당, 식대 등">
                        </label>
                        <label>
                            <span>수당금액</span>
                            <input type="number" name="allowance_amount" min="0" step="1" value="<?= h((string) ($payPresetForm['allowance_amount'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>정렬</span>
                            <input type="number" name="sort_order" value="<?= (int) ($payPresetForm['sort_order'] ?? 0) ?>">
                        </label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="is_active" value="1" <?= (int) ($payPresetForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">사용</span>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($payPresetForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions hr-pay-preset-actions">
                        <button type="submit" form="hr-pay-preset-form"><?= icon('check') ?><span>프리셋 저장</span></button>
                        <?php if ($editHrPayPreset): ?>
                            <a href="/?page=hr-settings">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('급여 프리셋을 삭제할까요?');">
                                <input type="hidden" name="action" value="hr_pay_preset_delete">
                                <input type="hidden" name="id" value="<?= (int) $editHrPayPreset['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="pay-preset-list">
                        <?php foreach ($hrPayPresetRows as $presetRow): ?>
                            <div class="pay-preset-row">
                                <span>
                                    <strong><?= h((string) $presetRow['preset_name']) ?></strong>
                                    <small><?= h($employeeTypeLabels[$presetRow['employment_type']] ?? (string) $presetRow['employment_type']) ?> / <?= h($employeeSalaryTypeLabels[$presetRow['salary_type']] ?? (string) $presetRow['salary_type']) ?></small>
                                </span>
                                <span>
                                    <strong>시 <?= number_format((float) $presetRow['hourly_wage']) ?> · 주 <?= number_format((float) $presetRow['weekly_salary']) ?></strong>
                                    <small>일 <?= number_format((float) $presetRow['daily_salary']) ?> · 월 <?= number_format((float) $presetRow['monthly_salary']) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($presetRow['allowance_name'] ?: '수당 없음')) ?></strong>
                                    <small><?= number_format((float) $presetRow['allowance_amount']) ?>원</small>
                                </span>
                                <span class="row-actions">
                                    <em class="status-pill status-<?= (int) $presetRow['is_active'] === 1 ? 'approved' : 'canceled' ?>"><?= (int) $presetRow['is_active'] === 1 ? '사용' : '미사용' ?></em>
                                    <a class="row-action" href="/?page=hr-settings&edit_pay_preset=<?= (int) $presetRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('급여 프리셋을 삭제할까요?');">
                                        <input type="hidden" name="action" value="hr_pay_preset_delete">
                                        <input type="hidden" name="id" value="<?= (int) $presetRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                <?php elseif ($pageKey === 'cost-history'): ?>
                    <?php if ($costHistoryType === 'product'): ?>
                        <?php
                        $productHistoryForm = $editProductCostHistory ?: [
                            'id' => 0,
                            'product_id' => (int) ($productHistoryOptions[0]['id'] ?? 0),
                            'sale_price' => '0',
                            'purchase_unit_price' => '0',
                            'cost_rate' => '0',
                            'effective_date' => initialCostEffectiveDate(),
                            'memo' => '',
                        ];
                        ?>
                        <h2><?= $editProductCostHistory ? '상품 원가 이력 수정' : '상품 원가 이력 추가' ?></h2>
                        <form id="product-cost-history-form" class="admin-form cost-history-form" method="post" action="/">
                            <input type="hidden" name="action" value="product_cost_history_save">
                            <input type="hidden" name="id" value="<?= (int) ($productHistoryForm['id'] ?? 0) ?>">
                            <label>
                                <span>상품</span>
                                <select name="product_id" required>
                                    <option value="0">선택</option>
                                    <?php foreach ($productHistoryOptions as $optionRow): ?>
                                        <option value="<?= (int) $optionRow['id'] ?>" <?= (int) ($productHistoryForm['product_id'] ?? 0) === (int) $optionRow['id'] ? 'selected' : '' ?>>
                                            <?= h((string) $optionRow['product_name']) ?> / <?= h((string) $optionRow['product_code']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                <span>적용일</span>
                                <input type="date" name="effective_date" value="<?= h((string) ($productHistoryForm['effective_date'] ?? initialCostEffectiveDate())) ?>" required>
                            </label>
                            <label>
                                <span>판매가</span>
                                <input type="number" name="sale_price" min="0" step="1" value="<?= h((string) ($productHistoryForm['sale_price'] ?? '0')) ?>">
                            </label>
                            <label>
                                <span>매입단가</span>
                                <input type="number" name="purchase_unit_price" min="0" step="0.01" value="<?= h((string) ($productHistoryForm['purchase_unit_price'] ?? '0')) ?>">
                            </label>
                            <label>
                                <span>원가율(%)</span>
                                <input type="number" name="cost_rate" min="0" max="999.99" step="0.01" value="<?= h((string) ($productHistoryForm['cost_rate'] ?? '0')) ?>">
                            </label>
                            <label>
                                <span>메모</span>
                                <input type="text" name="memo" value="<?= h((string) ($productHistoryForm['memo'] ?? '')) ?>">
                            </label>
                        </form>
                        <div class="form-actions cost-history-actions">
                            <button type="submit" form="product-cost-history-form"><?= icon('check') ?><span>저장</span></button>
                            <?php if ($editProductCostHistory): ?>
                                <a href="/?page=cost-history&cost_history_type=product">신규 등록</a>
                                <form class="delete-form" method="post" action="/" onsubmit="return confirm('상품 원가 이력을 삭제할까요?');">
                                    <input type="hidden" name="action" value="product_cost_history_delete">
                                    <input type="hidden" name="id" value="<?= (int) $editProductCostHistory['id'] ?>">
                                    <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php
                        $employeeHistoryForm = $editEmployeePayHistory ?: [
                            'id' => 0,
                            'employee_id' => (int) ($employeeHistoryOptions[0]['id'] ?? 0),
                            'salary_type' => 'weekly',
                            'hourly_wage' => '0',
                            'weekly_salary' => '0',
                            'daily_salary' => '0',
                            'monthly_salary' => '0',
                            'effective_date' => initialCostEffectiveDate(),
                            'memo' => '',
                        ];
                        ?>
                        <h2><?= $editEmployeePayHistory ? '직원 급여 이력 수정' : '직원 급여 이력 추가' ?></h2>
                        <form id="employee-pay-history-form" class="admin-form cost-history-form" method="post" action="/">
                            <input type="hidden" name="action" value="employee_pay_history_save">
                            <input type="hidden" name="id" value="<?= (int) ($employeeHistoryForm['id'] ?? 0) ?>">
                            <label>
                                <span>직원</span>
                                <select name="employee_id" required>
                                    <option value="0">선택</option>
                                    <?php foreach ($employeeHistoryOptions as $optionRow): ?>
                                        <option value="<?= (int) $optionRow['id'] ?>" <?= (int) ($employeeHistoryForm['employee_id'] ?? 0) === (int) $optionRow['id'] ? 'selected' : '' ?>>
                                            <?= h((string) $optionRow['name']) ?> / <?= h((string) $optionRow['employee_code']) ?> / <?= h((string) ($optionRow['restaurant_name'] ?: '-')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                <span>급여유형</span>
                                <select name="salary_type">
                                    <?php foreach ($employeeSalaryTypeLabels as $salaryCode => $salaryLabel): ?>
                                        <option value="<?= h((string) $salaryCode) ?>" <?= (string) ($employeeHistoryForm['salary_type'] ?? '') === (string) $salaryCode ? 'selected' : '' ?>><?= h((string) $salaryLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                <span>적용일</span>
                                <input type="date" name="effective_date" value="<?= h((string) ($employeeHistoryForm['effective_date'] ?? initialCostEffectiveDate())) ?>" required>
                            </label>
                            <label>
                                <span>시급</span>
                                <input type="number" name="hourly_wage" min="0" step="1" value="<?= h((string) ($employeeHistoryForm['hourly_wage'] ?? '0')) ?>">
                            </label>
                            <label>
                                <span>주급</span>
                                <input type="number" name="weekly_salary" min="0" step="1" value="<?= h((string) ($employeeHistoryForm['weekly_salary'] ?? '0')) ?>">
                            </label>
                            <label>
                                <span>일급</span>
                                <input type="number" name="daily_salary" min="0" step="1" value="<?= h((string) ($employeeHistoryForm['daily_salary'] ?? '0')) ?>">
                            </label>
                            <label>
                                <span>월급</span>
                                <input type="number" name="monthly_salary" min="0" step="1" value="<?= h((string) ($employeeHistoryForm['monthly_salary'] ?? '0')) ?>">
                            </label>
                            <label>
                                <span>메모</span>
                                <input type="text" name="memo" value="<?= h((string) ($employeeHistoryForm['memo'] ?? '')) ?>">
                            </label>
                        </form>
                        <div class="form-actions cost-history-actions">
                            <button type="submit" form="employee-pay-history-form"><?= icon('check') ?><span>저장</span></button>
                            <?php if ($editEmployeePayHistory): ?>
                                <a href="/?page=cost-history&cost_history_type=employee">신규 등록</a>
                                <form class="delete-form" method="post" action="/" onsubmit="return confirm('직원 급여 이력을 삭제할까요?');">
                                    <input type="hidden" name="action" value="employee_pay_history_delete">
                                    <input type="hidden" name="id" value="<?= (int) $editEmployeePayHistory['id'] ?>">
                                    <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php elseif ($pageKey === 'employees'): ?>
                    <?php
                    $employeeForm = $editEmployee ?: [
                        'id' => 0,
                        'employee_code' => '',
                        'name' => '',
                        'restaurant_name' => $selectedEmployeeStore !== 'all' ? $selectedEmployeeStore : '경주고기',
                        'department' => '',
                        'position_name' => '직원',
                        'employment_type' => 'part_time',
                        'linked_user_id' => '',
                        'phone' => '',
                        'email' => '',
                        'birth_date' => '',
                        'hire_date' => '',
                        'salary_type' => 'weekly',
                        'hourly_wage' => '13000',
                        'weekly_salary' => '0',
                        'daily_salary' => '0',
                        'monthly_salary' => '0',
                        'allowance_name' => '',
                        'allowance_amount' => '0',
                        'pay_effective_date' => initialCostEffectiveDate(),
                        'bank_name' => '',
                        'bank_account_no' => '',
                        'account_holder' => '',
                        'address' => '',
                        'emergency_contact' => '',
                        'status' => 'active',
                        'memo' => '',
                    ];
                    $employeeBankOptions = [
                        '' => '은행 선택',
                        '국민은행' => '국민은행',
                        '신한은행' => '신한은행',
                        '우리은행' => '우리은행',
                        '하나은행' => '하나은행',
                        '농협은행' => '농협은행',
                        '기업은행' => '기업은행',
                        'SC제일은행' => 'SC제일은행',
                        '한국씨티은행' => '한국씨티은행',
                        '카카오뱅크' => '카카오뱅크',
                        '케이뱅크' => '케이뱅크',
                        '토스뱅크' => '토스뱅크',
                        '부산은행' => '부산은행',
                        '대구은행' => '대구은행',
                        '경남은행' => '경남은행',
                        '광주은행' => '광주은행',
                        '전북은행' => '전북은행',
                        '제주은행' => '제주은행',
                        '수협은행' => '수협은행',
                        '새마을금고' => '새마을금고',
                        '신협' => '신협',
                        '우체국' => '우체국',
                    ];
                    $employeeBankName = (string) ($employeeForm['bank_name'] ?? '');
                    ?>
                    <h2><?= $editEmployee ? '직원 수정' : '직원 등록' ?></h2>
                    <form id="employee-form" class="admin-form employee-form" method="post" action="/">
                        <input type="hidden" name="action" value="employee_save">
                        <input type="hidden" name="id" value="<?= (int) ($employeeForm['id'] ?? 0) ?>">

                        <label>
                            <span>사원번호</span>
                            <input type="text" name="employee_code" value="<?= h((string) ($employeeForm['employee_code'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>이름</span>
                            <input type="text" name="name" value="<?= h((string) ($employeeForm['name'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>소속업소</span>
                            <input type="text" name="restaurant_name" value="<?= h((string) ($employeeForm['restaurant_name'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>부서/파트</span>
                            <input type="text" name="department" value="<?= h((string) ($employeeForm['department'] ?? '')) ?>" placeholder="홀, 주방, 배달 등">
                        </label>
                        <label>
                            <span>직급</span>
                            <input type="text" name="position_name" value="<?= h((string) ($employeeForm['position_name'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>고용형태</span>
                            <select name="employment_type">
                                <?php foreach ($employeeTypeLabels as $typeCode => $typeLabel): ?>
                                    <option value="<?= h((string) $typeCode) ?>" <?= (string) ($employeeForm['employment_type'] ?? '') === (string) $typeCode ? 'selected' : '' ?>><?= h((string) $typeLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>회원아이디</span>
                            <select name="linked_user_id">
                                <option value="0">연계 없음</option>
                                <?php foreach ($employeeLinkedUserOptions as $linkedUser): ?>
                                    <option value="<?= (int) $linkedUser['id'] ?>" <?= (int) ($employeeForm['linked_user_id'] ?? 0) === (int) $linkedUser['id'] ? 'selected' : '' ?>>
                                        <?= h((string) $linkedUser['username']) ?> / <?= h((string) $linkedUser['name']) ?><?= (string) ($linkedUser['role_name'] ?? '') !== '' ? ' / ' . h((string) $linkedUser['role_name']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>휴대폰</span>
                            <input type="text" name="phone" value="<?= h((string) ($employeeForm['phone'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>이메일</span>
                            <input type="email" name="email" value="<?= h((string) ($employeeForm['email'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>생년월일</span>
                            <input type="date" name="birth_date" value="<?= h((string) ($employeeForm['birth_date'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>입사일</span>
                            <input type="date" name="hire_date" value="<?= h((string) ($employeeForm['hire_date'] ?? '')) ?>">
                        </label>
                        <label class="employee-pay-preset-field">
                            <span>급여 프리셋</span>
                            <select name="pay_preset_id" data-pay-preset-select>
                                <option value="">직접 입력</option>
                                <?php foreach ($employeePayPresetRows as $presetRow): ?>
                                    <option
                                        value="<?= (int) $presetRow['id'] ?>"
                                        data-employment-type="<?= h((string) $presetRow['employment_type']) ?>"
                                        data-salary-type="<?= h((string) $presetRow['salary_type']) ?>"
                                        data-hourly-wage="<?= h((string) $presetRow['hourly_wage']) ?>"
                                        data-weekly-salary="<?= h((string) $presetRow['weekly_salary']) ?>"
                                        data-daily-salary="<?= h((string) $presetRow['daily_salary']) ?>"
                                        data-monthly-salary="<?= h((string) $presetRow['monthly_salary']) ?>"
                                        data-effective-date="<?= h((string) ($presetRow['effective_date'] ?? initialCostEffectiveDate())) ?>"
                                        data-allowance-name="<?= h((string) ($presetRow['allowance_name'] ?? '')) ?>"
                                        data-allowance-amount="<?= h((string) ($presetRow['allowance_amount'] ?? '0')) ?>"
                                    >
                                        <?= h((string) $presetRow['preset_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>급여유형</span>
                            <select name="salary_type">
                                <?php foreach ($employeeSalaryTypeLabels as $salaryCode => $salaryLabel): ?>
                                    <option value="<?= h((string) $salaryCode) ?>" <?= (string) ($employeeForm['salary_type'] ?? '') === (string) $salaryCode ? 'selected' : '' ?>><?= h((string) $salaryLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>시급</span>
                            <input type="number" name="hourly_wage" min="0" step="1" value="<?= h((string) ($employeeForm['hourly_wage'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>주급</span>
                            <input type="number" name="weekly_salary" min="0" step="1" value="<?= h((string) ($employeeForm['weekly_salary'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>일급</span>
                            <input type="number" name="daily_salary" min="0" step="1" value="<?= h((string) ($employeeForm['daily_salary'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>월급</span>
                            <input type="number" name="monthly_salary" min="0" step="1" value="<?= h((string) ($employeeForm['monthly_salary'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>수당명</span>
                            <input type="text" name="allowance_name" value="<?= h((string) ($employeeForm['allowance_name'] ?? '')) ?>" placeholder="주휴수당, 식대 등">
                        </label>
                        <label>
                            <span>수당금액</span>
                            <input type="number" name="allowance_amount" min="0" step="1" value="<?= h((string) ($employeeForm['allowance_amount'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>급여 적용일</span>
                            <input type="date" name="pay_effective_date" value="<?= h((string) ($employeeForm['pay_effective_date'] ?? initialCostEffectiveDate())) ?>">
                        </label>
                        <label>
                            <span>은행명</span>
                            <select name="bank_name">
                                <?php foreach ($employeeBankOptions as $bankCode => $bankLabel): ?>
                                    <option value="<?= h((string) $bankCode) ?>" <?= $employeeBankName === (string) $bankCode ? 'selected' : '' ?>><?= h((string) $bankLabel) ?></option>
                                <?php endforeach; ?>
                                <?php if ($employeeBankName !== '' && !isset($employeeBankOptions[$employeeBankName])): ?>
                                    <option value="<?= h($employeeBankName) ?>" selected><?= h($employeeBankName) ?></option>
                                <?php endif; ?>
                            </select>
                        </label>
                        <label>
                            <span>계좌번호</span>
                            <input type="text" name="bank_account_no" value="<?= h((string) ($employeeForm['bank_account_no'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>예금주</span>
                            <input type="text" name="account_holder" value="<?= h((string) ($employeeForm['account_holder'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>비상연락처</span>
                            <input type="text" name="emergency_contact" value="<?= h((string) ($employeeForm['emergency_contact'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>상태</span>
                            <select name="status">
                                <?php foreach ($employeeStatusLabels as $statusCode => $statusLabel): ?>
                                    <option value="<?= h((string) $statusCode) ?>" <?= (string) ($employeeForm['status'] ?? '') === (string) $statusCode ? 'selected' : '' ?>><?= h((string) $statusLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>주소</span>
                            <input type="text" name="address" value="<?= h((string) ($employeeForm['address'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($employeeForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions employee-actions">
                        <button type="submit" form="employee-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editEmployee): ?>
                            <a href="/?page=employees">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('직원을 삭제할까요?');">
                                <input type="hidden" name="action" value="employee_delete">
                                <input type="hidden" name="id" value="<?= (int) $editEmployee['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif ($pageKey === 'products'): ?>
                    <?php
                    $productForm = $editProduct ?: [
                        'id' => 0,
                        'product_code' => '',
                        'major_category' => '경주고기',
                        'middle_category' => '경주고기',
                        'sub_category' => '',
                        'product_name' => '',
                        'sale_price' => '0',
                        'purchase_unit_price' => '0',
                        'cost_rate' => '0',
                        'unit_name' => '',
                        'product_type' => '완제품',
                        'tax_type' => '과세',
                        'vat_type' => '부가세포함',
                        'is_active' => '1',
                        'memo' => '',
                    ];
                    ?>
                    <h2><?= $editProduct ? '상품 수정' : '상품 등록' ?></h2>
                    <form id="product-form" class="admin-form product-form" method="post" action="/">
                        <input type="hidden" name="action" value="product_save">
                        <input type="hidden" name="id" value="<?= (int) ($productForm['id'] ?? 0) ?>">

                        <label>
                            <span>상품코드</span>
                            <input type="text" name="product_code" value="<?= h((string) ($productForm['product_code'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>상품명</span>
                            <input type="text" name="product_name" value="<?= h((string) ($productForm['product_name'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>대분류</span>
                            <input type="text" name="major_category" value="<?= h((string) ($productForm['major_category'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>중분류</span>
                            <input type="text" name="middle_category" value="<?= h((string) ($productForm['middle_category'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>소분류</span>
                            <input type="text" name="sub_category" value="<?= h((string) ($productForm['sub_category'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>판매가</span>
                            <input type="number" name="sale_price" min="0" step="1" value="<?= h((string) ($productForm['sale_price'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>매입단가</span>
                            <input type="number" name="purchase_unit_price" min="0" step="0.01" value="<?= h((string) ($productForm['purchase_unit_price'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>원가율(%)</span>
                            <input type="number" name="cost_rate" min="0" max="999.99" step="0.01" value="<?= h((string) ($productForm['cost_rate'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>단위</span>
                            <input type="text" name="unit_name" value="<?= h((string) ($productForm['unit_name'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>상품구분</span>
                            <input type="text" name="product_type" value="<?= h((string) ($productForm['product_type'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>과세</span>
                            <input type="text" name="tax_type" value="<?= h((string) ($productForm['tax_type'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>부가세</span>
                            <input type="text" name="vat_type" value="<?= h((string) ($productForm['vat_type'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>사용여부</span>
                            <select name="is_active">
                                <?php foreach ($productActiveLabels as $statusCode => $statusLabel): ?>
                                    <option value="<?= h((string) $statusCode) ?>" <?= (string) (int) ($productForm['is_active'] ?? 1) === (string) $statusCode ? 'selected' : '' ?>><?= h((string) $statusLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($productForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions product-actions">
                        <button type="submit" form="product-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editProduct): ?>
                            <a href="/?page=products">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('상품을 삭제할까요?');">
                                <input type="hidden" name="action" value="product_delete">
                                <input type="hidden" name="id" value="<?= (int) $editProduct['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif ($pageKey === 'vendors'): ?>
                    <?php
                    $categoryForm = $editPurchaseCategory ?: [
                        'id' => 0,
                        'restaurant_name' => '경주고기',
                        'category_name' => '',
                        'memo' => '',
                        'sort_order' => '0',
                        'is_active' => 1,
                    ];
                    $vendorForm = $editPurchaseVendor ?: [
                        'id' => 0,
                        'restaurant_name' => '경주고기',
                        'category_name' => '',
                        'vendor_name' => '',
                        'business_no' => '',
                        'contact_name' => '',
                        'phone' => '',
                        'address' => '',
                        'payment_terms' => '',
                        'memo' => '',
                        'sort_order' => '0',
                        'is_active' => 1,
                    ];
                    $vendorCategoryValue = trim((string) ($vendorForm['category_name'] ?? ''));
                    if ($vendorCategoryValue !== '' && !in_array($vendorCategoryValue, $purchaseCategoryNameOptions, true)) {
                        $purchaseCategoryNameOptions[] = $vendorCategoryValue;
                    }
                    ?>
                    <h2><?= $editPurchaseCategory ? '분류 수정' : '분류 등록' ?></h2>
                    <form id="purchase-category-form" class="admin-form purchase-category-form" method="post" action="/">
                        <input type="hidden" name="action" value="purchase_category_save">
                        <input type="hidden" name="id" value="<?= (int) ($categoryForm['id'] ?? 0) ?>">
                        <label>
                            <span>업체</span>
                            <input type="text" name="restaurant_name" value="<?= h((string) ($categoryForm['restaurant_name'] ?? '경주고기')) ?>" required>
                        </label>
                        <label>
                            <span>분류명</span>
                            <input type="text" name="category_name" value="<?= h((string) ($categoryForm['category_name'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>정렬</span>
                            <input type="number" name="sort_order" value="<?= (int) ($categoryForm['sort_order'] ?? 0) ?>">
                        </label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="is_active" value="1" <?= (int) ($categoryForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">사용</span>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($categoryForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions purchase-category-actions">
                        <button type="submit" form="purchase-category-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editPurchaseCategory): ?>
                            <a href="/?page=vendors">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('분류를 삭제 또는 사용중지 처리할까요?');">
                                <input type="hidden" name="action" value="purchase_category_delete">
                                <input type="hidden" name="id" value="<?= (int) $editPurchaseCategory['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <h2><?= $editPurchaseVendor ? '거래처 수정' : '거래처 등록' ?></h2>
                    <form id="purchase-vendor-form" class="admin-form purchase-vendor-form" method="post" action="/">
                        <input type="hidden" name="action" value="purchase_vendor_save">
                        <input type="hidden" name="id" value="<?= (int) ($vendorForm['id'] ?? 0) ?>">
                        <label>
                            <span>업체</span>
                            <input type="text" name="restaurant_name" value="<?= h((string) ($vendorForm['restaurant_name'] ?? '경주고기')) ?>" required>
                        </label>
                        <label>
                            <span>분류</span>
                            <select name="category_name">
                                <option value="">분류 선택</option>
                                <?php foreach ($purchaseCategoryNameOptions as $categoryOption): ?>
                                    <option value="<?= h((string) $categoryOption) ?>" <?= $vendorCategoryValue === (string) $categoryOption ? 'selected' : '' ?>><?= h((string) $categoryOption) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>거래처명</span>
                            <input type="text" name="vendor_name" value="<?= h((string) ($vendorForm['vendor_name'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>사업자번호</span>
                            <input type="text" name="business_no" value="<?= h((string) ($vendorForm['business_no'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>담당자</span>
                            <input type="text" name="contact_name" value="<?= h((string) ($vendorForm['contact_name'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>연락처</span>
                            <input type="text" name="phone" value="<?= h((string) ($vendorForm['phone'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>주소</span>
                            <input type="text" name="address" value="<?= h((string) ($vendorForm['address'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>결제조건</span>
                            <input type="text" name="payment_terms" value="<?= h((string) ($vendorForm['payment_terms'] ?? '')) ?>" placeholder="월말정산, 현금, 계좌이체">
                        </label>
                        <label>
                            <span>정렬</span>
                            <input type="number" name="sort_order" value="<?= (int) ($vendorForm['sort_order'] ?? 0) ?>">
                        </label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="is_active" value="1" <?= (int) ($vendorForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">사용</span>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($vendorForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions purchase-vendor-actions">
                        <button type="submit" form="purchase-vendor-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editPurchaseVendor): ?>
                            <a href="/?page=vendors">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('거래처를 삭제 또는 비활성 처리할까요?');">
                                <input type="hidden" name="action" value="purchase_vendor_delete">
                                <input type="hidden" name="id" value="<?= (int) $editPurchaseVendor['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <section class="employee-stats-side-summary purchase-category-manager">
                        <h2>분류 관리</h2>
                        <?php foreach ($purchaseCategoryManageRows as $categoryRow): ?>
                            <div class="employee-stats-side-row">
                                <span>
                                    <strong><?= h((string) $categoryRow['category_name']) ?></strong>
                                    <small><?= h((string) $categoryRow['restaurant_name']) ?> · 매입처 <?= number_format((int) $categoryRow['vendor_count']) ?>곳 · <?= number_format((float) $categoryRow['total_amount']) ?>원</small>
                                </span>
                                <span class="row-actions">
                                    <em class="status-pill status-<?= (int) $categoryRow['is_active'] === 1 ? 'approved' : 'canceled' ?>"><?= (int) $categoryRow['is_active'] === 1 ? '사용' : '중지' ?></em>
                                    <a class="row-action" href="/?page=vendors&edit_category=<?= (int) $categoryRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('분류를 삭제 또는 사용중지 처리할까요?');">
                                        <input type="hidden" name="action" value="purchase_category_delete">
                                        <input type="hidden" name="id" value="<?= (int) $categoryRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$purchaseCategoryManageRows): ?>
                            <div class="employee-stats-side-row">
                                <span>
                                    <strong>등록된 분류가 없습니다.</strong>
                                    <small>위 분류 등록에서 먼저 추가하세요.</small>
                                </span>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="employee-stats-side-summary">
                        <h2>매입장 연동</h2>
                        <div class="employee-stats-side-row">
                            <span>
                                <strong>자동 생성</strong>
                                <small>매입장 엑셀에 새 거래처가 있으면 자동 등록</small>
                            </span>
                        </div>
                        <div class="employee-stats-side-row">
                            <span>
                                <strong>수정 반영</strong>
                                <small>거래처명/분류 변경 시 기존 매입 기록에도 반영</small>
                            </span>
                        </div>
                    </section>
                <?php elseif ($pageKey === 'purchases'): ?>
                    <?php
                    $purchaseForm = $editPurchaseLedgerEntry ?: [
                        'id' => 0,
                        'restaurant_name' => $purchaseLedgerRestaurant !== 'all' ? $purchaseLedgerRestaurant : '경주고기',
                        'purchase_date' => $purchaseLedgerStartDate ?: date('Y-m-d'),
                        'category_name' => '',
                        'vendor_name' => '',
                        'amount' => '0',
                        'memo' => '',
                    ];
                    $purchaseCategoryValue = trim((string) ($purchaseForm['category_name'] ?? ''));
                    if ($purchaseCategoryValue !== '' && !in_array($purchaseCategoryValue, $purchaseCategoryNameOptions, true)) {
                        $purchaseCategoryNameOptions[] = $purchaseCategoryValue;
                    }
                    $purchaseVendorValue = trim((string) ($purchaseForm['vendor_name'] ?? ''));
                    $purchaseVendorIdValue = (int) ($purchaseForm['vendor_id'] ?? 0);
                    $purchaseVendorOptionExists = false;
                    foreach ($purchaseLedgerVendorOptions as $vendorOptionRow) {
                        if (
                            ($purchaseVendorIdValue > 0 && $purchaseVendorIdValue === (int) ($vendorOptionRow['id'] ?? 0))
                            || ($purchaseVendorIdValue < 1 && $purchaseVendorValue !== '' && $purchaseVendorValue === (string) ($vendorOptionRow['vendor_name'] ?? ''))
                        ) {
                            $purchaseVendorOptionExists = true;
                            break;
                        }
                    }
                    if ($purchaseVendorValue !== '' && !$purchaseVendorOptionExists) {
                        $purchaseLedgerVendorOptions[] = [
                            'id' => $purchaseVendorIdValue,
                            'restaurant_name' => (string) ($purchaseForm['restaurant_name'] ?? ''),
                            'category_name' => (string) ($purchaseForm['category_name'] ?? ''),
                            'vendor_name' => $purchaseVendorValue,
                        ];
                    }
                    ?>
                    <h2><?= $editPurchaseLedgerEntry ? '매입 기록 수정' : '매입 기록 등록' ?></h2>
                    <form id="purchase-ledger-form" class="admin-form purchase-ledger-form" method="post" action="/">
                        <input type="hidden" name="action" value="purchase_ledger_save">
                        <input type="hidden" name="id" value="<?= (int) ($purchaseForm['id'] ?? 0) ?>">
                        <label>
                            <span>업체</span>
                            <input type="text" name="restaurant_name" value="<?= h((string) ($purchaseForm['restaurant_name'] ?? '경주고기')) ?>" required>
                        </label>
                        <label>
                            <span>매입일</span>
                            <input type="date" name="purchase_date" value="<?= h((string) ($purchaseForm['purchase_date'] ?? date('Y-m-d'))) ?>" required>
                        </label>
                        <label>
                            <span>분류</span>
                            <select name="category_name">
                                <option value="">거래처 기준 자동</option>
                                <?php foreach ($purchaseCategoryNameOptions as $categoryOption): ?>
                                    <option value="<?= h((string) $categoryOption) ?>" <?= $purchaseCategoryValue === (string) $categoryOption ? 'selected' : '' ?>><?= h((string) $categoryOption) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>매입처</span>
                            <select name="vendor_id" required>
                                <option value="">매입처 선택</option>
                                <?php foreach ($purchaseLedgerVendorOptions as $vendorRow): ?>
                                    <?php $vendorOptionId = (int) ($vendorRow['id'] ?? 0); ?>
                                    <?php $vendorOptionName = (string) ($vendorRow['vendor_name'] ?? ''); ?>
                                    <option value="<?= $vendorOptionId ?>" <?= $purchaseVendorIdValue === $vendorOptionId || ($purchaseVendorIdValue < 1 && $purchaseVendorValue === $vendorOptionName) ? 'selected' : '' ?>>
                                        <?= h($vendorOptionName) ?><?= ($vendorRow['category_name'] ?? '') !== '' ? ' · ' . h((string) $vendorRow['category_name']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="vendor_name" value="<?= h($purchaseVendorValue) ?>">
                        </label>
                        <label>
                            <span>매입금액</span>
                            <input type="number" name="amount" min="0" step="1" value="<?= h((string) ($purchaseForm['amount'] ?? '0')) ?>" required>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($purchaseForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions purchase-ledger-actions">
                        <button type="submit" form="purchase-ledger-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editPurchaseLedgerEntry): ?>
                            <a href="/?page=purchases">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('매입 기록을 삭제할까요?');">
                                <input type="hidden" name="action" value="purchase_ledger_delete">
                                <input type="hidden" name="id" value="<?= (int) $editPurchaseLedgerEntry['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <section class="employee-stats-side-summary">
                        <h2>매입처별 요약</h2>
                        <?php foreach ($purchaseLedgerVendorRows as $vendorRow): ?>
                            <div class="employee-stats-side-row">
                                <span>
                                    <strong><?= h((string) $vendorRow['vendor_name']) ?></strong>
                                    <small><?= h((string) $vendorRow['category_name']) ?> · <?= number_format((int) $vendorRow['entry_count']) ?>건</small>
                                </span>
                                <strong><?= number_format((float) $vendorRow['total_amount']) ?>원</strong>
                            </div>
                        <?php endforeach; ?>
                    </section>

                    <section class="employee-stats-side-summary">
                        <h2>분류별 요약</h2>
                        <?php foreach ($purchaseLedgerCategoryRows as $categoryRow): ?>
                            <div class="employee-stats-side-row">
                                <span>
                                    <strong><?= h((string) $categoryRow['category_name']) ?></strong>
                                    <small><?= number_format((int) $categoryRow['entry_count']) ?>건</small>
                                </span>
                                <strong><?= number_format((float) $categoryRow['total_amount']) ?>원</strong>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php elseif (in_array($pageKey, ['expense', 'fixed-expense'], true)): ?>
                    <?php
                    $expenseAccountForm = $editExpenseAccount ?: [
                        'id' => 0,
                        'restaurant_name' => '경주고기',
                        'account_name' => '',
                        'expense_type' => $expensePageType,
                        'data_action' => $expenseDataAction,
                        'memo' => '',
                        'sort_order' => '0',
                        'is_active' => 1,
                    ];
                    $expenseEntryForm = $editExpenseEntry ?: [
                        'id' => 0,
                        'restaurant_name' => $expenseRestaurant !== 'all' ? $expenseRestaurant : '경주고기',
                        'expense_date' => $expenseSelectedDate,
                        'account_id' => 0,
                        'amount' => '0',
                        'allocation_period' => 'once',
                        'memo' => '',
                    ];
                    $expenseEntryAllocationPeriod = expenseNormalizeAllocationPeriod((string) ($expenseEntryForm['allocation_period'] ?? 'once'));
                    ?>
                    <h2><?= $editExpenseAccount ? '경비 계정 수정' : '경비 계정 등록' ?></h2>
                    <form id="expense-account-form" class="admin-form expense-account-form" method="post" action="/">
                        <input type="hidden" name="action" value="expense_account_save">
                        <input type="hidden" name="id" value="<?= (int) ($expenseAccountForm['id'] ?? 0) ?>">
                        <label>
                            <span>업체</span>
                            <select name="restaurant_name" required>
                                <?php foreach ($expenseRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <?php if ($restaurantName === '') { continue; } ?>
                                    <option value="<?= h($restaurantName) ?>" <?= (string) ($expenseAccountForm['restaurant_name'] ?? '') === $restaurantName ? 'selected' : '' ?>>
                                        <?= h($restaurantName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>계정명</span>
                            <input type="text" name="account_name" value="<?= h((string) ($expenseAccountForm['account_name'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>구분</span>
                            <select name="expense_type">
                                <option value="general" <?= (string) ($expenseAccountForm['expense_type'] ?? '') === 'general' ? 'selected' : '' ?>>일반경비</option>
                                <option value="fixed" <?= (string) ($expenseAccountForm['expense_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>고정경비</option>
                            </select>
                        </label>
                        <label>
                            <span>집계 반영</span>
                            <select name="data_action">
                                <option value="include" <?= (string) ($expenseAccountForm['data_action'] ?? '') === 'include' ? 'selected' : '' ?>>반영</option>
                                <option value="ignore" <?= (string) ($expenseAccountForm['data_action'] ?? '') === 'ignore' ? 'selected' : '' ?>>제외</option>
                            </select>
                        </label>
                        <label>
                            <span>정렬</span>
                            <input type="number" name="sort_order" value="<?= (int) ($expenseAccountForm['sort_order'] ?? 0) ?>">
                        </label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="is_active" value="1" <?= (int) ($expenseAccountForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">사용</span>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($expenseAccountForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions expense-account-actions">
                        <button type="submit" form="expense-account-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editExpenseAccount): ?>
                            <a href="/?page=<?= h($pageKey) ?><?= $expenseIsIgnoredView ? '&expense_view=ignored' : '' ?>">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('경비 계정을 삭제 또는 사용중지 처리할까요?');">
                                <input type="hidden" name="action" value="expense_account_delete">
                                <input type="hidden" name="redirect_page" value="<?= h($pageKey) ?>">
                                <?php if ($expenseIsIgnoredView): ?>
                                    <input type="hidden" name="expense_view" value="ignored">
                                <?php endif; ?>
                                <input type="hidden" name="id" value="<?= (int) $editExpenseAccount['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <h2><?= $editExpenseEntry ? '경비 지출 수정' : '경비 지출 등록' ?></h2>
                    <form id="expense-entry-form" class="admin-form expense-entry-form" method="post" action="/">
                        <input type="hidden" name="action" value="expense_entry_save">
                        <input type="hidden" name="redirect_page" value="<?= h($pageKey) ?>">
                        <input type="hidden" name="expense_period" value="<?= h($expensePeriod) ?>">
                        <input type="hidden" name="expense_date_filter" value="<?= h($expenseSelectedDate) ?>">
                        <input type="hidden" name="expense_restaurant" value="<?= h($expenseRestaurant) ?>">
                        <input type="hidden" name="start_date" value="<?= h($expenseStartDate) ?>">
                        <input type="hidden" name="end_date" value="<?= h($expenseEndDate) ?>">
                        <input type="hidden" name="open_expense_account" value="<?= (int) ($expenseEntryForm['account_id'] ?? 0) ?>">
                        <?php if ($expenseIsIgnoredView): ?>
                            <input type="hidden" name="expense_view" value="ignored">
                        <?php endif; ?>
                        <input type="hidden" name="id" value="<?= (int) ($expenseEntryForm['id'] ?? 0) ?>">
                        <label>
                            <span>식당</span>
                            <input type="text" name="restaurant_name" value="<?= h((string) ($expenseEntryForm['restaurant_name'] ?? '경주고기')) ?>" required>
                        </label>
                        <label>
                            <span>지출일</span>
                            <input type="date" name="expense_date" value="<?= h((string) ($expenseEntryForm['expense_date'] ?? date('Y-m-d'))) ?>" required>
                        </label>
                        <label>
                            <span>계정</span>
                            <select name="account_id" required>
                                <option value="">계정 선택</option>
                                <?php foreach ($expenseAccountOptions as $accountOption): ?>
                                    <option value="<?= (int) $accountOption['id'] ?>" <?= (int) ($expenseEntryForm['account_id'] ?? 0) === (int) $accountOption['id'] ? 'selected' : '' ?>>
                                        <?= (string) $accountOption['expense_type'] === 'fixed' ? '[고정]' : '[일반]' ?> <?= h((string) $accountOption['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>금액</span>
                            <input type="number" name="amount" min="0" step="1" value="<?= h((string) ($expenseEntryForm['amount'] ?? '0')) ?>" required>
                        </label>
                        <label>
                            <span>고정비 반영기간</span>
                            <select name="allocation_period">
                                <?php foreach (expenseSelectableAllocationPeriods() as $periodKey => $periodOption): ?>
                                    <option value="<?= h((string) $periodKey) ?>" <?= $expenseEntryAllocationPeriod === (string) $periodKey ? 'selected' : '' ?>>
                                        <?= h((string) ($periodOption['label'] ?? $periodKey)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($expenseEntryForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions expense-entry-actions">
                        <button type="submit" form="expense-entry-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editExpenseEntry): ?>
                            <a href="/?page=<?= h($pageKey) ?><?= $expenseIsIgnoredView ? '&expense_view=ignored' : '' ?>">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('경비 지출 기록을 삭제할까요?');">
                                <input type="hidden" name="action" value="expense_entry_delete">
                                <input type="hidden" name="redirect_page" value="<?= h($pageKey) ?>">
                                <?php if ($expenseIsIgnoredView): ?>
                                    <input type="hidden" name="expense_view" value="ignored">
                                <?php endif; ?>
                                <input type="hidden" name="id" value="<?= (int) $editExpenseEntry['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <section class="employee-stats-side-summary">
                        <h2>계정 관리</h2>
                        <?php foreach ($expenseAccountRows as $accountRow): ?>
                            <div class="employee-stats-side-row">
                                <span>
                                    <strong><?= h((string) $accountRow['account_name']) ?></strong>
                                    <small><?= (string) $accountRow['expense_type'] === 'fixed' ? '고정경비' : '일반경비' ?> · <?= (string) $accountRow['data_action'] === 'include' ? '반영' : '제외' ?> · <?= number_format((int) $accountRow['entry_count']) ?>건</small>
                                </span>
                                <span class="row-actions">
                                    <form class="inline-expense-action-form" method="post" action="/">
                                        <input type="hidden" name="action" value="expense_account_save">
                                        <input type="hidden" name="return_to_list" value="1">
                                        <input type="hidden" name="id" value="<?= (int) $accountRow['id'] ?>">
                                        <input type="hidden" name="restaurant_name" value="<?= h((string) $accountRow['restaurant_name']) ?>">
                                        <input type="hidden" name="account_name" value="<?= h((string) $accountRow['account_name']) ?>">
                                        <input type="hidden" name="expense_type" value="<?= h((string) $accountRow['expense_type']) ?>">
                                        <input type="hidden" name="memo" value="<?= h((string) ($accountRow['memo'] ?? '')) ?>">
                                        <input type="hidden" name="sort_order" value="<?= (int) ($accountRow['sort_order'] ?? 0) ?>">
                                        <input type="hidden" name="is_active" value="<?= (int) ($accountRow['is_active'] ?? 1) ?>">
                                        <select name="data_action" aria-label="반영 여부" onchange="this.form.submit()">
                                            <option value="include" <?= (string) $accountRow['data_action'] === 'include' ? 'selected' : '' ?>>반영</option>
                                            <option value="ignore" <?= (string) $accountRow['data_action'] === 'ignore' ? 'selected' : '' ?>>제외</option>
                                        </select>
                                    </form>
                                    <?php if ((int) ($accountRow['is_active'] ?? 0) !== 1): ?>
                                        <em class="status-pill status-canceled">중지</em>
                                    <?php endif; ?>
                                    <a class="row-action" href="/?page=<?= h($pageKey) ?><?= $expenseIsIgnoredView ? '&expense_view=ignored' : '' ?>&edit_expense_account=<?= (int) $accountRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$expenseAccountRows): ?>
                            <div class="employee-stats-side-row">
                                <span>
                                    <strong>등록된 계정이 없습니다.</strong>
                                    <small>위 폼에서 계정을 먼저 등록합니다.</small>
                                </span>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="employee-stats-side-summary">
                        <h2>운영 기준</h2>
                        <div class="employee-stats-side-row">
                            <span>
                                <strong>경비 입력 위치</strong>
                                <small>현금출납에서 출금 기록을 입력하고 계정을 선택합니다.</small>
                            </span>
                        </div>
                        <div class="employee-stats-side-row">
                            <span>
                                <strong>집계 반영</strong>
                                <small>반영 계정만 경비/고정경비 합계에 포함됩니다.</small>
                            </span>
                        </div>
                    </section>
                <?php elseif ($pageKey === 'cashbook'): ?>
                    <?php
                    $cashbookEditingExpenseEntry = is_array($editCashbookExpenseEntry);
                    if ($cashbookEditingExpenseEntry) {
                        $cashbookExpenseAccountName = (string) ($editCashbookExpenseEntry['account_name'] ?? '');
                        $cashbookExpenseTransactionType = str_contains($cashbookExpenseAccountName, '입금') || str_contains($cashbookExpenseAccountName, '총매출액') ? 'in' : 'out';
                        $cashbookForm = [
                            'id' => (int) ($editCashbookExpenseEntry['id'] ?? 0),
                            'restaurant_name' => (string) ($editCashbookExpenseEntry['restaurant_name'] ?? '경주고기'),
                            'entry_date' => (string) ($editCashbookExpenseEntry['expense_date'] ?? $cashbookSelectedDate),
                            'transaction_type' => $cashbookExpenseTransactionType,
                            'account_id' => (int) ($editCashbookExpenseEntry['account_id'] ?? 0),
                            'amount' => (string) ($editCashbookExpenseEntry['amount'] ?? '0'),
                            'allocation_period' => (string) ($editCashbookExpenseEntry['allocation_period'] ?? 'once'),
                            'memo' => (string) ($editCashbookExpenseEntry['memo'] ?? ''),
                        ];
                    } else {
                        $cashbookForm = $editCashbookEntry ?: [
                            'id' => 0,
                            'restaurant_name' => '경주고기',
                            'entry_date' => $cashbookSelectedDate,
                            'transaction_type' => 'out',
                            'account_id' => 0,
                            'amount' => '0',
                            'allocation_period' => 'once',
                            'memo' => '',
                        ];
                    }
                    $cashbookAllocationPeriod = expenseNormalizeAllocationPeriod((string) ($cashbookForm['allocation_period'] ?? 'once'));
                    $cashbookFormAction = $cashbookEditingExpenseEntry ? 'expense_entry_save' : 'cashbook_entry_save';
                    $cashbookDateFieldName = $cashbookEditingExpenseEntry ? 'expense_date' : 'entry_date';
                    $cashbookDeleteAction = $cashbookEditingExpenseEntry ? 'expense_entry_delete' : 'cashbook_entry_delete';
                    $cashbookDeleteConfirm = $cashbookEditingExpenseEntry ? '현금출납 원본 항목을 삭제할까요?' : '현금출납 기록을 삭제할까요?';
                    $cashbookIsEditing = $cashbookEditingExpenseEntry || is_array($editCashbookEntry);
                    ?>
                    <h2><?= $cashbookIsEditing ? '현금출납 수정' : '현금출납 기록' ?></h2>
                    <form id="cashbook-entry-form" class="admin-form cashbook-entry-form" method="post" action="/">
                        <input type="hidden" name="action" value="<?= h($cashbookFormAction) ?>">
                        <?php if ($cashbookEditingExpenseEntry): ?>
                            <input type="hidden" name="redirect_page" value="cashbook">
                        <?php endif; ?>
                        <input type="hidden" name="id" value="<?= (int) ($cashbookForm['id'] ?? 0) ?>">
                        <label>
                            <span>업체</span>
                            <input type="text" name="restaurant_name" value="<?= h((string) ($cashbookForm['restaurant_name'] ?? '경주고기')) ?>" required>
                        </label>
                        <label>
                            <span>일자</span>
                            <input type="date" name="<?= h($cashbookDateFieldName) ?>" value="<?= h((string) ($cashbookForm['entry_date'] ?? date('Y-m-d'))) ?>" required>
                        </label>
                        <label>
                            <span>구분</span>
                            <select name="transaction_type">
                                <option value="out" <?= (string) ($cashbookForm['transaction_type'] ?? '') === 'out' ? 'selected' : '' ?>>출금</option>
                                <option value="in" <?= (string) ($cashbookForm['transaction_type'] ?? '') === 'in' ? 'selected' : '' ?>>입금</option>
                            </select>
                        </label>
                        <label>
                            <span>경비계정</span>
                            <select name="account_id">
                                <option value="0">계정 없음</option>
                                <?php foreach ($cashbookAccountOptions as $accountOption): ?>
                                    <option value="<?= (int) $accountOption['id'] ?>" <?= (int) ($cashbookForm['account_id'] ?? 0) === (int) $accountOption['id'] ? 'selected' : '' ?>>
                                        <?= (string) $accountOption['expense_type'] === 'fixed' ? '[고정]' : '[일반]' ?> <?= (string) ($accountOption['data_action'] ?? 'include') === 'include' ? '[반영]' : '[제외]' ?> <?= h((string) $accountOption['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>금액</span>
                            <input type="number" name="amount" min="0" step="1" value="<?= h((string) ($cashbookForm['amount'] ?? '0')) ?>" required>
                        </label>
                        <label>
                            <span>고정비 반영기간</span>
                            <select name="allocation_period">
                                <?php foreach (expenseSelectableAllocationPeriods() as $periodKey => $periodOption): ?>
                                    <option value="<?= h((string) $periodKey) ?>" <?= $cashbookAllocationPeriod === (string) $periodKey ? 'selected' : '' ?>>
                                        <?= h((string) ($periodOption['label'] ?? $periodKey)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>내용</span>
                            <input type="text" name="memo" value="<?= h((string) ($cashbookForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions cashbook-entry-actions">
                        <button type="submit" form="cashbook-entry-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($cashbookIsEditing): ?>
                            <a href="/?page=cashbook">신규 기록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('<?= h($cashbookDeleteConfirm) ?>');">
                                <input type="hidden" name="action" value="<?= h($cashbookDeleteAction) ?>">
                                <?php if ($cashbookEditingExpenseEntry): ?>
                                    <input type="hidden" name="redirect_page" value="cashbook">
                                <?php endif; ?>
                                <input type="hidden" name="id" value="<?= (int) ($cashbookForm['id'] ?? 0) ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <section class="employee-stats-side-summary">
                        <h2>현금출납 기준</h2>
                        <div class="employee-stats-side-row">
                            <span>
                                <strong>출금 + 경비계정</strong>
                                <small>저장 시 경비/고정경비 집계에 자동 반영됩니다.</small>
                            </span>
                        </div>
                        <div class="employee-stats-side-row">
                            <span>
                                <strong>입금 또는 계정 없음</strong>
                                <small>현금출납에는 기록되고 경비 집계에서는 제외됩니다.</small>
                            </span>
                        </div>
                    </section>
                <?php elseif (false && in_array($pageKey, ['expense', 'fixed-expense'], true)): ?>
                    <?php
                    $expenseAccountForm = $editExpenseAccount ?: [
                        'id' => 0,
                        'restaurant_name' => '경주고기',
                        'account_name' => '',
                        'expense_type' => $expensePageType,
                        'data_action' => 'include',
                        'memo' => '',
                        'sort_order' => '0',
                        'is_active' => 1,
                    ];
                    $expenseEntryForm = $editExpenseEntry ?: [
                        'id' => 0,
                        'restaurant_name' => '경주고기',
                        'expense_date' => $expenseSelectedDate,
                        'account_id' => 0,
                        'amount' => '0',
                        'memo' => '',
                    ];
                    ?>
                    <h2><?= $editExpenseAccount ? '경비 계정 수정' : '경비 계정 등록' ?></h2>
                    <form id="expense-account-form" class="admin-form expense-account-form" method="post" action="/">
                        <input type="hidden" name="action" value="expense_account_save">
                        <input type="hidden" name="id" value="<?= (int) ($expenseAccountForm['id'] ?? 0) ?>">
                        <label>
                            <span>업체</span>
                            <select name="restaurant_name" required>
                                <?php foreach ($expenseRestaurantOptions as $restaurantOption): ?>
                                    <?php $restaurantName = (string) ($restaurantOption['restaurant_name'] ?? ''); ?>
                                    <?php if ($restaurantName === '') { continue; } ?>
                                    <option value="<?= h($restaurantName) ?>" <?= (string) ($expenseAccountForm['restaurant_name'] ?? '') === $restaurantName ? 'selected' : '' ?>>
                                        <?= h($restaurantName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>계정명</span>
                            <input type="text" name="account_name" value="<?= h((string) ($expenseAccountForm['account_name'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>구분</span>
                            <select name="expense_type">
                                <option value="general" <?= (string) ($expenseAccountForm['expense_type'] ?? '') === 'general' ? 'selected' : '' ?>>일반경비</option>
                                <option value="fixed" <?= (string) ($expenseAccountForm['expense_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>고정경비</option>
                            </select>
                        </label>
                        <label>
                            <span>엑셀반영</span>
                            <select name="data_action">
                                <option value="include" <?= (string) ($expenseAccountForm['data_action'] ?? '') === 'include' ? 'selected' : '' ?>>반영</option>
                                <option value="ignore" <?= (string) ($expenseAccountForm['data_action'] ?? '') === 'ignore' ? 'selected' : '' ?>>제외</option>
                            </select>
                        </label>
                        <label>
                            <span>정렬</span>
                            <input type="number" name="sort_order" value="<?= (int) ($expenseAccountForm['sort_order'] ?? 0) ?>">
                        </label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="is_active" value="1" <?= (int) ($expenseAccountForm['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">사용</span>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($expenseAccountForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions expense-account-actions">
                        <button type="submit" form="expense-account-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editExpenseAccount): ?>
                            <a href="/?page=<?= h($pageKey) ?>">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('경비 계정을 삭제 또는 사용중지 처리할까요?');">
                                <input type="hidden" name="action" value="expense_account_delete">
                                <input type="hidden" name="redirect_page" value="<?= h($pageKey) ?>">
                                <input type="hidden" name="id" value="<?= (int) $editExpenseAccount['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <h2><?= $editExpenseEntry ? '지출 기록 수정' : '지출 기록 등록' ?></h2>
                    <form id="expense-entry-form" class="admin-form expense-entry-form" method="post" action="/">
                        <input type="hidden" name="action" value="expense_entry_save">
                        <input type="hidden" name="redirect_page" value="<?= h($pageKey) ?>">
                        <input type="hidden" name="id" value="<?= (int) ($expenseEntryForm['id'] ?? 0) ?>">
                        <label>
                            <span>업체</span>
                            <input type="text" name="restaurant_name" value="<?= h((string) ($expenseEntryForm['restaurant_name'] ?? '경주고기')) ?>" required>
                        </label>
                        <label>
                            <span>지출일</span>
                            <input type="date" name="expense_date" value="<?= h((string) ($expenseEntryForm['expense_date'] ?? date('Y-m-d'))) ?>" required>
                        </label>
                        <label>
                            <span>계정</span>
                            <select name="account_id" required>
                                <option value="">계정 선택</option>
                                <?php foreach ($expenseAccountOptions as $accountOption): ?>
                                    <option value="<?= (int) $accountOption['id'] ?>" <?= (int) ($expenseEntryForm['account_id'] ?? 0) === (int) $accountOption['id'] ? 'selected' : '' ?>>
                                        <?= h((string) $accountOption['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>금액</span>
                            <input type="number" name="amount" min="0" step="1" value="<?= h((string) ($expenseEntryForm['amount'] ?? '0')) ?>" required>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($expenseEntryForm['memo'] ?? '')) ?>">
                        </label>
                    </form>
                    <div class="form-actions expense-entry-actions">
                        <button type="submit" form="expense-entry-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editExpenseEntry): ?>
                            <a href="/?page=<?= h($pageKey) ?>">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('경비 지출 기록을 삭제할까요?');">
                                <input type="hidden" name="action" value="expense_entry_delete">
                                <input type="hidden" name="redirect_page" value="<?= h($pageKey) ?>">
                                <input type="hidden" name="id" value="<?= (int) $editExpenseEntry['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <section class="employee-stats-side-summary">
                        <h2>계정 반영 기준</h2>
                        <?php foreach ($expenseAccountRows as $accountRow): ?>
                            <div class="employee-stats-side-row">
                                <span>
                                    <strong><?= h((string) $accountRow['account_name']) ?></strong>
                                    <small><?= (string) $accountRow['data_action'] === 'include' ? '반영' : '제외' ?> · <?= number_format((int) $accountRow['entry_count']) ?>건</small>
                                </span>
                                <span class="row-actions">
                                    <em class="status-pill status-<?= (string) $accountRow['data_action'] === 'include' ? 'approved' : 'canceled' ?>"><?= (string) $accountRow['data_action'] === 'include' ? '반영' : '제외' ?></em>
                                    <a class="row-action" href="/?page=<?= h($pageKey) ?>&edit_expense_account=<?= (int) $accountRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php elseif ($pageKey === 'orders'): ?>
                    <?php
                    $requestForm = $editPurchaseRequest ?: [
                        'id' => 0,
                        'restaurant_name' => '',
                        'request_date' => date('Y-m-d'),
                        'category' => array_key_first($purchaseCategoryLabels) ?: 'meat',
                        'item_name' => '',
                        'quantity' => '1',
                        'unit' => array_key_first($purchaseUnitLabels) ?: 'ea',
                        'desired_date' => '',
                        'vendor_name' => '',
                        'estimated_amount' => '0',
                        'priority' => 'normal',
                        'status' => 'requested',
                        'memo' => '',
                    ];
                    $requestCategories = $purchaseCategoryLabels ?: ['meat' => '육류', 'vegetable' => '야채류', 'liquor' => '주류', 'consumable' => '소모품', 'kitchen' => '주방/비품', 'etc' => '기타'];
                    $requestUnits = $purchaseUnitLabels ?: ['ea' => '개', 'kg' => 'kg', 'g' => 'g', 'box' => '박스', 'bottle' => '병', 'set' => '세트'];
                    $canManagePurchaseRequest = (int) ($user['role_level'] ?? 0) >= 50;
                    ?>
                    <h2><?= $editPurchaseRequest ? '사입신청 수정' : '사입신청 등록' ?></h2>
                    <form id="purchase-request-form" class="admin-form purchase-request-form" method="post" action="/">
                        <input type="hidden" name="action" value="purchase_request_save">
                        <input type="hidden" name="id" value="<?= (int) ($requestForm['id'] ?? 0) ?>">

                        <label>
                            <span>식당명</span>
                            <input type="text" name="restaurant_name" value="<?= h((string) ($requestForm['restaurant_name'] ?? '')) ?>" placeholder="예: 본점, 구미점" required>
                        </label>
                        <label>
                            <span>신청일</span>
                            <input type="date" name="request_date" value="<?= h((string) ($requestForm['request_date'] ?? date('Y-m-d'))) ?>" required>
                        </label>
                        <label>
                            <span>분류</span>
                            <select name="category">
                                <?php foreach ($requestCategories as $categoryCode => $categoryLabel): ?>
                                    <option value="<?= h((string) $categoryCode) ?>" <?= (string) ($requestForm['category'] ?? '') === (string) $categoryCode ? 'selected' : '' ?>><?= h((string) $categoryLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>품목명</span>
                            <input type="text" name="item_name" value="<?= h((string) ($requestForm['item_name'] ?? '')) ?>" placeholder="예: 삼겹살 원육, 닭정육" required>
                        </label>
                        <label>
                            <span>수량</span>
                            <input type="number" name="quantity" min="0.01" step="0.01" value="<?= h((string) ($requestForm['quantity'] ?? '1')) ?>" required>
                        </label>
                        <label>
                            <span>단위</span>
                            <select name="unit">
                                <?php foreach ($requestUnits as $unitCode => $unitLabel): ?>
                                    <option value="<?= h((string) $unitCode) ?>" <?= (string) ($requestForm['unit'] ?? '') === (string) $unitCode ? 'selected' : '' ?>><?= h((string) $unitLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>희망입고일</span>
                            <input type="date" name="desired_date" value="<?= h((string) ($requestForm['desired_date'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>거래처</span>
                            <input type="text" name="vendor_name" value="<?= h((string) ($requestForm['vendor_name'] ?? '')) ?>" placeholder="미정 가능">
                        </label>
                        <label>
                            <span>예상금액</span>
                            <input type="number" name="estimated_amount" min="0" step="100" value="<?= h((string) ($requestForm['estimated_amount'] ?? '0')) ?>">
                        </label>
                        <label>
                            <span>긴급도</span>
                            <select name="priority">
                                <?php foreach ($purchaseRequestPriorityLabels as $priorityCode => $priorityLabel): ?>
                                    <option value="<?= h($priorityCode) ?>" <?= (string) ($requestForm['priority'] ?? 'normal') === $priorityCode ? 'selected' : '' ?>><?= h($priorityLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>처리상태</span>
                            <select name="status" <?= $canManagePurchaseRequest ? '' : 'disabled' ?>>
                                <?php foreach ($purchaseRequestStatusLabels as $statusCode => $statusLabel): ?>
                                    <option value="<?= h($statusCode) ?>" <?= (string) ($requestForm['status'] ?? 'requested') === $statusCode ? 'selected' : '' ?>><?= h($statusLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$canManagePurchaseRequest): ?>
                                <input type="hidden" name="status" value="requested">
                            <?php endif; ?>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" value="<?= h((string) ($requestForm['memo'] ?? '')) ?>" placeholder="용도, 사양, 주의사항">
                        </label>
                    </form>
                    <div class="form-actions purchase-request-actions">
                        <button type="submit" form="purchase-request-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editPurchaseRequest): ?>
                            <a href="/?page=orders">신규 등록</a>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('사입신청을 삭제할까요?');">
                                <input type="hidden" name="action" value="purchase_request_delete">
                                <input type="hidden" name="id" value="<?= (int) $editPurchaseRequest['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif ($pageKey === 'users'): ?>
                    <h2><?= $editUser ? '회원 수정' : '회원 등록' ?></h2>
                    <form id="user-save-form" class="admin-form user-save-form" method="post" action="/">
                        <input type="hidden" name="action" value="user_save">
                        <input type="hidden" name="id" value="<?= (int) ($editUser['id'] ?? 0) ?>">

                        <label>
                            <span>아이디</span>
                            <input type="text" name="username" value="<?= h((string) ($editUser['username'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>이름</span>
                            <input type="text" name="name" value="<?= h((string) ($editUser['name'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>회원등급</span>
                            <select name="role_id" required>
                                <option value="">선택</option>
                                <?php foreach ($roleRows as $roleRow): ?>
                                    <option value="<?= (int) $roleRow['id'] ?>" <?= (int) ($editUser['role_id'] ?? 0) === (int) $roleRow['id'] ? 'selected' : '' ?>>
                                        <?= h($roleRow['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>근무식당</span>
                            <select name="restaurant_id" required>
                                <option value="">선택</option>
                                <?php $selectedRestaurantId = (int) ($editUser['restaurant_id'] ?? ($restaurantRows[0]['id'] ?? 0)); ?>
                                <?php foreach ($restaurantRows as $restaurantRow): ?>
                                    <option value="<?= (int) $restaurantRow['id'] ?>" <?= $selectedRestaurantId === (int) $restaurantRow['id'] ? 'selected' : '' ?>>
                                        <?= h((string) $restaurantRow['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>상태</span>
                            <select name="status">
                                <?php foreach ($statusLabels as $statusCode => $statusLabel): ?>
                                    <option value="<?= h($statusCode) ?>" <?= (string) ($editUser['status'] ?? 'active') === $statusCode ? 'selected' : '' ?>>
                                        <?= h($statusLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>이메일</span>
                            <input type="email" name="email" value="<?= h((string) ($editUser['email'] ?? '')) ?>">
                        </label>
                        <label>
                            <span>연락처</span>
                            <input type="text" name="phone" value="<?= h((string) ($editUser['phone'] ?? '')) ?>">
                        </label>
                        <label>
                            <span><?= $editUser ? '새 비밀번호' : '초기 비밀번호' ?></span>
                            <input type="password" name="password" <?= $editUser ? '' : 'required' ?>>
                        </label>

                    </form>
                    <div class="form-actions user-form-actions">
                        <button type="submit" form="user-save-form"><?= icon('check') ?><span>저장</span></button>
                        <?php if ($editUser): ?>
                            <a href="/?page=users">신규 등록</a>
                        <?php endif; ?>
                        <?php if ($editUser && (int) $editUser['id'] !== (int) $user['id']): ?>
                            <form class="delete-form" method="post" action="/" onsubmit="return confirm('회원을 삭제할까요?');">
                                <input type="hidden" name="action" value="user_delete">
                                <input type="hidden" name="id" value="<?= (int) $editUser['id'] ?>">
                                <button class="danger-action" type="submit"><?= icon('alert') ?><span>회원 삭제</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif ($pageKey === 'excel-imports'): ?>
                    <h2>엑셀업로드</h2>
                    <?php if ($excelImportPreview): ?>
                        <?php
                            $previewData = is_array($excelImportPreview['preview'] ?? null) ? $excelImportPreview['preview'] : [];
                            $previewType = (string) ($excelImportPreview['import_type'] ?? '');
                            $previewTab = $previewType === 'employee' ? 'employee' : 'expense';
                            $previewTokenValue = (string) ($excelImportPreview['token'] ?? '');
                            $previewRows = is_array($previewData['preview_rows'] ?? null) ? $previewData['preview_rows'] : [];
                            $previewWarnings = is_array($previewData['warnings'] ?? null) ? $previewData['warnings'] : [];
                        ?>
                        <section class="excel-preview-panel excel-tab-panel<?= ($excelMobileActiveTab ?? 'history') === $previewTab ? ' is-active' : '' ?>" data-excel-tab-panel="<?= h($previewTab) ?>">
                            <div class="excel-preview-head">
                                <span>
                                    <strong><?= h((string) ($excelImportPreview['import_label'] ?? '엑셀')) ?> 미리보기</strong>
                                    <small><?= h((string) ($excelImportPreview['original_filename'] ?? '')) ?> / <?= h((string) ($previewData['sheet_name'] ?? 'Sheet1')) ?></small>
                                </span>
                                <em class="status-pill status-pending">등록 대기</em>
                            </div>
                            <div class="excel-preview-summary">
                                <?php if ($previewType === 'employee'): ?>
                                    <span><strong><?= number_format((int) ($previewData['row_count'] ?? 0)) ?>건</strong><small>근무 행</small></span>
                                    <span><strong><?= number_format((int) ($previewData['employee_count'] ?? 0)) ?>명</strong><small>직원</small></span>
                                    <span><strong><?= h((string) (($previewData['period_start'] ?? '-') ?: '-')) ?> ~ <?= h((string) (($previewData['period_end'] ?? '-') ?: '-')) ?></strong><small>기간</small></span>
                                    <span><strong><?= number_format((float) ($previewData['total_pay'] ?? 0)) ?>원</strong><small>총 급여</small></span>
                                <?php else: ?>
                                    <span><strong><?= number_format((int) ($previewData['row_count'] ?? 0)) ?>행</strong><small>값 있는 행</small></span>
                                    <span><strong><?= h((string) ($excelImportPreview['memo'] ?: '-')) ?></strong><small>메모</small></span>
                                    <span><strong><?= number_format(max(1, (int) ceil(((int) ($excelImportPreview['file_size'] ?? 0)) / 1024))) ?>KB</strong><small>파일 크기</small></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($previewWarnings): ?>
                                <div class="excel-preview-warnings">
                                    <?php foreach ($previewWarnings as $warning): ?>
                                        <small><?= h((string) $warning) ?></small>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <div class="excel-preview-table">
                                <?php if ($previewType === 'employee'): ?>
                                    <div class="excel-preview-row excel-preview-row-head">
                                        <span>행</span>
                                        <span>직원</span>
                                        <span>업체/일자</span>
                                        <span>출퇴근</span>
                                        <span>급여</span>
                                    </div>
                                    <?php foreach ($previewRows as $previewRow): ?>
                                        <div class="excel-preview-row">
                                            <span><?= (int) ($previewRow['row_number'] ?? 0) ?></span>
                                            <span><?= h((string) ($previewRow['employee_name'] ?? '')) ?><small><?= h((string) ($previewRow['employee_code'] ?? '')) ?></small></span>
                                            <span><?= h((string) ($previewRow['restaurant_name'] ?? '-')) ?><small><?= h((string) (($previewRow['work_date'] ?? '-') ?: '-')) ?></small></span>
                                            <span><?= h(substr((string) (($previewRow['clock_in_at'] ?? '') ?: '-'), 11, 5)) ?> ~ <?= h(substr((string) (($previewRow['clock_out_at'] ?? '') ?: '-'), 11, 5)) ?><small><?= hrFormatMinutes((int) (($previewRow['rounded_total_minutes'] ?? 0) ?: ($previewRow['total_minutes'] ?? 0))) ?></small></span>
                                            <span><?= number_format((float) ($previewRow['total_pay'] ?? 0)) ?>원<small>시급 <?= number_format((float) ($previewRow['hourly_wage'] ?? 0)) ?></small></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="excel-preview-row excel-preview-row-head">
                                        <span>행</span>
                                        <span>1열</span>
                                        <span>2열</span>
                                        <span>3열</span>
                                        <span>4열</span>
                                    </div>
                                    <?php foreach ($previewRows as $previewRow): ?>
                                        <?php $cells = is_array($previewRow['cells'] ?? null) ? $previewRow['cells'] : []; ?>
                                        <div class="excel-preview-row">
                                            <span><?= (int) ($previewRow['row_number'] ?? 0) ?></span>
                                            <span><?= h((string) ($cells[0] ?? '')) ?></span>
                                            <span><?= h((string) ($cells[1] ?? '')) ?></span>
                                            <span><?= h((string) ($cells[2] ?? '')) ?></span>
                                            <span><?= h((string) ($cells[3] ?? '')) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="form-actions excel-preview-actions">
                                <form method="post" action="/">
                                    <input type="hidden" name="action" value="excel_import_commit">
                                    <input type="hidden" name="preview_token" value="<?= h($previewTokenValue) ?>">
                                    <button type="submit"><?= icon('check') ?><span>확인 후 등록</span></button>
                                </form>
                                <form method="post" action="/">
                                    <input type="hidden" name="action" value="excel_import_cancel">
                                    <input type="hidden" name="preview_token" value="<?= h($previewTokenValue) ?>">
                                    <button class="danger-action" type="submit"><?= icon('alert') ?><span>취소</span></button>
                                </form>
                            </div>
                        </section>
                    <?php endif; ?>
                    <div class="excel-tab-panel<?= ($excelMobileActiveTab ?? 'history') === 'employee' ? ' is-active' : '' ?>" data-excel-tab-panel="employee">
                    <form id="excel-import-employee-form" class="admin-form excel-import-form" method="post" action="/" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="excel_import_upload">
                        <input type="hidden" name="import_type" value="employee">
                        <label class="excel-file-dropzone" data-file-dropzone>
                            <input class="excel-file-input" type="file" name="excel_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            <span class="excel-dropzone-icon"><?= icon('file') ?></span>
                            <span class="excel-dropzone-copy">
                                <strong>직원 엑셀 파일을 끌어오거나 클릭</strong>
                                <small data-file-name>선택된 파일 없음 · .xlsx만 가능</small>
                            </span>
                            <span class="excel-dropzone-badge">XLSX</span>
                        </label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="replace_same_period" value="1" checked>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">같은 기간/지점 데이터 교체</span>
                        </label>
                        <div class="form-actions">
                            <button type="submit"><?= icon('check') ?><span>바로 등록</span></button>
                            <?php if ($excelEmployeeImportRows): ?>
                                <button class="danger-action" type="submit" form="hr-import-delete-latest-form"><?= icon('alert') ?><span>직전 자료 삭제</span></button>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php if ($excelEmployeeImportRows): ?>
                        <?php $latestEmployeeImportRow = $excelEmployeeImportRows[0]; ?>
                        <form id="hr-import-delete-latest-form" class="hidden-action-form" method="post" action="/" onsubmit="return confirm('직전 직원자료를 일괄 삭제할까요? 해당 업로드의 근무/급여 집계 데이터가 함께 삭제됩니다.');">
                            <input type="hidden" name="action" value="hr_import_delete_latest">
                        </form>
                        <div class="hr-import-summary excel-latest-delete-summary">
                            <strong>직전 직원자료</strong>
                            <small>
                                <?= h((string) ($latestEmployeeImportRow['original_filename'] ?? '')) ?>
                                / <?= h((string) (($latestEmployeeImportRow['period_start'] ?? '-') ?: '-')) ?> ~ <?= h((string) (($latestEmployeeImportRow['period_end'] ?? '-') ?: '-')) ?>
                                / <?= h((string) (($latestEmployeeImportRow['restaurant_name'] ?? '-') ?: '-')) ?>
                                / <?= number_format((int) ($latestEmployeeImportRow['row_count'] ?? 0)) ?>건
                            </small>
                        </div>
                    <?php endif; ?>
                    </div>

                    <form id="excel-import-sales-form" class="admin-form excel-import-form excel-tab-panel<?= ($excelMobileActiveTab ?? 'history') === 'sales' ? ' is-active' : '' ?>" data-excel-tab-panel="sales" method="post" action="/" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="sales_import_upload">
                        <input type="hidden" name="sales_period" value="week">
                        <input type="hidden" name="return_page" value="excel-imports">
                        <label class="excel-file-dropzone" data-file-dropzone>
                            <input class="excel-file-input" type="file" name="sales_excel_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            <span class="excel-dropzone-icon"><?= icon('file') ?></span>
                            <span class="excel-dropzone-copy">
                                <strong>POS 상품별 매출 엑셀 등록</strong>
                                <small data-file-name>선택된 파일 없음 · .xlsx만 가능</small>
                            </span>
                            <span class="excel-dropzone-badge">XLSX</span>
                        </label>
                        <label>
                            <span>식당</span>
                            <select name="restaurant_name" required>
                                <?php foreach ($salesRestaurantOptions as $restaurantOption): ?>
                                    <option value="<?= h((string) $restaurantOption) ?>" <?= (string) $restaurantOption === '경주고기' ? 'selected' : '' ?>><?= h((string) $restaurantOption) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="switch-control form-switch">
                            <input type="checkbox" name="replace_same_day" value="1" checked>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="switch-text">같은 날짜 데이터 교체</span>
                        </label>
                        <div class="form-actions">
                            <button type="submit"><?= icon('check') ?><span>매출 등록</span></button>
                            <a href="/?page=daily-sales"><?= icon('receipt') ?><span>매출현황</span></a>
                        </div>
                    </form>

                    <form id="excel-import-cost-rate-form" class="admin-form excel-import-form excel-tab-panel<?= ($excelMobileActiveTab ?? 'history') === 'cost' ? ' is-active' : '' ?>" data-excel-tab-panel="cost" method="post" action="/" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="product_cost_rate_import">
                        <label class="excel-file-dropzone" data-file-dropzone>
                            <input class="excel-file-input" type="file" name="cost_rate_excel_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            <span class="excel-dropzone-icon"><?= icon('percent') ?></span>
                            <span class="excel-dropzone-copy">
                                <strong>원가율 조정 엑셀 반영</strong>
                                <small data-file-name>선택한 파일 없음 · .xlsx만 가능</small>
                            </span>
                            <span class="excel-dropzone-badge">XLSX</span>
                        </label>
                        <div class="form-actions">
                            <button type="submit"><?= icon('check') ?><span>원가율 반영</span></button>
                            <a href="/?page=products"><?= icon('package') ?><span>상품관리</span></a>
                        </div>
                    </form>

                    <form id="excel-import-expense-form" class="admin-form excel-import-form excel-tab-panel<?= ($excelMobileActiveTab ?? 'history') === 'expense' ? ' is-active' : '' ?>" data-excel-tab-panel="expense" method="post" action="/" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="excel_import_upload">
                        <input type="hidden" name="import_type" value="expense">
                        <label class="excel-file-dropzone" data-file-dropzone>
                            <input class="excel-file-input" type="file" name="excel_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            <span class="excel-dropzone-icon"><?= icon('file') ?></span>
                            <span class="excel-dropzone-copy">
                                <strong>경비 엑셀 파일을 끌어오거나 클릭</strong>
                                <small data-file-name>선택된 파일 없음 · .xlsx만 가능</small>
                            </span>
                            <span class="excel-dropzone-badge">XLSX</span>
                        </label>
                        <label>
                            <span>메모</span>
                            <input type="text" name="memo" maxlength="500" placeholder="예: 6월 경비">
                        </label>
                        <div class="form-actions">
                            <button type="submit"><?= icon('file') ?><span>미리보기</span></button>
                        </div>
                    </form>
                <?php elseif (in_array($pageKey, $hrOperationalPages, true)): ?>
                    <h2>엑셀업로드</h2>
                    <div class="hr-import-summary">
                        <strong><?= h($hrFilterStartDate) ?> ~ <?= h($hrFilterEndDate) ?></strong>
                        <small>
                            <?= h($hrFilterRestaurant === 'all' ? '전체 업체' : $hrFilterRestaurant) ?>
                            / <?= number_format((int) ($hrSummary['record_count'] ?? 0)) ?>건 조회
                        </small>
                    </div>
                    <?php if (false): ?>
                    <div class="hr-import-summary">
                        <strong><?= $hrCurrentImport ? h((string) $hrCurrentImport['original_filename']) : '등록된 엑셀 없음' ?></strong>
                        <small>
                            <?php if ($hrCurrentImport): ?>
                                <?= h((string) ($hrCurrentImport['period_start'] ?: '-')) ?> ~ <?= h((string) ($hrCurrentImport['period_end'] ?: '-')) ?>
                                / <?= h((string) $hrCurrentImport['restaurant_name']) ?>
                                / <?= number_format((int) $hrCurrentImport['row_count']) ?>건
                            <?php else: ?>
                                근태관리, 근무표, 급여관리 모두 같은 엑셀 업로드 데이터를 사용합니다.
                            <?php endif; ?>
                        </small>
                    </div>
                    <?php endif; ?>
                    <div class="form-actions hr-excel-actions">
                        <a href="/?page=excel-imports"><?= icon('file') ?><span>엑셀업로드로 이동</span></a>
                    </div>

                    <?php if ($hrImportRows): ?>
                        <div class="hr-import-list">
                            <?php foreach ($hrImportRows as $importRow): ?>
                                <?php
                                    $importStart = (string) ($importRow['period_start'] ?: $hrFilterStartDate);
                                    $importEnd = (string) ($importRow['period_end'] ?: $hrFilterEndDate);
                                    $importRestaurant = (string) ($importRow['restaurant_name'] ?: 'all');
                                    $importHref = '/?' . http_build_query([
                                        'page' => $pageKey,
                                        'hr_period' => 'custom',
                                        'start_date' => $importStart,
                                        'end_date' => $importEnd,
                                        'hr_restaurant' => $importRestaurant,
                                    ]);
                                    $isActiveImportRange = $hrFilterStartDate === $importStart
                                        && $hrFilterEndDate === $importEnd
                                        && $hrFilterRestaurant === $importRestaurant;
                                ?>
                                <a class="<?= $isActiveImportRange ? 'active' : '' ?>" href="<?= h($importHref) ?>">
                                    <strong><?= h((string) ($importRow['period_start'] ?: '-')) ?> ~ <?= h((string) ($importRow['period_end'] ?: '-')) ?></strong>
                                    <small><?= h((string) $importRow['restaurant_name']) ?> / <?= number_format((int) $importRow['row_count']) ?>건 / <?= h((string) $importRow['imported_at']) ?></small>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php elseif ($pageKey === 'roles'): ?>
                    <h2><?= $editRole ? '회원등급 수정' : '회원등급 추가' ?></h2>
                    <form class="admin-form role-form" method="post" action="/">
                        <input type="hidden" name="action" value="role_save">
                        <input type="hidden" name="id" value="<?= (int) ($editRole['id'] ?? 0) ?>">

                        <label>
                            <span>등급코드</span>
                            <input type="text" name="code" value="<?= h((string) ($editRole['code'] ?? '')) ?>" <?= ($editRole['code'] ?? '') === 'super_admin' ? 'readonly' : '' ?> required>
                        </label>
                        <label>
                            <span>등급명</span>
                            <input type="text" name="name" value="<?= h((string) ($editRole['name'] ?? '')) ?>" required>
                        </label>
                        <label>
                            <span>레벨</span>
                            <input type="number" name="level" min="0" max="100" value="<?= (int) ($editRole['level'] ?? 10) ?>" <?= ($editRole['code'] ?? '') === 'super_admin' ? 'readonly' : '' ?>>
                        </label>
                        <label>
                            <span>설명</span>
                            <input type="text" name="description" value="<?= h((string) ($editRole['description'] ?? '')) ?>">
                        </label>

                        <div class="form-actions">
                            <button type="submit"><?= icon('check') ?><span>저장</span></button>
                            <?php if ($editRole): ?>
                                <a href="/?page=roles">신규 추가</a>
                            <?php endif; ?>
                        </div>
                    </form>

                <?php else: ?>
                    <h2>다음 작업</h2>
                    <ol>
                        <li>식당 마스터 테이블</li>
                        <li>식당별 권한과 사용자 범위</li>
                        <li>매출/비용/재고 공통 구조</li>
                        <li>식당별 통계 집계 기준</li>
                    </ol>
                <?php endif; ?>
            </aside>
            <?php endif; ?>
            <?php if ($pageKey === 'products'): ?>
                <section class="panel page-cost-history-panel product-tab-panel" data-product-tab-panel="history">
                    <div class="panel-head">
                        <h2>상품 원가 이력관리</h2>
                        <a class="row-action" href="/?page=cost-history&cost_history_type=product"><?= icon('database') ?><span>전체 이력관리</span></a>
                    </div>
                    <div class="empty-table cost-history-table page-cost-history-table employee-pay-history-table">
                        <div class="table-row table-head">
                            <span>상품</span>
                            <span>적용일</span>
                            <span>판매/원가</span>
                            <span>메모</span>
                            <span>관리</span>
                        </div>
                        <?php foreach ($productCostHistoryRows as $historyRow): ?>
                            <div class="table-row cost-history-row">
                                <span>
                                    <strong><?= h((string) $historyRow['product_name']) ?></strong>
                                    <small><?= h((string) $historyRow['product_code']) ?> / <?= h((string) ($historyRow['major_category'] ?: '-')) ?><?= (string) ($historyRow['middle_category'] ?? '') !== '' ? ' / ' . h((string) $historyRow['middle_category']) : '' ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) $historyRow['effective_date']) ?></strong>
                                    <small>수정 <?= h((string) ($historyRow['updated_at'] ?? $historyRow['created_at'] ?? '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= number_format((float) $historyRow['sale_price']) ?>원 / <?= number_format((float) $historyRow['purchase_unit_price']) ?>원</strong>
                                    <small>원가율 <?= rtrim(rtrim(number_format((float) $historyRow['cost_rate'], 2), '0'), '.') ?>%</small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($historyRow['memo'] ?: '-')) ?></strong>
                                    <small>ID <?= (int) $historyRow['id'] ?></small>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=cost-history&cost_history_type=product&edit_product_history=<?= (int) $historyRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('상품 원가 이력을 삭제할까요?');">
                                        <input type="hidden" name="action" value="product_cost_history_delete">
                                        <input type="hidden" name="return_page" value="products">
                                        <input type="hidden" name="product_store" value="<?= h($selectedProductStore) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $historyRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$productCostHistoryRows): ?>
                            <div class="table-row">
                                <span>등록된 상품 원가 이력이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>상품을 저장하면 적용일 기준 이력이 생성됩니다.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
            <?php if ($pageKey === 'employees'): ?>
                <section class="panel page-cost-history-panel employee-tab-panel<?= ($employeeMobileActiveTab ?? 'list') === 'history' ? ' is-active' : '' ?>" data-employee-tab-panel="history">
                    <div class="panel-head">
                        <h2>직원 급여 이력관리</h2>
                        <a class="row-action" href="/?page=cost-history&cost_history_type=employee"><?= icon('database') ?><span>전체 이력관리</span></a>
                    </div>
                    <div class="empty-table cost-history-table page-cost-history-table">
                        <div class="table-row table-head">
                            <span>직원</span>
                            <span>적용일</span>
                            <span>급여기준</span>
                            <span>메모</span>
                            <span>관리</span>
                        </div>
                        <?php foreach ($employeePayHistoryRows as $historyRow): ?>
                            <div class="table-row cost-history-row employee-pay-history-row">
                                <span>
                                    <strong><?= h((string) $historyRow['employee_name']) ?></strong>
                                    <small><?= h((string) $historyRow['employee_code']) ?> / <?= h((string) ($historyRow['restaurant_name'] ?: '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) $historyRow['effective_date']) ?></strong>
                                    <small>수정 <?= h((string) ($historyRow['updated_at'] ?? $historyRow['created_at'] ?? '-')) ?></small>
                                </span>
                                <span>
                                    <strong><?= h($employeeSalaryTypeLabels[$historyRow['salary_type']] ?? (string) $historyRow['salary_type']) ?></strong>
                                    <small class="employee-pay-history-full-pay">시 <?= number_format((float) $historyRow['hourly_wage']) ?> / 주 <?= number_format((float) $historyRow['weekly_salary']) ?> / 일 <?= number_format((float) $historyRow['daily_salary']) ?> / 월 <?= number_format((float) $historyRow['monthly_salary']) ?><?= (float) ($historyRow['allowance_amount'] ?? 0) > 0 ? ' / 수당 ' . h((string) ($historyRow['allowance_name'] ?: '추가수당')) . ' ' . number_format((float) $historyRow['allowance_amount']) : '' ?></small>
                                    <small class="employee-pay-history-mobile-wage">시급 <?= number_format((float) $historyRow['hourly_wage']) ?>원</small>
                                </span>
                                <span>
                                    <strong><?= h((string) ($historyRow['memo'] ?: '-')) ?></strong>
                                    <small>ID <?= (int) $historyRow['id'] ?></small>
                                </span>
                                <span class="row-actions">
                                    <a class="row-action" href="/?page=cost-history&cost_history_type=employee&edit_employee_history=<?= (int) $historyRow['id'] ?>"><?= icon('settings') ?><span>수정</span></a>
                                    <form method="post" action="/" onsubmit="return confirm('직원 급여 이력을 삭제할까요?');">
                                        <input type="hidden" name="action" value="employee_pay_history_delete">
                                        <input type="hidden" name="return_page" value="employees">
                                        <input type="hidden" name="employee_store" value="<?= h($selectedEmployeeStore) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $historyRow['id'] ?>">
                                        <button class="row-action danger" type="submit"><?= icon('alert') ?><span>삭제</span></button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$employeePayHistoryRows): ?>
                            <div class="table-row">
                                <span>등록된 직원 급여 이력이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>직원을 저장하면 급여 적용일 기준 이력이 생성됩니다.</span>
                                <span>-</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
            <?php if ($pageKey === 'hr-settings'): ?>
                <section class="panel hr-settings-accordion-panel">
                    <h2>인사관리 설정항목</h2>
                    <div class="hr-setting-accordion">
                        <?php foreach ($hrSettingRowsByGroup as $groupKey => $groupSettings): ?>
                            <?php
                            $enabledInGroup = 0;
                            foreach ($groupSettings as $settingRow) {
                                $enabledInGroup += (int) $settingRow['is_enabled'] === 1 ? 1 : 0;
                            }
                            ?>
                            <details class="hr-setting-accordion-item">
                                <summary>
                                    <span>
                                        <strong><?= h($hrSettingGroupLabels[$groupKey] ?? (string) $groupKey) ?></strong>
                                        <small><?= number_format($enabledInGroup) ?> / <?= number_format(count($groupSettings)) ?>개 사용</small>
                                    </span>
                                    <span class="accordion-mark" aria-hidden="true"></span>
                                </summary>
                                <div class="hr-setting-accordion-body">
                                    <?php foreach ($groupSettings as $settingRow): ?>
                                        <div class="hr-setting-accordion-row">
                                            <span>
                                                <strong><?= h((string) $settingRow['label']) ?></strong>
                                                <small><?= h((string) $settingRow['description']) ?></small>
                                            </span>
                                            <em class="status-pill status-<?= (int) $settingRow['is_enabled'] === 1 ? 'approved' : 'canceled' ?>">
                                                <?= (int) $settingRow['is_enabled'] === 1 ? '사용' : '미사용' ?>
                                            </em>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </section>
                <section class="panel hr-settings-history-panel page-cost-history-panel">
                    <div class="panel-head">
                        <h2>수당/공제 적용 이력</h2>
                    </div>
                    <div class="empty-table hr-allowance-history-table">
                        <div class="table-row table-head">
                            <span>항목</span>
                            <span>적용일</span>
                            <span>상태</span>
                            <span>메모</span>
                        </div>
                        <?php foreach ($hrAllowanceSettingHistoryRows as $historyRow): ?>
                            <div class="table-row hr-allowance-history-row">
                                <span>
                                    <strong><?= h((string) $historyRow['label']) ?></strong>
                                    <small><?= h((string) $historyRow['setting_key']) ?></small>
                                </span>
                                <span>
                                    <strong><?= h((string) $historyRow['effective_date']) ?></strong>
                                    <small><?= h((string) ($historyRow['created_at'] ?? '-')) ?></small>
                                </span>
                                <span>
                                    <em class="status-pill status-<?= (int) $historyRow['is_enabled'] === 1 ? 'approved' : 'canceled' ?>">
                                        <?= (int) $historyRow['is_enabled'] === 1 ? '사용' : '미사용' ?>
                                    </em>
                                </span>
                                <span>
                                    <strong><?= h((string) ($historyRow['memo'] ?: '-')) ?></strong>
                                    <small><?= h($hrSettingGroupLabels[$historyRow['setting_group']] ?? (string) $historyRow['setting_group']) ?></small>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$hrAllowanceSettingHistoryRows): ?>
                            <div class="table-row">
                                <span>등록된 수당/공제 이력이 없습니다.</span>
                                <span>-</span>
                                <span>-</span>
                                <span>인사관리 설정 저장 시 적용일 기준으로 이력이 생성됩니다.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
            <?php if ($pageKey === 'roles'): ?>
                <section class="panel permission-panel role-permission-panel role-tab-panel<?= (($roleMobileActiveTab ?? 'list') === 'permissions' ? ' is-active' : '') ?>" data-role-tab-panel="permissions">
                    <h2>등급별 권한 설정</h2>
                    <form method="get" action="/" class="permission-role-select">
                        <input type="hidden" name="page" value="roles">
                        <select name="perm_role" onchange="this.form.submit()">
                            <?php foreach ($roleRows as $roleRow): ?>
                                <option value="<?= (int) $roleRow['id'] ?>" <?= (int) $permissionRoleId === (int) $roleRow['id'] ? 'selected' : '' ?>>
                                    <?= h($roleRow['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>

                    <form class="permission-form" method="post" action="/">
                        <input type="hidden" name="action" value="role_permissions_save">
                        <input type="hidden" name="role_id" value="<?= (int) $permissionRoleId ?>">

                        <?php foreach ($rolePermissionGroups as $groupLabel => $items): ?>
                            <section class="permission-group">
                                <h3><?= h($groupLabel) ?></h3>
                                <?php foreach ($items as $item): ?>
                                    <?php $pageKeyValue = (string) $item['page_key']; ?>
                                    <div class="permission-row">
                                        <span><?= h($item['menu_label']) ?></span>
                                        <em><?= h($pageKeyValue) ?></em>
                                        <span class="permission-checks">
                                            <label class="switch-control">
                                                <input type="checkbox" name="can_view[]" value="<?= h($pageKeyValue) ?>" <?= (int) $item['can_view'] === 1 ? 'checked' : '' ?> <?= $permissionRoleId < 1 ? 'disabled' : '' ?>>
                                                <span class="switch-track" aria-hidden="true"></span>
                                                <span class="switch-text">보기</span>
                                            </label>
                                            <label class="switch-control">
                                                <input type="checkbox" name="can_manage[]" value="<?= h($pageKeyValue) ?>" <?= (int) $item['can_manage'] === 1 ? 'checked' : '' ?> <?= $permissionRoleId < 1 ? 'disabled' : '' ?>>
                                                <span class="switch-track" aria-hidden="true"></span>
                                                <span class="switch-text">관리</span>
                                            </label>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </section>
                        <?php endforeach; ?>

                        <div class="form-actions">
                            <button type="submit" <?= $permissionRoleId < 1 ? 'disabled' : '' ?>><?= icon('shield') ?><span>권한 저장</span></button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        </section>
    </main>
</div>
<button class="scroll-top-button" type="button" data-scroll-top aria-label="상단으로 이동">
    <span aria-hidden="true">↑</span>
    <span>상단</span>
</button>
<?php if ($pageKey === 'employee-stats'): ?>
<script src="https://www.gstatic.com/charts/loader.js"></script>
<?php endif; ?>
<script src="/assets/js/app.js?v=20260715-password-change-button-01"></script>
</body>
</html>
