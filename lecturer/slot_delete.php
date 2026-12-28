<?php
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';

$lecturerId = (int) $_SESSION['user_id'];
$slotId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($slotId) {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            SELECT id
            FROM consultation_slots
            WHERE id = ? AND lecturer_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$slotId, $lecturerId]);

        if ($stmt->fetchColumn()) {
            $stmt = $pdo->prepare("SELECT id FROM bookings WHERE slot_id = ? LIMIT 1");
            $stmt->execute([$slotId]);

            if ($stmt->fetchColumn()) {
                $pdo->rollBack();
                header('Location: slots.php?delete_blocked=1');
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM consultation_slots WHERE id = ? AND lecturer_id = ?");
            $stmt->execute([$slotId, $lecturerId]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

header('Location: slots.php?deleted=1');
exit;
