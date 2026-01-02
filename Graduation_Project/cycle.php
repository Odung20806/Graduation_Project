<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
date_default_timezone_set('Asia/Seoul');

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("sql204.infinityfree.com", "if0_40327771", "kreisler1130", "if0_40327771_cadets");
$conn->set_charset("utf8");

// 선택된 날짜 (기본 = 오늘)
$selected_date = $_GET['date'] ?? date('Y-m-d');
$company = $_GET['company'] ?? '1중대';

// 이름 조회 함수
function getName($id, $conn) {
    if (!$id) return "";
    $r = $conn->query("SELECT name FROM cadets WHERE id='".intval($id)."'");
    return ($r && $r->num_rows) ? ($r->fetch_assoc())['name'] : "";
}

// 후보 목록 조회
$o = $conn->prepare("SELECT id, name FROM cadets WHERE company=? AND grade=4 ORDER BY name");
$o->bind_param("s", $company);
$o->execute();
$officer_candidates = $o->get_result();

$n = $conn->prepare("SELECT id, name FROM cadets WHERE company=? AND grade=3 ORDER BY name");
$n->bind_param("s", $company);
$n->execute();
$nco_candidates = $n->get_result();
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="initial-scale=1, width=device-width">
<title>당직근무 명령서</title>

<style>
.main-wrap {
  display: flex;
  flex-direction: row;            /* 가로 배치 고정 */
  justify-content: center;
  align-items: flex-start;
  gap: 40px;                      /* 기존 간격 유지 */
  width: 100%;                    /* 전체 폭 사용 */
  max-width: 1200px;              /* 너무 넓어지지 않도록 제한 */
  margin: 40px auto;              /* 화면 중앙 정렬 */
}
    
@media screen and (max-width: 768px) {
  .main-wrap {
    flex-direction: column;       /* 세로 배치로 변경 */
    align-items: center;
    justify-content: flex-start;
    gap: 14px;
    width: 95%;
    margin-top: 20px;
  }

  /* ✅ 달력: 비율 유지하면서 화면에 꽉 차게 */
  .calendar {
    width: 90vw;                  /* 화면 너비의 90%만 사용 */
    max-width: 360px;             /* 너무 넓어지지 않게 제한 */
    aspect-ratio: 1 / 1;          /* 정사각형 비율 유지 (핵심!) */
    padding: 14px;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    box-sizing: border-box;
  }

  .table-7day {
    width: 100%;
    max-width: 100%;
  }

  .table-7day table {
    font-size: 14px;
  }
}



/* 달력 유지 */
.calendar {
  width: 420px;
  padding: 20px;
  border-radius: 14px;
  background: #fff;
  box-shadow: 0 2px 12px rgba(0,0,0,0.12);
}

