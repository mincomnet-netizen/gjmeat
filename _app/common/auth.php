<?php
declare(strict_types=1);

function initializeAuth(mysqli $db): ?string
{
    $db->query(
        "CREATE TABLE IF NOT EXISTS app_roles (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(40) NOT NULL UNIQUE,
            name VARCHAR(80) NOT NULL,
            level INT NOT NULL DEFAULT 0,
            description VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            role_id INT UNSIGNED NOT NULL,
            restaurant_id INT UNSIGNED NULL,
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            name VARCHAR(80) NOT NULL,
            email VARCHAR(160) NULL,
            phone VARCHAR(40) NULL,
            status ENUM('active','pending','blocked','retired') NOT NULL DEFAULT 'active',
            must_change_password TINYINT(1) NOT NULL DEFAULT 0,
            last_login_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_app_users_role_id (role_id),
            CONSTRAINT fk_app_users_role_id FOREIGN KEY (role_id) REFERENCES app_roles(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_signup_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            requested_role_code VARCHAR(40) NOT NULL DEFAULT 'employee',
            restaurant_id INT UNSIGNED NULL,
            username VARCHAR(60) NOT NULL,
            name VARCHAR(80) NOT NULL,
            email VARCHAR(160) NULL,
            phone VARCHAR(40) NULL,
            memo TEXT NULL,
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            reviewed_by INT UNSIGNED NULL,
            reviewed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_role_permissions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            role_id INT UNSIGNED NOT NULL,
            page_key VARCHAR(80) NOT NULL,
            can_view TINYINT(1) NOT NULL DEFAULT 0,
            can_manage TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_app_role_permissions_role_page (role_id, page_key),
            INDEX idx_app_role_permissions_page_key (page_key),
            CONSTRAINT fk_app_role_permissions_role_id FOREIGN KEY (role_id) REFERENCES app_roles(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $roles = [
        ['super_admin', '최고관리자', 100, '전체 식당과 시스템 설정을 관리합니다.'],
        ['admin', '관리자', 50, '배정된 식당의 운영 데이터를 관리합니다.'],
        ['employee', '직원', 10, '배정된 업무와 본인 데이터를 확인합니다.'],
    ];

    $stmt = $db->prepare(
        "INSERT INTO app_roles (code, name, level, description)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE name = VALUES(name), level = VALUES(level), description = VALUES(description)"
    );
    foreach ($roles as $role) {
        $stmt->bind_param('ssis', $role[0], $role[1], $role[2], $role[3]);
        $stmt->execute();
    }
    $stmt->close();

    $result = $db->query("SELECT COUNT(*) AS cnt FROM app_users");
    $count = (int) ($result ? $result->fetch_assoc()['cnt'] : 0);
    if ($result) {
        $result->free();
    }
    if ($count > 0) {
        return null;
    }

    $roleResult = $db->query("SELECT id FROM app_roles WHERE code = 'super_admin' LIMIT 1");
    $roleId = (int) ($roleResult ? $roleResult->fetch_assoc()['id'] : 0);
    if ($roleResult) {
        $roleResult->free();
    }

    $password = 'gj' . strtolower(bin2hex(random_bytes(5))) . '!';
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $username = 'admin';
    $name = '최고관리자';
    $mustChange = 1;

    $stmt = $db->prepare(
        "INSERT INTO app_users (role_id, username, password_hash, name, must_change_password)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('isssi', $roleId, $username, $passwordHash, $name, $mustChange);
    $stmt->execute();
    $stmt->close();

    return $password;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function ensureLoginAttemptTable(mysqli $db): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_login_attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(60) NOT NULL,
            remote_addr VARCHAR(45) NOT NULL,
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            success TINYINT(1) NOT NULL DEFAULT 0,
            INDEX idx_login_attempts_lookup (username, remote_addr, attempted_at),
            INDEX idx_login_attempts_cleanup (attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $ready = true;
}

function loginRemoteAddress(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function tooManyLoginAttempts(mysqli $db, string $username): bool
{
    ensureLoginAttemptTable($db);

    $username = strtolower($username);
    $remoteAddr = loginRemoteAddress();
    $stmt = $db->prepare(
        'SELECT COUNT(*) AS cnt
         FROM app_login_attempts
         WHERE username = ?
           AND remote_addr = ?
           AND success = 0
           AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)'
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('ss', $username, $remoteAddr);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int) ($row['cnt'] ?? 0) >= 8;
}

function recordLoginAttempt(mysqli $db, string $username, bool $success): void
{
    ensureLoginAttemptTable($db);

    $username = strtolower($username);
    $remoteAddr = loginRemoteAddress();
    $successValue = $success ? 1 : 0;
    $stmt = $db->prepare('INSERT INTO app_login_attempts (username, remote_addr, success) VALUES (?, ?, ?)');
    if ($stmt) {
        $stmt->bind_param('ssi', $username, $remoteAddr, $successValue);
        $stmt->execute();
        $stmt->close();
    }

    if ($success) {
        $stmt = $db->prepare('DELETE FROM app_login_attempts WHERE username = ? AND remote_addr = ?');
        if ($stmt) {
            $stmt->bind_param('ss', $username, $remoteAddr);
            $stmt->execute();
            $stmt->close();
        }
    } else {
        $db->query('DELETE FROM app_login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
    }
}

function handleLogin(mysqli $db, string $username, string $password): ?string
{
    if (tooManyLoginAttempts($db, $username)) {
        return '로그인 실패가 반복되어 잠시 후 다시 시도해 주세요.';
    }

    $stmt = $db->prepare(
        "SELECT
            u.id, u.role_id, u.username, u.password_hash, u.name, u.status, u.must_change_password,
            r.code AS role_code, r.name AS role_name, r.level AS role_level
         FROM app_users u
         JOIN app_roles r ON r.id = u.role_id
         WHERE u.username = ?
         LIMIT 1"
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
        recordLoginAttempt($db, $username, false);
        return '아이디 또는 비밀번호를 확인하세요.';
    }

    recordLoginAttempt($db, $username, true);
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'role_id' => (int) $user['role_id'],
        'username' => $user['username'],
        'name' => $user['name'],
        'role_code' => $user['role_code'],
        'role_name' => $user['role_name'],
        'role_level' => (int) $user['role_level'],
        'must_change_password' => (bool) $user['must_change_password'],
    ];

    $stmt = $db->prepare("UPDATE app_users SET last_login_at = NOW() WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['user']['id']);
    $stmt->execute();
    $stmt->close();

    header('Location: /');
    exit;
}
