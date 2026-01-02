<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 로그인 체크
$user_id = $_SESSION['user'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

// DB 연결
$conn = new mysqli("sql204.infinityfree.com", "if0_40327771", "kreisler1130", "if0_40327771_cadets");
$conn->set_charset("utf8");
if ($conn->connect_error) die("DB 연결 실패: " . $conn->connect_error);

// ---------------------------------------------------------------------
// ✅ DELETE 처리
// ---------------------------------------------------------------------
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);

    // 본인 외출만 삭제되도록 보호
    $stmt = $conn->prepare("DELETE FROM `leave` WHERE no = ? AND id = ?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: leave_list.php");
    exit;
}

// ---------------------------------------------------------------------
// ✅ 사용자 외출 목록 조회
// leave 테이블에 PK가 no 로 되어있다고 가정 (없다면 반드시 추가 필요)
// ---------------------------------------------------------------------
$stmt = $conn->prepare("
    SELECT 
        no,
        type,
        l_date,
        l_date2,
        day,
        depart_time,
        return_time,
        occation,
        reason,
        clothes
    FROM `leave`
    WHERE id = ?
    ORDER BY l_date DESC, depart_time ASC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$leaves = [];
while ($row = $result->fetch_assoc()) {
    $leaves[] = $row;
}
$stmt->close();
$conn->close();

include("header.php");
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>외출 신청 내역</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Pretendard', 'Noto Sans KR', sans-serif;
            background: #ffffff;
            color: #222;
        }

        .page-wrap {
            min-height: calc(100vh - 200px);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 60px 20px;
        }

        .container {
            width: 100%;
            max-width: 980px;
            padding: 32px 40px;
            border-radius: 14px;
            border: 1px solid #e3e3e3;
            background: #fff;
            box-shadow: 0px 4px 14px rgba(0,0,0,0.05);
        }

        h2 {
            text-align: center;
            font-size: 24px;
            margin-bottom: 28px;
            color: #086424;
            font-weight: 600;
        }

        .table-wrapper { width: 100%; overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            min-width: 760px;
        }

        th, td {
            padding: 10px 8px;
            border-bottom: 1px solid #e6e6e6;
            text-align: center;
        }

        thead {
            background: #f3f7f3;
        }

        tbody tr:hover { background: #f8fcf8; }

        .type-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .type-특별외출 { background: #e9f6ef; color: #086424; }
        .type-평일외출 { background: #e8f0ff; color: #234c9b; }

        .delete-btn {
            background: #d9534f;
            color: white;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            text-decoration: none;
            transition: 0.2s;
        }
        .delete-btn:hover {
            background: #b44440;
        }

        .empty {
            text-align:center;
            padding: 40px 0;
            color:#777;
        }
    </style>

    <script>
        function confirmDelete(no) {
            if (confirm("정말 삭제하시겠습니까?")) {
                window.location.href = "leave_list.php?delete=" + no;
            }
        }
    </script>
</head>

<body>

<div class="page-wrap">
    <div class="container">

        <h2>외출 신청 내역</h2>

        <?php if (count($leaves) === 0): ?>
            <div class="empty">신청한 외출 내역이 없습니다.</div>

        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>종류</th>
                        <th>날짜</th>
                        <th>요일</th>
                        <th>출발</th>
                        <th>복귀</th>
                        <th>종료일(평일)</th>
                        <th>장소</th>
                        <th>사유</th>
                        <th>복장</th>
                        <th>삭제</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($leaves as $row): ?>
                        <tr>
                            <td><?= $row['no'] ?></td>
                            <td>
                                <span class="type-badge type-<?= htmlspecialchars($row['type']) ?>">
                                    <?= htmlspecialchars($row['type']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($row['l_date']) ?></td>
                            <td><?= htmlspecialchars($row['day']) ?></td>
                            <td><?= htmlspecialchars($row['depart_time']) ?></td>
                            <td><?= htmlspecialchars($row['return_time']) ?></td>
                            <td><?= $row['type'] === '평일외출' ? htmlspecialchars($row['l_date2']) : '-' ?></td>
                            <td><?= htmlspecialchars($row['occation']) ?></td>
                            <td><?= htmlspecialchars($row['reason']) ?></td>
                            <td><?= htmlspecialchars($row['clothes']) ?></td>

                            <td>
                                <a href="javascript:void(0);" 
                                   class="delete-btn"
                                   onclick="confirmDelete(<?= $row['no'] ?>)">
                                   삭제
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php include("footer.php"); ?>
</body>
</html>