<?php
$host = "sql204.infinityfree.com"; // InfinityFree가 제공하는 DB 호스트명 (예: sql301.epizy.com)
$user = "if0_40327771";     // InfinityFree에서 생성한 MySQL 사용자명
$pass = "kreisler1130";     // 위 사용자 생성 시 입력한 비밀번호
$dbname = "if0_40327771_cadets"; // InfinityFree의 DB 이름

$conn = new mysqli($host, $user, $pass, $dbname);
$conn->set_charset("utf8"); // 한글 깨짐 방지

if ($conn->connect_error) {
    die("DB 연결 실패: " . $conn->connect_error);
}
?>
