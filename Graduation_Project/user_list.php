<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// DB 연결
$conn = new mysqli(
    "sql204.infinityfree.com",
    "if0_40327771",
    "kreisler1130",
    "if0_40327771_cadets"
);
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("DB 연결 실패: " . $conn->connect_error);
}

$user_id = $_SESSION['user'];
$user_query = $conn->query("SELECT position FROM cadets WHERE id = '$user_id'");
$user_data = $user_query->fetch_assoc();
$user_position = $user_data ? $user_data['position'] : "";
$_SESSION['user_position'] = $user_position;

// 필터값
$filter_gender  = $_GET['gender']  ?? '';
$filter_grade   = $_GET['grade']   ?? '';
$filter_company = $_GET['company'] ?? '';
$filter_platoon = $_GET['platoon'] ?? '';
$filter_squad   = $_GET['squad']   ?? '';

// 페이징 설정
$limit = 15;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// 전체 개수 조회
$count_sql = "SELECT COUNT(*) AS total FROM cadets WHERE 1";
if ($filter_gender)  $count_sql .= " AND gender='"  . $conn->real_escape_string($filter_gender)  . "'";
if ($filter_grade)   $count_sql .= " AND grade='"   . $conn->real_escape_string($filter_grade)   . "'";
if ($filter_company) $count_sql .= " AND company='" . $conn->real_escape_string($filter_company) . "'";
if ($filter_platoon) $count_sql .= " AND platoon='" . $conn->real_escape_string($filter_platoon) . "'";
if ($filter_squad)   $count_sql .= " AND squad='"   . $conn->real_escape_string($filter_squad)   . "'";

$count_result = $conn->query($count_sql);
$total_rows = $count_result->fetch_assoc()['total'] ?? 0;
$total_pages = $total_rows > 0 ? ceil($total_rows / $limit) : 1;

// 데이터 조회
$sql = "SELECT * FROM cadets WHERE 1";
if ($filter_gender)  $sql .= " AND gender='"  . $conn->real_escape_string($filter_gender)  . "'";
if ($filter_grade)   $sql .= " AND grade='"   . $conn->real_escape_string($filter_grade)   . "'";
if ($filter_company) $sql .= " AND company='" . $conn->real_escape_string($filter_company) . "'";
if ($filter_platoon) $sql .= " AND platoon='" . $conn->real_escape_string($filter_platoon) . "'";
if ($filter_squad)   $sql .= " AND squad='"   . $conn->real_escape_string($filter_squad)   . "'";
$sql .= " ORDER BY grade DESC, id ASC LIMIT $limit OFFSET $offset";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, width=device-width">
<title>연명부</title>

<!-- fonts.css는 header.php 등에서 공통으로 로드된다고 가정 -->
<link rel="stylesheet" href="user_list.css">

<script>
function autoFilter() {
    document.getElementById('filterForm').submit();
}
</script>
</head>
<body>
<?php include("header.php"); ?>

