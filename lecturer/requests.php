<?php
// Lecturer: view and manage booking requests (SCBS_06, SCBS_08_02)
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';
require '../includes/auto_cancel.php';
require '../includes/booking_history.php';

run_auto_cancel($pdo);

$lecturerId = $_SESSION['user_id'];
$popup = '';

// ---- Approve, reject, or cancel a request (form POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT) ?: 0;
    $action    = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $newStatus = [
        'approve' => 'Approved',
        'reject' => 'Rejected',
        'cancel' => 'Cancelled'
    ][$action] ?? null;
    $eligibleStatuses = $action === 'cancel'
        ? ['Pending', 'Waitlisted']
        : ['Pending'];

    if ($newStatus === null) {
        $popup = 'Invalid action.';
    } else {
        $pdo->beginTransaction();
        try {
            $statusPlaceholders = implode(',', array_fill(0, count($eligibleStatuses), '?'));
            $stmt = $pdo->prepare("
                SELECT b.id, b.status, b.slot_id, s.slot_date, s.start_time
                FROM bookings b
                JOIN consultation_slots s ON b.slot_id = s.id
                WHERE b.id = ? AND s.lecturer_id = ?
                  AND b.status IN ($statusPlaceholders)
                FOR UPDATE
            ");
            $stmt->execute(array_merge([$bookingId, $lecturerId], $eligibleStatuses));
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($booking) {
                $stmt = $pdo->prepare("
                    UPDATE bookings
                    SET status = ?, waitlist_position = NULL
                    WHERE id = ? AND status = ?
                ");
                $stmt->execute([$newStatus, $bookingId, $booking['status']]);

                if ($stmt->rowCount() === 1) {
                    $remarks = $action === 'cancel'
                        ? 'Lecturer cancelled the request.'
                        : null;
                    record_booking_status_change(
                        $pdo,
                        $bookingId,
                        $booking['status'],
                        $newStatus,
                        (int) $lecturerId,
                        $remarks
                    );

                    $waitlistChanged = $booking['status'] === 'Waitlisted';
                    if (in_array($action, ['cancel', 'reject'], true) && $booking['status'] === 'Pending') {
                        $startsAt = new DateTimeImmutable(
                            $booking['slot_date'] . ' ' . $booking['start_time'],
                            new DateTimeZone('Asia/Kuala_Lumpur')
                        );
                        $promotionDeadline = (new DateTimeImmutable(
                            'now',
                            new DateTimeZone('Asia/Kuala_Lumpur')
                        ))->modify('+2 hours');

                        if ($startsAt > $promotionDeadline) {
                            $stmt = $pdo->prepare("
                                SELECT id, status
                                FROM bookings
                                WHERE slot_id = ? AND status = 'Waitlisted'
                                ORDER BY waitlist_position ASC, requested_at ASC, id ASC
                                LIMIT 1
                                FOR UPDATE
                            ");
                            $stmt->execute([$booking['slot_id']]);
                            $nextBooking = $stmt->fetch(PDO::FETCH_ASSOC);

                            if ($nextBooking) {
                                $stmt = $pdo->prepare("
                                    UPDATE bookings
                                    SET status = 'Pending', waitlist_position = NULL
                                    WHERE id = ? AND status = 'Waitlisted'
                                ");
                                $stmt->execute([$nextBooking['id']]);
                                if ($stmt->rowCount() !== 1) {
                                    throw new RuntimeException('Waitlisted request could not be promoted.');
                                }
                                record_booking_status_change(
                                    $pdo,
                                    (int) $nextBooking['id'],
                                    $nextBooking['status'],
                                    'Pending',
                                    (int) $lecturerId,
                                    'Promoted from the waitlist after the previous pending request was closed.'
                                );
                                $waitlistChanged = true;
                            }
                        }
                    }

                    if ($waitlistChanged) {
                        $stmt = $pdo->prepare("
                            SELECT id
                            FROM bookings
                            WHERE slot_id = ?
                              AND status = 'Waitlisted'
                            ORDER BY waitlist_position ASC, requested_at ASC, id ASC
                            FOR UPDATE
                        ");
                        $stmt->execute([$booking['slot_id']]);
                        $remainingWaitlist = $stmt->fetchAll(PDO::FETCH_COLUMN);

                        $updatePosition = $pdo->prepare("
                            UPDATE bookings
                            SET waitlist_position = ?
                            WHERE id = ? AND status = 'Waitlisted'
                        ");
                        foreach ($remainingWaitlist as $index => $waitlistedId) {
                            $updatePosition->execute([$index + 1, $waitlistedId]);
                        }
                    }

                    $pdo->commit();
                    // reload so a refresh does not resubmit the form
                    header('Location: requests.php');
                    exit;
                }
            }

            $pdo->commit();
            $popup = 'This request has already been updated.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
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
    <table class="requests-table">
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
          <td class="request-action-cell">
            <?php if (in_array($r['status'], ['Pending', 'Waitlisted'], true)): ?>
            <form method="post" class="request-actions">
              <input type="hidden" name="booking_id" value="<?= $r['id'] ?>">
              <?php if ($r['status'] === 'Pending'): ?>
              <div class="request-decision-actions">
                <button class="btn btn-sm btn-green" type="submit" name="action" value="approve">Approve</button>
                <button class="btn btn-sm btn-red" type="submit" name="action" value="reject">Reject</button>
              </div>
              <?php endif; ?>
              <button class="btn btn-sm request-cancel-btn" type="submit" name="action" value="cancel" onclick="return confirm('Cancel this request?');">Cancel request</button>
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
