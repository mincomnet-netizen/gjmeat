<?php
declare(strict_types=1);

function ensureSalesTables(mysqli $db): void
{
    $setupVersion = 2026070802;
    if (appSetupIsComplete($db, 'sales_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_sales_import_batches (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_name VARCHAR(120) NOT NULL,
            sales_date DATE NOT NULL,
            sheet_name VARCHAR(120) NOT NULL DEFAULT '',
            original_filename VARCHAR(255) NOT NULL,
            stored_filename VARCHAR(255) NOT NULL DEFAULT '',
            stored_path VARCHAR(500) NOT NULL DEFAULT '',
            file_size INT UNSIGNED NOT NULL DEFAULT 0,
            row_count INT UNSIGNED NOT NULL DEFAULT 0,
            total_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
            gross_sales DECIMAL(14,2) NOT NULL DEFAULT 0,
            net_sales DECIMAL(14,2) NOT NULL DEFAULT 0,
            supply_sales DECIMAL(14,2) NOT NULL DEFAULT 0,
            vat_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            imported_by INT UNSIGNED NULL,
            imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_sales_batch_day_store (restaurant_name, sales_date),
            INDEX idx_sales_batch_date_store (sales_date, restaurant_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_sales_product_rows (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            batch_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NULL,
            restaurant_name VARCHAR(120) NOT NULL,
            sales_date DATE NOT NULL,
            row_number INT UNSIGNED NOT NULL DEFAULT 0,
            major_category VARCHAR(120) NOT NULL DEFAULT '',
            middle_category VARCHAR(120) NOT NULL DEFAULT '',
            sub_category VARCHAR(120) NOT NULL DEFAULT '',
            product_code VARCHAR(60) NOT NULL DEFAULT '',
            product_name VARCHAR(180) NOT NULL DEFAULT '',
            barcode VARCHAR(100) NOT NULL DEFAULT '',
            sales_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
            sale_rate DECIMAL(8,4) NOT NULL DEFAULT 0,
            gross_sales DECIMAL(14,2) NOT NULL DEFAULT 0,
            net_sales DECIMAL(14,2) NOT NULL DEFAULT 0,
            supply_sales DECIMAL(14,2) NOT NULL DEFAULT 0,
            vat_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            net_sales_rate DECIMAL(8,4) NOT NULL DEFAULT 0,
            raw_payload LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sales_rows_day_store (sales_date, restaurant_name),
            INDEX idx_sales_rows_batch (batch_id),
            INDEX idx_sales_rows_product_id (product_id),
            INDEX idx_sales_rows_product (product_code, product_name),
            CONSTRAINT fk_sales_rows_batch FOREIGN KEY (batch_id) REFERENCES app_sales_import_batches(id) ON DELETE CASCADE,
            CONSTRAINT fk_sales_rows_product_id FOREIGN KEY (product_id) REFERENCES app_products(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    salesEnsureColumn($db, 'app_sales_product_rows', 'product_id', 'INT UNSIGNED NULL AFTER batch_id');
    appEnsureIndex($db, 'app_sales_product_rows', 'idx_sales_rows_product_id', '(product_id)');
    appEnsureIndex($db, 'app_sales_product_rows', 'idx_sales_rows_range_product', '(sales_date, restaurant_name, product_id, product_code)');
    appEnsureIndex($db, 'app_sales_product_rows', 'idx_sales_rows_batch_product', '(batch_id, product_id, product_code)');
    salesBackfillProductLinks($db);
    appSetupMarkComplete($db, 'sales_schema', $setupVersion);
}

function salesEnsureColumn(mysqli $db, string $tableName, string $columnName, string $definition): void
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $tableName) || !preg_match('/^[A-Za-z0-9_]+$/', $columnName)) {
        return;
    }

    $escapedTable = $db->real_escape_string($tableName);
    $escapedColumn = $db->real_escape_string($columnName);
    $result = $db->query("SHOW COLUMNS FROM `{$escapedTable}` LIKE '{$escapedColumn}'");
    if ($result && $result->num_rows > 0) {
        $result->free();
        return;
    }
    if ($result) {
        $result->free();
    }

    $db->query("ALTER TABLE `{$escapedTable}` ADD COLUMN {$columnName} {$definition}");
}

function salesBackfillProductLinks(mysqli $db): void
{
    $db->query(
        "UPDATE app_sales_product_rows sr
         INNER JOIN app_products p ON p.product_code = sr.product_code
         SET sr.product_id = p.id
         WHERE sr.product_id IS NULL"
    );
}

function salesNormalizeHeader(string $value): string
{
    return preg_replace('/[^가-힣A-Za-z0-9]/u', '', $value) ?: '';
}

function salesNumber(mixed $value): float
{
    if (is_int($value) || is_float($value)) {
        return (float) $value;
    }

    $text = trim((string) $value);
    if ($text === '') {
        return 0.0;
    }

    $text = str_replace([',', '원', ' '], '', $text);
    if (str_ends_with($text, '%')) {
        $text = substr($text, 0, -1);
        return is_numeric($text) ? ((float) $text / 100) : 0.0;
    }

    return is_numeric($text) ? (float) $text : 0.0;
}

function salesColumnIndexFromCellRef(string $cellRef): int
{
    if (!preg_match('/^([A-Z]+)/i', $cellRef, $matches)) {
        return 0;
    }

    $letters = strtoupper($matches[1]);
    $index = 0;
    $length = strlen($letters);
    for ($i = 0; $i < $length; $i++) {
        $index = ($index * 26) + (ord($letters[$i]) - 64);
    }

    return $index;
}

function salesXlsxZipUri(string $path, string $entryPath): string
{
    return 'zip://' . str_replace('\\', '/', $path) . '#' . ltrim($entryPath, '/');
}

function salesReadXlsxCellValue(XMLReader $reader, array $sharedStrings): string
{
    $cellType = (string) ($reader->getAttribute('t') ?? '');
    if ($reader->isEmptyElement) {
        return '';
    }

    $value = '';
    $cellDepth = $reader->depth;
    while ($reader->read()) {
        if ($reader->nodeType === XMLReader::ELEMENT && ($reader->localName === 'v' || $reader->localName === 't')) {
            $value = $reader->readString();
        }
        if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'c' && $reader->depth === $cellDepth) {
            break;
        }
    }

    if ($cellType === 's') {
        return (string) ($sharedStrings[(int) $value] ?? '');
    }

    return trim($value);
}

function salesParsePosRow(array $row, int $rowNumber, array &$state): ?array
{
    $no = trim((string) ($row[1] ?? ''));
    if ($no === '' || $no === '합계') {
        return null;
    }

    $productCode = trim((string) ($row[5] ?? ''));
    $productName = trim((string) ($row[6] ?? ''));
    if ($productCode === '' && $productName === '') {
        return null;
    }

    $major = trim((string) ($row[2] ?? ''));
    $middle = trim((string) ($row[3] ?? ''));
    $sub = trim((string) ($row[4] ?? ''));
    if ($major !== '') {
        $state['major'] = $major;
    }
    if ($middle !== '') {
        $state['middle'] = $middle;
    }
    if ($sub !== '') {
        $state['sub'] = $sub;
    }

    return [
        'row_number' => $rowNumber,
        'major_category' => (string) ($state['major'] ?? ''),
        'middle_category' => (string) ($state['middle'] ?? ''),
        'sub_category' => (string) ($state['sub'] ?? ''),
        'product_code' => $productCode,
        'product_name' => $productName,
        'barcode' => trim((string) ($row[7] ?? '')),
        'sales_quantity' => salesNumber($row[8] ?? 0),
        'sale_rate' => salesNumber($row[9] ?? 0),
        'gross_sales' => salesNumber($row[10] ?? 0),
        'net_sales' => salesNumber($row[11] ?? 0),
        'supply_sales' => salesNumber($row[12] ?? 0),
        'vat_amount' => salesNumber($row[13] ?? 0),
        'discount_amount' => salesNumber($row[14] ?? 0),
        'net_sales_rate' => salesNumber($row[15] ?? 0),
        'raw_payload' => null,
    ];
}

function salesParseMexicanaPosProductExcel(string $path, string $restaurantName, string $salesDate): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return ['ok' => false, 'message' => '엑셀 파일을 열 수 없습니다.'];
    }

    $sheetName = hrFirstWorksheetName($zip);
    $sheetPath = hrFirstWorksheetPath($zip);
    $sharedStrings = hrReadSharedStrings($zip);
    $zip->close();

    $records = [];
    $totals = [
        'total_quantity' => 0.0,
        'gross_sales' => 0.0,
        'net_sales' => 0.0,
        'supply_sales' => 0.0,
        'vat_amount' => 0.0,
        'discount_amount' => 0.0,
    ];
    $headerChecked = false;

    $reader = new XMLReader();
    if (!$reader->open(salesXlsxZipUri($path, $sheetPath), null, LIBXML_NONET | LIBXML_COMPACT)) {
        return ['ok' => false, 'message' => '엑셀 시트를 읽을 수 없습니다.'];
    }

    while ($reader->read()) {
        if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
            continue;
        }

        $rowNumber = (int) ($reader->getAttribute('r') ?: 0);
        if ($reader->isEmptyElement) {
            continue;
        }

        $row = [];
        $rowDepth = $reader->depth;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c') {
                $column = salesColumnIndexFromCellRef((string) ($reader->getAttribute('r') ?? ''));
                if ($column > 0 && $column <= 27) {
                    $row[$column] = salesReadXlsxCellValue($reader, $sharedStrings);
                }
            }
            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row' && $reader->depth === $rowDepth) {
                break;
            }
        }

        if ($rowNumber === 2) {
            $headerChecked = trim((string) ($row[1] ?? '')) === '메뉴코드'
                && trim((string) ($row[2] ?? '')) === '메뉴명'
                && trim((string) ($row[8] ?? '')) === '판매수량'
                && trim((string) ($row[10] ?? '')) === '실매출액'
                && trim((string) ($row[13] ?? '')) === '부가세';
            if (!$headerChecked) {
                $reader->close();
                return ['ok' => false, 'message' => '멕시카나 포스매출 헤더를 확인하세요.'];
            }
            continue;
        }

        if ($rowNumber < 4) {
            continue;
        }

        $productCode = trim((string) ($row[1] ?? ''));
        $productName = trim((string) ($row[2] ?? ''));
        if ($productCode === '' || $productName === '' || $productCode === '합계') {
            continue;
        }

        $quantity = salesNumber($row[8] ?? 0);
        $netSales = salesNumber($row[10] ?? 0);
        $supplySales = salesNumber($row[12] ?? 0);
        $vatAmount = salesNumber($row[13] ?? 0);
        if ($quantity == 0.0 && $netSales == 0.0) {
            continue;
        }

        if ($netSales < 0) {
            $totals['discount_amount'] += abs($netSales);
            $totals['net_sales'] += $netSales;
            $totals['supply_sales'] += $supplySales;
            $totals['vat_amount'] += $vatAmount;
            continue;
        }

        $record = [
            'row_number' => $rowNumber,
            'major_category' => trim((string) ($row[4] ?? '')),
            'middle_category' => trim((string) ($row[5] ?? '')),
            'sub_category' => trim((string) ($row[7] ?? '')),
            'product_code' => $productCode,
            'product_name' => $productName,
            'barcode' => '',
            'sales_quantity' => $quantity,
            'sale_rate' => salesNumber($row[9] ?? 0),
            'gross_sales' => $netSales,
            'net_sales' => $netSales,
            'supply_sales' => $supplySales,
            'vat_amount' => $vatAmount,
            'discount_amount' => 0.0,
            'net_sales_rate' => salesNumber($row[11] ?? 0),
            'raw_payload' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];

        $records[] = $record;
        $totals['total_quantity'] += $quantity;
        $totals['gross_sales'] += $netSales;
        $totals['net_sales'] += $netSales;
        $totals['supply_sales'] += $supplySales;
        $totals['vat_amount'] += $vatAmount;
    }
    $reader->close();

    if (!$headerChecked) {
        return ['ok' => false, 'message' => '멕시카나 포스매출 헤더를 찾지 못했습니다.'];
    }

    if (!$records) {
        return ['ok' => false, 'message' => '멕시카나 상품별 매출 행을 찾지 못했습니다.'];
    }

    return [
        'ok' => true,
        'sheet_name' => $sheetName,
        'restaurant_name' => $restaurantName,
        'sales_date' => $salesDate,
        'records' => $records,
        'row_count' => count($records),
        ...$totals,
    ];
}

