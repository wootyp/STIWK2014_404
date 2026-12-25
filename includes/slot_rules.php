<?php
// A lecturer's slot must start at least 2 hours from now.
// Returns an error message, or '' if the date and time are allowed.
function slot_time_error(string $date, string $startTime): string {
    $startsAt = strtotime($date . ' ' . $startTime);

    if ($startsAt === false) {
        return 'Please enter a valid date and start time.';
    }
    if ($startsAt <= time()) {
        return 'You cannot create a slot in the past.';
    }
    if ($startsAt - time() < 2 * 60 * 60) {
        return 'A slot must start at least 2 hours from now.';
    }
    return '';
}

function lockLecturerForSlotChange(PDO $pdo, int $lecturerId): void
{
    $stmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE id = ? AND role = 'lecturer'
        FOR UPDATE
    ");
    $stmt->execute([$lecturerId]);

    if (!$stmt->fetchColumn()) {
        throw new RuntimeException('Lecturer account could not be verified.');
    }
}
