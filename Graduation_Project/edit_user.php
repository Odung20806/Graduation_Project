<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(
    "sql204.infinityfree.com",
    "if0_40327771",
    "kreisler1130",
    "if0_40327771_cadets"
);
$conn->set_charset("utf8");
if ($conn->connect_error) die("DB 연결 실패: " . $conn->connect_error);

$id = $_GET['id'] ?? null;
if (!$id) die("잘못된 접근입니다.");

// id는 숫자형으로 강제 (간단한 보안 강화)
$id = intval($id);

$result = $conn->query("SELECT * FROM cadets WHERE id = $id");
$user = $result->fetch_assoc();
if (!$user) die("해당 사용자가 존재하지 않습니다.");

// 옵션 배열 선언
$pass_options = ['금박', '토박', '토출', '일출', '통제', '해외파견', '휴학'];
$reason_options = ['체력검정 불합격', '체력검정 추가합격', '체력검정 보류', '재수강', '기본준수위반 3회', '벌점 25점 초과'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ✅ 복귀 NULL 처리
    $return = $_POST['return'] ?? null;
    if ($return === '미정' || $return === '' || $return === null) {
        $return = null;
    }

    // ✅ 소대 / 분대 NULL 처리
    $platoon = $_POST['platoon'] ?? null;
    $squad   = $_POST['squad'] ?? null;

    if ($platoon === '선택' || $platoon === '') $platoon = null;
    if ($squad   === '선택' || $squad   === '') $squad   = null;

    // ✅ 업데이트 실행
    $stmt = $conn->prepare("
        UPDATE cadets SET 
            gender=?, grade=?, company=?, platoon=?, squad=?, major=?, club=?, religion=?, position=?, `return`=?, pass=?, reason=?, password=?
        WHERE id=?
    ");

    $grade = intval($_POST['grade']); // grade는 숫자형으로

    $stmt->bind_param(
        "sisssssssssssi",
        $_POST['gender'],
        $grade,
        $_POST['company'],
        $platoon,
        $squad,
        $_POST['major'],
        $_POST['club'],
        $_POST['religion'],
        $_POST['position'],
        $return,
        $_POST['pass'],
        $_POST['reason'],
        $_POST['password'],
        $id
    );

    $stmt->execute();
    $stmt->close();

    $redirect = $_POST['redirect'] ?? 'user_list.php';
    echo "<script>alert('수정 완료되었습니다.'); location.href='$redirect';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, width=device-width">
<title>유저 수정</title>
<link rel="stylesheet" href="edit_user.css">
</head>
<body>

<?php include("header.php"); ?>

<div class="edit-wrap">
  <div class="edit-card">
    <h2 class="edit-title">유저 정보 수정</h2>
    <p class="edit-subtitle">필요한 항목을 수정한 뒤 저장 버튼을 눌러주세요.</p>

    <form method="POST" class="edit-form">
      <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['HTTP_REFERER'] ?? 'user_list.php') ?>">

      <!-- 교번 -->
      <div class="input-row">
        <label>교번</label>
        <div class="readonly-field"><?= htmlspecialchars($user['id']) ?></div>
      </div>

      <!-- 이름 -->
      <div class="input-row">
        <label>이름</label>
        <div class="readonly-field"><?= htmlspecialchars($user['name']) ?></div>
      </div>

      <!-- 성별 -->
      <div class="input-row">
        <label for="gender">성별</label>
        <select name="gender" id="gender">
          <option value="남" <?= $user['gender'] == '남' ? 'selected' : '' ?>>남</option>
          <option value="여" <?= $user['gender'] == '여' ? 'selected' : '' ?>>여</option>
        </select>
      </div>

      <!-- 학년 -->
      <div class="input-row">
        <label for="grade">학년</label>
        <select name="grade" id="grade">
          <?php for ($i = 1; $i <= 4; $i++): ?>
            <option value="<?= $i ?>" <?= $user['grade'] == $i ? 'selected' : '' ?>><?= $i ?>학년</option>
          <?php endfor; ?>
        </select>
      </div>

      <!-- 중대 -->
      <div class="input-row">
        <label for="company">중대</label>
        <select name="company" id="company">
          <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?= $i ?>중대" <?= $user['company'] == $i.'중대' ? 'selected' : '' ?>>
              <?= $i ?>중대
            </option>
          <?php endfor; ?>
        </select>
      </div>

      <!-- 소대 (DB: '본부','1','2','3','4') -->
      <div class="input-row">
        <label for="platoon">소대</label>
        <select name="platoon" id="platoon">
          <option value="" <?= $user['platoon'] == '' || $user['platoon'] === null ? 'selected' : '' ?>>선택</option>
          <option value="본부" <?= $user['platoon'] == '본부' ? 'selected' : '' ?>>본부</option>
          <?php for ($i = 1; $i <= 4; $i++): ?>
            <option value="<?= $i ?>" <?= $user['platoon'] == (string)$i ? 'selected' : '' ?>>
              <?= $i ?>소대
            </option>
          <?php endfor; ?>
        </select>
      </div>

      <!-- 분대 (DB: '본부','1','2','3','4') -->
      <div class="input-row">
        <label for="squad">분대</label>
        <select name="squad" id="squad">
          <option value="" <?= $user['squad'] == '' || $user['squad'] === null ? 'selected' : '' ?>>선택</option>
          <option value="본부" <?= $user['squad'] == '본부' ? 'selected' : '' ?>>본부</option>
          <?php for ($i = 1; $i <= 4; $i++): ?>
            <option value="<?= $i ?>" <?= $user['squad'] == (string)$i ? 'selected' : '' ?>>
              <?= $i ?>분대
            </option>
          <?php endfor; ?>
        </select>
      </div>

      <!-- 학과 -->
      <div class="input-row">
        <label for="major">학과</label>
        <input type="text" id="major" name="major" value="<?= htmlspecialchars($user['major']) ?>">
      </div>

      <!-- 문화체육부서 -->
      <div class="input-row">
        <label for="club">문화체육부서</label>
        <input type="text" id="club" name="club" value="<?= htmlspecialchars($user['club']) ?>">
      </div>

      <!-- 종교 -->
      <div class="input-row">
        <label for="religion">종교</label>
        <select name="religion" id="religion">
          <option value="" <?= $user['religion'] == "" ? 'selected' : '' ?>>없음</option>
          <option value="천주교" <?= $user['religion'] == '천주교' ? 'selected' : '' ?>>천주교</option>
          <option value="불교" <?= $user['religion'] == '불교' ? 'selected' : '' ?>>불교</option>
          <option value="원불교" <?= $user['religion'] == '원불교' ? 'selected' : '' ?>>원불교</option>
          <option value="개신교" <?= $user['religion'] == '개신교' ? 'selected' : '' ?>>개신교</option>
        </select>
      </div>

      <!-- Position -->
      <div class="input-row">
        <label for="position">Position</label>
        <input
          type="text"
          id="position"
          name="position"
          placeholder="관리자의 경우 admin 입력"
          value="<?= htmlspecialchars($user['position']) ?>"
        >
      </div>

      <!-- 복귀 여부 -->
      <div class="input-row">
        <label for="return">복귀 여부</label>
        <select name="return" id="return">
          <option value="미정" <?= $user['return'] == '' || $user['return'] === null ? 'selected' : '' ?>>미정</option>
          <option value="O" <?= $user['return'] == 'O' ? 'selected' : '' ?>>O</option>
          <option value="X" <?= $user['return'] == 'X' ? 'selected' : '' ?>>X</option>
        </select>
      </div>

      <!-- 외박/출타 상태 -->
      <div class="input-row">
        <label for="pass">외박/출타 상태</label>
        <select name="pass" id="pass">
          <?php foreach ($pass_options as $op): ?>
            <option value="<?= $op ?>" <?= $user['pass'] == $op ? 'selected' : '' ?>><?= $op ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- 사유 -->
      <div class="input-row">
        <label for="reason">사유</label>
        <select name="reason" id="reason">
          <option value="" <?= $user['reason'] == "" ? 'selected' : '' ?>>없음</option>
          <?php foreach ($reason_options as $op): ?>
            <option value="<?= $op ?>" <?= $user['reason'] == $op ? 'selected' : '' ?>><?= $op ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- 비밀번호 (현재는 해시 또는 원문 그대로 노출/수정) -->
      <div class="input-row">
        <label for="password">비밀번호</label>
        <input
          type="text"
          id="password"
          name="password"
          value="<?= htmlspecialchars($user['password']) ?>"
        >
      </div>

      <button type="submit" class="submit-btn">수정 완료</button>
    </form>
  </div>
</div>

<?php include("footer.php"); ?>
</body>
</html>

<?php $conn->close(); ?>