function salesParsePosProductExcel(string $path, string $restaurantName, string $salesDate): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return ['ok' => false, 'message' => '엑셀 파일을 열 수 없습니다.'];
    }

    $sheetName = hrFirstWorksheetName($zip);
    $sheetPath = hrFirstWorksheetPath($zip);
    $sharedStrings = hrReadSharedStrings($zip);
    $zip->close();

    $requiredHeaders = [
        1 => 'NO',
        2 => '대분류',
        5 => '상품코드',
        6 => '상품명',
        8 => '매출수량',
        10 => '총매출',
        11 => '순매출',
        12 => 'NET매출',
        13 => '부가세',
        14 => '할인',
    ];
    $records = [];
    $totals = [
        'total_quantity' => 0.0,
        'gross_sales' => 0.0,
        'net_sales' => 0.0,
        'supply_sales' => 0.0,
        'vat_amount' => 0.0,
        'discount_amount' => 0.0,
    ];
    $state = ['major' => '', 'middle' => '', 'sub' => ''];
    $headerChecked = false;

    $reader = new XMLReader();
    if (!$reader->open(salesXlsxZipUri($path, $sheetPath), null, LIBXML_NONET | LIBXML_COMPACT)) {
        return ['ok' => false, 'message' => '엑셀 시트를 읽을 수 없습니다.'];
    }

    while ($reader->read()) {
        if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
            continue;
        }

        $rowNumber = (int) ($reader->getAttribute('r') ?: 0);
        if ($reader->isEmptyElement) {
            continue;
        }

        $row = [];
        $rowDepth = $reader->depth;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c') {
                $column = salesColumnIndexFromCellRef((string) ($reader->getAttribute('r') ?? ''));
                if ($column > 0 && $column <= 15) {
                    $row[$column] = salesReadXlsxCellValue($reader, $sharedStrings);
                }
            }
            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row' && $reader->depth === $rowDepth) {
                break;
            }
        }

        if ($rowNumber === 1) {
            foreach ($requiredHeaders as $column => $expected) {
                $actual = salesNormalizeHeader((string) ($row[$column] ?? ''));
                if (mb_strpos($actual, $expected) === false) {
                    $reader->close();
                    $mexicana = salesParseMexicanaPosProductExcel($path, $restaurantName, $salesDate);
                    if (($mexicana['ok'] ?? false) === true) {
                        return $mexicana;
                    }
                    return ['ok' => false, 'message' => "{$column}번째 열 헤더를 확인하세요. 필요한 항목: {$expected}"];
                }
            }
            $headerChecked = true;
            continue;
        }

        if ($rowNumber < 2) {
            continue;
        }

        $record = salesParsePosRow($row, $rowNumber, $state);
        if ($record === null) {
            continue;
        }

        $records[] = $record;
        $totals['total_quantity'] += (float) $record['sales_quantity'];
        $totals['gross_sales'] += (float) $record['gross_sales'];
        $totals['net_sales'] += (float) $record['net_sales'];
        $totals['supply_sales'] += (float) $record['supply_sales'];
        $totals['vat_amount'] += (float) $record['vat_amount'];
        $totals['discount_amount'] += (float) $record['discount_amount'];
    }
    $reader->close();

    if (!$headerChecked) {
        return ['ok' => false, 'message' => '매출 엑셀 헤더를 찾지 못했습니다.'];
    }

    if (!$records) {
        return ['ok' => false, 'message' => '상품별 매출 행을 찾지 못했습니다.'];
    }

    return [
        'ok' => true,
        'sheet_name' => $sheetName,
        'restaurant_name' => $restaurantName,
        'sales_date' => $salesDate,
        'records' => $records,
        'row_count' => count($records),
        ...$totals,
    ];
}

