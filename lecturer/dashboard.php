<?php
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';

$id = $_SESSION['user_id'];

// Requests waiting for a decision
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b
                       JOIN consultation_slots s ON b.slot_id = s.id
                       WHERE s.lecturer_id = ? AND b.status = 'Pending'");
$stmt->execute([$id]);
$pending = $stmt->fetchColumn();

// Approved consultations that have not happened yet
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b
                       JOIN consultation_slots s ON b.slot_id = s.id
                       WHERE s.lecturer_id = ? AND b.status = 'Approved' AND s.slot_date >= CURDATE()");
$stmt->execute([$id]);
$upcoming = $stmt->fetchColumn();

// Slots still ahead
$stmt = $pdo->prepare('SELECT COUNT(*) FROM consultation_slots WHERE lecturer_id = ? AND slot_date >= CURDATE()');
$stmt->execute([$id]);
$slots = $stmt->fetchColumn();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require '../includes/header.php';
?>
<p>Welcome, <?= htmlspecialchars($_SESSION['name']) ?>. Here is a summary of your consultations.</p>

<div class="stats">
  <div class="card stat"><span class="num"><?= $pending ?></span>Pending requests</div>
  <div class="card stat"><span class="num"><?= $upcoming ?></span>Upcoming consultations</div>
  <div class="card stat"><span class="num"><?= $slots ?></span>Open slots ahead</div>
</div>

<p>
  <a class="btn" href="requests.php">View Requests</a>
  <a class="btn btn-outline" href="slots.php">Create Slots</a>
</p>
<?php require '../includes/footer.php'; ?>