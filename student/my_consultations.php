<?php
// Student: view upcoming and cancelled consultation requests
// (SCBS_05_01, SCBS_05_02)

require '../includes/auth.php';
require_login('student');
require '../includes/db.php';
require '../includes/auto_cancel.php';
require '../includes/booking_history.php';

date_default_timezone_set('Asia/Kuala_Lumpur');

$studentId = (int) $_SESSION['user_id'];
$popup = '';

// Get message left by cancel.php
if (!empty($_SESSION['popup'])) {
    $popup = $_SESSION['popup'];
    unset($_SESSION['popup']);
}

// Automatically cancel unresolved requests 2 hours before consultation
run_auto_cancel($pdo);

// Get this student's consultation requests
$stmt = $pdo->prepare("
    SELECT b.id, b.topic, b.status, s.slot_date, s.start_time, s.consult_type,
           s.location, s.meeting_link, u.name AS lecturer_name
    FROM bookings b
    JOIN consultation_slots s ON b.slot_id = s.id
    JOIN users u ON s.lecturer_id = u.id
    WHERE b.student_id = ?
    ORDER BY s.slot_date DESC, s.start_time DESC
");
$stmt->execute([$studentId]);
$bookings = $stmt->fetchAll();

// Separate upcoming and cancelled consultations
$upcoming = [];
$cancelled = [];

foreach ($bookings as $booking) {
    if (in_array($booking['status'], ['Pending', 'Approved', 'Waitlisted'], true)) {
        $upcoming[] = $booking;
    } elseif (in_array($booking['status'], ['Cancelled', 'Rejected'], true)) {
        $cancelled[] = $booking;
    }
}
$upcoming = array_reverse($upcoming);   // nearest date first

$historyIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';

$pageTitle = 'My Consultation Requests';
$activePage = 'my_consultations';

require '../includes/header.php';
?>

<div class="schedule-page">

    <!-- Totals -->
    <div class="schedule-stats">
        <div class="card schedule-stat">
            <div class="schedule-stat-icon">UP</div>
            <div>
                <p>Upcoming Consultations</p>
                <h2><?= count($upcoming) ?></h2>
            </div>
        </div>
        <div class="card schedule-stat">
            <div class="schedule-stat-icon schedule-stat-yellow">CR</div>
            <div>
                <p>Cancelled &amp; Rejected</p>
                <h2><?= count($cancelled) ?></h2>
            </div>
        </div>
    </div>

    <div class="schedule-note">
        <strong>Cancellation Policy</strong>
        <p>You can cancel a pending or approved consultation at least 24 hours before its start time.</p>
        <p>Pending or waitlisted requests still unresolved 2 hours before the consultation are cancelled automatically.</p>
    </div>

    <!-- Upcoming -->
    <div class="card schedule-section">
        <div class="schedule-section-header">
            <div>
                <h2>Upcoming Consultations</h2>
                <p>Your pending, approved and waitlisted requests.</p>
            </div>
            <span class="schedule-count"><?= count($upcoming) ?> consultations</span>
        </div>

        <?php if (!$upcoming): ?>
            <div class="schedule-empty">
                <h3>No upcoming consultations</h3>
                <p>Your new booking requests will appear here.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th scope="col">Lecturer</th>
                            <th scope="col">Date &amp; Time</th>
                            <th scope="col">Time Left to Cancel</th>
                            <th scope="col">Topic</th>
                            <th scope="col">Status</th>
                            <th scope="col">Location / Link</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcoming as $b): ?>
                            <?php
                            $start = strtotime($b['slot_date'] . ' ' . $b['start_time']);
                            $deadline = $start - 24 * 60 * 60;
                            $secondsLeft = $deadline - time();
                            $cancelableStatus = in_array($b['status'], ['Pending', 'Approved'], true);
                            $canCancel = $cancelableStatus && $secondsLeft >= 0;
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($b['lecturer_name']) ?></strong></td>
                                <td>
                                    <span class="schedule-date"><?= date('d M Y', $start) ?></span>
                                    <span class="schedule-time"><?= date('H:i', $start) ?></span>
                                </td>
                                <td>
                                    <?php if (!$cancelableStatus): ?>
                                        <span class="schedule-no-action">&ndash;</span>
                                    <?php else: ?>
                                        <div class="schedule-countdown">
                                            <?php if ($canCancel): ?>
                                                <?php
                                                $mins = (int) ceil($secondsLeft / 60);
                                                $d = intdiv($mins, 1440);
                                                $h = intdiv($mins % 1440, 60);
                                                $m = $mins % 60;
                                                ?>
                                                <span class="countdown-value">
                                                    <?= ($d ? $d . 'd ' : '') . ($h ? $h . 'h ' : '') . $m . 'm' ?>
                                                </span>
                                                <span class="schedule-deadline">Until <?= date('d M, H:i', $deadline) ?></span>
                                                <span class="schedule-policy available">Can cancel</span>
                                            <?php else: ?>
                                                <span class="schedule-policy closed">Deadline passed</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($b['topic']) ?></td>
                                <td>
                                    <span class="badge badge-<?= strtolower($b['status']) ?>">
                                        <?= htmlspecialchars($b['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($b['status'] !== 'Approved'): ?>
                                        <span class="schedule-no-action">&ndash;</span>
                                    <?php elseif ($b['consult_type'] === 'Online'): ?>
                                        <strong>Online</strong>
                                        <?php if (preg_match('~^https?://~i', (string) $b['meeting_link'])): ?>
                                            <br><a class="schedule-meeting-link" target="_blank" rel="noopener"
                                                   href="<?= htmlspecialchars($b['meeting_link']) ?>">Join meeting</a>
                                        <?php else: ?>
                                            <span class="schedule-subtext">Link not provided yet</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?= htmlspecialchars($b['location'] ?: '-') ?>
                                    <?php endif; ?>
                                </td>
                                <td class="booking-action-cell">
                                    <div class="booking-action-group">
                                        <?php if ($canCancel): ?>
                                            <button type="button" class="btn btn-sm btn-red cancel-btn"
                                                    data-booking-id="<?= (int) $b['id'] ?>">Cancel</button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-outline booking-history-trigger"
                                                title="History" aria-label="View booking history"
                                                data-history-url="booking_history.php?booking_id=<?= (int) $b['id'] ?>&amp;format=json"><?= $historyIcon ?></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cancelled and rejected -->
    <div class="card schedule-section">
        <div class="schedule-section-header">
            <div>
                <h2>Cancelled &amp; Rejected</h2>
                <p>Your past cancelled and rejected requests.</p>
            </div>
            <span class="schedule-count schedule-count-yellow"><?= count($cancelled) ?> consultations</span>
        </div>

        <?php if (!$cancelled): ?>
            <div class="schedule-empty">
                <h3>Nothing here</h3>
                <p>You have no cancelled or rejected requests.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th scope="col">Lecturer</th>
                            <th scope="col">Date &amp; Time</th>
                            <th scope="col">Topic</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cancelled as $b): ?>
                            <?php $start = strtotime($b['slot_date'] . ' ' . $b['start_time']); ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($b['lecturer_name']) ?></strong></td>
                                <td>
                                    <span class="schedule-date"><?= date('d M Y', $start) ?></span>
                                    <span class="schedule-time"><?= date('H:i', $start) ?></span>
                                </td>
                                <td><?= htmlspecialchars($b['topic']) ?></td>
                                <td>
                                    <span class="badge badge-<?= strtolower($b['status']) ?>">
                                        <?= htmlspecialchars($b['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline booking-history-trigger"
                                            title="History" aria-label="View booking history"
                                            data-history-url="booking_history.php?booking_id=<?= (int) $b['id'] ?>&amp;format=json"><?= $historyIcon ?></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cancellation confirmation -->
<div id="cancelPopup" class="popup-overlay" style="display:none;">
    <div class="popup-card">
        <h3>Cancel Consultation?</h3>
        <p>Are you sure you want to cancel this consultation request?</p>
        <form method="post" action="cancel.php">
            <input type="hidden" name="booking_id" id="cancelBookingId">
            <div class="popup-actions">
                <button type="button" class="btn btn-outline" id="closeCancelBtn">Go Back</button>
                <button type="submit" class="btn btn-red">Yes, Cancel</button>
            </div>
        </form>
    </div>
</div>

<?php if ($popup !== ''): ?>
    <div id="messagePopup" class="popup-overlay">
        <div class="popup-card">
            <p><?= htmlspecialchars((string) $popup) ?></p>
            <div class="popup-actions">
                <button type="button" class="btn btn-outline" id="closeMessageBtn">Close</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require '../includes/booking_history_modal.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const cancelPopup = document.getElementById('cancelPopup');
    const cancelBookingId = document.getElementById('cancelBookingId');

    document.querySelectorAll('.cancel-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            cancelBookingId.value = this.dataset.bookingId;
            cancelPopup.style.display = 'flex';
        });
    });

    document.getElementById('closeCancelBtn').addEventListener('click', function () {
        cancelPopup.style.display = 'none';
    });
    cancelPopup.addEventListener('click', function (event) {
        if (event.target === cancelPopup) cancelPopup.style.display = 'none';
    });

    const messagePopup = document.getElementById('messagePopup');
    if (messagePopup) {
        messagePopup.addEventListener('click', function (event) {
            if (event.target === messagePopup || event.target.id === 'closeMessageBtn') {
                messagePopup.style.display = 'none';
            }
        });
    }
});
</script>

<script src="../js/booking_history.js"></script>

<?php require '../includes/footer.php'; ?>