function salesProductIdMap(mysqli $db): array
{
    $map = [];
    $result = $db->query('SELECT id, product_code FROM app_products WHERE product_code <> ""');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $code = trim((string) ($row['product_code'] ?? ''));
            if ($code !== '') {
                $map[$code] = (int) $row['id'];
            }
        }
        $result->free();
    }

    return $map;
}

function salesSqlString(mysqli $db, mixed $value): string
{
    if ($value === null) {
        return 'NULL';
    }

    return "'" . $db->real_escape_string((string) $value) . "'";
}

function salesSqlNumber(mixed $value): string
{
    if ($value === null || $value === '') {
        return '0';
    }

    return is_numeric($value) ? (string) (float) $value : '0';
}

function salesBulkInsertProductRows(mysqli $db, array $rows, int $chunkSize = 500): void
{
    if (!$rows) {
        return;
    }

    $columns = '(batch_id, product_id, restaurant_name, sales_date, row_number, major_category, middle_category, sub_category,
        product_code, product_name, barcode, sales_quantity, sale_rate, gross_sales, net_sales,
        supply_sales, vat_amount, discount_amount, net_sales_rate, raw_payload)';

    foreach (array_chunk($rows, $chunkSize) as $chunk) {
        $values = [];
        foreach ($chunk as $row) {
            $productId = $row['product_id'] === null ? 'NULL' : (string) (int) $row['product_id'];
            $rawPayload = $row['raw_payload'] ?? null;
            $values[] = '(' . implode(',', [
                (string) (int) $row['batch_id'],
                $productId,
                salesSqlString($db, $row['restaurant_name']),
                salesSqlString($db, $row['sales_date']),
                (string) (int) $row['row_number'],
                salesSqlString($db, $row['major_category']),
                salesSqlString($db, $row['middle_category']),
                salesSqlString($db, $row['sub_category']),
                salesSqlString($db, $row['product_code']),
                salesSqlString($db, $row['product_name']),
                salesSqlString($db, $row['barcode']),
                salesSqlNumber($row['sales_quantity']),
                salesSqlNumber($row['sale_rate']),
                salesSqlNumber($row['gross_sales']),
                salesSqlNumber($row['net_sales']),
                salesSqlNumber($row['supply_sales']),
                salesSqlNumber($row['vat_amount']),
                salesSqlNumber($row['discount_amount']),
                salesSqlNumber($row['net_sales_rate']),
                salesSqlString($db, $rawPayload),
            ]) . ')';
        }

        $sql = 'INSERT INTO app_sales_product_rows ' . $columns . ' VALUES ' . implode(',', $values);
        if (!$db->query($sql)) {
            throw new RuntimeException($db->error ?: '상품별 매출 일괄 저장 중 오류가 발생했습니다.');
        }
    }
}

