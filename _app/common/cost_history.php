<?php
declare(strict_types=1);

function initialCostEffectiveDate(): string
{
    return '2026-06-01';
}

function ensureCostHistoryTables(mysqli $db): void
{
    $setupVersion = 2026070701;
    if (appSetupIsComplete($db, 'cost_history_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_product_cost_history (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            product_id INT UNSIGNED NOT NULL,
            product_code VARCHAR(40) NOT NULL,
            product_name VARCHAR(180) NOT NULL,
            major_category VARCHAR(120) NOT NULL DEFAULT '',
            middle_category VARCHAR(120) NOT NULL DEFAULT '',
            sale_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            purchase_unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            cost_rate DECIMAL(6,2) NOT NULL DEFAULT 0,
            effective_date DATE NOT NULL,
            memo VARCHAR(500) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_product_cost_effective (product_id, effective_date),
            INDEX idx_product_cost_code_date (product_code, effective_date),
            INDEX idx_product_cost_store_date (major_category, middle_category, effective_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_employee_pay_history (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            employee_id INT UNSIGNED NOT NULL,
            employee_code VARCHAR(40) NOT NULL,
            employee_name VARCHAR(80) NOT NULL,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            salary_type VARCHAR(40) NOT NULL DEFAULT 'hourly',
            hourly_wage DECIMAL(12,2) NOT NULL DEFAULT 0,
            weekly_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            daily_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            monthly_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            allowance_name VARCHAR(120) NULL,
            allowance_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            effective_date DATE NOT NULL,
            memo VARCHAR(500) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_employee_pay_effective (employee_id, effective_date),
            INDEX idx_employee_pay_code_date (employee_code, effective_date),
            INDEX idx_employee_pay_store_date (restaurant_name, effective_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    ensureCostHistoryColumn($db, 'app_employee_pay_history', 'weekly_salary', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER hourly_wage');
    ensureCostHistoryColumn($db, 'app_employee_pay_history', 'daily_salary', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER weekly_salary');
    ensureCostHistoryColumn($db, 'app_employee_pay_history', 'allowance_name', 'VARCHAR(120) NULL AFTER monthly_salary');
    ensureCostHistoryColumn($db, 'app_employee_pay_history', 'allowance_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER allowance_name');

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_cost_change_history (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            cost_domain VARCHAR(40) NOT NULL,
            entity_type VARCHAR(40) NOT NULL,
            entity_id INT UNSIGNED NOT NULL DEFAULT 0,
            entity_code VARCHAR(80) NOT NULL DEFAULT '',
            entity_name VARCHAR(180) NOT NULL DEFAULT '',
            cost_field VARCHAR(80) NOT NULL,
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            rate_value DECIMAL(8,4) NOT NULL DEFAULT 0,
            effective_date DATE NOT NULL,
            memo VARCHAR(500) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cost_change_domain_date (cost_domain, effective_date),
            INDEX idx_cost_change_entity_date (entity_type, entity_id, effective_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    appEnsureIndex($db, 'app_product_cost_history', 'idx_product_cost_recent', '(effective_date, id)');
    appEnsureIndex($db, 'app_product_cost_history', 'idx_product_cost_latest', '(product_id, effective_date, id)');
    appEnsureIndex($db, 'app_employee_pay_history', 'idx_employee_pay_recent', '(effective_date, id)');
    appEnsureIndex($db, 'app_employee_pay_history', 'idx_employee_pay_latest', '(employee_id, effective_date, id)');
    appSetupMarkComplete($db, 'cost_history_schema', $setupVersion);
}

function ensureCostHistoryColumn(mysqli $db, string $tableName, string $columnName, string $definition): void
{
    $escapedTable = $db->real_escape_string($tableName);
    $escapedColumn = $db->real_escape_string($columnName);
    $result = $db->query("SHOW COLUMNS FROM {$escapedTable} LIKE '{$escapedColumn}'");
    if ($result && $result->num_rows > 0) {
        $result->free();
        return;
    }
    if ($result) {
        $result->free();
    }

    $db->query("ALTER TABLE {$tableName} ADD COLUMN {$columnName} {$definition}");
}

function seedCurrentCostHistoryBaselines(mysqli $db): void
{
    $setupVersion = 2026070601;
    if (appSetupIsComplete($db, 'cost_history_baselines', $setupVersion)) {
        return;
    }

    ensureCostHistoryTables($db);
    $initialEffectiveDate = initialCostEffectiveDate();

    $productExists = $db->query("SHOW TABLES LIKE 'app_products'");
    if ($productExists && $productExists->num_rows > 0) {
        $effectiveDateSql = "'" . $db->real_escape_string($initialEffectiveDate) . "'";
        $db->query(
            "INSERT IGNORE INTO app_product_cost_history
                (product_id, product_code, product_name, major_category, middle_category, sale_price,
                 purchase_unit_price, cost_rate, effective_date, memo)
             SELECT
                id, product_code, product_name, major_category, middle_category, sale_price,
                purchase_unit_price, cost_rate, {$effectiveDateSql},
                '현재 상품 기준값 자동등록'
             FROM app_products
             WHERE sale_price > 0
                OR purchase_unit_price > 0
                OR cost_rate > 0"
        );
    }
    if ($productExists) {
        $productExists->free();
    }

    $employeeExists = $db->query("SHOW TABLES LIKE 'app_employees'");
    if ($employeeExists && $employeeExists->num_rows > 0) {
        $effectiveDateSql = "'" . $db->real_escape_string($initialEffectiveDate) . "'";
        $db->query(
            "INSERT IGNORE INTO app_employee_pay_history
                (employee_id, employee_code, employee_name, restaurant_name, salary_type,
                 hourly_wage, weekly_salary, daily_salary, monthly_salary, allowance_name, allowance_amount, effective_date, memo)
             SELECT
                id, employee_code, name, restaurant_name, salary_type,
                hourly_wage, weekly_salary, daily_salary, monthly_salary, allowance_name, allowance_amount, {$effectiveDateSql},
                '현재 직원 급여 기준값 자동등록'
             FROM app_employees
             WHERE hourly_wage > 0
                OR weekly_salary > 0
                OR daily_salary > 0
                OR monthly_salary > 0"
        );
    }
    if ($employeeExists) {
        $employeeExists->free();
    }

    appSetupMarkComplete($db, 'cost_history_baselines', $setupVersion);
}

function normalizeCurrentCostHistoryEffectiveDates(mysqli $db): void
{
    $setupVersion = 2026070601;
    if (appSetupIsComplete($db, 'cost_history_effective_dates', $setupVersion)) {
        return;
    }

    ensureCostHistoryTables($db);

    $initialEffectiveDate = $db->real_escape_string(initialCostEffectiveDate());
    $productBaselineMemo = $db->real_escape_string('현재 상품 기준값 자동등록');
    $employeeBaselineMemo = $db->real_escape_string('현재 직원 급여 기준값 자동등록');

    $db->query(
        "DELETE h
         FROM app_product_cost_history h
         JOIN app_product_cost_history keep
           ON keep.product_id = h.product_id
          AND keep.effective_date = '{$initialEffectiveDate}'
         WHERE h.effective_date <> '{$initialEffectiveDate}'
           AND h.memo = '{$productBaselineMemo}'"
    );
    $db->query(
        "UPDATE app_product_cost_history
         SET effective_date = '{$initialEffectiveDate}'
         WHERE effective_date <> '{$initialEffectiveDate}'
           AND memo = '{$productBaselineMemo}'"
    );

    $db->query(
        "DELETE h
         FROM app_employee_pay_history h
         JOIN app_employee_pay_history keep
           ON keep.employee_id = h.employee_id
          AND keep.effective_date = '{$initialEffectiveDate}'
         WHERE h.effective_date <> '{$initialEffectiveDate}'
           AND h.memo = '{$employeeBaselineMemo}'"
    );
    $db->query(
        "UPDATE app_employee_pay_history
         SET effective_date = '{$initialEffectiveDate}'
         WHERE effective_date <> '{$initialEffectiveDate}'
           AND memo = '{$employeeBaselineMemo}'"
    );

    appSetupMarkComplete($db, 'cost_history_effective_dates', $setupVersion);
}

function normalizeEffectiveDate(string $value): string
{
    $value = trim($value);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return $value;
    }

    return date('Y-m-d');
}

function saveProductCostHistory(
    mysqli $db,
    int $productId,
    string $productCode,
    string $productName,
    string $majorCategory,
    string $middleCategory,
    float $salePrice,
    float $purchaseUnitPrice,
    float $costRate,
    string $effectiveDate,
    ?string $memo,
    ?int $createdBy
): void {
    ensureCostHistoryTables($db);

    $stmt = $db->prepare(
        'INSERT INTO app_product_cost_history
            (product_id, product_code, product_name, major_category, middle_category, sale_price,
             purchase_unit_price, cost_rate, effective_date, memo, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            product_code = VALUES(product_code),
            product_name = VALUES(product_name),
            major_category = VALUES(major_category),
            middle_category = VALUES(middle_category),
            sale_price = VALUES(sale_price),
            purchase_unit_price = VALUES(purchase_unit_price),
            cost_rate = VALUES(cost_rate),
            memo = VALUES(memo),
            created_by = VALUES(created_by)'
    );
    if (!$stmt) {
        return;
    }

    $stmt->bind_param(
        'issssdddssi',
        $productId,
        $productCode,
        $productName,
        $majorCategory,
        $middleCategory,
        $salePrice,
        $purchaseUnitPrice,
        $costRate,
        $effectiveDate,
        $memo,
        $createdBy
    );
    $stmt->execute();
    $stmt->close();

    recordCostChange($db, 'product', 'product', $productId, $productCode, $productName, 'purchase_unit_price', $purchaseUnitPrice, 0.0, $effectiveDate, $memo, $createdBy);
    recordCostChange($db, 'product', 'product', $productId, $productCode, $productName, 'cost_rate', 0.0, $costRate, $effectiveDate, $memo, $createdBy);
}

function saveEmployeePayHistory(
    mysqli $db,
    int $employeeId,
    string $employeeCode,
    string $employeeName,
    string $restaurantName,
    string $salaryType,
    float $hourlyWage,
    float $weeklySalary,
    float $dailySalary,
    float $monthlySalary,
    string $effectiveDate,
    ?string $memo,
    ?int $createdBy,
    ?string $allowanceName = null,
    float $allowanceAmount = 0.0
): void {
    ensureCostHistoryTables($db);

    $stmt = $db->prepare(
        'INSERT INTO app_employee_pay_history
            (employee_id, employee_code, employee_name, restaurant_name, salary_type, hourly_wage,
             weekly_salary, daily_salary, monthly_salary, allowance_name, allowance_amount, effective_date, memo, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            employee_code = VALUES(employee_code),
            employee_name = VALUES(employee_name),
            restaurant_name = VALUES(restaurant_name),
            salary_type = VALUES(salary_type),
            hourly_wage = VALUES(hourly_wage),
            weekly_salary = VALUES(weekly_salary),
            daily_salary = VALUES(daily_salary),
            monthly_salary = VALUES(monthly_salary),
            allowance_name = VALUES(allowance_name),
            allowance_amount = VALUES(allowance_amount),
            memo = VALUES(memo),
            created_by = VALUES(created_by)'
    );
    if (!$stmt) {
        return;
    }

    $stmt->bind_param(
        'issssddddsdssi',
        $employeeId,
        $employeeCode,
        $employeeName,
        $restaurantName,
        $salaryType,
        $hourlyWage,
        $weeklySalary,
        $dailySalary,
        $monthlySalary,
        $allowanceName,
        $allowanceAmount,
        $effectiveDate,
        $memo,
        $createdBy
    );
    $stmt->execute();
    $stmt->close();

    recordCostChange($db, 'hr', 'employee', $employeeId, $employeeCode, $employeeName, 'hourly_wage', $hourlyWage, 0.0, $effectiveDate, $memo, $createdBy);
    recordCostChange($db, 'hr', 'employee', $employeeId, $employeeCode, $employeeName, 'weekly_salary', $weeklySalary, 0.0, $effectiveDate, $memo, $createdBy);
    recordCostChange($db, 'hr', 'employee', $employeeId, $employeeCode, $employeeName, 'daily_salary', $dailySalary, 0.0, $effectiveDate, $memo, $createdBy);
    recordCostChange($db, 'hr', 'employee', $employeeId, $employeeCode, $employeeName, 'monthly_salary', $monthlySalary, 0.0, $effectiveDate, $memo, $createdBy);
    recordCostChange($db, 'hr', 'employee', $employeeId, $employeeCode, $employeeName, 'allowance_amount', $allowanceAmount, 0.0, $effectiveDate, $memo, $createdBy);
}

function syncProductCurrentCostFromHistory(mysqli $db, int $productId): void
{
    $stmt = $db->prepare(
        'SELECT sale_price, purchase_unit_price, cost_rate
         FROM app_product_cost_history
         WHERE product_id = ?
         ORDER BY effective_date DESC, id DESC
         LIMIT 1'
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return;
    }

    $update = $db->prepare(
        'UPDATE app_products
         SET sale_price = ?, purchase_unit_price = ?, cost_rate = ?
         WHERE id = ?'
    );
    if (!$update) {
        return;
    }
    $salePrice = (float) $row['sale_price'];
    $purchaseUnitPrice = (float) $row['purchase_unit_price'];
    $costRate = (float) $row['cost_rate'];
    $update->bind_param('dddi', $salePrice, $purchaseUnitPrice, $costRate, $productId);
    $update->execute();
    $update->close();
}

function syncEmployeeCurrentPayFromHistory(mysqli $db, int $employeeId): void
{
    $stmt = $db->prepare(
        'SELECT salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary, allowance_name, allowance_amount
         FROM app_employee_pay_history
         WHERE employee_id = ?
         ORDER BY effective_date DESC, id DESC
         LIMIT 1'
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('i', $employeeId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return;
    }

    $update = $db->prepare(
        'UPDATE app_employees
         SET salary_type = ?, hourly_wage = ?, weekly_salary = ?, daily_salary = ?, monthly_salary = ?,
             allowance_name = ?, allowance_amount = ?
         WHERE id = ?'
    );
    if (!$update) {
        return;
    }
    $salaryType = (string) $row['salary_type'];
    $hourlyWage = (float) $row['hourly_wage'];
    $weeklySalary = (float) $row['weekly_salary'];
    $dailySalary = (float) $row['daily_salary'];
    $monthlySalary = (float) $row['monthly_salary'];
    $allowanceName = (string) ($row['allowance_name'] ?? '');
    $allowanceNameValue = $allowanceName !== '' ? $allowanceName : null;
    $allowanceAmount = (float) ($row['allowance_amount'] ?? 0);
    $update->bind_param('sddddsdi', $salaryType, $hourlyWage, $weeklySalary, $dailySalary, $monthlySalary, $allowanceNameValue, $allowanceAmount, $employeeId);
    $update->execute();
    $update->close();
}

function recordCostChange(
    mysqli $db,
    string $costDomain,
    string $entityType,
    int $entityId,
    string $entityCode,
    string $entityName,
    string $costField,
    float $amount,
    float $rateValue,
    string $effectiveDate,
    ?string $memo,
    ?int $createdBy
): void {
    $duplicate = $db->prepare(
        'SELECT id
         FROM app_cost_change_history
         WHERE cost_domain = ?
           AND entity_type = ?
           AND entity_id = ?
           AND entity_code = ?
           AND entity_name = ?
           AND cost_field = ?
           AND amount = ?
           AND rate_value = ?
           AND effective_date = ?
           AND memo <=> ?
         LIMIT 1'
    );
    if ($duplicate) {
        $duplicate->bind_param(
            'ssisssddss',
            $costDomain,
            $entityType,
            $entityId,
            $entityCode,
            $entityName,
            $costField,
            $amount,
            $rateValue,
            $effectiveDate,
            $memo
        );
        $duplicate->execute();
        $exists = $duplicate->get_result()->fetch_assoc();
        $duplicate->close();
        if ($exists) {
            return;
        }
    }

    $stmt = $db->prepare(
        'INSERT INTO app_cost_change_history
            (cost_domain, entity_type, entity_id, entity_code, entity_name, cost_field,
             amount, rate_value, effective_date, memo, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        return;
    }

    $stmt->bind_param(
        'ssisssddssi',
        $costDomain,
        $entityType,
        $entityId,
        $entityCode,
        $entityName,
        $costField,
        $amount,
        $rateValue,
        $effectiveDate,
        $memo,
        $createdBy
    );
    $stmt->execute();
    $stmt->close();
}
