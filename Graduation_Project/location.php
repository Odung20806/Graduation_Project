<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// DB 연결
$conn = new mysqli("sql204.infinityfree.com", "if0_40327771", "kreisler1130", "if0_40327771_cadets");
$conn->set_charset("utf8");
if ($conn->connect_error) die("DB 연결 실패: " . $conn->connect_error);

// 로그인 사용자 정보
$id = $_SESSION['user'];
$user_result = $conn->query("SELECT name, returned FROM cadets WHERE id='$id'");
$user = $user_result->fetch_assoc();
if (!$user) die("로그인된 사용자가 존재하지 않습니다.");

// 상태 텍스트 & 색상
$return_status = ($user['returned'] === 'O') ? "✅ 복귀 완료" : "❌ 미복귀";
$status_class = ($user['returned'] === 'O') ? "returned" : "not-returned";
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>복귀 현황</title>

<style>
body { margin:0; padding:0; background:#fff; font-family:'Freesentation5Medium',sans-serif; color:#222; }

.main-box {
    max-width: 480px;
    margin: 90px auto 110px;
    padding: 32px 28px;
    border: 1px solid #dcdcdc;
    border-radius: 14px;
    background: #ffffff;
    text-align: center;
}

h1 {
    color:#086424;
    font-family:'Freesentation6SemiBold';
    margin-bottom: 28px;
    font-size: 24px;
}

.status {
    font-size: 22px;
    border-radius: 10px;
    padding: 20px 0;
    border: 1px solid #dcdcdc;
    margin-top: 14px;
    font-weight:bold;
}

.returned { color:#086424; }
.not-returned { color:#c62828; }
.page-wrap {
    min-height: calc(100vh - 200px);
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding-top: 60px;
}
    
</style>
</head>

<body>

<?php include("header.php"); ?>

<div class="page-wrap">
    <div class="main-box">
        <h1>현재 복귀 상태</h1>

        <p><strong><?php echo $user['name']; ?></strong> 님</p>

        <div id="statusBox" class="status <?php echo $status_class; ?>">
            <?php echo $return_status; ?>
        </div>

        <p style="margin-top:12px; font-size:14px; color:#666;">
            GPS 수신이 불안정할 경우 정확도가 떨어질 수 있습니다.
        </p>
    </div>
</div>
    

<?php include("footer.php"); ?>

<!-- ✅ GPS 기반 복귀 상태 자동 업데이트 -->
<script>
function updateLocation() {
    if (!navigator.geolocation) {
        alert("GPS를 지원하지 않는 기기입니다.");
        return;
    }

    navigator.geolocation.getCurrentPosition(
        function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            fetch(`check_location.php?lat=${lat}&lng=${lng}`)
                .then(res => res.json())
                .then(data => {
                    const box = document.getElementById("statusBox");
                    if (data.returned === 'O') {
                        box.textContent = "✅ 복귀 완료";
                        box.className = "status returned";
                    } else {
                        box.textContent = "❌ 미복귀";
                        box.className = "status not-returned";
                    }
                })
                .catch(err => console.error("위치 갱신 오류:", err));
        },
        function() {
            alert("GPS 정보를 가져올 수 없습니다. 위치 권한을 허용해주세요.");
        }
    );
}

// ✅ 페이지 열리면 바로 GPS 확인 실행
window.onload = updateLocation;
</script>
</body>
</html>
