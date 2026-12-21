<?php
// Shared page layout (sidebar). Used by every page inside student/ and lecturer/.
// Before including this file, a page must:
//   1. call require_login('student') or require_login('lecturer')
//   2. require db.php
//   3. set $pageTitle  (heading shown at the top, e.g. 'Available Slots')
//   4. set $activePage (which sidebar link is highlighted, e.g. 'slots')
$role = $_SESSION['role'];
$stmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$_SESSION['name'] = $stmt->fetchColumn();

if ($role === 'student') {
    $nav = [
        'slots'            => ['Available Slots',  'slots.php'],
        'my_consultations' => ['My Consultations', 'my_consultations.php'],
    ];
} else {
    $nav = [
        'slots'    => ['Create Slots', 'slots.php'],
        'requests' => ['Requests',     'requests.php'],
        'upcoming' => ['Upcoming',     'upcoming.php'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?> - SCBS</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <a class="brand" href="dashboard.php">Student Consultation Booking System</a>
    <div class="role"><?= htmlspecialchars($_SESSION['name']) ?></div>
    <nav>
      <?php foreach ($nav as $key => [$label, $link]): ?>
        <a href="<?= $link ?>" class="<?= $activePage === $key ? 'active' : '' ?>"
           <?= $activePage === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="logout" href="../logout.php">Logout</a>
  </aside>
  <main class="main">
    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>