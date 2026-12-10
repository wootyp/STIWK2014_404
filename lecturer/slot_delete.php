<?php
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';

$lecturerId = $_SESSION['user_id'];
$slotId = $_GET['id'] ?? null;

if ($slotId) {
    // Delete only if the slot belongs to the logged-in lecturer
    $stmt = $pdo->prepare("DELETE FROM consultation_slots WHERE id = ? AND lecturer_id = ?");
    $stmt->execute([$slotId, $lecturerId]);
}

header('Location: slots.php?deleted=1');
exit;