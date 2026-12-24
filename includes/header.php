<?php
// Shared page layout (sidebar). Used by every page inside student/ and lecturer/.
// Before including this file, a page must:
//   1. call require_login('student') or require_login('lecturer')
//   2. require db.php
//   3. set $pageTitle (heading shown at the top)
//   4. set $activePage (e.g. 'dashboard', 'slots', 'requests')

// Get logged-in user's role and name
$role = $_SESSION['role'];

$stmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$_SESSION['name'] = $stmt->fetchColumn();

// Sidebar icons (24x24, drawn with the stroke colour set in style.css)
$icons = [
    'home'          => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>',
    'calendar'      => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'calendar-plus' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M12 13v5M9.5 15.5h5"/>',
    'list'          => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
    'inbox'         => '<path d="M3 13l3-8h12l3 8v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M3 13h5l1 3h6l1-3h5"/>',
    'clock'         => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
];

// Navigation links for each user role
if ($role === 'student') {
    $nav = [
        'dashboard'        => ['Dashboard', 'dashboard.php', 'home'],
        'slots'            => ['Available Slots', 'slots.php', 'calendar'],
        'my_consultations' => ['My Consultations', 'my_consultations.php', 'list'],
    ];
} else {
    $nav = [
        'dashboard' => ['Dashboard', 'dashboard.php', 'home'],
        'slots'     => ['Create Slots', 'slots.php', 'calendar-plus'],
        'requests'  => ['Requests', 'requests.php', 'inbox'],
        'upcoming'  => ['Upcoming', 'upcoming.php', 'clock'],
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

    <div class="role"><?= ucfirst($role) ?></div>

    <nav>
      <?php foreach ($nav as $key => [$label, $link, $icon]): ?>
        <a href="<?= $link ?>" class="<?= $activePage === $key ? 'active' : '' ?>"
           <?= $activePage === $key ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <?= $icons[$icon] ?>
          </svg>
          <span><?= htmlspecialchars($label) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <a class="logout" href="../logout.php">Logout</a>
  </aside>

  <main class="main">
    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
