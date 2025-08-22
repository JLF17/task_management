<?php
session_start();
require 'db.php';

// Only Superadmin allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        $stmt = $pdo->prepare("INSERT INTO departments (name) VALUES (?)");
        $stmt->execute([$name]);
        header("Location: index.php");
        exit;
    } else {
        $error = "Department name cannot be empty.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>BFDE - Add Department</title>
    <link rel="icon" href="logo.jpg" type="image/jpeg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="p-4 bg-light">
    <div class="container">
        <div class="card p-4 shadow">
            <div class="d-flex align-items-center mb-3">
                <img src="logo.jpg" alt="BFDE Logo" style="height: 30px; margin-right: 10px;">
                <h3>Add Department</h3>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label>Department Name</label>
                    <input type="text" name="name" class="form-control" required placeholder="Enter department name..." />
                </div>
                <button type="submit" class="btn btn-warning">➕ Add Department</button>
                <a href="index.php" class="btn btn-secondary">🔙 Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>