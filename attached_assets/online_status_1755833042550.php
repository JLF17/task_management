<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

// Fetch employees with last_activity within last 5 minutes = online
$stmt = $pdo->query("SELECT id, name, department_id, 
    CASE 
        WHEN last_activity IS NOT NULL 
         AND last_activity > (NOW() - INTERVAL 5 MINUTE) 
        THEN 1 ELSE 0 
    END AS is_online
    FROM users");

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
