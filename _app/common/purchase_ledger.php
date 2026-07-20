<?php
declare(strict_types=1);

function ensurePurchaseLedgerTables(mysqli $db): void
{
    $setupVersion = 2026070803;
    if (appSetupIsComplete($db, 'purchase_ledger_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_purchase_categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            category_name VARCHAR(120) NOT NULL DEFAULT '',
            memo VARCHAR(500) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_purchase_category (restaurant_name, category_name),
            INDEX idx_purchase_category_active (is_active),
            INDEX idx_purchase_category_sort (restaurant_name, sort_order, category_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_purchase_vendors (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            category_name VARCHAR(120) NOT NULL DEFAULT '',
            vendor_name VARCHAR(160) NOT NULL,
            business_no VARCHAR(40) NULL,
            contact_name VARCHAR(80) NULL,
            phone VARCHAR(40) NULL,
            address VARCHAR(255) NULL,
            payment_terms VARCHAR(120) NULL,
            memo VARCHAR(500) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_purchase_vendor (restaurant_name, category_name, vendor_name),
            INDEX idx_purchase_vendor_name (vendor_name),
            INDEX idx_purchase_vendor_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_purchase_ledger_entries (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            purchase_date DATE NOT NULL,
            vendor_id INT UNSIGNED NOT NULL,
            category_name VARCHAR(120) NOT NULL DEFAULT '',
            vendor_name VARCHAR(160) NOT NULL,
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            memo VARCHAR(500) NULL,
            source_type VARCHAR(40) NOT NULL DEFAULT 'manual',
            source_filename VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_purchase_entry_day_vendor (restaurant_name, purchase_date, vendor_id),
            INDEX idx_purchase_entry_date (purchase_date),
            INDEX idx_purchase_entry_vendor (vendor_id),
            INDEX idx_purchase_entry_restaurant_date (restaurant_name, purchase_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    ensurePurchaseLedgerColumn($db, 'app_purchase_vendors', 'business_no', 'VARCHAR(40) NULL AFTER vendor_name');
    ensurePurchaseLedgerColumn($db, 'app_purchase_vendors', 'contact_name', 'VARCHAR(80) NULL AFTER business_no');
    ensurePurchaseLedgerColumn($db, 'app_purchase_vendors', 'phone', 'VARCHAR(40) NULL AFTER contact_name');
    ensurePurchaseLedgerColumn($db, 'app_purchase_vendors', 'address', 'VARCHAR(255) NULL AFTER phone');
    ensurePurchaseLedgerColumn($db, 'app_purchase_vendors', 'payment_terms', 'VARCHAR(120) NULL AFTER address');
    ensurePurchaseLedgerColumn($db, 'app_purchase_vendors', 'sort_order', 'INT NOT NULL DEFAULT 0 AFTER is_active');

    purchaseCategorySeedDefaults($db);
    purchaseCategorySeedFromExistingData($db);

    appSetupMarkComplete($db, 'purchase_ledger_schema', $setupVersion);
}

function ensurePurchaseLedgerColumn(mysqli $db, string $tableName, string $columnName, string $definition): void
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

function purchaseCategorySeedDefaults(mysqli $db): void
{
    $defaults = ['고기', '채소&식품', '주류&기타', '기타'];
    $sortOrder = 10;
    foreach ($defaults as $categoryName) {
        purchaseCategoryEnsure($db, '경주고기', $categoryName, $sortOrder);
        $sortOrder += 10;
    }
}

function purchaseCategorySeedFromExistingData(mysqli $db): void
{
    $result = $db->query(
        "SELECT DISTINCT restaurant_name, category_name
         FROM app_purchase_vendors
         WHERE restaurant_name <> '' AND category_name <> ''
         UNION
         SELECT DISTINCT restaurant_name, category_name
         FROM app_purchase_ledger_entries
         WHERE restaurant_name <> '' AND category_name <> ''"
    );
    if (!$result) {
        return;
    }

    while ($row = $result->fetch_assoc()) {
        purchaseCategoryEnsure(
            $db,
            (string) ($row['restaurant_name'] ?? '경주고기'),
            (string) ($row['category_name'] ?? '기타')
        );
    }
    $result->free();
}

function purchaseCategoryEnsure(mysqli $db, string $restaurantName, string $categoryName, int $sortOrder = 100): int
{
    $restaurantName = trim($restaurantName) !== '' ? trim($restaurantName) : '경주고기';
    $categoryName = trim($categoryName) !== '' ? trim($categoryName) : '기타';

    $stmt = $db->prepare(
        'INSERT INTO app_purchase_categories (restaurant_name, category_name, sort_order, is_active)
         VALUES (?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE is_active = 1, updated_at = CURRENT_TIMESTAMP'
    );
    if (!$stmt) {
        throw new RuntimeException('매입 분류 저장 준비 중 오류가 발생했습니다.');
    }
    $stmt->bind_param('ssi', $restaurantName, $categoryName, $sortOrder);
    $stmt->execute();
    $stmt->close();

    $select = $db->prepare(
        'SELECT id FROM app_purchase_categories
         WHERE restaurant_name = ? AND category_name = ?
         LIMIT 1'
    );
    if (!$select) {
        throw new RuntimeException('매입 분류 조회 준비 중 오류가 발생했습니다.');
    }
    $select->bind_param('ss', $restaurantName, $categoryName);
    $select->execute();
    $row = $select->get_result()->fetch_assoc() ?: [];
    $select->close();

    return (int) ($row['id'] ?? 0);
}

function purchaseCategorySave(
    mysqli $db,
    int $id,
    string $restaurantName,
    string $categoryName,
    ?string $memo,
    int $sortOrder,
    int $isActive
): int {
    ensurePurchaseLedgerTables($db);

    $restaurantName = trim($restaurantName) !== '' ? trim($restaurantName) : '경주고기';
    $categoryName = trim($categoryName);
    if ($categoryName === '') {
        throw new RuntimeException('분류명을 입력하세요.');
    }

    $db->begin_transaction();
    try {
        if ($id > 0) {
            $stmt = $db->prepare('SELECT restaurant_name, category_name FROM app_purchase_categories WHERE id = ? LIMIT 1');
            if (!$stmt) {
                throw new RuntimeException('분류 조회 준비 중 오류가 발생했습니다.');
            }
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $current = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$current) {
                throw new RuntimeException('수정할 분류를 찾지 못했습니다.');
            }

            $oldRestaurantName = (string) ($current['restaurant_name'] ?? '');
            $oldCategoryName = (string) ($current['category_name'] ?? '');

            $update = $db->prepare(
                'UPDATE app_purchase_categories
                 SET restaurant_name = ?, category_name = ?, memo = ?, sort_order = ?, is_active = ?
                 WHERE id = ?'
            );
            if (!$update) {
                throw new RuntimeException('분류 저장 준비 중 오류가 발생했습니다.');
            }
            $update->bind_param('sssiii', $restaurantName, $categoryName, $memo, $sortOrder, $isActive, $id);
            if (!$update->execute()) {
                $message = $update->error ?: '분류 저장 중 오류가 발생했습니다.';
                $update->close();
                throw new RuntimeException($message);
            }
            $update->close();

            $vendorUpdate = $db->prepare(
                'UPDATE app_purchase_vendors
                 SET restaurant_name = ?, category_name = ?
                 WHERE restaurant_name = ? AND category_name = ?'
            );
            if ($vendorUpdate) {
                $vendorUpdate->bind_param('ssss', $restaurantName, $categoryName, $oldRestaurantName, $oldCategoryName);
                if (!$vendorUpdate->execute()) {
                    $message = $vendorUpdate->error ?: '매입처 분류 반영 중 오류가 발생했습니다.';
                    $vendorUpdate->close();
                    throw new RuntimeException($message);
                }
                $vendorUpdate->close();
            }

            $entryUpdate = $db->prepare(
                'UPDATE app_purchase_ledger_entries
                 SET restaurant_name = ?, category_name = ?
                 WHERE restaurant_name = ? AND category_name = ?'
            );
            if ($entryUpdate) {
                $entryUpdate->bind_param('ssss', $restaurantName, $categoryName, $oldRestaurantName, $oldCategoryName);
                if (!$entryUpdate->execute()) {
                    $message = $entryUpdate->error ?: '매입 기록 분류 반영 중 오류가 발생했습니다.';
                    $entryUpdate->close();
                    throw new RuntimeException($message);
                }
                $entryUpdate->close();
            }

            $db->commit();
            return $id;
        }

        $insert = $db->prepare(
            'INSERT INTO app_purchase_categories
                (restaurant_name, category_name, memo, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?)'
        );
        if (!$insert) {
            throw new RuntimeException('분류 등록 준비 중 오류가 발생했습니다.');
        }
        $insert->bind_param('sssii', $restaurantName, $categoryName, $memo, $sortOrder, $isActive);
        if (!$insert->execute()) {
            $message = $insert->error ?: '분류 등록 중 오류가 발생했습니다.';
            $insert->close();
            throw new RuntimeException($message);
        }
        $newId = (int) $db->insert_id;
        $insert->close();

        $db->commit();
        return $newId;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function purchaseCategoryDeleteOrDeactivate(mysqli $db, int $id): bool
{
    ensurePurchaseLedgerTables($db);

    $stmt = $db->prepare('SELECT restaurant_name, category_name FROM app_purchase_categories WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $category = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$category) {
        return false;
    }

    $restaurantName = (string) ($category['restaurant_name'] ?? '');
    $categoryName = (string) ($category['category_name'] ?? '');
    $usageCount = 0;

    $vendorStmt = $db->prepare('SELECT COUNT(*) AS cnt FROM app_purchase_vendors WHERE restaurant_name = ? AND category_name = ?');
    if ($vendorStmt) {
        $vendorStmt->bind_param('ss', $restaurantName, $categoryName);
        $vendorStmt->execute();
        $usageCount += (int) (($vendorStmt->get_result()->fetch_assoc()['cnt'] ?? 0));
        $vendorStmt->close();
    }

    $entryStmt = $db->prepare('SELECT COUNT(*) AS cnt FROM app_purchase_ledger_entries WHERE restaurant_name = ? AND category_name = ?');
    if ($entryStmt) {
        $entryStmt->bind_param('ss', $restaurantName, $categoryName);
        $entryStmt->execute();
        $usageCount += (int) (($entryStmt->get_result()->fetch_assoc()['cnt'] ?? 0));
        $entryStmt->close();
    }

    if ($usageCount > 0) {
        $update = $db->prepare('UPDATE app_purchase_categories SET is_active = 0 WHERE id = ?');
        if (!$update) {
            return false;
        }
        $update->bind_param('i', $id);
        $update->execute();
        $update->close();
        return true;
    }

    $delete = $db->prepare('DELETE FROM app_purchase_categories WHERE id = ?');
    if (!$delete) {
        return false;
    }
    $delete->bind_param('i', $id);
    $delete->execute();
    $delete->close();

    return true;
}

function purchaseLedgerNormalizeDate(string $value): string
{
    $value = trim($value);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return $value;
    }

    return date('Y-m-d');
}

function purchaseLedgerPeriodRange(string $period, string $date, ?string $startDate = null, ?string $endDate = null): array
{
    $period = in_array($period, ['day', 'week', 'month', 'custom'], true) ? $period : 'month';
    if ($period === 'custom' && $startDate && $endDate) {
        return [purchaseLedgerNormalizeDate($startDate), purchaseLedgerNormalizeDate($endDate), 'custom'];
    }

    $base = purchaseLedgerNormalizeDate($date);
    $timestamp = strtotime($base) ?: time();
    if ($period === 'day') {
        return [date('Y-m-d', $timestamp), date('Y-m-d', $timestamp), 'day'];
    }
    if ($period === 'week') {
        $start = strtotime('monday this week', $timestamp) ?: $timestamp;
        return [date('Y-m-d', $start), date('Y-m-d', strtotime('+6 days', $start) ?: $start), 'week'];
    }

    return [date('Y-m-01', $timestamp), date('Y-m-t', $timestamp), 'month'];
}

function purchaseLedgerPeriodLinks(string $basePage, string $selectedDate, string $restaurantName): array
{
    $queryBase = ['page' => $basePage, 'purchase_date' => $selectedDate, 'purchase_restaurant' => $restaurantName];
    return [
        'day' => '/?' . http_build_query($queryBase + ['purchase_period' => 'day']),
        'week' => '/?' . http_build_query($queryBase + ['purchase_period' => 'week']),
        'month' => '/?' . http_build_query($queryBase + ['purchase_period' => 'month']),
    ];
}

function purchaseLedgerAmount(mixed $value): ?float
{
    if ($value === null) {
        return null;
    }
    $text = trim((string) $value);
    if ($text === '') {
        return null;
    }
    $text = str_replace([',', '원'], '', $text);
    $text = preg_replace('/[^0-9.\-]/', '', $text) ?? '';
    if ($text === '' || !is_numeric($text)) {
        return null;
    }

    return round((float) $text, 2);
}

function purchaseLedgerDateFromCell(mixed $value): ?string
{
    $text = trim((string) $value);
    if ($text === '') {
        return null;
    }
    if (preg_match('/^(20\d{2})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $text, $m)) {
        return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
    }
    if (is_numeric($text)) {
        $serial = (float) $text;
        if ($serial > 20000 && $serial < 80000) {
            $seconds = (int) round(($serial - 25569) * 86400);
            return gmdate('Y-m-d', $seconds);
        }
    }

    return null;
}

function purchaseLedgerParseExcel(string $path, string $restaurantName = ''): array
{
    $worksheets = productReadXlsxWorksheets($path);
    $records = [];
    $vendors = [];

    foreach ($worksheets as $worksheet) {
        $sheetName = (string) ($worksheet['sheet_name'] ?? '');
        if (!preg_match('/\d{2}\.\d{1,2}월/u', $sheetName)) {
            continue;
        }

        $rows = is_array($worksheet['rows'] ?? null) ? $worksheet['rows'] : [];
        if (!$rows) {
            continue;
        }
        ksort($rows);

        $headerCategories = $rows[1] ?? [];
        $headerVendors = $rows[2] ?? [];
        $sheetRestaurant = trim((string) ($headerCategories[1] ?? ''));
        $resolvedRestaurant = $restaurantName !== '' ? $restaurantName : ($sheetRestaurant !== '' ? $sheetRestaurant : '경주고기');

        $currentCategory = '';
        for ($column = 2; $column <= 60; $column++) {
            $categoryCell = trim((string) ($headerCategories[$column] ?? ''));
            if ($categoryCell !== '') {
                $currentCategory = $categoryCell;
            }

            $vendorName = trim((string) ($headerVendors[$column] ?? ''));
            if ($vendorName === '' || in_array($vendorName, ['합계', '매출'], true)) {
                continue;
            }
            if ($currentCategory === '' || in_array($currentCategory, ['합계', '매출'], true)) {
                continue;
            }

            $vendors[$column] = [
                'category_name' => $currentCategory,
                'vendor_name' => $vendorName,
            ];
        }

        foreach ($rows as $rowNumber => $row) {
            if ((int) $rowNumber < 3) {
                continue;
            }

            $purchaseDate = purchaseLedgerDateFromCell($row[1] ?? '');
            if ($purchaseDate === null) {
                continue;
            }

            foreach ($vendors as $column => $vendor) {
                $amount = purchaseLedgerAmount($row[$column] ?? null);
                if ($amount === null || $amount == 0.0) {
                    continue;
                }

                $records[] = [
                    'restaurant_name' => $resolvedRestaurant,
                    'purchase_date' => $purchaseDate,
                    'category_name' => (string) $vendor['category_name'],
                    'vendor_name' => (string) $vendor['vendor_name'],
                    'amount' => $amount,
                    'source_sheet' => $sheetName,
                    'row_number' => (int) $rowNumber,
                    'column_number' => (int) $column,
                ];
            }
        }
    }

    return ['records' => $records];
}

function purchaseLedgerFindOrCreateVendor(
    mysqli $db,
    string $restaurantName,
    string $categoryName,
    string $vendorName
): int {
    ensurePurchaseLedgerTables($db);

    purchaseCategoryEnsure($db, $restaurantName, $categoryName);

    $stmt = $db->prepare(
        'INSERT INTO app_purchase_vendors (restaurant_name, category_name, vendor_name)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE is_active = 1, updated_at = CURRENT_TIMESTAMP'
    );
    if (!$stmt) {
        throw new RuntimeException('매입처 저장 준비 중 오류가 발생했습니다.');
    }
    $stmt->bind_param('sss', $restaurantName, $categoryName, $vendorName);
    $stmt->execute();
    $stmt->close();

    $select = $db->prepare(
        'SELECT id FROM app_purchase_vendors
         WHERE restaurant_name = ? AND category_name = ? AND vendor_name = ?
         LIMIT 1'
    );
    if (!$select) {
        throw new RuntimeException('매입처 조회 준비 중 오류가 발생했습니다.');
    }
    $select->bind_param('sss', $restaurantName, $categoryName, $vendorName);
    $select->execute();
    $row = $select->get_result()->fetch_assoc();
    $select->close();

    return (int) ($row['id'] ?? 0);
}

function purchaseLedgerFindActiveVendorByName(mysqli $db, string $restaurantName, string $vendorName): ?array
{
    ensurePurchaseLedgerTables($db);

    $stmt = $db->prepare(
        'SELECT id, restaurant_name, category_name, vendor_name
         FROM app_purchase_vendors
         WHERE restaurant_name = ?
           AND vendor_name = ?
           AND is_active = 1
         ORDER BY sort_order, id
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('ss', $restaurantName, $vendorName);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    return $row;
}

function purchaseVendorSave(
    mysqli $db,
    int $id,
    string $restaurantName,
    string $categoryName,
    string $vendorName,
    ?string $businessNo,
    ?string $contactName,
    ?string $phone,
    ?string $address,
    ?string $paymentTerms,
    ?string $memo,
    int $sortOrder,
    int $isActive
): int {
    ensurePurchaseLedgerTables($db);

    $restaurantName = trim($restaurantName) !== '' ? trim($restaurantName) : '경주고기';
    $categoryName = trim($categoryName) !== '' ? trim($categoryName) : '기타';
    $vendorName = trim($vendorName);
    if ($vendorName === '') {
        throw new RuntimeException('거래처명을 입력하세요.');
    }
    purchaseCategoryEnsure($db, $restaurantName, $categoryName);

    if ($id > 0) {
        $stmt = $db->prepare(
            'UPDATE app_purchase_vendors
             SET restaurant_name = ?, category_name = ?, vendor_name = ?, business_no = ?, contact_name = ?,
                 phone = ?, address = ?, payment_terms = ?, memo = ?, sort_order = ?, is_active = ?
             WHERE id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('거래처 저장 준비 중 오류가 발생했습니다.');
        }
        $stmt->bind_param(
            'sssssssssiii',
            $restaurantName,
            $categoryName,
            $vendorName,
            $businessNo,
            $contactName,
            $phone,
            $address,
            $paymentTerms,
            $memo,
            $sortOrder,
            $isActive,
            $id
        );
        $stmt->execute();
        $stmt->close();

        $entryUpdate = $db->prepare(
            'UPDATE app_purchase_ledger_entries
             SET restaurant_name = ?, category_name = ?, vendor_name = ?
             WHERE vendor_id = ?'
        );
        if ($entryUpdate) {
            $entryUpdate->bind_param('sssi', $restaurantName, $categoryName, $vendorName, $id);
            $entryUpdate->execute();
            $entryUpdate->close();
        }

        return $id;
    }

    $stmt = $db->prepare(
        'INSERT INTO app_purchase_vendors
            (restaurant_name, category_name, vendor_name, business_no, contact_name, phone, address,
             payment_terms, memo, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            business_no = VALUES(business_no),
            contact_name = VALUES(contact_name),
            phone = VALUES(phone),
            address = VALUES(address),
            payment_terms = VALUES(payment_terms),
            memo = VALUES(memo),
            sort_order = VALUES(sort_order),
            is_active = VALUES(is_active)'
    );
    if (!$stmt) {
        throw new RuntimeException('거래처 저장 준비 중 오류가 발생했습니다.');
    }
    $stmt->bind_param(
        'sssssssssii',
        $restaurantName,
        $categoryName,
        $vendorName,
        $businessNo,
        $contactName,
        $phone,
        $address,
        $paymentTerms,
        $memo,
        $sortOrder,
        $isActive
    );
    $stmt->execute();
    $savedId = (int) $db->insert_id;
    $stmt->close();

    if ($savedId < 1) {
        $savedId = purchaseLedgerFindOrCreateVendor($db, $restaurantName, $categoryName, $vendorName);
    }

    return $savedId;
}

function purchaseVendorDeleteOrDeactivate(mysqli $db, int $id): bool
{
    ensurePurchaseLedgerTables($db);
    if ($id < 1) {
        return false;
    }

    $count = 0;
    $stmt = $db->prepare('SELECT COUNT(*) AS cnt FROM app_purchase_ledger_entries WHERE vendor_id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $count = (int) ($row['cnt'] ?? 0);
        $stmt->close();
    }

    if ($count > 0) {
        $update = $db->prepare('UPDATE app_purchase_vendors SET is_active = 0 WHERE id = ?');
        if ($update) {
            $update->bind_param('i', $id);
            $update->execute();
            $update->close();
        }
        return true;
    }

    $delete = $db->prepare('DELETE FROM app_purchase_vendors WHERE id = ?');
    if ($delete) {
        $delete->bind_param('i', $id);
        $delete->execute();
        $delete->close();
    }

    return true;
}

function purchaseLedgerSaveEntry(
    mysqli $db,
    int $id,
    string $restaurantName,
    string $purchaseDate,
    string $categoryName,
    string $vendorName,
    float $amount,
    ?string $memo,
    string $sourceType,
    ?string $sourceFilename,
    ?int $createdBy
): int {
    ensurePurchaseLedgerTables($db);
    $restaurantName = trim($restaurantName) !== '' ? trim($restaurantName) : '경주고기';
    $vendorName = trim($vendorName);
    if ($vendorName === '') {
        throw new RuntimeException('매입처명을 입력하세요.');
    }

    $categoryName = trim($categoryName);
    $linkedVendor = $categoryName === '' ? purchaseLedgerFindActiveVendorByName($db, $restaurantName, $vendorName) : null;
    if ($linkedVendor) {
        $vendorId = (int) $linkedVendor['id'];
        $categoryName = (string) $linkedVendor['category_name'];
    } else {
        $categoryName = $categoryName !== '' ? $categoryName : '기타';
        $vendorId = purchaseLedgerFindOrCreateVendor($db, $restaurantName, $categoryName, $vendorName);
    }
    if ($vendorId < 1) {
        throw new RuntimeException('매입처를 저장하지 못했습니다.');
    }

    if ($id > 0) {
        $stmt = $db->prepare(
            'UPDATE app_purchase_ledger_entries
             SET restaurant_name = ?, purchase_date = ?, vendor_id = ?, category_name = ?, vendor_name = ?,
                 amount = ?, memo = ?, source_type = ?, source_filename = ?
             WHERE id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('매입 저장 준비 중 오류가 발생했습니다.');
        }
        $stmt->bind_param(
            'ssissdsssi',
            $restaurantName,
            $purchaseDate,
            $vendorId,
            $categoryName,
            $vendorName,
            $amount,
            $memo,
            $sourceType,
            $sourceFilename,
            $id
        );
        $stmt->execute();
        $stmt->close();
        return $id;
    }

    $stmt = $db->prepare(
        'INSERT INTO app_purchase_ledger_entries
            (restaurant_name, purchase_date, vendor_id, category_name, vendor_name, amount, memo, source_type, source_filename, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            category_name = VALUES(category_name),
            vendor_name = VALUES(vendor_name),
            amount = VALUES(amount),
            memo = VALUES(memo),
            source_type = VALUES(source_type),
            source_filename = VALUES(source_filename)'
    );
    if (!$stmt) {
        throw new RuntimeException('매입 저장 준비 중 오류가 발생했습니다.');
    }
    $stmt->bind_param(
        'ssissdsssi',
        $restaurantName,
        $purchaseDate,
        $vendorId,
        $categoryName,
        $vendorName,
        $amount,
        $memo,
        $sourceType,
        $sourceFilename,
        $createdBy
    );
    $stmt->execute();
    $savedId = (int) $db->insert_id;
    $stmt->close();

    if ($savedId < 1) {
        $select = $db->prepare(
            'SELECT id FROM app_purchase_ledger_entries
             WHERE restaurant_name = ? AND purchase_date = ? AND vendor_id = ?
             LIMIT 1'
        );
        if ($select) {
            $select->bind_param('ssi', $restaurantName, $purchaseDate, $vendorId);
            $select->execute();
            $row = $select->get_result()->fetch_assoc();
            $savedId = (int) ($row['id'] ?? 0);
            $select->close();
        }
    }

    return $savedId;
}

function purchaseLedgerImportExcel(
    mysqli $db,
    string $path,
    string $originalFilename,
    string $restaurantName,
    ?int $createdBy
): array {
    ensurePurchaseLedgerTables($db);
    $parsed = purchaseLedgerParseExcel($path, $restaurantName);
    $records = is_array($parsed['records'] ?? null) ? $parsed['records'] : [];
    if (!$records) {
        return ['ok' => false, 'message' => '매입장 엑셀에서 반영할 매입 내역을 찾지 못했습니다.'];
    }

    $imported = 0;
    $db->begin_transaction();
    try {
        foreach ($records as $record) {
            purchaseLedgerSaveEntry(
                $db,
                0,
                (string) $record['restaurant_name'],
                (string) $record['purchase_date'],
                (string) $record['category_name'],
                (string) $record['vendor_name'],
                (float) $record['amount'],
                null,
                'excel',
                $originalFilename,
                $createdBy
            );
            $imported++;
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => '매입장 반영 중 오류가 발생했습니다: ' . $e->getMessage()];
    }

    return ['ok' => true, 'message' => '매입장 ' . number_format($imported) . '건을 반영했습니다.', 'imported_count' => $imported];
}
