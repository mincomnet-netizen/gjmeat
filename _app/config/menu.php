<?php
declare(strict_types=1);

$menuGroups = [
    ['label' => '종합', 'items' => [
        'dashboard' => ['label' => '대시보드', 'badge' => 'HOME'],
    ]],
    ['label' => '엑셀업로드', 'items' => [
        'excel-imports' => ['label' => '엑셀업로드', 'badge' => 'XLS'],
    ]],
    ['label' => '식당관리', 'items' => [
        'restaurants' => ['label' => '식당 등록', 'badge' => 'SHOP'],
        'restaurant-settings' => ['label' => '식당별 설정', 'badge' => 'SET'],
        'business-days' => ['label' => '영업일/휴무일', 'badge' => 'CAL'],
        'tables' => ['label' => '테이블 관리', 'badge' => 'TBL'],
    ]],
    ['label' => '인사관리', 'items' => [
        'employees' => ['label' => '직원관리', 'badge' => 'EMP'],
        'hr-settings' => ['label' => '인사관리 설정', 'badge' => 'HR'],
        'attendance' => ['label' => '근태관리', 'badge' => 'TIME'],
        'schedule' => ['label' => '근무표', 'badge' => 'SHIFT'],
        'payroll' => ['label' => '급여관리', 'badge' => 'PAY'],
    ]],
    ['label' => '판매관리', 'items' => [
        'daily-sales' => ['label' => '일일매출', 'badge' => 'DAY'],
        'menu-sales' => ['label' => '메뉴별 판매', 'badge' => 'MENU'],
    ]],
    ['label' => '메뉴관리', 'items' => [
        'products' => ['label' => '상품관리', 'badge' => 'PRD'],
    ]],
    ['label' => '재고관리', 'items' => [
        'items' => ['label' => '품목관리', 'badge' => 'ITEM'],
        'inbound' => ['label' => '입고관리', 'badge' => 'IN'],
        'stock-usage' => ['label' => '사용/출고', 'badge' => 'OUT'],
        'stock-current' => ['label' => '현재재고', 'badge' => 'STK'],
    ]],
    ['label' => '구매관리', 'items' => [
        'vendors' => ['label' => '거래처관리', 'badge' => 'VDR'],
        'purchases' => ['label' => '구매내역', 'badge' => 'BUY'],
    ]],
    ['label' => '경비관리', 'items' => [
        'cashbook' => ['label' => '현금출납', 'badge' => 'CASH'],
        'expense' => ['label' => '경비', 'badge' => 'COST'],
        'fixed-expense' => ['label' => '고정경비', 'badge' => 'FIX'],
    ]],
    ['label' => '손익관리', 'items' => [
        'profit' => ['label' => '식당별 손익', 'badge' => 'P&L'],
        'labor-cost' => ['label' => '인건비율', 'badge' => 'LBR'],
    ]],
    ['label' => '통계/리포트', 'items' => [
        'integrated-stats' => ['label' => '통합통계', 'badge' => 'SUM'],
        'sales-report' => ['label' => '매출통계', 'badge' => 'RPT'],
        'menu-report' => ['label' => '메뉴통계', 'badge' => 'TOP'],
        'food-cost' => ['label' => '원가율통계', 'badge' => 'FCR'],
        'employee-stats' => ['label' => '직원통계', 'badge' => 'EMP'],
        'expense-ratio' => ['label' => '경비통계', 'badge' => 'EXP'],
    ]],
    ['label' => '시스템관리', 'items' => [
        'users' => ['label' => '회원등록', 'badge' => 'USR'],
        'roles' => ['label' => '회원등급', 'badge' => 'ACL'],
        'signup-requests' => ['label' => '가입신청', 'badge' => 'JOIN'],
        'menu-management' => ['label' => '메뉴관리', 'badge' => 'MENU'],
        'codes' => ['label' => '공통코드', 'badge' => 'CODE'],
        'cost-history' => ['label' => '비용이력관리', 'badge' => 'HIS'],
    ]],
];

