
<?php
// Process student consultation cancellation
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';
require '../includes/booking_history.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_consultations.php');
    exit;
}

$studentId = $_SESSION['user_id'];
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$bookingId) {
    $_SESSION['popup'] = 'Invalid booking request.';
    header('Location: my_consultations.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Lock the student's record to keep booking operations consistent
    $stmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE id = ? AND role = 'student'
        FOR UPDATE
    ");
    $stmt->execute([$studentId]);

    if (!$stmt->fetch()) {
        throw new Exception('Student account not found.');
    }

    // Find and lock the booking belonging to this student
    $stmt = $pdo->prepare("
        SELECT id, slot_id, status
        FROM bookings
        WHERE id = ? AND student_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$bookingId, $studentId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        throw new Exception('Booking not found.');
    }

    if (!in_array($booking['status'], ['Pending', 'Approved'], true)) {
        throw new Exception('This booking cannot be cancelled.');
    }

    // Lock the consultation slot
    $stmt = $pdo->prepare("
        SELECT id, slot_date, start_time
        FROM consultation_slots
        WHERE id = ?
        FOR UPDATE
    ");
    $stmt->execute([$booking['slot_id']]);
    $slot = $stmt->fetch();

    if (!$slot) {
        throw new Exception('Consultation slot not found.');
    }

    // Students must cancel at least 24 hours before the consultation starts.
    $slotDateTime = strtotime($slot['slot_date'] . ' ' . $slot['start_time']);

    if ($slotDateTime - time() < 24 * 60 * 60) {
        throw new Exception('Too late to cancel. Students must cancel at least 24 hours before the consultation starts.');
    }

    $oldStatus = $booking['status'];

    // Mark the booking as cancelled instead of deleting its record
    $stmt = $pdo->prepare("
        UPDATE bookings
        SET status = 'Cancelled',
            waitlist_position = NULL
        WHERE id = ? AND student_id = ?
    ");
    $stmt->execute([$bookingId, $studentId]);
    if ($stmt->rowCount() !== 1) {
        throw new Exception('Booking status has already changed.');
    }

    record_booking_status_change(
        $pdo,
        (int) $bookingId,
        $oldStatus,
        'Cancelled',
        (int) $studentId
    );

    // If a confirmed/pending booking is cancelled,
    // promote the first student on the waitlist
    $stmt = $pdo->prepare("
        SELECT id, status
        FROM bookings
        WHERE slot_id = ?
          AND status = 'Waitlisted'
        ORDER BY waitlist_position ASC, requested_at ASC, id ASC
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->execute([$booking['slot_id']]);
    $nextBooking = $stmt->fetch();

    if ($nextBooking) {
        $stmt = $pdo->prepare("
            UPDATE bookings
            SET status = 'Pending',
                waitlist_position = NULL
            WHERE id = ? AND status = 'Waitlisted'
        ");
        $stmt->execute([$nextBooking['id']]);
        if ($stmt->rowCount() !== 1) {
            throw new Exception('Waitlisted booking could not be promoted.');
        }
        record_booking_status_change(
            $pdo,
            (int) $nextBooking['id'],
            $nextBooking['status'],
            'Pending',
            (int) $studentId,
            'Promoted from the waitlist after another booking was cancelled.'
        );
    }

    // Recalculate the remaining waitlist positions
    $stmt = $pdo->prepare("
        SELECT id
        FROM bookings
        WHERE slot_id = ?
          AND status = 'Waitlisted'
        ORDER BY waitlist_position ASC, requested_at ASC, id ASC
        FOR UPDATE
    ");
    $stmt->execute([$booking['slot_id']]);
    $remainingWaitlist = $stmt->fetchAll();

    $position = 1;

    foreach ($remainingWaitlist as $waitlisted) {
        $stmt = $pdo->prepare("
            UPDATE bookings
            SET waitlist_position = ?
            WHERE id = ?
        ");
        $stmt->execute([$position, $waitlisted['id']]);
        $position++;
    }

    $pdo->commit();

    $_SESSION['popup'] = 'Your consultation has been cancelled successfully.';

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['popup'] = $e->getMessage();
}

header('Location: my_consultations.php');
exit;