function salesAutoCreateProductsFromRecords(
    mysqli $db,
    array $records,
    array $productIdMap,
    string $restaurantName,
    string $salesDate,
    ?int $createdBy
): int {
    $candidates = [];
    foreach ($records as $record) {
        $productCode = trim((string) ($record['product_code'] ?? ''));
        $productName = trim((string) ($record['product_name'] ?? ''));
        if ($productCode === '' || $productName === '' || isset($productIdMap[$productCode])) {
            continue;
        }

        if (!isset($candidates[$productCode])) {
            $candidates[$productCode] = [
                'product_code' => $productCode,
                'product_name' => $productName,
                'major_category' => trim((string) ($record['major_category'] ?? '')),
                'middle_category' => trim((string) ($record['middle_category'] ?? '')),
                'sub_category' => trim((string) ($record['sub_category'] ?? '')),
                'gross_sales' => 0.0,
                'sales_quantity' => 0.0,
            ];
        }

        $candidates[$productCode]['gross_sales'] += (float) ($record['gross_sales'] ?? 0);
        $candidates[$productCode]['sales_quantity'] += (float) ($record['sales_quantity'] ?? 0);
    }

    if (!$candidates) {
        return 0;
    }

    ensureProductTables($db);
    ensureCostHistoryTables($db);

    $stmt = $db->prepare(
        'INSERT IGNORE INTO app_products
            (product_code, major_category, middle_category, sub_category, product_name, sale_price,
             purchase_unit_price, cost_rate, unit_name, product_type, tax_type, vat_type, is_active, memo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('신규 상품 자동등록 준비 중 오류가 발생했습니다.');
    }

    $createdCount = 0;
    foreach ($candidates as $candidate) {
        $quantity = (float) $candidate['sales_quantity'];
        $salePrice = $quantity > 0 ? round(((float) $candidate['gross_sales']) / $quantity, 2) : 0.0;
        $purchaseUnitPrice = 0.0;
        $costRate = 0.0;
        $unitName = '개';
        $productType = 'POS자동등록';
        $taxType = '';
        $vatType = '';
        $isActive = 1;
        $memo = '매출 엑셀 자동등록: ' . $restaurantName . ' ' . $salesDate;

        $stmt->bind_param(
            'sssssdddssssis',
            $candidate['product_code'],
            $candidate['major_category'],
            $candidate['middle_category'],
            $candidate['sub_category'],
            $candidate['product_name'],
            $salePrice,
            $purchaseUnitPrice,
            $costRate,
            $unitName,
            $productType,
            $taxType,
            $vatType,
            $isActive,
            $memo
        );
        if (!$stmt->execute()) {
            throw new RuntimeException($stmt->error ?: '신규 상품 자동등록 중 오류가 발생했습니다.');
        }

        if ($stmt->affected_rows > 0) {
            $createdCount++;
            $productId = (int) $db->insert_id;
            saveProductCostHistory(
                $db,
                $productId,
                (string) $candidate['product_code'],
                (string) $candidate['product_name'],
                (string) $candidate['major_category'],
                (string) $candidate['middle_category'],
                $salePrice,
                $purchaseUnitPrice,
                $costRate,
                normalizeEffectiveDate($salesDate),
                $memo,
                $createdBy
            );
        }
    }
    $stmt->close();

    return $createdCount;
}

function salesValidateUpload(array $file): ?string
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode !== UPLOAD_ERR_OK) {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '매출 엑셀 파일이 서버 업로드 허용 용량을 초과했습니다. PHP upload_max_filesize/post_max_size 설정을 확인하세요.',
            UPLOAD_ERR_PARTIAL => '매출 엑셀 파일이 일부만 업로드되었습니다. 다시 시도하세요.',
            default => '매출 엑셀 파일을 선택하세요.',
        };
    }
    if ((int) ($file['size'] ?? 0) < 1) {
        return '빈 파일은 업로드할 수 없습니다.';
    }
    if ((int) ($file['size'] ?? 0) > 50 * 1024 * 1024) {
        return '매출 엑셀 파일은 50MB 이하로 업로드하세요.';
    }

    $name = (string) ($file['name'] ?? '');
    if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'xlsx') {
        return '.xlsx 엑셀 파일만 업로드할 수 있습니다.';
    }

    $zip = new ZipArchive();
    if ($zip->open((string) $file['tmp_name']) !== true) {
        return '엑셀 파일을 열 수 없습니다. 파일 형식을 확인하세요.';
    }
    $hasWorkbook = $zip->locateName('xl/workbook.xml') !== false;
    $zip->close();

    return $hasWorkbook ? null : '올바른 .xlsx 파일이 아닙니다.';
}