$pages = [
    'dashboard' => ['title' => '대시보드', 'summary' => '전체 식당의 운영 현황과 주요 지표를 통합해서 확인합니다.', 'cards' => ['전체 매출', '운영 식당', '오늘 출근', '미처리 업무'], 'tasks' => ['식당별 매출 비교', '오늘의 운영 현황', '재고 부족 알림', '일마감 누락 확인']],
    'restaurants' => ['title' => '식당 등록', 'summary' => '운영하는 식당을 등록하고 기본 사업장 정보를 관리합니다.', 'cards' => ['등록 식당', '운영중', '휴점', '신규'], 'tasks' => ['식당 기본정보', '사업자 정보', '주소/연락처', '대표 담당자']],
    'restaurant-settings' => ['title' => '식당별 설정', 'summary' => '식당별 운영 기준, 결제 방식, 관리 옵션을 설정합니다.', 'cards' => ['운영 설정', '결제수단', '세금 기준', '권한 기준'], 'tasks' => ['결제수단 설정', '봉사료/세금 기준', '마감 기준 시각', '식당별 사용 메뉴']],
    'business-days' => ['title' => '영업일/휴무일', 'summary' => '식당별 영업일, 정기 휴무, 임시 휴무를 관리합니다.', 'cards' => ['영업일', '정기휴무', '임시휴무', '영업시간'], 'tasks' => ['영업 캘린더', '휴무일 등록', '브레이크타임', '특별 영업일']],
    'tables' => ['title' => '테이블 관리', 'summary' => '식당별 홀 구성과 테이블 정보를 관리합니다.', 'cards' => ['테이블', '좌석수', '구역', '사용중'], 'tasks' => ['테이블 등록', '홀/룸 구역', '좌석수 관리', '테이블 사용 여부']],
    'employees' => ['title' => '직원관리', 'summary' => '직원 정보와 식당별 배치 현황을 관리합니다.', 'cards' => ['직원수', '재직', '퇴사', '배치대기'], 'tasks' => ['직원 기본정보', '식당별 배치', '직무/파트', '입퇴사 이력']],
    'hr-settings' => ['title' => '인사관리 설정', 'summary' => '직원관리, 근태관리, 근무표, 급여관리에서 사용할 항목을 미리 켜고 끕니다.', 'cards' => ['전체 항목', '사용 항목', '급여 항목', '미사용 항목'], 'tasks' => ['직원정보 항목', '근태 집계 기준', '근무표 연동', '급여 수당/공제']],
    'attendance' => ['title' => '근태관리', 'summary' => '식당별 출근, 퇴근, 지각, 조퇴, 휴무를 기록합니다.', 'cards' => ['출근', '퇴근', '지각', '휴무'], 'tasks' => ['출퇴근 기록', '일자별 근무 현황', '지각/조퇴 집계', '직원별 근태 이력']],
    'schedule' => ['title' => '근무표', 'summary' => '식당별 직원 근무 계획과 실제 근무를 비교합니다.', 'cards' => ['오늘 근무', '주간 근무', '휴무 신청', '대체 근무'], 'tasks' => ['주간 근무표', '파트별 배치', '휴무/대체 처리', '근태 연동']],
    'payroll' => ['title' => '급여관리', 'summary' => '식당별 인건비와 직원 급여 산정 기준을 관리합니다.', 'cards' => ['기본급', '수당', '공제', '지급액'], 'tasks' => ['직원별 급여 기준', '근무시간 연동', '수당/공제 항목', '급여명세서']],
    'daily-sales' => ['title' => '일일매출', 'summary' => '식당별 일 매출과 매출 입력 내역을 관리합니다.', 'cards' => ['일 매출', '전일 대비', '객수', '객단가'], 'tasks' => ['매출 입력', '식당별 매출', '매출 수정 이력', '일마감 연동']],
    'menu-sales' => ['title' => '메뉴별 판매 내역', 'summary' => '기간과 업체를 기준으로 메뉴별 판매수량, 매출, 할인, 부가세를 확인합니다.', 'cards' => ['판매매출', '판매수량', '판매메뉴', '할인액'], 'tasks' => ['메뉴별 판매 내역', '분류별 판매', '업체별 판매 비교', '기간별 판매 확인']],
    'products' => ['title' => '상품관리', 'summary' => '경주고기 판매 상품의 판매가, 매입단가, 원가율을 관리합니다.', 'cards' => ['전체 상품', '사용 상품', '판매가 등록', '원가 등록'], 'tasks' => ['상품 기본정보', '판매가 관리', '매입단가 입력', '원가율 계산']],
    'menus' => ['title' => '메뉴 등록', 'summary' => '판매 메뉴와 옵션을 등록합니다.', 'cards' => ['메뉴수', '판매중', '중지', '신규'], 'tasks' => ['메뉴 기본정보', '옵션/세트', '판매 상태', '메뉴 이미지']],
    'menu-categories' => ['title' => '메뉴 분류', 'summary' => '메뉴를 식당 운영에 맞는 분류 체계로 관리합니다.', 'cards' => ['대분류', '중분류', '노출순서', '사용중'], 'tasks' => ['분류 등록', '노출 순서', '식당별 분류', '판매 채널별 분류']],
    'restaurant-menus' => ['title' => '식당별 메뉴', 'summary' => '같은 메뉴라도 식당별 판매 여부와 가격을 다르게 관리합니다.', 'cards' => ['판매 메뉴', '미판매', '가격변경', '품절'], 'tasks' => ['식당별 판매 여부', '식당별 가격', '품절 처리', '판매 기간']],
    'menu-pricing' => ['title' => '원가/판매가', 'summary' => '메뉴 원가, 판매가, 마진율을 관리합니다.', 'cards' => ['평균원가', '판매가', '마진율', '원가변동'], 'tasks' => ['원재료 원가', '판매가 이력', '마진율 계산', '가격 변경 승인']],
    'items' => ['title' => '품목관리', 'summary' => '식자재와 소모품 품목을 표준화해서 관리합니다.', 'cards' => ['품목수', '식자재', '소모품', '비활성'], 'tasks' => ['품목 등록', '단위 관리', '안전재고', '품목 분류']],
    'inbound' => ['title' => '입고관리', 'summary' => '식당별 식자재와 소모품 입고 내역을 기록합니다.', 'cards' => ['입고 예정', '입고 완료', '거래처', '재고 반영'], 'tasks' => ['입고 등록', '입고 단가', '거래처별 입고', '현재 재고 반영']],
    'stock-usage' => ['title' => '사용/출고', 'summary' => '조리 사용, 폐기, 이동 등 재고 감소 내역을 관리합니다.', 'cards' => ['사용', '폐기', '이동', '조정'], 'tasks' => ['사용량 입력', '폐기 기록', '식당 간 이동', '재고 조정 이력']],
    'stock-current' => ['title' => '현재재고', 'summary' => '식당별 현재 재고와 부족 품목을 확인합니다.', 'cards' => ['현재재고', '부족품목', '과다재고', '안전재고'], 'tasks' => ['품목별 재고', '식당별 재고', '안전재고 알림', '재고 평가액']],
    'vendors' => ['title' => '거래처관리', 'summary' => '식자재, 소모품, 용역 거래처 정보를 관리합니다.', 'cards' => ['거래처', '식자재', '소모품', '용역'], 'tasks' => ['거래처 등록', '담당자 연락처', '정산 조건', '거래 품목']],
    'purchases' => ['title' => '구매내역', 'summary' => '식당별 구매 비용과 거래처별 매입 내역을 확인합니다.', 'cards' => ['구매액', '건수', '거래처', '단가변동'], 'tasks' => ['구매 내역', '거래처별 집계', '식당별 구매비', '단가 변동 추적']],
    'cashbook' => ['title' => '현금출납', 'summary' => '식당별 현금 입금, 출금, 시재 차이를 관리합니다.', 'cards' => ['입금', '출금', '시재', '차액'], 'tasks' => ['현금 입출금 기록', '일자별 시재', '마감 현금', '차액 사유']],
    'expense' => ['title' => '경비', 'summary' => '비정기 운영비와 지출 증빙을 식당별로 관리합니다.', 'cards' => ['식자재 외', '소모품', '수리비', '기타'], 'tasks' => ['경비 입력', '분류별 집계', '증빙 첨부', '월별 지출 현황']],
    'fixed-expense' => ['title' => '고정경비', 'summary' => '월세, 관리비, 보험료 등 반복 비용을 관리합니다.', 'cards' => ['월세', '관리비', '보험료', '구독료'], 'tasks' => ['반복 지출 등록', '납부 예정일', '자동 생성 기준', '미납 현황']],
    'profit' => ['title' => '식당별 손익', 'summary' => '식당별 매출, 원가, 인건비, 경비를 합산해 손익을 확인합니다.', 'cards' => ['매출', '매출원가', '영업비용', '손익'], 'tasks' => ['식당별 손익표', '월별 손익', '전월 대비', '목표 대비']],
    'food-cost' => ['title' => '원가율통계', 'summary' => '매출 대비 식자재 원가와 메뉴별 원가율을 분석합니다.', 'cards' => ['원가율', '목표율', '초과', '개선'], 'tasks' => ['식당별 원가율', '메뉴별 원가율', '원가 초과 품목', '원가 추이']],
    'labor-cost' => ['title' => '인건비율', 'summary' => '매출 대비 인건비 비율과 근무 효율을 분석합니다.', 'cards' => ['인건비율', '근무시간', '급여합계', '초과근무'], 'tasks' => ['식당별 인건비율', '직원별 인건비', '시간대별 투입', '매출 대비 효율']],
    'expense-ratio' => ['title' => '경비통계', 'summary' => '매출 대비 경비 비율과 고정비 부담을 확인합니다.', 'cards' => ['경비율', '고정비', '변동비', '초과'], 'tasks' => ['식당별 경비율', '분류별 경비', '고정비 추이', '예산 대비']],
    'integrated-stats' => ['title' => '통합통계', 'summary' => '매출, 원가율, 급여, 경비를 합산해 손익 흐름을 한눈에 확인하고 구매는 참고 지표로 비교합니다.', 'cards' => ['매출', '원가율', '급여', '경비'], 'tasks' => ['손익 워터폴', '원가율·급여율·경비율', '구매 참고 비교', '식당별 손익']],
    'sales-report' => ['title' => '매출통계', 'summary' => '전체 식당과 식당별 매출 흐름을 기간별로 분석합니다.', 'cards' => ['총매출', '평균매출', '최고매출', '성장률'], 'tasks' => ['일/월 매출', '요일별 매출', '시간대별 매출', '결제수단별 통계']],
    'restaurant-compare' => ['title' => '식당비교', 'summary' => '여러 식당의 매출, 비용, 손익, 운영지표를 비교합니다.', 'cards' => ['매출순위', '손익순위', '원가율', '인건비율'], 'tasks' => ['식당별 비교표', '순위 분석', '지표별 비교', '기간별 비교']],
    'menu-report' => ['title' => '메뉴통계', 'summary' => '메뉴별 판매량, 매출, 원가, 수익성을 분석합니다.', 'cards' => ['인기메뉴', '고수익', '저수익', '판매중지'], 'tasks' => ['메뉴 판매 순위', '메뉴별 마진', '식당별 인기 메뉴', '분류별 통계']],
    'employee-stats' => ['title' => '직원통계', 'summary' => '직원별 출근일, 급여, 업무시간을 기간별 그래프로 비교합니다.', 'cards' => ['통계 직원', '출근 기록', '총 근무시간', '급여 합계'], 'tasks' => ['직원별 출근 비교', '급여 순위', '업무시간 분석', '기간별 추이']],
    'period-report' => ['title' => '기간별 리포트', 'summary' => '일간, 주간, 월간, 연간 리포트를 생성합니다.', 'cards' => ['일간', '주간', '월간', '연간'], 'tasks' => ['기간별 리포트', '엑셀 다운로드', 'PDF 출력', '보고서 저장']],
    'users' => ['title' => '회원등록', 'summary' => '시스템 사용자와 식당별 접근 범위를 관리합니다.', 'cards' => ['사용자', '활성', '잠금', '관리자'], 'tasks' => ['사용자 등록', '식당별 접근 권한', '비밀번호 초기화', '로그인 이력']],
    'roles' => ['title' => '회원등급', 'summary' => '최고관리자, 관리자, 직원 등 역할별 권한을 설정합니다.', 'cards' => ['등급', '메뉴권한', '등록권한', '승인권한'], 'tasks' => ['등급 등록', '메뉴 접근 권한', '데이터 범위', '승인 권한']],
    'signup-requests' => ['title' => '가입신청', 'summary' => '사용자 회원가입 신청을 검토하고 승인 또는 반려합니다.', 'cards' => ['대기', '승인', '반려', '오늘 신청'], 'tasks' => ['신청 목록', '식당 배정', '등급 지정', '승인 처리']],
    'menu-management' => ['title' => '메뉴관리', 'summary' => '좌측 메뉴와 화면 기본 정보를 DB에서 관리합니다.', 'cards' => ['메뉴그룹', '메뉴', '활성', '비활성'], 'tasks' => ['메뉴 그룹 관리', '메뉴 표시명/아이콘', '정렬 순서', '사용 여부']],
    'excel-imports' => ['title' => '엑셀업로드', 'summary' => '직원, 판매매출, 경비관리 엑셀 파일을 업무별로 등록하고 업로드 이력을 확인합니다.', 'cards' => ['직원 엑셀', '판매매출 엑셀', '경비관리 엑셀', '최근 등록'], 'tasks' => ['직원관련 엑셀 등록', '판매매출관련 엑셀 등록', '경비관리 엑셀 등록', '업로드 이력 확인']],
    'codes' => ['title' => '공통코드', 'summary' => '분류, 상태, 결제수단 등 공통 기준값을 관리합니다.', 'cards' => ['코드그룹', '코드', '사용중', '미사용'], 'tasks' => ['코드 그룹', '상세 코드', '정렬 순서', '사용 여부']],
    'cost-history' => ['title' => '비용이력관리', 'summary' => '상품 원가와 직원 급여 기준값을 적용일별 이력으로 관리하고, 잘못 입력한 이력을 수정합니다.', 'cards' => ['상품 원가 이력', '직원 급여 이력', '최근 적용일', '수정 가능'], 'tasks' => ['상품 원가 이력 수정', '직원 급여 이력 수정', '적용일 기준값 관리', '초기값 오입력 보정']],
];

