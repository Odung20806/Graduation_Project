<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 로그인 체크
$user_id = $_SESSION['user'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

// DB 연결
$conn = new mysqli("sql204.infinityfree.com", "if0_40327771", "kreisler1130", "if0_40327771_cadets");
$conn->set_charset("utf8");
if ($conn->connect_error) die("DB 연결 실패: " . $conn->connect_error);

// ---------- AJAX 업데이트 / 삭제 처리 ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');

    $action = $_POST['action'];

    if ($action === 'update') {
        $pk    = intval($_POST['no'] ?? 0);   // PK: no
        $field = $_POST['field'] ?? '';
        $value = $_POST['value'] ?? '';

        // 수정 가능한 컬럼만 허용
        $allowed = ['id', 'type', 'l_date', 'day', 'depart_time', 'return_time', 'occation', 'reason', 'clothes'];
        if ($pk <= 0 || !in_array($field, $allowed, true)) {
            echo json_encode(['success' => false, 'message' => '잘못된 요청입니다.']);
            exit;
        }

        // 공백 정리
        $value = trim($value);

        $sql = "UPDATE `leave` SET `$field` = ? WHERE `no` = ?";
        $stmt_ajax = $conn->prepare($sql);
        if (!$stmt_ajax) {
            echo json_encode(['success' => false, 'message' => '쿼리 준비 실패']);
            exit;
        }
        $stmt_ajax->bind_param("si", $value, $pk);
        $ok = $stmt_ajax->execute();
        echo json_encode(['success' => (bool)$ok]);
        exit;
    }

    if ($action === 'delete') {
        $pk = intval($_POST['no'] ?? 0);
        if ($pk <= 0) {
            echo json_encode(['success' => false, 'message' => '잘못된 요청입니다.']);
            exit;
        }
        $sql = "DELETE FROM `leave` WHERE `no` = ?";
        $stmt_ajax = $conn->prepare($sql);
        if (!$stmt_ajax) {
            echo json_encode(['success' => false, 'message' => '쿼리 준비 실패']);
            exit;
        }
        $stmt_ajax->bind_param("i", $pk);
        $ok = $stmt_ajax->execute();
        echo json_encode(['success' => (bool)$ok]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => '알 수 없는 작업']);
    exit;
}

// ---------------- 여기부터 이 페이지 전용 코드 ----------------

// 한국 시간
date_default_timezone_set('Asia/Seoul');

// 선택 날짜 (기본: 오늘)
$selected_date = $_GET['date'] ?? date('Y-m-d');

// 형식 검증
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
    $selected_date = date('Y-m-d');
}

// 선택일 포함 7일 범위
$start_date = $selected_date;
$end_date   = date('Y-m-d', strtotime($selected_date . ' +6 days'));

// leave 테이블에서 해당 기간의 기록 조회
// 🔽 정렬: 특별외출 → 평일외출 → 그 외, 같은 종류 내에서는 날짜 오름차순
$sql = "
    SELECT *
    FROM `leave`
    WHERE l_date BETWEEN ? AND ?
    ORDER BY FIELD(type, '특별외출', '평일외출'), l_date ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();

