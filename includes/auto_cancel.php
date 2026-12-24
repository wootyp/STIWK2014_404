<?php
// Auto-cancels any 'Pending' booking requests when the slot is less than 24 hours away (Mod 4).

function run_auto_cancel(PDO $pdo): void {
    require_once __DIR__ . '/booking_history.php';

    $cutoff = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))
        ->modify('+24 hours')
        ->format('Y-m-d H:i:s');

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            SELECT b.id, b.status
            FROM bookings b
            JOIN consultation_slots s ON b.slot_id = s.id
            WHERE b.status IN ('Pending', 'Waitlisted')
              AND TIMESTAMP(s.slot_date, s.start_time) <= ?
            FOR UPDATE
        ");
        $stmt->execute([$cutoff]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $update = $pdo->prepare("
            UPDATE bookings
            SET status = 'Cancelled', waitlist_position = NULL
            WHERE id = ? AND status = ?
        ");

        foreach ($bookings as $booking) {
            $update->execute([$booking['id'], $booking['status']]);
            if ($update->rowCount() === 1) {
                record_booking_status_change(
                    $pdo,
                    (int) $booking['id'],
                    $booking['status'],
                    'Cancelled',
                    null,
                    'Automatically cancelled because the consultation is within 24 hours.'
                );
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}