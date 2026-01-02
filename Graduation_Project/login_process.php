<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once "db_connect.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $password = $_POST['password'];

    $conn = new mysqli("sql204.infinityfree.com", "if0_40327771", "kreisler1130", "if0_40327771_cadets");
    $conn->set_charset("utf8");

    if ($conn->connect_error) {
        die("DB 연결 실패: " . $conn->connect_error);
    }

    $stmt = $conn->prepare("SELECT * FROM cadets WHERE id=?");
	$stmt->bind_param("s", $id);  // ✅ 문자열로 바인딩

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password']) || $password === $user['password']) {
            $_SESSION['user'] = $user['id'];   // ✅ 숫자형 PK 저장
            $_SESSION['user_position'] = $user['position'];

            header("Location: index.php");
            exit;
        } 
    }

    // ❗ 로그인 실패 시 여기로 통합
    header("Location: login.php?error=교번 또는 비밀번호가 틀렸습니다.");
    exit;
}
?>

