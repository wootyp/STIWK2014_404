<?php
// Lecturer cancels an Approved consultation - Modification 4: only until 2 hours before it starts.
// handles the Cancel button on upcoming.php, then goes back.
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';

$hoursBefore = 2;   // deadline rule: cancel at least this many hours before the start time

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: upcoming.php');
    exit;
}

$bookingId = (int)($_POST['booking_id'] ?? 0);

// Must be an Approved consultation on one of THIS lecturer's own slots
$stmt = $pdo->prepare("SELECT b.id, s.slot_date, s.start_time
                       FROM bookings b
                       JOIN consultation_slots s ON b.slot_id = s.id
                       WHERE b.id = ? AND s.lecturer_id = ? AND b.status = 'Approved'");
$stmt->execute([$bookingId, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['popup'] = 'This consultation cannot be cancelled.';
} else {
    $startsAt = strtotime($booking['slot_date'] . ' ' . $booking['start_time']);

    if ($startsAt - time() < $hoursBefore * 3600) {
        $_SESSION['popup'] = "Too late to cancel. A consultation can only be cancelled at least $hoursBefore hours before it starts.";
    } else {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
        $stmt->execute([$bookingId]);
        // TODO (when includes/booking_rules.php is ready): promote the first waitlisted student for this slot
    }
}

header('Location: upcoming.php');
exit;