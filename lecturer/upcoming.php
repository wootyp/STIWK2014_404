<?php
// Lecturer: Approved consultations, mark finished ones as Completed (SCBS_06_04)
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';

$lecturerId = $_SESSION['user_id'];
$popup = '';
if (!empty($_SESSION['popup'])) {          // message left by cancel.php
    $popup = $_SESSION['popup'];
    unset($_SESSION['popup']);
}

// ---- Mark Completed (form POST): Approved -> Completed only ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);

    $stmt = $pdo->prepare("UPDATE bookings b
                           JOIN consultation_slots s ON b.slot_id = s.id
                           SET b.status = 'Completed'
                           WHERE b.id = ? AND s.lecturer_id = ? AND b.status = 'Approved'");
    $stmt->execute([$bookingId, $lecturerId]);

    if ($stmt->rowCount() === 1) {
        header('Location: upcoming.php');
        exit;
    }
    $popup = 'This consultation cannot be marked as completed.';
}

$stmt = $pdo->prepare("SELECT b.id, b.topic, s.slot_date, s.start_time, s.consult_type, s.location,
                              s.meeting_link, u.name AS student_name
                       FROM bookings b
                       JOIN consultation_slots s ON b.slot_id = s.id
                       JOIN users u ON b.student_id = u.id
                       WHERE s.lecturer_id = ? AND b.status = 'Approved'
                       ORDER BY s.slot_date, s.start_time");
$stmt->execute([$lecturerId]);
$consultations = $stmt->fetchAll();

$pageTitle  = 'Upcoming Consultations';
$activePage = 'upcoming';
require '../includes/header.php';
?>
<div class="card">
  <h2>Cancellation Policy</h2>
  <ul>
    <li>You can cancel an approved consultation at least 2 hours before its scheduled start time.</li>
    <li>Cancellation is not allowed within 2 hours of the consultation.</li>
  </ul>
  <?php if (!$consultations): ?>
    <p>No approved consultations yet.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th scope="col">Student</th>
          <th scope="col">Date &amp; Time</th>
          <th scope="col">Time left to cancel</th>
          <th scope="col">Topic</th>
          <th scope="col">Location</th>
          <th scope="col">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($consultations as $c): ?>
        <tr>
          <td><?= htmlspecialchars($c['student_name']) ?></td>
          <td><?= date('d M Y', strtotime($c['slot_date'])) ?>, <?= substr($c['start_time'], 0, 5) ?></td>
          <td>
            <?php
            $remainingSeconds = strtotime($c['slot_date'] . ' ' . $c['start_time']) - time() - (2 * 60 * 60);
            if ($remainingSeconds >= 0) {
                $remainingMinutes = (int)ceil($remainingSeconds / 60);
                $days = intdiv($remainingMinutes, 1440);
                $hours = intdiv($remainingMinutes % 1440, 60);
                $minutes = $remainingMinutes % 60;
                echo ($days > 0 ? $days . 'd ' : '')
                    . ($hours > 0 ? $hours . 'h ' : '')
                    . $minutes . 'm';
            } else {
                echo 'Deadline passed';
            }
            ?>
          </td>
          <td><?= htmlspecialchars($c['topic']) ?></td>
          <td>
            <?php
            if ($c['consult_type'] === 'Online') {
                if (preg_match('~^https?://~i', (string)$c['meeting_link'])) {
                    echo '<a href="' . htmlspecialchars($c['meeting_link']) . '" target="_blank" rel="noopener">Online</a>';
                } else {
                    echo 'Online';
                }
            } else {
                echo htmlspecialchars($c['location'] ?: '-');
            }
            ?>
          </td>
          <td>
            <form method="post" style="display:inline">
              <input type="hidden" name="booking_id" value="<?= $c['id'] ?>">
              <button class="btn btn-sm btn-outline" type="submit">Mark Completed</button>
            </form>
            <form method="post" action="cancel.php" style="display:inline"
                  onsubmit="return confirm('Cancel this consultation?');">
              <input type="hidden" name="booking_id" value="<?= $c['id'] ?>">
              <button class="btn btn-sm btn-red" type="submit">Cancel</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php require '../includes/footer.php'; ?>