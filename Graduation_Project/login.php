<?php
session_start();
$error = isset($_GET['error']) ? $_GET['error'] : "";
?>

<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>로그인_당직64</title>
  <link rel="stylesheet" href="login.css" />
</head>
<body>

  <main>
    <div class="form-signin">
      
      <!-- 로고 -->
      <div style="text-align:center; margin-bottom: 20px;">
        <img src="images/logo4.png" alt="로고" style="width:60px; height:auto;">
      </div>

      <!-- 제목 -->
      <h2 style="text-align:center; color:#086424; margin-bottom:25px; font-family:'Freesentation6SemiBold';">
        로그인
      </h2>

      <form action="login_process.php" method="POST" autocomplete="off">

        <label for="id">교번</label>
        <input type="text" id="id" name="id" placeholder="교번 입력" required />

        <label for="password">비밀번호</label>
        <input type="password" id="password" name="password" placeholder="비밀번호 입력" required />

        <button type="submit">로그인</button>

        <?php if (!empty($error)): ?>
          <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

      </form>

      <p style="text-align:center; margin-top:30px; font-size:0.85rem; color:#777;">
        © Graduation_Project_2025
      </p>

    </div>
  </main>

</body>
</html>
