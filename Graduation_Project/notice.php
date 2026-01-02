<?php
include("header.php");
include("db_connect.php");

// ✅ 공지글과 문의글 모두 불러오기
$sql = "SELECT * FROM notices ORDER BY is_notice DESC, created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, width=device-width">
<title>공지 및 문의 - 당직64</title>
<link rel="stylesheet" href="notice.css">
</head>

<body>
<main class="notice-container">
  <h1 class="notice-title">📢 공지 및 문의</h1>

  <div class="notice-toolbar">
    <?php if (isset($_SESSION['user_position']) && $_SESSION['user_position'] === 'admin'): ?>
      <button onclick="location.href='notice_write.php?notice=1'" class="write-btn">공지 작성</button>
    <?php endif; ?>
    <button onclick="location.href='notice_write.php'" class="write-btn green">문의글 작성</button>
  </div>

  <div class="notice-board">
    <?php if ($result && $result->num_rows > 0): ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="notice-card <?= $row['is_notice'] ? 'notice' : '' ?>" 
             onclick="location.href='notice_view.php?id=<?= $row['id'] ?>'">
          <h3><?= htmlspecialchars($row['title']) ?></h3>
          <p class="meta">
            <?= htmlspecialchars($row['author']) ?> · <?= substr($row['created_at'], 0, 10) ?>
            <?= $row['is_notice'] ? '📌' : '' ?>
          </p>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p class="no-posts">등록된 게시글이 없습니다.</p>
    <?php endif; ?>
  </div>
</main>

<?php include("footer.php"); ?>
</body>
</html>
