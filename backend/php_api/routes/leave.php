<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../auth.php';

$db = Database::getInstance();
$currentUser = Auth::requireAuth();

if ($request_method === 'GET') {
    // Get leave requests
    if ($currentUser['role'] === ROLE_ADMIN || $currentUser['role'] === ROLE_CEO) {
        // Admin and CEO see all
        $requests = $db->find('leave_requests', [], ['sort' => ['created_at' => -1]]);
    } elseif ($currentUser['role'] === ROLE_MANAGER) {
        // Manager sees their department's pending requests
        $user = $db->findOne('users', ['_id' => new MongoDB\BSON\ObjectId($currentUser['user_id'])]);
        $requests = $db->find('leave_requests', [
            'department' => $user->department,
            'status' => LEAVE_PENDING
        ], ['sort' => ['created_at' => -1]]);
    } else {
        // Team member sees only their own
        $requests = $db->find('leave_requests', [
            'user_id' => $currentUser['user_id']
        ], ['sort' => ['created_at' => -1]]);
    }
    
    $result = array_map(function($req) {
        return [
            'id' => (string)$req->_id,
            'user_id' => $req->user_id,
            'user_name' => $req->user_name ?? '',
            'start_date' => $req->start_date,
            'end_date' => $req->end_date,
            'days' => $req->days,
            'reason' => $req->reason ?? '',
            'status' => $req->status,
            'comment' => $req->comment ?? '',
            'created_at' => isset($req->created_at) ? date('Y-m-d H:i:s', $req->created_at->toDateTime()->getTimestamp()) : ''
        ];
    }, $requests);
    
    echo json_encode($result);
} elseif ($request_method === 'POST') {
    // Create leave request
    $input = json_decode(file_get_contents('php://input'), true);
    
    $start_date = $input['start_date'] ?? '';
    $end_date = $input['end_date'] ?? '';
    $days = $input['days'] ?? 0;
    $reason = $input['reason'] ?? '';
    
    if (!$start_date || !$end_date || $days <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid input']);
        exit;
    }
    
    // Get user info
    $user = $db->findOne('users', ['_id' => new MongoDB\BSON\ObjectId($currentUser['user_id'])]);
    
    $requestId = $db->insertOne('leave_requests', [
        'user_id' => $currentUser['user_id'],
        'user_name' => $user->name,
        'department' => $user->department ?? null,
        'start_date' => $start_date,
        'end_date' => $end_date,
        'days' => (float)$days,
        'reason' => $reason,
        'status' => LEAVE_PENDING
    ]);
    
    echo json_encode([
        'id' => (string)$requestId,
        'status' => LEAVE_PENDING
    ]);
} elseif ($request_method === 'PUT' && isset($parts[1])) {
    // Approve/reject leave request
    $requestId = $parts[1];
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? ''; // approve or reject
    $comment = $input['comment'] ?? '';
    
    if (!in_array($action, ['approve', 'reject'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        exit;
    }
    
    // Check permissions
    if ($currentUser['role'] !== ROLE_MANAGER && $currentUser['role'] !== ROLE_CEO) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    
    $newStatus = $action === 'approve' ? LEAVE_APPROVED : LEAVE_REJECTED;
    
    // Get the request
    $request = $db->findOne('leave_requests', ['_id' => new MongoDB\BSON\ObjectId($requestId)]);
    
    if (!$request) {
        http_response_code(404);
        echo json_encode(['error' => 'Request not found']);
        exit;
    }
    
    // Update request
    $db->updateOne('leave_requests', 
        ['_id' => new MongoDB\BSON\ObjectId($requestId)],
        [
            'status' => $newStatus,
            'comment' => $comment,
            'decided_by' => $currentUser['user_id'],
            'decided_at' => new MongoDB\BSON\UTCDateTime()
        ]
    );
    
    // If approved, deduct from leave balance
    if ($newStatus === LEAVE_APPROVED) {
        $user = $db->findOne('users', ['_id' => new MongoDB\BSON\ObjectId($request->user_id)]);
        $newBalance = max(0, ($user->leave_balance ?? 20) - $request->days);
        $db->updateOne('users',
            ['_id' => new MongoDB\BSON\ObjectId($request->user_id)],
            ['leave_balance' => $newBalance]
        );
    }
    
    echo json_encode(['success' => true, 'status' => $newStatus]);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Route not found']);
}
