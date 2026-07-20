<?php
declare(strict_types=1);

function profitEnsureTables(mysqli $db): void
{
    ensureSalesTables($db);
    ensureHrWorkTables($db);
    ensureExpenseTables($db);
    ensureProductTables($db);
}

function profitRestaurantOptions(mysqli $db): array
{
    profitEnsureTables($db);

    $options = [];
    $append = static function (mixed $value, int $count = 0) use (&$options): void {
        $name = trim((string) $value);
        if ($name === '') {
            return;
        }
        if (!isset($options[$name])) {
            $options[$name] = ['restaurant_name' => $name, 'entry_count' => 0];
        }
        $options[$name]['entry_count'] += $count;
    };

    $restaurantTable = $db->query("SHOW TABLES LIKE 'app_restaurants'");
    $hasRestaurantTable = $restaurantTable && $restaurantTable->num_rows > 0;
    if ($restaurantTable) {
        $restaurantTable->free();
    }
    if ($hasRestaurantTable) {
        $result = $db->query("SELECT name FROM app_restaurants WHERE status = 'active' ORDER BY sort_order, name");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $append($row['name'] ?? '', 0);
            }
            $result->free();
        }
    }

    foreach ([
        'SELECT restaurant_name, COUNT(*) AS entry_count FROM app_sales_import_batches GROUP BY restaurant_name',
        'SELECT restaurant_name, COUNT(*) AS entry_count FROM app_hr_work_records GROUP BY restaurant_name',
        'SELECT restaurant_name, COUNT(*) AS entry_count FROM app_expense_entries GROUP BY restaurant_name',
    ] as $sql) {
        $result = $db->query($sql);
        if (!$result) {
            continue;
        }
        while ($row = $result->fetch_assoc()) {
            $append($row['restaurant_name'] ?? '', (int) ($row['entry_count'] ?? 0));
        }
        $result->free();
    }

    $append('경주고기', 0);
    $append('멕시카나', 0);
    uasort($options, static fn (array $a, array $b): int => strcmp((string) $a['restaurant_name'], (string) $b['restaurant_name']));

    return array_values($options);
}

