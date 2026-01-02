<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include("header.php");

// =====================================
//  한국 시간 설정
// =====================================
date_default_timezone_set('Asia/Seoul');

// =====================================
//  DB 연결
// =====================================
$conn = new mysqli(
    "sql204.infinityfree.com",
    "if0_40327771",
    "kreisler1130",
    "if0_40327771_cadets"
);
$conn->set_charset("utf8");
if ($conn->connect_error) die("DB 연결 실패: " . $conn->connect_error);

// =====================================
//  로그인한 사용자의 관리자 여부 판단
// =====================================
$is_admin = isset($_SESSION['user_position']) && $_SESSION['user_position'] === 'admin';

// =====================================
//  중대 선택 로직 (GET/POST 모두 유지)
// =====================================
$company = "1중대";
if (isset($_POST['company'])) $company = $_POST['company'];
if (isset($_GET['company']))  $company = $_GET['company'];

// =====================================
//  handover 저장 처리
// =====================================
$handover_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['handover_content']) && $is_admin) {

    $content = trim($_POST['handover_content']);

    if ($content !== "") {

        // 기존 1개만 유지하고 싶으므로 전체 삭제 후 insert
        $conn->query("DELETE FROM handover");

        $stmt = $conn->prepare("INSERT INTO handover (content) VALUES (?)");
        $stmt->bind_param("s", $content);
        $stmt->execute();
        $stmt->close();

        $handover_message = "인수인계 내용이 저장되었습니다.";
    } else {
        $handover_message = "내용이 비어 있습니다.";
    }
}

// =====================================
//  handover 기존 내용 불러오기
// =====================================
$handover_content = "";
$res = $conn->query("SELECT content FROM handover ORDER BY id DESC LIMIT 1");
if ($row = $res->fetch_assoc()) {
    $handover_content = $row['content'];
}

// =====================================
//  현재 요일
// =====================================
$weekday = date('w');
$weeknames = ['일','월','화','수','목','금','토'];
$weekday_kor = $weeknames[$weekday];

// =====================================
//  공통 인원 계산 함수들
// =====================================
function formatCount($total, $female, $useDotForZero = false) {
    if ($total == 0 && $useDotForZero) {
        return '·';
    }
    return $total . '(' . $female . ')';
}

function count_by_grade($conn, $company, $grade, $rowWhere = null, $passWhere = null) {
    $sql = "
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN gender='여' THEN 1 ELSE 0 END) AS female
        FROM cadets
        WHERE company = ? AND grade = ?
    ";
    if ($rowWhere !== null) $sql .= " AND $rowWhere";
    if ($passWhere !== null) $sql .= " AND $passWhere";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $company, $grade);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: ['total'=>0,'female'=>0];

    return [(int)$row['total'], (int)$row['female']];
}

function count_by_pass_all_grades($conn, $company, $rowWhere = null, $passWhere = null) {
    $sql = "
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN gender='여' THEN 1 ELSE 0 END) AS female
        FROM cadets
        WHERE company = ?
    ";
    if ($rowWhere !== null) $sql .= " AND $rowWhere";
    if ($passWhere !== null) $sql .= " AND $passWhere";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $company);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: ['total'=>0,'female'=>0];

    return ['total'=>(int)$row['total'], 'female'=>(int)$row['female']];
}

