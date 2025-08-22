<?php
session_start();
require 'db.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo "Not authorized.";
    exit;
}

$date = $_GET['date'] ?? null;
if (!$date) {
    echo "No date selected.";
    exit;
}

$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Build query
if ($user_role === 'employee') {
    // Employees only see their own tasks
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? AND DATE(task_time) = ? ORDER BY task_time ASC");
    $stmt->execute([$user_id, $date]);
} else {
    // Admins / Superadmin see all
    $stmt = $pdo->prepare("SELECT t.*, u.name AS employee_name 
                           FROM tasks t 
                           JOIN users u ON t.user_id = u.id 
                           WHERE DATE(task_time) = ? 
                           ORDER BY t.task_time ASC");
    $stmt->execute([$date]);
}
$tasks = $stmt->fetchAll();

// Prepare slots (8AM to 6PM, every 2 hours)
$slots = [];
for ($hour = 8; $hour < 18; $hour += 2) {
    $start = sprintf("%02d:00", $hour);
    $end   = sprintf("%02d:00", $hour + 2);
    $slots[] = ['start' => $start, 'end' => $end];
}

// Group tasks by slot
$tasksBySlot = [];
foreach ($slots as $slot) {
    $tasksBySlot[$slot['start'] . ' - ' . $slot['end']] = [];
}

foreach ($tasks as $task) {
    $hour = (int)date("H", strtotime($task['task_time']));
    $slotStart = sprintf("%02d:00", $hour - ($hour % 2));
    $slotEnd   = sprintf("%02d:00", ($hour - ($hour % 2)) + 2);
    $slotLabel = "$slotStart - $slotEnd";

    $entry = $user_role === 'employee' 
        ? htmlspecialchars($task['description'])
        : "<strong>" . htmlspecialchars($task['employee_name']) . ":</strong> " . htmlspecialchars($task['description']);

    $tasksBySlot[$slotLabel][] = $entry;
}
?>

<div class="card">
    <div class="card-header">
        <h5>📋 Tasks for <?php echo date('l, F j, Y', strtotime($date)); ?></h5>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-hover">
            <thead class="table-dark">
                <tr>
                    <th width="200px">Time Slot</th>
                    <th>Tasks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($slots as $slot): 
                    $label = $slot['start'] . ' - ' . $slot['end'];
                    $entries = $tasksBySlot[$label]; ?>
                    <tr>
                        <td class="fw-bold text-center">
                            <span class="badge bg-primary fs-6"><?php echo $label; ?></span>
                        </td>
                        <td>
                            <?php if (count($entries) > 0): ?>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach ($entries as $e): ?>
                                        <li class="mb-1">• <?php echo $e; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <em class="text-muted">No tasks submitted for this time slot.</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>