function profitEstimateRows(mysqli $db, string $startDate, string $endDate, string $restaurantName = 'all'): array
{
    profitEnsureTables($db);

    $restaurantOptions = profitRestaurantOptions($db);
    $groups = [];
    foreach ($restaurantOptions as $restaurantOption) {
        $name = (string) ($restaurantOption['restaurant_name'] ?? '');
        if ($name === '' || ($restaurantName !== 'all' && $restaurantName !== $name)) {
            continue;
        }
        $rows[$name] = [
            'restaurant_name' => $name,
            'sales_amount' => 0.0,
            'sales_row_count' => 0,
            'food_cost_amount' => 0.0,
            'food_cost_base_sales' => 0.0,
            'costed_product_count' => 0,
            'labor_cost_amount' => 0.0,
            'labor_minutes' => 0,
            'labor_record_count' => 0,
            'expense_amount' => 0.0,
            'expense_count' => 0,
        ];
    }

    $ensureRow = static function (string $name) use (&$rows): void {
        if ($name === '' || isset($rows[$name])) {
            return;
        }
        $rows[$name] = [
            'restaurant_name' => $name,
            'sales_amount' => 0.0,
            'sales_row_count' => 0,
            'food_cost_amount' => 0.0,
            'food_cost_base_sales' => 0.0,
            'costed_product_count' => 0,
            'labor_cost_amount' => 0.0,
            'labor_minutes' => 0,
            'labor_record_count' => 0,
            'expense_amount' => 0.0,
            'expense_count' => 0,
        ];
    };

    $restaurantWhere = $restaurantName === 'all' ? '' : ' AND restaurant_name = ?';
    $types = $restaurantName === 'all' ? 'ss' : 'sss';
    $params = $restaurantName === 'all' ? [$startDate, $endDate] : [$startDate, $endDate, $restaurantName];

    $salesStmt = $db->prepare(
        "SELECT restaurant_name, COALESCE(SUM(net_sales), 0) AS sales_amount, COALESCE(SUM(row_count), 0) AS sales_row_count
         FROM app_sales_import_batches
         WHERE sales_date BETWEEN ? AND ?{$restaurantWhere}
         GROUP BY restaurant_name"
    );
    if ($salesStmt) {
        $salesStmt->bind_param($types, ...$params);
        $salesStmt->execute();
        $result = $salesStmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $name = (string) ($row['restaurant_name'] ?? '');
            $ensureRow($name);
            if ($name !== '') {
                $rows[$name]['sales_amount'] = (float) ($row['sales_amount'] ?? 0);
                $rows[$name]['sales_row_count'] = (int) ($row['sales_row_count'] ?? 0);
            }
        }
        $salesStmt->close();
    }

    $costStmt = $db->prepare(
        "SELECT
            sr.restaurant_name,
            COALESCE(SUM(
                sr.net_sales *
                CASE
                    WHEN p.cost_rate > 0 THEN p.cost_rate
                    WHEN p.purchase_unit_price > 0 AND p.sale_price > 0 THEN (p.purchase_unit_price / p.sale_price) * 100
                    ELSE 0
                END / 100
            ), 0) AS food_cost_amount,
            COALESCE(SUM(CASE
                WHEN p.cost_rate > 0 OR (p.purchase_unit_price > 0 AND p.sale_price > 0) THEN sr.net_sales
                ELSE 0
            END), 0) AS food_cost_base_sales,
            COUNT(DISTINCT CASE
                WHEN p.cost_rate > 0 OR (p.purchase_unit_price > 0 AND p.sale_price > 0) THEN COALESCE(sr.product_id, 0)
                ELSE NULL
            END) AS costed_product_count
         FROM app_sales_product_rows sr
         LEFT JOIN app_products p ON p.id = sr.product_id
         WHERE sr.sales_date BETWEEN ? AND ?{$restaurantWhere}
         GROUP BY sr.restaurant_name"
    );
    if ($costStmt) {
        $costStmt->bind_param($types, ...$params);
        $costStmt->execute();
        $result = $costStmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $name = (string) ($row['restaurant_name'] ?? '');
            $ensureRow($name);
            if ($name !== '') {
                $rows[$name]['food_cost_amount'] = (float) ($row['food_cost_amount'] ?? 0);
                $rows[$name]['food_cost_base_sales'] = (float) ($row['food_cost_base_sales'] ?? 0);
                $rows[$name]['costed_product_count'] = (int) ($row['costed_product_count'] ?? 0);
            }
        }
        $costStmt->close();
    }

    $laborStmt = $db->prepare(
        "SELECT
            restaurant_name,
            COALESCE(SUM(total_pay), 0) AS labor_cost_amount,
            COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS labor_minutes,
            COUNT(*) AS labor_record_count
         FROM app_hr_work_records
         WHERE work_date BETWEEN ? AND ?{$restaurantWhere}
         GROUP BY restaurant_name"
    );
    if ($laborStmt) {
        $laborStmt->bind_param($types, ...$params);
        $laborStmt->execute();
        $result = $laborStmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $name = (string) ($row['restaurant_name'] ?? '');
            $ensureRow($name);
            if ($name !== '') {
                $rows[$name]['labor_cost_amount'] = (float) ($row['labor_cost_amount'] ?? 0);
                $rows[$name]['labor_minutes'] = (int) ($row['labor_minutes'] ?? 0);
                $rows[$name]['labor_record_count'] = (int) ($row['labor_record_count'] ?? 0);
            }
        }
        $laborStmt->close();
    }

    $expenseRestaurantWhere = $restaurantName === 'all' ? '' : ' AND e.restaurant_name = ?';
    $expenseTypes = $restaurantName === 'all' ? 'ssss' : 'sssss';
    $expenseParams = $restaurantName === 'all'
        ? [$startDate, $endDate, $startDate, $endDate]
        : [$startDate, $endDate, $startDate, $endDate, $restaurantName];
    $expenseStmt = $db->prepare(
        "SELECT
            e.restaurant_name,
            e.expense_date,
            e.expense_type,
            e.amount,
            e.allocation_period
         FROM app_expense_entries e
         INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'include'
         WHERE (
               (
                   e.expense_type = 'fixed'
                   AND e.expense_date >= DATE_SUB(?, INTERVAL 365 DAY)
                   AND e.expense_date <= DATE_ADD(?, INTERVAL 365 DAY)
               )
               OR (
                   e.expense_type <> 'fixed'
                   AND e.expense_date >= ?
                   AND e.expense_date <= ?
               )
           )
           {$expenseRestaurantWhere}
         ORDER BY e.restaurant_name, e.expense_date"
    );
    if ($expenseStmt) {
        $expenseStmt->bind_param($expenseTypes, ...$expenseParams);
        $expenseStmt->execute();
        $result = $expenseStmt->get_result();
        $rangeStart = new DateTimeImmutable($startDate);
        $rangeEnd = new DateTimeImmutable($endDate);
        while ($row = $result->fetch_assoc()) {
            $name = (string) ($row['restaurant_name'] ?? '');
            $ensureRow($name);
            if ($name !== '') {
                $expenseDate = expenseNormalizeDate((string) ($row['expense_date'] ?? ''));
                if ($expenseDate === null) {
                    continue;
                }
                $amount = (float) ($row['amount'] ?? 0);
                if ((string) ($row['expense_type'] ?? 'general') === 'fixed') {
                    $allocationRange = expenseAllocationDateRange(
                        (string) ($row['allocation_period'] ?? 'once'),
                        $expenseDate
                    );
                    if ($allocationRange === null) {
                        continue;
                    }
                    $allocationDays = max(1, (int) ($allocationRange['days'] ?? 1));
                    $expenseStart = $allocationRange['start'];
                    $expenseEnd = $allocationRange['end'];
                    $overlapStart = $expenseStart > $rangeStart ? $expenseStart : $rangeStart;
                    $overlapEnd = $expenseEnd < $rangeEnd ? $expenseEnd : $rangeEnd;
                    if ($overlapStart > $overlapEnd) {
                        continue;
                    }
                    $overlapDays = ((int) $overlapStart->diff($overlapEnd)->format('%a')) + 1;
                    $amount = round($amount / $allocationDays * $overlapDays, 2);
                } elseif ($expenseDate < $startDate || $expenseDate > $endDate) {
                    continue;
                }
                if ($amount <= 0) {
                    continue;
                }
                $rows[$name]['expense_amount'] += $amount;
                $rows[$name]['expense_count']++;
            }
        }
        $expenseStmt->close();
    }

    foreach ($rows as &$row) {
        $sales = (float) $row['sales_amount'];
        $foodCost = (float) $row['food_cost_amount'];
        $laborCost = (float) $row['labor_cost_amount'];
        $expense = (float) $row['expense_amount'];
        $row['operating_cost_amount'] = $foodCost + $laborCost + $expense;
        $row['profit_amount'] = $sales - (float) $row['operating_cost_amount'];
        $row['food_cost_rate'] = $sales > 0 ? ($foodCost / $sales * 100) : 0.0;
        $row['labor_cost_rate'] = $sales > 0 ? ($laborCost / $sales * 100) : 0.0;
        $row['expense_rate'] = $sales > 0 ? ($expense / $sales * 100) : 0.0;
        $row['profit_rate'] = $sales > 0 ? ((float) $row['profit_amount'] / $sales * 100) : 0.0;
    }
    unset($row);

    usort($rows, static function (array $a, array $b): int {
        return ((float) $b['profit_amount'] <=> (float) $a['profit_amount'])
            ?: ((float) $b['sales_amount'] <=> (float) $a['sales_amount'])
            ?: strcmp((string) $a['restaurant_name'], (string) $b['restaurant_name']);
    });

    return array_values($rows);
}