function build_row_data($conn, $company, $rowWhere = null, $weekday = null) {

    if ($weekday === null) $weekday = date('w');

    $passWhere_excluded = "
        (
            pass = '해외파견' OR
            pass = '휴학' OR
            pass = '청원휴가' OR
            pass = '입실'
    ";

    if ($weekday == 5) {
        $passWhere_excluded .= " OR pass = '금박'";
    } elseif ($weekday == 6) {
        $passWhere_excluded .= " OR pass = '금박' OR pass = '토박'";
    }
    $passWhere_excluded .= ")";

    $total_grades = [];
    $excluded_grades = [];
    $current_grades = [];

    $total_sum = ['total'=>0, 'female'=>0];
    $excluded_sum = ['total'=>0, 'female'=>0];

    for ($g = 1; $g <= 4; $g++) {

        list($t, $f) = count_by_grade($conn, $company, $g, $rowWhere, null);
        $total_grades[$g] = ['total'=>$t,'female'=>$f];
        $total_sum['total']  += $t;
        $total_sum['female'] += $f;

        list($e_t, $e_f) = count_by_grade($conn, $company, $g, $rowWhere, $passWhere_excluded);
        $excluded_grades[$g] = ['total'=>$e_t,'female'=>$e_f];
        $excluded_sum['total']  += $e_t;
        $excluded_sum['female'] += $e_f;

        $current_grades[$g] = [
            'total'  => max(0, $t - $e_t),
            'female' => max(0, $f - $e_f)
        ];
    }

    $current_sum = [
        'total'=>max(0, $total_sum['total'] - $excluded_sum['total']),
        'female'=>max(0, $total_sum['female'] - $excluded_sum['female'])
    ];

    $categories = [];
    $categories[1] = count_by_pass_all_grades($conn, $company, $rowWhere, "pass = '해외파견'");
    $categories[2] = count_by_pass_all_grades($conn, $company, $rowWhere, "pass = '휴학'");
    $categories[3] = count_by_pass_all_grades($conn, $company, $rowWhere, "pass = '청원휴가'");

    $passCondition = "0=1";
    if ($weekday == 5) $passCondition = "pass = '금박'";
    elseif ($weekday == 6) $passCondition = "(pass = '금박' OR pass = '토박')";

    $categories[4] = count_by_pass_all_grades($conn, $company, $rowWhere, $passCondition);
    $categories[5] = count_by_pass_all_grades($conn, $company, $rowWhere, "pass = '입실'");
    $categories[6] = count_by_pass_all_grades($conn, $company, $rowWhere, "pass IS NULL");

    $subtotal_total = 0;
    $subtotal_female = 0;

    for ($i = 1; $i <= 5; $i++) {
        $subtotal_total  += $categories[$i]['total'];
        $subtotal_female += $categories[$i]['female'];
    }

    return [
        'total_grades'   => $total_grades,
        'total_sum'      => $total_sum,
        'current_grades' => $current_grades,
        'current_sum'    => $current_sum,
        'categories'     => $categories,
        'subtotal'       => ['total'=>$subtotal_total,'female'=>$subtotal_female]
    ];
}

// =====================================
//  인원현황 row 정의
// =====================================
$row_defs = [
    '계'          => null,
    '중본/위원회' => "platoon = '본부'",
    '1소대'       => "platoon = '1'",
    '2소대'       => "platoon = '2'",
    '3소대'       => "platoon = '3'",
    '4소대'       => "platoon = '4'",
    '파견/휴학'   => "platoon IS NULL"
];

$row_data = [];
foreach ($row_defs as $label => $where) {
    $row_data[$label] = build_row_data($conn, $company, $where, $weekday);
}

// =====================================
//  당직근무자용 함수 & 데이터
// =====================================
function get_duty_names($conn, $company, $duty_date) {
    $sql = "
        SELECT
            (SELECT name FROM cadets WHERE id = d.officer_id LIMIT 1) AS officer_name,
            (SELECT name FROM cadets WHERE id = d.nco_id     LIMIT 1) AS nco_name
        FROM duty_cycle d
        WHERE d.company = ? AND d.duty_date = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $company, $duty_date);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return ['officer_name' => '', 'nco_name' => ''];
    }
    return [
        'officer_name' => $row['officer_name'] ?? '',
        'nco_name'     => $row['nco_name'] ?? ''
    ];
}

// 날짜 표시 포맷들
function format_duty_display_date($dateStr) {
    return "‘" . date('y.  m.  d.', strtotime($dateStr));
}
function format_mmdd($dateStr) {
    return date('m.d', strtotime($dateStr));
}

// 오늘 / 내일
$today    = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// 당직 rows
$duty_rows = [];
foreach ([$today, $tomorrow] as $d) {
    $names = get_duty_names($conn, $company, $d);
    $duty_rows[] = [
        'date_raw'      => $d,
        'date_display'  => format_duty_display_date($d),
        'officer_name'  => $names['officer_name'],
        'nco_name'      => $names['nco_name']
    ];
}

