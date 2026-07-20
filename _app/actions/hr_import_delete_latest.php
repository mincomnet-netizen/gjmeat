<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /?page=excel-imports');
    exit;
}

$currentUser = currentUser();
if (!$currentUser || (int) ($currentUser['role_level'] ?? 0) < 50) {
    $_SESSION['flash_error'] = '직원자료 삭제는 관리자만 사용할 수 있습니다.';
    header('Location: /?page=excel-imports');
    exit;
}

if (!$appDb instanceof mysqli) {
    $_SESSION['flash_error'] = 'DB 연결을 먼저 확인하세요.';
    header('Location: /?page=excel-imports');
    exit;
}

ensureHrWorkTables($appDb);

$batchResult = $appDb->query(
    'SELECT id, original_filename, restaurant_name, period_start, period_end, row_count
     FROM app_hr_import_batches
     ORDER BY imported_at DESC, id DESC
     LIMIT 1'
);
$batch = $batchResult ? $batchResult->fetch_assoc() : null;
if ($batchResult) {
    $batchResult->free();
}

if (!$batch) {
    $_SESSION['flash_error'] = '삭제할 직원자료가 없습니다.';
    header('Location: /?page=excel-imports');
    exit;
}

$batchId = (int) ($batch['id'] ?? 0);
$rowCount = (int) ($batch['row_count'] ?? 0);

$appDb->begin_transaction();
try {
    $stmt = $appDb->prepare('DELETE FROM app_hr_work_records WHERE batch_id = ?');
    if (!$stmt) {
        throw new RuntimeException('직원 근무기록 삭제 준비 중 오류가 발생했습니다.');
    }
    $stmt->bind_param('i', $batchId);
    $stmt->execute();
    $stmt->close();

    $stmt = $appDb->prepare('DELETE FROM app_hr_import_batches WHERE id = ?');
    if (!$stmt) {
        throw new RuntimeException('직원 업로드 묶음 삭제 준비 중 오류가 발생했습니다.');
    }
    $stmt->bind_param('i', $batchId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    if ($deleted < 1) {
        throw new RuntimeException('삭제할 직원 업로드 묶음을 찾지 못했습니다.');
    }

    $appDb->commit();
    $_SESSION['flash_success'] = '직전 직원자료 ' . number_format($rowCount) . '건을 삭제했습니다.';
} catch (Throwable $e) {
    $appDb->rollback();
    $_SESSION['flash_error'] = '직원자료 삭제 중 오류가 발생했습니다: ' . $e->getMessage();
}

header('Location: /?page=excel-imports');
exit;