function foodCostProductRows(mysqli $db, string $startDate, string $endDate, string $restaurantName): array
{
    profitEnsureTables($db);

    $restaurantWhere = $restaurantName === 'all' ? '' : ' AND sr.restaurant_name = ?';
    $types = $restaurantName === 'all' ? 'ss' : 'sss';
    $params = $restaurantName === 'all' ? [$startDate, $endDate] : [$startDate, $endDate, $restaurantName];

    $stmt = $db->prepare(
        "SELECT
            sr.restaurant_name,
            MAX(sr.product_id) AS product_id,
            MAX(sr.major_category) AS major_category,
            MAX(sr.middle_category) AS middle_category,
            sr.product_code,
            sr.product_name,
            SUM(sr.sales_quantity) AS sales_quantity,
            SUM(sr.net_sales) AS net_sales,
            MAX(p.product_name) AS linked_product_name,
            MAX(p.sale_price) AS sale_price,
            MAX(p.purchase_unit_price) AS purchase_unit_price,
            MAX(p.cost_rate) AS configured_cost_rate,
            CASE
                WHEN MAX(p.cost_rate) > 0 THEN MAX(p.cost_rate)
                WHEN MAX(p.purchase_unit_price) > 0 AND MAX(p.sale_price) > 0 THEN (MAX(p.purchase_unit_price) / MAX(p.sale_price)) * 100
                ELSE 0
            END AS applied_cost_rate,
            SUM(
                sr.net_sales *
                CASE
                    WHEN p.cost_rate > 0 THEN p.cost_rate
                    WHEN p.purchase_unit_price > 0 AND p.sale_price > 0 THEN (p.purchase_unit_price / p.sale_price) * 100
                    ELSE 0
                END / 100
            ) AS food_cost_amount,
            COUNT(*) AS source_row_count,
            SUM(CASE WHEN sr.product_id IS NULL THEN 0 ELSE 1 END) AS linked_row_count
         FROM app_sales_product_rows sr
         LEFT JOIN app_products p ON p.id = sr.product_id
         WHERE sr.sales_date BETWEEN ? AND ?{$restaurantWhere}
         GROUP BY sr.restaurant_name, sr.product_id, sr.product_code, sr.product_name
         ORDER BY SUM(sr.net_sales) DESC, SUM(sr.sales_quantity) DESC, sr.product_name
         LIMIT 500"
    );
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $netSales = (float) ($row['net_sales'] ?? 0);
        $costAmount = (float) ($row['food_cost_amount'] ?? 0);
        $appliedRate = (float) ($row['applied_cost_rate'] ?? 0);
        $row['food_cost_amount'] = $costAmount;
        $row['applied_cost_rate'] = $appliedRate;
        $row['is_cost_applied'] = $appliedRate > 0 && $netSales > 0;
        $row['net_sales_cost_rate'] = $netSales > 0 ? ($costAmount / $netSales * 100) : 0.0;
        $rows[] = $row;
    }
    $stmt->close();

    return $rows;
}

