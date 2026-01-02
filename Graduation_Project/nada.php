<?php
// nada.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== DB 연결 (개인 뽑기에서 사용) =====
$DB_HOST = "sql204.infinityfree.com";
$DB_USER = "if0_40327771";
$DB_PASS = "kreisler1130";
$DB_NAME = "if0_40327771_cadets";

$mysqli = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$mysqli->connect_error) {
    $mysqli->set_charset("utf8");
}

// ===== 탭 상태 유지 =====
$activeTab = ($_POST['mode'] ?? '') === 'person_draw' ? 'tab-person' : 'tab-loser';

// ===== 개인 뽑기 처리 =====
$personResults = [];
$personNote = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['mode'] ?? '') === 'person_draw') {
    $selCompany = intval($_POST['company'] ?? 1);
    $selGrade   = $_POST['grade'] ?? 'all';
    $pickCount  = max(1, intval($_POST['pick_count'] ?? 1));

    if (!$mysqli->connect_error) {
        $sql = "SELECT id, name, grade, company, platoon, squad FROM cadets WHERE company = ?";
        $types = "i";
        $params = [$selCompany];

        if ($selGrade !== 'all') {
            $sql .= " AND grade = ?";
            $types .= "i";
            $params[] = intval($selGrade);
        }

        $sql .= " ORDER BY RAND() LIMIT ?";
        $types .= "i";
        $params[] = $pickCount;

        $stmt = $mysqli->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $personResults[] = $row;
            }
            $stmt->close();
            if (count($personResults) < $pickCount) {
                $personNote = "요청 인원($pickCount)보다 적어 ".count($personResults)."명만 추첨되었습니다.";
            }
        } else {
            $personNote = "⚠️ SQL 실행 오류";
        }
    } else {
        $personNote = "⚠️ DB 연결 실패";
    }
}

include("header.php");
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="initial-scale=1, width=device-width" />
<title>뽑기 도구</title>