// 요일 계산용 배열 (day 컬럼이 비어있을 때 대비용)
$weekNames = ['일', '월', '화', '수', '목', '금', '토'];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>외출 기록 조회 (7일 범위)</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        /* ===== Freesentation 폰트 설정 ===== */
        @font-face {
          font-family: 'Freesentation7Bold';
          src: url('Freesentation-7Bold.ttf') format('truetype');
          font-weight: normal;
          font-style: normal;
        }

        @font-face {
          font-family: 'Freesentation6SemiBold';
          src: url('Freesentation-6SemiBold.ttf') format('truetype');
          font-weight: normal;
          font-style: normal;
        }

        @font-face {
          font-family: 'Freesentation5Medium';
          src: url('Freesentation-5Medium.ttf') format('truetype');
          font-weight: normal;
          font-style: normal;
        }

        @font-face {
          font-family: 'Freesentation4Regular';
          src: url('Freesentation-4Regular.ttf') format('truetype');
          font-weight: normal;
          font-style: normal;
        }

        body {
            font-family: 'Freesentation4Regular', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            margin: 0;
            background: #f3f5f6;
        }

        /* 페이지 중앙 정렬 + 폭 제한 */
        .page-content {
            max-width: 1100px;
            margin: 0 auto;
            padding: 24px 16px 48px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        h2 {
            margin: 0 0 8px;
            text-align: center;
            font-size: 22px;
            font-family: 'Freesentation7Bold', system-ui;
            color: #222;
        }

        .range-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 999px;
            background: #e9f6ef;
            color: #086424;
            font-size: 12px;
            margin-bottom: 18px;
            font-family: 'Freesentation5Medium', system-ui;
        }

        .range-pill span.label {
            font-family: 'Freesentation6SemiBold', system-ui;
        }

        .wrap {
            width: 100%;
            display:flex;
            justify-content:center;
            margin-top: 4px;
        }

        .calendar-wrapper {
            background:#fff;
            border-radius:16px;
            box-shadow:0 2px 10px rgba(0,0,0,0.08);
            padding:18px 20px 16px;
        }

        .submit-btn {
            margin-top:12px;
            padding:8px 16px;
            border:none;
            border-radius:999px;
            background:#086424;
            color:#fff;
            cursor:pointer;
            font-size:14px;
            font-family: 'Freesentation5Medium', system-ui;
        }
        .submit-btn:hover {
            opacity:0.92;
        }

        /* 표: 양 옆 여백을 두고 중앙 정렬 */
        table {
            border-collapse: collapse;
            width: 100%;
            max-width: 1100px;
            margin: 26px auto 0;
            background:#fff;
            border-radius:14px;
            overflow:hidden;
            box-shadow:0 2px 10px rgba(0,0,0,0.08);
        }
        th, td {
            border-bottom: 1px solid #eef0f2;
            padding: 8px 10px;
            text-align: center;
            font-size: 13px;
            word-break: break-all;
        }
        th {
            background: #f6f7f8;
            font-weight: 600;
            font-family: 'Freesentation6SemiBold', system-ui;
        }
        td {
            font-family: 'Freesentation4Regular', system-ui;
        }
        tr:last-child td {
            border-bottom:none;
        }

        tbody tr:nth-child(even) {
            background: #fafbfc;
        }

        tbody tr:hover {
            background:#e9f6ef;
        }

        .no-data {
            padding: 16px;
            text-align:center;
            color:#666;
        }

        /* 인라인 편집용 스타일 */
        td.editable {
            cursor: pointer;
        }
        td.editable.editing {
            background: #fff7d6;
        }
        .inline-input,
        .inline-select {
            width: 100%;
            box-sizing: border-box;
            border: 1px solid #cfd4dc;
            border-radius: 6px;
            padding: 4px 6px;
            font-size: 12px;
            font-family: 'Freesentation4Regular', system-ui;
        }

        .delete-btn {
            border:none;
            background:transparent;
            color:#cc3333;
            font-size:14px;
            cursor:pointer;
            padding:2px 6px;
        }
        .delete-btn:hover {
            color:#ff0000;
        }

        /* 달력 */
        .calendar {
          width: 360px;
          max-width: 100%;
          margin: 0 auto;
        }
        .cal-header {
          display:flex;
          justify-content:space-between;
          align-items:center;
          font-size:16px;
          font-family: 'Freesentation6SemiBold', system-ui;
          margin-bottom:10px;
          color:#222;
        }
        .cal-header button {
          border:none;
          background:none;
          font-size:20px;
          cursor:pointer;
          color:#086424;
        }
        .cal-weekdays {
          display:grid;
          grid-template-columns:repeat(7,1fr);
          text-align:center;
          font-size:11px;
          margin-bottom:6px;
          color:#888;
          font-family: 'Freesentation5Medium', system-ui;
        }
        .cal-grid {
          display:grid;
          grid-template-columns:repeat(7,1fr);
          row-gap:6px;
          column-gap:0;
          text-align:center;
        }
        .cal-grid div {
          padding:8px 0;
          cursor:pointer;
          border-radius:0;
          font-size: 13px;
          font-family: 'Freesentation4Regular', system-ui;
          box-sizing: border-box;
          transition: background-color 0.15s ease, color 0.15s ease;
        }
        .cal-grid div:not(.selected):hover {
          background:#edf0f2;
        }
        .today {
          background:#f4f4f4;
        }
        .selected {
          background:#d9f2e2;
          color:#086424;
          border-radius:0;
        }
        .week-start.selected {
          border-radius:999px 0 0 999px;
        }
        .week-end.selected {
          border-radius:0 999px 999px 0;
        }
        .today.selected {
          background:#d9f2e2;
          color:#086424;
        }

        footer {
            margin-top: 40px;
        }

        @media (max-width: 600px) {
            .calendar-wrapper {
                width: 100%;
                padding:16px 14px 14px;
            }
            h2 {
                font-size: 18px;
            }
            th, td {
                font-size: 12px;
                padding:6px 4px;
            }
        }
    </style>
