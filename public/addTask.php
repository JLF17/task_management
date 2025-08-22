<?php
session_start();
require 'db.php';

// Only employees can add tasks
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'];
    $time = $_POST['time'];
    $description = trim($_POST['description']);

    if ($date && $time && $description) {
        $task_time = $date . ' ' . $time;

        // Check if a task already exists for this user & slot
        $stmt = $pdo->prepare("SELECT id FROM tasks 
                               WHERE user_id = ? 
                               AND DATE(task_time) = ? 
                               AND EXTRACT(HOUR FROM task_time) BETWEEN ? AND ? 
                               LIMIT 1");
        $stmt->execute([
            $user_id, 
            $date, 
            (int)substr($time, 0, 2), 
            (int)substr($time, 0, 2) + 1
        ]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update existing task
            $stmt = $pdo->prepare("UPDATE tasks SET description = ? WHERE id = ?");
            $stmt->execute([$description, $existing['id']]);
            $success = "Task updated successfully.";
        } else {
            // Insert new task
            $stmt = $pdo->prepare("INSERT INTO tasks (user_id, task_time, description) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $task_time, $description]);
            $success = "Task added successfully.";
        }
    } else {
        $error = "All fields are required.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>BFDE - Add Task</title>
    <link rel="icon" href="logo.jpg" type="image/jpeg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="p-4 bg-light">
    <div class="container">
        <div class="card p-4 shadow">
            <div class="d-flex align-items-center mb-3">
                <img src="logo.jpg" alt="BFDE Logo" style="height: 30px; margin-right: 10px;">
                <h3>Add / Update Task</h3>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label for="date">Date</label>
                    <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="time">Time Slot (2-hour intervals)</label>
                    <select name="time" class="form-control" required>
                        <?php for ($hour = 8; $hour < 18; $hour += 2): 
                            $time = sprintf("%02d:00:00", $hour); ?>
                            <option value="<?php echo $time; ?>">
                                <?php echo sprintf("%02d:00 - %02d:00", $hour, $hour+2); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="description">Task Description</label>
                    <textarea name="description" class="form-control" rows="3" required placeholder="Describe what you worked on during this time slot..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">💾 Save Task</button>
                <a href="index.php" class="btn btn-secondary">🔙 Back to Dashboard</a>
            </form>
        </div>
    </div>
</body>
</html>