function salesDateFromText(string $text, ?string $year = null, bool $allowShortDate = false): ?string
{
    $yearValue = $year;
    if ($yearValue === null || !preg_match('/^\d{4}$/', $yearValue)) {
        $yearValue = date('Y');
    }

    if (preg_match('/(20\d{2})\s*[년.\-\/]\s*(\d{1,2})\s*[월.\-\/]\s*(\d{1,2})/u', $text, $matches)) {
        $foundYear = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];
        return checkdate($month, $day, $foundYear) ? sprintf('%04d-%02d-%02d', $foundYear, $month, $day) : null;
    }

    if (preg_match('/(20\d{2})([01][0-9])([0-3][0-9])/', $text, $matches)) {
        $foundYear = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];
        return checkdate($month, $day, $foundYear) ? sprintf('%04d-%02d-%02d', $foundYear, $month, $day) : null;
    }

    if (!$allowShortDate) {
        return null;
    }

    if (preg_match('/(?:^|[^0-9])([01][0-9])([0-3][0-9])(?:[^0-9]|$)/', $text, $matches)) {
        $month = (int) $matches[1];
        $day = (int) $matches[2];
        return checkdate($month, $day, (int) $yearValue) ? sprintf('%04d-%02d-%02d', (int) $yearValue, $month, $day) : null;
    }

    return null;
}

function salesDateFromFilename(string $filename, ?string $year = null): ?string
{
    $baseName = pathinfo($filename, PATHINFO_FILENAME);
    return salesDateFromText($baseName, $year, true);
}

function salesDateFromWorkbook(string $path, ?string $year = null): ?string
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return null;
    }

    $sheetPath = hrFirstWorksheetPath($zip);
    $sharedStrings = hrReadSharedStrings($zip);
    $zip->close();

    $reader = new XMLReader();
    if (!$reader->open(salesXlsxZipUri($path, $sheetPath), null, LIBXML_NONET | LIBXML_COMPACT)) {
        return null;
    }

    while ($reader->read()) {
        if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
            continue;
        }

        $rowNumber = (int) ($reader->getAttribute('r') ?: 0);
        if ($rowNumber > 30) {
            break;
        }
        if ($reader->isEmptyElement) {
            continue;
        }

        $rowDepth = $reader->depth;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c') {
                $value = salesReadXlsxCellValue($reader, $sharedStrings);
                $date = salesDateFromText($value, $year, false);
                if ($date !== null) {
                    $reader->close();
                    return $date;
                }
            }
            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row' && $reader->depth === $rowDepth) {
                break;
            }
        }
    }
    $reader->close();

    return null;
}

function salesDetectDateForImport(string $path, string $originalFilename, ?string $year = null): ?string
{
    return salesDateFromWorkbook($path, $year)
        ?? salesDateFromFilename($originalFilename, $year);
}

