<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("sql204.infinityfree.com", "if0_40327771", "kreisler1130", "if0_40327771_cadets");
$conn->set_charset("utf8");
if ($conn->connect_error) die("DB 연결 실패: " . $conn->connect_error);

$id = $_SESSION['user'];
$user_result = $conn->query("SELECT * FROM cadets WHERE id='$id'");
$user = $user_result->fetch_assoc();
if (!$user) die("로그인된 사용자가 존재하지 않습니다.");

$admin_ids = [20806];
$is_admin = in_array((int)$id, $admin_ids);

// 선택된 중대 (GET 기준)
$selected_company = $_GET['company'] ?? '1중대';

// --- 페이지네이션 설정 ---
$limit = 10;

// 미복귀자 (X) 목록 페이지
$page_x = isset($_GET['page_x']) ? max(1, intval($_GET['page_x'])) : 1;
$offset_x = ($page_x - 1) * $limit;

// 미접속자 (NULL) 목록 페이지
$page_null = isset($_GET['page_null']) ? max(1, intval($_GET['page_null'])) : 1;
$offset_null = ($page_null - 1) * $limit;

// 관리자 & POST 요청일 때 초기화 처리
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_company'])) {
    $reset_company = $conn->real_escape_string($_POST['reset_company']);

    // 해당 중대 전체 returned를 NULL로 초기화
    $conn->query("UPDATE cadets SET returned = NULL WHERE company = '{$reset_company}'");

    // 새로고침 시 재전송 방지 + 메시지 표시용 파라미터
    header("Location: " . $_SERVER['PHP_SELF'] . "?company=" . urlencode($reset_company) . "&reset=1");
    exit;
}

$unit_stats = ['O'=>0,'X'=>0,'NULL'=>0,'total'=>0];
$non_returned = [];
$not_connected = [];
$total_x = 0;
$total_null = 0;

