<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require 'db.php';

$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$employee_id = $_GET['employee_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');

// Permission check
if ($user_role === 'employee' && $employee_id != $user_id) {
    echo '<div class="alert alert-danger">You can only view your own tasks.</div>';
    exit;
}

// Handle task updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user_role === 'admin') {
        echo json_encode(['success' => false, 'message' => 'Admins have view-only access']);
        exit;
    }
    
    if ($user_role === 'employee' && $employee_id != $user_id) {
        echo json_encode(['success' => false, 'message' => 'You can only update your own tasks']);
        exit;
    }

    $timeBlock = $_POST['time_block'];
    $description = $_POST['description'];
    
    // Upsert task
    $stmt = $pdo->prepare("INSERT INTO tasks (user_id, task_date, time_block, description, updated_at) 
                          VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP) 
                          ON CONFLICT (user_id, task_date, time_block) 
                          DO UPDATE SET description = EXCLUDED.description, updated_at = CURRENT_TIMESTAMP");
    
    try {
        $stmt->execute([$employee_id, $date, $timeBlock, $description]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        // If no unique constraint exists, we need to check and update/insert manually
        $check_stmt = $pdo->prepare("SELECT id FROM tasks WHERE user_id = ? AND task_date = ? AND time_block = ?");
        $check_stmt->execute([$employee_id, $date, $timeBlock]);
        
        if ($check_stmt->fetch()) {
            // Update existing
            $update_stmt = $pdo->prepare("UPDATE tasks SET description = ?, updated_at = CURRENT_TIMESTAMP 
                                        WHERE user_id = ? AND task_date = ? AND time_block = ?");
            $update_stmt->execute([$description, $employee_id, $date, $timeBlock]);
        } else {
            // Insert new
            $insert_stmt = $pdo->prepare("INSERT INTO tasks (user_id, task_date, time_block, description) 
                                        VALUES (?, ?, ?, ?)");
            $insert_stmt->execute([$employee_id, $date, $timeBlock, $description]);
        }
        echo json_encode(['success' => true]);
    }
    exit;
}

// Get employee info
$emp_stmt = $pdo->prepare("SELECT u.*, d.name as department_name FROM users u 
                          LEFT JOIN departments d ON u.department_id = d.id 
                          WHERE u.id = ?");
$emp_stmt->execute([$employee_id]);
$employee = $emp_stmt->fetch();

if (!$employee) {
    echo '<div class="alert alert-danger">Employee not found.</div>';
    exit;
}

// Get tasks for the date
$tasks_stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? AND task_date = ?");
$tasks_stmt->execute([$employee_id, $date]);
$existing_tasks = $tasks_stmt->fetchAll();

// Convert to associative array for easy lookup
$tasks_by_block = [];
foreach ($existing_tasks as $task) {
    $tasks_by_block[$task['time_block']] = $task['description'];
}

// Define time blocks
$time_blocks = [
    ['id' => '08:00-10:00', 'label' => '8:00 AM - 10:00 AM', 'period' => 'Morning'],
    ['id' => '10:00-12:00', 'label' => '10:00 AM - 12:00 PM', 'period' => 'Mid-morning'],
    ['id' => '12:00-14:00', 'label' => '12:00 PM - 2:00 PM', 'period' => 'Lunch Break'],
    ['id' => '14:00-16:00', 'label' => '2:00 PM - 4:00 PM', 'period' => 'Afternoon'],
    ['id' => '16:00-18:00', 'label' => '4:00 PM - 6:00 PM', 'period' => 'Late afternoon'],
];

$can_edit = ($user_role === 'superadmin') || ($user_role === 'employee' && $employee_id == $user_id);

?>

<div class="tasks-header mb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1">Daily Tasks</h4>
            <p class="text-muted mb-0">
                <?= date('F j, Y', strtotime($date)) ?> - 
                <span class="fw-bold"><?= htmlspecialchars($employee['name']) ?></span>
                <?php if ($employee['department_name']): ?>
                    <span class="badge bg-primary ms-2"><?= htmlspecialchars($employee['department_name']) ?></span>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($can_edit): ?>
            <button type="button" class="btn btn-success btn-sm" onclick="saveAllTasks()">
                <i class="fas fa-save me-2"></i>Save All Tasks
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover">
        <thead class="table-light">
            <tr>
                <th width="150">Time Block</th>
                <th>Task Description</th>
                <th width="100">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($time_blocks as $block): ?>
                <tr>
                    <td>
                        <div class="fw-bold text-primary"><?= $block['label'] ?></div>
                        <small class="text-muted"><?= $block['period'] ?></small>
                    </td>
                    <td>
                        <?php $description = $tasks_by_block[$block['id']] ?? ''; ?>
                        <textarea 
                            class="form-control task-input" 
                            data-time-block="<?= $block['id'] ?>"
                            rows="2" 
                            placeholder="<?= $can_edit ? 'Enter task description...' : 'No task assigned' ?>"
                            <?= !$can_edit ? 'readonly' : '' ?>
                        ><?= htmlspecialchars($description) ?></textarea>
                    </td>
                    <td>
                        <?php
                        $status = 'not-started';
                        $status_text = 'Not Started';
                        $status_class = 'bg-secondary';
                        $status_icon = 'fas fa-circle';
                        
                        if (!empty($description)) {
                            if ($block['id'] === '12:00-14:00') {
                                $status = 'break';
                                $status_text = 'Break';
                                $status_class = 'bg-info';
                                $status_icon = 'fas fa-pause';
                            } elseif (stripos($description, 'complete') !== false || stripos($description, 'done') !== false) {
                                $status = 'complete';
                                $status_text = 'Complete';
                                $status_class = 'bg-success';
                                $status_icon = 'fas fa-check-circle';
                            } elseif (stripos($description, 'progress') !== false || stripos($description, 'working') !== false) {
                                $status = 'progress';
                                $status_text = 'In Progress';
                                $status_class = 'bg-primary';
                                $status_icon = 'fas fa-clock';
                            } else {
                                $status = 'pending';
                                $status_text = 'Pending';
                                $status_class = 'bg-warning';
                                $status_icon = 'fas fa-exclamation-triangle';
                            }
                        }
                        ?>
                        <span class="badge <?= $status_class ?> task-status" data-status="<?= $status ?>">
                            <i class="<?= $status_icon ?> me-1"></i><?= $status_text ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Task Statistics -->
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <i class="fas fa-check-circle fa-2x mb-2"></i>
                <h3 id="stat-completed">0</h3>
                <small>Completed</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <i class="fas fa-clock fa-2x mb-2"></i>
                <h3 id="stat-progress">0</h3>
                <small>In Progress</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                <h3 id="stat-pending">0</h3>
                <small>Pending</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-secondary text-white">
            <div class="card-body text-center">
                <i class="fas fa-circle fa-2x mb-2"></i>
                <h3 id="stat-not-started">0</h3>
                <small>Not Started</small>
            </div>
        </div>
    </div>
</div>

<script>
function updateTaskStats() {
    const statuses = ['complete', 'progress', 'pending', 'not-started'];
    const stats = { complete: 0, progress: 0, pending: 0, 'not-started': 0 };
    
    document.querySelectorAll('.task-status').forEach(badge => {
        const status = badge.dataset.status;
        if (stats.hasOwnProperty(status)) {
            stats[status]++;
        }
    });
    
    document.getElementById('stat-completed').textContent = stats.complete;
    document.getElementById('stat-progress').textContent = stats.progress;
    document.getElementById('stat-pending').textContent = stats.pending;
    document.getElementById('stat-not-started').textContent = stats['not-started'];
}

function saveAllTasks() {
    const tasks = [];
    document.querySelectorAll('.task-input').forEach(textarea => {
        tasks.push({
            time_block: textarea.dataset.timeBlock,
            description: textarea.value
        });
    });
    
    let completed = 0;
    let total = tasks.length;
    
    tasks.forEach(task => {
        const formData = new FormData();
        formData.append('time_block', task.time_block);
        formData.append('description', task.description);
        
        fetch('tasks.php?employee_id=<?= $employee_id ?>&date=<?= $date ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            completed++;
            if (completed === total) {
                // Reload the tasks to refresh status
                loadTasks(<?= $employee_id ?>, '<?= $date ?>');
                alert('All tasks saved successfully!');
            }
        })
        .catch(error => {
            console.error('Error saving task:', error);
        });
    });
}

// Auto-save on input change
<?php if ($can_edit): ?>
document.querySelectorAll('.task-input').forEach(textarea => {
    let timeoutId;
    textarea.addEventListener('input', function() {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => {
            const formData = new FormData();
            formData.append('time_block', this.dataset.timeBlock);
            formData.append('description', this.value);
            
            fetch('tasks.php?employee_id=<?= $employee_id ?>&date=<?= $date ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update the status badge based on content
                    const statusBadge = this.closest('tr').querySelector('.task-status');
                    updateTaskStatus(statusBadge, this.value, this.dataset.timeBlock);
                    updateTaskStats();
                }
            });
        }, 1000); // Auto-save after 1 second of no typing
    });
});
<?php endif; ?>

