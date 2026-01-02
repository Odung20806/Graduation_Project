<?php
session_start();
session_destroy(); // 세션 종료

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

header("Location: index.php"); // 메인 페이지로 리다이렉트
exit;
?>
