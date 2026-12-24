<?php
// Lecturer cancels an Approved consultation - Modification 4: only until 2 hours before it starts.
// handles the Cancel button on upcoming.php, then goes back.
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';
require '../includes/booking_history.php';

$hoursBefore = 2;   // deadline rule: cancel at least this many hours before the start time

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: upcoming.php');
    exit;
}

$bookingId = (int)($_POST['booking_id'] ?? 0);

try {
    $pdo->beginTransaction();

    // Must be an Approved consultation on one of THIS lecturer's own slots
    $stmt = $pdo->prepare("
        SELECT b.id, b.status, s.slot_date, s.start_time
        FROM bookings b
        JOIN consultation_slots s ON b.slot_id = s.id
        WHERE b.id = ? AND s.lecturer_id = ? AND b.status = 'Approved'
        FOR UPDATE
    ");
    $stmt->execute([$bookingId, $_SESSION['user_id']]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $pdo->commit();
        $_SESSION['popup'] = 'This consultation cannot be cancelled.';
    } else {
        $startsAt = strtotime($booking['slot_date'] . ' ' . $booking['start_time']);

        if ($startsAt - time() < $hoursBefore * 3600) {
            $pdo->commit();
            $_SESSION['popup'] = "Too late to cancel. A consultation can only be cancelled at least $hoursBefore hours before it starts.";
        } else {
            $stmt = $pdo->prepare("
                UPDATE bookings
                SET status = 'Cancelled'
                WHERE id = ? AND status = 'Approved'
            ");
            $stmt->execute([$bookingId]);
            if ($stmt->rowCount() === 1) {
                record_booking_status_change(
                    $pdo,
                    $bookingId,
                    $booking['status'],
                    'Cancelled',
                    (int) $_SESSION['user_id']
                );
            }
            $pdo->commit();
        }
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

header('Location: upcoming.php');
exit;