</head>
<body>
<?php include("header.php"); ?>

<div class="page-content">
    <h2>외출 기록 조회</h2>

    <div class="range-pill">
        <span class="label">조회 기간</span>
        <span><?= htmlspecialchars($start_date) ?></span>
        <span>~</span>
        <span><?= htmlspecialchars($end_date) ?></span>
    </div>

    <div class="wrap">
        <!-- 달력 + 폼 -->
        <form id="dateForm" method="get" action="">
            <!-- 서버에 전달되는 실제 날짜 (해당 주의 '일요일') -->
            <input type="hidden" id="selectedDateInput" name="date"
                   value="<?= htmlspecialchars($selected_date) ?>">

            <div class="calendar-wrapper">
                <div class="calendar" id="calendar"></div>
                <div style="text-align:center;">
                    <button type="submit" class="submit-btn">이 기간 조회</button>
                </div>
            </div>
        </form>
    </div>

    <!-- 조회 결과 테이블 -->
    <table>
        <thead>
        <tr>
            <th>번호</th>
            <th>교번</th>
            <th>외출 종류</th>
            <th>날짜</th>
            <th>요일</th>
            <th>출발 시간</th>
            <th>복귀 시간</th>
            <th>장소</th>
            <th>사유</th>
            <th>복장</th>
            <th></th>
        </tr>
        </thead>

        <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php
            $display_no = 1;  // ✔ 화면 출력용 순번
            while ($row = $result->fetch_assoc()):
                // 요일 계산
                $dayText = $row['day'] ?: $weekNames[date('w', strtotime($row['l_date']))];
            ?>
            <tr data-pk="<?= htmlspecialchars($row['no']) ?>"> <!-- PK는 DB no -->
                <td><?= $display_no++ ?></td> <!-- ✔ DB와 무관한 출력 순번 -->
                <td class="editable" data-field="id"><?= htmlspecialchars($row['id']) ?></td>
                <td class="editable" data-field="type"><?= htmlspecialchars($row['type']) ?></td>
                <td class="editable" data-field="l_date"><?= htmlspecialchars($row['l_date']) ?></td>
                <td class="editable" data-field="day"><?= htmlspecialchars($dayText) ?></td>
                <td class="editable" data-field="depart_time"><?= htmlspecialchars($row['depart_time']) ?></td>
                <td class="editable" data-field="return_time"><?= htmlspecialchars($row['return_time']) ?></td>
                <td class="editable" data-field="occation"><?= htmlspecialchars($row['occation']) ?></td>
                <td class="editable" data-field="reason"><?= htmlspecialchars($row['reason']) ?></td>
                <td class="editable" data-field="clothes"><?= htmlspecialchars($row['clothes']) ?></td>
                <td><button type="button" class="delete-btn">✕</button></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="11" class="no-data">해당 기간에 외출 기록이 없습니다.</td>
            </tr>
        <?php endif; ?>
        </tbody>
	</table>

