<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../auth.php';

$db = Database::getInstance();

if ($request_method === 'POST' && $parts[1] === 'login') {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    
    if (!$email || !$password) {
        http_response_code(400);
        echo json_encode(['error' => 'Email and password required']);
        exit;
    }
    
    $user = $db->findOne('users', ['email' => $email]);
    
    if (!$user || !Auth::verifyPassword($password, $user->password_hash)) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        exit;
    }
    
    $token = Auth::generateToken(
        (string)$user->_id,
        $user->email,
        $user->role
    );
    
    echo json_encode([
        'token' => $token,
        'user' => [
            'id' => (string)$user->_id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'department' => $user->department ?? null,
            'leave_balance' => $user->leave_balance ?? 20
        ]
    ]);
} elseif ($request_method === 'GET' && $parts[1] === 'me') {
    $currentUser = Auth::requireAuth();
    
    $user = $db->findOne('users', ['_id' => new MongoDB\BSON\ObjectId($currentUser['user_id'])]);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
        exit;
    }
    
    echo json_encode([
        'id' => (string)$user->_id,
        'name' => $user->name,
        'email' => $user->email,
        'role' => $user->role,
        'department' => $user->department ?? null,
        'leave_balance' => $user->leave_balance ?? 20
    ]);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Route not found']);
}
