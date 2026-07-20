<?php
declare(strict_types=1);

function ensureRestaurantTables(mysqli $db): void
{
    $setupVersion = 2026070601;
    if (appSetupIsComplete($db, 'restaurants_schema', $setupVersion)) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_restaurants (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(60) NULL UNIQUE,
            name VARCHAR(120) NOT NULL UNIQUE,
            business_no VARCHAR(40) NULL,
            owner_name VARCHAR(80) NULL,
            phone VARCHAR(40) NULL,
            address VARCHAR(255) NULL,
            memo VARCHAR(500) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            sort_order INT NOT NULL DEFAULT 10,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_app_restaurants_status_sort (status, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query('ALTER TABLE app_restaurants ADD COLUMN business_no VARCHAR(40) NULL AFTER name');
    $db->query('ALTER TABLE app_restaurants ADD COLUMN owner_name VARCHAR(80) NULL AFTER business_no');
    $db->query('ALTER TABLE app_restaurants ADD COLUMN phone VARCHAR(40) NULL AFTER owner_name');
    $db->query('ALTER TABLE app_restaurants ADD COLUMN address VARCHAR(255) NULL AFTER phone');
    $db->query('ALTER TABLE app_restaurants ADD COLUMN memo VARCHAR(500) NULL AFTER address');
    $db->query('ALTER TABLE app_users ADD COLUMN restaurant_id INT UNSIGNED NULL AFTER role_id');
    $db->query('ALTER TABLE app_signup_requests ADD COLUMN restaurant_id INT UNSIGNED NULL AFTER requested_role_code');
    appEnsureIndex($db, 'app_users', 'idx_app_users_restaurant_id', '(restaurant_id)');
    appEnsureIndex($db, 'app_signup_requests', 'idx_signup_requests_status_created', '(status, created_at, id)');
    appEnsureIndex($db, 'app_signup_requests', 'idx_signup_requests_created', '(created_at, id)');
    appEnsureIndex($db, 'app_signup_requests', 'idx_signup_requests_restaurant_id', '(restaurant_id)');

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_restaurant_settings (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            restaurant_id INT UNSIGNED NOT NULL UNIQUE,
            open_time TIME NOT NULL DEFAULT '10:00:00',
            close_time TIME NOT NULL DEFAULT '22:00:00',
            close_deadline_time TIME NOT NULL DEFAULT '23:00:00',
            tax_rate DECIMAL(5,2) NOT NULL DEFAULT 10.00,
            service_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            cash_enabled TINYINT(1) NOT NULL DEFAULT 1,
            card_enabled TINYINT(1) NOT NULL DEFAULT 1,
            transfer_enabled TINYINT(1) NOT NULL DEFAULT 1,
            easy_pay_enabled TINYINT(1) NOT NULL DEFAULT 1,
            delivery_enabled TINYINT(1) NOT NULL DEFAULT 0,
            takeout_enabled TINYINT(1) NOT NULL DEFAULT 1,
            auto_close_enabled TINYINT(1) NOT NULL DEFAULT 0,
            stock_deduct_enabled TINYINT(1) NOT NULL DEFAULT 1,
            memo VARCHAR(500) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_app_restaurant_settings_restaurant_id (restaurant_id),
            CONSTRAINT fk_app_restaurant_settings_restaurant_id
                FOREIGN KEY (restaurant_id) REFERENCES app_restaurants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query("ALTER TABLE app_restaurant_settings ADD COLUMN open_time TIME NOT NULL DEFAULT '10:00:00' AFTER restaurant_id");
    $db->query("ALTER TABLE app_restaurant_settings ADD COLUMN close_time TIME NOT NULL DEFAULT '22:00:00' AFTER open_time");
    $db->query("ALTER TABLE app_restaurant_settings ADD COLUMN close_deadline_time TIME NOT NULL DEFAULT '23:00:00' AFTER close_time");
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN tax_rate DECIMAL(5,2) NOT NULL DEFAULT 10.00 AFTER close_deadline_time');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN service_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER tax_rate');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN cash_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER service_rate');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN card_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER cash_enabled');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN transfer_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER card_enabled');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN easy_pay_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER transfer_enabled');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN delivery_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER easy_pay_enabled');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN takeout_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER delivery_enabled');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN auto_close_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER takeout_enabled');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN stock_deduct_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER auto_close_enabled');
    $db->query('ALTER TABLE app_restaurant_settings ADD COLUMN memo VARCHAR(500) NULL AFTER stock_deduct_enabled');

    $result = $db->query('SELECT COUNT(*) AS cnt FROM app_restaurants');
    $count = (int) ($result ? $result->fetch_assoc()['cnt'] : 0);
    if ($result) {
        $result->free();
    }

    if ($count === 0) {
        $code = 'main';
        $name = '본점';
        $stmt = $db->prepare('INSERT INTO app_restaurants (code, name, sort_order) VALUES (?, ?, 10)');
        $stmt->bind_param('ss', $code, $name);
        $stmt->execute();
        $stmt->close();
    }

    seedRestaurants($db);
    normalizeMainRestaurant($db);
    normalizeChickenRestaurant($db);

    $result = $db->query("SELECT id FROM app_restaurants WHERE status = 'active' ORDER BY sort_order, id LIMIT 1");
    $defaultRestaurantId = (int) ($result ? ($result->fetch_assoc()['id'] ?? 0) : 0);
    if ($result) {
        $result->free();
    }

    if ($defaultRestaurantId > 0) {
        $db->query('UPDATE app_users SET restaurant_id = ' . $defaultRestaurantId . ' WHERE restaurant_id IS NULL OR restaurant_id = 0');
        $db->query('UPDATE app_signup_requests SET restaurant_id = ' . $defaultRestaurantId . ' WHERE restaurant_id IS NULL OR restaurant_id = 0');
    }

    seedRestaurantSettings($db);
    appSetupMarkComplete($db, 'restaurants_schema', $setupVersion);
}

