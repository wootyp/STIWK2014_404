
<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/booking_history.php';

date_default_timezone_set('Asia/Kuala_Lumpur');

$activePage = 'upcoming';
$pageTitle = 'Consultation Schedule';

$lecturerId = $_SESSION['user_id'];

$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));

$message = '';
$messageType = 'success';

/* Handle Mark as Completed */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_completed'])) {

    $bookingId = (int) $_POST['booking_id'];

    $pdo->beginTransaction();
    try {
        $checkStmt = $pdo->prepare("
            SELECT b.id, b.status, s.slot_date, s.end_time
            FROM bookings b
            JOIN consultation_slots s ON b.slot_id = s.id
            WHERE b.id = :booking_id
              AND s.lecturer_id = :lecturer_id
              AND b.status = 'Approved'
            FOR UPDATE
        ");
        $checkStmt->execute([
            ':booking_id' => $bookingId,
            ':lecturer_id' => $lecturerId
        ]);
        $booking = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($booking) {
            $endDateTime = new DateTimeImmutable(
                $booking['slot_date'] . ' ' . $booking['end_time'],
                new DateTimeZone('Asia/Kuala_Lumpur')
            );

            if ($now >= $endDateTime) {
                $updateStmt = $pdo->prepare("
                    UPDATE bookings
                    SET status = 'Completed'
                    WHERE id = :booking_id AND status = 'Approved'
                ");
                $updateStmt->execute([':booking_id' => $bookingId]);

                if ($updateStmt->rowCount() === 1) {
                    record_booking_status_change(
                        $pdo,
                        $bookingId,
                        $booking['status'],
                        'Completed',
                        (int) $lecturerId
                    );
                }
                $pdo->commit();
                $_SESSION['schedule_message'] = 'Consultation marked as completed successfully.';
                $_SESSION['schedule_message_type'] = 'success';
            } else {
                $pdo->commit();
                $_SESSION['schedule_message'] = 'This consultation has not ended yet.';
                $_SESSION['schedule_message_type'] = 'error';
            }
        } else {
            $pdo->commit();
            $_SESSION['schedule_message'] = 'Unable to update this consultation.';
            $_SESSION['schedule_message_type'] = 'error';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    header('Location: upcoming.php');
    exit;
}

/* Display notification after redirect */
if (isset($_SESSION['schedule_message'])) {
    $message = $_SESSION['schedule_message'];
    $messageType = $_SESSION['schedule_message_type'];

    unset($_SESSION['schedule_message']);
    unset($_SESSION['schedule_message_type']);
}

/* Get all approved consultations belonging to this lecturer */
$sql = "
    SELECT
        b.id AS booking_id,
        b.topic,
        b.status,
        u.name AS student_name,
        s.slot_date,
        s.start_time,
        s.end_time,
        s.consult_type,
        s.location,
        s.meeting_link
    FROM bookings b
    JOIN consultation_slots s ON b.slot_id = s.id
    JOIN users u ON b.student_id = u.id
    WHERE s.lecturer_id = :lecturer_id
    AND b.status = 'Approved'
    ORDER BY s.slot_date ASC, s.start_time ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':lecturer_id' => $lecturerId]);

$consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$upcoming = [];
$awaitingCompletion = [];

/* Separate upcoming and ended consultations */
foreach ($consultations as $consultation) {

    $endDateTime = new DateTimeImmutable(
        $consultation['slot_date'] . ' ' . $consultation['end_time'],
        new DateTimeZone('Asia/Kuala_Lumpur')
    );

    if ($endDateTime > $now) {
        $upcoming[] = $consultation;
    } else {
        $awaitingCompletion[] = $consultation;
    }
}

/* Reusable output formatting */
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatConsultationDate($date) {
    return date('d M Y', strtotime($date));
}

function formatConsultationTime($time) {
    return date('h:i A', strtotime($time));
}

include '../includes/header.php';
?>

<div class="schedule-page">

    <!-- Page Introduction -->
    <div class="schedule-intro">
        <div>
            <p class="schedule-description">
                Manage your approved consultations and update their completion status.
            </p>
        </div>
    </div>

    <!-- Notification -->
    <?php if (!empty($message)): ?>
        <div class="alert <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <!-- Summary Cards -->
    <div class="schedule-stats">

        <div class="card schedule-stat">
            <div class="schedule-stat-icon">
                <span>01</span>
            </div>
            <div>
                <p>Upcoming Consultations</p>
                <h2><?= count($upcoming) ?></h2>
            </div>
        </div>

        <div class="card schedule-stat">
            <div class="schedule-stat-icon schedule-stat-yellow">
                <span>02</span>
            </div>
            <div>
                <p>Awaiting Completion</p>
                <h2><?= count($awaitingCompletion) ?></h2>
            </div>
        </div>

    </div>

    <!-- Cancellation Policy -->
    <div class="schedule-note">
        <strong>Cancellation Policy</strong>
        <p>
            You can only cancel an approved consultation at least
            2 hours before its scheduled start time.
        </p>
    </div>

    <!-- Upcoming Consultations -->
    <section class="card schedule-section">

        <div class="schedule-section-header">
            <div>
                <h2>Upcoming Consultations</h2>
                <p>Approved consultations that have not ended yet.</p>
            </div>

            <span class="schedule-count">
                <?= count($upcoming) ?> consultations
            </span>
        </div>

        <?php if (count($upcoming) > 0): ?>

            <div class="table-wrap">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Date &amp; Time</th>
                            <th>Topic</th>
                            <th>Consultation Type</th>
                            <th>Time Left to Cancel</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($upcoming as $item): ?>

                            <?php
                            $startDateTime = new DateTimeImmutable(
                                $item['slot_date'] . ' ' . $item['start_time'],
                                new DateTimeZone('Asia/Kuala_Lumpur')
                            );

                            $cancellationDeadline = $startDateTime->modify('-2 hours');
                            $canCancel = $now <= $cancellationDeadline;
                            ?>

                            <tr>
                                <td>
                                    <strong><?= e($item['student_name']) ?></strong>
                                </td>

                                <td>
                                    <div class="schedule-date">
                                        <?= e(formatConsultationDate($item['slot_date'])) ?>
                                    </div>
                                    <span class="schedule-time">
                                        <?= e(formatConsultationTime($item['start_time'])) ?>
                                        -
                                        <?= e(formatConsultationTime($item['end_time'])) ?>
                                    </span>
                                </td>

                                <td><?= e($item['topic']) ?></td>

                                <td>
                                    <strong><?= e($item['consult_type']) ?></strong>

                                    <?php if ($item['consult_type'] === 'Face-to-face' && !empty($item['location'])): ?>
                                        <span class="schedule-subtext">
                                            <?= e($item['location']) ?>
                                        </span>
                                    <?php elseif ($item['consult_type'] === 'Online' && !empty($item['meeting_link'])): ?>
                                        <a class="schedule-meeting-link"
                                           href="<?= e($item['meeting_link']) ?>"
                                           target="_blank"
                                           rel="noopener noreferrer">
                                            Meeting Link
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <!-- Live Cancellation Countdown -->
                                <td>
                                    <div
                                        class="schedule-countdown"
                                        data-cancel-deadline="<?= e($cancellationDeadline->format(DateTimeInterface::ATOM)) ?>"
                                    >
                                        <strong class="countdown-value">
                                            Calculating...
                                        </strong>

                                        <span class="schedule-deadline">
                                            Deadline:
                                            <?= e($cancellationDeadline->format('d M Y, h:i A')) ?>
                                        </span>

                                        <span class="schedule-policy <?= $canCancel ? 'available' : 'closed' ?>">
                                            <?= $canCancel ? 'Available' : 'Deadline Passed' ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Action -->
                                <td class="booking-action-cell">
                                    <div class="booking-action-group">
                                        
                                        <?php if ($canCancel): ?>
                                            <form class="booking-action-form" method="POST"
                                                  action="cancel.php"
                                                  onsubmit="return confirm('Are you sure you want to cancel this consultation?');">

                                                <input type="hidden"
                                                       name="booking_id"
                                                       value="<?= (int) $item['booking_id'] ?>">

                                                <button type="submit"
                                                        class="btn btn-sm btn-red"
                                                        data-cancel-button>
                                                    Cancel
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline booking-history-trigger"
                                            title="View Status History"
                                            aria-label="View Status History"
                                            data-history-url="booking_history.php?booking_id=<?= (int) $item['booking_id'] ?>&amp;format=json">
                                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                                <path d="M3 3v5h5"/>
                                                <path d="M12 7v5l4 2"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="schedule-empty">
                <div class="schedule-empty-icon">01</div>
                <h3>No Upcoming Consultations</h3>
                <p>You currently have no approved upcoming consultations.</p>
            </div>

        <?php endif; ?>

    </section>

    <!-- Awaiting Completion -->
    <section class="card schedule-section">

        <div class="schedule-section-header">
            <div>
                <h2>Awaiting Completion</h2>
                <p>Consultations that have ended and are waiting for your confirmation.</p>
            </div>

            <span class="schedule-count schedule-count-yellow">
                <?= count($awaitingCompletion) ?> consultations
            </span>
        </div>

        <?php if (count($awaitingCompletion) > 0): ?>

            <div class="table-wrap">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Date &amp; Time</th>
                            <th>Topic</th>
                            <th>Consultation Type</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($awaitingCompletion as $item): ?>

                            <tr>
                                <td>
                                    <strong><?= e($item['student_name']) ?></strong>
                                </td>

                                <td>
                                    <div class="schedule-date">
                                        <?= e(formatConsultationDate($item['slot_date'])) ?>
                                    </div>
                                    <span class="schedule-time">
                                        <?= e(formatConsultationTime($item['start_time'])) ?>
                                        -
                                        <?= e(formatConsultationTime($item['end_time'])) ?>
                                    </span>
                                </td>

                                <td><?= e($item['topic']) ?></td>

                                <td>
                                    <strong><?= e($item['consult_type']) ?></strong>

                                    <?php if ($item['consult_type'] === 'Face-to-face' && !empty($item['location'])): ?>
                                        <span class="schedule-subtext">
                                            <?= e($item['location']) ?>
                                        </span>
                                    <?php elseif ($item['consult_type'] === 'Online' && !empty($item['meeting_link'])): ?>
                                        <a class="schedule-meeting-link"
                                           href="<?= e($item['meeting_link']) ?>"
                                           target="_blank"
                                           rel="noopener noreferrer">
                                            Meeting Link
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="badge badge-approved">
                                        Approved
                                    </span>
                                </td>

                                <td class="booking-action-cell">
                                    <div class="booking-action-group">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline booking-history-trigger"
                                            title="View Status History"
                                            aria-label="View Status History"
                                            data-history-url="booking_history.php?booking_id=<?= (int) $item['booking_id'] ?>&amp;format=json">
                                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                                <path d="M3 3v5h5"/>
                                                <path d="M12 7v5l4 2"/>
                                            </svg>
                                        </button>
                                        <form class="booking-action-form" method="POST"
                                              action="upcoming.php"
                                              onsubmit="return confirm('Mark this consultation as completed?');">

                                            <input type="hidden"
                                                   name="booking_id"
                                                   value="<?= (int) $item['booking_id'] ?>">

                                            <button type="submit"
                                                    name="mark_completed"
                                                    value="1"
                                                    class="btn btn-sm btn-green">
                                                Completed
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="schedule-empty">
                <div class="schedule-empty-icon">02</div>
                <h3>All Caught Up!</h3>
                <p>There are no consultations waiting for completion.</p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require '../includes/booking_history_modal.php'; ?>
<script src="../js/booking_history.js"></script>

<!-- Live Countdown Script -->
<script>
function updateCancellationCountdowns() {

    document.querySelectorAll('.schedule-countdown').forEach(function(element) {

        const deadline = new Date(element.dataset.cancelDeadline);
        const countdown = element.querySelector('.countdown-value');
        const status = element.querySelector('.schedule-policy');

        const remaining = deadline.getTime() - Date.now();

        if (remaining <= 0) {

            countdown.textContent = 'Deadline passed';

            status.textContent = 'Deadline Passed';
            status.classList.remove('available');
            status.classList.add('closed');

            const row = element.closest('tr');
            const cancelButton = row?.querySelector('[data-cancel-button]');

            if (cancelButton) {
                cancelButton.hidden = true;
            }

            return;
        }

        const days = Math.floor(remaining / 86400000);
        const hours = Math.floor((remaining % 86400000) / 3600000);
        const minutes = Math.floor((remaining % 3600000) / 60000);
        const seconds = Math.floor((remaining % 60000) / 1000);

        let timeText = '';

        if (days > 0) {
            timeText += days + 'd ';
        }

        timeText += hours + 'h ' + minutes + 'm ' + seconds + 's left';

        countdown.textContent = timeText;
    });
}

updateCancellationCountdowns();
setInterval(updateCancellationCountdowns, 1000);
</script>

<?php include '../includes/footer.php'; ?>
