<?php
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';
require '../includes/auto_cancel.php';

date_default_timezone_set('Asia/Kuala_Lumpur');

run_auto_cancel($pdo);

$lecturerId = (int) $_SESSION['user_id'];
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

/* Pending Requests */
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM bookings b
    JOIN consultation_slots cs ON b.slot_id = cs.id
    WHERE cs.lecturer_id = ?
    AND b.status = 'Pending'
");
$stmt->execute([$lecturerId]);
$pending = (int) $stmt->fetchColumn();

/* Upcoming Approved Consultations */
$stmt = $pdo->prepare("
    SELECT
        b.id AS booking_id,
        b.topic,
        u.name AS student_name,
        cs.slot_date,
        cs.start_time,
        cs.end_time,
        cs.consult_type
    FROM bookings b
    JOIN consultation_slots cs ON b.slot_id = cs.id
    JOIN users u ON b.student_id = u.id
    WHERE cs.lecturer_id = ?
    AND b.status = 'Approved'
    AND cs.slot_date >= CURDATE()
    ORDER BY cs.slot_date ASC, cs.start_time ASC
");
$stmt->execute([$lecturerId]);
$approvedBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$upcomingConsultations = [];

foreach ($approvedBookings as $booking) {
    $endDateTime = new DateTimeImmutable(
        $booking['slot_date'] . ' ' . $booking['end_time'],
        new DateTimeZone('Asia/Kuala_Lumpur')
    );

    if ($endDateTime > $now) {
        $upcomingConsultations[] = $booking;
    }
}

$upcoming = count($upcomingConsultations);

/* Available Future Slots */
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM consultation_slots cs
    WHERE cs.lecturer_id = ?
    AND (
        cs.slot_date > CURDATE()
        OR (
            cs.slot_date = CURDATE()
            AND cs.start_time > CURTIME()
        )
    )
    AND NOT EXISTS (
        SELECT 1
        FROM bookings b
        WHERE b.slot_id = cs.id
        AND b.status IN ('Pending', 'Approved')
    )
");
$stmt->execute([$lecturerId]);
$slotsCount = (int) $stmt->fetchColumn();

/* Next 3 Consultations */
$nextConsultations = array_slice($upcomingConsultations, 0, 3);

include '../includes/header.php';
?>

<div class="dashboard-page">

    <!-- Original Welcome Section -->
    <p class="welcome-text">
        Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>!
    </p>

    <!-- Original Summary Cards -->
    <div class="stats">

        <div class="stat">
            <div class="num"><?= $pending ?></div>
            <div>Pending Requests</div>
        </div>

        <div class="stat">
            <div class="num"><?= $upcoming ?></div>
            <div>Upcoming Consultations</div>
        </div>

        <div class="stat">
            <div class="num"><?= $slotsCount ?></div>
            <div>Open Slots Ahead</div>
        </div>

    </div>

    <!-- Next Consultations -->
    <section class="dashboard-consultations">

        <div class="dashboard-section-header">
            <h3>Next Consultations</h3>

            <a href="upcoming.php" class="dashboard-view-link">
                View More ›
            </a>
        </div>

        <?php if (empty($nextConsultations)): ?>

            <div class="dashboard-empty">
                No upcoming consultations.
            </div>

        <?php else: ?>

            <div class="dashboard-next-list">

                <?php foreach ($nextConsultations as $consultation): ?>

                    <div class="dashboard-next-item">

                        <div class="dashboard-next-date">
                            <strong>
                                <?= date('d', strtotime($consultation['slot_date'])) ?>
                            </strong>

                            <span>
                                <?= date('M', strtotime($consultation['slot_date'])) ?>
                            </span>
                        </div>

                        <div class="dashboard-next-details">

                            <strong>
                                <?= htmlspecialchars($consultation['student_name']) ?>
                            </strong>

                            <span>
                                <?= date('g:i A', strtotime($consultation['start_time'])) ?>
                                -
                                <?= date('g:i A', strtotime($consultation['end_time'])) ?>
                            </span>

                            <span class="dashboard-next-topic">
                                <?= htmlspecialchars($consultation['topic']) ?>
                            </span>

                        </div>

                        <span class="dashboard-next-type">
                            <?= htmlspecialchars($consultation['consult_type']) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</div>

<?php require '../includes/footer.php'; ?>