function seedRestaurants(mysqli $db): void
{
    $rows = [
        ['gyeongju_gogi', '경주고기', '', '', '', '', '대형철판 고기 전문 식당', 10],
        ['mexicana', '맥시카나', '', '', '', '', '치킨 전문 식당', 20],
    ];

    $stmt = $db->prepare(
        'INSERT IGNORE INTO app_restaurants
            (code, name, business_no, owner_name, phone, address, memo, sort_order, status)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, "active")'
    );
    if (!$stmt) {
        return;
    }
    foreach ($rows as $row) {
        [$code, $name, $businessNo, $ownerName, $phone, $address, $memo, $sortOrder] = $row;
        $stmt->bind_param('sssssssi', $code, $name, $businessNo, $ownerName, $phone, $address, $memo, $sortOrder);
        $stmt->execute();
    }
    $stmt->close();
}

function normalizeMainRestaurant(mysqli $db): void
{
    $mainId = 0;
    $gyeongjuId = 0;

    $result = $db->query("SELECT id, code, name FROM app_restaurants WHERE code IN ('main', 'gyeongju_gogi') OR name IN ('본점', '경주고기')");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if ((string) $row['code'] === 'main' || (string) $row['name'] === '본점') {
                $mainId = (int) $row['id'];
            }
            if ((string) $row['code'] === 'gyeongju_gogi' || (string) $row['name'] === '경주고기') {
                $gyeongjuId = (int) $row['id'];
            }
        }
        $result->free();
    }

    if ($gyeongjuId < 1 && $mainId > 0) {
        $stmt = $db->prepare(
            "UPDATE app_restaurants
             SET code = 'gyeongju_gogi',
                 name = '경주고기',
                 memo = IF(COALESCE(memo, '') = '', '대형철판 고기 전문 본점', memo),
                 status = 'active',
                 sort_order = 10
             WHERE id = ?"
        );
        if ($stmt) {
            $stmt->bind_param('i', $mainId);
            $stmt->execute();
            $stmt->close();
        }
        return;
    }

    if ($gyeongjuId > 0) {
        $stmt = $db->prepare(
            "UPDATE app_restaurants
             SET code = 'gyeongju_gogi',
                 name = '경주고기',
                 memo = IF(COALESCE(memo, '') = '' OR memo = '대형철판 고기 전문 식당', '대형철판 고기 전문 본점', memo),
                 status = 'active',
                 sort_order = 10
             WHERE id = ?"
        );
        if ($stmt) {
            $stmt->bind_param('i', $gyeongjuId);
            $stmt->execute();
            $stmt->close();
        }
    }

    if ($mainId > 0 && $gyeongjuId > 0 && $mainId !== $gyeongjuId) {
        $stmt = $db->prepare('UPDATE app_users SET restaurant_id = ? WHERE restaurant_id = ?');
        if ($stmt) {
            $stmt->bind_param('ii', $gyeongjuId, $mainId);
            $stmt->execute();
            $stmt->close();
        }

        $stmt = $db->prepare('UPDATE app_signup_requests SET restaurant_id = ? WHERE restaurant_id = ?');
        if ($stmt) {
            $stmt->bind_param('ii', $gyeongjuId, $mainId);
            $stmt->execute();
            $stmt->close();
        }

        $stmt = $db->prepare('DELETE FROM app_restaurants WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('i', $mainId);
            $stmt->execute();
            $stmt->close();
        }
    }
}

