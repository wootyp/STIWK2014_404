<?php
// Lecturer: view booking requests, search them, approve or reject Pending ones (SCBS_06, SCBS_08_02)
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';

$lecturerId = $_SESSION['user_id'];
$popup = '';

// ---- Approve or reject (form POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $action    = $_POST['action'] ?? '';
    $newStatus = ['approve' => 'Approved', 'reject' => 'Rejected'][$action] ?? null;

    if ($newStatus === null) {
        $popup = 'Invalid action.';
    } else {
        // Only Pending requests on THIS lecturer's own slots can be changed
        $stmt = $pdo->prepare("UPDATE bookings b
                               JOIN consultation_slots s ON b.slot_id = s.id
                               SET b.status = ?
                               WHERE b.id = ? AND s.lecturer_id = ? AND b.status = 'Pending'");
        $stmt->execute([$newStatus, $bookingId, $lecturerId]);

        if ($stmt->rowCount() === 1) {
            // TODO (when includes/booking_rules.php is ready): if rejected, promote the first waitlisted student
            header('Location: requests.php');   // reload the page so a refresh does not resubmit the form
            exit;
        }
        $popup = 'This request has already been updated.';
    }
}

// ---- Search (GET): student name and/or date ----
$student  = trim($_GET['student'] ?? '');
$date     = $_GET['date'] ?? '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = '';
}
$searched = ($student !== '' || $date !== '');

$sql = "SELECT b.id, b.topic, b.status, s.slot_date, s.start_time, u.name AS student_name
        FROM bookings b
        JOIN consultation_slots s ON b.slot_id = s.id
        JOIN users u ON b.student_id = u.id
        WHERE s.lecturer_id = ?
          AND b.status IN ('Pending','Approved','Rejected','Waitlisted')";
$params = [$lecturerId];

if ($student !== '') {
    $sql .= ' AND u.name LIKE ?';
    $params[] = '%' . $student . '%';
}
if ($date !== '') {
    $sql .= ' AND s.slot_date = ?';
    $params[] = $date;
}
$sql .= ' ORDER BY s.slot_date, s.start_time, b.requested_at';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

if ($popup === '' && $searched && !$requests) {
    $popup = 'No matching records found.';
}

$pageTitle  = 'Consultation Requests';
$activePage = 'requests';
require '../includes/header.php';
?>
<form method="get" class="card search-card search-form">
  <div class="field">
    <label for="student">Student</label>
    <input id="student" name="student" type="text" value="<?= htmlspecialchars($student) ?>">
  </div>
  <div class="field">
    <label for="date">Date</label>
    <input id="date" name="date" type="date" value="<?= htmlspecialchars($date) ?>">
  </div>
  <button class="btn" type="submit">Search</button>
</form>

<div class="card">
  <?php if (!$requests && !$searched): ?>
    <p>No consultation requests yet.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th scope="col">Student</th>
          <th scope="col">Date &amp; Time</th>
          <th scope="col">Topic</th>
          <th scope="col">Status</th>
          <th scope="col">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($requests as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['student_name']) ?></td>
          <td><?= date('d M Y', strtotime($r['slot_date'])) ?>, <?= substr($r['start_time'], 0, 5) ?></td>
          <td><?= htmlspecialchars($r['topic']) ?></td>
          <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
          <td>
            <?php if ($r['status'] === 'Pending'): ?>
            <form method="post" style="display:inline">
              <input type="hidden" name="booking_id" value="<?= $r['id'] ?>">
              <button class="btn btn-sm btn-green" type="submit" name="action" value="approve">Approve</button>
              <button class="btn btn-sm btn-red" type="submit" name="action" value="reject">Reject</button>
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