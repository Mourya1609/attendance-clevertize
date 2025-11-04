<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database
$db = Database::getInstance();

// Simple router
$request_uri = $_SERVER['REQUEST_URI'];
$request_method = $_SERVER['REQUEST_METHOD'];

// Parse route
$path = parse_url($request_uri, PHP_URL_PATH);
$path = str_replace('/api/php/', '', $path);
$parts = explode('/', trim($path, '/'));

// Route handling
try {
    switch ($parts[0]) {
        case 'auth':
            require_once __DIR__ . '/routes/auth.php';
            break;
        case 'users':
            require_once __DIR__ . '/routes/users.php';
            break;
        case 'leave':
            require_once __DIR__ . '/routes/leave.php';
            break;
        case 'attendance':
            require_once __DIR__ . '/routes/attendance.php';
            break;
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Route not found']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
