<?php
declare(strict_types=1);

function ensureCommonCodeTables(mysqli $db): void
{
    $setupVersion = 2026070601;
    if (appSetupIsComplete($db, 'common_codes_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_code_groups (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            group_code VARCHAR(60) NOT NULL UNIQUE,
            group_name VARCHAR(120) NOT NULL,
            description VARCHAR(300) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_codes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            group_id INT UNSIGNED NOT NULL,
            code VARCHAR(60) NOT NULL,
            code_name VARCHAR(120) NOT NULL,
            code_value VARCHAR(160) NULL,
            description VARCHAR(300) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_app_codes_group_code (group_id, code),
            INDEX idx_app_codes_group_sort (group_id, sort_order, id),
            CONSTRAINT fk_app_codes_group_id FOREIGN KEY (group_id) REFERENCES app_code_groups(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    seedCommonCodes($db);
    appSetupMarkComplete($db, 'common_codes_schema', $setupVersion);
}

function seedCommonCodes(mysqli $db): void
{
    $result = $db->query('SELECT COUNT(*) AS cnt FROM app_code_groups');
    $count = (int) ($result ? ($result->fetch_assoc()['cnt'] ?? 0) : 0);
    if ($result) {
        $result->free();
    }
    if ($count > 0) {
        return;
    }

    $groups = [
        'purchase_status' => ['사입 처리상태', '사입신청의 처리 흐름입니다.', 10, [
            ['requested', '요청', '', '검토 대기', 10],
            ['approved', '승인', '', '구매 가능', 20],
            ['ordered', '발주', '', '거래처 발주 완료', 30],
            ['received', '입고', '', '입고 완료', 40],
            ['canceled', '취소', '', '요청 취소', 90],
        ]],
        'purchase_priority' => ['사입 우선순위', '구매 요청의 긴급도를 구분합니다.', 20, [
            ['normal', '일반', '', '일반 요청', 10],
            ['urgent', '긴급', '', '우선 처리', 20],
            ['hold', '보류', '', '보류 요청', 90],
        ]],
        'purchase_category' => ['사입 품목분류', '구매 품목의 기본 분류입니다.', 30, [
            ['meat', '육류', '', '고기류', 10],
            ['vegetable', '야채류', '', '채소 및 곁들임', 20],
            ['liquor', '주류', '', '주류/음료', 30],
            ['consumable', '소모품', '', '일회용품 및 소모품', 40],
            ['kitchen', '주방/비품', '', '주방 비품', 50],
            ['etc', '기타', '', '기타 품목', 90],
        ]],
        'unit' => ['단위', '수량 입력에 사용하는 단위입니다.', 40, [
            ['ea', '개', '', '낱개', 10],
            ['kg', 'kg', '', '킬로그램', 20],
            ['g', 'g', '', '그램', 30],
            ['box', '박스', '', '박스 단위', 40],
            ['bottle', '병', '', '병 단위', 50],
            ['set', '세트', '', '세트 단위', 60],
        ]],
        'payment_method' => ['결제수단', '매출/경비 입력 시 사용하는 결제수단입니다.', 50, [
            ['cash', '현금', '', '현금 결제', 10],
            ['card', '카드', '', '신용/체크카드', 20],
            ['transfer', '계좌이체', '', '계좌 입출금', 30],
            ['easy_pay', '간편결제', '', '간편결제', 40],
        ]],
    ];

    $groupStmt = $db->prepare(
        'INSERT INTO app_code_groups (group_code, group_name, description, sort_order) VALUES (?, ?, ?, ?)'
    );
    $codeStmt = $db->prepare(
        'INSERT INTO app_codes (group_id, code, code_name, code_value, description, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
    );
    if (!$groupStmt || !$codeStmt) {
        return;
    }

    foreach ($groups as $groupCode => $group) {
        [$groupName, $description, $sortOrder, $codes] = $group;
        $groupStmt->bind_param('sssi', $groupCode, $groupName, $description, $sortOrder);
        $groupStmt->execute();
        $groupId = (int) $db->insert_id;

        foreach ($codes as $code) {
            [$codeValue, $codeName, $value, $codeDescription, $codeSort] = $code;
            $codeStmt->bind_param('issssi', $groupId, $codeValue, $codeName, $value, $codeDescription, $codeSort);
            $codeStmt->execute();
        }
    }

    $groupStmt->close();
    $codeStmt->close();
}

function commonCodeOptions(mysqli $db, string $groupCode, bool $activeOnly = true): array
{
    static $cache = [];
    $cacheKey = $groupCode . '|' . (int) $activeOnly;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $sql = "SELECT c.code, c.code_name, c.code_value
            FROM app_code_groups g
            JOIN app_codes c ON c.group_id = g.id
            WHERE g.group_code = ?" . ($activeOnly ? ' AND g.is_active = 1 AND c.is_active = 1' : '') . "
            ORDER BY c.sort_order, c.id";
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('s', $groupCode);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[(string) $row['code']] = (string) $row['code_name'];
    }
    $stmt->close();

    $cache[$cacheKey] = $items;
    return $items;
}