if ($is_admin){

    // 통계
    $stat = $conn->query("
        SELECT 
            CASE 
                WHEN returned='O' THEN 'O'
                WHEN returned='X' THEN 'X'
                ELSE 'NULL'
            END AS status,
            COUNT(*) AS cnt
        FROM cadets
        WHERE company='$selected_company'
        GROUP BY status
    ");
    while($row=$stat->fetch_assoc()) {
        $unit_stats[$row['status']] = $row['cnt'];
    }

    $unit_stats['total'] = $conn->query("
        SELECT COUNT(*) total 
        FROM cadets 
        WHERE company='$selected_company'
    ")->fetch_assoc()['total'];

    // --- 미복귀자(X) 전체 수 ---
    $total_x = $conn->query("
        SELECT COUNT(*) AS cnt 
        FROM cadets 
        WHERE company='$selected_company' AND returned='X'
    ")->fetch_assoc()['cnt'];

    // --- 미복귀자(X) 페이지별 데이터 ---
    $res_x = $conn->query("
        SELECT id, name, grade, platoon, squad
        FROM cadets 
        WHERE company='$selected_company' AND returned='X'
        ORDER BY grade DESC, platoon, squad
        LIMIT $limit OFFSET $offset_x
    ");
    while($row=$res_x->fetch_assoc()) {
        $non_returned[] = $row;
    }

    // --- 미접속(NULL) 전체 수 ---
    $total_null = $conn->query("
        SELECT COUNT(*) AS cnt 
        FROM cadets 
        WHERE company='$selected_company' AND returned IS NULL
    ")->fetch_assoc()['cnt'];

    // --- 미접속(NULL) 페이지별 데이터 ---
    $res_null = $conn->query("
        SELECT id, name, grade, platoon, squad
        FROM cadets 
        WHERE company='$selected_company' AND returned IS NULL
        ORDER BY grade DESC, platoon, squad
        LIMIT $limit OFFSET $offset_null
    ");
    while($row=$res_null->fetch_assoc()) {
        $not_connected[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>복귀현황 - 당직64</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root {
    --green: #086424;
    --green-light: #e9f6ef;
    --border-soft: #e1e4eb;
    --text-main: #222;
    --bg-page: #f5f7fa;
}

/* 기본 */
body {
    margin: 0;
    font-family: 'F4Regular','Noto Sans KR',system-ui,-apple-system,sans-serif;
    color: var(--text-main);
    background: var(--bg-page);
}

.page-wrap-return {
    max-width: 1100px;
    margin: 40px auto 60px;
    padding: 0 20px 10px;
}

/* 상단 타이틀/설명 */
.page-header {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 16px;
}

.page-title {
    font-family: 'F6SemiBold';
    font-size: 26px;
    color: var(--green);
}

.page-sub {
    font-size: 13px;
    color: #666;
}

/* 카드 공통 */
.card {
    background: #fff;
    border-radius: 14px;
    border: 1px solid var(--border-soft);
    box-shadow: 0 6px 18px rgba(0,0,0,0.04);
    padding: 18px 20px 18px;
    box-sizing: border-box;
}

.card + .card {
    margin-top: 18px;
}

/* 상단 요약 카드 */
.summary-card-top {
    display: flex;
    flex-wrap: wrap;
    gap: 14px 24px;
    align-items: center;
    justify-content: space-between;
}

/* 중대 선택 영역 */
.company-select-group {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.company-select-label {
    font-size: 14px;
    color: #555;
}

select {
    padding: 7px 30px 7px 10px;
    border-radius: 8px;
    border: 1px solid var(--green);
    font-size: 14px;
    background: #fff;
    color: #222;
    appearance: none;
    background-image: linear-gradient(45deg, transparent 50%, var(--green) 50%),
                      linear-gradient(135deg, var(--green) 50%, transparent 50%);
    background-position: calc(100% - 12px) 55%, calc(100% - 7px) 55%;
    background-size: 5px 5px, 5px 5px;
    background-repeat: no-repeat;
}

/* 통계 배지 */
.stats-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 13px;
}

.pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 999px;
    background: #f3f5fa;
    border: 1px solid #dde2ee;
}

.pill-label {
    font-size: 12px;
    color: #777;
}

.pill-value {
    font-family: 'F5Medium';
    font-size: 13px;
}

/* 색상 강조 */
.pill-ok .pill-value { color: var(--green); }
.pill-x .pill-value { color: #d9534f; }
.pill-null .pill-value { color: #666; }
.pill-total .pill-value { color: #222; }

/* 초기화 버튼 */
.reset-wrap {
    margin-left: auto;
}

.btn-reset {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 2px;
    padding: 7px 13px;
    border-radius: 999px;
    border: 1px solid #d9534f;
    background: #d9534f;
    color: #fff;
    font-size: 12px;
    cursor: pointer;
    white-space: nowrap;
    font-family: 'F5Medium';
}
.btn-reset:hover {
    background: #c64540;
}

/* 알림 박스 */
.notice-box {
    margin: 14px 0 10px;
    padding: 10px 13px;
    border-radius: 10px;
    background: var(--green-light);
    border-left: 4px solid var(--green);
    font-size: 13px;
}

/* 메인 레이아웃 */
.main-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 1.2fr);
    gap: 18px;
    margin-top: 18px;
}

/* 좌측 패널 (그래프) */
.left-panel .card-title,
.right-panel .card-title {
    font-family: 'F6SemiBold';
    font-size: 16px;
    color: #333;
    margin-bottom: 6px;
}

.left-panel .card-sub {
    font-size: 12px;
    color: #888;
    margin-bottom: 12px;
}

.chart-wrap {
    margin-top: 6px;
    position: relative;
    height: 260px;

    /* 도넛 차트 중앙 정렬 */
    display: flex;
    justify-content: center;
    align-items: center;
}

/* 우측 패널: 명단 카드 */
.list-card {
    margin-bottom: 16px;
}

.list-card:last-of-type {
    margin-bottom: 0;
}

.list-card-header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: 6px;
}

.list-title {
    font-family: 'F6SemiBold';
    font-size: 15px;
    color: #333;
}

.list-count {
    font-size: 12px;
    color: #777;
}

/* 테이블 스타일 */
.table-wrap {
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid var(--border-soft);
    background: #fff;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    font-family: 'F4Regular','Noto Sans KR',system-ui,-apple-system,sans-serif;
}

thead tr {
    background: var(--green);
    color: #fff;
}

th {
    font-family: 'F6SemiBold';
}

th, td {
    padding: 9px 8px;
    text-align: center;
}

tbody tr:nth-child(odd) td {
    background: #fbfcfe;
}

tbody tr:nth-child(even) td {
    background: #f6f8fc;
}

tbody tr:hover td {
    background: #edf6ee;
}

/* 페이지네이션 */
.pagination {
    margin-top: 7px;
    text-align: right;
    font-size: 12px;
}

.pagination a {
    display: inline-block;
    min-width: 22px;
    text-align: center;
    padding: 3px 5px;
    margin-left: 3px;
    border-radius: 999px;
    text-decoration: none;
    color: #555;
    border: 1px solid transparent;
    font-family: 'F4Regular';
}

.pagination a.active {
    background: var(--green);
    color: #fff;
    border-color: var(--green);
    font-weight: 600;
    font-family: 'F6SemiBold';
}

/* 반응형 */
@media (max-width: 900px) {
    .main-layout {
        grid-template-columns: 1fr;
    }
    .page-wrap-return {
        margin-top: 24px;
    }
}

@media (max-width: 640px) {
    .summary-card-top {
        align-items: flex-start;
    }
    .reset-wrap {
        width: 100%;
        margin-top: 4px;
    }
    .reset-wrap form {
        width: 100%;
    }
    .btn-reset {
        width: 100%;
        justify-content: center;
    }
    .pagination {
        text-align: center;
    }
}
</style>
</head>

<body>
<?php include("header.php"); ?>

<div class="page-wrap-return">

    <div class="page-header">
        <div class="page-title">복귀현황</div>
        <div class="page-sub">
            중대별 복귀(O) / 미복귀(X) / 미접속(NULL) 현황을 한눈에 확인합니다.
        </div>
    </div>

    <?php if ($is_admin): ?>

        <?php if (isset($_GET['reset']) && $_GET['reset'] == '1'): ?>
            <div class="notice-box">
                ✅ <strong><?= htmlspecialchars($selected_company, ENT_QUOTES, 'UTF-8') ?></strong> 전체 인원의 복귀 상태를
                <strong>미접속(NULL)</strong>으로 초기화했습니다.
            </div>
        <?php endif; ?>

        <!-- 상단 요약 카드 -->
        <div class="card summary-card-top">
            <div class="company-select-group">
                <div class="company-select-label">📌 중대 선택</div>
                <form method="GET" id="companyForm">
                    <select name="company" onchange="document.getElementById('companyForm').submit()">
                        <?php for($i=1;$i<=8;$i++): $c="{$i}중대"; ?>
                            <option value="<?= $c ?>" <?=($selected_company==$c?'selected':'')?>><?= $c ?></option>
                        <?php endfor; ?>
                        <!-- 페이지 정보 유지 -->
                        <input type="hidden" name="page_x" value="<?= $page_x ?>">
                        <input type="hidden" name="page_null" value="<?= $page_null ?>">
                    </select>
                </form>
            </div>

            <div class="stats-pills">
                <div class="pill pill-ok">
                    <span class="pill-label">복귀(O)</span>
                    <span class="pill-value"><?= $unit_stats['O'] ?>명</span>
                </div>
                <div class="pill pill-x">
                    <span class="pill-label">미복귀(X)</span>
                    <span class="pill-value"><?= $unit_stats['X'] ?>명</span>
                </div>
                <div class="pill pill-null">
                    <span class="pill-label">미접속(NULL)</span>
                    <span class="pill-value"><?= $unit_stats['NULL'] ?>명</span>
                </div>
                <div class="pill pill-total">
                    <span class="pill-label">총원</span>
                    <span class="pill-value"><?= $unit_stats['total'] ?>명</span>
                </div>
            </div>

            <div class="reset-wrap">
                <form method="POST"
                    onsubmit="return confirm('정말로 <?= htmlspecialchars($selected_company, ENT_QUOTES, 'UTF-8') ?> 전체 인원의 복귀 상태를 미접속(NULL)으로 초기화하시겠습니까?');">
                    <input type="hidden" name="reset_company" value="<?= htmlspecialchars($selected_company, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn-reset">
                        🔄 <?= htmlspecialchars($selected_company, ENT_QUOTES, 'UTF-8') ?> 전체 미접속(초기화)
                    </button>
                </form>
            </div>
        </div>

        <!-- 메인 레이아웃: 좌(그래프) / 우(명단) -->
        <div class="main-layout">

            <!-- 좌측: 도넛 그래프 -->
            <div class="left-panel">
                <div class="card">
                    <div class="card-title"><?= htmlspecialchars($selected_company, ENT_QUOTES, 'UTF-8') ?> 복귀 통계</div>
                    <div class="card-sub">
                        비율이 직관적으로 보이도록 도넛 차트로 표시됩니다.
                    </div>
                    <div class="chart-wrap">
                        <canvas id="returnChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- 우측: 명단들 -->
            <div class="right-panel">
                <!-- 미복귀자 -->
                <div class="card list-card">
                    <div class="list-card-header">
                        <div class="list-title">미복귀자 명단</div>
                        <div class="list-count">
                            총 <?= $total_x ?>명
                        </div>
                    </div>

                    <?php if (count($non_returned) > 0): ?>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>교번</th>
                                        <th>이름</th>
                                        <th>학년</th>
                                        <th>소대</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach($non_returned as $c): ?>
                                    <tr>
                                        <td><?= $c['id'] ?></td>
                                        <td><?= $c['name'] ?></td>
                                        <td><?= $c['grade'] ?></td>
                                        <td><?= $c['platoon'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php
                            $total_pages_x = ($limit > 0) ? ceil($total_x / $limit) : 1;
                            if ($total_pages_x < 1) $total_pages_x = 1;
                        ?>
                        <div class="pagination">
                        <?php for ($i = 1; $i <= $total_pages_x; $i++): ?>
                            <?php
                                $is_active = ($i == $page_x);
                                $url = "?company=" . urlencode($selected_company) . "&page_x=" . $i . "&page_null=" . $page_null;
                            ?>
                            <a href="<?= $url ?>" class="<?= $is_active ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size:13px; color:#666; margin-top:4px;">
                            ✅ 미복귀 인원이 없습니다.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 미접속자 -->
                <div class="card list-card">
                    <div class="list-card-header">
                        <div class="list-title">미접속자 명단</div>
                        <div class="list-count">
                            총 <?= $total_null ?>명
                        </div>
                    </div>

                    <?php if (count($not_connected) > 0): ?>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>교번</th>
                                        <th>이름</th>
                                        <th>학년</th>
                                        <th>소대</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach($not_connected as $c): ?>
                                    <tr>
                                        <td><?= $c['id'] ?></td>
                                        <td><?= $c['name'] ?></td>
                                        <td><?= $c['grade'] ?></td>
                                        <td><?= $c['platoon'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php
                            $total_pages_null = ($limit > 0) ? ceil($total_null / $limit) : 1;
                            if ($total_pages_null < 1) $total_pages_null = 1;
                        ?>
                        <div class="pagination">
                        <?php for ($i = 1; $i <= $total_pages_null; $i++): ?>
                            <?php
                                $is_active = ($i == $page_null);
                                $url = "?company=" . urlencode($selected_company) . "&page_x=" . $page_x . "&page_null=" . $i;
                            ?>
                            <a href="<?= $url ?>" class="<?= $is_active ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size:13px; color:#666; margin-top:4px;">
                            ✅ 미접속 인원이 없습니다.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- 비관리자 접근 시 -->
        <div class="card" style="margin-top:10px;">
            이 페이지는 관리자 전용입니다.
        </div>
    <?php endif; ?>
</div>

<script>
<?php if($is_admin): ?>
new Chart(document.getElementById('returnChart'), {
    type:'doughnut',
    data:{
        labels:['복귀(O)','미복귀(X)','미접속(NULL)'],
        datasets:[{
            data:[<?= $unit_stats['O'] ?>,<?= $unit_stats['X'] ?>,<?= $unit_stats['NULL'] ?>],
            backgroundColor:['#086424','#d9534f','#999'],
            hoverOffset: 4
        }]
    },
    options:{
        cutout:'60%',
        plugins:{
            legend:{
                position:'bottom',
                labels:{
                    boxWidth:12,
                    padding: 10
                }
            }
        }
    }
});
<?php endif; ?>
</script>

<?php $conn->close(); ?>
<?php include("footer.php"); ?>
</body>
</html>
