<?php
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';

date_default_timezone_set('Asia/Kuala_Lumpur');

$studentId = (int) $_SESSION['user_id'];
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));

/* Count bookings by status */
$stmt = $pdo->prepare("
    SELECT status, COUNT(*) AS total
    FROM bookings
    WHERE student_id = ?
    GROUP BY status
");
$stmt->execute([$studentId]);
$counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

/* Get Upcoming Approved Consultations */
$stmt = $pdo->prepare("
    SELECT
        b.id AS booking_id,
        b.topic,
        cs.slot_date,
        cs.start_time,
        cs.end_time,
        cs.consult_type,
        u.name AS lecturer_name
    FROM bookings b
    JOIN consultation_slots cs ON b.slot_id = cs.id
    JOIN users u ON cs.lecturer_id = u.id
    WHERE b.student_id = ?
    AND b.status = 'Approved'
    AND cs.slot_date >= CURDATE()
    ORDER BY cs.slot_date ASC, cs.start_time ASC
");
$stmt->execute([$studentId]);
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

/* Show Next 3 Consultations */
$nextConsultations = array_slice($upcomingConsultations, 0, 3);

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

require '../includes/header.php';
?>

<div class="dashboard-page">

    <!-- Welcome Section -->
    <p class="welcome-text">
        Welcome back,<?= htmlspecialchars($_SESSION['name']) ?>!
    </p>

    <!-- Original Summary Cards -->
    <div class="stats">

        <div class="card stat">
            <span class="num"><?= $counts['Pending'] ?? 0 ?></span>
            Pending
        </div>

        <div class="card stat">
            <span class="num"><?= $counts['Approved'] ?? 0 ?></span>
            Approved
        </div>

        <div class="card stat">
            <span class="num"><?= $counts['Waitlisted'] ?? 0 ?></span>
            Waitlisted
        </div>

        <div class="card stat">
            <span class="num"><?= $counts['Completed'] ?? 0 ?></span>
            Completed
        </div>

    </div>


    <!-- Next Consultations -->
    <section class="dashboard-consultations">

        <div class="dashboard-section-header">
            <h3>Next Consultations</h3>

            <a href="my_consultations.php" class="dashboard-view-link">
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
                                <?= htmlspecialchars($consultation['lecturer_name']) ?>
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
