<?php
include("db_connect.php");
session_start();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    echo "<script>alert('잘못된 접근입니다.'); history.back();</script>";
    exit;
}

$result = $conn->query("SELECT * FROM notices WHERE id = $id");
$post = $result->fetch_assoc();
if (!$post) {
    echo "<script>alert('존재하지 않는 게시글입니다.'); history.back();</script>";
    exit;
}

$is_author = isset($_SESSION['user']) && $_SESSION['user'] === $post['author'];
$is_admin = isset($_SESSION['user_position']) && $_SESSION['user_position'] === 'admin';

if ($is_author || $is_admin) {
    $stmt = $conn->prepare("DELETE FROM notices WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    echo "<script>alert('게시글이 삭제되었습니다.'); location.href='notice.php';</script>";
} else {
    echo "<script>alert('삭제 권한이 없습니다.'); history.back();</script>";
}
?>
