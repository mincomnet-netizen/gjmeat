<?php
declare(strict_types=1);

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function restaurantBadgeLabel(string $restaurantName): string
{
    $restaurantName = trim($restaurantName);
    if ($restaurantName === '') {
        return '-';
    }

    if (function_exists('mb_substr')) {
        return mb_substr($restaurantName, 0, 1, 'UTF-8');
    }

    if (preg_match('/^./u', $restaurantName, $match)) {
        return (string) $match[0];
    }

    return substr($restaurantName, 0, 1);
}

function appIsHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    return (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function appConfigureSessionCookie(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => appIsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function appSendSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; img-src 'self' data: https://www.gstatic.com https://www.google.com; script-src 'self' 'unsafe-inline' https://www.gstatic.com https://www.google.com; style-src 'self' 'unsafe-inline' https://www.gstatic.com https://www.google.com; connect-src 'self' https://www.gstatic.com https://www.google.com");

    if (appIsHttps()) {
        header('Strict-Transport-Security: max-age=15552000; includeSubDomains');
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
}

function csrfTokenIsValid(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfInjectPostForms(string $html): string
{
    if (stripos($html, '<form') === false || stripos($html, 'method="post"') === false && stripos($html, "method='post'") === false) {
        return $html;
    }

    return (string) preg_replace_callback(
        '/<form\b(?=[^>]*\bmethod\s*=\s*([\'"])post\1)[^>]*>/i',
        static fn(array $matches): string => $matches[0] . "\n" . csrfField(),
        $html
    );
}

function rejectInvalidPostRequest(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    if (csrfTokenIsValid((string) ($_POST['csrf_token'] ?? ''))) {
        return;
    }

    http_response_code(403);
    echo 'Invalid request token.';
    exit;
}

function appSetupStateTable(mysqli $db): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_setup_state (
            state_key VARCHAR(80) NOT NULL PRIMARY KEY,
            state_version INT UNSIGNED NOT NULL DEFAULT 0,
            completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $ready = true;
}

function appSetupIsComplete(mysqli $db, string $key, int $version): bool
{
    appSetupStateTable($db);

    $stmt = $db->prepare('SELECT state_version FROM app_setup_state WHERE state_key = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int) ($row['state_version'] ?? 0) >= $version;
}

function appSetupMarkComplete(mysqli $db, string $key, int $version): void
{
    appSetupStateTable($db);

    $stmt = $db->prepare(
        'INSERT INTO app_setup_state (state_key, state_version, completed_at)
         VALUES (?, ?, NOW())
         ON DUPLICATE KEY UPDATE
            state_version = GREATEST(state_version, VALUES(state_version)),
            updated_at = NOW()'
    );
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('si', $key, $version);
    $stmt->execute();
    $stmt->close();
}

function appEnsureIndex(mysqli $db, string $tableName, string $indexName, string $definition): void
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $tableName) || !preg_match('/^[A-Za-z0-9_]+$/', $indexName)) {
        return;
    }

    $escapedIndex = $db->real_escape_string($indexName);
    $result = $db->query("SHOW INDEX FROM {$tableName} WHERE Key_name = '{$escapedIndex}'");
    if ($result && $result->num_rows > 0) {
        $result->free();
        return;
    }
    if ($result) {
        $result->free();
    }

    $db->query("ALTER TABLE {$tableName} ADD INDEX {$indexName} {$definition}");
}

function icon(string $name): string
{
    $icons = [
        'alert' => '<circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line>',
        'boxes' => '<path d="m7.5 4 4.5 2.6L7.5 9.2 3 6.6 7.5 4Z"></path><path d="m12 6.6 4.5-2.6L21 6.6l-4.5 2.6L12 6.6Z"></path>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line>',
        'chart' => '<line x1="4" y1="20" x2="20" y2="20"></line><rect x="6" y="11" width="3" height="6"></rect><rect x="11" y="7" width="3" height="10"></rect><rect x="16" y="4" width="3" height="13"></rect>',
        'check' => '<circle cx="12" cy="12" r="10"></circle><path d="m8 12 2.5 2.5L16 9"></path>',
        'clipboard' => '<rect x="5" y="4" width="14" height="18" rx="2"></rect><path d="M9 9h6"></path><path d="M9 13h6"></path><path d="M9 17h4"></path>',
        'clock' => '<circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>',
        'code' => '<polyline points="8 8 4 12 8 16"></polyline><polyline points="16 8 20 12 16 16"></polyline><line x1="14" y1="5" x2="10" y2="19"></line>',
        'credit-card' => '<rect x="3" y="5" width="18" height="14" rx="2"></rect><line x1="3" y1="10" x2="21" y2="10"></line><line x1="7" y1="15" x2="11" y2="15"></line>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"></ellipse><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"></path><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"></path>',
        'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"></path><path d="M14 3v6h6"></path>',
        'filter' => '<polygon points="4 4 20 4 14 12 14 19 10 21 10 12 4 4"></polygon>',
        'key' => '<circle cx="8" cy="15" r="4"></circle><path d="M11 12 21 2"></path><path d="m17 6 2 2"></path>',
        'menu' => '<path d="M4 7h16"></path><path d="M4 12h16"></path><path d="M4 17h16"></path>',
        'package' => '<path d="m21 8-9-5-9 5 9 5 9-5Z"></path><path d="M3 8v8l9 5 9-5V8"></path><path d="M12 13v8"></path>',
        'percent' => '<line x1="19" y1="5" x2="5" y2="19"></line><circle cx="7" cy="7" r="2"></circle><circle cx="17" cy="17" r="2"></circle>',
        'plus' => '<line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line>',
        'receipt' => '<path d="M6 3h12v18l-2-1-2 1-2-1-2 1-2-1-2 1V3Z"></path><path d="M9 8h6"></path><path d="M9 12h6"></path><path d="M9 16h4"></path>',
        'settings' => '<circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1A2 2 0 1 1 4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.6-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1A2 2 0 1 1 7 4.2l.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.6V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1A2 2 0 1 1 19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.1a2 2 0 1 1 0 4H21a1.7 1.7 0 0 0-1.6 1Z"></path>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"></path>',
        'store' => '<path d="M4 10h16l-1-5H5l-1 5Z"></path><path d="M5 10v10h14V10"></path><path d="M9 20v-6h6v6"></path>',
        'table' => '<rect x="4" y="4" width="16" height="16" rx="2"></rect><line x1="4" y1="10" x2="20" y2="10"></line><line x1="10" y1="4" x2="10" y2="20"></line>',
        'tag' => '<path d="M20 12 12 20 4 12V4h8l8 8Z"></path><circle cx="9" cy="9" r="1.5"></circle>',
        'truck' => '<path d="M3 6h11v9H3z"></path><path d="M14 9h4l3 3v3h-7"></path><circle cx="7" cy="18" r="2"></circle><circle cx="17" cy="18" r="2"></circle>',
        'utensils' => '<path d="M4 3v8"></path><path d="M8 3v8"></path><path d="M6 3v18"></path><path d="M14 3v18"></path><path d="M14 3c4 2 5 6 2 9"></path>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.9"></path>',
        'wallet' => '<path d="M4 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h14"></path><path d="M16 13h6"></path>',
        'x' => '<path d="M18 6 6 18"></path><path d="m6 6 12 12"></path>',
    ];

    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">' . ($icons[$name] ?? $icons['menu']) . '</svg>';
}

function menuIcon(string $key): string
{
    $map = [
        'dashboard' => 'chart', 'restaurants' => 'store', 'restaurant-settings' => 'settings',
        'business-days' => 'calendar', 'tables' => 'table', 'employees' => 'users',
        'hr-settings' => 'settings',
        'attendance' => 'clock', 'schedule' => 'clipboard', 'payroll' => 'wallet',
        'daily-sales' => 'receipt', 'payments' => 'credit-card', 'menu-sales' => 'chart',
        'closing' => 'check', 'products' => 'package', 'menus' => 'utensils', 'menu-categories' => 'tag',
        'restaurant-menus' => 'store', 'menu-pricing' => 'percent', 'items' => 'package',
        'inbound' => 'boxes', 'stock-usage' => 'truck', 'stock-current' => 'database',
        'orders' => 'clipboard', 'vendors' => 'users', 'purchases' => 'receipt',
        'cashbook' => 'wallet', 'expense' => 'receipt', 'fixed-expense' => 'calendar',
        'profit' => 'chart', 'food-cost' => 'percent', 'labor-cost' => 'users',
        'expense-ratio' => 'percent', 'integrated-stats' => 'chart', 'sales-report' => 'chart', 'restaurant-compare' => 'store',
        'menu-report' => 'utensils', 'employee-stats' => 'chart', 'period-report' => 'file', 'users' => 'users',
        'roles' => 'shield', 'signup-requests' => 'clipboard', 'excel-imports' => 'file', 'codes' => 'code',
        'cost-history' => 'database',
        'menu-management' => 'menu',
    ];

    return $map[$key] ?? 'menu';
}

function metricIcon(int $index): string
{
    return ['chart', 'store', 'clock', 'alert', 'receipt'][$index] ?? 'chart';
}
