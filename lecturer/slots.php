<?php
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';
require '../includes/auto_cancel.php';
require '../includes/slot_rules.php';

run_auto_cancel($pdo);

$lecturerId = (int) $_SESSION['user_id'];
$popup = '';
if (isset($_GET['delete_blocked'])) {
    $popup = 'A slot with booking history cannot be deleted.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_slot'])) {
    $slotDate    = $_POST['slot_date'] ?? '';
    $startTime   = $_POST['start_time'] ?? '';
    $endTime     = $_POST['end_time'] ?? '';
    $consultType = $_POST['consult_type'] ?? 'Face-to-face';
    $location    = trim($_POST['location'] ?? '');
    $meetingLink = trim($_POST['meeting_link'] ?? '');

    // Basic validation
    if (empty($slotDate) || empty($startTime) || empty($endTime)) {
        $popup = 'Please fill in the date, start time, and end time.';
    } elseif ($startTime >= $endTime) {
        $popup = 'End time must be after start time.';
    } elseif ($timeError = slot_time_error($slotDate, $startTime)) {
        $popup = $timeError;
    } elseif ($consultType === 'Face-to-face' && empty($location)) {
        $popup = 'Please enter a physical location for Face-to-face consultations.';
    } elseif ($consultType === 'Online' && empty($meetingLink)) {
        $popup = 'Please enter a valid meeting link for Online consultations.';
    } else {
        $pdo->beginTransaction();
        try {
            lockLecturerForSlotChange($pdo, $lecturerId);

            $checkStmt = $pdo->prepare("
                SELECT COUNT(*) FROM consultation_slots
                WHERE lecturer_id = ?
                  AND slot_date = ?
                  AND start_time < ?
                  AND end_time > ?
            ");
            $checkStmt->execute([$lecturerId, $slotDate, $endTime, $startTime]);

            if ($checkStmt->fetchColumn() > 0) {
                $pdo->rollBack();
                $popup = 'Overlapping slot exists.';
            } else {
                $locVal  = ($consultType === 'Face-to-face') ? $location : null;
                $linkVal = ($consultType === 'Online') ? $meetingLink : null;

                $insertStmt = $pdo->prepare("
                    INSERT INTO consultation_slots (lecturer_id, slot_date, start_time, end_time, consult_type, location, meeting_link)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $insertStmt->execute([$lecturerId, $slotDate, $startTime, $endTime, $consultType, $locVal, $linkVal]);
                $pdo->commit();

                header('Location: slots.php?created=1');
                exit;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

// Fetch all slots created by this lecturer
$stmt = $pdo->prepare("
    SELECT cs.*,
           EXISTS (SELECT 1 FROM bookings b WHERE b.slot_id = cs.id) AS has_bookings
    FROM consultation_slots cs
    WHERE cs.lecturer_id = ?
    ORDER BY slot_date ASC, start_time ASC
");
$stmt->execute([$lecturerId]);
$slots = $stmt->fetchAll();

$pageTitle = 'Create & Manage Consultation Slots';
$activePage = 'slots';
require '../includes/header.php';
?>

<!-- New Slot Form Card -->
<div class="card slots-card" style="margin-bottom: 20px;">
    <h2 style="margin: 0 0 14px; font-size: 16px;">New slot</h2>
    <form method="post" action="slots.php">
        <div class="slot-form-top">
            <div class="field">
                <label for="slot_date">Date</label>
                <input type="date" id="slot_date" name="slot_date" required>
            </div>
            <div class="field">
                <label for="start_time">Start time</label>
                <input type="time" id="start_time" name="start_time" required>
            </div>
            <div class="field">
                <label for="end_time">End time</label>
                <input type="time" id="end_time" name="end_time" required>
            </div>
            <div class="field">
                <label for="consult_type">Type</label>
                <select id="consult_type" name="consult_type" onchange="toggleTypeFields()">
                    <option value="Face-to-face">Face-to-face</option>
                    <option value="Online">Online</option>
                </select>
            </div>
        </div>

        <div class="slot-form-bottom">
            <div class="field">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" placeholder="e.g. SOC, Room 2.15">
            </div>
            <div class="field">
                <label for="meeting_link">Meeting link</label>
                <input type="url" id="meeting_link" name="meeting_link" placeholder="e.g. https://meet.google.com/abc-defg-hij">
            </div>
            <div class="field">
                <button class="btn" type="submit" name="create_slot">Create Slot</button>
            </div>
        </div>
    </form>
</div>

<!-- My Slots Table Card -->
<div class="card slots-card">
    <h2 style="margin: 0 0 14px; font-size: 16px;">My slots</h2>
    <?php if (empty($slots)): ?>
        <p style="font-size: 13px; color: #4A5568;">You have not created any consultation slots yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Type</th>
                        <th>Location / Link</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($slots as $slot): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($slot['slot_date'])) ?></td>
                            <td><?= date('H:i', strtotime($slot['start_time'])) ?> – <?= date('H:i', strtotime($slot['end_time'])) ?></td>
                            <td><?= htmlspecialchars($slot['consult_type']) ?></td>
                            <td>
                                <?php if ($slot['consult_type'] === 'Face-to-face'): ?>
                                    <?= htmlspecialchars($slot['location']) ?>
                                <?php else: ?>
                                    <a href="<?= htmlspecialchars($slot['meeting_link']) ?>" target="_blank">
                                        <?= htmlspecialchars($slot['meeting_link']) ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="btn btn-sm btn-outline" href="slot_form.php?id=<?= $slot['id'] ?>">Edit</a>
                                <?php if (!$slot['has_bookings']): ?>
                                    <a class="btn btn-sm btn-red" href="slot_delete.php?id=<?= $slot['id'] ?>"
                                       onclick="return confirm('Are you sure you want to delete this slot?');">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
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
// Run on page load
toggleTypeFields();
</script>

<?php require '../includes/footer.php'; ?>
