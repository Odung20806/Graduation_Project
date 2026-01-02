<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// DB 연결
$conn = new mysqli("sql204.infinityfree.com", "if0_40327771", "kreisler1130", "if0_40327771_cadets");
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("DB 연결 실패: " . $conn->connect_error);
}

// GET으로 id 받아옴
$id = $_GET['id'] ?? null;
if (!$id) {
    die("잘못된 접근입니다.");
}

// ✅ Prepared Statement 사용 (보안 강화)
$stmt = $conn->prepare("DELETE FROM cadets WHERE id = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$stmt->close();
$conn->close();

// 완료 후 목록 페이지로 이동
header("Location: user_list.php");
exit;
?>
