<?php
declare(strict_types=1);

function excelImportTypeLabels(): array
{
    return [
        'employee' => '직원관련 엑셀',
        'sales' => '판매매출관련 엑셀',
        'expense' => '경비관리 엑셀',
    ];
}

function ensureExcelImportTables(mysqli $db): void
{
    $setupVersion = 2026070601;
    if (appSetupIsComplete($db, 'excel_import_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_excel_import_files (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            import_type VARCHAR(30) NOT NULL,
            original_filename VARCHAR(255) NOT NULL,
            stored_filename VARCHAR(255) NOT NULL,
            stored_path VARCHAR(500) NOT NULL,
            file_size INT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'stored',
            memo VARCHAR(500) NULL,
            imported_by INT UNSIGNED NULL,
            imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_excel_import_type_recent (import_type, imported_at, id),
            INDEX idx_excel_import_recent (imported_at, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    appSetupMarkComplete($db, 'excel_import_schema', $setupVersion);
}

function excelValidateUpload(array $file): ?string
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

function excelStoreUploadedFile(mysqli $db, array $file, string $importType, ?int $importedBy, ?string $memo = null): array
{
    ensureExcelImportTables($db);

    $labels = excelImportTypeLabels();
    if (!isset($labels[$importType]) || $importType === 'employee') {
        return ['ok' => false, 'message' => '저장할 엑셀 구분을 확인하세요.'];
    }

    $error = excelValidateUpload($file);
    if ($error !== null) {
        return ['ok' => false, 'message' => $error];
    }

    $baseDir = dirname(__DIR__, 2) . '/_var/excel_imports/' . date('Ym');
    if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
        return ['ok' => false, 'message' => '엑셀 보관 폴더를 만들 수 없습니다.'];
    }

    $storedFilename = $importType . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.xlsx';
    $storedPath = $baseDir . '/' . $storedFilename;
    if (!move_uploaded_file((string) $file['tmp_name'], $storedPath)) {
        return ['ok' => false, 'message' => '엑셀 파일 저장 중 오류가 발생했습니다.'];
    }

    $originalName = (string) $file['name'];
    $fileSize = (int) $file['size'];
    $status = 'stored';
    $memoValue = $memo !== null && trim($memo) !== '' ? trim($memo) : null;

    $stmt = $db->prepare(
        'INSERT INTO app_excel_import_files
            (import_type, original_filename, stored_filename, stored_path, file_size, status, memo, imported_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        return ['ok' => false, 'message' => '엑셀 업로드 이력 저장 준비 중 오류가 발생했습니다.'];
    }

    $stmt->bind_param(
        'ssssissi',
        $importType,
        $originalName,
        $storedFilename,
        $storedPath,
        $fileSize,
        $status,
        $memoValue,
        $importedBy
    );
    $stmt->execute();
    $savedId = (int) $db->insert_id;
    $stmt->close();

    return [
        'ok' => true,
        'message' => $labels[$importType] . '을 등록했습니다.',
        'id' => $savedId,
    ];
}

function excelPendingImportDir(): string
{
    return dirname(__DIR__, 2) . '/_var/excel_import_previews/' . date('Ym');
}

function excelImportPreviewSessionKey(): string
{
    return 'excel_import_previews';
}

function excelMoveUploadedFileToPreview(array $file, string $importType): array
{
    $baseDir = excelPendingImportDir();
    if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
        return ['ok' => false, 'message' => '엑셀 미리보기 폴더를 만들 수 없습니다.'];
    }

    $token = bin2hex(random_bytes(16));
    $storedFilename = $importType . '_preview_' . date('Ymd_His') . '_' . $token . '.xlsx';
    $storedPath = $baseDir . '/' . $storedFilename;
    if (!move_uploaded_file((string) $file['tmp_name'], $storedPath)) {
        return ['ok' => false, 'message' => '엑셀 미리보기 파일 저장 중 오류가 발생했습니다.'];
    }

    return [
        'ok' => true,
        'token' => $token,
        'stored_filename' => $storedFilename,
        'stored_path' => $storedPath,
    ];
}

function excelBuildGenericPreview(string $path): array
{
    try {
        $workbook = hrReadXlsxWorkbook($path);
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => '엑셀 미리보기 생성 중 오류가 발생했습니다: ' . $e->getMessage()];
    }

    $rows = $workbook['rows'] ?? [];
    if (!is_array($rows) || !$rows) {
        return ['ok' => false, 'message' => '미리보기할 수 있는 엑셀 행이 없습니다.'];
    }

    $nonEmptyRows = [];
    foreach ($rows as $rowNumber => $row) {
        $cells = [];
        for ($column = 1; $column <= 8; $column++) {
            $cells[] = trim((string) ($row[$column] ?? ''));
        }
        if (implode('', $cells) === '') {
            continue;
        }
        $nonEmptyRows[] = [
            'row_number' => (int) $rowNumber,
            'cells' => $cells,
        ];
    }

    if (!$nonEmptyRows) {
        return ['ok' => false, 'message' => '값이 있는 엑셀 행을 찾지 못했습니다.'];
    }

    return [
        'ok' => true,
        'sheet_name' => (string) ($workbook['sheet_name'] ?? 'Sheet1'),
        'row_count' => count($nonEmptyRows),
        'preview_rows' => array_slice($nonEmptyRows, 0, 8),
        'warnings' => ['판매매출/경비 엑셀은 현재 원본 보관 전 미리보기만 지원합니다.'],
    ];
}

function excelStoreFileFromPath(
    mysqli $db,
    string $sourcePath,
    string $originalName,
    int $fileSize,
    string $importType,
    ?int $importedBy,
    ?string $memo = null
): array {
    ensureExcelImportTables($db);

    $labels = excelImportTypeLabels();
    if (!isset($labels[$importType]) || $importType === 'employee') {
        return ['ok' => false, 'message' => '저장할 엑셀 구분을 확인하세요.'];
    }
    if (!is_file($sourcePath)) {
        return ['ok' => false, 'message' => '등록할 엑셀 미리보기 파일을 찾을 수 없습니다.'];
    }

    $baseDir = dirname(__DIR__, 2) . '/_var/excel_imports/' . date('Ym');
    if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
        return ['ok' => false, 'message' => '엑셀 보관 폴더를 만들 수 없습니다.'];
    }

    $storedFilename = $importType . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.xlsx';
    $storedPath = $baseDir . '/' . $storedFilename;
    if (!rename($sourcePath, $storedPath)) {
        return ['ok' => false, 'message' => '엑셀 파일 보관 중 오류가 발생했습니다.'];
    }

    $status = 'stored';
    $memoValue = $memo !== null && trim($memo) !== '' ? trim($memo) : null;
    $stmt = $db->prepare(
        'INSERT INTO app_excel_import_files
            (import_type, original_filename, stored_filename, stored_path, file_size, status, memo, imported_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        return ['ok' => false, 'message' => '엑셀 업로드 이력 저장 준비 중 오류가 발생했습니다.'];
    }

    $stmt->bind_param(
        'ssssissi',
        $importType,
        $originalName,
        $storedFilename,
        $storedPath,
        $fileSize,
        $status,
        $memoValue,
        $importedBy
    );
    $stmt->execute();
    $savedId = (int) $db->insert_id;
    $stmt->close();

    return [
        'ok' => true,
        'message' => $labels[$importType] . '을 등록했습니다.',
        'id' => $savedId,
    ];
}

function excelRemovePreviewFile(?array $preview): void
{
    $path = (string) ($preview['stored_path'] ?? '');
    $baseDir = realpath(dirname(__DIR__, 2) . '/_var/excel_import_previews');
    $realPath = $path !== '' ? realpath($path) : false;
    if ($baseDir && $realPath && str_starts_with($realPath, $baseDir) && is_file($realPath)) {
        @unlink($realPath);
    }
}
