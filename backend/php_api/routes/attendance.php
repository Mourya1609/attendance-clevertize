<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../auth.php';

$db = Database::getInstance();
$currentUser = Auth::requireAuth();

if ($request_method === 'GET') {
    // Get attendance records
    $date = $_GET['date'] ?? date('Y-m-d');
    
    if ($currentUser['role'] === ROLE_ADMIN || $currentUser['role'] === ROLE_MANAGER || $currentUser['role'] === ROLE_CEO) {
        // Show all attendance for this date
        $records = $db->find('attendance', ['att_date' => $date], ['sort' => ['created_at' => -1]]);
    } else {
        // Show only own attendance
        $records = $db->find('attendance', [
            'user_id' => $currentUser['user_id'],
            'att_date' => $date
        ], ['sort' => ['created_at' => -1]]);
    }
    
    $result = array_map(function($rec) {
        return [
            'id' => (string)$rec->_id,
            'user_id' => $rec->user_id,
            'user_name' => $rec->user_name ?? '',
            'att_date' => $rec->att_date,
            'status' => $rec->status,
            'created_at' => isset($rec->created_at) ? date('Y-m-d H:i:s', $rec->created_at->toDateTime()->getTimestamp()) : ''
        ];
    }, $records);
    
    echo json_encode($result);
} elseif ($request_method === 'POST') {
    // Mark attendance
    $input = json_decode(file_get_contents('php://input'), true);
    $date = $input['date'] ?? date('Y-m-d');
    $status = $input['status'] ?? 'PRESENT';
    
    // Get user info
    $user = $db->findOne('users', ['_id' => new MongoDB\BSON\ObjectId($currentUser['user_id'])]);
    
    // Check if already marked
    $existing = $db->findOne('attendance', [
        'user_id' => $currentUser['user_id'],
        'att_date' => $date
    ]);
    
    if ($existing) {
        // Update existing
        $db->updateOne('attendance',
            ['_id' => $existing->_id],
            ['status' => $status]
        );
        echo json_encode(['id' => (string)$existing->_id, 'updated' => true]);
    } else {
        // Insert new
        $id = $db->insertOne('attendance', [
            'user_id' => $currentUser['user_id'],
            'user_name' => $user->name,
            'att_date' => $date,
            'status' => $status
        ]);
        echo json_encode(['id' => (string)$id, 'created' => true]);
    }
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Route not found']);
}
