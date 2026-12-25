<?php
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';
require '../includes/slot_rules.php';

$lecturerId = $_SESSION['user_id'];
$slotId = $_GET['id'] ?? null;
$popup = '';

if (!$slotId) {
    header('Location: slots.php');
    exit;
}

// Fetch existing slot ensuring it belongs to the logged-in lecturer
$stmt = $pdo->prepare("SELECT * FROM consultation_slots WHERE id = ? AND lecturer_id = ?");
$stmt->execute([$slotId, $lecturerId]);
$slot = $stmt->fetch();

if (!$slot) {
    header('Location: slots.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slotDate    = $_POST['slot_date'] ?? '';
    $startTime   = $_POST['start_time'] ?? '';
    $endTime     = $_POST['end_time'] ?? '';
    $consultType = $_POST['consult_type'] ?? 'Face-to-face';
    $location    = trim($_POST['location'] ?? '');
    $meetingLink = trim($_POST['meeting_link'] ?? '');

    if ($startTime >= $endTime) {
        $popup = 'End time must be after start time.';
    } elseif ($timeError = slot_time_error($slotDate, $startTime)) {
        $popup = $timeError;
    } elseif ($consultType === 'Face-to-face' && empty($location)) {
        $popup = 'Please enter a physical location.';
    } elseif ($consultType === 'Online' && empty($meetingLink)) {
        $popup = 'Please enter a meeting link.';
    } else {
        $pdo->beginTransaction();
        try {
            lockLecturerForSlotChange($pdo, (int) $lecturerId);

            $lockStmt = $pdo->prepare("
                SELECT id
                FROM consultation_slots
                WHERE id = ? AND lecturer_id = ?
                FOR UPDATE
            ");
            $lockStmt->execute([$slotId, $lecturerId]);
            if (!$lockStmt->fetchColumn()) {
                $pdo->rollBack();
                $popup = 'This slot no longer exists.';
            } else {
                $checkStmt = $pdo->prepare("
                    SELECT COUNT(*) FROM consultation_slots
                    WHERE lecturer_id = ?
                      AND slot_date = ?
                      AND id != ?
                      AND start_time < ?
                      AND end_time > ?
                ");
                $checkStmt->execute([$lecturerId, $slotDate, $slotId, $endTime, $startTime]);

                if ($checkStmt->fetchColumn() > 0) {
                    $pdo->rollBack();
                    $popup = 'Overlapping slot exists.';
                } else {
                    $locVal  = ($consultType === 'Face-to-face') ? $location : null;
                    $linkVal = ($consultType === 'Online') ? $meetingLink : null;

                    $updateStmt = $pdo->prepare("
                        UPDATE consultation_slots
                        SET slot_date = ?, start_time = ?, end_time = ?, consult_type = ?, location = ?, meeting_link = ?
                        WHERE id = ? AND lecturer_id = ?
                    ");
                    $updateStmt->execute([$slotDate, $startTime, $endTime, $consultType, $locVal, $linkVal, $slotId, $lecturerId]);
                    $pdo->commit();

                    header('Location: slots.php?updated=1');
                    exit;
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

$pageTitle = 'Edit Consultation Slot';
$activePage = 'slots';
require '../includes/header.php';
?>

<div class="card">
    <form method="post" action="slot_form.php?id=<?= $slot['id'] ?>" class="stack">
        <div class="field">
            <label for="slot_date">Date</label>
            <input type="date" id="slot_date" name="slot_date" value="<?= htmlspecialchars($slot['slot_date']) ?>" required>
        </div>
        <div class="field">
            <label for="start_time">Start time</label>
            <input type="time" id="start_time" name="start_time" value="<?= htmlspecialchars($slot['start_time']) ?>" required>
        </div>
        <div class="field">
            <label for="end_time">End time</label>
            <input type="time" id="end_time" name="end_time" value="<?= htmlspecialchars($slot['end_time']) ?>" required>
        </div>
        <div class="field">
            <label for="consult_type">Type</label>
            <select id="consult_type" name="consult_type" onchange="toggleTypeFields()">
                <option value="Face-to-face" <?= $slot['consult_type'] === 'Face-to-face' ? 'selected' : '' ?>>Face-to-face</option>
                <option value="Online" <?= $slot['consult_type'] === 'Online' ? 'selected' : '' ?>>Online</option>
            </select>
        </div>
        <div class="field">
            <label for="location">Location (if Face-to-face)</label>
            <input type="text" id="location" name="location" placeholder="e.g. SOC, Room 2.15" value="<?= htmlspecialchars($slot['location'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="meeting_link">Meeting link (if Online)</label>
            <input type="url" id="meeting_link" name="meeting_link" placeholder="e.g. https://meet.google.com/abc-defg-hij" value="<?= htmlspecialchars($slot['meeting_link'] ?? '') ?>">
        </div>
        <div>
            <button class="btn" type="submit">Save Changes</button>
            <a class="btn btn-outline" href="slots.php">Cancel</a>
        </div>
    </form>
</div>

<script>
// Automatically enable/disable Location vs Meeting Link based on selected Type
function toggleTypeFields() {
    const type = document.getElementById('consult_type').value;
    const locInput = document.getElementById('location');
    const linkInput = document.getElementById('meeting_link');

    if (type === 'Face-to-face') {
        locInput.disabled = false;
        linkInput.disabled = true;
        linkInput.value = '';
    } else {
        locInput.disabled = true;
        locInput.value = '';
        linkInput.disabled = false;
    }
}
// Run on page load so the initial loaded slot state is applied immediately
toggleTypeFields();
</script>

<?php require '../includes/footer.php'; ?>