/* 요일 & 날짜 스타일 */
.cal-header { display:flex; justify-content:space-between; align-items:center; font-size:18px; font-weight:600; margin-bottom:10px;}
.cal-header button { border:none; background:none; font-size:20px; cursor:pointer; color:#086424;}
.cal-weekdays { display:grid; grid-template-columns:repeat(7,1fr); text-align:center; font-size:12px; margin-bottom:6px; color:#666;}
.cal-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:6px; text-align:center;}
.cal-grid div { padding:10px 0; border-radius:8px; cursor:pointer; }
.today { background:#f4f4f4; }
.selected { background:#086424; color:white; }

/* ✅ 중대 선택 세련화 */
select {
  padding:8px 14px;
  border-radius:8px;
  border:1px solid #d0d4da;
  font-size:16px;
  cursor:pointer;
  transition:0.2s;
}
select:hover { border-color:#086424; }

/* ✅ 7일 표 디자인 개선 + 중앙정렬 */
.table-7day { 
  width:480px; 
  margin-top:0; /* ✅ 표 상단을 중대 선택폴과 동일 높이에 정렬 */
}

.table-7day table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  font-size: 15px;
  text-align: center;
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.table-7day th { background:#f8fafc; padding:14px 10px; font-weight:600; border-bottom:1px solid #e3e8ee; }
.table-7day td { padding:14px 10px; border-bottom:1px solid #eef1f4; }

/* ✅ 선택된 날짜만 클릭 가능 */
.clickable { cursor:pointer; transition:0.15s; }
.clickable:hover { background:#e9f7ef; color:#086424; font-weight:600; }

/* 팝업 */
.popup { display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:white; padding:20px; border:2px solid #333; border-radius:10px; z-index:999; }
.grid { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; }
.grid div { padding:10px; border:1px solid #086424; border-radius:6px; cursor:pointer; text-align:center;}
.grid div:hover { background:#086424; color:white; }
    
/* ✅ 선택된 날짜 행 강조 (index.php와 톤 맞춤) */
.selected-row td {
  background:#e9f7ef !important;  /* 연한 초록 */
  font-weight:600;
  color:#086424;
}

</style>
</head>
<body>

<?php include("header.php"); ?>

<h2 style="text-align:center;margin-top:15px;">당직근무 순서</h2>

<div class="main-wrap">

<!-- ✅ 왼쪽: 달력 + 중대 -->
<div>
    
<form method="GET" style="text-align:center;margin-bottom:15px;">

<input type="hidden" name="date" value="<?= $selected_date ?>">
<select name="company" onchange="this.form.submit()">
<?php for($i=1;$i<=8;$i++): ?>
<option value="<?=$i?>중대" <?=($company=="$i"."중대"?"selected":"")?>><?=$i?>중대</option>
<?php endfor; ?>
</select>
</form>
    
<div class="calendar">
<?php
$year = date('Y', strtotime($selected_date));
$month = date('m', strtotime($selected_date));
$prev = date('Y-m-d', strtotime("$selected_date -1 month"));
$next = date('Y-m-d', strtotime("$selected_date +1 month"));
?>
<div class="cal-header">
<button onclick="location.href='cycle.php?date=<?=$prev?>&company=<?=$company?>'">◀</button>
<?=$year?>년 <?=$month?>월
<button onclick="location.href='cycle.php?date=<?=$next?>&company=<?=$company?>'">▶</button>
</div>

<div class="cal-weekdays"><div>일</div><div>월</div><div>화</div><div>수</div><div>목</div><div>금</div><div>토</div></div>

<div class="cal-grid">
<?php
$first = strtotime("$year-$month-01");
$start = date('w', $first);
$days = date('t', $first);
for ($i=0;$i<$start;$i++) echo "<div></div>";
for ($d=1;$d<=$days;$d++){
  $date_str = "$year-$month-".str_pad($d,2,'0',STR_PAD_LEFT);
  $cls = ($date_str==$selected_date)?"selected":(($date_str==date('Y-m-d'))?"today":"");
  echo "<div class='$cls' onclick=\"location.href='cycle.php?date=$date_str&company=$company'\">$d</div>";
}
?>
</div>
</div>
</div>

<!-- ✅ 오른쪽: 7일 표 -->
<div class="table-7day">
<table>
<tr><th>일자</th><th>당직사관생도</th><th>당직부사관생도</th></tr>
<?php
for ($i=-3; $i<=3; $i++):
  $d = date('Y-m-d', strtotime("$selected_date $i day"));
  $q = $conn->prepare("SELECT officer_id, nco_id FROM duty_cycle WHERE duty_date=? AND company=?");
  $q->bind_param("ss", $d, $company);
  $q->execute();
  $z = $q->get_result()->fetch_assoc();
  $oi = getName($z['officer_id'] ?? '', $conn);
  $ni = getName($z['nco_id'] ?? '', $conn);

  // ✅ 클릭 가능 여부 결정
  $tdClass = ($d == $selected_date) ? "clickable" : "";
?>
<tr class="<?= ($d==$selected_date)?'selected-row':'' ?>">
<td><?= $d ?></td>
<td class="<?= $tdClass ?>" <?= ($d==$selected_date) ? "onclick=\"openPopup('officer','$d')\"" : "" ?>><?= $oi ?: '선택' ?></td>
<td class="<?= $tdClass ?>" <?= ($d==$selected_date) ? "onclick=\"openPopup('nco','$d')\"" : "" ?>><?= $ni ?: '선택' ?></td>
</tr>
<?php endfor; ?>
</table>
</div>

</div>

<!-- 팝업 -->
<div class="popup" id="popupOfficer"><div class="grid">
<?php while($row=$officer_candidates->fetch_assoc()): ?>
<div onclick="assign('<?= $row['id'] ?>')"><?= $row['name'] ?></div>
<?php endwhile; ?>
</div></div>

<div class="popup" id="popupNCO"><div class="grid">
<?php while($row=$nco_candidates->fetch_assoc()): ?>
<div onclick="assign('<?= $row['id'] ?>')"><?= $row['name'] ?></div>
<?php endwhile; ?>
</div></div>

<script>
let targetRole,targetDate;

function openPopup(role,date){
  targetRole=role;
  targetDate=date;
  if(role==="officer") popupOfficer.style.display='block';
  else popupNCO.style.display='block';
}

function assign(id){
  location.href = "save_cycle.php?date="+targetDate+"&company=<?= $company ?>&role="+targetRole+"&id="+id;
}
</script>

<?php include("footer.php"); ?>
</body>
</html>