function normalizeChickenRestaurant(mysqli $db): void
{
    $pelicanaId = 0;
    $mexicanaId = 0;

    $result = $db->query("SELECT id, code, name FROM app_restaurants WHERE code IN ('pelicana', 'mexicana') OR name IN ('페리카나', '맥시카나')");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if ((string) $row['code'] === 'pelicana' || (string) $row['name'] === '페리카나') {
                $pelicanaId = (int) $row['id'];
            }
            if ((string) $row['code'] === 'mexicana' || (string) $row['name'] === '맥시카나') {
                $mexicanaId = (int) $row['id'];
            }
        }
        $result->free();
    }

    if ($mexicanaId < 1 && $pelicanaId > 0) {
        $stmt = $db->prepare(
            "UPDATE app_restaurants
             SET code = 'mexicana',
                 name = '맥시카나',
                 memo = IF(COALESCE(memo, '') = '' OR memo IN ('치킨 전문 식당', '페리카나'), '치킨 전문 식당', memo),
                 status = 'active',
                 sort_order = 20
             WHERE id = ?"
        );
        if ($stmt) {
            $stmt->bind_param('i', $pelicanaId);
            $stmt->execute();
            $stmt->close();
        }
        return;
    }

    if ($mexicanaId > 0) {
        $stmt = $db->prepare(
            "UPDATE app_restaurants
             SET code = 'mexicana',
                 name = '맥시카나',
                 memo = IF(COALESCE(memo, '') = '' OR memo = '페리카나', '치킨 전문 식당', memo),
                 status = 'active',
                 sort_order = 20
             WHERE id = ?"
        );
        if ($stmt) {
            $stmt->bind_param('i', $mexicanaId);
            $stmt->execute();
            $stmt->close();
        }
    }

    if ($pelicanaId > 0 && $mexicanaId > 0 && $pelicanaId !== $mexicanaId) {
        $stmt = $db->prepare('UPDATE app_users SET restaurant_id = ? WHERE restaurant_id = ?');
        if ($stmt) {
            $stmt->bind_param('ii', $mexicanaId, $pelicanaId);
            $stmt->execute();
            $stmt->close();
        }

        $stmt = $db->prepare('UPDATE app_signup_requests SET restaurant_id = ? WHERE restaurant_id = ?');
        if ($stmt) {
            $stmt->bind_param('ii', $mexicanaId, $pelicanaId);
            $stmt->execute();
            $stmt->close();
        }

        $stmt = $db->prepare('DELETE FROM app_restaurants WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('i', $pelicanaId);
            $stmt->execute();
            $stmt->close();
        }
    }
}

function restaurantStatusLabels(): array
{
    return [
        'active' => '운영중',
        'paused' => '휴점',
        'closed' => '폐점',
    ];
}

function seedRestaurantSettings(mysqli $db): void
{
    $db->query(
        'INSERT IGNORE INTO app_restaurant_settings (restaurant_id)
         SELECT id FROM app_restaurants'
    );
}

function restaurantPaymentLabels(): array
{
    return [
        'cash_enabled' => '현금',
        'card_enabled' => '카드',
        'transfer_enabled' => '계좌이체',
        'easy_pay_enabled' => '간편결제',
    ];
}

function restaurantSettingOptionLabels(): array
{
    return [
        'delivery_enabled' => '배달',
        'takeout_enabled' => '포장',
        'auto_close_enabled' => '자동마감',
        'stock_deduct_enabled' => '재고차감',
    ];
}

function restaurantOptions(mysqli $db, bool $activeOnly = true): array
{
    ensureRestaurantTables($db);

    $where = $activeOnly ? "WHERE status = 'active'" : '';
    $result = $db->query(
        "SELECT id, code, name, status
         FROM app_restaurants
         {$where}
         ORDER BY sort_order, name, id"
    );
    if (!$result) {
        return [];
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();

    return $rows;
}