function salesImportPosExcel(
    mysqli $db,
    string $path,
    string $originalName,
    string $restaurantName,
    string $salesDate,
    ?int $importedBy = null,
    bool $replaceSameDay = true,
    ?string $storedPath = null,
    ?string $storedFilename = null,
    int $fileSize = 0
): array {
    ensureSalesTables($db);
    $restaurantName = trim($restaurantName);
    if ($restaurantName === '') {
        return ['ok' => false, 'message' => '식당명을 입력하세요.'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $salesDate)) {
        return ['ok' => false, 'message' => '매출일자를 확인하세요.'];
    }

    $parsed = salesParsePosProductExcel($path, $restaurantName, $salesDate);
    if (!($parsed['ok'] ?? false)) {
        return $parsed;
    }

    $db->begin_transaction();
    try {
        if ($replaceSameDay) {
            $delete = $db->prepare('DELETE FROM app_sales_import_batches WHERE restaurant_name = ? AND sales_date = ?');
            if (!$delete) {
                throw new RuntimeException('기존 매출 삭제 준비 중 오류가 발생했습니다.');
            }
            $delete->bind_param('ss', $restaurantName, $salesDate);
            if (!$delete->execute()) {
                throw new RuntimeException($delete->error ?: '기존 매출 삭제 중 오류가 발생했습니다.');
            }
            $delete->close();
        }

        $stmt = $db->prepare(
            'INSERT INTO app_sales_import_batches
                (restaurant_name, sales_date, sheet_name, original_filename, stored_filename, stored_path, file_size,
                 row_count, total_quantity, gross_sales, net_sales, supply_sales, vat_amount, discount_amount, imported_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            throw new RuntimeException('매출 업로드 묶음 저장 준비 중 오류가 발생했습니다.');
        }

        $sheetName = (string) $parsed['sheet_name'];
        $storedFilenameValue = (string) ($storedFilename ?? '');
        $storedPathValue = (string) ($storedPath ?? '');
        $rowCount = (int) $parsed['row_count'];
        $totalQuantity = (float) $parsed['total_quantity'];
        $grossSales = (float) $parsed['gross_sales'];
        $netSales = (float) $parsed['net_sales'];
        $supplySales = (float) $parsed['supply_sales'];
        $vatAmount = (float) $parsed['vat_amount'];
        $discountAmount = (float) $parsed['discount_amount'];
        $importedByValue = $importedBy ?? 0;
        $stmt->bind_param(
            'ssssssiiddddddi',
            $restaurantName,
            $salesDate,
            $sheetName,
            $originalName,
            $storedFilenameValue,
            $storedPathValue,
            $fileSize,
            $rowCount,
            $totalQuantity,
            $grossSales,
            $netSales,
            $supplySales,
            $vatAmount,
            $discountAmount,
            $importedByValue
        );
        if (!$stmt->execute()) {
            throw new RuntimeException($stmt->error ?: '매출 업로드 묶음 저장 중 오류가 발생했습니다.');
        }
        $batchId = (int) $db->insert_id;
        $stmt->close();

        $productIdMap = salesProductIdMap($db);
        $autoCreatedProductCount = salesAutoCreateProductsFromRecords(
            $db,
            $parsed['records'],
            $productIdMap,
            $restaurantName,
            $salesDate,
            $importedBy
        );
        if ($autoCreatedProductCount > 0) {
            $productIdMap = salesProductIdMap($db);
        }
        $matchedProductCount = 0;
        $unmatchedProductCount = 0;

        $insertRows = [];
        foreach ($parsed['records'] as $record) {
            $rowNumber = (int) $record['row_number'];
            $majorCategory = (string) $record['major_category'];
            $middleCategory = (string) $record['middle_category'];
            $subCategory = (string) $record['sub_category'];
            $productCode = (string) $record['product_code'];
            $productName = (string) $record['product_name'];
            $barcode = (string) $record['barcode'];
            $salesQuantity = (float) $record['sales_quantity'];
            $saleRate = (float) $record['sale_rate'];
            $rowGrossSales = (float) $record['gross_sales'];
            $rowNetSales = (float) $record['net_sales'];
            $rowSupplySales = (float) $record['supply_sales'];
            $rowVatAmount = (float) $record['vat_amount'];
            $rowDiscountAmount = (float) $record['discount_amount'];
            $netSalesRate = (float) $record['net_sales_rate'];
            $rawPayload = $record['raw_payload'] ?? null;
            $linkedProductId = $productIdMap[$productCode] ?? null;
            if ($linkedProductId !== null) {
                $matchedProductCount++;
            } else {
                $unmatchedProductCount++;
            }
            $insertRows[] = [
                'batch_id' => $batchId,
                'product_id' => $linkedProductId,
                'restaurant_name' => $restaurantName,
                'sales_date' => $salesDate,
                'row_number' => $rowNumber,
                'major_category' => $majorCategory,
                'middle_category' => $middleCategory,
                'sub_category' => $subCategory,
                'product_code' => $productCode,
                'product_name' => $productName,
                'barcode' => $barcode,
                'sales_quantity' => $salesQuantity,
                'sale_rate' => $saleRate,
                'gross_sales' => $rowGrossSales,
                'net_sales' => $rowNetSales,
                'supply_sales' => $rowSupplySales,
                'vat_amount' => $rowVatAmount,
                'discount_amount' => $rowDiscountAmount,
                'net_sales_rate' => $netSalesRate,
                'raw_payload' => $rawPayload,
            ];
        }
        salesBulkInsertProductRows($db, $insertRows);

        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => '매출 등록 중 오류가 발생했습니다: ' . $e->getMessage()];
    }

    return [
        'ok' => true,
        'message' => $restaurantName . ' ' . $salesDate . ' 매출 ' . number_format((int) $parsed['row_count']) . '건을 등록했습니다.'
            . ' 상품연동 ' . number_format($matchedProductCount) . '건, 자동등록 ' . number_format($autoCreatedProductCount) . '개, 미등록 ' . number_format($unmatchedProductCount) . '건.',
        'batch_id' => $batchId,
        'row_count' => (int) $parsed['row_count'],
        'gross_sales' => (float) $parsed['gross_sales'],
        'matched_product_count' => $matchedProductCount,
        'unmatched_product_count' => $unmatchedProductCount,
        'auto_created_product_count' => $autoCreatedProductCount,
    ];
}

function salesStoreUploadedFile(array $file): array
{
    $error = salesValidateUpload($file);
    if ($error !== null) {
        return ['ok' => false, 'message' => $error];
    }

    $baseDir = dirname(__DIR__, 2) . '/_var/sales_imports/' . date('Ym');
    if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
        return [
            'ok' => true,
            'import_path' => (string) $file['tmp_name'],
            'stored_filename' => '',
            'stored_path' => '',
            'file_size' => (int) ($file['size'] ?? 0),
            'warning' => '매출 엑셀 원본 보관 폴더를 만들 수 없어 DB 등록만 진행했습니다.',
        ];
    }

    $storedFilename = 'sales_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.xlsx';
    $storedPath = $baseDir . '/' . $storedFilename;
    if (!move_uploaded_file((string) $file['tmp_name'], $storedPath)) {
        return [
            'ok' => true,
            'import_path' => (string) $file['tmp_name'],
            'stored_filename' => '',
            'stored_path' => '',
            'file_size' => (int) ($file['size'] ?? 0),
            'warning' => '매출 엑셀 원본을 보관하지 못해 DB 등록만 진행했습니다.',
        ];
    }

    return [
        'ok' => true,
        'import_path' => $storedPath,
        'stored_filename' => $storedFilename,
        'stored_path' => $storedPath,
        'file_size' => (int) ($file['size'] ?? 0),
    ];
}

