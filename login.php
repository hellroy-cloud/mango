<?php
require_once __DIR__ . '/api/lib.php';
mango_session_start();

$error = '';
if (mango_is_admin()) {
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cfg = mango_config();
    $username = mango_clean(isset($_POST['username']) ? $_POST['username'] : '', 80);
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $expectedUser = $cfg && isset($cfg['admin_username']) ? (string) $cfg['admin_username'] : '';
    $expectedPass = $cfg && isset($cfg['admin_password']) ? (string) $cfg['admin_password'] : '';
    if ($cfg === null) {
        $error = 'Создайте config.php из config.example.php';
    } elseif ($expectedUser === '' || $expectedPass === '' || !hash_equals($expectedUser, $username) || !hash_equals($expectedPass, $password)) {
        $error = 'Неверный логин или пароль';
    } else {
        $_SESSION['mango_admin'] = true;
        header('Location: admin.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow, noarchive" />
    <title>Вход — MANGO</title>
    <link rel="icon" href="favicon.svg" type="image/svg+xml" />
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/admin.css" />
  </head>
  <body class="admin-body">
    <main class="admin-login">
      <div class="admin-login-card">
        <p class="admin-brand">MANGO</p>
        <h1>Панель администратора</h1>
        <p class="admin-lead">Войдите, чтобы смотреть и подтверждать обращения</p>
        <form method="post" action="login.php" class="admin-form">
          <label>Логин
            <input name="username" required autocomplete="username" />
          </label>
          <label>Пароль
            <input name="password" type="password" required autocomplete="current-password" />
          </label>
          <?php if ($error) { ?>
            <p class="admin-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
          <?php } ?>
          <button type="submit" class="admin-btn admin-btn-primary">Войти</button>
        </form>
      </div>
    </main>
  </body>
</html>