function updateTaskStatus(badge, description, timeBlock) {
    let status = 'not-started';
    let statusText = 'Not Started';
    let statusClass = 'bg-secondary';
    let statusIcon = 'fas fa-circle';
    
    if (description.trim() !== '') {
        if (timeBlock === '12:00-14:00') {
            status = 'break';
            statusText = 'Break';
            statusClass = 'bg-info';
            statusIcon = 'fas fa-pause';
        } else if (description.toLowerCase().includes('complete') || description.toLowerCase().includes('done')) {
            status = 'complete';
            statusText = 'Complete';
            statusClass = 'bg-success';
            statusIcon = 'fas fa-check-circle';
        } else if (description.toLowerCase().includes('progress') || description.toLowerCase().includes('working')) {
            status = 'progress';
            statusText = 'In Progress';
            statusClass = 'bg-primary';
            statusIcon = 'fas fa-clock';
        } else {
            status = 'pending';
            statusText = 'Pending';
            statusClass = 'bg-warning';
            statusIcon = 'fas fa-exclamation-triangle';
        }
    }
    
    badge.className = `badge ${statusClass} task-status`;
    badge.dataset.status = status;
    badge.innerHTML = `<i class="${statusIcon} me-1"></i>${statusText}`;
}

// Initialize stats
updateTaskStats();
</script>