function initializeMenuConfig(mysqli $db, array $defaultMenuGroups, array $defaultPages): array
{
    createMenuTables($db);
    seedMenuTables($db, $defaultMenuGroups, $defaultPages);
    normalizePurchaseRequestMenu($db);
    normalizeProductManagementMenu($db);
    normalizeProductMenuConsolidation($db);
    normalizeHrSettingsMenu($db);
    normalizeCodeManagementMenu($db);
    normalizeExcelImportMenu($db);
    normalizeEmployeeStatsMenu($db);
    normalizeReportMenu($db);
    normalizeCostHistoryMenu($db);
    normalizeSalesManagementMenu($db);
    normalizePurchaseLedgerMenu($db);
    syncRoleMenuPermissions($db);

    return loadMenuConfigFromDb($db, $defaultMenuGroups, $defaultPages);
}

function createMenuTables(mysqli $db): void
{
    $db->query(
        "CREATE TABLE IF NOT EXISTS app_menu_groups (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(60) NOT NULL UNIQUE,
            label VARCHAR(100) NOT NULL,
            icon VARCHAR(40) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            min_role_level INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS app_menus (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            group_id INT UNSIGNED NOT NULL,
            parent_id INT UNSIGNED NULL,
            page_key VARCHAR(80) NOT NULL UNIQUE,
            label VARCHAR(120) NOT NULL,
            badge VARCHAR(30) NULL,
            icon VARCHAR(40) NULL,
            title VARCHAR(160) NOT NULL,
            summary VARCHAR(500) NULL,
            cards_json JSON NULL,
            tasks_json JSON NULL,
            sort_order INT NOT NULL DEFAULT 0,
            min_role_level INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_app_menus_group_sort (group_id, sort_order),
            CONSTRAINT fk_app_menus_group_id FOREIGN KEY (group_id) REFERENCES app_menu_groups(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function seedMenuTables(mysqli $db, array $defaultMenuGroups, array $defaultPages): void
{
    $result = $db->query("SELECT COUNT(*) AS cnt FROM app_menu_groups");
    $count = (int) ($result ? $result->fetch_assoc()['cnt'] : 0);
    if ($result) {
        $result->free();
    }
    if ($count > 0) {
        return;
    }

    $groupStmt = $db->prepare(
        "INSERT INTO app_menu_groups (code, label, sort_order)
         VALUES (?, ?, ?)"
    );
    $menuStmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    foreach (array_values($defaultMenuGroups) as $groupIndex => $group) {
        $groupCode = 'group_' . str_pad((string) ($groupIndex + 1), 3, '0', STR_PAD_LEFT);
        $groupLabel = (string) $group['label'];
        $groupSort = ($groupIndex + 1) * 10;
        $groupStmt->bind_param('ssi', $groupCode, $groupLabel, $groupSort);
        $groupStmt->execute();
        $groupId = (int) $db->insert_id;

        $itemSort = 10;
        foreach ($group['items'] as $pageKey => $item) {
            $page = $defaultPages[$pageKey] ?? [
                'title' => $item['label'],
                'summary' => '',
                'cards' => [],
                'tasks' => [],
            ];
            $label = (string) $item['label'];
            $badge = (string) ($item['badge'] ?? '');
            $icon = menuIcon((string) $pageKey);
            $title = (string) $page['title'];
            $summary = (string) ($page['summary'] ?? '');
            $cardsJson = json_encode($page['cards'] ?? [], JSON_UNESCAPED_UNICODE);
            $tasksJson = json_encode($page['tasks'] ?? [], JSON_UNESCAPED_UNICODE);
            $menuStmt->bind_param(
                'issssssssi',
                $groupId,
                $pageKey,
                $label,
                $badge,
                $icon,
                $title,
                $summary,
                $cardsJson,
                $tasksJson,
                $itemSort
            );
            $menuStmt->execute();
            $itemSort += 10;
        }
    }

    $groupStmt->close();
    $menuStmt->close();
}

function loadMenuConfigFromDb(mysqli $db, array $fallbackMenuGroups, array $fallbackPages): array
{
    $sql = "SELECT
                g.id AS group_id,
                g.label AS group_label,
                m.page_key,
                m.label AS menu_label,
                m.badge,
                m.title,
                m.summary,
                m.cards_json,
                m.tasks_json
            FROM app_menu_groups g
            JOIN app_menus m ON m.group_id = g.id
            WHERE g.is_active = 1
              AND m.is_active = 1
            ORDER BY g.sort_order, g.id, m.sort_order, m.id";
    $result = $db->query($sql);
    if (!$result) {
        return [$fallbackMenuGroups, $fallbackPages];
    }

    $groups = [];
    $pages = [];
    while ($row = $result->fetch_assoc()) {
        $groupId = (int) $row['group_id'];
        if (!isset($groups[$groupId])) {
            $groups[$groupId] = [
                'label' => $row['group_label'],
                'items' => [],
            ];
        }

        $pageKey = (string) $row['page_key'];
        $groups[$groupId]['items'][$pageKey] = [
            'label' => $row['menu_label'],
            'badge' => $row['badge'] ?? '',
        ];
        $pages[$pageKey] = [
            'title' => $row['title'],
            'summary' => $row['summary'] ?? '',
            'cards' => json_decode((string) $row['cards_json'], true) ?: [],
            'tasks' => json_decode((string) $row['tasks_json'], true) ?: [],
        ];
    }
    $result->free();

    if (!$groups || !$pages) {
        return [$fallbackMenuGroups, $fallbackPages];
    }

    return [array_values($groups), $pages];
}

function normalizePurchaseRequestMenu(mysqli $db): void
{
    $db->query("UPDATE app_menus SET is_active = 0 WHERE page_key = 'orders'");
}

function normalizeProductManagementMenu(mysqli $db): void
{
    $menuGroupId = 0;
    $result = $db->query("SELECT group_id FROM app_menus WHERE page_key = 'products' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $menuGroupId = (int) ($row['group_id'] ?? 0);
        $result->free();
    }
    if ($menuGroupId < 1) {
        $result = $db->query("SELECT group_id FROM app_menus WHERE page_key = 'menus' LIMIT 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $menuGroupId = (int) ($row['group_id'] ?? 0);
            $result->free();
        }
    }
    if ($menuGroupId < 1) {
        return;
    }

    $cardsJson = json_encode(['전체 상품', '사용 상품', '판매가 등록', '원가 등록'], JSON_UNESCAPED_UNICODE);
    $tasksJson = json_encode(['상품 기본정보', '판매가 관리', '매입단가 입력', '원가율 계산'], JSON_UNESCAPED_UNICODE);
    $sortOrder = 5;
    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'products', '상품관리', 'PRD', 'package', '상품관리', '경주고기 판매 상품의 판매가, 매입단가, 원가율을 관리합니다.', ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issi', $menuGroupId, $cardsJson, $tasksJson, $sortOrder);
    $stmt->execute();
    $stmt->close();
}

function normalizeProductMenuConsolidation(mysqli $db): void
{
    $db->query(
        "UPDATE app_menus
         SET is_active = 0
         WHERE page_key IN ('menus', 'menu-categories', 'restaurant-menus', 'menu-pricing')"
    );
}

function normalizeHrSettingsMenu(mysqli $db): void
{
    $hrGroupId = 0;
    $result = $db->query("SELECT group_id FROM app_menus WHERE page_key = 'employees' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $hrGroupId = (int) ($row['group_id'] ?? 0);
        $result->free();
    }
    if ($hrGroupId < 1) {
        return;
    }

    $cardsJson = json_encode(['전체 항목', '사용 항목', '급여 항목', '미사용 항목'], JSON_UNESCAPED_UNICODE);
    $tasksJson = json_encode(['직원정보 항목', '근태 집계 기준', '근무표 연동', '급여 수당/공제'], JSON_UNESCAPED_UNICODE);
    $sortOrder = 15;
    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'hr-settings', '인사관리 설정', 'HR', 'settings', '인사관리 설정', '직원관리, 근태관리, 근무표, 급여관리에서 사용할 항목을 미리 켜고 끕니다.', ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issi', $hrGroupId, $cardsJson, $tasksJson, $sortOrder);
    $stmt->execute();
    $stmt->close();
}

function normalizeCodeManagementMenu(mysqli $db): void
{
    $systemGroupId = 0;
    $result = $db->query("SELECT group_id FROM app_menus WHERE page_key = 'menu-management' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $systemGroupId = (int) ($row['group_id'] ?? 0);
        $result->free();
    }
    if ($systemGroupId < 1) {
        $result = $db->query('SELECT id FROM app_menu_groups ORDER BY sort_order DESC, id DESC LIMIT 1');
        if ($result) {
            $row = $result->fetch_assoc();
            $systemGroupId = (int) ($row['id'] ?? 0);
            $result->free();
        }
    }
    if ($systemGroupId < 1) {
        return;
    }

    $cardsJson = json_encode(['코드그룹', '상세코드', '사용중', '미사용'], JSON_UNESCAPED_UNICODE);
    $tasksJson = json_encode(['코드 그룹 관리', '상세 코드 관리', '정렬 순서', '사용 여부'], JSON_UNESCAPED_UNICODE);
    $sortOrder = 90;
    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'codes', '공통코드', 'CODE', 'code', '공통코드', '분류, 상태, 결제수단, 단위처럼 여러 화면에서 함께 쓰는 기준값을 관리합니다.', ?, ?, ?, 100, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            min_role_level = VALUES(min_role_level)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issi', $systemGroupId, $cardsJson, $tasksJson, $sortOrder);
    $stmt->execute();
    $stmt->close();
}

function normalizeExcelImportMenu(mysqli $db): void
{
    $stmt = $db->prepare(
        "INSERT INTO app_menu_groups
            (code, label, sort_order, min_role_level, is_active)
         VALUES
            ('group_excel_imports', '엑셀업로드', 15, 0, 1)
         ON DUPLICATE KEY UPDATE
            label = VALUES(label),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if ($stmt) {
        $stmt->execute();
        $stmt->close();
    }

    $excelGroupId = 0;
    $result = $db->query("SELECT id FROM app_menu_groups WHERE code = 'group_excel_imports' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $excelGroupId = (int) ($row['id'] ?? 0);
        $result->free();
    }
    if ($excelGroupId < 1) {
        return;
    }

    $cardsJson = json_encode(['직원 엑셀', '판매매출 엑셀', '경비관리 엑셀', '최근 등록'], JSON_UNESCAPED_UNICODE);
    $tasksJson = json_encode(['직원관련 엑셀 등록', '판매매출관련 엑셀 등록', '경비관리 엑셀 등록', '업로드 이력 확인'], JSON_UNESCAPED_UNICODE);
    $sortOrder = 10;
    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'excel-imports', '엑셀업로드', 'XLS', 'file', '엑셀업로드', '직원, 판매매출, 경비관리 엑셀 파일을 업무별로 등록하고 업로드 이력을 확인합니다.', ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issi', $excelGroupId, $cardsJson, $tasksJson, $sortOrder);
    $stmt->execute();
    $stmt->close();
}

function normalizeEmployeeStatsMenu(mysqli $db): void
{
    $reportGroupId = 0;
    $result = $db->query("SELECT group_id FROM app_menus WHERE page_key = 'sales-report' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $reportGroupId = (int) ($row['group_id'] ?? 0);
        $result->free();
    }
    if ($reportGroupId < 1) {
        $result = $db->query("SELECT id FROM app_menu_groups WHERE label = '통계/리포트' LIMIT 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $reportGroupId = (int) ($row['id'] ?? 0);
            $result->free();
        }
    }
    if ($reportGroupId < 1) {
        return;
    }

    $cardsJson = json_encode(['통계 직원', '출근 기록', '총 근무시간', '급여 합계'], JSON_UNESCAPED_UNICODE);
    $tasksJson = json_encode(['직원별 출근 비교', '급여 순위', '업무시간 분석', '기간별 추이'], JSON_UNESCAPED_UNICODE);
    $sortOrder = 35;
    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'employee-stats', '직원통계', 'EMP', 'chart', '직원통계', '직원별 출근일, 급여, 업무시간을 기간별 그래프로 비교합니다.', ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issi', $reportGroupId, $cardsJson, $tasksJson, $sortOrder);
    $stmt->execute();
    $stmt->close();
}

function normalizeReportMenu(mysqli $db): void
{
    $stmt = $db->prepare(
        "INSERT INTO app_menu_groups
            (code, label, sort_order, min_role_level, is_active)
         VALUES
            ('group_reports', '통계/리포트', 100, 50, 1)
         ON DUPLICATE KEY UPDATE
            label = VALUES(label),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if ($stmt) {
        $stmt->execute();
        $stmt->close();
    }

    $reportGroupId = 0;
    $result = $db->query("SELECT id FROM app_menu_groups WHERE code = 'group_reports' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $reportGroupId = (int) ($row['id'] ?? 0);
        $result->free();
    }
    if ($reportGroupId < 1) {
        $result = $db->query("SELECT id FROM app_menu_groups WHERE label = '통계/리포트' LIMIT 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $reportGroupId = (int) ($row['id'] ?? 0);
            $result->free();
        }
    }
    if ($reportGroupId < 1) {
        return;
    }

    $db->query("UPDATE app_menus SET is_active = 0 WHERE page_key IN ('restaurant-compare', 'period-report')");

    $reportMenus = [
        [
            'page_key' => 'integrated-stats',
            'label' => '통합통계',
            'badge' => 'SUM',
            'icon' => 'chart',
            'title' => '통합통계',
            'summary' => '매출, 원가율, 급여, 경비를 합산해 손익 흐름을 확인하고 구매는 참고 지표로 비교합니다.',
            'cards' => ['매출', '원가율', '급여', '경비'],
            'tasks' => ['손익 워터폴', '원가율·급여율·경비율', '구매 참고 비교', '식당별 손익'],
            'sort_order' => 5,
        ],
        [
            'page_key' => 'sales-report',
            'label' => '매출통계',
            'badge' => 'RPT',
            'icon' => 'chart',
            'title' => '매출통계',
            'summary' => '전체 식당과 식당별 매출 흐름을 기간별로 분석합니다.',
            'cards' => ['총매출', '평균매출', '최고매출', '성장률'],
            'tasks' => ['일/월 매출', '요일별 매출', '시간대별 매출', '결제수단별 통계'],
            'sort_order' => 10,
        ],
        [
            'page_key' => 'menu-report',
            'label' => '메뉴통계',
            'badge' => 'TOP',
            'icon' => 'utensils',
            'title' => '메뉴통계',
            'summary' => '메뉴별 판매량, 매출, 원가, 수익성을 분석합니다.',
            'cards' => ['인기메뉴', '고수익', '저수익', '판매중지'],
            'tasks' => ['메뉴 판매 순위', '메뉴별 마진', '식당별 인기 메뉴', '분류별 통계'],
            'sort_order' => 20,
        ],
        [
            'page_key' => 'food-cost',
            'label' => '원가율통계',
            'badge' => 'FCR',
            'icon' => 'percent',
            'title' => '원가율통계',
            'summary' => '매출 대비 식자재 원가와 메뉴별 원가율을 분석합니다.',
            'cards' => ['원가율', '추산 원가', '매출', '개선'],
            'tasks' => ['식당별 원가율', '메뉴별 원가율', '원가 초과 품목', '원가 추이'],
            'sort_order' => 30,
        ],
        [
            'page_key' => 'employee-stats',
            'label' => '직원통계',
            'badge' => 'EMP',
            'icon' => 'chart',
            'title' => '직원통계',
            'summary' => '직원별 출근일, 급여, 업무시간을 기간별 그래프로 비교합니다.',
            'cards' => ['통계 직원', '출근 기록', '총 근무시간', '급여 합계'],
            'tasks' => ['직원별 출근 비교', '급여 순위', '업무시간 분석', '기간별 추이'],
            'sort_order' => 40,
        ],
        [
            'page_key' => 'expense-ratio',
            'label' => '경비통계',
            'badge' => 'EXP',
            'icon' => 'receipt',
            'title' => '경비통계',
            'summary' => '매출 대비 경비 비율과 계정별 경비 구성을 확인합니다.',
            'cards' => ['경비', '경비율', '고정비', '변동비'],
            'tasks' => ['식당별 경비', '계정별 경비 합계', '경비율 분석', '고정비 부담 확인'],
            'sort_order' => 50,
        ],
    ];

    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if (!$stmt) {
        return;
    }

    foreach ($reportMenus as $reportMenu) {
        $cardsJson = json_encode($reportMenu['cards'], JSON_UNESCAPED_UNICODE);
        $tasksJson = json_encode($reportMenu['tasks'], JSON_UNESCAPED_UNICODE);
        $pageKey = (string) $reportMenu['page_key'];
        $label = (string) $reportMenu['label'];
        $badge = (string) $reportMenu['badge'];
        $icon = (string) $reportMenu['icon'];
        $title = (string) $reportMenu['title'];
        $summary = (string) $reportMenu['summary'];
        $sortOrder = (int) $reportMenu['sort_order'];
        $stmt->bind_param(
            'issssssssi',
            $reportGroupId,
            $pageKey,
            $label,
            $badge,
            $icon,
            $title,
            $summary,
            $cardsJson,
            $tasksJson,
            $sortOrder
        );
        $stmt->execute();
    }
    $stmt->close();
}

function normalizeCostHistoryMenu(mysqli $db): void
{
    $systemGroupId = 0;
    $result = $db->query("SELECT group_id FROM app_menus WHERE page_key = 'menu-management' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $systemGroupId = (int) ($row['group_id'] ?? 0);
        $result->free();
    }
    if ($systemGroupId < 1) {
        $result = $db->query('SELECT id FROM app_menu_groups ORDER BY sort_order DESC, id DESC LIMIT 1');
        if ($result) {
            $row = $result->fetch_assoc();
            $systemGroupId = (int) ($row['id'] ?? 0);
            $result->free();
        }
    }
    if ($systemGroupId < 1) {
        return;
    }

    $cardsJson = json_encode(['상품 원가 이력', '직원 급여 이력', '최근 적용일', '수정 가능'], JSON_UNESCAPED_UNICODE);
    $tasksJson = json_encode(['상품 원가 이력 수정', '직원 급여 이력 수정', '적용일 기준값 관리', '초기값 오입력 보정'], JSON_UNESCAPED_UNICODE);
    $sortOrder = 95;
    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'cost-history', '비용이력관리', 'HIS', 'database', '비용이력관리', '상품 원가와 직원 급여 기준값을 적용일별 이력으로 관리하고, 잘못 입력한 이력을 수정합니다.', ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issi', $systemGroupId, $cardsJson, $tasksJson, $sortOrder);
    $stmt->execute();
    $stmt->close();
}

function normalizeSalesManagementMenu(mysqli $db): void
{
    $salesGroupId = 0;
    $result = $db->query("SELECT group_id FROM app_menus WHERE page_key = 'daily-sales' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $salesGroupId = (int) ($row['group_id'] ?? 0);
        $result->free();
    }
    if ($salesGroupId < 1) {
        $result = $db->query("SELECT id FROM app_menu_groups WHERE label = '판매관리' ORDER BY sort_order, id LIMIT 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $salesGroupId = (int) ($row['id'] ?? 0);
            $result->free();
        }
    }
    if ($salesGroupId < 1) {
        return;
    }

    $db->query("UPDATE app_menus SET is_active = 0 WHERE page_key IN ('payments', 'closing')");

    $cardsJson = json_encode(['판매매출', '판매수량', '판매메뉴', '할인액'], JSON_UNESCAPED_UNICODE);
    $tasksJson = json_encode(['메뉴별 판매 내역', '분류별 판매', '업체별 판매 비교', '기간별 판매 확인'], JSON_UNESCAPED_UNICODE);
    $sortOrder = 20;
    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'menu-sales', '메뉴별 판매 내역', 'MENU', 'chart', '메뉴별 판매 내역', '기간과 업체를 기준으로 메뉴별 판매수량, 매출, 할인, 부가세를 확인합니다.', ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issi', $salesGroupId, $cardsJson, $tasksJson, $sortOrder);
    $stmt->execute();
    $stmt->close();
}

function normalizePurchaseLedgerMenu(mysqli $db): void
{
    $purchaseGroupId = 0;
    $result = $db->query("SELECT group_id FROM app_menus WHERE page_key = 'orders' LIMIT 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $purchaseGroupId = (int) ($row['group_id'] ?? 0);
        $result->free();
    }
    if ($purchaseGroupId < 1) {
        $stmt = $db->prepare(
            "INSERT INTO app_menu_groups
                (code, label, sort_order, min_role_level, is_active)
             VALUES
                ('group_purchase', '구매관리', 70, 50, 1)
             ON DUPLICATE KEY UPDATE
                label = VALUES(label),
                sort_order = VALUES(sort_order),
                min_role_level = VALUES(min_role_level),
                is_active = VALUES(is_active)"
        );
        if ($stmt) {
            $stmt->execute();
            $stmt->close();
        }

        $result = $db->query("SELECT id FROM app_menu_groups WHERE code = 'group_purchase' LIMIT 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $purchaseGroupId = (int) ($row['id'] ?? 0);
            $result->free();
        }
    }
    if ($purchaseGroupId < 1) {
        return;
    }

    $vendorCardsJson = json_encode(['거래처', '사용중', '분류', '매입연동'], JSON_UNESCAPED_UNICODE);
    $vendorTasksJson = json_encode(['거래처 등록', '담당자 연락처', '결제조건 관리', '매입장 거래처 연동'], JSON_UNESCAPED_UNICODE);
    $vendorSortOrder = 20;
    $vendorStmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'vendors', '거래처관리', 'VDR', 'users', '거래처관리', '매입장과 연동되는 매입처 정보를 등록하고 연락처, 결제조건을 관리합니다.', ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if ($vendorStmt) {
        $vendorStmt->bind_param('issi', $purchaseGroupId, $vendorCardsJson, $vendorTasksJson, $vendorSortOrder);
        $vendorStmt->execute();
        $vendorStmt->close();
    }

    $cardsJson = json_encode(['월 매입', '일 매입', '매입처', '분류'], JSON_UNESCAPED_UNICODE);
    $tasksJson = json_encode(['일일 매입 입력', '매입처별 집계', '분류별 매입', '엑셀 매입장 반영'], JSON_UNESCAPED_UNICODE);
    $sortOrder = 30;
    $stmt = $db->prepare(
        "INSERT INTO app_menus
            (group_id, page_key, label, badge, icon, title, summary, cards_json, tasks_json, sort_order, min_role_level, is_active)
         VALUES
            (?, 'purchases', '매입장', 'BUY', 'receipt', '매입장', '매입처별 일일 매입금액을 기록하고 기간별 매입 합계를 확인합니다.', ?, ?, ?, 50, 1)
         ON DUPLICATE KEY UPDATE
            group_id = VALUES(group_id),
            label = VALUES(label),
            badge = VALUES(badge),
            icon = VALUES(icon),
            title = VALUES(title),
            summary = VALUES(summary),
            cards_json = VALUES(cards_json),
            tasks_json = VALUES(tasks_json),
            sort_order = VALUES(sort_order),
            min_role_level = VALUES(min_role_level),
            is_active = VALUES(is_active)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issi', $purchaseGroupId, $cardsJson, $tasksJson, $sortOrder);
    $stmt->execute();
    $stmt->close();
}

function syncRoleMenuPermissions(mysqli $db): void
{
    $roleResult = $db->query('SELECT id, code, level FROM app_roles ORDER BY level DESC, id');
    $menuResult = $db->query('SELECT page_key FROM app_menus WHERE is_active = 1 ORDER BY sort_order, id');
    if (!$roleResult || !$menuResult) {
        return;
    }

    $roles = [];
    while ($row = $roleResult->fetch_assoc()) {
        $roles[] = $row;
    }
    $roleResult->free();

    $pageKeys = [];
    while ($row = $menuResult->fetch_assoc()) {
        $pageKeys[] = (string) $row['page_key'];
    }
    $menuResult->free();

    if (!$roles || !$pageKeys) {
        return;
    }

    $stmt = $db->prepare(
        'INSERT IGNORE INTO app_role_permissions (role_id, page_key, can_view, can_manage)
         VALUES (?, ?, ?, ?)'
    );
    foreach ($roles as $role) {
        foreach ($pageKeys as $pageKey) {
            $level = (int) $role['level'];
            $code = (string) $role['code'];
            $canView = $level >= 50 || $pageKey === 'dashboard' ? 1 : 0;
            $canManage = $level >= 50 ? 1 : 0;
            if ($pageKey === 'codes') {
                $canView = $level >= 100 ? 1 : 0;
                $canManage = $level >= 100 ? 1 : 0;
            }
            if ($code === 'super_admin') {
                $canView = 1;
                $canManage = 1;
            }
            $roleId = (int) $role['id'];
            $stmt->bind_param('isii', $roleId, $pageKey, $canView, $canManage);
            $stmt->execute();
        }
    }
    $stmt->close();

    $db->query(
        "UPDATE app_role_permissions p
         JOIN app_roles r ON r.id = p.role_id
         SET p.can_view = IF(r.level >= 100, 1, 0),
             p.can_manage = IF(r.level >= 100, 1, 0)
         WHERE p.page_key = 'codes'"
    );

    $db->query(
        "UPDATE app_role_permissions p
         JOIN app_roles r ON r.id = p.role_id
         SET p.can_view = IF(r.level >= 50, 1, 0),
             p.can_manage = IF(r.level >= 50, 1, 0)
         WHERE p.page_key = 'excel-imports'"
    );
}
