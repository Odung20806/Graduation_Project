<?php
session_start();
if (!isset($_SESSION['user'])) {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids          = $_POST['id'] ?? [];
    $names        = $_POST['name'] ?? [];
    $grades       = $_POST['grade'] ?? [];
    $genders      = $_POST['gender'] ?? [];
    $headquarters = $_POST['headquarters'] ?? [];
    $companies    = $_POST['company'] ?? [];
    $platoons     = $_POST['platoon'] ?? [];
    $squads       = $_POST['squad'] ?? [];
    $majors       = $_POST['major'] ?? [];
    $clubs        = $_POST['club'] ?? [];
    $religions    = $_POST['religion'] ?? [];
    $positions    = $_POST['position'] ?? [];
    $returns      = $_POST['return'] ?? [];

    $count = count($ids);

    for ($i = 0; $i < $count; $i++) {
        $id    = $ids[$i];
        $name  = trim($names[$i]);

        // 이름이 비어 있으면 이 행은 스킵
        if ($name === '') {
            continue;
        }

        $grade   = $grades[$i];
        $gender  = $genders[$i] ?? null;
        $hq      = !empty($headquarters[$i]) ? $headquarters[$i] : null;
        $company = $companies[$i] ?? null;
        $platoon = $platoons[$i] ?? null;
        $squad   = !empty($squads[$i]) ? $squads[$i] : null;
        $major   = !empty(trim($majors[$i])) ? trim($majors[$i]) : null;
        $club    = !empty(trim($clubs[$i])) ? trim($clubs[$i]) : null;
        $religion= !empty($religions[$i]) ? trim($religions[$i]) : null;
        $position= !empty($positions[$i]) ? $positions[$i] : null;
        $return  = !empty($returns[$i]) ? $returns[$i] : null;
        $password= password_hash("1q2w3e4r!", PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO cadets 
            (id, name, grade, gender, headquarters, company, platoon, squad, major, club, religion, position, `return`, password)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            die("Prepare 실패: " . $conn->error);
        }

        $id_int   = intval($id);
        $grade_int= intval($grade);

        $stmt->bind_param(
            "isisssssssssss",
            $id_int,
            $name,
            $grade_int,
            $gender,
            $hq,
            $company,
            $platoon,
            $squad,
            $major,
            $club,
            $religion,
            $position,
            $return,
            $password
        );

        $stmt->execute();
        $stmt->close();
    }

    $conn->close();
    header("Location: user_list.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>생도 추가</title>

<link rel="stylesheet" href="add_user.css">

<script>
function addRow() {
  const container = document.getElementById('form-container');
  const newRow = document.querySelector('.form-row').cloneNode(true);
  newRow.querySelectorAll('input, select').forEach(el => el.value = '');
  container.appendChild(newRow);
  attachPlatoonListener(newRow);
}

function attachPlatoonListener(row) {
  const platoon = row.querySelector('select[name="platoon[]"]');
  const squad = row.querySelector('select[name="squad[]"]');

  platoon.addEventListener('change', () => {
    if (platoon.value === '본부') {
      squad.value = '본부';
      squad.disabled = true;
    } else {
      if (squad.disabled) {
        squad.disabled = false;
        squad.value = '';
      }
    }
  });

  // 초기 상태에서도 본부이면 분대 고정
  if (platoon.value === '본부') {
    squad.value = '본부';
    squad.disabled = true;
  } else {
    squad.disabled = false;
  }
}

function deleteRow(btn) {
  const container = document.getElementById('form-container');
  if (container.children.length > 1) {
    btn.closest('.form-row').remove();
  } else {
    alert("최소 한 명은 입력해야 합니다.");
  }
}

window.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.form-row').forEach(attachPlatoonListener);
});
</script>
</head>

<body>
<?php include("header.php"); ?>

<div class="add-wrap">
  <div class="add-card">
    <h1 class="add-title">생도 추가</h1>
    <p class="add-subtitle">여러 명의 생도를 한 번에 등록할 수 있습니다.</p>

    <form method="POST" class="add-form">
      <div id="form-container">
        <div class="form-row">
          <label>
            <span>교번</span>
            <input type="number" name="id[]" required>
          </label>

          <label>
            <span>이름</span>
            <input type="text" name="name[]" required>
          </label>

          <label>
            <span>학년</span>
            <input type="number" name="grade[]" min="1" max="4" required>
          </label>

          <label>
            <span>성별</span>
            <select name="gender[]" required>
              <option value="남">남</option>
              <option value="여">여</option>
            </select>
          </label>

          <label>
            <span>본부</span>
            <select name="headquarters[]">
              <option value="">선택</option>
              <option value="여단본부">여단본부</option>
              <option value="대대본부">대대본부</option>
            </select>
          </label>

          <label>
            <span>중대</span>
            <select name="company[]" required>
              <option value="">선택</option>
              <option value="1중대">1중대</option>
              <option value="2중대">2중대</option>
              <option value="3중대">3중대</option>
              <option value="4중대">4중대</option>
              <option value="5중대">5중대</option>
              <option value="6중대">6중대</option>
              <option value="7중대">7중대</option>
              <option value="8중대">8중대</option>
            </select>
          </label>

          <label>
            <span>소대</span>
            <select name="platoon[]" required>
              <option value="">선택</option>
              <option value="본부">본부</option>
              <option value="1">1소대</option>
              <option value="2">2소대</option>
              <option value="3">3소대</option>
              <option value="4">4소대</option>
            </select>
          </label>

          <label>
            <span>분대</span>
            <select name="squad[]">
              <option value="">선택</option>
              <option value="본부">본부</option>
              <option value="1">1분대</option>
              <option value="2">2분대</option>
              <option value="3">3분대</option>
              <option value="4">4분대</option>
            </select>
          </label>

          <label>
            <span>학과</span>
            <input type="text" name="major[]">
          </label>

          <label>
            <span>동아리</span>
            <input type="text" name="club[]">
          </label>

          <label>
            <span>종교</span>
            <select name="religion[]">
              <option value="">없음</option>
              <option value="천주교">천주교</option>
              <option value="불교">불교</option>
              <option value="원불교">원불교</option>
              <option value="개신교">개신교</option>
            </select>
          </label>

          <label>
            <span>권한</span>
            <select name="position[]">
              <option value="">없음</option>
              <option value="admin">admin</option>
            </select>
          </label>

          <label>
            <span>복귀</span>
            <select name="return[]">
              <option value="">미정</option>
              <option value="O">O</option>
              <option value="X">X</option>
            </select>
          </label>

          <button type="button" class="delete-btn" onclick="deleteRow(this)">삭제</button>
        </div>
      </div>

      <div class="button-group">
        <button type="button" class="add-row-btn" onclick="addRow()">＋ 생도 추가</button>
        <button type="submit" class="submit-btn">제출</button>
      </div>
    </form>
  </div>
</div>

<?php include("footer.php"); ?>
</body>
</html>
