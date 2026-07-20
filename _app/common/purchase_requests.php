<?php
declare(strict_types=1);

function ensurePurchaseRequestTables(mysqli $db): void
{
    $setupVersion = 2026070601;
    if (appSetupIsComplete($db, 'purchase_requests_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_purchase_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_name VARCHAR(120) NOT NULL DEFAULT '',
            request_date DATE NOT NULL,
            category VARCHAR(40) NOT NULL DEFAULT '식자재',
            item_name VARCHAR(160) NOT NULL,
            quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
            unit VARCHAR(30) NOT NULL DEFAULT '개',
            desired_date DATE NULL,
            vendor_name VARCHAR(120) NULL,
            estimated_amount DECIMAL(12,0) NOT NULL DEFAULT 0,
            priority VARCHAR(20) NOT NULL DEFAULT 'normal',
            status VARCHAR(20) NOT NULL DEFAULT 'requested',
            memo VARCHAR(500) NULL,
            requested_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_purchase_requests_status_date (status, request_date),
            INDEX idx_purchase_requests_restaurant (restaurant_name),
            INDEX idx_purchase_requests_requested_by (requested_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    appEnsureIndex($db, 'app_purchase_requests', 'idx_purchase_requests_recent', '(request_date, id)');
    appSetupMarkComplete($db, 'purchase_requests_schema', $setupVersion);
}

function purchaseRequestStatusLabels(): array
{
    return [
        'requested' => '신청',
        'approved' => '승인',
        'ordered' => '발주',
        'received' => '입고',
        'canceled' => '취소',
    ];
}

function purchaseRequestPriorityLabels(): array
{
    return [
        'normal' => '일반',
        'urgent' => '긴급',
        'hold' => '보류',
    ];
}