</div>

<script>
// 달력 렌더링
const calendarEl = document.getElementById('calendar');
const selectedDateInput = document.getElementById('selectedDateInput');

// PHP에서 넘어온 선택 날짜 (이 날짜는 "해당 주의 일요일"로 사용됨)
let selectedDate = new Date("<?= $selected_date ?>".replace(/-/g, "/"));
let currentMonth = selectedDate.getMonth();
let currentYear  = selectedDate.getFullYear();

function getWeekStart(date) {
    const day = date.getDay(); // 0=일 ~ 6=토
    const start = new Date(date);
    start.setDate(start.getDate() - day);
    return start;
}

function renderCalendar() {
    calendarEl.innerHTML = "";

    const header = document.createElement('div');
    header.className = 'cal-header';

    const prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.innerHTML = '&#9664;';
    prevBtn.onclick = () => {
        if (currentMonth === 0) {
            currentMonth = 11;
            currentYear--;
        } else {
            currentMonth--;
        }
        renderCalendar();
    };

    const nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.innerHTML = '&#9654;';
    nextBtn.onclick = () => {
        if (currentMonth === 11) {
            currentMonth = 0;
            currentYear++;
        } else {
            currentMonth++;
        }
        renderCalendar();
    };

    const title = document.createElement('div');
    title.textContent = `${currentYear}년 ${currentMonth + 1}월`;

    header.appendChild(prevBtn);
    header.appendChild(title);
    header.appendChild(nextBtn);
    calendarEl.appendChild(header);

    const weekdaysRow = document.createElement('div');
    weekdaysRow.className = 'cal-weekdays';
    const weekdays = ['일', '월', '화', '수', '목', '금', '토'];
    weekdays.forEach(d => {
        const wd = document.createElement('div');
        wd.textContent = d;
        weekdaysRow.appendChild(wd);
    });
    calendarEl.appendChild(weekdaysRow);

    const grid = document.createElement('div');
    grid.className = 'cal-grid';

    const firstDay = new Date(currentYear, currentMonth, 1);
    const startingDay = firstDay.getDay();
    const lastDate = new Date(currentYear, currentMonth + 1, 0).getDate();

    for (let i = 0; i < startingDay; i++) {
        const cell = document.createElement('div');
        grid.appendChild(cell);
    }

    const today = new Date();
    const todayY = today.getFullYear();
    const todayM = today.getMonth();
    const todayD = today.getDate();

    for (let d = 1; d <= lastDate; d++) {
        const cell = document.createElement('div');
        cell.textContent = d;

        const cellDate = new Date(currentYear, currentMonth, d);

        if (currentYear === todayY && currentMonth === todayM && d === todayD) {
            cell.classList.add('today');
        }

        const selectedWeekStart = getWeekStart(selectedDate);
        const selectedWeekEnd = new Date(selectedWeekStart);
        selectedWeekEnd.setDate(selectedWeekStart.getDate() + 6);

        if (cellDate >= selectedWeekStart && cellDate <= selectedWeekEnd) {
            cell.classList.add('selected');
            const weekday = cellDate.getDay();
            if (weekday === 0) cell.classList.add('week-start');
            if (weekday === 6) cell.classList.add('week-end');
        }

        cell.onclick = () => {
            const clicked = new Date(currentYear, currentMonth, d);
            const weekStart = getWeekStart(clicked);
            selectedDate = weekStart;

            const yyyy = selectedDate.getFullYear();
            const mm = ('0' + (selectedDate.getMonth() + 1)).slice(-2);
            const dd = ('0' + selectedDate.getDate()).slice(-2);
            selectedDateInput.value = `${yyyy}-${mm}-${dd}`;

            renderCalendar();
        };

        grid.appendChild(cell);
    }

    calendarEl.appendChild(grid);
}

