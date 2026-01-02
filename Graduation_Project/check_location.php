<?php
session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(["error" => "로그인 필요"]);
    exit;
}

// ✅ DB 연결
$conn = new mysqli(
    "sql204.infinityfree.com",
    "if0_40327771",
    "kreisler1130",
    "if0_40327771_cadets"
);
$conn->set_charset("utf8");

if ($conn->connect_error) {
    echo json_encode(["error" => "DB 연결 실패"]);
    exit;
}

$user_id = intval($_SESSION['user']);
$lat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$lng = isset($_GET['lng']) ? floatval($_GET['lng']) : null;

if ($lat === null || $lng === null) {
    echo json_encode(["error" => "위치 정보 부족"]);
    exit;
}

// ✅ 복귀 판정 함수
function calculate_return_status($lat, $lng) {
    // 화랑관 광장 기준 좌표
    $academy_lat = 37.624128;
    $academy_lng = 127.101518;

    $lat1 = deg2rad($academy_lat);
    $lon1 = deg2rad($academy_lng);
    $lat2 = deg2rad($lat);
    $lon2 = deg2rad($lng);

    $dlat = $lat2 - $lat1;
    $dlon = $lon2 - $lon1;

    $a = sin($dlat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dlon / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = 6371000 * $c; // meters

    // 160m 이내면 복귀
    $returned = ($distance <= 160) ? 'O' : 'X';
    return [$returned, $distance];
}

// ✅ 복귀 상태 계산
list($returned, $distance) = calculate_return_status($lat, $lng);

// ✅ DB 업데이트 (⚠ 컬럼명: returned)
$stmt = $conn->prepare("UPDATE cadets SET returned = ? WHERE id = ?");
$stmt->bind_param("si", $returned, $user_id);
$stmt->execute();
$affected_rows = $stmt->affected_rows;
$stmt->close();

// ✅ 사용자 중대 확인
$user = $conn->query("SELECT company FROM cadets WHERE id='$user_id'")->fetch_assoc();
$company = $user ? $user['company'] : null;

// ✅ 중대별 복귀 통계 (⚠ 컬럼명: returned)
$unit_stats = ['O'=>0, 'X'=>0, 'NULL'=>0, 'total'=>0];

if ($company) {
    $stat = $conn->query("
        SELECT 
            CASE 
                WHEN returned='O' THEN 'O'
                WHEN returned='X' THEN 'X'
                ELSE 'NULL'
            END AS status,
            COUNT(*) AS cnt
        FROM cadets
        WHERE company='$company'
        GROUP BY status
    ");

    while ($row = $stat->fetch_assoc()) {
        $unit_stats[$row['status']] = (int)$row['cnt'];
    }

    $total_row = $conn->query("SELECT COUNT(*) AS total FROM cadets WHERE company='$company'")
        ->fetch_assoc();
    $unit_stats['total'] = (int)$total_row['total'];
}

// ✅ 최종 JSON 반환 (한 번만)
echo json_encode([
    "returned"       => $returned,
    "distance_m"     => round($distance, 1),
    "affected_rows"  => $affected_rows, // 업데이트된 행 수(디버깅용)
    "user_id"        => $user_id,       // 디버깅용
    "unit_stats"     => $unit_stats
]);

$conn->close();