<div class="user-list-wrap">
  <div class="user-list-card">

    <!-- 상단 타이틀 + 총원 + 새 유저 버튼 -->
    <div class="user-list-top">
      <div class="user-list-text">
        <h1 class="user-list-title">연명부</h1>
        <p class="user-list-subtitle">필터를 이용해 학년·중대·소대·분대별로 인원을 조회할 수 있습니다.</p>
      </div>
      <div class="user-list-actions">
        <span class="count-display">총 <?= $total_rows ?>명</span>
        <a href="add_user.php" class="add-user-link">새 유저 추가</a>
      </div>
    </div>

    <!-- 필터 바 -->
    <form id="filterForm" method="GET" class="filter-bar">

      <!-- 성별 -->
      <select name="gender" onchange="autoFilter()">
        <option value="">성별</option>
        <option value="남" <?= $filter_gender === '남' ? 'selected' : '' ?>>남</option>
        <option value="여" <?= $filter_gender === '여' ? 'selected' : '' ?>>여</option>
      </select>

      <!-- 학년 -->
      <select name="grade" onchange="autoFilter()">
        <option value="">학년</option>
        <?php for ($i = 1; $i <= 4; $i++): ?>
          <option value="<?= $i ?>" <?= $filter_grade == $i ? 'selected' : '' ?>>
            <?= $i ?>학년
          </option>
        <?php endfor; ?>
      </select>

      <!-- 중대 -->
      <select name="company" onchange="autoFilter()">
        <option value="">중대</option>
        <?php for ($i = 1; $i <= 8; $i++): ?>
          <option value="<?= $i ?>중대" <?= $filter_company == "{$i}중대" ? 'selected' : '' ?>>
            <?= $i ?>중대
          </option>
        <?php endfor; ?>
      </select>

      <!-- 소대 -->
      <select name="platoon" onchange="autoFilter()">
        <option value="">소대</option>
        <option value="본부" <?= $filter_platoon === '본부' ? 'selected' : '' ?>>본부</option>
        <?php for ($i = 1; $i <= 4; $i++): ?>
          <option value="<?= $i ?>" <?= $filter_platoon == (string)$i ? 'selected' : '' ?>>
            <?= $i ?>소대
          </option>
        <?php endfor; ?>
      </select>

      <!-- 분대 -->
      <select name="squad" onchange="autoFilter()">
        <option value="">분대</option>
        <option value="본부" <?= $filter_squad === '본부' ? 'selected' : '' ?>>본부</option>
        <?php for ($i = 1; $i <= 4; $i++): ?>
          <option value="<?= $i ?>" <?= $filter_squad == (string)$i ? 'selected' : '' ?>>
            <?= $i ?>분대
          </option>
        <?php endfor; ?>
      </select>

    </form>

    <!-- 테이블 -->
    <div class="table-wrapper">
      <table class="user-table">
        <tr>
          <th>교번</th>
          <th>이름</th>
          <th>성별</th>
          <th>학년</th>
          <th>학과</th>
          <th>중대</th>
          <th>소대</th>
          <th>분대</th>
          <th>수정</th>
          <?php if ($user_position === 'admin'): ?>
            <th>삭제</th>
          <?php endif; ?>
        </tr>

        <?php if ($result && $result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><?= htmlspecialchars($row['id']) ?></td>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= htmlspecialchars($row['gender']) ?></td>
              <td><?= htmlspecialchars($row['grade']) ?></td>
              <td><?= htmlspecialchars($row['major']) ?></td>
              <td><?= htmlspecialchars($row['company']) ?></td>
              <td><?= htmlspecialchars($row['platoon']) ?></td>
              <td><?= htmlspecialchars($row['squad']) ?></td>
              <td>
                <a href="edit_user.php?id=<?= $row['id'] ?>" class="edit-link">수정</a>
              </td>
              <?php if ($user_position === 'admin'): ?>
                <td>
                  <a href="delete_user.php?id=<?= $row['id'] ?>"
                     class="delete-link"
                     onclick="return confirm('정말 삭제하시겠습니까?')">삭제</a>
                </td>
              <?php endif; ?>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="<?= $user_position === 'admin' ? 10 : 9 ?>">등록된 사용자가 없습니다.</td>
          </tr>
        <?php endif; ?>
      </table>
    </div>

    <!-- 페이지네이션 -->
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a
          class="page-nav"
          href="?page=<?= $page - 1 ?>&gender=<?= urlencode($filter_gender) ?>&grade=<?= urlencode($filter_grade) ?>&company=<?= urlencode($filter_company) ?>&platoon=<?= urlencode($filter_platoon) ?>&squad=<?= urlencode($filter_squad) ?>"
        >◀</a>
      <?php endif; ?>

      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a
          class="page-link <?= $page == $i ? 'current' : '' ?>"
          href="?page=<?= $i ?>&gender=<?= urlencode($filter_gender) ?>&grade=<?= urlencode($filter_grade) ?>&company=<?= urlencode($filter_company) ?>&platoon=<?= urlencode($filter_platoon) ?>&squad=<?= urlencode($filter_squad) ?>"
        ><?= $i ?></a>
      <?php endfor; ?>

      <?php if ($page < $total_pages): ?>
        <a
          class="page-nav"
          href="?page=<?= $page + 1 ?>&gender=<?= urlencode($filter_gender) ?>&grade=<?= urlencode($filter_grade) ?>&company=<?= urlencode($filter_company) ?>&platoon=<?= urlencode($filter_platoon) ?>&squad=<?= urlencode($filter_squad) ?>"
        >▶</a>
      <?php endif; ?>
    </div>

  </div>
</div>

<?php include("footer.php"); ?>
</body>
</html>

<?php $conn->close(); ?>