renderCalendar();

/* ========= 인라인 편집 & 삭제 ========= */

const tbody = document.querySelector('table tbody');

// 인라인 편집
tbody.addEventListener('click', function (e) {
    const td = e.target.closest('td.editable');
    if (!td) return;

    const tr   = td.closest('tr');
    const pk   = tr.dataset.pk;
    const field = td.dataset.field;
    const original = td.textContent.trim();

    if (!pk || !field) return;
    if (td.classList.contains('editing')) return;
    td.classList.add('editing');

    // 입력 요소 생성
    let input;
    if (field === 'type') {
        input = document.createElement('select');
        input.className = 'inline-select';
        ['특별외출','평일외출'].forEach(v => {
            const opt = document.createElement('option');
            opt.value = v;
            opt.textContent = v;
            if (v === original) opt.selected = true;
            input.appendChild(opt);
        });
    } else if (field === 'day') {
        input = document.createElement('select');
        input.className = 'inline-select';
        ['일','월','화','수','목','금','토'].forEach(v => {
            const opt = document.createElement('option');
            opt.value = v;
            opt.textContent = v;
            if (v === original) opt.selected = true;
            input.appendChild(opt);
        });
    } else if (field === 'clothes') {
        input = document.createElement('select');
        input.className = 'inline-select';
        ['정복','전투복','체육복','사복'].forEach(v => {
            const opt = document.createElement('option');
            opt.value = v;
            opt.textContent = v;
            if (v === original) opt.selected = true;
            input.appendChild(opt);
        });
    } else if (field === 'l_date') {
        input = document.createElement('input');
        input.type = 'date';
        input.className = 'inline-input';
        input.value = original;
    } else if (field === 'depart_time' || field === 'return_time') {
        input = document.createElement('input');
        input.type = 'time';
        input.className = 'inline-input';
        input.value = original;
    } else {
        input = document.createElement('input');
        input.type = 'text';
        input.className = 'inline-input';
        input.value = original;
    }

    td.textContent = '';
    td.appendChild(input);
    input.focus();
    if (input.setSelectionRange && (input.type === 'text')) {
        const len = input.value.length;
        input.setSelectionRange(len, len);
    }

    function finishEdit(save) {
        const newValue = (input.value || '').trim();
        if (!save || newValue === original) {
            td.textContent = original;
            td.classList.remove('editing');
            return;
        }

        // AJAX 업데이트
        const formData = new URLSearchParams();
        formData.append('action', 'update');
        formData.append('no', pk);
        formData.append('field', field);
        formData.append('value', newValue);

        fetch(window.location.href, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: formData.toString()
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                td.textContent = newValue;
            } else {
                alert('수정 실패: ' + (data.message || '알 수 없는 오류'));
                td.textContent = original;
            }
            td.classList.remove('editing');
        })
        .catch(() => {
            alert('수정 중 오류가 발생했습니다.');
            td.textContent = original;
            td.classList.remove('editing');
        });
    }

    input.addEventListener('blur', () => finishEdit(true));
    input.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter') {
            ev.preventDefault();
            finishEdit(true);
        } else if (ev.key === 'Escape') {
            ev.preventDefault();
            finishEdit(false);
        }
    });
});

// 삭제
tbody.addEventListener('click', function (e) {
    const btn = e.target.closest('.delete-btn');
    if (!btn) return;

    const tr = btn.closest('tr');
    const pk = tr.dataset.pk;
    if (!pk) return;

    if (!confirm('이 외출 기록을 삭제하시겠습니까?')) return;

    const formData = new URLSearchParams();
    formData.append('action', 'delete');
    formData.append('no', pk);

    fetch(window.location.href, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: formData.toString()
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            tr.remove();
        } else {
            alert('삭제 실패: ' + (data.message || '알 수 없는 오류'));
        }
    })
    .catch(() => {
        alert('삭제 중 오류가 발생했습니다.');
    });
});
</script>

<?php include("footer.php"); ?>
</body>
</html>
