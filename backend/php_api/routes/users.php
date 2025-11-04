<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../auth.php';

$db = Database::getInstance();
$currentUser = Auth::requireAuth();

if ($request_method === 'GET') {
    // Only admin can view all users
    if ($currentUser['role'] !== ROLE_ADMIN && $currentUser['role'] !== ROLE_CEO) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    
    $users = $db->find('users', [], ['sort' => ['role' => 1, 'name' => 1]]);
    
    $result = array_map(function($user) {
        return [
            'id' => (string)$user->_id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'department' => $user->department ?? null,
            'employment_type' => $user->employment_type ?? null,
            'leave_balance' => $user->leave_balance ?? 20
        ];
    }, $users);
    
    echo json_encode($result);
} elseif ($request_method === 'POST') {
    // Only admin can create users
    if ($currentUser['role'] !== ROLE_ADMIN) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $name = $input['name'] ?? '';
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    $role = $input['role'] ?? ROLE_TEAM_MEMBER;
    $department = $input['department'] ?? null;
    $employment_type = $input['employment_type'] ?? null;
    $leave_balance = $input['leave_balance'] ?? 20;
    
    if (!$name || !$email || !$password) {
        http_response_code(400);
        echo json_encode(['error' => 'Name, email, and password required']);
        exit;
    }
    
    // Check if user exists
    $existing = $db->findOne('users', ['email' => $email]);
    if ($existing) {
        http_response_code(400);
        echo json_encode(['error' => 'Email already exists']);
        exit;
    }
    
    $userId = $db->insertOne('users', [
        'name' => $name,
        'email' => $email,
        'password_hash' => Auth::hashPassword($password),
        'role' => $role,
        'department' => $department,
        'employment_type' => $employment_type,
        'leave_balance' => (float)$leave_balance
    ]);
    
    echo json_encode([
        'id' => (string)$userId,
        'name' => $name,
        'email' => $email,
        'role' => $role
    ]);
} elseif ($request_method === 'DELETE' && isset($parts[1])) {
    // Only admin can delete users
    if ($currentUser['role'] !== ROLE_ADMIN) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    
    $userId = $parts[1];
    $db->deleteOne('users', ['_id' => new MongoDB\BSON\ObjectId($userId)]);
    
    echo json_encode(['success' => true]);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Route not found']);
}
