<?php
require '../includes/auth.php';
require_login('student');
require '../includes/db.php';
require '../includes/booking_history.php';

$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
$historyData = $bookingId
    ? get_booking_status_history($pdo, $bookingId, (int) $_SESSION['user_id'], 'student')
    : null;

if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    if (!$historyData) {
        http_response_code(404);
        echo json_encode(['error' => 'Booking history not found.']);
        exit;
    }

    foreach ($historyData['history'] as &$entry) {
        $changedAt = new DateTimeImmutable(
            $entry['changed_at'],
            new DateTimeZone('Asia/Kuala_Lumpur')
        );
        $entry['changed_at_display'] = $changedAt->format('d M Y, h:i A');
    }
    unset($entry);

    echo json_encode(
        ['history' => $historyData['history']],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if (!$historyData) {
    http_response_code(404);
}

$pageTitle = 'Booking Status History';
$activePage = 'my_consultations';
require '../includes/header.php';
?>

<div class="card booking-history-card">
    <?php if (!$historyData): ?>
        <p>Booking history not found.</p>
    <?php else: ?>
        <h2><?= htmlspecialchars($historyData['booking']['topic'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="booking-history-meta">
            <?= htmlspecialchars(date('d M Y', strtotime($historyData['booking']['slot_date'])), ENT_QUOTES, 'UTF-8') ?>,
            <?= htmlspecialchars(date('h:i A', strtotime($historyData['booking']['start_time'])), ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?php if (!$historyData['history']): ?>
            <p>No status changes have been recorded for this booking yet.</p>
        <?php else: ?>
            <ol class="booking-timeline">
                <?php foreach ($historyData['history'] as $entry): ?>
                    <?php
                    $changedAt = new DateTimeImmutable(
                        $entry['changed_at'],
                        new DateTimeZone('Asia/Kuala_Lumpur')
                    );
                    ?>
                    <li class="booking-timeline-item">
                        <span class="booking-timeline-marker" aria-hidden="true"></span>
                        <div class="booking-timeline-content">
                            <span class="badge badge-<?= htmlspecialchars(strtolower($entry['new_status']), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($entry['new_status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p class="booking-timeline-date"><?= htmlspecialchars($changedAt->format('d M Y, h:i A'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>Changed by:</strong> <?= htmlspecialchars($entry['changed_by_name'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if ($entry['remarks'] !== null && $entry['remarks'] !== ''): ?>
                                <p><strong>Remarks:</strong> <?= nl2br(htmlspecialchars($entry['remarks'], ENT_QUOTES, 'UTF-8')) ?></p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    <?php endif; ?>
    <a class="btn btn-outline" href="my_consultations.php">Back to My Consultations</a>
</div>

<?php require '../includes/footer.php'; ?>