function laborCostDetailRows(mysqli $db, string $startDate, string $endDate, string $restaurantName): array
{
    profitEnsureTables($db);

    $restaurantWhere = $restaurantName === 'all' ? '' : ' AND restaurant_name = ?';
    $types = $restaurantName === 'all' ? 'ss' : 'sss';
    $params = $restaurantName === 'all' ? [$startDate, $endDate] : [$startDate, $endDate, $restaurantName];

    $stmt = $db->prepare(
        "SELECT
            restaurant_name,
            employee_code,
            employee_name,
            MAX(job_name) AS job_name,
            MIN(work_date) AS first_work_date,
            MAX(work_date) AS last_work_date,
            COUNT(*) AS work_record_count,
            COUNT(DISTINCT work_date) AS work_day_count,
            COALESCE(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0) AS total_minutes,
            COALESCE(SUM(CASE WHEN rounded_break_minutes > 0 THEN rounded_break_minutes ELSE total_break_minutes END), 0) AS total_break_minutes,
            COALESCE(
                SUM(hourly_wage * (CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END))
                / NULLIF(SUM(CASE WHEN rounded_total_minutes > 0 THEN rounded_total_minutes ELSE total_minutes END), 0),
                0
            ) AS hourly_wage,
            COALESCE(SUM(base_pay), 0) AS base_pay,
            COALESCE(SUM(overtime_pay), 0) AS overtime_pay,
            COALESCE(SUM(night_pay), 0) AS night_pay,
            COALESCE(SUM(holiday_pay), 0) AS holiday_pay,
            COALESCE(SUM(extra_allowance), 0) AS extra_allowance,
            COALESCE(SUM(total_pay), 0) AS total_pay
         FROM app_hr_work_records
         WHERE work_date BETWEEN ? AND ?{$restaurantWhere}
         GROUP BY restaurant_name, employee_code, employee_name
         ORDER BY COALESCE(SUM(total_pay), 0) DESC, employee_name
         LIMIT 500"
    );
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $detailRestaurantName = trim((string) ($row['restaurant_name'] ?? ''));
        if ($restaurantName !== 'all' && $detailRestaurantName !== $restaurantName) {
            continue;
        }
        $row['detail_restaurant_name'] = $detailRestaurantName;
        $row['detail_minutes'] = max(0, (int) ($row['total_minutes'] ?? 0));
        $row['detail_break_minutes'] = max(0, (int) ($row['total_break_minutes'] ?? 0));
        $row['premium_pay'] = (float) ($row['overtime_pay'] ?? 0)
            + (float) ($row['night_pay'] ?? 0)
            + (float) ($row['holiday_pay'] ?? 0)
            + (float) ($row['extra_allowance'] ?? 0);
        $rows[] = $row;
    }
    $stmt->close();

    return $rows;
}

