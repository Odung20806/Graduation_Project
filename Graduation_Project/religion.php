<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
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

// cadets 테이블에서 religion 별 인원 수 조회 (null 제외)
$religions = ['천주교', '불교', '원불교', '개신교'];
$counts = [];
$total_count = 0;

foreach ($religions as $rel) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM cadets WHERE religion = ?");
    $stmt->bind_param("s", $rel);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $counts[$rel] = $result['cnt'];
    $total_count += $result['cnt'];
}

// 종교별 cadets 정보 조회
$cadets_by_religion = [];
foreach ($religions as $rel) {
    $stmt = $conn->prepare("SELECT id, name, grade FROM cadets WHERE religion = ? ORDER BY grade DESC, id ASC");
    $stmt->bind_param("s", $rel);
    $stmt->execute();
    $result = $stmt->get_result();
    $cadets_by_religion[$rel] = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>종교별 참여 통계</title>

    <!-- ✅ 분리된 CSS 파일 연결 -->
    <link rel="stylesheet" href="religion.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include("header.php"); ?>
    
    <div class="page-wrap">

        <h2>종교 총원: <?= $total_count ?>명</h2>

        <div class="container">

            <!-- 좌측: 세로형 막대그래프 -->
            <div class="chart-container">
                <canvas id="religionChart"></canvas>
            </div>

            <!-- 우측: 종교별 표 -->
            <div class="table-container">
                <?php foreach ($religions as $rel): ?>
                    <div class="table-section">
                        <div class="religion-title">
                            <?= $rel ?> (<?= $counts[$rel] ?>명)
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>교번</th>
                                    <th>이름</th>
                                    <th>학년</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cadets_by_religion[$rel] as $cadet): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($cadet['id']) ?></td>
                                        <td><?= htmlspecialchars($cadet['name']) ?></td>
                                        <td><?= htmlspecialchars($cadet['grade']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <?php include("footer.php"); ?>

    <script>
        const ctx = document.getElementById('religionChart').getContext('2d');
        const religionChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($counts)) ?>,
                datasets: [{
                    label: '참여 인원',
                    data: <?= json_encode(array_values($counts)) ?>,
                    backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        title: { display: true, text: '참여 인원' }
                    },
                    x: {
                        title: { display: true, text: '종교' }
                    }
                }
            }
        });
    </script>
</body>
</html>
