<?php

function record_booking_status_change(
    PDO $pdo,
    int $bookingId,
    ?string $oldStatus,
    string $newStatus,
    ?int $changedBy,
    ?string $remarks = null
): void {
    if ($oldStatus === $newStatus) {
        throw new InvalidArgumentException('A booking history entry requires a status change.');
    }

    $changedAt = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));
    $stmt = $pdo->prepare("
        INSERT INTO booking_status_history
            (booking_id, old_status, new_status, changed_by, remarks, changed_at)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $bookingId,
        $oldStatus,
        $newStatus,
        $changedBy,
        $remarks,
        $changedAt->format('Y-m-d H:i:s.u')
    ]);
}

function get_booking_status_history(
    PDO $pdo,
    int $bookingId,
    int $userId,
    string $role
): ?array {
    if ($role === 'student') {
        $ownerCondition = 'b.student_id = ?';
    } elseif ($role === 'lecturer') {
        $ownerCondition = 's.lecturer_id = ?';
    } else {
        throw new InvalidArgumentException('Unsupported booking history role.');
    }

    $stmt = $pdo->prepare("
        SELECT b.id, b.topic, b.status, s.slot_date, s.start_time
        FROM bookings b
        JOIN consultation_slots s ON s.id = b.slot_id
        WHERE b.id = ? AND $ownerCondition
    ");
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT h.old_status, h.new_status, h.changed_by, h.remarks, h.changed_at,
               CASE
                   WHEN h.changed_by IS NULL THEN 'System'
                   WHEN u.id IS NULL THEN 'Former user'
                   ELSE u.name
               END AS changed_by_name
        FROM booking_status_history h
        LEFT JOIN users u ON u.id = h.changed_by
        WHERE h.booking_id = ?
        ORDER BY h.changed_at ASC, h.id ASC
    ");
    $stmt->execute([$bookingId]);

    return [
        'booking' => $booking,
        'history' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ];
}