// =====================================
//  출타현황용 함수 & 데이터 (leave + cadets)
// =====================================
function get_leave_data_by_date($conn, $company, $date) {
    $sql = "
        SELECT 
            l.id      AS cadet_id,
            l.reason  AS reason,
            c.grade   AS grade,
            c.name    AS name
        FROM `leave` l
        JOIN cadets c ON l.id = c.id
        WHERE l.l_date = ? AND c.company = ?
        ORDER BY c.grade DESC, c.id ASC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $date, $company);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    $stmt->close();
    return $rows;
}

$leave_today    = get_leave_data_by_date($conn, $company, $today);    // 출타 실시
$leave_tomorrow = get_leave_data_by_date($conn, $company, $tomorrow); // 출타 예정

$leave_total = count($leave_today) + count($leave_tomorrow);
$leave_max_rows = max(count($leave_today), count($leave_tomorrow));
?>
<link rel="stylesheet" href="numbers.css">

<div class="page-wrap">

    <!-- ======== 상단 중대 선택 + PDF 버튼 ======== -->
    <div class="top-controls">
        <div class="select-box">
            <form method="GET" onchange="this.submit()">
                <select name="company">
                    <?php
                    $companies = ["1중대","2중대","3중대","4중대","5중대","6중대","7중대","8중대"];
                    foreach ($companies as $c) {
                        $sel = ($company == $c) ? "selected" : "";
                        echo "<option value='$c' $sel>$c</option>";
                    }
                    ?>
                </select>
            </form>
        </div>
        <button class="print-btn" onclick="window.print()">PDF로 저장 / 인쇄</button>
    </div>

    <!-- ============= 실제 인쇄 영역 ============= -->
    <div id="print-area">

        <!-- ======== 제목 / 날짜 ======== -->
        <table class="top-head-table">
            <tr>
                <td class="title-cell">
                    <div class="title-text"><?= htmlspecialchars($company) ?> 부대운영일지</div>
                    <div class="title-underline"></div>

                    <div class="date-line">
                        (
                        '<input type="text" maxlength="2" class="inline-input small" value="<?= date('y') ?>">
                        .
                        <input type="text" maxlength="2" class="inline-input small" value="<?= date('m') ?>">
                        .
                        <input type="text" maxlength="2" class="inline-input small" value="<?= date('d') ?>">
                        .
                        (<input type="text" maxlength="1" class="inline-input tiny" value="<?= $weekday_kor ?>">
                        )
                        <input type="text" maxlength="5" class="inline-input medium" value="06:00">
                        기준 / 날씨:
                        <input type="text" maxlength="10" class="inline-input large">
                        )
                    </div>
                </td>

                <td class="sign-cell">
                    <table class="sign-table">
                        <tr><th>당직사관생도</th><th>중대장생도</th></tr>
                        <tr><td>&nbsp;</td><td>&nbsp;</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- ======== 인원현황 제목 ======== -->
        <div class="section-title-row">
            <span class="checkbox-box"></span>
            <span class="section-title">인원현황</span>
            <span class="female-hint">( ) : 여생도</span>
        </div>

        <!-- ======== 인원현황 표 ======== -->
        <table class="table-status">
            <thead>
                <tr>
                    <th rowspan="2" class="col-label">구분</th>

                    <th colspan="4" class="group-header">총원</th>
                    <th colspan="7" class="group-header">열외내용</th>
                    <th colspan="4" class="group-header">현재원</th>
                </tr>
                <tr>
                    <th class="sub-header small">1</th>
                    <th class="sub-header small">2</th>
                    <th class="sub-header small">3</th>
                    <th class="sub-header small">4</th>

                    <th class="sub-header">소계</th>
                    <th class="sub-header">① 해파</th>
                    <th class="sub-header">② 휴학</th>
                    <th class="sub-header">③ 휴가</th>
                    <th class="sub-header">④ 외박</th>
                    <th class="sub-header">⑤ 입실</th>
                    <th class="sub-header">⑥ 기타</th>

                    <th class="sub-header small">1</th>
                    <th class="sub-header small">2</th>
                    <th class="sub-header small">3</th>
                    <th class="sub-header small">4</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($row_defs as $label => $_ignore):
                    $d = $row_data[$label];
                ?>
                <tr>
                    <td class="row-label" rowspan="2"><?= $label ?></td>

                    <td class="cell blue" colspan="4">
                        <?= formatCount($d['total_sum']['total'], $d['total_sum']['female']) ?>
                    </td>

                    <td class="cell blue" rowspan="2">
                        <?= formatCount($d['subtotal']['total'], $d['subtotal']['female']) ?>
                    </td>

                    <?php
                    $useDotZero = ($label === '계') ? false : true;
                    for ($i = 1; $i <= 6; $i++):
                        $c = $d['categories'][$i];
                    ?>
                        <td class="cell" rowspan="2">
                            <?= formatCount($c['total'], $c['female'], $useDotZero) ?>
                        </td>
                    <?php endfor; ?>

                    <td class="cell blue" colspan="4">
                        <?= formatCount($d['current_sum']['total'], $d['current_sum']['female']) ?>
                    </td>
                </tr>

                <tr>
                    <?php for ($g = 1; $g <= 4; $g++): ?>
                        <td class="cell small">
                            <?= formatCount($d['total_grades'][$g]['total'], $d['total_grades'][$g]['female']) ?>
                        </td>
                    <?php endfor; ?>

                    <?php for ($g = 1; $g <= 4; $g++): ?>
                        <td class="cell small">
                            <?= formatCount($d['current_grades'][$g]['total'], $d['current_grades'][$g]['female']) ?>
                        </td>
                    <?php endfor; ?>
                </tr>

                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ==========================================
              인수인계 / 파견·휴학 박스
        ========================================== -->
        <div class="handover-container">
            <table class="handover-table">
                <tr>
                    <td>
                        <?php if ($is_admin): ?>
                            <form method="post" class="handover-form">
                                <input type="hidden" name="company" value="<?= htmlspecialchars($company) ?>">

                                <?php if ($handover_message): ?>
                                    <div class="handover-message"><?= htmlspecialchars($handover_message) ?></div>
                                <?php endif; ?>

                                <textarea
                                    name="handover_content"
                                    class="handover-textarea"
                                    placeholder="여기에 인수인계 / 파견·휴학 상세 내용을 입력하세요."
                                ><?= htmlspecialchars($handover_content) ?></textarea>

                                <div class="handover-buttons">
                                    <button type="submit" class="btn-save-handover">내용 저장</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="handover-view">
                                <?= $handover_content ? nl2br(htmlspecialchars($handover_content)) : "&nbsp;" ?>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ==========================================
              🔶 출타 현황 표 (핸드오버 아래, 당직근무자 위)
        ========================================== -->
        <div class="section-title-row">
            <span class="checkbox-box"></span>
            <span class="section-title">
                출타현황: <?= $leave_total ?>명
            </span>
        </div>

        <table class="leave-table">
            <thead>
                <tr>
                    <th rowspan="2" class="leave-col-index">구분</th>
                    <th colspan="4" class="leave-group-header">
                        출타 실시 (<?= format_mmdd($today) ?>)
                    </th>
                    <th colspan="4" class="leave-group-header">
                        출타 예정 (<?= format_mmdd($tomorrow) ?>)
                    </th>
                </tr>
                <tr>
                    <th class="leave-sub-col">학년</th>
                    <th class="leave-sub-col">교번</th>
                    <th class="leave-sub-col">성명</th>
                    <th class="leave-sub-col">사유</th>
                    <th class="leave-sub-col">학년</th>
                    <th class="leave-sub-col">교번</th>
                    <th class="leave-sub-col">성명</th>
                    <th class="leave-sub-col">사유</th>
                </tr>
            </thead>
            <tbody>
            <?php for ($i = 0; $i < $leave_max_rows; $i++): 
                $t = $leave_today[$i]    ?? null;
                $f = $leave_tomorrow[$i] ?? null;
            ?>
                <tr>
                    <td class="leave-col-index"><?= $i + 1 ?></td>

                    <!-- 출타 실시 -->
                    <td class="leave-cell">
                        <?= $t ? (int)$t['grade'] : '&nbsp;' ?>
                    </td>
                    <td class="leave-cell">
                        <?= $t ? htmlspecialchars($t['cadet_id']) : '&nbsp;' ?>
                    </td>
                    <td class="leave-cell">
                        <?= $t ? htmlspecialchars($t['name']) : '&nbsp;' ?>
                    </td>
                    <td class="leave-cell">
                        <?= $t ? htmlspecialchars($t['reason']) : '&nbsp;' ?>
                    </td>

                    <!-- 출타 예정 -->
                    <td class="leave-cell">
                        <?= $f ? (int)$f['grade'] : '&nbsp;' ?>
                    </td>
                    <td class="leave-cell">
                        <?= $f ? htmlspecialchars($f['cadet_id']) : '&nbsp;' ?>
                    </td>
                    <td class="leave-cell">
                        <?= $f ? htmlspecialchars($f['name']) : '&nbsp;' ?>
                    </td>
                    <td class="leave-cell">
                        <?= $f ? htmlspecialchars($f['reason']) : '&nbsp;' ?>
                    </td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>

        <!-- ==========================================
              🔵 당직근무자 표 (맨 아래)
        ========================================== -->
        <div class="section-title-row">
            <span class="checkbox-box"></span>
            <span class="section-title">당직근무자</span>
        </div>

        <table class="duty-table">
            <thead>
                <tr>
                    <th rowspan="2" class="duty-col-date">일자</th>
                    <th colspan="2" class="duty-col-officer">당직사관생도</th>
                    <th colspan="2" class="duty-col-nco">당직부사관생도</th>
                </tr>
                <tr>
                    <th class="duty-sub-col">직책</th>
                    <th class="duty-sub-col">성명</th>
                    <th class="duty-sub-col">직책</th>
                    <th class="duty-sub-col">성명</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($duty_rows as $idx => $dr):
                $key_officer = "duty_role_" . $company . "_" . $dr['date_raw'] . "_officer";
                $key_nco     = "duty_role_" . $company . "_" . $dr['date_raw'] . "_nco";
            ?>
                <tr>
                    <td class="duty-cell-date">
                        <?= htmlspecialchars($dr['date_display']) ?>
                    </td>
                    <!-- 당직사관생도: 직책 / 성명 -->
                    <td class="duty-cell-role">
                        <span class="duty-role"
                              contenteditable="true"
                              data-duty-role-key="<?= htmlspecialchars($key_officer) ?>"></span>
                    </td>
                    <td class="duty-cell-name">
                        <?= htmlspecialchars($dr['officer_name']) ?>
                    </td>
                    <!-- 당직부사관생도: 직책 / 성명 -->
                    <td class="duty-cell-role">
                        <span class="duty-role"
                              contenteditable="true"
                              data-duty-role-key="<?= htmlspecialchars($key_nco) ?>"></span>
                    </td>
                    <td class="duty-cell-name">
                        <?= htmlspecialchars($dr['nco_name']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    </div><!-- print-area 끝 -->
</div><!-- page-wrap 끝 -->

<script>
document.addEventListener('DOMContentLoaded', function () {
    // ===== 인수인계 textarea 자동 높이 =====
    var textarea = document.querySelector('.handover-textarea');
    if (textarea) {
        function autoResize() {
            textarea.style.height = 'auto';
            textarea.style.height = textarea.scrollHeight + 'px';
        }
        autoResize();
        textarea.addEventListener('input', autoResize);
    }

    // ===== 당직근무자 직책 contenteditable + localStorage =====
    if (window.localStorage) {
        var dutyRoles = document.querySelectorAll('[data-duty-role-key]');
        dutyRoles.forEach(function (el) {
            var key = el.getAttribute('data-duty-role-key');
            var saved = localStorage.getItem(key);
            if (saved !== null) {
                el.textContent = saved;
            }
            el.addEventListener('input', function () {
                localStorage.setItem(key, el.textContent.trim());
            });
        });
    }
});
</script>

<?php include("footer.php"); ?>
