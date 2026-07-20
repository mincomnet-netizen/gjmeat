<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GJMEAT 로그인</title>
    <link rel="icon" href="/assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/app.css?v=20260706-12">
</head>
<body>
<main class="login-shell">
    <section class="login-panel">
        <div class="login-brand">
            <span class="brand-mark favicon-mark"><img src="/assets/images/favicon.svg" alt=""></span>
            <div>
                <strong>GJMEAT</strong>
                <span>다중 식당 운영관리</span>
            </div>
        </div>

        <div class="login-copy">
            <p class="eyebrow">로그인</p>
            <h1>운영관리 로그인</h1>
        </div>

        <?php if ($initialAdminPassword): ?>
            <div class="notice ok">
                <?= icon('key') ?>
                <span>초기 최고관리자 계정이 생성되었습니다. ID: <strong>admin</strong> / PW: <strong><?= h($initialAdminPassword) ?></strong></span>
            </div>
        <?php endif; ?>

        <?php if ($setupError || $dbError): ?>
            <div class="notice warn">
                <?= icon('alert') ?>
                <span><?= h((string) ($setupError ?: $dbError)) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($loginError): ?>
            <div class="notice warn">
                <?= icon('alert') ?>
                <span><?= h($loginError) ?></span>
            </div>
        <?php endif; ?>

        <form class="login-form" method="post" action="/">
            <input type="hidden" name="action" value="login">
            <label>
                <span>아이디</span>
                <input type="text" name="username" autocomplete="username" required autofocus>
            </label>
            <label>
                <span>비밀번호</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit">
                <?= icon('key') ?>
                <span>로그인</span>
            </button>
        </form>

        <a class="signup-link" href="/?action=signup">
            <?= icon('users') ?>
            <span>사용자 로그인 신청</span>
        </a>

        <div class="login-foot">
            <span><?= icon('shield') ?> 최고관리자</span>
            <span><?= icon('users') ?> 관리자</span>
            <span><?= icon('clock') ?> 직원</span>
        </div>
    </section>
</main>
</body>
</html>
