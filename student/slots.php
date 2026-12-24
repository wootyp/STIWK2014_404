
<?php
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';

$student_id = $_SESSION['user_id'];

// Retrieve booking notification from request.php

$message = $_SESSION['flash_message'] ?? '';
$messageType = $_SESSION['flash_message_type'] ?? '';

unset($_SESSION['flash_message']);
unset($_SESSION['flash_message_type']);

$showResultModal = ($message !== '');
$showNoRecords = false;

// ==========================================
// SEARCH FILTERS
// ==========================================

$lecturerSearch = trim($_GET['lecturer'] ?? '');
$dateSearch = $_GET['date'] ?? '';

$sql = "
    SELECT
        s.id,
        s.slot_date,
        s.start_time,
        s.end_time,
        s.consult_type,
        s.location,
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
        ) AS waiting_count,

        (
            SELECT b.status
            FROM bookings b
            WHERE b.slot_id = s.id
            AND b.student_id = ?
            AND b.status IN ('Pending', 'Approved', 'Waitlisted')
            ORDER BY b.id DESC
            LIMIT 1
        ) AS my_status

    FROM consultation_slots s

    JOIN users u
        ON s.lecturer_id = u.id

    WHERE 1=1
    AND NOT EXISTS (
                SELECT 1
                FROM bookings b
                WHERE b.slot_id = s.id
                AND b.student_id = ?
                AND b.status IN ('Pending', 'Approved', 'Waitlisted')
    )
";

$params = [$student_id, $student_id];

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


// ==========================================
// FILTER SLOTS USING 24-HOUR DEADLINE
// ==========================================

$currentTime = time();

$slots = array_filter($slots, function ($slot) use ($currentTime) {

    $slotDateTime = strtotime(
        $slot['slot_date'] . ' ' . $slot['start_time']
    );

    $deadline = $slotDateTime - (24 * 60 * 60);

    return $currentTime < $deadline;

});

// Re-index array after filtering
$slots = array_values($slots);


// Show no matching records popup after Search
if (isset($_GET['search']) && empty($slots)) {
    $showNoRecords = true;
}


// ==========================================
// PAGE SETTINGS
// ==========================================

$pageTitle = 'Available Consultation Slots';
$activePage = 'available-slots';

require '../includes/header.php';?>
<link rel="stylesheet" href="../assets/student_slots.css">


<h1 class="page-title"></h1>


<!-- ======================================
     SEARCH FILTER
====================================== -->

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


<!-- ======================================
     AVAILABLE CONSULTATION SLOTS
====================================== -->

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

                // Check whether the current student
                // has already booked this slot.

                $myStatus = $slot['my_status'];

                ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($slot['lecturer_name']) ?>
                    </td>


                    <td>
                        <?= date(
                            'd M Y',
                            strtotime($slot['slot_date'])
                        ) ?>
                    </td>


                    <td>
                        <?= date(
                            'H:i',
                            strtotime($slot['start_time'])
                        ) ?>

                        –

                        <?= date(
                            'H:i',
                            strtotime($slot['end_time'])
                        ) ?>
                    </td>


                    <td>
                        <?= htmlspecialchars($slot['consult_type']) ?>
                    </td>


                    <td>

                        <?php if ($myStatus !== null): ?>

                            <!-- Student already submitted a request -->

                            <?php if ($myStatus === 'Pending'): ?>

                                <span class="badge badge-pending">
                                    Pending
                                </span>

                            <?php elseif ($myStatus === 'Approved'): ?>

                                <span class="badge badge-approved">
                                    Approved
                                </span>

                            <?php elseif ($myStatus === 'Waitlisted'): ?>

                                <span class="badge badge-waitlisted">
                                    Waitlisted
                                </span>

                            <?php endif; ?>


                        <?php elseif (!$occupied): ?>

                            <!-- Slot is available -->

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


                        <?php elseif (!$waitingFull): ?>

                            <!-- Slot occupied, waiting list available -->

                            <button
                                type="button"
                                class="btn btn-sm btn-outline"
                                onclick="showWaitlistConfirmation(
                                    <?= (int)$slot['id'] ?>
                                )"
                            >
                                Join Waitlist
                            </button>


                        <?php else: ?>

                            <!-- Slot and waiting list full -->

                            <button
                                type="button"
                                class="btn btn-sm"
                                disabled
                            >
                                Full
                            </button>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>


            <?php if (empty($slots) && !$showNoRecords): ?>

                <tr>
                    <td colspan="5">
                        No consultation slots available.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- ======================================
     WAITLIST CONFIRMATION MODAL