function salesPeriodRange(string $mode, string $basisDate): array
{
    $mode = in_array($mode, ['day', 'week', 'month', 'year'], true) ? $mode : 'week';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $basisDate)) {
        $basisDate = date('Y-m-d');
    }

    try {
        $date = new DateTimeImmutable($basisDate);
    } catch (Throwable) {
        $date = new DateTimeImmutable();
    }

    if ($mode === 'day') {
        $start = $date;
        $end = $date;
        $label = '일매출';
    } elseif ($mode === 'month') {
        $start = $date->modify('first day of this month');
        $end = $date->modify('last day of this month');
        $label = '월간매출';
    } elseif ($mode === 'year') {
        $start = $date->modify('first day of January this year');
        $end = $date->modify('last day of December this year');
        $label = '연간매출';
    } else {
        $start = $date->modify('monday this week');
        $end = $date->modify('sunday this week');
        $label = '주간매출';
    }

    return [
        'mode' => $mode,
        'basis_date' => $date->format('Y-m-d'),
        'start_date' => $start->format('Y-m-d'),
        'end_date' => $end->format('Y-m-d'),
        'label' => $label,
    ];
}

function salesLatestDate(mysqli $db): ?string
{
    ensureSalesTables($db);
    $result = $db->query('SELECT MAX(sales_date) AS latest_date FROM app_sales_import_batches');
    $row = $result ? $result->fetch_assoc() : null;
    if ($result) {
        $result->free();
    }

    return !empty($row['latest_date']) ? (string) $row['latest_date'] : null;
}

function salesSummaryForDate(mysqli $db, string $salesDate, string $restaurantName = 'all'): array
{
    return salesSummaryForRange($db, $salesDate, $salesDate, $restaurantName);
}

