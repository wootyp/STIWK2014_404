
<?php

require '../includes/auth.php';
require_login('student');

require '../includes/db.php';
require '../includes/booking_rules.php';
require '../includes/booking_history.php';

$student_id = (int) $_SESSION['user_id'];

$message = '';
$messageType = 'error';

try {

    // 1. Validate submitted information.

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid booking request.");
    }

    $slot_id = (int) ($_POST['slot_id'] ?? 0);
    $topic = trim($_POST['topic'] ?? '');

    if ($slot_id <= 0 || $topic === '') {
        throw new Exception(
            "Please select a slot and enter a consultation topic."
        );
    }


    // 2. Start database transaction.

    $pdo->beginTransaction();


    // 3. Lock student record.

    lockBookingStudent($pdo, $student_id);


    // 4. Lock selected consultation slot.

    $slot = lockBookingSlot($pdo, $slot_id);


    // 5. Check booking rules.

    $booking = checkBookingRules(
        $pdo,
        $student_id,
        $slot_id,
        $slot
    );

    $status = $booking['status'];
    $waitlistPosition = $booking['waitlist_position'];


    // 6. Insert booking into database.

    $stmt = $pdo->prepare("
        INSERT INTO bookings
        (
            student_id,
            slot_id,
            topic,
            requested_at,
            status,
            waitlist_position
        )
        VALUES (?, ?, ?, NOW(), ?, ?)
    ");

    $stmt->execute([
        $student_id,
        $slot_id,
        $topic,
        $status,
        $waitlistPosition
    ]);

    $bookingId = (int) $pdo->lastInsertId();
    record_booking_status_change(
        $pdo,
        $bookingId,
        null,
        $status,
        $student_id,
        $status === 'Waitlisted' ? 'Joined the waitlist.' : null
    );

    // 7. Commit transaction.

    $pdo->commit();


    // 8. Prepare success notification.

    if ($status === 'Pending') {

        $message =
            "Your consultation request has been submitted successfully! " .
            "Your booking status is Pending.";

    } else {

        $message =
            "This slot is occupied. You have successfully joined " .
            "the waiting list. Your position is " .
            $waitlistPosition . ".";

    }

    $messageType = 'success';


} catch (Throwable $e) {

    // Roll back unsuccessful booking.

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $message = $e->getMessage();
    $messageType = 'error';

}


// 9. Store notification for slots.php.

$_SESSION['flash_message'] = $message;
$_SESSION['flash_message_type'] = $messageType;


// 10. Return student to available slots page.

header('Location: slots.php');
exit;

