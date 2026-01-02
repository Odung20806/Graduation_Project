<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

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
if ($conn->connect_error) die("DB 연결 실패: " . $conn->connect_error);

// ✅ 로그인 사용자 정보
$user_id = $_SESSION['user'];
$user_data = $conn->query("SELECT position FROM cadets WHERE id='$user_id'")->fetch_assoc();
$is_admin = ($user_data && $user_data['position'] === 'admin');

$message = "";

// ✅ 인수인계 저장 기능
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin) {
    $content = trim($_POST['handover_content'] ?? '');
    if ($content !== '') {
        $conn->query("DELETE FROM handover");
        $stmt = $conn->prepare("INSERT INTO handover (content) VALUES (?)");
        $stmt->bind_param("s", $content);
        $stmt->execute();
        $stmt->close();
        $message = "✅ 인수인계 사항이 저장되었습니다.";
    } else {
        $message = "⚠️ 내용이 비어 있습니다.";
    }
}

// ✅ 최신 인수인계 내용 불러오기
$handover_text = "";
$updated_time = "";
$result = $conn->query("SELECT content, updated_at FROM handover ORDER BY id DESC LIMIT 1");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $handover_text = $row['content'];
    $updated_time = date("Y년 m월 d일 H:i", strtotime($row['updated_at']));
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="initial-scale=1, width=device-width">
<meta name="description" content="당직사관생도를 위한 종합 업무환경.">
<meta name="author" content="Yoonseo Choi">
<title>당직64</title>

<!-- ✅ 폰트 & 스타일 -->
<link rel="stylesheet" href="fonts.css">
<link rel="stylesheet" href="index.css">
<link rel="stylesheet" href="handover.css">
</head>

<body>
<?php include("header.php"); ?>

<div class="page-wrap">

    <!-- ✅ 날짜/시간 표시 -->
    <div id="datetime">로딩 중...</div>

    <!-- ✅ 메인 기능 영역 -->
    <section class="features-section">
        <h2 class="features-title">정시철수를 꿈꾸는 당직사관생도를 위한 업무 도우미</h2>

        <div class="features-row">
            <!-- 공지/문의 -->
            <div class="feature-card">
                <div class="feature-icon">
                    <img src="images/icon1.png" alt="공지사항 아이콘">
                </div>
                <h3>공지/문의</h3>
                <p>운영자를 부르는 마법의 주문: 404 error</p>
                <a href="notice.php" class="feature-link">바로가기 →</a>
            </div>

            <!-- 당직근무 순서 -->
            <div class="feature-card">
                <div class="feature-icon">
                    <img src="images/icon2.png" alt="폴더 아이콘">
                </div>
                <h3>당직근무 순서</h3>
                <p>오늘도 빙글빙글 돌아가는 당직 사이클</p>
                <?php if ($is_admin): ?>
                    <a href="cycle.php" class="feature-link">바로가기 →</a>
                <?php else: ?>
                    <a href="#" class="feature-link restrictedAccessBtn">바로가기 →</a>
                <?php endif; ?>
            </div>

            <!-- 제비뽑기 -->
            <div class="feature-card">
                <div class="feature-icon">
                    <img src="images/icon3.png" alt="폭탄 아이콘">
                </div>
                <h3>제비뽑기</h3>
                <p>오늘은 왠지 나다 싶으면 자원합시다</p>
                <a href="nada.php" class="feature-link">바로가기 →</a>
            </div>
        </div>
    </section>

    <!-- ✅ 인수인계 및 공지사항 섹션 -->
    <section class="handover-section">

        <!-- 공지사항 -->
        <div class="handover-box">
            <div class="handover-title">오늘 할 일</div>
            <div class="handover-content" id="noticeContent"></div>
        </div>
    </section>

</div>

<?php include("footer.php"); ?>

<!-- ✅ 접근 제한 모달 -->
<div id="restrictedModal" class="restricted-modal">
  <div class="restricted-modal-content">
    <p>⚠️ 당직근무자만 접속 가능한 페이지입니다.</p>
    <button id="closeRestrictedModal">확인</button>
  </div>
</div>

<!-- ✅ JS: 날짜/시간 + 공지 + 모달 -->
<script>
document.addEventListener("DOMContentLoaded", () => {
    // 날짜/시간 표시
    function updateDateTime() {
        const now = new Date();
        const weekdays = ['일','월','화','수','목','금','토'];
        const dtElem = document.getElementById('datetime');
        if (!dtElem) return;

        dtElem.textContent =
            `${now.getFullYear()}년 ${now.getMonth()+1}월 ${now.getDate()}일 (${weekdays[now.getDay()]}) ` +
            `${String(now.getHours()).padStart(2,'0')}:${String(now.getMinutes()).padStart(2,'0')}:${String(now.getSeconds()).padStart(2,'0')}`;
    }
    updateDateTime();              // 로딩 직후 즉시 실행
    setInterval(updateDateTime, 1000);  // 1초마다 갱신

    // 공지사항 자동 문구
    function updateNotice() {
        const day = new Date().getDay();
        let content = '';
        if (day === 3) content = '종교 최신화!';
        else if ([5,6].includes(day)) content = '외박 인원 최신화!';
        else if (day === 0) content = '종교 최신화!<br>외박 인원 최신화!';

        const noticeElem = document.getElementById('noticeContent');
        if (noticeElem) {
            noticeElem.innerHTML = content || '현재 공지사항이 없습니다.';
        }
    }
    updateNotice();

    // 접근 제한 모달 동작
    const restrictedBtns = document.querySelectorAll(".restrictedAccessBtn");
    const modal = document.getElementById("restrictedModal");
    const closeBtn = document.getElementById("closeRestrictedModal");

    restrictedBtns.forEach(btn => {
        btn.addEventListener("click", (e) => {
            e.preventDefault();
            if (modal) modal.style.display = "block";
        });
    });

    if (closeBtn) {
        closeBtn.addEventListener("click", () => {
            modal.style.display = "none";
        });
    }

    window.addEventListener("click", (e) => {
        if (e.target === modal) modal.style.display = "none";
    });
});
</script>

</body>
</html>
