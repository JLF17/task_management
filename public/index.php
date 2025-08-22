<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require 'db.php';

$user_role = $_SESSION['role'];
$user_name = $_SESSION['name'];
$user_id = $_SESSION['user_id'];

// Get departments
$departments = $pdo->query("SELECT d.*, 
    (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id) as employee_count 
    FROM departments d ORDER BY d.name")->fetchAll();

// Get employees by department
$employees_stmt = $pdo->query("SELECT u.*, d.name as department_name 
    FROM users u 
    LEFT JOIN departments d ON u.department_id = d.id 
    WHERE u.role IN ('admin', 'employee') 
    ORDER BY d.name, u.name");
$all_employees = $employees_stmt->fetchAll();

// Group employees by department
$employees_by_dept = [];
foreach ($all_employees as $emp) {
    $dept_id = $emp['department_id'] ?? 0;
    $employees_by_dept[$dept_id][] = $emp;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BFDE Task Management - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/main.min.css' rel='stylesheet' />
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #f8f9fa 0%, #e9ecef 100%);
            border-right: 1px solid #dee2e6;
        }
        .user-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 10px;
        }
        .department-card {
            background: white;
            border: 1px solid #e0e6ed;
            border-radius: 10px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }
        .department-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .employee-item {
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 5px;
            transition: all 0.2s ease;
        }
        .employee-item:hover, .employee-item.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .role-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 10px;
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .header-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
        }
        #calendar {
            background: white;
            border-radius: 15px;
            padding: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .tasks-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <div class="col-3 sidebar p-3">
                <!-- User Info -->
                <div class="user-info">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="ms-3">
                            <h6 class="mb-0"><?= htmlspecialchars($user_name) ?></h6>
                            <small class="opacity-75">
                                <span class="badge bg-light text-dark"><?= ucfirst($user_role) ?></span>
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Departments -->
                <h5 class="text-muted mb-3"><i class="fas fa-building me-2"></i>Departments</h5>
                
                <?php foreach ($departments as $dept): ?>
                    <div class="department-card">
                        <div class="card-header bg-light py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0"><i class="fas fa-users me-2 text-primary"></i><?= htmlspecialchars($dept['name']) ?></h6>
                                <span class="badge bg-primary"><?= $dept['employee_count'] ?></span>
                            </div>
                        </div>
                        <div class="card-body p-2">
                            <?php if (isset($employees_by_dept[$dept['id']])): ?>
                                <?php foreach ($employees_by_dept[$dept['id']] as $emp): ?>
                                    <div class="employee-item" 
                                         onclick="selectEmployee(<?= $emp['id'] ?>, '<?= htmlspecialchars($emp['name']) ?>')"
                                         data-employee-id="<?= $emp['id'] ?>">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="small"><?= htmlspecialchars($emp['name']) ?></span>
                                            <span class="role-badge bg-secondary text-white"><?= $emp['role'][0] ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <small class="text-muted">No employees</small>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Management Options for Superadmin -->
                <?php if ($user_role === 'superadmin'): ?>
                    <div class="mt-4">
                        <h6 class="text-muted mb-2"><i class="fas fa-cog me-2"></i>Management</h6>
                        <div class="d-grid gap-2">
                            <a href="addDepartment.php" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-plus me-2"></i>Add Department
                            </a>
                            <a href="addEmployee.php" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-user-plus me-2"></i>Add Employee
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Logout -->
                <div class="mt-auto pt-4">
                    <a href="logout.php" class="btn btn-outline-danger btn-sm w-100">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-9 main-content">
                <!-- Header -->
                <div class="header-card p-3 m-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-1">Task Management</h3>
                            <p class="text-muted mb-0" id="selected-info">Select an employee to view their tasks</p>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold" id="current-date"><?= date('F j, Y') ?></div>
                            <small class="text-muted">Today</small>
                        </div>
                    </div>
                </div>

                <div class="row mx-3">
                    <!-- Calendar -->
                    <div class="col-4">
                        <div id='calendar'></div>
                    </div>

                    <!-- Tasks -->
                    <div class="col-8">
                        <div class="tasks-container p-3" id="tasks">
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-calendar-alt fa-3x mb-3"></i>
                                <h5>Select an Employee and Date</h5>
                                <p>Choose an employee from the sidebar and click a date on the calendar to view tasks.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/main.min.js'></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedEmployee = null;
        let selectedEmployeeName = '';
        let calendar;

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize calendar
            var calendarEl = document.getElementById('calendar');
            calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                height: 400,
                dateClick: function(info) {
                    if (selectedEmployee) {
                        loadTasks(selectedEmployee, info.dateStr);
                        document.getElementById('current-date').textContent = 
                            new Date(info.dateStr).toLocaleDateString('en-US', { 
                                year: 'numeric', month: 'long', day: 'numeric' 
                            });
                    } else {
                        alert('Please select an employee first');
                    }
                }
            });
            calendar.render();

            <?php if ($user_role === 'employee'): ?>
                // Auto-select current user if they are an employee
                selectEmployee(<?= $user_id ?>, '<?= htmlspecialchars($user_name) ?>');
            <?php endif; ?>
        });

        function selectEmployee(employeeId, employeeName) {
            <?php if ($user_role === 'employee'): ?>
                // Employees can only select themselves
                if (employeeId !== <?= $user_id ?>) {
                    alert('You can only view your own tasks.');
                    return;
                }
            <?php endif; ?>

            selectedEmployee = employeeId;
            selectedEmployeeName = employeeName;
            
            // Update UI
            document.querySelectorAll('.employee-item').forEach(item => {
                item.classList.remove('active');
            });
            document.querySelector(`[data-employee-id="${employeeId}"]`).classList.add('active');
            
            document.getElementById('selected-info').textContent = `Viewing tasks for ${employeeName}`;
            
            // Load today's tasks by default
            const today = new Date().toISOString().split('T')[0];
            loadTasks(employeeId, today);
        }

        function loadTasks(employeeId, date) {
            fetch(`tasks.php?employee_id=${employeeId}&date=${date}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('tasks').innerHTML = html;
                })
                .catch(error => {
                    console.error('Error loading tasks:', error);
                    document.getElementById('tasks').innerHTML = 
                        '<div class="alert alert-danger">Error loading tasks. Please try again.</div>';
                });
        }
    </script>
</body>
</html>