<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require 'db.php';
$user_role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Tasking App</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/main.min.js'></script>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-2 bg-light vh-100">
            <h4>Departments</h4>
            <ul>
            <?php
            $departments = $pdo->query("SELECT * FROM departments")->fetchAll();
            foreach ($departments as $d) {
                echo "<li>{$d['name']}</li>";
            }
            ?>
            </ul>
            <?php if ($user_role === 'superadmin'): ?>
                <a href="addDepartment.php">Add Department</a><br>
                <a href="addEmployee.php">Add Employee</a>
            <?php endif; ?>
            <br><a href="logout.php">Logout</a>
        </div>
        <div class="col-10">
            <h2>Welcome, <?php echo $_SESSION['name']; ?></h2>
            <div id='calendar'></div>
            <div id="tasks"></div>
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