function salesSummaryForRange(mysqli $db, string $startDate, string $endDate, string $restaurantName = 'all'): array
{
    ensureSalesTables($db);
    $where = 'sales_date BETWEEN ? AND ?';
    $types = 'ss';
    $params = [$startDate, $endDate];
    if ($restaurantName !== 'all') {
        $where .= ' AND restaurant_name = ?';
        $types .= 's';
        $params[] = $restaurantName;
    }

    $stmt = $db->prepare(
        "SELECT
            COUNT(*) AS batch_count,
            COALESCE(SUM(row_count), 0) AS row_count,
            COALESCE(SUM(total_quantity), 0) AS total_quantity,
            COALESCE(SUM(gross_sales), 0) AS gross_sales,
            COALESCE(SUM(net_sales), 0) AS net_sales,
            COALESCE(SUM(supply_sales), 0) AS supply_sales,
            COALESCE(SUM(vat_amount), 0) AS vat_amount,
            COALESCE(SUM(discount_amount), 0) AS discount_amount
         FROM app_sales_import_batches
         WHERE {$where}"
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $summary = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();

    return $summary;
}

function salesProductRowsForDate(mysqli $db, string $salesDate, string $restaurantName = 'all'): array
{
    return salesProductRowsForRange($db, $salesDate, $salesDate, $restaurantName);
}

function salesProductRowsForRange(mysqli $db, string $startDate, string $endDate, string $restaurantName = 'all'): array
{
    ensureSalesTables($db);
    $where = 'sales_date BETWEEN ? AND ?';
    $types = 'ss';
    $params = [$startDate, $endDate];
    if ($restaurantName !== 'all') {
        $where .= ' AND restaurant_name = ?';
        $types .= 's';
        $params[] = $restaurantName;
    }

    $stmt = $db->prepare(
        "SELECT
            CASE WHEN COUNT(DISTINCT sr.restaurant_name) = 1 THEN MIN(sr.restaurant_name) ELSE '전체 식당' END AS restaurant_name,
            MIN(sr.sales_date) AS sales_date,
            MAX(sr.sales_date) AS end_sales_date,
            MIN(sr.row_number) AS row_number,
            MAX(sr.product_id) AS product_id,
            MAX(sr.major_category) AS major_category,
            MAX(sr.middle_category) AS middle_category,
            MAX(sr.sub_category) AS sub_category,
            sr.product_code,
            sr.product_name,
            MAX(sr.barcode) AS barcode,
            SUM(sr.sales_quantity) AS sales_quantity,
            0 AS sale_rate,
            SUM(sr.gross_sales) AS gross_sales,
            SUM(sr.net_sales) AS net_sales,
            SUM(sr.supply_sales) AS supply_sales,
            SUM(sr.vat_amount) AS vat_amount,
            SUM(sr.discount_amount) AS discount_amount,
            0 AS net_sales_rate,
            MAX(p.product_name) AS linked_product_name,
            MAX(p.major_category) AS linked_major_category,
            MAX(p.middle_category) AS linked_middle_category,
            MAX(p.sub_category) AS linked_sub_category,
            MAX(p.sale_price) AS linked_sale_price,
            MAX(p.purchase_unit_price) AS linked_purchase_unit_price,
            MAX(p.cost_rate) AS linked_cost_rate,
            MAX(p.product_type) AS linked_product_type,
            MAX(p.is_active) AS linked_is_active,
            SUM(CASE WHEN sr.product_id IS NULL THEN 0 ELSE 1 END) AS linked_row_count,
            COUNT(*) AS source_row_count
         FROM app_sales_product_rows sr
         LEFT JOIN app_products p ON p.id = sr.product_id
         WHERE {$where}
         GROUP BY sr.product_id, sr.product_code, sr.product_name
         ORDER BY SUM(sr.net_sales) DESC, SUM(sr.sales_quantity) DESC, sr.product_name
         LIMIT 300"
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

    $totalQuantity = 0.0;
    $totalNetSales = 0.0;
    foreach ($rows as $row) {
        $totalQuantity += (float) ($row['sales_quantity'] ?? 0);
        $totalNetSales += (float) ($row['net_sales'] ?? 0);
    }
    foreach ($rows as &$row) {
        $row['sale_rate'] = $totalQuantity > 0 ? ((float) ($row['sales_quantity'] ?? 0) / $totalQuantity) : 0;
        $row['net_sales_rate'] = $totalNetSales > 0 ? ((float) ($row['net_sales'] ?? 0) / $totalNetSales) : 0;
    }
    unset($row);

    return $rows;
}

function salesDailyRowsForRange(mysqli $db, string $startDate, string $endDate, string $restaurantName = 'all'): array
{
    ensureSalesTables($db);
    $where = 'sales_date BETWEEN ? AND ?';
    $types = 'ss';
    $params = [$startDate, $endDate];
    if ($restaurantName !== 'all') {
        $where .= ' AND restaurant_name = ?';
        $types .= 's';
        $params[] = $restaurantName;
    }

    $stmt = $db->prepare(
        "SELECT
            sales_date,
            COUNT(*) AS batch_count,
            COUNT(DISTINCT restaurant_name) AS restaurant_count,
            COALESCE(SUM(row_count), 0) AS row_count,
            COALESCE(SUM(total_quantity), 0) AS total_quantity,
            COALESCE(SUM(gross_sales), 0) AS gross_sales,
            COALESCE(SUM(net_sales), 0) AS net_sales,
            COALESCE(SUM(discount_amount), 0) AS discount_amount
         FROM app_sales_import_batches
         WHERE {$where}
         GROUP BY sales_date
         ORDER BY sales_date"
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
}

function salesMonthlyRowsForRange(mysqli $db, string $startDate, string $endDate, string $restaurantName = 'all'): array
{
    ensureSalesTables($db);
    $where = 'sales_date BETWEEN ? AND ?';
    $types = 'ss';
    $params = [$startDate, $endDate];
    if ($restaurantName !== 'all') {
        $where .= ' AND restaurant_name = ?';
        $types .= 's';
        $params[] = $restaurantName;
    }

    $stmt = $db->prepare(
        "SELECT
            DATE_FORMAT(sales_date, '%Y.%m') AS sales_date,
            MIN(sales_date) AS period_start,
            MAX(sales_date) AS period_end,
            COUNT(*) AS batch_count,
            COUNT(DISTINCT restaurant_name) AS restaurant_count,
            COALESCE(SUM(row_count), 0) AS row_count,
            COALESCE(SUM(total_quantity), 0) AS total_quantity,
            COALESCE(SUM(gross_sales), 0) AS gross_sales,
            COALESCE(SUM(net_sales), 0) AS net_sales,
            COALESCE(SUM(discount_amount), 0) AS discount_amount
         FROM app_sales_import_batches
         WHERE {$where}
         GROUP BY DATE_FORMAT(sales_date, '%Y-%m')
         ORDER BY MIN(sales_date)"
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
}

function salesRestaurantRowsForRange(mysqli $db, string $startDate, string $endDate, string $restaurantName = 'all'): array
{
    ensureSalesTables($db);
    $where = 'sales_date BETWEEN ? AND ?';
    $types = 'ss';
    $params = [$startDate, $endDate];
    if ($restaurantName !== 'all') {
        $where .= ' AND restaurant_name = ?';
        $types .= 's';
        $params[] = $restaurantName;
    }

    $stmt = $db->prepare(
        "SELECT
            restaurant_name,
            COUNT(*) AS batch_count,
            COUNT(DISTINCT sales_date) AS sales_day_count,
            COALESCE(SUM(row_count), 0) AS row_count,
            COALESCE(SUM(total_quantity), 0) AS total_quantity,
            COALESCE(SUM(gross_sales), 0) AS gross_sales,
            COALESCE(SUM(net_sales), 0) AS net_sales,
            COALESCE(SUM(discount_amount), 0) AS discount_amount
         FROM app_sales_import_batches
         WHERE {$where}
         GROUP BY restaurant_name
         ORDER BY COALESCE(SUM(net_sales), 0) DESC, restaurant_name"
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = [];
    $result = $stmt->get_result();
    $totalNetSales = 0.0;
    while ($row = $result->fetch_assoc()) {
        $row['average_daily_sales'] = (int) ($row['sales_day_count'] ?? 0) > 0
            ? ((float) ($row['net_sales'] ?? 0) / (int) $row['sales_day_count'])
            : 0.0;
        $totalNetSales += (float) ($row['net_sales'] ?? 0);
        $rows[] = $row;
    }
    $stmt->close();

    foreach ($rows as &$row) {
        $row['net_sales_rate'] = $totalNetSales > 0 ? ((float) ($row['net_sales'] ?? 0) / $totalNetSales * 100) : 0.0;
    }
    unset($row);

    return $rows;
}

function salesRestaurantOptions(mysqli $db): array
{
    ensureSalesTables($db);
    $options = [];
    $appendOption = static function (mixed $value) use (&$options): void {
        $name = trim((string) $value);
        if ($name !== '' && !in_array($name, $options, true)) {
            $options[] = $name;
        }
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
                $appendOption($row['name'] ?? '');
            }
            $result->free();
        }
    }

    $result = $db->query('SELECT DISTINCT restaurant_name FROM app_sales_import_batches ORDER BY restaurant_name');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $appendOption($row['restaurant_name'] ?? '');
        }
        $result->free();
    }

    $appendOption('경주고기');
    $appendOption('멕시카나');

    return $options;
}
