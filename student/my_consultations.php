<?php
// Student: view own consultation requests with status, location or meeting link (SCBS_05_01, SCBS_05_02)
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';

// A student only ever sees their OWN bookings (SCBS_11_03)
$stmt = $pdo->prepare("SELECT b.id, b.topic, b.status, s.slot_date, s.start_time,
                              s.consult_type, s.location, s.meeting_link, u.name AS lecturer_name
                       FROM bookings b
                       JOIN consultation_slots s ON b.slot_id = s.id
                       JOIN users u ON s.lecturer_id = u.id
                       WHERE b.student_id = ?
                       ORDER BY s.slot_date, s.start_time");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

$popup = '';
if (!empty($_SESSION['popup'])) {          // message left by cancel.php
    $popup = $_SESSION['popup'];
    unset($_SESSION['popup']);
}

$pageTitle  = 'My Consultation Requests';
$activePage = 'my_consultations';
require '../includes/header.php';
?>
<div class="card">
  <?php if (!$bookings): ?>
    <p>You have not requested any consultation yet. Go to Available Slots to book one.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th scope="col">Lecturer</th>
          <th scope="col">Date &amp; Time</th>
          <th scope="col">Topic</th>
          <th scope="col">Status</th>
          <th scope="col">Location / Link</th>
          <th scope="col">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bookings as $b): ?>
        <tr>
          <td><?= htmlspecialchars($b['lecturer_name']) ?></td>
          <td><?= date('d M Y', strtotime($b['slot_date'])) ?>, <?= substr($b['start_time'], 0, 5) ?></td>
          <td><?= htmlspecialchars($b['topic']) ?></td>
          <td><span class="badge badge-<?= strtolower($b['status']) ?>"><?= $b['status'] ?></span></td>
          <td>
            <?php
            // Location or meeting link is only shown once the request is Approved
            if ($b['status'] !== 'Approved') {
                echo '&ndash;';
            } elseif ($b['consult_type'] === 'Online') {
                if (preg_match('~^https?://~i', (string)$b['meeting_link'])) {
                    echo '<a href="' . htmlspecialchars($b['meeting_link']) . '" target="_blank" rel="noopener">Join meeting</a>';
                } else {
                    echo 'Online (link not provided yet)';
                }
            } else {
                echo htmlspecialchars($b['location'] ?: '-');
            }
            ?>
          </td>
          <td>
            <?php if (in_array($b['status'], ['Pending', 'Approved'], true)): ?>
            <form method="post" action="cancel.php" style="display:inline"
                  onsubmit="return confirm('Cancel this consultation?');">
              <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
              <button class="btn btn-sm btn-red" type="submit">Cancel</button>
            </form>
            <?php else: ?>
              &ndash;
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php require '../includes/footer.php'; ?>