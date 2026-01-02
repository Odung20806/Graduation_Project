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

$user_id = $_SESSION['user'];

// ===============================
// 1) 인라인 수정 처리 (AJAX)
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['field'], $_POST['value'])) {
    $field = $_POST['field'];
    $value = $_POST['value'];

    // 허용된 수정 필드만 업데이트
    $editable = ['gender','grade','major','company','platoon','squad','club','religion'];
    if (in_array($field, $editable, true)) {
        if ($field === 'platoon' && $value === '') $value = null;
        if ($field === 'squad' && $value === '') $value = null;
        if ($field === 'religion' && $value === '') $value = null;

        // 동적 컬럼명은 화이트리스트 검증 후 사용
        $stmt = $conn->prepare("UPDATE cadets SET $field = ? WHERE id = ?");
        $stmt->bind_param("ss", $value, $user_id);
        $stmt->execute();
        $stmt->close();

        echo 'success';
    } else {
        echo 'invalid_field';
    }
    exit;
}

// ===============================
// 2) 비밀번호 변경 처리
// ===============================
$password_msg = '';
$password_status = ''; // 'success' 또는 'error'

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['current_password'], $_POST['new_password'], $_POST['confirm_password'])
    && !isset($_POST['field']) // 인라인 수정 POST와 구분
) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // 현재 비밀번호 조회
    $stmt = $conn->prepare("SELECT password FROM cadets WHERE id = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $stmt->bind_result($db_password);
    $stmt->fetch();
    $stmt->close();

    if (!$db_password) {
        $password_msg = "사용자를 찾을 수 없습니다.";
        $password_status = "error";
    } elseif (!password_verify($current_password, $db_password)) {
        $password_msg = "현재 비밀번호가 올바르지 않습니다.";
        $password_status = "error";
    } elseif ($new_password !== $confirm_password) {
        $password_msg = "새 비밀번호와 비밀번호 확인이 일치하지 않습니다.";
        $password_status = "error";
    } else {
        // 새 비밀번호 해시 후 저장
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE cadets SET password = ? WHERE id = ?");
        $stmt->bind_param("ss", $hashed_password, $user_id);
        $stmt->execute();
        $stmt->close();

        $password_msg = "비밀번호가 성공적으로 변경되었습니다.";
        $password_status = "success";
    }
}

// ===============================
// 3) 자신의 정보 가져오기
// ===============================
$result = $conn->query("SELECT * FROM cadets WHERE id = '$user_id'");
$row = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, width=device-width">
<title>연명부 (내 정보)</title>

<!-- 전역 폰트/헤더 등은 header.php나 다른 공통 CSS에서 로드된다고 가정 -->
<link rel="stylesheet" href="my_list.css">

<script>
// 인라인 수정 함수
function makeEditable(td, field) {
    if (td.classList.contains('editing')) return;
    td.classList.add('editing');

    let oldValue = td.innerText.trim();
    let input;

    const selects = {
        'gender': ['남','여'],
        'grade': ['1','2','3','4'],
        'company': ['1중대','2중대','3중대','4중대','5중대','6중대','7중대','8중대'],
        'platoon': ['', '본부','1','2','3','4'],
        'squad': ['', '본부','1','2','3','4'],
        'religion': ['', '천주교','불교','원불교','개신교']
    };

    if (selects[field]) {
        input = document.createElement('select');
        selects[field].forEach(val => {
            let option = document.createElement('option');
            option.value = val;
            option.text = val;
            if (val === oldValue) option.selected = true;
            input.add(option);
        });
        input.addEventListener('change', save);
    } else {
        input = document.createElement('input');
        input.type = 'text';
        input.value = oldValue;
    }

    td.innerHTML = '';
    td.appendChild(input);
    input.focus();

    input.addEventListener('blur', save);
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') save();
        if (e.key === 'Escape') {
            td.innerText = oldValue;
            td.classList.remove('editing');
        }
    });

    function save() {
        let newValue = input.value;
        if (newValue === oldValue) {
            td.innerText = oldValue;
            td.classList.remove('editing');
            return;
        }

        let xhr = new XMLHttpRequest();
        xhr.open('POST', '');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.responseText === 'success') {
                td.innerText = newValue;
            } else {
                alert('저장 실패');
                td.innerText = oldValue;
            }
            td.classList.remove('editing');
        };
        xhr.send('field=' + encodeURIComponent(field) + '&value=' + encodeURIComponent(newValue));
    }
}
</script>
</head>
<body>
<?php include("header.php"); ?>

<div class="my-page-wrap">

    <!-- 내 기본 정보 카드 -->
    <div class="table-card">
        <div class="section-title">내 기본 정보</div>
        <p class="section-caption">수정 가능한 항목은 셀을 클릭하면 바로 변경할 수 있습니다.</p>

        <div class="table-container">
            <table class="my-info-table">
                <tr>
                    <th>교번</th>
                    <th>이름</th>
                    <th>성별</th>
                    <th>학년</th>
                    <th>중대</th>
                    <th>소대</th>
                    <th>분대</th>
                    <th>학과</th>
                    <th>문화체육부서</th>
                    <th>종교</th>
                </tr>
                <tr>
                    <td><?= htmlspecialchars($row['id']) ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td class="editable" onclick="makeEditable(this,'gender')">
                        <?= htmlspecialchars($row['gender']) ?>
                    </td>
                    <td class="editable" onclick="makeEditable(this,'grade')">
                        <?= htmlspecialchars($row['grade']) ?>
                    </td>
                    <td class="editable" onclick="makeEditable(this,'company')">
                        <?= htmlspecialchars($row['company']) ?>
                    </td>
                    <td class="editable" onclick="makeEditable(this,'platoon')">
                        <?= htmlspecialchars($row['platoon']) ?>
                    </td>
                    <td class="editable" onclick="makeEditable(this,'squad')">
                        <?= htmlspecialchars($row['squad']) ?>
                    </td>
                    <td class="editable" onclick="makeEditable(this,'major')">
                        <?= htmlspecialchars($row['major']) ?>
                    </td>
                    <td class="editable" onclick="makeEditable(this,'club')">
                        <?= htmlspecialchars($row['club']) ?>
                    </td>
                    <td class="editable" onclick="makeEditable(this,'religion')">
                        <?= htmlspecialchars($row['religion'] ?? '') ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- 비밀번호 변경 카드 -->
    <div class="password-card">
        <form method="POST" class="password-form">
            <div class="password-title">비밀번호 변경</div>
            <div class="password-subtitle">보안을 위해 주기적인 변경을 권장합니다.</div>

            <?php if ($password_msg): ?>
                <p class="pw-msg <?= $password_status === 'success' ? 'success' : 'error' ?>">
                    <?= htmlspecialchars($password_msg) ?>
                </p>
            <?php endif; ?>

            <div class="field">
                <label for="current_password">현재 비밀번호</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>

            <div class="field">
                <label for="new_password">새 비밀번호</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>

            <div class="field">
                <label for="confirm_password">비밀번호 확인</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <button type="submit" class="password-submit">비밀번호 변경</button>
        </form>
    </div>

</div>

<?php include("footer.php"); ?>
</body>
</html>
<?php $conn->close(); ?>