function expenseRatioDetailRows(mysqli $db, string $startDate, string $endDate, string $restaurantName): array
{
    profitEnsureTables($db);

    $restaurantWhere = $restaurantName === 'all' ? '' : ' AND e.restaurant_name = ?';
    $types = $restaurantName === 'all' ? 'ssss' : 'sssss';
    $params = $restaurantName === 'all'
        ? [$startDate, $endDate, $startDate, $endDate]
        : [$startDate, $endDate, $startDate, $endDate, $restaurantName];

    $stmt = $db->prepare(
        "SELECT
            e.restaurant_name,
            e.expense_date,
            e.account_name,
            e.expense_type,
            e.amount,
            e.allocation_period,
            e.memo,
            e.source_type,
            a.source_name AS account_source_name
         FROM app_expense_entries e
         INNER JOIN app_expense_accounts a ON a.id = e.account_id AND a.data_action = 'include'
         WHERE (
               (
                   e.expense_type = 'fixed'
                   AND e.expense_date >= DATE_SUB(?, INTERVAL 365 DAY)
                   AND e.expense_date <= DATE_ADD(?, INTERVAL 365 DAY)
               )
               OR (
                   e.expense_type <> 'fixed'
                   AND e.expense_date >= ?
                   AND e.expense_date <= ?
               )
           )
           {$restaurantWhere}
         ORDER BY e.account_name, e.expense_date DESC, e.amount DESC, e.id DESC
         LIMIT 500"
    );
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $groups = [];
    $result = $stmt->get_result();
    $rangeStart = new DateTimeImmutable($startDate);
    $rangeEnd = new DateTimeImmutable($endDate);
    while ($row = $result->fetch_assoc()) {
        $expenseDate = expenseNormalizeDate((string) ($row['expense_date'] ?? ''));
        if ($expenseDate === null) {
            continue;
        }
        $amount = (float) ($row['amount'] ?? 0);
        $appliedAmount = $amount;
        $appliedDays = 1;
        $allocationDays = 1;
        if ((string) ($row['expense_type'] ?? 'general') === 'fixed') {
            $allocationRange = expenseAllocationDateRange(
                (string) ($row['allocation_period'] ?? 'once'),
                $expenseDate
            );
            if ($allocationRange === null) {
                continue;
            }
            $allocationDays = max(1, (int) ($allocationRange['days'] ?? 1));
            $expenseStart = $allocationRange['start'];
            $expenseEnd = $allocationRange['end'];
            $overlapStart = $expenseStart > $rangeStart ? $expenseStart : $rangeStart;
            $overlapEnd = $expenseEnd < $rangeEnd ? $expenseEnd : $rangeEnd;
            if ($overlapStart > $overlapEnd) {
                continue;
            }
            $appliedDays = ((int) $overlapStart->diff($overlapEnd)->format('%a')) + 1;
            $appliedAmount = round($amount / $allocationDays * $appliedDays, 2);
        } elseif ($expenseDate < $startDate || $expenseDate > $endDate) {
            continue;
        }
        if ($appliedAmount <= 0) {
            continue;
        }
        $accountName = trim((string) ($row['account_name'] ?? ''));
        $expenseType = (string) ($row['expense_type'] ?? 'general');
        $groupKey = $accountName . "\n" . $expenseType . "\n" . (string) ($row['account_source_name'] ?? '');
        if (!isset($groups[$groupKey])) {
            $groups[$groupKey] = [
                'restaurant_name' => (string) ($row['restaurant_name'] ?? ''),
                'account_name' => $accountName,
                'account_source_name' => (string) ($row['account_source_name'] ?? ''),
                'expense_type' => $expenseType,
                'applied_amount' => 0.0,
                'amount' => 0.0,
                'entry_count' => 0,
                'fixed_count' => 0,
                'general_count' => 0,
                'first_expense_date' => (string) ($row['expense_date'] ?? ''),
                'last_expense_date' => (string) ($row['expense_date'] ?? ''),
                'applied_days' => 0,
                'allocation_days' => 0,
            ];
        }
        $groups[$groupKey]['applied_amount'] += $appliedAmount;
        $groups[$groupKey]['amount'] += $amount;
        $groups[$groupKey]['entry_count']++;
        if ($expenseType === 'fixed') {
            $groups[$groupKey]['fixed_count']++;
        } else {
            $groups[$groupKey]['general_count']++;
        }
        $groups[$groupKey]['applied_days'] += $appliedDays;
        $groups[$groupKey]['allocation_days'] += $allocationDays;
        $expenseDateText = (string) ($row['expense_date'] ?? '');
        if ($expenseDateText !== '') {
            if ((string) $groups[$groupKey]['first_expense_date'] === '' || $expenseDateText < (string) $groups[$groupKey]['first_expense_date']) {
                $groups[$groupKey]['first_expense_date'] = $expenseDateText;
            }
            if ((string) $groups[$groupKey]['last_expense_date'] === '' || $expenseDateText > (string) $groups[$groupKey]['last_expense_date']) {
                $groups[$groupKey]['last_expense_date'] = $expenseDateText;
            }
        }
    }
    $stmt->close();

    $rows = array_values($groups);
    usort($rows, static function (array $a, array $b): int {
        return strcmp((string) ($a['account_name'] ?? ''), (string) ($b['account_name'] ?? ''))
            ?: ((float) ($b['applied_amount'] ?? 0) <=> (float) ($a['applied_amount'] ?? 0))
            ?: strcmp((string) ($a['expense_type'] ?? ''), (string) ($b['expense_type'] ?? ''));
    });

    return $rows;
}

