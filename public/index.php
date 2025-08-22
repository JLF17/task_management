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
    <title>BFDE Task Management - Dashboard</title>
    <link rel="icon" href="logo.jpg" type="image/jpeg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/main.min.js'></script>
    <style>
        .online-dot { color: green; font-size: 14px; }
        .offline-dot { color: gray; font-size: 14px; }
        .sidebar { height: 100vh; overflow-y: auto; background: #f8f9fa; }
        .status-badge { font-size: 0.75em; }
        .brand-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            text-align: center;
        }
        .brand-logo { height: 40px; margin-bottom: 5px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-3 sidebar p-0">
            <div class="brand-header">
                <img src="logo.jpg" alt="BFDE Logo" class="brand-logo">
                <h5 class="mb-0">BFDE TaskFlow</h5>
                <small>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></small>
            </div>
            
            <div class="p-3">
                <h6>Departments & Employees</h6>
                <ul class="list-unstyled">
                <?php
                // Fetch all departments
                $departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
                foreach ($departments as $d) {
                    echo "<li class='mb-2'><strong class='text-primary'>{$d['name']}</strong>";
                    echo "<ul class='list-unstyled ms-3'>";

                    // Fetch employees in department with online status
                    $stmt = $pdo->prepare("SELECT id, name, last_activity,
                        CASE 
                            WHEN last_activity IS NOT NULL 
                             AND last_activity > (NOW() - INTERVAL '5 minutes') 
                            THEN 1 ELSE 0 
                        END AS is_online
                        FROM users WHERE department_id = ? ORDER BY name");
                    $stmt->execute([$d['id']]);
                    $employees = $stmt->fetchAll();

                    foreach ($employees as $emp) {
                        $status_class = $emp['is_online'] ? 'bg-success' : 'bg-secondary';
                        $status_text = $emp['is_online'] ? '● Online' : '● Offline';
                        
                        echo "<li id='user-{$emp['id']}' class='mb-1'>";
                        echo "<a href='index.php?employee_id={$emp['id']}' class='text-decoration-none d-flex justify-content-between align-items-center'>";
                        echo "<span>" . htmlspecialchars($emp['name']) . "</span>";
                        echo "<span class='badge status-badge $status_class'>$status_text</span>";
                        echo "</a></li>";
                    }
                    echo "</ul></li>";
                }
                ?>
                </ul>

                <hr>

                <!-- Employee Tools -->
                <?php if ($user_role === 'employee'): ?>
                    <div class="d-grid gap-2 mb-3">
                        <a href="addTask.php" class="btn btn-sm btn-primary">📝 Add Task</a>
                    </div>
                <?php endif; ?>

                <!-- Superadmin Tools -->
                <?php if ($user_role === 'superadmin'): ?>
                    <div class="d-grid gap-2 mb-3">
                        <a href="addDepartment.php" class="btn btn-sm btn-warning">➕ Add Department</a>
                        <a href="addEmployee.php" class="btn btn-sm btn-success">➕ Add Employee</a>
                    </div>
                <?php endif; ?>

                <div class="d-grid">
                    <a href="logout.php" class="btn btn-danger btn-sm">🚪 Logout</a>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-9 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Task Management Dashboard</h2>
                <span class="badge bg-<?php echo $user_role === 'superadmin' ? 'danger' : ($user_role === 'admin' ? 'warning' : 'primary'); ?> fs-6">
                    <?php echo ucfirst($user_role); ?>
                </span>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>📅 Calendar - Select a Date</h5>
                        </div>
                        <div class="card-body">
                            <div id='calendar'></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div id="tasks" class="mt-4"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        height: 'auto',
        dateClick: function(info) {
            fetch('tasks.php?date=' + info.dateStr)
                .then(res => res.text())
                .then(html => {
                    document.getElementById('tasks').innerHTML = html;
                    document.getElementById('tasks').scrollIntoView({ behavior: 'smooth' });
                });
        }
    });
    calendar.render();
});

// Auto-refresh online status every 30 seconds
function updateOnlineStatus() {
    fetch('online_status.php')
        .then(response => response.json())
        .then(data => {
            data.forEach(user => {
                const badge = document.querySelector(`#user-${user.id} .status-badge`);
                if (badge) {
                    if (user.is_online == 1) {
                        badge.classList.remove('bg-secondary');
                        badge.classList.add('bg-success');
                        badge.textContent = "● Online";
                    } else {
                        badge.classList.remove('bg-success');
                        badge.classList.add('bg-secondary');
                        badge.textContent = "● Offline";
                    }
                }
            });
        })
        .catch(error => console.log('Status update failed:', error));
}

// Run immediately, then every 30s
updateOnlineStatus();
setInterval(updateOnlineStatus, 30000);
</script>
</body>
</html>