<style>
/* ✅ 기존 CSS 그대로 유지 */
:root { --brand:#086424; --ink:#111; --muted:#6b7280; --bg:#f7f7f9; --card:#ffffff; --ring:#e5e7eb; }
body { background:#fff; }
.page-wrap { min-height: calc(100vh - 200px); display:flex; justify-content:center; align-items:flex-start; padding-top:40px; padding-bottom:60px; }
.container { max-width: 1000px; margin:auto; padding:0 16px; width:100%; }
.title { font-size:22px; font-weight:700; margin-bottom:18px; }
.tabs { display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap; }
.tab-btn { padding:10px 14px; border:1px solid var(--ring); background:#fff; border-radius:10px; cursor:pointer; font-weight:600; }
.tab-btn.active { outline:2px solid var(--brand); }
.card { background:var(--card); border:1px solid var(--ring); border-radius:14px; padding:16px; margin-top:10px; }
.row { display:flex; gap:14px; flex-wrap:wrap; align-items:center; }
.label { font-weight:700; }
.num-input, .select { height:38px; border:1px solid var(--ring); border-radius:10px; padding:0 10px; }
.btn { border:none; border-radius:12px; background:var(--brand); color:#fff; padding:10px 14px; cursor:pointer; font-weight:700; }
.btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--ring); }
.results { margin-top:14px; display:grid; gap:10px; }
.result-item { border:1px solid var(--ring); border-radius:12px; padding:10px 12px; background:var(--bg); }
.grid { display:grid; gap:8px; margin-top:12px; }
.cell { border:1px solid var(--ring); border-radius:12px; padding:12px; min-height:72px; background:#fff; text-align:center; }
.note { margin-top:8px; color:#b45309; font-size:14px; }
.muted { color:var(--muted); font-size:14px; }
</style>
</head>
<body>

<div class="page-wrap">
<div class="container">

    <div class="title">뽑기 도구</div>

    <div class="tabs">
        <button class="tab-btn <?= $activeTab==='tab-loser'?'active':'' ?>" data-tab="tab-loser">꽝 뽑기</button>
        <button class="tab-btn <?= $activeTab==='tab-order'?'active':'' ?>" data-tab="tab-order">순서 뽑기</button>
        <button class="tab-btn <?= $activeTab==='tab-person'?'active':'' ?>" data-tab="tab-person">개인 뽑기</button>
    </div>

    <!-- 꽝 뽑기 -->
    <div id="tab-loser" class="card" style="<?= $activeTab==='tab-loser'?'':'display:none;' ?>">
        <div class="row">
          <span class="label">몇 개?</span>
          <input id="loser-count" type="number" class="num-input" min="1" max="50" value="1" />
        </div>

        <button class="btn ghost" data-loser="company">중대 뽑기</button>
        <button class="btn ghost" data-loser="platoon">소대 뽑기</button>
        <button class="btn ghost" data-loser="squad">분대 뽑기</button>

        <div id="loser-results" class="results"></div>
    </div>

    <!-- 순서 뽑기 -->
    <div id="tab-order" class="card" style="<?= $activeTab==='tab-order'?'':'display:none;' ?>">
        <select id="order-target" class="select">
          <option value="company">중대</option>
          <option value="platoon">소대</option>
          <option value="squad">분대</option>
        </select>
        <button id="order-do" class="btn">순서 뽑기</button>
        <div id="order-results" class="results"></div>
    </div>

    <!-- 개인 뽑기 -->
    <div id="tab-person" class="card" style="<?= $activeTab==='tab-person'?'':'display:none;' ?>">
        <form method="post" class="row" style="gap:14px;">
          <input type="hidden" name="mode" value="person_draw">
          <select name="company" class="select">
            <?php for ($c=1;$c<=8;$c++): ?>
                <option value="<?= $c ?>"><?= $c ?>중대</option>
            <?php endfor; ?>
          </select>

          <select name="grade" class="select">
            <option value="all">전체</option>
            <option value="1">1학년</option><option value="2">2학년</option><option value="3">3학년</option><option value="4">4학년</option>
          </select>

          <input type="number" name="pick_count" class="num-input" value="4">
          <button class="btn">실행</button>
        </form>

        <?php if ($personNote): ?><div class="note"><?= $personNote ?></div><?php endif; ?>

        <?php if ($personResults): ?>
            <div class="grid" style="grid-template-columns:repeat(<?= (int)ceil(sqrt(count($personResults))) ?>,1fr);">
            <?php foreach ($personResults as $p): ?>
                <div class="cell"><?= htmlspecialchars($p['name']) ?><br>
                <span class="muted"><?= $p['grade'] ?>학년 · <?= $p['company'] ?></span></div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>
</div>

<script>
function randInt(a,b){return Math.floor(Math.random()*(b-a+1))+a;}

const loserMap = {
  company:{min:1,max:8,suffix:'중대'},
  platoon:{min:1,max:4,suffix:'소대'},
  squad:{min:1,max:4,suffix:'분대'}
};

document.querySelectorAll('[data-loser]').forEach(btn => {
  btn.onclick = () => {
    const type = btn.dataset.loser;
    const cfg = loserMap[type];
    const cnt = parseInt(document.getElementById('loser-count').value) || 1;

    // 가능한 숫자 목록 생성
    let pool = [];
    for (let i = cfg.min; i <= cfg.max; i++) pool.push(i);

    const picks = [];

    // 중복 없이 뽑기
    for (let i = 0; i < cnt && pool.length > 0; i++) {
      const idx = randInt(0, pool.length - 1);
      picks.push(pool[idx]);
      pool.splice(idx, 1); // ✅ 중복 방지: 뽑힌 번호 제거
    }

    const box = document.getElementById('loser-results');
    box.innerHTML = '';

    picks.forEach(n => {
      const div = document.createElement('div');
      div.className = 'result-item';
      div.textContent = `${n}${cfg.suffix} 당첨!`;
      box.appendChild(div);
    });

    // 요청 수보다 적게 뽑힌 경우 안내 (예: 1~4인데 5개 요청하면 4개만 가능)
    if (picks.length < cnt) {
      const warn = document.createElement('div');
      warn.className = 'note';
      warn.textContent = `⚠️ 최대 ${cfg.max - cfg.min + 1}개까지만 뽑을 수 있습니다.`;
      box.appendChild(warn);
    }
  };
});


document.getElementById('order-do').onclick=()=>{
  const type=document.getElementById('order-target').value;
  const cfg=loserMap[type];
  const arr=[];
  for(let i=cfg.min;i<=cfg.max;i++) arr.push(i);
  for(let i=arr.length-1;i>0;i--){const j=randInt(0,i);[arr[i],arr[j]]=[arr[j],arr[i]];}
  const box=document.getElementById('order-results');
  box.innerHTML='';
  arr.forEach((n,i)=>{
    const div=document.createElement('div');
    div.className='result-item';
    div.textContent = `${i+1}순위: ${n}${cfg.suffix}`;
    box.appendChild(div);
  });
};

document.querySelectorAll('.tab-btn').forEach(btn=>{
  btn.onclick=()=>{
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.card').forEach(card=>card.style.display='none');
    document.getElementById(btn.dataset.tab).style.display='block';
  };
});
</script>

<?php include("footer.php"); ?>
</body>
</html>
