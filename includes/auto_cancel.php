<?php
// Auto-cancels any 'Pending' booking requests when the slot is less than 24 hours away (Mod 4).

function run_auto_cancel(PDO $pdo): void {
    // Any 'Pending' (or 'Waitlisted') request for a slot starting within 24 hours is automatically cancelled.
    $stmt = $pdo->prepare("
        UPDATE bookings b
        JOIN consultation_slots s ON b.slot_id = s.id
        SET b.status = 'Cancelled',
            b.waitlist_position = NULL
        WHERE b.status IN ('Pending', 'Waitlisted')
          AND TIMESTAMP(s.slot_date, s.start_time) <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
    ");
    $stmt->execute();
}