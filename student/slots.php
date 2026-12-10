
<?php
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';

$student_id = $_SESSION['user_id'];

$message = '';
$messageType = '';
$showNoRecords = false;
$showBookingDialog = false;

// ----------------------------------
// PROCESS BOOKING REQUEST
// ----------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $slot_id = (int)($_POST['slot_id'] ?? 0);
    $topic = trim($_POST['topic'] ?? '');

    if ($slot_id <= 0 || $topic === '') {

        $message = "Please enter a consultation topic.";
        $messageType = 'error';
        $showBookingDialog = true;

    } else {

        try {

            $pdo->beginTransaction();

            // Lock the selected slot during booking
            $stmt = $pdo->prepare("
                SELECT *
                FROM consultation_slots
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$slot_id]);
            $slot = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$slot) {
                throw new Exception("Consultation slot not found.");
            }

            // Check whether slot has passed
            $slotDateTime = $slot['slot_date'] . ' ' . $slot['start_time'];

            if (strtotime($slotDateTime) <= time()) {
                throw new Exception("This consultation slot is no longer available.");
            }

            // Check duplicate booking
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM bookings
                WHERE student_id = ?
                AND slot_id = ?
                AND status IN ('Pending', 'Approved', 'Waitlisted')
            ");

            $stmt->execute([$student_id, $slot_id]);

            if ($stmt->fetchColumn() > 0) {
                throw new Exception("You have already submitted a request for this slot.");
            }

            // Count active bookings
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM bookings
                WHERE slot_id = ?
                AND status IN ('Pending', 'Approved')
            ");

            $stmt->execute([$slot_id]);
            $activeBookings = (int)$stmt->fetchColumn();

            // Count waiting-list students
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM bookings
                WHERE slot_id = ?
                AND status = 'Waitlisted'
            ");

            $stmt->execute([$slot_id]);
            $waitingCount = (int)$stmt->fetchColumn();

            // Determine booking status
            if ($activeBookings === 0) {

                $status = 'Pending';
                $queuePosition = null;

            } else {

                if ($waitingCount >= 2) {
                    throw new Exception(
                        "This slot is no longer available. The waiting list is full."
                    );
                }

                $status = 'Waitlisted';
                $queuePosition = $waitingCount + 1;
            }

            // Save booking
            $stmt = $pdo->prepare("
                INSERT INTO bookings
                (student_id, slot_id, topic, request_date, status, queue_position)
                VALUES (?, ?, ?, NOW(), ?, ?)
            ");

            $stmt->execute([
                $student_id,
                $slot_id,
                $topic,
                $status,
                $queuePosition
            ]);

            $pdo->commit();

            if ($status === 'Pending') {

                $message = "Your consultation request has been submitted successfully! Status: Pending.";

            } else {

                $message = "You have successfully joined the waiting list. Position: " . $queuePosition;
            }

            $messageType = 'success';

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();
            $messageType = 'error';
        }
    }
}

// ----------------------------------
// SEARCH FILTERS
// ----------------------------------

$lecturerSearch = trim($_GET['lecturer'] ?? '');
$dateSearch = $_GET['date'] ?? '';

$sql = "
    SELECT
        s.id,
        s.slot_date,
        s.start_time,
        s.end_time,
        s.consult_type,
        u.name AS lecturer_name,

        (
            SELECT COUNT(*)
            FROM bookings b
            WHERE b.slot_id = s.id
            AND b.status IN ('Pending', 'Approved')
        ) AS active_count,

        (
            SELECT COUNT(*)
            FROM bookings b
            WHERE b.slot_id = s.id
            AND b.status = 'Waitlisted'
        ) AS waiting_count

    FROM consultation_slots s

    JOIN users u
    ON s.lecturer_id = u.id

    WHERE s.slot_date >= CURDATE()
";

$params = [];

if ($lecturerSearch !== '') {
    $sql .= " AND u.name LIKE ? ";
    $params[] = "%$lecturerSearch%";
}

if ($dateSearch !== '') {
    $sql .= " AND s.slot_date = ? ";
    $params[] = $dateSearch;
}

$sql .= " ORDER BY s.slot_date, s.start_time";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Show popup only after Search is clicked
if (isset($_GET['search']) && empty($slots)) {
    $showNoRecords = true;
}

$pageTitle = 'Available Consultation Slots';
$activePage = 'available-slots';

require '../includes/header.php';
?>

<h1 class="page-title"></h1>

