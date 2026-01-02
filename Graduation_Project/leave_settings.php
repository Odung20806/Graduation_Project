<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 로그인 체크 (✅ 출력 전)
$user_id = $_SESSION['user'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

// DB 연결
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

// ✅ Pass/Reason 저장 처리 (HTML 출력 전)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass   = $_POST['pass']   ?? null;
    $reason = $_POST['reason'] ?? null;

    $stmt = $conn->prepare("UPDATE cadets SET pass = ?, reason = ? WHERE id = ?");
    $stmt->bind_param("sss", $pass, $reason, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: leave_settings.php");
    exit;
}

// ✅ 사용자 정보 조회
$stmt = $conn->prepare("SELECT id, name, grade, pass, reason FROM cadets WHERE id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

// 선택 옵션
$pass_options = ['금박', '토박', '토출', '일출', '통제', '해외파견', '휴학', '청원휴가', '입실'];
$reason_options = [
    '체력검정 불합격',
    '체력검정 추가합격',
    '체력검정 보류',
    '재수강',
    '기본준수위반 3회',
    '벌점 25점 초과'
];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, width=device-width">
<title>외박 설정</title>
<link rel="stylesheet" href="leave_settings.css">
</head>
<body>

<?php include("header.php"); ?>

<div class="leave-wrap">
  <div class="leave-card">

    <h1 class="leave-title">외박 설정</h1>
    <p class="leave-subtitle">현재 자신의 외박 상태와 사유를 설정할 수 있습니다.</p>

    <?php if ($user): ?>
      <form method="POST" class="leave-form">
        <div class="info-table">
          <div class="info-row">
            <div class="info-label">교번</div>
            <div class="info-value"><?= htmlspecialchars($user['id']) ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">이름</div>
            <div class="info-value"><?= htmlspecialchars($user['name']) ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">학년</div>
            <div class="info-value"><?= htmlspecialchars($user['grade']) ?></div>
          </div>
        </div>

        <div class="field">
          <label for="pass">Pass</label>
          <select name="pass" id="pass" required>
            <?php foreach ($pass_options as $option): ?>
              <option value="<?= $option ?>" <?= $user['pass'] === $option ? 'selected' : '' ?>>
                <?= $option ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="reason">Reason</label>
          <select name="reason" id="reason">
            <option value="">선택 안함</option>
            <?php foreach ($reason_options as $option): ?>
              <option value="<?= $option ?>" <?= $user['reason'] === $option ? 'selected' : '' ?>>
                <?= $option ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="submit-btn">저장</button>
      </form>
    <?php else: ?>
      <p class="error-text">사용자 정보를 불러올 수 없습니다.</p>
    <?php endif; ?>

  </div>
</div>

<?php include("footer.php"); ?>
</body>
</html>
