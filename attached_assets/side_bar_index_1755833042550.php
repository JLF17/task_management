<li id="user-<?php echo $emp['id']; ?>">
    <a href="index.php?employee_id=<?php echo $emp['id']; ?>" class="text-decoration-none">
        <?php echo htmlspecialchars($emp['name']); ?>
        <span class="badge status-badge <?php echo ($emp['is_online'] ?? false) ? 'bg-success' : 'bg-secondary'; ?>">
            ● <?php echo ($emp['is_online'] ?? false) ? 'Online' : 'Offline'; ?>
        </span>
    </a>
</li>
