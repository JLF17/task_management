<?php
session_start();
require 'db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Update last activity timestamp
$stmt = $pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);

$user_role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Tasking App Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/main.min.js'></script>
    <style>
        .online-dot { color: green; font-size: 14px; }
        .offline-dot { color: gray; font-size: 14px; }
        .sidebar { height: 100vh; overflow-y: auto; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-3 bg-light sidebar p-3">
            <h4>Departments</h4>
            <ul class="list-unstyled">
            <?php
            // Fetch all departments
            $departments = $pdo->query("SELECT * FROM departments")->fetchAll();
            foreach ($departments as $d) {
                echo "<li><strong>{$d['name']}</strong><ul>";

                // Fetch employees in department
                $stmt = $pdo->prepare("SELECT id, name, last_activity FROM users WHERE department_id = ?");
                $stmt->execute([$d['id']]);
                $employees = $stmt->fetchAll();

                foreach ($employees as $emp) {
                    $online = false;
                    if ($emp['last_activity']) {
                        $last = strtotime($emp['last_activity']);
                        if (time() - $last <= 300) { // 5 minutes threshold
                            $online = true;
                        }
                    }
                    $status = $online ? "<span class='online-dot'>●</span>" : "<span class='offline-dot'>●</span>";
                    echo "<li>{$emp['name']} $status</li>";
                }
                echo "</ul></li>";
            }
            ?>
            </ul>

            <!-- Superadmin Tools -->
            <?php if ($user_role === 'superadmin'): ?>
                <div class="mt-3">
                    <a href="addDepartment.php" class="btn btn-sm btn-primary w-100 mb-2">➕ Add Department</a>
                    <a href="addEmployee.php" class="btn btn-sm btn-secondary w-100">➕ Add Employee</a>
                </div>
            <?php endif; ?>

            <hr>
            <a href="logout.php" class="btn btn-danger btn-sm w-100">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="col-9 p-4">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></h2>
            <div id='calendar'></div>
            <div id="tasks" class="mt-3"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    dateClick: function(info) {
      fetch('tasks.php?date=' + info.dateStr)
        .then(res => res.text())
        .then(html => document.getElementById('tasks').innerHTML = html);
    }
  });
  calendar.render();
});
</script>
</body>
</html>
