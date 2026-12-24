
<?php

/**
 * Lock and verify the student account.
 */
function lockBookingStudent(PDO $pdo, int $studentId): void
{
    $stmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND role = 'student'
        FOR UPDATE
    ");

    $stmt->execute([$studentId]);

    if (!$stmt->fetch()) {
        throw new Exception("Student account could not be verified.");
    }
}


/**
 * Lock and retrieve the selected consultation slot.
 */
function lockBookingSlot(PDO $pdo, int $slotId): array
{
    $stmt = $pdo->prepare("
        SELECT *
        FROM consultation_slots
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$slotId]);

    $slot = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$slot) {
        throw new Exception("Consultation slot not found.");
    }

    return $slot;
}


/**
 * Validate booking rules and determine booking status.
 *
 * Returns:
 * - Pending: First student booking
 * - Waitlisted: Slot already occupied
 *
 * Maximum waiting-list capacity: 2 students.
 */
function checkBookingRules(
    PDO $pdo,
    int $studentId,
    int $slotId,
    array $slot
): array {

    
    // 1. Check whether the consultation slot is within
    // the 24-hour booking and waitlist restriction.

    $slotDateTime = strtotime(
        $slot['slot_date'] . ' ' . $slot['start_time']
    );

    $deadline = $slotDateTime - (24 * 60 * 60);

    if (time() >= $deadline) {
        throw new Exception(
            "This consultation slot is no longer available. " .
            "Booking and waitlist registration must be completed " .
            "at least 24 hours before the consultation."
        );
    }

    // 2. Prevent duplicate booking requests.

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM bookings
        WHERE student_id = ?
        AND slot_id = ?
        AND status IN ('Pending', 'Approved', 'Waitlisted')
    ");

    $stmt->execute([$studentId, $slotId]);

    if ($stmt->fetchColumn() > 0) {
        throw new Exception(
            "You have already submitted a request for this consultation slot."
        );
    }


    // 3. Prevent overlapping consultation bookings.

    $stmt = $pdo->prepare("
        SELECT
            existing_slot.slot_date,
            existing_slot.start_time,
            existing_slot.end_time

        FROM bookings b

        JOIN consultation_slots existing_slot
            ON b.slot_id = existing_slot.id

        WHERE b.student_id = ?

        AND b.status IN ('Pending', 'Approved', 'Waitlisted')

        AND existing_slot.slot_date = ?

        AND existing_slot.start_time < ?
        AND existing_slot.end_time > ?

        LIMIT 1
    ");

    $stmt->execute([
        $studentId,
        $slot['slot_date'],
        $slot['end_time'],
        $slot['start_time']
    ]);

    $overlappingSlot = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($overlappingSlot) {

        $existingStart = date(
            'h:i A',
            strtotime($overlappingSlot['start_time'])
        );

        $existingEnd = date(
            'h:i A',
            strtotime($overlappingSlot['end_time'])
        );

        throw new Exception(
            "Booking unsuccessful! You already have a consultation on " .
            date('d/m/Y', strtotime($overlappingSlot['slot_date'])) .
            " from $existingStart to $existingEnd. " .
            "Please select another time slot."
        );
    }


    // 4. Count active bookings for this slot.

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM bookings
        WHERE slot_id = ?
        AND status IN ('Pending', 'Approved')
    ");

    $stmt->execute([$slotId]);

    $activeBookings = (int) $stmt->fetchColumn();


    // 5. Count waiting-list students.

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM bookings
        WHERE slot_id = ?
        AND status = 'Waitlisted'
    ");

    $stmt->execute([$slotId]);

    $waitingCount = (int) $stmt->fetchColumn();


    // 6. Determine booking status.

    if ($activeBookings === 0) {

        return [
            'status' => 'Pending',
            'waitlist_position' => null
        ];

    }


    // Maximum waiting-list capacity = 2.

    if ($waitingCount >= 2) {

        throw new Exception(
            "This consultation slot is no longer available. " .
            "The waiting list is full."
        );

    }


    return [
        'status' => 'Waitlisted',
        'waitlist_position' => $waitingCount + 1
    ];

}
