<?php
include("header.php");
include("db_connect.php");

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    echo "<script>alert('잘못된 접근입니다.'); history.back();</script>";
    exit;
}

// 게시글 조회
$result = $conn->query("SELECT * FROM notices WHERE id = $id");
$post = $result->fetch_assoc();
if (!$post) {
    echo "<script>alert('존재하지 않는 게시글입니다.'); history.back();</script>";
    exit;
}

// ✅ 작성자 이름 가져오기 (author가 cadets.id인 경우)
$author_name = $post['author']; // 기본값은 기존 값
if (ctype_digit((string)$post['author'])) {
    $author_id = intval($post['author']);
    $stmt = $conn->prepare("SELECT name FROM cadets WHERE id = ?");
    $stmt->bind_param("i", $author_id);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $author_name = $row['name']; // id 대신 이름으로 표시
        }
    }
    $stmt->close();
}

// 작성자/관리자 권한 체크 (원래 있던 기능)
$is_author = isset($_SESSION['user']) && $_SESSION['user'] === $post['author'];
$is_admin = isset($_SESSION['user_position']) && $_SESSION['user_position'] === 'admin';

// ✅ 댓글 작성 처리 (익명 가능, 로그인 불필요)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $writer  = trim($_POST['writer'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] !== ''
        ? intval($_POST['parent_id'])
        : null;

    if ($writer === '') $writer = '익명';

    if ($content === '') {
        echo "<script>alert('내용을 입력해주세요.'); history.back();</script>";
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO notice_comments (notice_id, parent_id, writer, content, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");

    if ($parent_id === null) {
        // parent_id가 NULL인 경우 바인딩을 다르게 처리
        $null = null;
        $stmt->bind_param("iiss", $id, $null, $writer, $content);
    } else {
        $stmt->bind_param("iiss", $id, $parent_id, $writer, $content);
    }

    if ($stmt->execute()) {
        echo "<script>alert('댓글이 등록되었습니다.'); location.href='notice_view.php?id={$id}#comments';</script>";
        $stmt->close();
        exit;
    } else {
        $stmt->close();
        echo "<script>alert('댓글 등록 중 오류가 발생했습니다.'); history.back();</script>";
        exit;
    }
}

// ✅ 댓글 목록 불러오기
$comments_by_parent = [];

$stmt = $conn->prepare("
    SELECT id, parent_id, writer, content, created_at
    FROM notice_comments
    WHERE notice_id = ?
    ORDER BY created_at ASC, id ASC
");
$stmt->bind_param("i", $id);
$stmt->execute();
$comments_res = $stmt->get_result();

while ($row = $comments_res->fetch_assoc()) {
    $pid = $row['parent_id'] ? intval($row['parent_id']) : 0; // 최상위 댓글은 parent_id = 0으로 취급
    if (!isset($comments_by_parent[$pid])) {
        $comments_by_parent[$pid] = [];
    }
    $comments_by_parent[$pid][] = $row;
}
$stmt->close();

// ✅ 재귀적으로 댓글 + 대댓글 렌더링
function render_comments($parent_id, $comments_by_parent, $level = 0) {
    if (!isset($comments_by_parent[$parent_id])) return;

    foreach ($comments_by_parent[$parent_id] as $c) {
        ?>
        <div class="comment" id="comment-<?= $c['id'] ?>" style="margin-left: <?= $level * 16 ?>px;">
          <div class="comment-meta">
            <span class="comment-writer"><?= htmlspecialchars($c['writer'] ?: '익명') ?></span>
            <span class="comment-date"><?= substr($c['created_at'], 0, 16) ?></span>
          </div>
          <div class="comment-content">
            <?= nl2br(htmlspecialchars($c['content'])) ?>
          </div>
          <button type="button" class="reply-toggle" data-comment-id="<?= $c['id'] ?>">답글</button>

          <!-- 답글 작성 폼 -->
          <form method="post" class="reply-form" id="reply-form-<?= $c['id'] ?>" style="display:none;">
            <input type="hidden" name="parent_id" value="<?= $c['id'] ?>">
            <div class="comment-form-top">
              <input type="text" name="writer" placeholder="닉네임 (선택)">
            </div>
            <textarea name="content" required placeholder="답글을 입력하세요."></textarea>
            <button type="submit" class="write-btn small">등록</button>
          </form>

          <?php
          // 대댓글 재귀 호출
          render_comments($c['id'], $comments_by_parent, $level + 1);
          ?>
        </div>
        <?php
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, width=device-width">
<title><?= htmlspecialchars($post['title']) ?> - 당직64</title>
<link rel="stylesheet" href="notice.css">
</head>

<body>
<main class="notice-container">
  <h1 class="notice-title"><?= htmlspecialchars($post['title']) ?></h1>

  <div class="notice-view">
    <p class="meta">
      작성자: <?= htmlspecialchars($author_name) ?> |
      작성일: <?= substr($post['created_at'], 0, 16) ?>
      <?= $post['is_notice'] ? '📌 (공지)' : '' ?>
    </p>
    <div class="content">
      <?= nl2br(htmlspecialchars($post['content'])) ?>
    </div>

    <div class="btn-group">
      <button class="write-btn" onclick="location.href='notice.php'">목록</button>
      <?php if ($is_author || $is_admin): ?>
        <button class="write-btn" style="background:#c0392b;color:#fff;"
                onclick="if(confirm('정말 삭제하시겠습니까?')) location.href='notice_delete.php?id=<?= $post['id'] ?>'">
          삭제
        </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- ✅ 댓글 영역 -->
  <section class="comments-section" id="comments">
    <h2 class="comments-title">댓글</h2>

    <!-- 댓글 작성 폼 (최상위 댓글) -->
    <form method="post" class="comment-form">
      <input type="hidden" name="parent_id" value="">
      <div class="comment-form-top">
        <input type="text" name="writer" placeholder="닉네임 (선택)">
      </div>
      <textarea name="content" required placeholder="댓글을 입력하세요."></textarea>
      <button type="submit" class="write-btn">댓글 등록</button>
    </form>

    <!-- 댓글 리스트 -->
    <div class="comments-list">
      <?php
      if (isset($comments_by_parent[0]) && count($comments_by_parent[0]) > 0) {
          render_comments(0, $comments_by_parent);
      } else {
          echo "<p class='no-comments'>아직 댓글이 없습니다.</p>";
      }
      ?>
    </div>
  </section>

</main>

<?php include("footer.php"); ?>

<!-- ✅ 답글 폼 토글 스크립트 -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.reply-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = this.dataset.commentId;
      var form = document.getElementById('reply-form-' + id);
      if (!form) return;
      if (form.style.display === 'none' || form.style.display === '') {
        form.style.display = 'block';
      } else {
        form.style.display = 'none';
      }
    });
  });
});
</script>

</body>
</html>