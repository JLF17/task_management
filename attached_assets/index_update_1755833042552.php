<div class="d-flex flex-column p-3 bg-light" style="width: 250px; height: 100vh;">
    <h4 class="mb-3">Departments</h4>
    <ul class="nav nav-pills flex-column mb-auto">
        <?php
        $departments = $pdo->query("SELECT * FROM departments")->fetchAll();
        foreach ($departments as $dept):
            $employees = $pdo->prepare("SELECT * FROM users WHERE department_id = ?");
            $employees->execute([$dept['id']]);
            $employees = $employees->fetchAll();
        ?>
        <li class="nav-item">
            <span class="fw-bold"><?php echo htmlspecialchars($dept['name']); ?></span>
            <ul class="ms-3">
                <?php foreach ($employees as $emp): ?>
                    <li>
                        <a href="index.php?employee_id=<?php echo $emp['id']; ?>" class="text-decoration-none">
                            <?php echo htmlspecialchars($emp['name']); ?>
                            <?php if ($emp['is_online'] ?? false): ?>
                                <span class="badge bg-success">● Online</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">● Offline</span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </li>
        <?php endforeach; ?>
    </ul>

    <hr>

    <!-- Add Task button (Employees only) -->
    <?php if ($_SESSION['role'] === 'employee'): ?>
        <a href="addTask.php" class="btn btn-sm btn-primary mb-2">+ Add Task</a>
    <?php endif; ?>

    <!-- Superadmin-only buttons -->
    <?php if ($_SESSION['role'] === 'superadmin'): ?>
        <a href="addDepartment.php" class="btn btn-sm btn-warning mb-2">+ Add Department</a>
        <a href="addEmployee.php" class="btn btn-sm btn-success mb-2">+ Add Employee</a>
    <?php endif; ?>

    <a href="logout.php" class="btn btn-sm btn-danger mt-auto">Logout</a>
</div>
