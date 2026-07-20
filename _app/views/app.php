<?php
$pageKey = $_GET['page'] ?? 'dashboard';
if (!isset($pages[$pageKey])) {
    $pageKey = 'dashboard';
}
$page = $pages[$pageKey];
$menuRows = [];
$roleRows = [];
$userRows = [];
$editUser = null;
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($pageKey === 'menu-management' && $appDb instanceof mysqli) {
    $result = $appDb->query(
        "SELECT
            g.label AS group_label,
            g.sort_order AS group_sort,
            m.page_key,
            m.label AS menu_label,
            m.badge,
            m.sort_order,
            m.is_active
         FROM app_menu_groups g
         JOIN app_menus m ON m.group_id = g.id
         ORDER BY g.sort_order, m.sort_order, m.id"
    );
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $menuRows[] = $row;
        }
        $result->free();
    }
}

if ($pageKey === 'users' && $appDb instanceof mysqli) {
    $roleResult = $appDb->query('SELECT id, code, name, level FROM app_roles ORDER BY level DESC, id');
    if ($roleResult) {
        while ($row = $roleResult->fetch_assoc()) {
            $roleRows[] = $row;
        }
        $roleResult->free();
    }

    $userResult = $appDb->query(
        "SELECT
            u.id, u.username, u.name, u.email, u.phone, u.status, u.last_login_at, u.created_at,
            r.name AS role_name, r.code AS role_code, r.level AS role_level
         FROM app_users u
         JOIN app_roles r ON r.id = u.role_id
         ORDER BY r.level DESC, u.id"
    );
    if ($userResult) {
        while ($row = $userResult->fetch_assoc()) {
            $userRows[] = $row;
        }
        $userResult->free();
    }

    $editId = max(0, (int) ($_GET['edit'] ?? 0));
    if ($editId > 0) {
        $stmt = $appDb->prepare(
            "SELECT id, role_id, username, name, email, phone, status
             FROM app_users
             WHERE id = ?
             LIMIT 1"
        );
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $editUser = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }
}
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GJMEAT 식당관리</title>
    <link rel="stylesheet" href="/assets/css/app.css?v=20260706-12">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark"><?= icon('utensils') ?></span>
            <div>
                <strong>GJMEAT</strong>
                <span>Restaurant Office</span>
            </div>
        </div>

        <nav class="nav">
            <?php foreach ($menuGroups as $group): ?>
                <section class="nav-group">
                    <h2><?= h($group['label']) ?></h2>
                    <?php foreach ($group['items'] as $key => $item): ?>
                        <a class="<?= $key === $pageKey ? 'active' : '' ?>" href="/?page=<?= h($key) ?>">
                            <span class="nav-label">
                                <?= icon(menuIcon($key)) ?>
                                <span><?= h($item['label']) ?></span>
                            </span>
                            <em><?= h($item['badge']) ?></em>
                        </a>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <p class="eyebrow">다중 식당 운영관리</p>
                <h1><?= h($page['title']) ?></h1>
            </div>
            <div class="system-state <?= $dbReady ? 'ok' : 'warn' ?>">
                <?= icon($dbReady ? 'database' : 'alert') ?>
                <?= $dbReady ? 'DB 연결됨' : 'DB 확인 필요' ?>
            </div>
            <div class="user-state">
                <?= icon($user['role_code'] === 'super_admin' ? 'shield' : 'users') ?>
                <span>
                    <strong><?= h($user['name']) ?></strong>
                    <small><?= h($user['role_name']) ?></small>
                </span>
                <form class="logout-form" method="post" action="/">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit"><?= icon('key') ?><span>로그아웃</span></button>
                </form>
            </div>
        </header>

        <section class="summary-band">
            <div>
                <p><?= h($page['summary']) ?></p>
                <?php if (!$dbReady): ?>
                    <small><?= h((string) $dbError) ?></small>
                <?php endif; ?>
            </div>
            <a class="primary-action" href="/?page=<?= h($pageKey) ?>">
                <?= icon('plus') ?>
                <span>신규 등록</span>
            </a>
        </section>

        <section class="metric-grid" aria-label="주요 지표">
            <?php foreach ($page['cards'] as $index => $card): ?>
                <article class="metric-card">
                    <div class="metric-icon"><?= icon(metricIcon($index)) ?></div>
                    <span><?= h($card) ?></span>
                    <strong><?= $index === 0 ? '0' : '-' ?></strong>
                    <small>준비중</small>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="work-area">
            <div class="panel">
                <div class="panel-head">
                    <h2><?= h($page['title']) ?> 항목</h2>
                    <button type="button">
                        <?= icon('filter') ?>
                        <span>필터</span>
                    </button>
                </div>
                <div class="empty-table">
                    <div class="table-row table-head">
                        <span>구분</span>
                        <span>상태</span>
                        <span>메모</span>
                    </div>
                    <?php if ($pageKey === 'menu-management' && $menuRows): ?>
                        <?php foreach ($menuRows as $menuRow): ?>
                            <div class="table-row">
                                <span><?= h($menuRow['group_label']) ?> / <?= h($menuRow['menu_label']) ?></span>
                                <span><?= ((int) $menuRow['is_active']) === 1 ? '사용중' : '미사용' ?></span>
                                <span><?= h($menuRow['page_key']) ?> · <?= h((string) $menuRow['badge']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php foreach ($page['tasks'] as $task): ?>
                            <div class="table-row">
                                <span><?= h($task) ?></span>
                                <span>설계중</span>
                                <span>데이터 구조 확정 후 연결</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="panel side-panel">
                <h2>다음 작업</h2>
                <ol>
                    <li>식당 마스터 테이블</li>
                    <li>식당별 권한과 사용자 범위</li>
                    <li>매출/비용/재고 공통 구조</li>
                    <li>식당별 통계 집계 기준</li>
                </ol>
            </aside>
        </section>
    </main>
</div>
</body>
</html>
