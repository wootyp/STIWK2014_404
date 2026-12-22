<?php
// Login page (SCBS_01)
session_start();
require 'includes/db.php';

// Already logged in? Go straight to the right dashboard.
if (isset($_SESSION['user_id'])) {
    header('Location: ' . $_SESSION['role'] . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Please enter your ID or email and your password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ? OR email = ?');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            header('Location: ' . $user['role'] . '/dashboard.php');
            exit;
        }
        $error = 'Invalid ID or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Student Consultation Booking System</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
  <main class="card login-card">
  <h1 class="login-title">Student Consultation Booking System</h1>
  <p class="login-sub">Log in to book or manage your consultations.</p>
  <form method="post" action="index.php" class="stack">
    <div class="field">
      <label for="login">ID or Email</label>
      <input id="login" name="login" type="text" autocomplete="username"
             value="<?= htmlspecialchars($_POST['login'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password">
    </div>
    <label class="show-pw">
      <input type="checkbox" id="showPassword"
             onchange="document.getElementById('password').type = this.checked ? 'text' : 'password'">
      Show password
    </label>
    <button class="btn" type="submit">Login</button>
  </form>
</main>

  <?php if ($error): ?>
  <div class="overlay" id="errorBox">
    <div class="dialog" role="alertdialog" aria-labelledby="errMsg">
      <div class="icon" aria-hidden="true">!</div>
      <b id="errMsg"><?= htmlspecialchars($error) ?></b>
      <button class="btn" type="button" onclick="document.getElementById('errorBox').remove()">OK</button>
    </div>
  </div>
  <?php endif; ?>
</body>
</html>
