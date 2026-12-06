<?php
require '../includes/auth.php';
require_login('lecturer');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lecturer Dashboard - SCBS</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
  <main class="card" style="max-width:600px;margin:48px auto">
    <h1>Hello, <?= htmlspecialchars($_SESSION['name']) ?></h1>
    <p>You are logged in as a lecturer. Build your pages from here.</p>
    <a class="btn btn-outline" href="../logout.php">Logout</a>
  </main>
</body>
</html>
