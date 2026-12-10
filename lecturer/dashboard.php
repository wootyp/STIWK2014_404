<?php
require '../includes/auth.php';
require_login('lecturer');
require '../includes/db.php';
require '../includes/auto_cancel.php';

run_auto_cancel($pdo);

$id = $_SESSION['user_id'];

// 1. Requests waiting for a decision
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b
    JOIN consultation_slots s ON b.slot_id = s.id
    WHERE s.lecturer_id = ? AND b.status = 'Pending'");
$stmt->execute([$id]);
$pending = $stmt->fetchColumn();

// 2. Approved consultations that have not happened yet
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b
    JOIN consultation_slots s ON b.slot_id = s.id
    WHERE s.lecturer_id = ? AND b.status = 'Approved'
    AND s.slot_date >= CURDATE()");
$stmt->execute([$id]);
$upcoming = $stmt->fetchColumn();

// 3. Total open slots ahead
$stmt = $pdo->prepare('SELECT COUNT(*) FROM consultation_slots WHERE lecturer_id = ? AND slot_date >= CURDATE()');
$stmt->execute([$id]);
$slotsCount = $stmt->fetchColumn();

// 4. Fetch ONLY the next 3 upcoming slots for the Dashboard preview
$stmt = $pdo->prepare("
    SELECT * FROM consultation_slots 
    WHERE lecturer_id = ? AND slot_date >= CURDATE()
    ORDER BY slot_date ASC, start_time ASC
    LIMIT 3
");
$stmt->execute([$id]);
$mySlots = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require '../includes/header.php';
?>

<p>Welcome, <?= htmlspecialchars($_SESSION['name']) ?>. Here is a summary of your consultations.</p>

<!-- Summary Stat Boxes -->
<div class="stats">
    <div class="card stat"><span class="num"><?= $pending ?></span>Pending requests</div>
    <div class="card stat"><span class="num"><?= $upcoming ?></span>Upcoming consultations</div>
    <div class="card stat"><span class="num"><?= $slotsCount ?></span>Open slots ahead</div>
</div>

<!-- My Slots Preview Card (Placed right here, before the buttons) -->
<div class="card slots-card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <h2 style="margin: 0; font-size: 16px;">My upcoming slots</h2>
        <a href="slots.php" style="font-size: 13px; color: #1F3A8A; font-weight: 600; text-decoration: none;">View all (<?= $slotsCount ?>) →</a>
    </div>
    
    <?php if (empty($mySlots)): ?>
        <p style="font-size: 13px; color: #4A5568; margin: 0;">You have no upcoming consultation slots.</p>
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
                    <?php foreach ($mySlots as $slot): ?>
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
                                <a class="btn btn-sm btn-red" href="slot_delete.php?id=<?= $slot['id'] ?>" 
                                   onclick="return confirm('Are you sure you want to delete this slot?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Action Buttons -->
<p>
    <a class="btn" href="requests.php">View Requests</a>
    <a class="btn btn-outline" href="slots.php">Create Slots</a>
</p>

<?php require '../includes/footer.php'; ?>