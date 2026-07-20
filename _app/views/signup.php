<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GJMEAT 로그인 신청</title>
    <link rel="icon" href="/assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/app.css?v=20260706-12">
</head>
<body>
<main class="login-shell">
    <section class="login-panel signup-panel">
        <div class="login-brand">
            <span class="brand-mark favicon-mark"><img src="/assets/images/favicon.svg" alt=""></span>
            <div>
                <strong>GJMEAT</strong>
                <span>사용자 로그인 신청</span>
            </div>
        </div>

        <div class="login-copy">
            <p class="eyebrow">계정 신청</p>
            <h1>관리자 승인 후 로그인할 수 있습니다.</h1>
        </div>

        <?php if ($signupDone): ?>
            <div class="notice ok">
                <?= icon('check') ?>
                <span>가입 신청이 접수되었습니다. 관리자가 확인 후 계정을 발급합니다.</span>
            </div>
        <?php endif; ?>

        <?php if ($signupError): ?>
            <div class="notice warn">
                <?= icon('alert') ?>
                <span><?= h((string) $signupError) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($setupError || $dbError): ?>
            <div class="notice warn">
                <?= icon('alert') ?>
                <span><?= h((string) ($setupError ?: $dbError)) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$signupDone): ?>
            <form class="login-form signup-form" method="post" action="/">
                <input type="hidden" name="action" value="signup_save">
                <label>
                    <span>신청 아이디</span>
                    <input type="text" name="username" value="<?= h((string) ($signupOld['username'] ?? '')) ?>" autocomplete="username" required autofocus>
                </label>
                <label>
                    <span>이름</span>
                    <input type="text" name="name" value="<?= h((string) ($signupOld['name'] ?? '')) ?>" autocomplete="name" required>
                </label>
                <label>
                    <span>신청 권한</span>
                    <?php $requestedRole = (string) ($signupOld['requested_role_code'] ?? 'employee'); ?>
                    <select name="requested_role_code">
                        <option value="employee"<?= $requestedRole === 'employee' ? ' selected' : '' ?>>직원</option>
                        <option value="admin"<?= $requestedRole === 'admin' ? ' selected' : '' ?>>관리자</option>
                    </select>
                </label>
                <label>
                    <span>근무식당</span>
                    <?php $selectedRestaurantId = (int) ($signupOld['restaurant_id'] ?? ($restaurantRows[0]['id'] ?? 0)); ?>
                    <select name="restaurant_id" required>
                        <option value="">선택</option>
                        <?php foreach ($restaurantRows as $restaurantRow): ?>
                            <option value="<?= (int) $restaurantRow['id'] ?>"<?= $selectedRestaurantId === (int) $restaurantRow['id'] ? ' selected' : '' ?>>
                                <?= h((string) $restaurantRow['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>이메일</span>
                    <input type="email" name="email" value="<?= h((string) ($signupOld['email'] ?? '')) ?>" autocomplete="email">
                </label>
                <label>
                    <span>휴대폰</span>
                    <input type="tel" name="phone" value="<?= h((string) ($signupOld['phone'] ?? '')) ?>" autocomplete="tel">
                </label>
                <label>
                    <span>요청 내용</span>
                    <textarea name="memo" rows="4"><?= h((string) ($signupOld['memo'] ?? '')) ?></textarea>
                </label>
                <button type="submit">
                    <?= icon('check') ?>
                    <span>신청 접수</span>
                </button>
            </form>
        <?php endif; ?>

        <a class="signup-link muted" href="/">
            <?= icon('key') ?>
            <span>로그인 화면으로 돌아가기</span>
        </a>
    </section>
</main>
</body>
</html>
