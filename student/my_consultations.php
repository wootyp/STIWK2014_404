
<?php
// Student: view own consultation requests with status, location or meeting link (SCBS_05_01, SCBS_05_02)
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';

// A student only ever sees their OWN bookings (SCBS_11_03)
$stmt = $pdo->prepare("SELECT b.id, b.topic, b.status, s.slot_date, s.start_time,
                              s.consult_type, s.location, s.meeting_link, u.name AS lecturer_name
                       FROM bookings b
                       JOIN consultation_slots s ON b.slot_id = s.id
                       JOIN users u ON s.lecturer_id = u.id
                       WHERE b.student_id = ?
                       ORDER BY s.slot_date DESC, s.start_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

// Retrieve cancellation success/error message
$popup = '';
if (!empty($_SESSION['popup'])) {          // message left by cancel.php
    $popup = $_SESSION['popup'];
    unset($_SESSION['popup']);
}

$pageTitle  = 'My Consultation Requests';
$activePage = 'my_consultations';
require '../includes/header.php';
?>

<div class="card">
    <h2>Cancellation Policy</h2>
    <ul>
        <li>You can cancel a pending or approved consultation at least 24 hours before the scheduled start time.</li>
        <li>Pending or waitlisted requests that are still unresolved 2 hours before the consultation will be automatically cancelled.</li>
    </ul>
    <?php if (!$bookings): ?>
        <p>You have no active consultation requests. Go to Available Slots to book one.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">Lecturer</th>
                    <th scope="col">Date &amp; Time</th>
                    <th scope="col">Time left to cancel</th>
                    <th scope="col">Topic</th>
                    <th scope="col">Status</th>
                    <th scope="col">Location / Link</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                <?php
                $hasCancelableStatus = in_array($b['status'], ['Pending', 'Approved'], true);
                $secondsUntilCancelDeadline = strtotime($b['slot_date'] . ' ' . $b['start_time']) - time() - (24 * 60 * 60);
                $canCancel = $hasCancelableStatus && $secondsUntilCancelDeadline >= 0;
                ?>
                <tr>
                    <td><?= htmlspecialchars($b['lecturer_name']) ?></td>
                    <td>
                        <?= date('d M Y', strtotime($b['slot_date'])) ?>,
                        <?= substr($b['start_time'], 0, 5) ?>
                    </td>
                    <td>
                        <?php
                        if ($hasCancelableStatus) {
                            if ($secondsUntilCancelDeadline >= 0) {
                                $remainingMinutes = (int)ceil($secondsUntilCancelDeadline / 60);
                                $days = intdiv($remainingMinutes, 1440);
                                $hours = intdiv($remainingMinutes % 1440, 60);
                                $minutes = $remainingMinutes % 60;
                                echo ($days > 0 ? $days . 'd ' : '')
                                    . ($hours > 0 ? $hours . 'h ' : '')
                                    . $minutes . 'm';
                            } else {
                                echo 'Deadline passed';
                            }
                        } else {
                            echo '&ndash;';
                        }
                        ?>
                    </td>
                    <td><?= htmlspecialchars($b['topic']) ?></td>
                    <td>
                        <span class="badge badge-<?= strtolower($b['status']) ?>">
                            <?= htmlspecialchars($b['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        // Location or meeting link is only shown once approved
                        if ($b['status'] !== 'Approved') {
                            echo '&ndash;';
                        } elseif ($b['consult_type'] === 'Online') {
                            if (preg_match('~^https?://~i', (string)$b['meeting_link'])) {
                                echo '<a href="' .
                                    htmlspecialchars($b['meeting_link']) .
                                    '" target="_blank" rel="noopener">Join meeting</a>';
                            } else {
                                echo 'Online (link not provided yet)';
                            }
                        } else {
                            echo htmlspecialchars($b['location'] ?: '-');
                        }
                        ?>
                    </td>
                    <td class="booking-action-cell">
                        <div class="booking-action-group">
                            <?php if ($canCancel): ?>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-red cancel-btn"
                                    data-booking-id="<?= (int)$b['id'] ?>">
                                    Cancel
                                </button>
                            <?php endif; ?>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline booking-history-trigger"
                                title="View Status History"
                                aria-label="View Status History"
                                data-history-url="booking_history.php?booking_id=<?= (int) $b['id'] ?>&amp;format=json">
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
    <?php endif; ?>
</div>

<!-- Cancellation Confirmation Popup -->
<div id="cancelPopup" class="popup-overlay" style="display:none;">
    <div class="popup-card">
        <h3>Cancel Consultation?</h3>
        <p>
            Are you sure you want to cancel this consultation request?
            This action cannot be undone.
        </p>
        <form method="post" action="cancel.php">
            <input type="hidden" name="booking_id" id="cancelBookingId">
            <div class="popup-actions">
                <button type="button" class="btn" id="closeCancelBtn">
                    Go Back
                </button>
                <button type="submit" class="btn btn-red">
                    Yes, Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<?php require '../includes/booking_history_modal.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const cancelPopup = document.getElementById('cancelPopup');
    const bookingInput = document.getElementById('cancelBookingId');
    const closeBtn = document.getElementById('closeCancelBtn');

    // Open confirmation popup
    document.querySelectorAll('.cancel-btn').forEach(function(button) {
        button.addEventListener('click', function() {

            const bookingId = this.dataset.bookingId;

            bookingInput.value = bookingId;
            cancelPopup.style.display = 'flex';

        });
    });

    // Close popup using Go Back
    closeBtn.addEventListener('click', function() {
        cancelPopup.style.display = 'none';
    });

    // Close popup when clicking outside the card
    cancelPopup.addEventListener('click', function(event) {
        if (event.target === cancelPopup) {
            cancelPopup.style.display = 'none';
        }
    });
});
</script>
<script src="../js/booking_history.js"></script>

<?php require '../includes/footer.php'; ?>
