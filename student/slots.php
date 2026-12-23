
<?php
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';

$student_id = $_SESSION['user_id'];

$message = '';
$messageType = '';
$showResultModal = false;
$showNoRecords = false;

// ==========================================
// PROCESS BOOKING REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $slot_id = (int)($_POST['slot_id'] ?? 0);
    $topic = trim($_POST['topic'] ?? '');

    try {

        if ($slot_id <= 0 || $topic === '') {
            throw new Exception("Please select a slot and enter a consultation topic.");
        }

        $pdo->beginTransaction();

        // 1. Lock this student's record.
        // This also serializes simultaneous booking attempts
        // by the same student for different slots.

        $stmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE id = ?
            AND role = 'student'
            FOR UPDATE
        ");

        $stmt->execute([$student_id]);

        if (!$stmt->fetch()) {
            throw new Exception("Student account could not be verified.");
        }

        // 2. Lock selected consultation slot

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

        // 3. Check whether the slot has already passed

        $slotDateTime = $slot['slot_date'] . ' ' . $slot['start_time'];

        if (strtotime($slotDateTime) <= time()) {
            throw new Exception(
                "This consultation slot is no longer available."
            );
        }

        // 4. Prevent duplicate requests for the same slot

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM bookings
            WHERE student_id = ?
            AND slot_id = ?
            AND status IN ('Pending', 'Approved', 'Waitlisted')
        ");

        $stmt->execute([$student_id, $slot_id]);

        if ($stmt->fetchColumn() > 0) {
            throw new Exception(
                "You have already submitted a request for this consultation slot."
            );
        }

        // 5. Prevent overlapping consultation bookings.
        // This checks bookings with ALL lecturers.

        $stmt = $pdo->prepare("
            SELECT
                existing_slot.slot_date,
                existing_slot.start_time,
                existing_slot.end_time
            FROM bookings b

            JOIN consultation_slots existing_slot
                ON b.slot_id = existing_slot.id

            WHERE b.student_id = ?

            AND b.status IN ('Pending', 'Approved', 'Waitlisted')

            AND existing_slot.slot_date = ?

            AND existing_slot.start_time < ?
            AND existing_slot.end_time > ?

            LIMIT 1
        ");

        $stmt->execute([
            $student_id,
            $slot['slot_date'],
            $slot['end_time'],
            $slot['start_time']
        ]);

        $overlappingSlot = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($overlappingSlot) {

            $existingStart = date(
                'h:i A',
                strtotime($overlappingSlot['start_time'])
            );

            $existingEnd = date(
                'h:i A',
                strtotime($overlappingSlot['end_time'])
            );

            throw new Exception(
                "Booking unsuccessful! You already have a consultation on " .
                date('d/m/Y', strtotime($overlappingSlot['slot_date'])) .
                " from $existingStart to $existingEnd. " .
                "Please select another time slot."
            );
        }

        // 6. Count active bookings for the selected slot

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM bookings
            WHERE slot_id = ?
            AND status IN ('Pending', 'Approved')
        ");

        $stmt->execute([$slot_id]);

        $activeBookings = (int)$stmt->fetchColumn();

        // 7. Count waiting-list students

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM bookings
            WHERE slot_id = ?
            AND status = 'Waitlisted'
        ");

        $stmt->execute([$slot_id]);

        $waitingCount = (int)$stmt->fetchColumn();

        // 8. Determine booking status

        if ($activeBookings === 0) {

            // First student receives Pending status
            $status = 'Pending';
            $waitlistPosition = null;

        } else {

            // Maximum waiting-list capacity = 2
            if ($waitingCount >= 2) {

                throw new Exception(
                    "This consultation slot is no longer available. " .
                    "The waiting list is full."
                );
            }

            $status = 'Waitlisted';
            $waitlistPosition = $waitingCount + 1;
        }

        // 9. Insert booking into database

        $stmt = $pdo->prepare("
            INSERT INTO bookings
            (
                student_id,
                slot_id,
                topic,
                requested_at,
                status,
                waitlist_position
            )
            VALUES (?, ?, ?, NOW(), ?, ?)
        ");

        $stmt->execute([
            $student_id,
            $slot_id,
            $topic,
            $status,
            $waitlistPosition
        ]);

        $pdo->commit();

        // 10. Success notification

        if ($status === 'Pending') {

            $message =
                "Your consultation request has been submitted successfully! " .
                "Your booking status is Pending.";

        } else {

            $message =
                "This slot is occupied. You have successfully joined " .
                "the waiting list. Your position is " .
                $waitlistPosition . ".";
        }

        $messageType = 'success';

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $message = $e->getMessage();
        $messageType = 'error';
    }

    // Display popup for BOTH successful and unsuccessful submissions
    $showResultModal = true;
}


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

    WHERE s.slot_date >= CURDATE()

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

        <form method="POST">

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
