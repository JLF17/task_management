<?php
// Simple PHP router for the TaskFlow application
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove leading slash
$uri = ltrim($uri, '/');

// If no URI or accessing root, serve index.php
if (empty($uri) || $uri === 'index.php') {
    require_once 'public/index.php';
    return;
}

// Route to specific PHP files
$routes = [
    'login' => 'public/login.php',
    'login.php' => 'public/login.php',
    'logout' => 'public/logout.php', 
    'logout.php' => 'public/logout.php',
    'tasks' => 'public/tasks.php',
    'tasks.php' => 'public/tasks.php',
    'addDepartment' => 'public/addDepartment.php',
    'addDepartment.php' => 'public/addDepartment.php',
    'addEmployee' => 'public/addEmployee.php',
    'addEmployee.php' => 'public/addEmployee.php',
];

// Check if route exists
if (array_key_exists($uri, $routes)) {
    if (file_exists($routes[$uri])) {
        require_once $routes[$uri];
        return;
    }
}

// Serve static files from public directory if they exist
$file_path = 'public/' . $uri;
if (file_exists($file_path) && is_file($file_path)) {
    $extension = pathinfo($file_path, PATHINFO_EXTENSION);
    
    // Set appropriate content type
    $content_types = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
    ];
    
    if (isset($content_types[$extension])) {
        header('Content-Type: ' . $content_types[$extension]);
    }
    
    readfile($file_path);
    return;
}

// If no route matches, show 404 or redirect to login
http_response_code(404);
echo '<!DOCTYPE html>
<html>
<head><title>Page Not Found</title></head>
<body>
<div style="text-align: center; margin-top: 50px;">
<h1>Page Not Found</h1>
<p><a href="/login">Go to Login</a></p>
</div>
</body>
</html>';
?>