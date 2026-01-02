<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// ✅ DB 연결
$conn = new mysqli(
    "sql204.infinityfree.com",
    "if0_40327771",
    "kreisler1130",
    "if0_40327771_cadets"
);
$conn->set_charset("utf8");
if ($conn->connect_error) {
    die("DB 연결 실패: " . $conn->connect_error);
}

$user_id = $_SESSION['user'];

// ✅ 요일 계산 함수
function getKoreanWeekday($date) {
    $week = ['일','월','화','수','목','금','토'];
    return $week[date('w', strtotime($date))];
}

// ✅ 폼 전송 시
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type        = $_POST['type']        ?? 'none';
    $l_date      = $_POST['l_date']      ?? null;
    $l_date2     = $_POST['l_date2']     ?? null;
    $depart_time = $_POST['depart_time'] ?? null;
    $return_time = $_POST['return_time'] ?? null;
    $occation    = $_POST['occation']    ?? 'none';
    $reason      = $_POST['reason']      ?? 'none';
    $clothes     = $_POST['clothes']     ?? 'none';

    // ✅ 요일 계산
    if ($l_date) {
        $day = getKoreanWeekday($l_date);
    }

    // ✅ 특별외출: 단일 날짜
    if ($type === '특별외출' && $l_date) {
        $stmt = $conn->prepare("
            INSERT INTO `leave`
                (id, type, l_date, day, depart_time, return_time, occation, reason, clothes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "issssssss",
            $user_id,
            $type,
            $l_date,
            $day,
            $depart_time,
            $return_time,
            $occation,
            $reason,
            $clothes
        );
        $stmt->execute();
        $stmt->close();
    }

    // ✅ 평일외출: 시작~종료 구간 중 요일 맞는 날만 생성
    if ($type === '평일외출' && $l_date && $l_date2) {
        $weekday_base = getKoreanWeekday($l_date);
        $current = strtotime($l_date);
        $end     = strtotime($l_date2);

        while ($current <= $end) {
            $d = date("Y-m-d", $current);

            if (getKoreanWeekday($d) === $weekday_base) {
                $stmt = $conn->prepare("
                    INSERT INTO `leave`
                        (id, type, l_date, l_date2, day, depart_time, return_time, occation, reason, clothes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param(
                    "isssssssss",
                    $user_id,
                    $type,
                    $d,
                    $l_date2,
                    $weekday_base,
                    $depart_time,
                    $return_time,
                    $occation,
                    $reason,
                    $clothes
                );
                $stmt->execute();
                $stmt->close();
            }

            $current = strtotime("+1 day", $current);
        }
    }

    header("Location: leave2_settings.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, width=device-width">
<title>외출 설정</title>
<link rel="stylesheet" href="leave2_settings.css">
<script>
function updateWeekday() {
    const dateInput = document.getElementById("l_date");
    const weekdayField = document.getElementById("weekday");
    const date = new Date(dateInput.value);
    const days = ["일","월","화","수","목","금","토"];
    if (!isNaN(date.getTime())) {
        weekdayField.value = days[date.getDay()];
    } else {
        weekdayField.value = "";
    }
}

function toggleDateFields() {
    const type = document.getElementById("type").value;
    const endDateField = document.getElementById("l_date2_field");
    endDateField.style.display = (type === "평일외출") ? "block" : "none";
}
</script>
</head>
<body>

<?php include("header.php"); ?>

<div class="leave2-wrap">
  <div class="leave2-card">
    <h1 class="leave2-title">외출 설정</h1>
    <p class="leave2-subtitle">
      특별외출 또는 평일외출을 선택하여 날짜와 시간을 입력해 주세요.
    </p>

    <form method="POST" class="leave2-form">
      <!-- 외출 종류 -->
      <div class="field">
        <label for="type">외출 종류</label>
        <select name="type" id="type" onchange="toggleDateFields()" required>
          <option value="">선택</option>
          <option value="특별외출">특별외출</option>
          <option value="평일외출">평일외출</option>
        </select>
      </div>

      <!-- 시작 날짜 -->
      <div class="field">
        <label for="l_date">시작 날짜</label>
        <input type="date" id="l_date" name="l_date" onchange="updateWeekday()" required>
      </div>

      <!-- 종료 날짜 (평일외출일 때만 표시) -->
      <div class="field" id="l_date2_field" style="display:none;">
        <label for="l_date2">종료 날짜</label>
        <input type="date" id="l_date2" name="l_date2">
      </div>

      <!-- 요일 표시 (읽기 전용) -->
      <div class="field">
        <label for="weekday">요일</label>
        <input type="text" id="weekday" name="weekday" readonly placeholder="날짜를 선택하면 자동으로 표시됩니다.">
      </div>

      <!-- 출발/복귀 시간 -->
      <div class="field-row">
        <div class="field">
          <label for="depart_time">출발 시간</label>
          <input type="time" id="depart_time" name="depart_time" required>
        </div>
        <div class="field">
          <label for="return_time">복귀 시간</label>
          <input type="time" id="return_time" name="return_time" required>
        </div>
      </div>

      <!-- 장소 -->
      <div class="field">
        <label for="occation">장소 (Occation)</label>
        <input
          type="text"
          id="occation"
          name="occation"
          placeholder="예) 중랑천 일대, 병원 등"
          required
        >
      </div>

      <!-- 사유 -->
      <div class="field">
        <label for="reason">사유 (Reason)</label>
        <textarea
          id="reason"
          name="reason"
          rows="3"
          placeholder="외출 사유는 간략히 입력해 주세요."
          required
        ></textarea>
      </div>

      <!-- 착용 복장 -->
      <div class="field">
        <label for="clothes">착용 복장</label>
        <select id="clothes" name="clothes" required>
          <option value="">선택</option>
          <option value="정복">정복</option>
          <option value="전투복">전투복</option>
          <option value="체육복">체육복</option>
          <option value="사복">사복</option>
        </select>
      </div>

      <button type="submit" class="submit-btn">저장</button>
    </form>
  </div>
</div>

<?php include("footer.php"); ?>
</body>
</html>
