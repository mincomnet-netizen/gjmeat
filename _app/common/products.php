<?php
declare(strict_types=1);

function ensureProductTables(mysqli $db): void
{
    $setupVersion = 2026070601;
    if (appSetupIsComplete($db, 'products_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_products (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            product_code VARCHAR(40) NOT NULL UNIQUE,
            major_category VARCHAR(120) NOT NULL DEFAULT '',
            middle_category VARCHAR(120) NOT NULL DEFAULT '',
            sub_category VARCHAR(120) NOT NULL DEFAULT '',
            product_name VARCHAR(180) NOT NULL,
            sale_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            purchase_unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            cost_rate DECIMAL(6,2) NOT NULL DEFAULT 0,
            unit_name VARCHAR(40) NOT NULL DEFAULT '',
            product_type VARCHAR(60) NOT NULL DEFAULT '',
            tax_type VARCHAR(40) NOT NULL DEFAULT '',
            vat_type VARCHAR(60) NOT NULL DEFAULT '',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            memo VARCHAR(500) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_products_category (sub_category, product_name),
            INDEX idx_products_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    appEnsureIndex($db, 'app_products', 'idx_products_store_order', '(major_category, middle_category, sub_category, product_code, id)');
    seedProductCatalog($db);
    appSetupMarkComplete($db, 'products_schema', $setupVersion);
}

function seedProductCatalog(mysqli $db): void
{
    $seedPaths = [
        __DIR__ . '/../data/products_seed.php',
        __DIR__ . '/../data/products_seed_mexicana.php',
    ];

    $stmt = $db->prepare(
        'INSERT IGNORE INTO app_products
            (product_code, major_category, middle_category, sub_category, product_name, sale_price,
             purchase_unit_price, cost_rate, unit_name, product_type, tax_type, vat_type, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        return;
    }

    foreach ($seedPaths as $seedPath) {
        if (!is_file($seedPath)) {
            continue;
        }

        $products = require $seedPath;
        if (!is_array($products) || !$products) {
            continue;
        }

        foreach ($products as $product) {
            $productCode = (string) ($product['product_code'] ?? '');
            $majorCategory = (string) ($product['major_category'] ?? '');
            $middleCategory = (string) ($product['middle_category'] ?? '');
            $subCategory = (string) ($product['sub_category'] ?? '');
            $productName = (string) ($product['product_name'] ?? '');
            $salePrice = (float) ($product['sale_price'] ?? 0);
            $purchaseUnitPrice = (float) ($product['purchase_unit_price'] ?? 0);
            $costRate = (float) ($product['cost_rate'] ?? 0);
            $unitName = (string) ($product['unit_name'] ?? '');
            $productType = (string) ($product['product_type'] ?? '');
            $taxType = (string) ($product['tax_type'] ?? '');
            $vatType = (string) ($product['vat_type'] ?? '');
            $isActive = (int) ($product['is_active'] ?? 1);

            if ($productCode === '' || $productName === '') {
                continue;
            }

            $stmt->bind_param(
                'sssssdddssssi',
                $productCode,
                $majorCategory,
                $middleCategory,
                $subCategory,
                $productName,
                $salePrice,
                $purchaseUnitPrice,
                $costRate,
                $unitName,
                $productType,
                $taxType,
                $vatType,
                $isActive
            );
            $stmt->execute();
        }
    }
    $stmt->close();
}

function productActiveLabels(): array
{
    return [
        '1' => '사용',
        '0' => '미사용',
    ];
}

function productCostRateHeaderKey(string $label): ?array
{
    $raw = trim($label);
    if ($raw === '') {
        return null;
    }

    $normalized = mb_strtolower(preg_replace('/[\s_\-\/()\[\]{}:.%]+/u', '', $raw) ?? '', 'UTF-8');
    $isAdjusted = str_contains($normalized, '조정') || str_contains($normalized, 'adjust');

    if (in_array($normalized, ['상품코드', '메뉴코드', '제품코드', 'productcode', 'menucode', 'code', 'sku'], true)) {
        return ['key' => 'product_code', 'adjusted' => false];
    }
    if (in_array($normalized, ['상품명', '메뉴명', '제품명', 'productname', 'menuname', 'name'], true)) {
        return ['key' => 'product_name', 'adjusted' => false];
    }
    if (str_contains($normalized, '매입단가') || str_contains($normalized, '매입가') || str_contains($normalized, 'purchase') || str_contains($normalized, 'unitcost')) {
        return ['key' => 'purchase_unit_price', 'adjusted' => $isAdjusted];
    }
    if (str_contains($normalized, '판매가') || str_contains($normalized, 'saleprice') || str_contains($normalized, 'price')) {
        return ['key' => 'sale_price', 'adjusted' => $isAdjusted];
    }
    if (str_contains($normalized, '원가율') || str_contains($normalized, 'costrate')) {
        return ['key' => 'cost_rate', 'adjusted' => $isAdjusted];
    }

    return null;
}

function productCostRateNumber(mixed $value): ?float
{
    if ($value === null) {
        return null;
    }
    $text = trim((string) $value);
    if ($text === '') {
        return null;
    }
    $text = str_replace([',', '원', '%'], '', $text);
    $text = preg_replace('/[^0-9.\-]/', '', $text) ?? '';
    if ($text === '' || !is_numeric($text)) {
        return null;
    }

    return (float) $text;
}

function productCostRatePercent(mixed $value): ?float
{
    $rate = productCostRateNumber($value);
    if ($rate === null) {
        return null;
    }
    $raw = trim((string) $value);
    if ($rate > 0 && $rate <= 1 && !str_contains($raw, '%')) {
        $rate *= 100;
    }

    return round(max(0, $rate), 2);
}

function productReadXlsxWorksheets(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('엑셀 파일을 열 수 없습니다.');
    }

    try {
        $sharedStrings = hrReadSharedStrings($zip);
        $styles = hrReadXlsxStyles($zip);
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbookXml === false || $relsXml === false) {
            throw new RuntimeException('엑셀 통합문서 정보를 읽을 수 없습니다.');
        }

        $workbook = simplexml_load_string($workbookXml);
        $rels = simplexml_load_string($relsXml);
        if (!$workbook || !$rels) {
            throw new RuntimeException('엑셀 통합문서 XML을 읽을 수 없습니다.');
        }

        $targets = [];
        foreach ($rels->Relationship as $relationship) {
            $target = (string) $relationship['Target'];
            $targets[(string) $relationship['Id']] = str_starts_with($target, '/')
                ? ltrim($target, '/')
                : 'xl/' . ltrim($target, '/');
        }

        $workbook->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $worksheets = [];
        foreach ($workbook->sheets->sheet as $sheet) {
            $sheetName = (string) $sheet['name'];
            $relationId = (string) $sheet->attributes('r', true)['id'];
            $sheetPath = $targets[$relationId] ?? '';
            if ($sheetPath === '') {
                continue;
            }

            $sheetXml = $zip->getFromName($sheetPath);
            if ($sheetXml === false) {
                continue;
            }
            $sheetData = simplexml_load_string($sheetXml);
            if (!$sheetData) {
                continue;
            }

            $rows = [];
            foreach ($sheetData->sheetData->row as $xmlRow) {
                $rowIndex = (int) $xmlRow['r'];
                $rows[$rowIndex] = [];
                foreach ($xmlRow->c as $cell) {
                    $column = hrColumnIndex((string) $cell['r']);
                    if ($column > 0) {
                        $rows[$rowIndex][$column] = hrCellValue($cell, $sharedStrings, $styles);
                    }
                }
            }

            $worksheets[] = [
                'sheet_name' => $sheetName !== '' ? $sheetName : 'Sheet',
                'rows' => $rows,
            ];
        }

        return $worksheets;
    } finally {
        $zip->close();
    }
}

function productParseCostRateExcel(string $path): array
{
    $records = [];
    $worksheets = productReadXlsxWorksheets($path);

    foreach ($worksheets as $worksheet) {
        $sheetName = (string) ($worksheet['sheet_name'] ?? 'Sheet');
        $rows = is_array($worksheet['rows'] ?? null) ? $worksheet['rows'] : [];
        if (!$rows) {
            continue;
        }

        ksort($rows);
        $headerRowNumber = 0;
        $normalMap = [];
        $adjustedMap = [];

        foreach ($rows as $rowNumber => $row) {
            $candidateNormalMap = [];
            $candidateAdjustedMap = [];
            foreach ($row as $column => $value) {
                $header = productCostRateHeaderKey((string) $value);
                if ($header === null) {
                    continue;
                }
                $key = (string) $header['key'];
                if ((bool) $header['adjusted']) {
                    $candidateAdjustedMap[$key] = (int) $column;
                } elseif (!isset($candidateNormalMap[$key])) {
                    $candidateNormalMap[$key] = (int) $column;
                }
            }

            $hasProductCode = isset($candidateNormalMap['product_code']) || isset($candidateAdjustedMap['product_code']);
            $hasCostField = isset($candidateNormalMap['sale_price'])
                || isset($candidateNormalMap['purchase_unit_price'])
                || isset($candidateNormalMap['cost_rate'])
                || isset($candidateAdjustedMap['sale_price'])
                || isset($candidateAdjustedMap['purchase_unit_price'])
                || isset($candidateAdjustedMap['cost_rate']);
            if ($hasProductCode && $hasCostField) {
                $headerRowNumber = (int) $rowNumber;
                $normalMap = $candidateNormalMap;
                $adjustedMap = $candidateAdjustedMap;
                break;
            }
        }

        if ($headerRowNumber <= 0) {
            continue;
        }

        $productCodeColumn = $normalMap['product_code'] ?? $adjustedMap['product_code'] ?? 0;
        $productNameColumn = $normalMap['product_name'] ?? $adjustedMap['product_name'] ?? 0;
        $hasAdjustedValueColumns = isset($adjustedMap['sale_price'])
            || isset($adjustedMap['purchase_unit_price'])
            || isset($adjustedMap['cost_rate']);

        foreach ($rows as $rowNumber => $row) {
            if ((int) $rowNumber <= $headerRowNumber) {
                continue;
            }

            $productCode = trim((string) ($row[$productCodeColumn] ?? ''));
            if ($productCode === '') {
                continue;
            }

            $values = [];
            $changedByAdjustedColumn = false;
            foreach (['sale_price', 'purchase_unit_price', 'cost_rate'] as $key) {
                $column = $adjustedMap[$key] ?? $normalMap[$key] ?? 0;
                if ($column <= 0) {
                    continue;
                }
                $rawValue = $row[$column] ?? '';
                if (trim((string) $rawValue) === '') {
                    continue;
                }
                if (isset($adjustedMap[$key]) && $column === $adjustedMap[$key]) {
                    $changedByAdjustedColumn = true;
                }
                $number = $key === 'cost_rate' ? productCostRatePercent($rawValue) : productCostRateNumber($rawValue);
                if ($number !== null) {
                    $values[$key] = round(max(0, $number), 2);
                }
            }

            if (!$values || ($hasAdjustedValueColumns && !$changedByAdjustedColumn)) {
                continue;
            }

            $records[] = [
                'sheet_name' => $sheetName,
                'row_number' => (int) $rowNumber,
                'product_code' => $productCode,
                'product_name' => trim((string) ($row[$productNameColumn] ?? '')),
                'values' => $values,
            ];
        }
    }

    return ['records' => $records];
}

function productImportCostRateExcel(mysqli $db, string $path, string $originalFilename, ?int $updatedBy = null): array
{
    ensureProductTables($db);

    $parsed = productParseCostRateExcel($path);
    $records = is_array($parsed['records'] ?? null) ? $parsed['records'] : [];
    if (!$records) {
        return [
            'ok' => false,
            'message' => '반영할 원가율 조정 항목을 찾지 못했습니다. 상품코드와 조정 원가율/매입단가 열을 확인하세요.',
        ];
    }

    $select = $db->prepare(
        'SELECT id, product_code, product_name, sale_price, purchase_unit_price, cost_rate
         FROM app_products
         WHERE product_code = ?
         LIMIT 1'
    );
    $update = $db->prepare(
        'UPDATE app_products
         SET sale_price = ?, purchase_unit_price = ?, cost_rate = ?, memo = COALESCE(NULLIF(memo, ""), ?), updated_at = CURRENT_TIMESTAMP
         WHERE id = ?'
    );
    if (!$select || !$update) {
        return ['ok' => false, 'message' => '원가율 반영 준비 중 DB 오류가 발생했습니다.'];
    }

    $updatedCount = 0;
    $skippedCount = 0;
    $notFound = [];
    $unchangedCount = 0;
    $memo = '원가율 엑셀 반영: ' . $originalFilename;

    $db->begin_transaction();
    try {
        foreach ($records as $record) {
            $productCode = (string) ($record['product_code'] ?? '');
            $select->bind_param('s', $productCode);
            $select->execute();
            $product = $select->get_result()->fetch_assoc();
            if (!$product) {
                $notFound[] = $productCode;
                $skippedCount++;
                continue;
            }

            $values = is_array($record['values'] ?? null) ? $record['values'] : [];
            $salePrice = array_key_exists('sale_price', $values) ? (float) $values['sale_price'] : (float) $product['sale_price'];
            $purchaseUnitPrice = array_key_exists('purchase_unit_price', $values) ? (float) $values['purchase_unit_price'] : (float) $product['purchase_unit_price'];
            $costRate = array_key_exists('cost_rate', $values) ? (float) $values['cost_rate'] : (float) $product['cost_rate'];

            if ($salePrice > 0) {
                if ($purchaseUnitPrice > 0 && !array_key_exists('cost_rate', $values)) {
                    $costRate = round(($purchaseUnitPrice / $salePrice) * 100, 2);
                } elseif ($costRate > 0 && !array_key_exists('purchase_unit_price', $values)) {
                    $purchaseUnitPrice = round($salePrice * ($costRate / 100), 2);
                }
            }

            $isChanged = round((float) $product['sale_price'], 2) !== round($salePrice, 2)
                || round((float) $product['purchase_unit_price'], 2) !== round($purchaseUnitPrice, 2)
                || round((float) $product['cost_rate'], 2) !== round($costRate, 2);
            if (!$isChanged) {
                $unchangedCount++;
                continue;
            }

            $productId = (int) $product['id'];
            $update->bind_param('dddsi', $salePrice, $purchaseUnitPrice, $costRate, $memo, $productId);
            $update->execute();
            $updatedCount++;
        }

        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        $select->close();
        $update->close();
        return ['ok' => false, 'message' => '원가율 반영 중 오류가 발생했습니다: ' . $e->getMessage()];
    }

    $select->close();
    $update->close();

    $message = '원가율 조정 항목 ' . number_format($updatedCount) . '건을 상품관리에 반영했습니다.';
    $details = [];
    if ($unchangedCount > 0) {
        $details[] = '동일값 ' . number_format($unchangedCount) . '건';
    }
    if ($skippedCount > 0) {
        $sample = implode(', ', array_slice(array_unique($notFound), 0, 5));
        $details[] = '상품코드 미일치 ' . number_format($skippedCount) . '건' . ($sample !== '' ? ' (' . $sample . ')' : '');
    }
    if ($details) {
        $message .= ' ' . implode(' / ', $details);
    }

    return [
        'ok' => true,
        'message' => $message,
        'updated_count' => $updatedCount,
        'skipped_count' => $skippedCount,
        'unchanged_count' => $unchangedCount,
    ];
}
