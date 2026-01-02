<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user'] ?? null;
$user_position = $_SESSION['user_position'] ?? null;
$is_admin = ($user_position === 'admin');
?>

<header class="header">

    <!-- ✅ 폰트 & 헤더 스타일 불러오기 -->
    <link rel="stylesheet" href="fonts.css">
    <link rel="stylesheet" href="header.css">

    <div class="header-inner">
        
        <!-- ✅ 상단 한 줄: 로고 + 로그인 -->
        <div class="header-top">
            <a href="index.php" class="logo">
                <img src="/Graduation_Project/images/logo4.png" alt="로고">
            </a>

            <div class="login-area">
            <?php if (!empty($user_id)): ?>
                <span class="user-info"><?= htmlspecialchars($user_id) ?>님 환영합니다</span>
                <button class="logout-btn" onclick="location.href='logout.php'">로그아웃</button>
            <?php else: ?>
                <button class="login-btn" onclick="location.href='login.php'">로그인</button>
            <?php endif; ?>
            </div>
        </div>

        <!-- ✅ 두 번째 줄: 중앙 메뉴 -->
        <nav class="nav-menu">
            <div class="dropdown">
                <!-- 🔹 여기: onclick으로 직접 연결 -->
                <a href="#" onclick="toggleDropdown(event, this)">인원 현황</a>
                <div class="dropdown-content fw">
                    <?php if ($is_admin): ?>
                        <a href="numbers.php">당직보고서</a>
                    <?php else: ?>
                        <a href="#" class="restrictedAccessBtn">당직보고서</a>
                    <?php endif; ?>
                    <?php if ($is_admin): ?>
                        <a href="location_status.php">복귀 현황</a>
                    <?php else: ?>
                        <a href="#" class="restrictedAccessBtn">복귀 현황</a>
                    <?php endif; ?>
                    <?php if ($is_admin): ?>
                        <a href="pass_list.php">외박 관리</a>
                    <?php else: ?>
                        <a href="#" class="restrictedAccessBtn">외박 관리</a>
                    <?php endif; ?>
                    <?php if ($is_admin): ?>
                        <a href="leave_list_all.php">외출 관리</a>
                    <?php else: ?>
                        <a href="#" class="restrictedAccessBtn">외출 관리</a>
                    <?php endif; ?>
                    <a href="religion.php">종교 현황</a>
                </div>
            </div>
            
            <div class="dropdown">
                <a href="#" onclick="toggleDropdown(event, this)">내 설정</a>
                <div class="dropdown-content fw">
                    <a href="location.php">복귀 최신화</a>
                    <a href="leave_settings.php">외박 설정</a>
                    <a href="leave2_settings.php">외출 신청</a>
                    <a href="leave_list.php">외출 목록</a>
                </div>
            </div>
            
            <div class="dropdown">
                <a href="#" onclick="toggleDropdown(event, this)">정보 수정</a>
                <div class="dropdown-content fw">
                    <?php if ($is_admin): ?>
                        <a href="user_list.php">연명부</a>
                    <?php else: ?>
                        <a href="#" class="restrictedAccessBtn">연명부</a>
                    <?php endif; ?>
                    <a href="my_list.php">내 정보</a>
                </div>
            </div>
                       
            <div class="dropdown">
                <a href="#" onclick="toggleDropdown(event, this)">일과</a>
                <div class="dropdown-content fw">
                    <a href="#">주간계획표</a>
                    <a href="#">오늘/내일일과</a>
                </div>
            </div>
            
        </nav>
    </div>
</header>

<!-- ✅ 접근 제한 모달 -->
<div id="restrictedModal" class="restricted-modal">
  <div class="restricted-modal-content">
    <p>⚠️ 당직근무자만 접속 가능한 페이지입니다.</p>
    <button id="closeRestrictedModal">확인</button>
  </div>
</div>

<script>
/* ==========================
   🔹 드롭다운 토글 (전역 함수)
   - 각 상단 메뉴의 onclick에서 호출
========================== */
function toggleDropdown(e, el) {
  if (e && e.preventDefault) {
    e.preventDefault();
  } else if (e) {
    e.returnValue = false;
  }

  // 이 상단 메뉴(a)의 부모 .dropdown
  var dropdown = el.parentNode;
  // 이 dropdown 안의 .dropdown-content
  var menu = dropdown.querySelector('.dropdown-content');
  if (!menu) return;

  // 현재 열려 있었는지 여부
  var isOpen = menu.classList.contains('show');

  // 모든 드롭다운 닫기
  var allMenus = document.querySelectorAll('.header .dropdown .dropdown-content');
  for (var i = 0; i < allMenus.length; i++) {
    allMenus[i].classList.remove('show');
  }

  // 원래 닫혀 있던 상태였다면 이번에만 열기
  if (!isOpen) {
    menu.classList.add('show');
  }
}

/* 🔹 드롭다운 바깥 클릭 시 전체 닫기 */
document.addEventListener('click', function(e) {
  var target = e.target || e.srcElement;

  // dropdown 내부 클릭이면 유지
  var node = target;
  var insideDropdown = false;
  while (node) {
    if (node.classList && node.classList.contains('dropdown')) {
      insideDropdown = true;
      break;
    }
    node = node.parentNode;
  }
  if (insideDropdown) return;

  // 바깥이면 닫기
  var openMenus = document.querySelectorAll('.header .dropdown .dropdown-content.show');
  for (var i = 0; i < openMenus.length; i++) {
    openMenus[i].classList.remove('show');
  }
});

/* ==========================
   🔹 접근 제한 모달
========================== */
(function initRestrictedModal() {
  var restrictedBtns = document.querySelectorAll('.restrictedAccessBtn');
  var modal = document.getElementById('restrictedModal');
  var closeBtn = document.getElementById('closeRestrictedModal');

  if (!modal || !closeBtn) return;

  for (var i = 0; i < restrictedBtns.length; i++) {
    restrictedBtns[i].addEventListener('click', function(e) {
      if (e && e.preventDefault) {
        e.preventDefault();
      } else if (e) {
        e.returnValue = false;
      }
      modal.style.display = 'block';
    });
  }

  closeBtn.addEventListener('click', function() {
    modal.style.display = 'none';
  });

  modal.addEventListener('click', function(e) {
    var target = e.target || e.srcElement;
    if (target === modal) {
      modal.style.display = 'none';
    }
  });
})();
</script>