function profitEstimateSummary(array $rows): array
{
    $summary = [
        'sales_amount' => 0.0,
        'food_cost_amount' => 0.0,
        'labor_cost_amount' => 0.0,
        'expense_amount' => 0.0,
        'food_cost_base_sales' => 0.0,
        'operating_cost_amount' => 0.0,
        'profit_amount' => 0.0,
        'sales_row_count' => 0,
        'costed_product_count' => 0,
        'labor_minutes' => 0,
        'labor_record_count' => 0,
        'expense_count' => 0,
        'restaurant_count' => count($rows),
    ];

    foreach ($rows as $row) {
        foreach (['sales_amount', 'food_cost_amount', 'labor_cost_amount', 'expense_amount', 'operating_cost_amount', 'profit_amount'] as $key) {
            $summary[$key] += (float) ($row[$key] ?? 0);
        }
        foreach (['sales_row_count', 'labor_minutes', 'labor_record_count', 'expense_count'] as $key) {
            $summary[$key] += (int) ($row[$key] ?? 0);
        }
        $summary['food_cost_base_sales'] = (float) ($summary['food_cost_base_sales'] ?? 0) + (float) ($row['food_cost_base_sales'] ?? 0);
        $summary['costed_product_count'] = (int) ($summary['costed_product_count'] ?? 0) + (int) ($row['costed_product_count'] ?? 0);
    }

    $sales = (float) $summary['sales_amount'];
    $summary['food_cost_rate'] = $sales > 0 ? ((float) $summary['food_cost_amount'] / $sales * 100) : 0.0;
    $summary['food_cost_coverage_rate'] = $sales > 0 ? ((float) ($summary['food_cost_base_sales'] ?? 0) / $sales * 100) : 0.0;
    $summary['labor_cost_rate'] = $sales > 0 ? ((float) $summary['labor_cost_amount'] / $sales * 100) : 0.0;
    $summary['expense_rate'] = $sales > 0 ? ((float) $summary['expense_amount'] / $sales * 100) : 0.0;
    $summary['profit_rate'] = $sales > 0 ? ((float) $summary['profit_amount'] / $sales * 100) : 0.0;

    return $summary;
}