<!-- SUCCESS / ERROR MESSAGE -->

<?php if ($message && !$showBookingDialog): ?>
    <div class="alert <?= htmlspecialchars($messageType) ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>


<!-- SEARCH FILTER -->
<div class="card search-card">
    <form method="GET" class="search-form">
        <div class="field">
            <label for="lecturer">Lecturer</label>
            <input
                type="text"
                id="lecturer"
                name="lecturer"
                value="<?= htmlspecialchars($lecturerSearch) ?>"
            >
        </div>
        <div class="field">
            <label for="date">Date</label>
            <input
                type="date"
                id="date"
                name="date"
                value="<?= htmlspecialchars($dateSearch) ?>"
            >
        </div>
        <button type="submit" name="search" value="1" class="btn">
            Search
        </button>
    </form>
</div>


<!-- AVAILABLE SLOTS TABLE -->
<div class="card slots-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Lecturer</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Type</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($slots as $slot): ?>
                <?php
                $occupied = $slot['active_count'] > 0;
                $waitingFull = $slot['waiting_count'] >= 2;

                $canBook = !$occupied;
                $canWaitlist = $occupied && !$waitingFull;
                ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($slot['lecturer_name']) ?>
                    </td>
                    <td>
                        <?= date('d M Y', strtotime($slot['slot_date'])) ?>
                    </td>
                    <td>
                        <?= date('H:i', strtotime($slot['start_time'])) ?>
                        –
                        <?= date('H:i', strtotime($slot['end_time'])) ?>
                    </td>
                    <td>
                        <?= htmlspecialchars($slot['consult_type']) ?>
                    </td>
                    <td>
                        <?php if ($canBook): ?>
                            <button
                                type="button"
                                class="btn btn-sm"
                                onclick="openBookingModal(
                                    <?= (int)$slot['id'] ?>,
                                    'Request'
                                )"
                            >
                                Request
                            </button>
                        <?php elseif ($canWaitlist): ?>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline"
                                onclick="openBookingModal(
                                    <?= (int)$slot['id'] ?>,
                                    'Join Waitlist'
                                )"
                            >
                                Join Waitlist
                            </button>
                        <?php else: ?>
                            <button
                                type="button"
                                class="btn btn-sm"
                                disabled
                                title="Waiting list is full"
                            >
                                Full
                            </button>

                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($slots)): ?>
                <?php if (!$showNoRecords): ?>
                    <tr>
                        <td colspan="5">
                            No consultation slots available.
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<!-- BOOKING TOPIC MODAL -->

<div class="overlay" id="bookingModal" style="display:none;">

    <div class="dialog booking-dialog">

        <h3 id="bookingTitle">Request Consultation</h3>

        <form method="POST">

            <input
                type="hidden"
                name="slot_id"
                id="selectedSlot"
            >

            <div class="field">

                <label for="topic">Consultation Topic</label>

                <textarea
                    name="topic"
                    id="topic"
                    rows="4"
                    placeholder="Enter your consultation topic..."
                    required
                ></textarea>

            </div>

            <button type="submit" class="btn">
                Submit Request
            </button>

            <button
                type="button"
                class="btn btn-outline"
                onclick="closeBookingModal()"
            >
                Cancel
            </button>

        </form>

    </div>

</div>


<!-- NO MATCHING RECORDS / ERROR MODAL -->

<?php if ($showNoRecords || $showBookingDialog): ?>

<div class="overlay" id="errorModal">

    <div class="dialog">

        <div class="icon">!</div>

        <strong>
            <?= htmlspecialchars(
                $showNoRecords
                    ? 'No matching records found.'
                    : $message
            ) ?>
        </strong>

        <button
            type="button"
            class="btn"
            onclick="closeErrorModal()"
        >
            OK
        </button>

    </div>

</div>

<?php endif; ?>


<script>

function openBookingModal(slotId, action) {

    document.getElementById('selectedSlot').value = slotId;

    document.getElementById('bookingTitle').textContent =
        action === 'Request'
        ? 'Request Consultation'
        : 'Join Waiting List';

    document.getElementById('bookingModal').style.display = 'flex';
}

function closeBookingModal() {

    document.getElementById('bookingModal').style.display = 'none';
}

function closeErrorModal() {

    const modal = document.getElementById('errorModal');

    if (modal) {
        modal.style.display = 'none';
    }
}

</script>

<?php require '../includes/footer.php'; ?>
