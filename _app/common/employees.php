<?php
declare(strict_types=1);

function ensureEmployeeTables(mysqli $db): void
{
    $setupVersion = 2026070602;
    if (appSetupIsComplete($db, 'employees_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_employees (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            employee_code VARCHAR(40) NOT NULL,
            name VARCHAR(80) NOT NULL,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            department VARCHAR(80) NOT NULL DEFAULT '',
            position_name VARCHAR(80) NOT NULL DEFAULT '',
            employment_type VARCHAR(40) NOT NULL DEFAULT 'part_time',
            linked_user_id INT UNSIGNED NULL,
            phone VARCHAR(40) NULL,
            email VARCHAR(160) NULL,
            birth_date DATE NULL,
            hire_date DATE NULL,
            salary_type VARCHAR(40) NOT NULL DEFAULT 'hourly',
            hourly_wage DECIMAL(12,2) NOT NULL DEFAULT 0,
            weekly_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            daily_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            monthly_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            allowance_name VARCHAR(120) NULL,
            allowance_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            bank_name VARCHAR(80) NULL,
            bank_account_no VARCHAR(120) NULL,
            account_holder VARCHAR(80) NULL,
            address VARCHAR(255) NULL,
            emergency_contact VARCHAR(80) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            memo VARCHAR(500) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_employee_store (employee_code, restaurant_name),
            INDEX idx_employees_name (name),
            INDEX idx_employees_restaurant (restaurant_name),
            INDEX idx_employees_status (status),
            INDEX idx_employees_user (linked_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    ensureEmployeeColumn($db, 'weekly_salary', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER hourly_wage');
    ensureEmployeeColumn($db, 'daily_salary', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER weekly_salary');
    ensureEmployeeColumn($db, 'allowance_name', 'VARCHAR(120) NULL AFTER monthly_salary');
    ensureEmployeeColumn($db, 'allowance_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER allowance_name');
    appEnsureIndex($db, 'app_employees', 'idx_employees_store_order', '(restaurant_name, name, employee_code, id)');

    seedEmployeeCatalog($db);
    ensureHrSettingTables($db);
    appSetupMarkComplete($db, 'employees_schema', $setupVersion);
}

function ensureEmployeeColumn(mysqli $db, string $columnName, string $definition): void
{
    $escapedColumn = $db->real_escape_string($columnName);
    $result = $db->query("SHOW COLUMNS FROM app_employees LIKE '{$escapedColumn}'");
    if ($result && $result->num_rows > 0) {
        $result->free();
        return;
    }
    if ($result) {
        $result->free();
    }

    $db->query("ALTER TABLE app_employees ADD COLUMN {$columnName} {$definition}");
}

function ensureHrSettingColumn(mysqli $db, string $tableName, string $columnName, string $definition): void
{
    $escapedTable = str_replace('`', '``', $tableName);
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

function ensureHrSettingTables(mysqli $db): void
{
    $setupVersion = 2026070604;
    if (appSetupIsComplete($db, 'hr_settings_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_hr_settings (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(80) NOT NULL UNIQUE,
            setting_group VARCHAR(40) NOT NULL,
            label VARCHAR(120) NOT NULL,
            description VARCHAR(500) NULL,
            is_enabled TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_hr_settings_group_sort (setting_group, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_hr_pay_presets (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            preset_name VARCHAR(120) NOT NULL,
            employment_type VARCHAR(40) NOT NULL DEFAULT 'part_time',
            salary_type VARCHAR(40) NOT NULL DEFAULT 'hourly',
            hourly_wage DECIMAL(12,2) NOT NULL DEFAULT 0,
            weekly_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            daily_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            monthly_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            effective_date DATE NOT NULL DEFAULT '2026-01-01',
            allowance_name VARCHAR(120) NULL,
            allowance_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            memo VARCHAR(500) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_hr_pay_presets_active_sort (is_active, sort_order, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    ensureHrSettingColumn($db, 'app_hr_pay_presets', 'effective_date', "DATE NOT NULL DEFAULT '2026-01-01' AFTER monthly_salary");
    appEnsureIndex($db, 'app_hr_pay_presets', 'idx_hr_pay_presets_effective', '(effective_date, is_active, sort_order, id)');

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_hr_allowance_setting_history (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(80) NOT NULL,
            setting_group VARCHAR(40) NOT NULL DEFAULT 'payroll_allowance',
            label VARCHAR(120) NOT NULL,
            is_enabled TINYINT(1) NOT NULL DEFAULT 0,
            effective_date DATE NOT NULL,
            memo VARCHAR(500) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_hr_allowance_setting_effective (setting_key, effective_date),
            INDEX idx_hr_allowance_setting_recent (effective_date, id),
            INDEX idx_hr_allowance_setting_key_date (setting_key, effective_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    seedHrSettings($db);
    seedHrPayPresets($db);
    appSetupMarkComplete($db, 'hr_settings_schema', $setupVersion);
}

function recordHrAllowanceSettingHistory(
    mysqli $db,
    string $settingKey,
    string $settingGroup,
    string $label,
    int $isEnabled,
    string $effectiveDate,
    ?string $memo,
    ?int $createdBy
): void {
    $stmt = $db->prepare(
        'INSERT INTO app_hr_allowance_setting_history
            (setting_key, setting_group, label, is_enabled, effective_date, memo, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            setting_group = VALUES(setting_group),
            label = VALUES(label),
            is_enabled = VALUES(is_enabled),
            memo = VALUES(memo),
            created_by = VALUES(created_by)'
    );
    if (!$stmt) {
        return;
    }

    $stmt->bind_param(
        'sssissi',
        $settingKey,
        $settingGroup,
        $label,
        $isEnabled,
        $effectiveDate,
        $memo,
        $createdBy
    );
    $stmt->execute();
    $stmt->close();
}

function ensureHrWorkTables(mysqli $db): void
{
    $setupVersion = 2026070602;
    if (appSetupIsComplete($db, 'hr_work_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_hr_import_batches (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            original_filename VARCHAR(255) NOT NULL,
            source_sheet VARCHAR(120) NULL,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            period_start DATE NULL,
            period_end DATE NULL,
            row_count INT UNSIGNED NOT NULL DEFAULT 0,
            imported_by INT UNSIGNED NULL,
            imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_hr_import_recent (imported_at, id),
            INDEX idx_hr_import_period (period_start, period_end, restaurant_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_hr_work_records (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            batch_id INT UNSIGNED NOT NULL,
            row_number INT UNSIGNED NOT NULL,
            employee_code VARCHAR(40) NOT NULL DEFAULT '',
            employee_name VARCHAR(80) NOT NULL DEFAULT '',
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            job_name VARCHAR(80) NOT NULL DEFAULT '',
            work_date DATE NULL,
            weekday_name VARCHAR(20) NULL,
            work_type VARCHAR(80) NULL,
            schedule_template VARCHAR(120) NULL,
            scheduled_start_at DATETIME NULL,
            scheduled_end_at DATETIME NULL,
            clock_in_at DATETIME NULL,
            rounded_clock_in_at DATETIME NULL,
            clock_out_at DATETIME NULL,
            rounded_clock_out_at DATETIME NULL,
            clock_break_minutes INT NOT NULL DEFAULT 0,
            auto_break_minutes INT NOT NULL DEFAULT 0,
            total_break_minutes INT NOT NULL DEFAULT 0,
            rounded_break_minutes INT NOT NULL DEFAULT 0,
            total_minutes INT NOT NULL DEFAULT 0,
            rounded_total_minutes INT NOT NULL DEFAULT 0,
            work_note VARCHAR(500) NULL,
            hourly_wage DECIMAL(12,2) NOT NULL DEFAULT 0,
            base_pay DECIMAL(12,2) NOT NULL DEFAULT 0,
            contractual_hours DECIMAL(10,2) NOT NULL DEFAULT 0,
            contractual_weekdays VARCHAR(120) NULL,
            contractual_days DECIMAL(10,2) NOT NULL DEFAULT 0,
            overtime_minutes INT NOT NULL DEFAULT 0,
            night_minutes INT NOT NULL DEFAULT 0,
            holiday_minutes INT NOT NULL DEFAULT 0,
            overtime_pay DECIMAL(12,2) NOT NULL DEFAULT 0,
            night_pay DECIMAL(12,2) NOT NULL DEFAULT 0,
            holiday_pay DECIMAL(12,2) NOT NULL DEFAULT 0,
            extra_allowance DECIMAL(12,2) NOT NULL DEFAULT 0,
            total_pay DECIMAL(12,2) NOT NULL DEFAULT 0,
            raw_payload LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_hr_work_batch_date (batch_id, work_date, id),
            INDEX idx_hr_work_employee (employee_code, restaurant_name, work_date),
            CONSTRAINT fk_hr_work_batch FOREIGN KEY (batch_id) REFERENCES app_hr_import_batches(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    appEnsureIndex($db, 'app_hr_work_records', 'idx_hr_work_date_restaurant', '(work_date, restaurant_name, id)');

    appSetupMarkComplete($db, 'hr_work_schema', $setupVersion);
}

function hrExcelRequiredHeaders(): array
{
    return [
        1 => '사원번호',
        2 => '이름',
        3 => '지점',
        5 => '날짜',
        9 => '근무일정시작시간',
        10 => '근무일정종료시간',
        11 => '출근시간',
        13 => '퇴근시간',
        22 => '시급',
        34 => '총급여',
    ];
}

function hrNormalizeHeader(string $value): string
{
    return preg_replace('/[^가-힣A-Za-z0-9]/u', '', $value) ?: '';
}

function hrValidateExcelUpload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return '엑셀 파일을 선택하세요.';
    }
    if ((int) ($file['size'] ?? 0) < 1) {
        return '빈 파일은 업로드할 수 없습니다.';
    }
    if ((int) ($file['size'] ?? 0) > 10 * 1024 * 1024) {
        return '엑셀 파일은 10MB 이하로 업로드하세요.';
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

function hrPreviewExcelFile(string $path): array
{
    try {
        $workbook = hrReadXlsxWorkbook($path);
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => '엑셀 미리보기 생성 중 오류가 발생했습니다: ' . $e->getMessage()];
    }

    $sheetName = (string) ($workbook['sheet_name'] ?? 'Sheet1');
    $rows = $workbook['rows'] ?? [];
    if (!is_array($rows) || count($rows) < 5) {
        return ['ok' => false, 'message' => '가져올 수 있는 근무 데이터가 없습니다.'];
    }

    $headers = $rows[3] ?? [];
    foreach (hrExcelRequiredHeaders() as $column => $expected) {
        $actual = hrNormalizeHeader((string) ($headers[$column] ?? ''));
        if (mb_strpos($actual, $expected) === false) {
            return ['ok' => false, 'message' => "{$column}번째 열 헤더를 확인하세요. 필요한 항목: {$expected}"];
        }
    }

    $restaurantName = trim((string) ($rows[1][1] ?? ''));
    $period = hrParseImportPeriod((string) ($rows[2][1] ?? ''));
    $records = [];
    $missingDateCount = 0;
    foreach ($rows as $rowNumber => $row) {
        if ($rowNumber < 5) {
            continue;
        }

        $employeeCode = trim((string) ($row[1] ?? ''));
        $employeeName = trim((string) ($row[2] ?? ''));
        if ($employeeCode === '' || $employeeName === '') {
            continue;
        }

        $workDateTime = hrNormalizeDateTime($row[5] ?? null);
        if (!$workDateTime) {
            $missingDateCount++;
        }
        $record = [
            'row_number' => (int) $rowNumber,
            'employee_code' => $employeeCode,
            'employee_name' => $employeeName,
            'restaurant_name' => trim((string) ($row[3] ?? $restaurantName)),
            'work_date' => $workDateTime ? substr($workDateTime, 0, 10) : null,
            'scheduled_start_at' => hrNormalizeDateTime($row[9] ?? null),
            'scheduled_end_at' => hrNormalizeDateTime($row[10] ?? null),
            'clock_in_at' => hrNormalizeDateTime($row[11] ?? null),
            'clock_out_at' => hrNormalizeDateTime($row[13] ?? null),
            'total_minutes' => hrDurationMinutes($row[19] ?? null),
            'rounded_total_minutes' => hrDurationMinutes($row[20] ?? null),
            'hourly_wage' => hrNumber($row[22] ?? null),
            'base_pay' => hrNumber($row[23] ?? null),
            'total_pay' => hrNumber($row[34] ?? null),
        ];
        $records[] = hrCompletePayrollValues($record);
    }

    if (!$records) {
        return ['ok' => false, 'message' => '사원번호와 이름이 있는 근무 행을 찾지 못했습니다.'];
    }

    $restaurantName = $restaurantName !== '' ? $restaurantName : (string) ($records[0]['restaurant_name'] ?? '');
    $workDates = array_values(array_filter(array_column($records, 'work_date')));
    $periodStart = $period['start'] ?? ($workDates ? min($workDates) : null);
    $periodEnd = $period['end'] ?? ($workDates ? max($workDates) : null);
    $employeeCodes = [];
    $totalMinutes = 0;
    $totalPay = 0.0;
    foreach ($records as $record) {
        $employeeCodes[(string) $record['employee_code']] = true;
        $totalMinutes += (int) (($record['rounded_total_minutes'] ?? 0) ?: ($record['total_minutes'] ?? 0));
        $totalPay += (float) ($record['total_pay'] ?? 0);
    }

    $warnings = [];
    if ($missingDateCount > 0) {
        $warnings[] = '근무일을 읽지 못한 행 ' . number_format($missingDateCount) . '건이 있습니다.';
    }

    return [
        'ok' => true,
        'sheet_name' => $sheetName,
        'restaurant_name' => $restaurantName,
        'period_start' => $periodStart,
        'period_end' => $periodEnd,
        'row_count' => count($records),
        'employee_count' => count($employeeCodes),
        'total_minutes' => $totalMinutes,
        'total_pay' => $totalPay,
        'preview_rows' => array_slice($records, 0, 8),
        'warnings' => $warnings,
    ];
}

function hrImportExcelFile(mysqli $db, string $path, string $originalName, ?int $importedBy = null, bool $replaceSamePeriod = true): array
{
    ensureEmployeeTables($db);
    ensureHrWorkTables($db);

    $workbook = hrReadXlsxWorkbook($path);
    $sheetName = (string) ($workbook['sheet_name'] ?? 'Sheet1');
    $rows = $workbook['rows'] ?? [];
    if (!is_array($rows) || count($rows) < 5) {
        return ['ok' => false, 'message' => '가져올 수 있는 근무 데이터가 없습니다.'];
    }

    $headers = $rows[3] ?? [];
    foreach (hrExcelRequiredHeaders() as $column => $expected) {
        $actual = hrNormalizeHeader((string) ($headers[$column] ?? ''));
        if (mb_strpos($actual, $expected) === false) {
            return ['ok' => false, 'message' => "{$column}번째 열 헤더를 확인하세요. 필요한 항목: {$expected}"];
        }
    }

    $restaurantName = trim((string) ($rows[1][1] ?? ''));
    $period = hrParseImportPeriod((string) ($rows[2][1] ?? ''));
    $records = [];
    foreach ($rows as $rowNumber => $row) {
        if ($rowNumber < 5) {
            continue;
        }

        $employeeCode = trim((string) ($row[1] ?? ''));
        $employeeName = trim((string) ($row[2] ?? ''));
        if ($employeeCode === '' || $employeeName === '') {
            continue;
        }

        $recordRestaurant = trim((string) ($row[3] ?? $restaurantName));
        $workDateTime = hrNormalizeDateTime($row[5] ?? null);
        $records[] = [
            'row_number' => $rowNumber,
            'employee_code' => $employeeCode,
            'employee_name' => $employeeName,
            'restaurant_name' => $recordRestaurant,
            'job_name' => trim((string) ($row[4] ?? '')),
            'work_date' => $workDateTime ? substr($workDateTime, 0, 10) : null,
            'weekday_name' => trim((string) ($row[6] ?? '')),
            'work_type' => trim((string) ($row[7] ?? '')),
            'schedule_template' => trim((string) ($row[8] ?? '')),
            'scheduled_start_at' => hrNormalizeDateTime($row[9] ?? null),
            'scheduled_end_at' => hrNormalizeDateTime($row[10] ?? null),
            'clock_in_at' => hrNormalizeDateTime($row[11] ?? null),
            'rounded_clock_in_at' => hrNormalizeDateTime($row[12] ?? null),
            'clock_out_at' => hrNormalizeDateTime($row[13] ?? null),
            'rounded_clock_out_at' => hrNormalizeDateTime($row[14] ?? null),
            'clock_break_minutes' => hrDurationMinutes($row[15] ?? null),
            'auto_break_minutes' => hrDurationMinutes($row[16] ?? null),
            'total_break_minutes' => hrDurationMinutes($row[17] ?? null),
            'rounded_break_minutes' => hrDurationMinutes($row[18] ?? null),
            'total_minutes' => hrDurationMinutes($row[19] ?? null),
            'rounded_total_minutes' => hrDurationMinutes($row[20] ?? null),
            'work_note' => trim((string) ($row[21] ?? '')),
            'hourly_wage' => hrNumber($row[22] ?? null),
            'base_pay' => hrNumber($row[23] ?? null),
            'contractual_hours' => hrNumber($row[24] ?? null),
            'contractual_weekdays' => trim((string) ($row[25] ?? '')),
            'contractual_days' => hrNumber($row[26] ?? null),
            'overtime_minutes' => hrDurationMinutes($row[27] ?? null),
            'night_minutes' => hrDurationMinutes($row[28] ?? null),
            'holiday_minutes' => hrDurationMinutes($row[29] ?? null),
            'overtime_pay' => hrNumber($row[30] ?? null),
            'night_pay' => hrNumber($row[31] ?? null),
            'holiday_pay' => hrNumber($row[32] ?? null),
            'extra_allowance' => hrNumber($row[33] ?? null),
            'total_pay' => hrNumber($row[34] ?? null),
            'raw_payload' => json_encode($row, JSON_UNESCAPED_UNICODE),
        ];
        $lastIndex = array_key_last($records);
        $records[$lastIndex] = hrCompletePayrollValues($records[$lastIndex]);
    }

    if (!$records) {
        return ['ok' => false, 'message' => '사원번호와 이름이 있는 근무 행을 찾지 못했습니다.'];
    }

    $restaurantName = $restaurantName !== '' ? $restaurantName : (string) ($records[0]['restaurant_name'] ?? '');
    $periodStart = $period['start'] ?? min(array_filter(array_column($records, 'work_date'))) ?: null;
    $periodEnd = $period['end'] ?? max(array_filter(array_column($records, 'work_date'))) ?: null;

    $db->begin_transaction();
    try {
        if ($replaceSamePeriod && $periodStart && $periodEnd) {
            $delete = $db->prepare(
                'DELETE FROM app_hr_import_batches
                 WHERE period_start = ? AND period_end = ? AND restaurant_name = ?'
            );
            if ($delete) {
                $delete->bind_param('sss', $periodStart, $periodEnd, $restaurantName);
                $delete->execute();
                $delete->close();
            }
        }

        $batchStmt = $db->prepare(
            'INSERT INTO app_hr_import_batches
                (original_filename, source_sheet, restaurant_name, period_start, period_end, row_count, imported_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$batchStmt) {
            throw new RuntimeException('업로드 묶음 저장 준비 중 오류가 발생했습니다.');
        }
        $rowCount = count($records);
        $batchStmt->bind_param('sssssii', $originalName, $sheetName, $restaurantName, $periodStart, $periodEnd, $rowCount, $importedBy);
        $batchStmt->execute();
        $batchId = (int) $db->insert_id;
        $batchStmt->close();

        hrSyncImportedEmployees($db, $records, $periodStart, $importedBy);
        hrInsertImportedRecords($db, $batchId, $records);
        $db->commit();

        return [
            'ok' => true,
            'message' => number_format($rowCount) . '건의 근무 데이터를 등록했습니다.',
            'batch_id' => $batchId,
            'row_count' => $rowCount,
        ];
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => '엑셀 등록 중 오류가 발생했습니다: ' . $e->getMessage()];
    }
}

function hrCompletePayrollValues(array $record, bool $forceRecalculate = false): array
{
    $hourlyWage = (float) ($record['hourly_wage'] ?? 0);
    $workMinutes = (int) (($record['rounded_total_minutes'] ?? 0) ?: ($record['total_minutes'] ?? 0));
    if ($workMinutes <= 0) {
        $startAt = (string) (($record['rounded_clock_in_at'] ?? null) ?: ($record['clock_in_at'] ?? ''));
        $endAt = (string) (($record['rounded_clock_out_at'] ?? null) ?: ($record['clock_out_at'] ?? ''));
        $breakMinutes = (int) (($record['rounded_break_minutes'] ?? 0) ?: ($record['total_break_minutes'] ?? 0));
        $workMinutes = max(0, hrMinutesBetween($startAt, $endAt) - $breakMinutes);
        if ($workMinutes > 0) {
            $record['rounded_total_minutes'] = $workMinutes;
        }
    }

    if (($forceRecalculate || (float) ($record['base_pay'] ?? 0) <= 0) && $hourlyWage > 0 && $workMinutes > 0) {
        $record['base_pay'] = round(($workMinutes / 60) * $hourlyWage);
    }

    $computedAllowance =
        (float) ($record['overtime_pay'] ?? 0)
        + (float) ($record['night_pay'] ?? 0)
        + (float) ($record['holiday_pay'] ?? 0)
        + (float) ($record['extra_allowance'] ?? 0);

    if ($forceRecalculate || (float) ($record['total_pay'] ?? 0) <= 0) {
        $record['total_pay'] = (float) ($record['base_pay'] ?? 0) + $computedAllowance;
    }

    return $record;
}

function hrApplyEffectivePayHistory(mysqli $db, array $record): array
{
    $employeeCode = trim((string) ($record['employee_code'] ?? ''));
    $restaurantName = trim((string) ($record['restaurant_name'] ?? ''));
    $workDate = trim((string) ($record['work_date'] ?? ''));
    if ($employeeCode === '' || $restaurantName === '' || $workDate === '') {
        return hrCompletePayrollValues($record);
    }

    if (function_exists('ensureCostHistoryTables')) {
        ensureCostHistoryTables($db);
    }

    $stmt = $db->prepare(
        'SELECT h.salary_type, h.hourly_wage, h.weekly_salary, h.daily_salary, h.monthly_salary
         FROM app_employees e
         INNER JOIN app_employee_pay_history h ON h.employee_id = e.id
         WHERE e.employee_code = ?
           AND e.restaurant_name = ?
           AND h.effective_date <= ?
         ORDER BY h.effective_date DESC, h.id DESC
         LIMIT 1'
    );
    if (!$stmt) {
        return hrCompletePayrollValues($record);
    }

    $stmt->bind_param('sss', $employeeCode, $restaurantName, $workDate);
    $stmt->execute();
    $history = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    if (!$history) {
        return hrCompletePayrollValues($record);
    }

    $previousHourlyWage = (float) ($record['hourly_wage'] ?? 0);
    $effectiveHourlyWage = (float) ($history['hourly_wage'] ?? $record['hourly_wage'] ?? 0);
    if ($previousHourlyWage > 0 && $effectiveHourlyWage > 0 && abs($previousHourlyWage - $effectiveHourlyWage) > 0.001) {
        $ratio = $effectiveHourlyWage / $previousHourlyWage;
        foreach (['overtime_pay', 'night_pay', 'holiday_pay'] as $payKey) {
            if ((float) ($record[$payKey] ?? 0) > 0) {
                $record[$payKey] = round((float) $record[$payKey] * $ratio);
            }
        }
    }

    $record['hourly_wage'] = $effectiveHourlyWage;
    $record['salary_type'] = (string) ($history['salary_type'] ?? ($record['salary_type'] ?? 'hourly'));
    $record['weekly_salary'] = (float) ($history['weekly_salary'] ?? 0);
    $record['daily_salary'] = (float) ($history['daily_salary'] ?? 0);
    $record['monthly_salary'] = (float) ($history['monthly_salary'] ?? 0);

    return hrCompletePayrollValues($record, true);
}

function hrMinutesBetween(string $startAt, string $endAt): int
{
    if ($startAt === '' || $endAt === '') {
        return 0;
    }
    $start = strtotime($startAt);
    $end = strtotime($endAt);
    if (!$start || !$end) {
        return 0;
    }
    if ($end < $start) {
        $end += 86400;
    }
    return (int) max(0, round(($end - $start) / 60));
}

function hrInsertImportedRecords(mysqli $db, int $batchId, array $records): void
{
    $stmt = $db->prepare(
        'INSERT INTO app_hr_work_records
            (batch_id, row_number, employee_code, employee_name, restaurant_name, job_name, work_date, weekday_name,
             work_type, schedule_template, scheduled_start_at, scheduled_end_at, clock_in_at, rounded_clock_in_at,
             clock_out_at, rounded_clock_out_at, clock_break_minutes, auto_break_minutes, total_break_minutes,
             rounded_break_minutes, total_minutes, rounded_total_minutes, work_note, hourly_wage, base_pay,
             contractual_hours, contractual_weekdays, contractual_days, overtime_minutes, night_minutes, holiday_minutes,
             overtime_pay, night_pay, holiday_pay, extra_allowance, total_pay, raw_payload)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('근무 기록 저장 준비 중 오류가 발생했습니다.');
    }

    foreach ($records as $record) {
        $record = hrApplyEffectivePayHistory($db, $record);
        $rowNumber = (int) $record['row_number'];
        $employeeCode = (string) $record['employee_code'];
        $employeeName = (string) $record['employee_name'];
        $restaurantName = (string) $record['restaurant_name'];
        $jobName = (string) $record['job_name'];
        $workDate = $record['work_date'];
        $weekdayName = $record['weekday_name'] !== '' ? (string) $record['weekday_name'] : null;
        $workType = $record['work_type'] !== '' ? (string) $record['work_type'] : null;
        $scheduleTemplate = $record['schedule_template'] !== '' ? (string) $record['schedule_template'] : null;
        $scheduledStartAt = $record['scheduled_start_at'];
        $scheduledEndAt = $record['scheduled_end_at'];
        $clockInAt = $record['clock_in_at'];
        $roundedClockInAt = $record['rounded_clock_in_at'];
        $clockOutAt = $record['clock_out_at'];
        $roundedClockOutAt = $record['rounded_clock_out_at'];
        $clockBreakMinutes = (int) $record['clock_break_minutes'];
        $autoBreakMinutes = (int) $record['auto_break_minutes'];
        $totalBreakMinutes = (int) $record['total_break_minutes'];
        $roundedBreakMinutes = (int) $record['rounded_break_minutes'];
        $totalMinutes = (int) $record['total_minutes'];
        $roundedTotalMinutes = (int) $record['rounded_total_minutes'];
        $workNote = $record['work_note'] !== '' ? (string) $record['work_note'] : null;
        $hourlyWage = (float) $record['hourly_wage'];
        $basePay = (float) $record['base_pay'];
        $contractualHours = (float) $record['contractual_hours'];
        $contractualWeekdays = $record['contractual_weekdays'] !== '' ? (string) $record['contractual_weekdays'] : null;
        $contractualDays = (float) $record['contractual_days'];
        $overtimeMinutes = (int) $record['overtime_minutes'];
        $nightMinutes = (int) $record['night_minutes'];
        $holidayMinutes = (int) $record['holiday_minutes'];
        $overtimePay = (float) $record['overtime_pay'];
        $nightPay = (float) $record['night_pay'];
        $holidayPay = (float) $record['holiday_pay'];
        $extraAllowance = (float) $record['extra_allowance'];
        $totalPay = (float) $record['total_pay'];
        $rawPayload = (string) $record['raw_payload'];

        $stmt->bind_param(
            'iissssssssssssssiiiiiisdddsdiiiddddds',
            $batchId,
            $rowNumber,
            $employeeCode,
            $employeeName,
            $restaurantName,
            $jobName,
            $workDate,
            $weekdayName,
            $workType,
            $scheduleTemplate,
            $scheduledStartAt,
            $scheduledEndAt,
            $clockInAt,
            $roundedClockInAt,
            $clockOutAt,
            $roundedClockOutAt,
            $clockBreakMinutes,
            $autoBreakMinutes,
            $totalBreakMinutes,
            $roundedBreakMinutes,
            $totalMinutes,
            $roundedTotalMinutes,
            $workNote,
            $hourlyWage,
            $basePay,
            $contractualHours,
            $contractualWeekdays,
            $contractualDays,
            $overtimeMinutes,
            $nightMinutes,
            $holidayMinutes,
            $overtimePay,
            $nightPay,
            $holidayPay,
            $extraAllowance,
            $totalPay,
            $rawPayload
        );
        $stmt->execute();
    }
    $stmt->close();
}

function hrSyncImportedEmployees(mysqli $db, array $records, ?string $effectiveDate, ?int $createdBy): void
{
    $summaries = [];
    foreach ($records as $record) {
        $key = (string) $record['employee_code'] . '|' . (string) $record['restaurant_name'];
        if (!isset($summaries[$key])) {
            $summaries[$key] = [
                'employee_code' => (string) $record['employee_code'],
                'employee_name' => (string) $record['employee_name'],
                'restaurant_name' => (string) $record['restaurant_name'],
                'job_name' => (string) ($record['job_name'] ?? ''),
                'hourly_wage' => 0.0,
                'allowance_name' => null,
                'allowance_amount' => 0.0,
                'has_pay_change_source' => false,
            ];
        }

        $hourlyWage = (float) ($record['hourly_wage'] ?? 0);
        if ($hourlyWage > 0) {
            $summaries[$key]['hourly_wage'] = $hourlyWage;
            $summaries[$key]['has_pay_change_source'] = true;
        }

        $extraAllowance = (float) ($record['extra_allowance'] ?? 0);
        if ($extraAllowance > 0) {
            $summaries[$key]['allowance_name'] = '엑셀 추가수당';
            $summaries[$key]['allowance_amount'] += $extraAllowance;
            $summaries[$key]['has_pay_change_source'] = true;
        }
    }

    $stmt = $db->prepare(
        'INSERT INTO app_employees
            (employee_code, name, restaurant_name, position_name, employment_type, salary_type,
             hourly_wage, allowance_name, allowance_amount, status, memo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            position_name = IF(position_name = "", VALUES(position_name), position_name),
            hourly_wage = IF(VALUES(hourly_wage) > 0, VALUES(hourly_wage), hourly_wage),
            allowance_name = IF(VALUES(allowance_amount) > 0, VALUES(allowance_name), allowance_name),
            allowance_amount = IF(VALUES(allowance_amount) > 0, VALUES(allowance_amount), allowance_amount),
            status = IF(status = "pending", "active", status)'
    );
    if (!$stmt) {
        return;
    }

    foreach ($summaries as $summary) {
        $employeeCode = (string) $summary['employee_code'];
        $employeeName = (string) $summary['employee_name'];
        $restaurantName = (string) $summary['restaurant_name'];
        $jobName = (string) $summary['job_name'];
        $employmentType = 'part_time';
        $salaryType = 'hourly';
        $hourlyWage = (float) $summary['hourly_wage'];
        $allowanceNameValue = $summary['allowance_name'] !== null ? (string) $summary['allowance_name'] : null;
        $allowanceAmount = (float) $summary['allowance_amount'];
        $status = 'active';
        $memo = '엑셀 인건비 업로드 자동 등록';
        $stmt->bind_param(
            'ssssssdsdss',
            $employeeCode,
            $employeeName,
            $restaurantName,
            $jobName,
            $employmentType,
            $salaryType,
            $hourlyWage,
            $allowanceNameValue,
            $allowanceAmount,
            $status,
            $memo
        );
        $stmt->execute();
    }
    $stmt->close();

    if (!$effectiveDate) {
        return;
    }

    $employeeStmt = $db->prepare(
        'SELECT id, employee_code, name, restaurant_name, salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary,
                allowance_name, allowance_amount
         FROM app_employees
         WHERE employee_code = ? AND restaurant_name = ?
         LIMIT 1'
    );
    if (!$employeeStmt) {
        return;
    }

    $historyStmt = $db->prepare(
        'SELECT salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary, allowance_name, allowance_amount
         FROM app_employee_pay_history
         WHERE employee_id = ?
           AND effective_date <= ?
         ORDER BY effective_date DESC, id DESC
         LIMIT 1'
    );
    if (!$historyStmt) {
        $employeeStmt->close();
        return;
    }

    foreach ($summaries as $summary) {
        if (empty($summary['has_pay_change_source'])) {
            continue;
        }

        $employeeCode = (string) $summary['employee_code'];
        $restaurantName = (string) $summary['restaurant_name'];
        $employeeStmt->bind_param('ss', $employeeCode, $restaurantName);
        $employeeStmt->execute();
        $employee = $employeeStmt->get_result()->fetch_assoc();
        if (!$employee) {
            continue;
        }

        $employeeId = (int) $employee['id'];
        $historyStmt->bind_param('is', $employeeId, $effectiveDate);
        $historyStmt->execute();
        $latestHistory = $historyStmt->get_result()->fetch_assoc() ?: null;

        $currentAllowanceName = (string) ($employee['allowance_name'] ?? '');
        $currentAllowanceAmount = (float) ($employee['allowance_amount'] ?? 0);
        $hasChanged = !$latestHistory;
        if ($latestHistory) {
            $hasChanged = (string) ($latestHistory['salary_type'] ?? '') !== (string) $employee['salary_type']
                || abs((float) ($latestHistory['hourly_wage'] ?? 0) - (float) $employee['hourly_wage']) > 0.009
                || abs((float) ($latestHistory['weekly_salary'] ?? 0) - (float) $employee['weekly_salary']) > 0.009
                || abs((float) ($latestHistory['daily_salary'] ?? 0) - (float) $employee['daily_salary']) > 0.009
                || abs((float) ($latestHistory['monthly_salary'] ?? 0) - (float) $employee['monthly_salary']) > 0.009
                || (string) ($latestHistory['allowance_name'] ?? '') !== $currentAllowanceName
                || abs((float) ($latestHistory['allowance_amount'] ?? 0) - $currentAllowanceAmount) > 0.009;
        }

        if (!$hasChanged) {
            continue;
        }

        saveEmployeePayHistory(
            $db,
            $employeeId,
            (string) $employee['employee_code'],
            (string) $employee['name'],
            (string) $employee['restaurant_name'],
            (string) $employee['salary_type'],
            (float) $employee['hourly_wage'],
            (float) $employee['weekly_salary'],
            (float) $employee['daily_salary'],
            (float) $employee['monthly_salary'],
            $effectiveDate,
            '엑셀 인건비 업로드 기준값 변경',
            $createdBy,
            $currentAllowanceName !== '' ? $currentAllowanceName : null,
            $currentAllowanceAmount
        );
    }
    $historyStmt->close();
    $employeeStmt->close();
}

function hrReadXlsxWorkbook(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('엑셀 파일을 열 수 없습니다.');
    }

    try {
        $sharedStrings = hrReadSharedStrings($zip);
        $styles = hrReadXlsxStyles($zip);
        $sheetPath = hrFirstWorksheetPath($zip);
        $sheetXml = $zip->getFromName($sheetPath);
        if ($sheetXml === false) {
            throw new RuntimeException('첫 번째 시트를 읽을 수 없습니다.');
        }

        $sheet = simplexml_load_string($sheetXml);
        if (!$sheet) {
            throw new RuntimeException('시트 XML을 읽을 수 없습니다.');
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $xmlRow) {
            $rowIndex = (int) $xmlRow['r'];
            $rows[$rowIndex] = [];
            foreach ($xmlRow->c as $cell) {
                $ref = (string) $cell['r'];
                $column = hrColumnIndex($ref);
                if ($column < 1) {
                    continue;
                }
                $rows[$rowIndex][$column] = hrCellValue($cell, $sharedStrings, $styles);
            }
        }

        return [
            'sheet_name' => hrFirstWorksheetName($zip),
            'rows' => $rows,
        ];
    } finally {
        $zip->close();
    }
}

function hrReadSharedStrings(ZipArchive $zip): array
{
    $xml = $zip->getFromName('xl/sharedStrings.xml');
    if ($xml === false) {
        return [];
    }
    $shared = simplexml_load_string($xml);
    if (!$shared) {
        return [];
    }

    $strings = [];
    foreach ($shared->si as $si) {
        if (isset($si->t)) {
            $strings[] = (string) $si->t;
            continue;
        }
        $text = '';
        foreach ($si->r as $run) {
            $text .= (string) $run->t;
        }
        $strings[] = $text;
    }
    return $strings;
}

function hrReadXlsxStyles(ZipArchive $zip): array
{
    $xml = $zip->getFromName('xl/styles.xml');
    if ($xml === false) {
        return [];
    }
    $styles = simplexml_load_string($xml);
    if (!$styles) {
        return [];
    }

    $numFormats = [];
    if (isset($styles->numFmts->numFmt)) {
        foreach ($styles->numFmts->numFmt as $numFmt) {
            $numFormats[(int) $numFmt['numFmtId']] = (string) $numFmt['formatCode'];
        }
    }

    $cellStyles = [];
    if (isset($styles->cellXfs->xf)) {
        foreach ($styles->cellXfs->xf as $index => $xf) {
            $numFmtId = (int) $xf['numFmtId'];
            $formatCode = $numFormats[$numFmtId] ?? '';
            $cellStyles[(int) $index] = [
                'numFmtId' => $numFmtId,
                'isDate' => in_array($numFmtId, [14, 15, 16, 17, 22, 45, 46, 47], true)
                    || (bool) preg_match('/[ymdhis]/i', preg_replace('/"[^"]*"/', '', $formatCode)),
            ];
        }
    }

    return $cellStyles;
}

function hrFirstWorksheetPath(ZipArchive $zip): string
{
    $workbookXml = $zip->getFromName('xl/workbook.xml');
    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($workbookXml === false || $relsXml === false) {
        return 'xl/worksheets/sheet1.xml';
    }

    $workbook = simplexml_load_string($workbookXml);
    $rels = simplexml_load_string($relsXml);
    if (!$workbook || !$rels) {
        return 'xl/worksheets/sheet1.xml';
    }

    $workbook->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
    $sheet = $workbook->sheets->sheet[0] ?? null;
    $relationId = $sheet ? (string) $sheet->attributes('r', true)['id'] : '';
    foreach ($rels->Relationship as $relationship) {
        if ((string) $relationship['Id'] === $relationId) {
            $target = (string) $relationship['Target'];
            return str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . ltrim($target, '/');
        }
    }

    return 'xl/worksheets/sheet1.xml';
}

function hrFirstWorksheetName(ZipArchive $zip): string
{
    $workbookXml = $zip->getFromName('xl/workbook.xml');
    if ($workbookXml === false) {
        return 'Sheet1';
    }
    $workbook = simplexml_load_string($workbookXml);
    if (!$workbook || !isset($workbook->sheets->sheet[0])) {
        return 'Sheet1';
    }
    return (string) $workbook->sheets->sheet[0]['name'];
}

function hrColumnIndex(string $cellRef): int
{
    if (!preg_match('/^([A-Z]+)/i', $cellRef, $matches)) {
        return 0;
    }
    $column = 0;
    foreach (str_split(strtoupper($matches[1])) as $letter) {
        $column = $column * 26 + (ord($letter) - 64);
    }
    return $column;
}

function hrCellValue(SimpleXMLElement $cell, array $sharedStrings, array $styles): mixed
{
    $type = (string) $cell['t'];
    $styleIndex = (int) ($cell['s'] ?? 0);
    if ($type === 's') {
        $index = (int) ($cell->v ?? 0);
        return $sharedStrings[$index] ?? '';
    }
    if ($type === 'inlineStr') {
        return (string) ($cell->is->t ?? '');
    }

    $raw = (string) ($cell->v ?? '');
    if ($raw === '') {
        return '';
    }

    $style = $styles[$styleIndex] ?? null;
    if ($style && ($style['isDate'] ?? false) && is_numeric($raw)) {
        return hrExcelSerialToString((float) $raw);
    }

    return $raw;
}

function hrExcelSerialToString(float $serial): string
{
    if ($serial > 0 && $serial < 1) {
        $seconds = (int) round($serial * 86400);
        return sprintf('%d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }
    $seconds = (int) round(($serial - 25569) * 86400);
    return gmdate('Y-m-d H:i:s', $seconds);
}

function hrParseImportPeriod(string $value): array
{
    if (preg_match('/(\d{4})[\/.-](\d{1,2})[\/.-](\d{1,2}).*?(\d{4})[\/.-](\d{1,2})[\/.-](\d{1,2})/', $value, $m)) {
        return [
            'start' => sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]),
            'end' => sprintf('%04d-%02d-%02d', (int) $m[4], (int) $m[5], (int) $m[6]),
        ];
    }
    return [];
}

function hrNormalizeDateTime(mixed $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    if (is_numeric($value) && (float) $value > 20000) {
        return hrExcelSerialToString((float) $value);
    }
    $timestamp = strtotime($value);
    return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
}

function hrDurationMinutes(mixed $value): int
{
    $value = trim((string) $value);
    if ($value === '') {
        return 0;
    }
    if (is_numeric($value)) {
        return (int) round((float) $value * 24 * 60);
    }
    if (preg_match('/^(\d+):(\d{1,2})(?::(\d{1,2}))?$/', $value, $m)) {
        return ((int) $m[1] * 60) + (int) $m[2] + (((int) ($m[3] ?? 0)) >= 30 ? 1 : 0);
    }
    return 0;
}

function hrNumber(mixed $value): float
{
    $value = trim(str_replace([',', '원'], '', (string) $value));
    return is_numeric($value) ? (float) $value : 0.0;
}

function hrFormatMinutes(int|float $minutes): string
{
    $minutes = (int) round((float) $minutes);
    if ($minutes < 1) {
        return '0시간';
    }
    $hours = intdiv($minutes, 60);
    $remain = $minutes % 60;
    return $remain > 0 ? "{$hours}시간 {$remain}분" : "{$hours}시간";
}

function seedHrPayPresets(mysqli $db): void
{
    $result = $db->query('SELECT COUNT(*) AS cnt FROM app_hr_pay_presets');
    $count = (int) ($result ? ($result->fetch_assoc()['cnt'] ?? 0) : 0);
    if ($result) {
        $result->free();
    }
    if ($count > 0) {
        return;
    }

    $rows = [
        ['기본 시급', 'part_time', 'hourly', 13000, 0, 0, 0, '', 0, '기본 아르바이트 시급', 10, 1],
        ['주급 직원', 'part_time', 'weekly', 13000, 0, 0, 0, '주휴수당', 0, '주급 기준 직원', 20, 1],
    ];
    $stmt = $db->prepare(
        'INSERT INTO app_hr_pay_presets
            (preset_name, employment_type, salary_type, hourly_wage, weekly_salary, daily_salary, monthly_salary,
             allowance_name, allowance_amount, memo, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        return;
    }

    foreach ($rows as $row) {
        [$presetName, $employmentType, $salaryType, $hourlyWage, $weeklySalary, $dailySalary, $monthlySalary, $allowanceName, $allowanceAmount, $memo, $sortOrder, $isActive] = $row;
        $stmt->bind_param(
            'sssddddsdsii',
            $presetName,
            $employmentType,
            $salaryType,
            $hourlyWage,
            $weeklySalary,
            $dailySalary,
            $monthlySalary,
            $allowanceName,
            $allowanceAmount,
            $memo,
            $sortOrder,
            $isActive
        );
        $stmt->execute();
    }
    $stmt->close();
}

function seedHrSettings(mysqli $db): void
{
    $stmt = $db->prepare(
        'INSERT INTO app_hr_settings
            (setting_key, setting_group, label, description, is_enabled, sort_order)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            setting_group = VALUES(setting_group),
            label = VALUES(label),
            description = VALUES(description),
            sort_order = VALUES(sort_order)'
    );
    if (!$stmt) {
        return;
    }

    foreach (hrSettingDefinitions() as $setting) {
        $key = (string) $setting['key'];
        $group = (string) $setting['group'];
        $label = (string) $setting['label'];
        $description = (string) $setting['description'];
        $enabled = (int) ($setting['default_enabled'] ?? 0);
        $sortOrder = (int) $setting['sort_order'];
        $stmt->bind_param('ssssii', $key, $group, $label, $description, $enabled, $sortOrder);
        $stmt->execute();
    }
    $stmt->close();
}

function seedEmployeeCatalog(mysqli $db): void
{
    $seedPath = __DIR__ . '/../data/employees_seed_june.php';
    if (!is_file($seedPath)) {
        return;
    }

    $employees = require $seedPath;
    if (!is_array($employees) || !$employees) {
        return;
    }

    $stmt = $db->prepare(
        'INSERT IGNORE INTO app_employees
            (employee_code, name, restaurant_name, position_name, employment_type, salary_type, hourly_wage, status, memo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        return;
    }

    foreach ($employees as $employee) {
        $employeeCode = (string) ($employee['employee_code'] ?? '');
        $name = (string) ($employee['name'] ?? '');
        $restaurantName = (string) ($employee['restaurant_name'] ?? '');
        $positionName = (string) ($employee['position_name'] ?? '');
        $employmentType = (string) ($employee['employment_type'] ?? 'part_time');
        $salaryType = (string) ($employee['salary_type'] ?? 'hourly');
        $hourlyWage = (float) ($employee['hourly_wage'] ?? 0);
        $status = (string) ($employee['status'] ?? 'active');
        $memo = (string) ($employee['memo'] ?? '');

        if ($employeeCode === '' || $name === '') {
            continue;
        }

        $stmt->bind_param(
            'ssssssdss',
            $employeeCode,
            $name,
            $restaurantName,
            $positionName,
            $employmentType,
            $salaryType,
            $hourlyWage,
            $status,
            $memo
        );
        $stmt->execute();
    }
    $stmt->close();
}

function employeeStatusLabels(): array
{
    return [
        'active' => '재직',
        'leave' => '휴직',
        'retired' => '퇴사',
        'pending' => '등록대기',
    ];
}

function employeeTypeLabels(): array
{
    return [
        'part_time' => '파트타임',
        'full_time' => '정직원',
        'contract' => '계약직',
        'manager' => '관리직',
    ];
}

function employeeSalaryTypeLabels(): array
{
    return [
        'hourly' => '시급',
        'weekly' => '주급',
        'daily' => '일급',
        'monthly' => '월급',
    ];
}

function hrSettingGroupLabels(): array
{
    return [
        'employee' => '직원관리',
        'attendance' => '근태관리',
        'schedule' => '근무표관리',
        'payroll' => '급여관리',
        'payroll_allowance' => '수당/공제',
    ];
}

function hrSettingDefinitions(): array
{
    return [
        ['key' => 'employee_department', 'group' => 'employee', 'label' => '부서/파트 사용', 'description' => '홀, 주방, 배달 등 직원 소속 파트를 관리합니다.', 'default_enabled' => 1, 'sort_order' => 10],
        ['key' => 'employee_position', 'group' => 'employee', 'label' => '직급 사용', 'description' => '직원, 매니저, 점장 등 직급 정보를 급여/권한 기준으로 활용합니다.', 'default_enabled' => 1, 'sort_order' => 20],
        ['key' => 'employee_user_link', 'group' => 'employee', 'label' => '회원아이디 연계', 'description' => '관리자 페이지 로그인 계정과 직원을 연결합니다.', 'default_enabled' => 1, 'sort_order' => 30],
        ['key' => 'employee_phone_required', 'group' => 'employee', 'label' => '휴대폰번호 관리', 'description' => '직원 연락처를 기본 인사정보로 관리합니다.', 'default_enabled' => 1, 'sort_order' => 40],
        ['key' => 'employee_bank_account', 'group' => 'employee', 'label' => '계좌정보 관리', 'description' => '은행, 계좌번호, 예금주 정보를 급여 지급에 활용합니다.', 'default_enabled' => 1, 'sort_order' => 50],
        ['key' => 'employee_emergency_contact', 'group' => 'employee', 'label' => '비상연락처 관리', 'description' => '비상연락처와 주소 같은 확장 인사정보를 관리합니다.', 'default_enabled' => 0, 'sort_order' => 60],

        ['key' => 'attendance_clock', 'group' => 'attendance', 'label' => '출퇴근기록 사용', 'description' => '출근/퇴근 시간을 근태와 급여 산정의 원천 데이터로 사용합니다.', 'default_enabled' => 1, 'sort_order' => 110],
        ['key' => 'attendance_break_time', 'group' => 'attendance', 'label' => '휴게시간 적용', 'description' => '근무시간에서 휴게시간을 차감하거나 자동 추가합니다.', 'default_enabled' => 1, 'sort_order' => 120],
        ['key' => 'attendance_late_early', 'group' => 'attendance', 'label' => '지각/조퇴 관리', 'description' => '예정 근무시간 대비 지각, 조퇴, 결근을 집계합니다.', 'default_enabled' => 0, 'sort_order' => 130],
        ['key' => 'attendance_rounding', 'group' => 'attendance', 'label' => '시급계산단위 적용', 'description' => '분 단위 출퇴근 기록을 급여 계산 단위로 반올림/절삭합니다.', 'default_enabled' => 1, 'sort_order' => 140],
        ['key' => 'attendance_overtime', 'group' => 'attendance', 'label' => '연장근로시간 집계', 'description' => '소정근로시간 초과분을 연장근로로 분리합니다.', 'default_enabled' => 0, 'sort_order' => 150],
        ['key' => 'attendance_night_work', 'group' => 'attendance', 'label' => '야간근로시간 집계', 'description' => '야간근로 시간대를 별도로 집계합니다.', 'default_enabled' => 0, 'sort_order' => 160],
        ['key' => 'attendance_holiday_work', 'group' => 'attendance', 'label' => '휴일근로시간 집계', 'description' => '휴무일 또는 법정 휴일 근무 시간을 별도로 집계합니다.', 'default_enabled' => 0, 'sort_order' => 170],

        ['key' => 'schedule_enabled', 'group' => 'schedule', 'label' => '근무표 사용', 'description' => '예정 근무표를 등록하고 실제 근태와 비교합니다.', 'default_enabled' => 0, 'sort_order' => 210],
        ['key' => 'schedule_template', 'group' => 'schedule', 'label' => '근무 템플릿 사용', 'description' => '반복 근무시간과 요일을 템플릿으로 관리합니다.', 'default_enabled' => 0, 'sort_order' => 220],
        ['key' => 'schedule_day_off', 'group' => 'schedule', 'label' => '휴무/대체근무 관리', 'description' => '휴무 신청, 대체근무, 스케줄 변경 이력을 관리합니다.', 'default_enabled' => 0, 'sort_order' => 230],
        ['key' => 'schedule_store_assignment', 'group' => 'schedule', 'label' => '업소별 배치 사용', 'description' => '직원이 여러 업소에서 근무할 때 배치 정보를 관리합니다.', 'default_enabled' => 1, 'sort_order' => 240],

        ['key' => 'payroll_base_pay', 'group' => 'payroll', 'label' => '기본급 지급', 'description' => '현재 운영 기준입니다. 기본급 또는 기본 시급만 지급합니다.', 'default_enabled' => 1, 'sort_order' => 310],
        ['key' => 'payroll_hourly_pay', 'group' => 'payroll', 'label' => '시급 계산', 'description' => '근무시간과 시급을 기준으로 급여를 계산합니다.', 'default_enabled' => 1, 'sort_order' => 320],
        ['key' => 'payroll_weekly_pay', 'group' => 'payroll', 'label' => '주급 계산', 'description' => '주 단위 지급 직원을 기본 급여 기준으로 계산합니다.', 'default_enabled' => 1, 'sort_order' => 330],
        ['key' => 'payroll_daily_pay', 'group' => 'payroll', 'label' => '일급 계산', 'description' => '일급 기준 직원을 별도로 계산합니다.', 'default_enabled' => 0, 'sort_order' => 340],
        ['key' => 'payroll_monthly_pay', 'group' => 'payroll', 'label' => '월급 계산', 'description' => '고정 월급 직원을 별도로 계산합니다.', 'default_enabled' => 0, 'sort_order' => 350],
        ['key' => 'payroll_bank_transfer', 'group' => 'payroll', 'label' => '계좌이체 지급관리', 'description' => '계좌정보를 급여 지급자료에 반영합니다.', 'default_enabled' => 1, 'sort_order' => 360],
        ['key' => 'payroll_statement', 'group' => 'payroll', 'label' => '급여명세서 사용', 'description' => '직원별 지급/공제 내역을 명세서 형태로 출력합니다.', 'default_enabled' => 0, 'sort_order' => 370],

        ['key' => 'allowance_extra', 'group' => 'payroll_allowance', 'label' => '추가수당 사용', 'description' => '식대, 교통비, 성과급 등 임의 수당을 급여에 더합니다.', 'default_enabled' => 0, 'sort_order' => 410],
        ['key' => 'allowance_overtime', 'group' => 'payroll_allowance', 'label' => '연장근로수당 적용', 'description' => '연장근로시간에 별도 수당률을 적용합니다.', 'default_enabled' => 0, 'sort_order' => 420],
        ['key' => 'allowance_night', 'group' => 'payroll_allowance', 'label' => '야간근로수당 적용', 'description' => '야간근로시간에 별도 수당률을 적용합니다.', 'default_enabled' => 0, 'sort_order' => 430],
        ['key' => 'allowance_holiday', 'group' => 'payroll_allowance', 'label' => '휴일수당 적용', 'description' => '휴일근로시간에 별도 수당률을 적용합니다.', 'default_enabled' => 0, 'sort_order' => 440],
        ['key' => 'payroll_deduction', 'group' => 'payroll_allowance', 'label' => '공제항목 사용', 'description' => '세금, 4대보험, 선지급 등 공제항목을 급여에서 차감합니다.', 'default_enabled' => 0, 'sort_order' => 450],
    ];
}
