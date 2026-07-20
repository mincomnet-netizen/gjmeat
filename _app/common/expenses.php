<?php
declare(strict_types=1);

function ensureExpenseTables(mysqli $db): void
{
    $setupVersion = 2026071001;
    if (appSetupIsComplete($db, 'expense_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_expense_accounts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            account_name VARCHAR(160) NOT NULL,
            source_name VARCHAR(160) NOT NULL DEFAULT '',
            expense_type VARCHAR(20) NOT NULL DEFAULT 'general',
            data_action VARCHAR(20) NOT NULL DEFAULT 'include',
            memo VARCHAR(500) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_expense_account (restaurant_name, account_name),
            INDEX idx_expense_account_type (expense_type),
            INDEX idx_expense_account_action (data_action),
            INDEX idx_expense_account_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_expense_entries (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            expense_date DATE NOT NULL,
            account_id INT UNSIGNED NOT NULL,
            account_name VARCHAR(160) NOT NULL,
            expense_type VARCHAR(20) NOT NULL DEFAULT 'general',
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            allocation_period VARCHAR(20) NOT NULL DEFAULT 'once',
            memo VARCHAR(500) NULL,
            source_type VARCHAR(40) NOT NULL DEFAULT 'manual',
            source_sheet VARCHAR(120) NULL,
            source_row INT NULL,
            source_column INT NULL,
            source_item INT NOT NULL DEFAULT 0,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_expense_source_cell (restaurant_name, source_type, source_sheet, source_row, source_column, source_item),
            INDEX idx_expense_date (expense_date),
            INDEX idx_expense_account (account_id),
            INDEX idx_expense_restaurant_date (restaurant_name, expense_date),
            INDEX idx_expense_type (expense_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_cashbook_entries (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            entry_date DATE NOT NULL,
            transaction_type VARCHAR(20) NOT NULL DEFAULT 'out',
            account_id INT UNSIGNED NULL,
            account_name VARCHAR(160) NULL,
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            allocation_period VARCHAR(20) NOT NULL DEFAULT 'once',
            memo VARCHAR(500) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_cashbook_date (entry_date),
            INDEX idx_cashbook_restaurant_date (restaurant_name, entry_date),
            INDEX idx_cashbook_type (transaction_type),
            INDEX idx_cashbook_account (account_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    expenseEnsureColumn($db, 'app_expense_entries', 'allocation_period', "VARCHAR(20) NOT NULL DEFAULT 'once' AFTER amount");
    expenseEnsureColumn($db, 'app_cashbook_entries', 'allocation_period', "VARCHAR(20) NOT NULL DEFAULT 'once' AFTER amount");
    $db->query('ALTER TABLE app_expense_entries ADD COLUMN source_item INT NOT NULL DEFAULT 0 AFTER source_column');
    $db->query('ALTER TABLE app_expense_entries DROP INDEX uniq_expense_source_cell');
    $db->query(
        'ALTER TABLE app_expense_entries
         ADD UNIQUE KEY uniq_expense_source_cell
            (restaurant_name, source_type, source_sheet, source_row, source_column, source_item)'
    );

    appSetupMarkComplete($db, 'expense_schema', $setupVersion);
}

function expenseEnsureColumn(mysqli $db, string $tableName, string $columnName, string $definition): void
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

function expenseAllocationPeriods(): array
{
    return [
        'once' => ['label' => '당일 반영', 'days' => 1],
        'week' => ['label' => '1주', 'days' => 7],
        'month' => ['label' => '1개월(30일)', 'days' => 30],
        'half_first' => ['label' => '상반기(1~6월)', 'days' => 181],
        'half_second' => ['label' => '하반기(7~12월)', 'days' => 184],
        'quarter_1' => ['label' => '1분기(1~3월)', 'days' => 90],
        'quarter_2' => ['label' => '2분기(4~6월)', 'days' => 91],
        'quarter_3' => ['label' => '3분기(7~9월)', 'days' => 92],
        'quarter_4' => ['label' => '4분기(10~12월)', 'days' => 92],
        'year' => ['label' => '1년(365일)', 'days' => 365],
        'halfyear' => ['label' => '반기(기존)', 'days' => 182, 'selectable' => false],
        'quarter' => ['label' => '분기(기존)', 'days' => 90, 'selectable' => false],
    ];
}

function expenseSelectableAllocationPeriods(): array
{
    return array_filter(
        expenseAllocationPeriods(),
        static fn (array $period): bool => ($period['selectable'] ?? true) !== false
    );
}

function expenseNormalizeAllocationPeriod(string $value): string
{
    $value = trim($value);
    return array_key_exists($value, expenseAllocationPeriods()) ? $value : 'once';
}

function expenseAllocationDays(string $period): int
{
    $period = expenseNormalizeAllocationPeriod($period);
    return (int) (expenseAllocationPeriods()[$period]['days'] ?? 1);
}

function expenseAllocationLabel(string $period): string
{
    $period = expenseNormalizeAllocationPeriod($period);
    return (string) (expenseAllocationPeriods()[$period]['label'] ?? '당일 반영');
}

function expenseAllocationDateRange(string $period, string $expenseDate): ?array
{
    $date = expenseNormalizeDate($expenseDate);
    if ($date === null) {
        return null;
    }

    $base = new DateTimeImmutable($date);
    $year = (int) $base->format('Y');
    $month = (int) $base->format('n');
    $period = expenseNormalizeAllocationPeriod($period);

    if ($period === 'halfyear') {
        $period = $month <= 6 ? 'half_first' : 'half_second';
    } elseif ($period === 'quarter') {
        $period = 'quarter_' . (int) ceil($month / 3);
    }

    $calendarRanges = [
        'half_first' => ["{$year}-01-01", "{$year}-06-30"],
        'half_second' => ["{$year}-07-01", "{$year}-12-31"],
        'quarter_1' => ["{$year}-01-01", "{$year}-03-31"],
        'quarter_2' => ["{$year}-04-01", "{$year}-06-30"],
        'quarter_3' => ["{$year}-07-01", "{$year}-09-30"],
        'quarter_4' => ["{$year}-10-01", "{$year}-12-31"],
    ];

    if (isset($calendarRanges[$period])) {
        [$start, $end] = $calendarRanges[$period];
        $startDate = new DateTimeImmutable($start);
        $endDate = new DateTimeImmutable($end);
        return [
            'start' => $startDate,
            'end' => $endDate,
            'days' => ((int) $startDate->diff($endDate)->format('%a')) + 1,
        ];
    }

    $days = max(1, expenseAllocationDays($period));
    $startDate = $base;
    $endDate = $startDate->modify('+' . ($days - 1) . ' days');
    return [
        'start' => $startDate,
        'end' => $endDate,
        'days' => $days,
    ];
}

function expenseNormalizeDate(mixed $value): ?string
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

function expenseNormalizeAmount(mixed $value): ?float
{
    $text = trim((string) $value);
    if ($text === '') {
        return null;
    }
    $text = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', $text)) ?? '';
    if ($text === '' || !is_numeric($text)) {
        return null;
    }

    return round((float) $text, 2);
}

function expenseNormalizeCommentAmount(string $value): ?float
{
    $text = trim(str_replace(' ', '', $value));
    if ($text === '') {
        return null;
    }
    if (preg_match('/^\d{1,3}(\.\d{3})+$/', $text)) {
        $text = str_replace('.', '', $text);
    }
    $text = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', $text)) ?? '';
    if ($text === '' || !is_numeric($text)) {
        return null;
    }

    return round((float) $text, 2);
}

function expenseNormalizeZipPath(string $path): string
{
    $parts = [];
    foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..') {
            array_pop($parts);
            continue;
        }
        $parts[] = $part;
    }

    return implode('/', $parts);
}

function expenseColumnLetters(int $column): string
{
    $letters = '';
    while ($column > 0) {
        $column--;
        $letters = chr(65 + ($column % 26)) . $letters;
        $column = intdiv($column, 26);
    }

    return $letters;
}

function expenseCellRef(int $row, int $column): string
{
    return expenseColumnLetters($column) . $row;
}

function expenseColumnIndexFromRef(string $ref): int
{
    $letters = strtoupper((string) preg_replace('/[^A-Z]/i', '', $ref));
    $index = 0;
    foreach (str_split($letters) as $letter) {
        $index = $index * 26 + (ord($letter) - 64);
    }

    return $index;
}

function expenseRowIndexFromRef(string $ref): int
{
    return (int) preg_replace('/[^0-9]/', '', $ref);
}

function expenseReadWorkbookComments(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return [];
    }

    try {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbookXml === false || $relsXml === false) {
            return [];
        }

        $workbook = simplexml_load_string($workbookXml);
        $rels = simplexml_load_string($relsXml);
        if (!$workbook || !$rels) {
            return [];
        }

        $targets = [];
        foreach ($rels->Relationship as $relationship) {
            $target = (string) $relationship['Target'];
            $targets[(string) $relationship['Id']] = str_starts_with($target, '/')
                ? ltrim($target, '/')
                : 'xl/' . ltrim($target, '/');
        }

        $workbook->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $commentsBySheet = [];
        foreach ($workbook->sheets->sheet as $sheet) {
            $sheetName = (string) $sheet['name'];
            $relationId = (string) $sheet->attributes('r', true)['id'];
            $sheetPath = $targets[$relationId] ?? '';
            if ($sheetName === '' || $sheetPath === '') {
                continue;
            }

            $sheetDir = dirname($sheetPath);
            $sheetRelsPath = $sheetDir . '/_rels/' . basename($sheetPath) . '.rels';
            $sheetRelsXml = $zip->getFromName($sheetRelsPath);
            if ($sheetRelsXml === false) {
                continue;
            }

            $sheetRels = simplexml_load_string($sheetRelsXml);
            if (!$sheetRels) {
                continue;
            }

            foreach ($sheetRels->Relationship as $relationship) {
                $type = (string) $relationship['Type'];
                if (!str_contains($type, '/comments')) {
                    continue;
                }
                $target = (string) $relationship['Target'];
                $commentPath = expenseNormalizeZipPath(str_starts_with($target, '/')
                    ? ltrim($target, '/')
                    : $sheetDir . '/' . $target);
                $commentXml = $zip->getFromName($commentPath);
                if ($commentXml === false) {
                    continue;
                }
                $commentData = simplexml_load_string($commentXml);
                if (!$commentData) {
                    continue;
                }
                foreach ($commentData->commentList->comment ?? [] as $comment) {
                    $ref = (string) $comment['ref'];
                    $parts = [];
                    foreach ($comment->text->r as $run) {
                        $parts[] = (string) $run->t;
                    }
                    if (!$parts && isset($comment->text->t)) {
                        $parts[] = (string) $comment->text->t;
                    }
                    $text = trim(preg_replace('/\s+/', ' ', implode('', $parts)) ?? '');
                    if ($ref !== '' && $text !== '') {
                        $commentsBySheet[$sheetName][expenseRowIndexFromRef($ref)][expenseColumnIndexFromRef($ref)] = $text;
                    }
                }
            }
        }

        return $commentsBySheet;
    } finally {
        $zip->close();
    }
}

function expenseCommentEntries(string $comment, float $cellAmount, array &$warnings, string $sheetName, int $rowNumber, int $column): array
{
    $comment = trim(preg_replace('/\s+/', ' ', $comment) ?? '');
    if ($comment === '') {
        return [['memo' => null, 'amount' => $cellAmount]];
    }

    $parseText = preg_replace('/(?<=\d),\s+(?=\d)/u', ',', $comment) ?? $comment;
    preg_match_all('/(.+?)\s*[:;]\s*(-?\d[\d,.]*)/u', $parseText, $matches, PREG_SET_ORDER);
    $entries = [];
    foreach ($matches as $match) {
        $memo = trim((string) ($match[1] ?? ''));
        $amount = expenseNormalizeCommentAmount((string) ($match[2] ?? ''));
        if ($memo === '' || $amount === null || $amount <= 0) {
            continue;
        }
        $entries[] = ['memo' => $memo, 'amount' => $amount];
    }

    if (!$entries) {
        return [['memo' => $comment, 'amount' => $cellAmount]];
    }

    $parsedTotal = 0.0;
    foreach ($entries as $entry) {
        $parsedTotal += (float) $entry['amount'];
    }

    if (count($entries) === 1 && abs($parsedTotal - $cellAmount) > 1) {
        $entries[0]['amount'] = $cellAmount;
        return $entries;
    }

    if (abs($parsedTotal - $cellAmount) <= 1) {
        return $entries;
    }

    $warnings[] = sprintf(
        '%s %d행 %s열 댓글 합계(%s)와 셀 금액(%s)이 달라 1건으로 등록했습니다.',
        $sheetName,
        $rowNumber,
        expenseColumnLetters($column),
        number_format($parsedTotal),
        number_format($cellAmount)
    );

    return [['memo' => $comment, 'amount' => $cellAmount]];
}

function expenseDefaultAccountRule(string $accountName): array
{
    $fixedAccounts = ['매월자동이체', '공과금', '대출이자', '보험료', '퇴직금적립'];
    $ignoredAccounts = ['총매출액', '입금', '출금', '식자재', '고기(3)', '프레시원/주류/음료', '신라산채', '기타매입', '인건비'];

    return [
        'expense_type' => in_array($accountName, $fixedAccounts, true) ? 'fixed' : 'general',
        'data_action' => in_array($accountName, $ignoredAccounts, true) ? 'ignore' : 'include',
    ];
}

function expenseAccountFindOrCreate(mysqli $db, string $restaurantName, string $accountName, ?string $sourceName = null): int
{
    ensureExpenseTables($db);
    $restaurantName = trim($restaurantName) !== '' ? trim($restaurantName) : '경주고기';
    $accountName = trim($accountName);
    if ($accountName === '') {
        throw new RuntimeException('경비 계정명이 비어 있습니다.');
    }

    $sourceName = trim((string) ($sourceName ?? $accountName));
    $rule = expenseDefaultAccountRule($accountName);
    $sortOrder = $rule['expense_type'] === 'fixed' ? 200 : 100;

    $stmt = $db->prepare(
        'INSERT INTO app_expense_accounts
            (restaurant_name, account_name, source_name, expense_type, data_action, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE
            source_name = IF(source_name = "", VALUES(source_name), source_name),
            updated_at = CURRENT_TIMESTAMP'
    );
    if (!$stmt) {
        throw new RuntimeException('경비 계정 저장 준비 중 오류가 발생했습니다.');
    }
    $stmt->bind_param('sssssi', $restaurantName, $accountName, $sourceName, $rule['expense_type'], $rule['data_action'], $sortOrder);
    $stmt->execute();
    $stmt->close();

    $select = $db->prepare('SELECT id FROM app_expense_accounts WHERE restaurant_name = ? AND account_name = ? LIMIT 1');
    if (!$select) {
        throw new RuntimeException('경비 계정 조회 준비 중 오류가 발생했습니다.');
    }
    $select->bind_param('ss', $restaurantName, $accountName);
    $select->execute();
    $row = $select->get_result()->fetch_assoc() ?: [];
    $select->close();

    return (int) ($row['id'] ?? 0);
}

function expenseAccountSave(
    mysqli $db,
    int $id,
    string $restaurantName,
    string $accountName,
    string $expenseType,
    string $dataAction,
    ?string $memo,
    int $sortOrder,
    int $isActive
): int {
    ensureExpenseTables($db);
    $restaurantName = trim($restaurantName) !== '' ? trim($restaurantName) : '경주고기';
    $accountName = trim($accountName);
    $expenseType = in_array($expenseType, ['general', 'fixed'], true) ? $expenseType : 'general';
    $dataAction = in_array($dataAction, ['include', 'ignore'], true) ? $dataAction : 'include';
    if ($accountName === '') {
        throw new RuntimeException('계정명을 입력하세요.');
    }

    if ($id > 0) {
        $stmt = $db->prepare(
            'UPDATE app_expense_accounts
             SET restaurant_name = ?, account_name = ?, expense_type = ?, data_action = ?, memo = ?, sort_order = ?, is_active = ?
             WHERE id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('계정 저장 준비 중 오류가 발생했습니다.');
        }
        $stmt->bind_param('sssssiii', $restaurantName, $accountName, $expenseType, $dataAction, $memo, $sortOrder, $isActive, $id);
        $stmt->execute();
        $stmt->close();

        return $id;
    }

    $stmt = $db->prepare(
        'INSERT INTO app_expense_accounts
            (restaurant_name, account_name, source_name, expense_type, data_action, memo, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('계정 등록 준비 중 오류가 발생했습니다.');
    }
    $sourceName = $accountName;
    $stmt->bind_param('ssssssii', $restaurantName, $accountName, $sourceName, $expenseType, $dataAction, $memo, $sortOrder, $isActive);
    $stmt->execute();
    $newId = (int) $db->insert_id;
    $stmt->close();

    return $newId;
}

function expenseAccountDeleteOrDeactivate(mysqli $db, int $id): bool
{
    ensureExpenseTables($db);
    $stmt = $db->prepare('SELECT COUNT(*) AS cnt FROM app_expense_entries WHERE account_id = ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
    $stmt->close();

    if ($count > 0) {
        $update = $db->prepare('UPDATE app_expense_accounts SET is_active = 0 WHERE id = ?');
        if (!$update) {
            return false;
        }
        $update->bind_param('i', $id);
        $update->execute();
        $update->close();
        return true;
    }

    $delete = $db->prepare('DELETE FROM app_expense_accounts WHERE id = ?');
    if (!$delete) {
        return false;
    }
    $delete->bind_param('i', $id);
    $delete->execute();
    $delete->close();

    return true;
}

function expenseEntrySave(
    mysqli $db,
    int $id,
    string $restaurantName,
    string $expenseDate,
    int $accountId,
    float $amount,
    ?string $memo,
    string $sourceType = 'manual',
    ?string $sourceSheet = null,
    ?int $sourceRow = null,
    ?int $sourceColumn = null,
    ?int $createdBy = null,
    int $sourceItem = 0,
    string $allocationPeriod = 'once'
): int {
    ensureExpenseTables($db);
    $restaurantName = trim($restaurantName) !== '' ? trim($restaurantName) : '경주고기';
    $expenseDate = expenseNormalizeDate($expenseDate) ?: date('Y-m-d');
    if ($accountId < 1 || $amount <= 0) {
        throw new RuntimeException('계정과 금액을 확인하세요.');
    }

    $accountStmt = $db->prepare('SELECT account_name, expense_type, data_action FROM app_expense_accounts WHERE id = ? LIMIT 1');
    if (!$accountStmt) {
        throw new RuntimeException('계정 조회 준비 중 오류가 발생했습니다.');
    }
    $accountStmt->bind_param('i', $accountId);
    $accountStmt->execute();
    $account = $accountStmt->get_result()->fetch_assoc() ?: null;
    $accountStmt->close();
    if (!$account) {
        throw new RuntimeException('계정을 찾지 못했습니다.');
    }
    $accountName = (string) $account['account_name'];
    $expenseType = (string) $account['expense_type'];
    $allocationPeriod = $expenseType === 'fixed' ? expenseNormalizeAllocationPeriod($allocationPeriod) : 'once';

    if ($id > 0) {
        $stmt = $db->prepare(
            'UPDATE app_expense_entries
             SET restaurant_name = ?, expense_date = ?, account_id = ?, account_name = ?, expense_type = ?, amount = ?, allocation_period = ?, memo = ?
             WHERE id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('지출 저장 준비 중 오류가 발생했습니다.');
        }
        $stmt->bind_param('ssissdssi', $restaurantName, $expenseDate, $accountId, $accountName, $expenseType, $amount, $allocationPeriod, $memo, $id);
        $stmt->execute();
        $stmt->close();
        return $id;
    }

    $stmt = $db->prepare(
        'INSERT INTO app_expense_entries
            (restaurant_name, expense_date, account_id, account_name, expense_type, amount, allocation_period, memo,
             source_type, source_sheet, source_row, source_column, source_item, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            account_id = VALUES(account_id),
            account_name = VALUES(account_name),
            expense_type = VALUES(expense_type),
            amount = VALUES(amount),
            allocation_period = VALUES(allocation_period),
            memo = VALUES(memo),
            updated_at = CURRENT_TIMESTAMP'
    );
    if (!$stmt) {
        throw new RuntimeException('지출 등록 준비 중 오류가 발생했습니다.');
    }
    $stmt->bind_param(
        'ssissdssssiiii',
        $restaurantName,
        $expenseDate,
        $accountId,
        $accountName,
        $expenseType,
        $amount,
        $allocationPeriod,
        $memo,
        $sourceType,
        $sourceSheet,
        $sourceRow,
        $sourceColumn,
        $sourceItem,
        $createdBy
    );
    $stmt->execute();
    $newId = (int) ($db->insert_id ?: $id);
    $stmt->close();

    return $newId;
}

function expenseImportWorkbook(mysqli $db, string $path, string $restaurantName = '경주고기', ?int $createdBy = null): array
{
    ensureExpenseTables($db);
    $worksheets = productReadXlsxWorksheets($path);
    $commentsBySheet = expenseReadWorkbookComments($path);
    $createdAccounts = 0;
    $imported = 0;
    $ignored = 0;
    $warnings = [];

    $db->begin_transaction();
    try {
        foreach ($worksheets as $worksheet) {
            $sheetName = (string) ($worksheet['sheet_name'] ?? '');
            $rows = is_array($worksheet['rows'] ?? null) ? $worksheet['rows'] : [];
            if (!$rows || !isset($rows[1])) {
                continue;
            }

            $sheetDelete = $db->prepare("DELETE FROM app_expense_entries WHERE restaurant_name = ? AND source_type = 'excel' AND source_sheet = ?");
            if ($sheetDelete) {
                $sheetDelete->bind_param('ss', $restaurantName, $sheetName);
                $sheetDelete->execute();
                $sheetDelete->close();
            }

            $headers = [];
            foreach ($rows[1] as $column => $label) {
                $name = trim((string) $label);
                if ($name === '' || $name === '날짜') {
                    continue;
                }
                $headers[(int) $column] = $name;
                $before = $db->affected_rows;
                expenseAccountFindOrCreate($db, $restaurantName, $name, $name);
                if ($before > 0) {
                    $createdAccounts++;
                }
            }

            foreach ($rows as $rowNumber => $row) {
                if ((int) $rowNumber < 2) {
                    continue;
                }
                $expenseDate = expenseNormalizeDate($row[1] ?? '');
                if ($expenseDate === null) {
                    continue;
                }
                foreach ($headers as $column => $accountName) {
                    $amount = expenseNormalizeAmount($row[$column] ?? null);
                    if ($amount === null || $amount <= 0) {
                        continue;
                    }

                    $accountId = expenseAccountFindOrCreate($db, $restaurantName, $accountName, $accountName);
                    $accountStmt = $db->prepare('SELECT data_action FROM app_expense_accounts WHERE id = ? LIMIT 1');
                    if (!$accountStmt) {
                        continue;
                    }
                    $accountStmt->bind_param('i', $accountId);
                    $accountStmt->execute();
                    $account = $accountStmt->get_result()->fetch_assoc() ?: [];
                    $accountStmt->close();
                    if (($account['data_action'] ?? 'include') !== 'include') {
                        $ignored++;
                    }

                    $comment = (string) ($commentsBySheet[$sheetName][(int) $rowNumber][(int) $column] ?? '');
                    $detailEntries = expenseCommentEntries($comment, $amount, $warnings, $sheetName, (int) $rowNumber, (int) $column);
                    if (($account['data_action'] ?? 'include') !== 'include') {
                        $ignored += max(0, count($detailEntries) - 1);
                    }

                    foreach ($detailEntries as $itemIndex => $detailEntry) {
                        expenseEntrySave(
                            $db,
                            0,
                            $restaurantName,
                            $expenseDate,
                            $accountId,
                            (float) $detailEntry['amount'],
                            $detailEntry['memo'] !== null ? (string) $detailEntry['memo'] : null,
                            'excel',
                            $sheetName,
                            (int) $rowNumber,
                            (int) $column,
                            $createdBy,
                            (int) $itemIndex
                        );
                        $imported++;
                    }
                }
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }

    return [
        'imported_count' => $imported,
        'ignored_count' => $ignored,
        'created_account_count' => $createdAccounts,
        'warnings' => $warnings,
    ];
}

function cashbookMirrorExpense(mysqli $db, int $cashbookId, ?int $createdBy = null): void
{
    ensureExpenseTables($db);

    $delete = $db->prepare("DELETE FROM app_expense_entries WHERE source_type = 'cashbook' AND source_sheet = 'cashbook' AND source_row = ?");
    if ($delete) {
        $delete->bind_param('i', $cashbookId);
        $delete->execute();
        $delete->close();
    }

    $stmt = $db->prepare('SELECT * FROM app_cashbook_entries WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('i', $cashbookId);
    $stmt->execute();
    $cashbook = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    if (!$cashbook) {
        return;
    }

    if ((string) ($cashbook['transaction_type'] ?? '') !== 'out') {
        return;
    }
    $accountId = (int) ($cashbook['account_id'] ?? 0);
    $amount = (float) ($cashbook['amount'] ?? 0);
    if ($accountId < 1 || $amount <= 0) {
        return;
    }

    expenseEntrySave(
        $db,
        0,
        (string) ($cashbook['restaurant_name'] ?? '경주고기'),
        (string) ($cashbook['entry_date'] ?? date('Y-m-d')),
        $accountId,
        $amount,
        (string) ($cashbook['memo'] ?? '') !== '' ? (string) $cashbook['memo'] : null,
        'cashbook',
        'cashbook',
        $cashbookId,
        0,
        $createdBy,
        0,
        (string) ($cashbook['allocation_period'] ?? 'once')
    );
}

function cashbookEntrySave(
    mysqli $db,
    int $id,
    string $restaurantName,
    string $entryDate,
    string $transactionType,
    ?int $accountId,
    float $amount,
    ?string $memo,
    ?int $createdBy = null,
    string $allocationPeriod = 'once'
): int {
    ensureExpenseTables($db);

    $restaurantName = trim($restaurantName) !== '' ? trim($restaurantName) : '경주고기';
    $entryDate = expenseNormalizeDate($entryDate) ?: date('Y-m-d');
    $transactionType = in_array($transactionType, ['in', 'out'], true) ? $transactionType : 'out';
    $accountId = $transactionType === 'out' ? max(0, (int) ($accountId ?? 0)) : 0;
    $amount = round($amount, 2);
    if ($amount <= 0) {
        throw new RuntimeException('금액을 확인하세요.');
    }

    $accountName = null;
    $accountExpenseType = 'general';
    if ($accountId > 0) {
        $accountStmt = $db->prepare('SELECT account_name, expense_type, data_action FROM app_expense_accounts WHERE id = ? LIMIT 1');
        if (!$accountStmt) {
            throw new RuntimeException('계정 조회 준비 중 오류가 발생했습니다.');
        }
        $accountStmt->bind_param('i', $accountId);
        $accountStmt->execute();
        $account = $accountStmt->get_result()->fetch_assoc() ?: null;
        $accountStmt->close();
        if (!$account) {
            throw new RuntimeException('계정을 찾지 못했습니다.');
        }
        $accountName = (string) $account['account_name'];
        $accountExpenseType = (string) ($account['expense_type'] ?? 'general');
    }
    $allocationPeriod = ($transactionType === 'out' && $accountExpenseType === 'fixed')
        ? expenseNormalizeAllocationPeriod($allocationPeriod)
        : 'once';

    $db->begin_transaction();
    try {
        if ($id > 0) {
            $stmt = $db->prepare(
                'UPDATE app_cashbook_entries
                 SET restaurant_name = ?, entry_date = ?, transaction_type = ?, account_id = ?, account_name = ?, amount = ?, allocation_period = ?, memo = ?
                 WHERE id = ?'
            );
            if (!$stmt) {
                throw new RuntimeException('현금출납 저장 준비 중 오류가 발생했습니다.');
            }
            $accountIdValue = $accountId > 0 ? $accountId : null;
            $stmt->bind_param('sssisdssi', $restaurantName, $entryDate, $transactionType, $accountIdValue, $accountName, $amount, $allocationPeriod, $memo, $id);
            $stmt->execute();
            $stmt->close();
            $savedId = $id;
        } else {
            $stmt = $db->prepare(
                'INSERT INTO app_cashbook_entries
                    (restaurant_name, entry_date, transaction_type, account_id, account_name, amount, allocation_period, memo, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            if (!$stmt) {
                throw new RuntimeException('현금출납 등록 준비 중 오류가 발생했습니다.');
            }
            $accountIdValue = $accountId > 0 ? $accountId : null;
            $stmt->bind_param('sssisdssi', $restaurantName, $entryDate, $transactionType, $accountIdValue, $accountName, $amount, $allocationPeriod, $memo, $createdBy);
            $stmt->execute();
            $savedId = (int) $db->insert_id;
            $stmt->close();
        }

        cashbookMirrorExpense($db, $savedId, $createdBy);
        $db->commit();
        return $savedId;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function cashbookEntryDelete(mysqli $db, int $id): bool
{
    ensureExpenseTables($db);
    if ($id < 1) {
        return false;
    }

    $db->begin_transaction();
    try {
        $expenseDelete = $db->prepare("DELETE FROM app_expense_entries WHERE source_type = 'cashbook' AND source_sheet = 'cashbook' AND source_row = ?");
        if ($expenseDelete) {
            $expenseDelete->bind_param('i', $id);
            $expenseDelete->execute();
            $expenseDelete->close();
        }

        $delete = $db->prepare('DELETE FROM app_cashbook_entries WHERE id = ?');
        if (!$delete) {
            throw new RuntimeException('현금출납 삭제 준비 중 오류가 발생했습니다.');
        }
        $delete->bind_param('i', $id);
        $delete->execute();
        $delete->close();
        $db->commit();
        return true;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}
