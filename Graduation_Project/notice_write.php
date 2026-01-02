<?php
include("header.php");
include("db_connect.php");

// ✅ 글 작성 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author = $_SESSION['user'] ?? '익명';

    // 관리자는 공지글 작성 가능
    $is_notice = 0;
    if (isset($_SESSION['user_position']) && $_SESSION['user_position'] === 'admin') {
        $is_notice = isset($_POST['is_notice']) ? 1 : 0;
    }

    if ($title !== '' && $content !== '') {
        $stmt = $conn->prepare("INSERT INTO notices (title, content, author, is_notice) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $title, $content, $author, $is_notice);
        $stmt->execute();

        echo "<script>alert('글이 등록되었습니다.'); location.href='notice.php';</script>";
        exit;
    } else {
        echo "<script>alert('제목과 내용을 모두 입력해주세요.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, width=device-width">
<title>글 작성 - 당직64</title>
<link rel="stylesheet" href="notice.css">
</head>

<body>
<main class="notice-container">
  <h1 class="notice-title">📝 글 작성</h1>

  <form method="POST" class="notice-form">
    <input type="text" name="title" placeholder="제목을 입력하세요" required>
    <textarea name="content" placeholder="내용을 입력하세요" required></textarea>

    <?php if (isset($_SESSION['user_position']) && $_SESSION['user_position'] === 'admin'): ?>
      <label class="notice-checkbox">
        <input type="checkbox" name="is_notice"> 공지글로 등록
      </label>
    <?php endif; ?>

    <div class="btn-group">
      <button type="submit" class="write-btn green">등록</button>
      <button type="button" class="write-btn" onclick="history.back()">취소</button>
    </div>
  </form>
</main>

<?php include("footer.php"); ?>
</body>
</html>
