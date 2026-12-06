<?php
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';

// Count this student's bookings by status
$stmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM bookings WHERE student_id = ? GROUP BY status');
$stmt->execute([$_SESSION['user_id']]);
$counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require '../includes/header.php';
?>
<p>Welcome, <?= htmlspecialchars($_SESSION['name']) ?>. Here is a summary of your consultation requests.</p>

<div class="stats">
  <div class="card stat"><span class="num"><?= $counts['Pending'] ?? 0 ?></span>Pending</div>
  <div class="card stat"><span class="num"><?= $counts['Approved'] ?? 0 ?></span>Approved</div>
  <div class="card stat"><span class="num"><?= $counts['Waitlisted'] ?? 0 ?></span>Waitlisted</div>
  <div class="card stat"><span class="num"><?= $counts['Completed'] ?? 0 ?></span>Completed</div>
</div>

<p>
  <a class="btn" href="slots.php">Browse Available Slots</a>
  <a class="btn btn-outline" href="my_consultations.php">My Consultations</a>
</p>
<?php require '../includes/footer.php'; ?>