====================================== -->

<div class="overlay" id="waitlistConfirmModal" style="display:none;">

    <div class="dialog">

        <strong>This slot is full. Join the waiting list?</strong>

        <p>Joining does not guarantee a booking.</p>

        <button type="button" class="btn" onclick="proceedToWaitlist()">
            Join
        </button>

        <button type="button" class="btn btn-outline" onclick="closeWaitlistConfirmation()">
            Cancel
        </button>

    </div>

</div>


<!-- ======================================
     BOOKING TOPIC MODAL
====================================== -->

<div class="overlay" id="bookingModal" style="display:none;">

    <div class="dialog booking-dialog">

        <h3 id="bookingTitle">Request Consultation</h3>

        <form method="POST" action="request.php">

            <input
                type="hidden"
                name="slot_id"
                id="selectedSlot"
            >


            <div class="field">

                <label for="topic">
                    Consultation Topic
                </label>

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


<!-- ======================================
     RESULT NOTIFICATION POPUP
====================================== -->

<?php if ($showResultModal): ?>

<div class="overlay" id="resultModal">

    <div class="dialog">

        <?php if ($messageType === 'success'): ?>

            <div class="icon success-icon">
                &#10003;
            </div>

            <strong>Booking Successful!</strong>

        <?php else: ?>

            <div class="icon">
                !
            </div>

            <strong>Booking Unsuccessful</strong>

        <?php endif; ?>


        <p>
            <?= htmlspecialchars($message) ?>
        </p>


        <button
            type="button"
            class="btn"
            onclick="closeResultModal()"
        >
            OK
        </button>

    </div>

</div>

<?php endif; ?>


<!-- ======================================
     NO MATCHING RECORDS POPUP
====================================== -->

<?php if ($showNoRecords): ?>

<div class="overlay" id="noRecordsModal">

    <div class="dialog">

        <div class="icon">!</div>

        <strong>No matching records found.</strong>

        <button
            type="button"
            class="btn"
            onclick="closeNoRecordsModal()"
        >
            OK
        </button>

    </div>

</div>

<?php endif; ?>


<script>

// Open booking modal

function openBookingModal(slotId, action) {

    document.getElementById('selectedSlot').value = slotId;

    document.getElementById('bookingTitle').textContent =
        action === 'Request'
            ? 'Request Consultation'
            : 'Join Waiting List';

    document.getElementById('bookingModal').style.display = 'flex';
}

function showWaitlistConfirmation(slotId) {

    document.getElementById('selectedSlot').value = slotId;
    document.getElementById('waitlistConfirmModal').style.display = 'flex';
}


function proceedToWaitlist() {

    const slotId = document.getElementById('selectedSlot').value;

    closeWaitlistConfirmation();
    openBookingModal(slotId, 'Join Waitlist');
}


function closeWaitlistConfirmation() {

    document.getElementById('waitlistConfirmModal').style.display = 'none';
}


// Close booking modal

function closeBookingModal() {

    document.getElementById('bookingModal').style.display = 'none';
}


// Close result notification

function closeResultModal() {

    const modal = document.getElementById('resultModal');

    if (modal) {
        modal.style.display = 'none';
    }
}


// Close no matching records notification

function closeNoRecordsModal() {

    const modal = document.getElementById('noRecordsModal');

    if (modal) {
        modal.style.display = 'none';
    }
}

</script>


<?php require '../includes/footer.php'; ?>
