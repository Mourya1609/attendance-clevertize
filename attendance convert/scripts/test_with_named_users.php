<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';

function out($s) { echo $s . PHP_EOL; }

try {
    $pdo = db_get_connection();
    out('Connected to DB');

    // Lookup functions (case-insensitive)
    $findUserByName = function(PDO $pdo, array $parts, ?string $role = null) {
        // Build WHERE clauses for name parts
        $conds = [];
        $params = [];
        foreach ($parts as $p) {
            $conds[] = "LOWER(name) LIKE ?";
            $params[] = '%' . strtolower($p) . '%';
        }
        $where = implode(' AND ', $conds);
        if ($role) {
            $where .= " AND LOWER(role) = ?";
            $params[] = strtolower($role);
        }
        $sql = "SELECT * FROM users WHERE $where LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    };

    // Desired people
    $teamName = ['mohit'];
    $managerName = ['mourya','pratap'];
    $ceoName = ['sagar'];

    $tm = $findUserByName($pdo, $teamName, 'team_member');
    if (!$tm) {
        // Try without role restriction
        $tm = $findUserByName($pdo, $teamName, null);
    }
    if (!$tm) {
        out('Team member "Mohit" not found. Aborting.');
        exit(1);
    }
    out('Found team member: ' . $tm['name'] . ' <' . $tm['email'] . '> (id=' . $tm['id'] . ')');

    $mgr = $findUserByName($pdo, $managerName, 'manager');
    if (!$mgr) { $mgr = $findUserByName($pdo, $managerName, null); }
    if (!$mgr) {
        out('Manager "Mourya Pratap" not found. Aborting.');
        exit(1);
    }
    out('Found manager: ' . $mgr['name'] . ' <' . $mgr['email'] . '> (id=' . $mgr['id'] . ')');

    $ceo = $findUserByName($pdo, $ceoName, 'ceo');
    if (!$ceo) { $ceo = $findUserByName($pdo, $ceoName, null); }
    if (!$ceo) {
        out('CEO "Sagar" not found. Aborting.');
        exit(1);
    }
    out('Found CEO: ' . $ceo['name'] . ' <' . $ceo['email'] . '> (id=' . $ceo['id'] . ')');

    // Insert leave request for Mohit
    $start = date('Y-m-d');
    $end = date('Y-m-d', strtotime('+1 day'));
    $createdAt = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare('INSERT INTO leave_requests (user_id, start_date, end_date, reason, status, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$tm['id'], $start, $end, 'Mailer test leave', 'pending', $createdAt]);
    $lrid = $pdo->lastInsertId();
    out('Inserted leave_request id=' . $lrid);

    // Notify manager
    $subject = 'New Leave Request';
    $body = "User {$tm['email']} has requested leave (id={$lrid}). Please review.";
    $res = send_notification($mgr['email'], $subject, $body, $tm['email']);
    out('Notification to manager result: ' . json_encode($res));

    // Simulate manager approval
    $pdo->prepare('UPDATE leave_requests SET status = ? WHERE id = ?')->execute(['approved', $lrid]);
    out('Manager approved leave_request');

    $res2 = send_notification($ceo['email'], 'Team Member Leave Approved', "Leave request {$lrid} for {$tm['email']} was approved by manager {$mgr['email']}.");
    out('Notification to CEO result: ' . json_encode($res2));

    // Print last 10 notifications
    $stmt = $pdo->prepare('SELECT * FROM notifications ORDER BY id DESC LIMIT 10');
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    out('Last notifications:');
    foreach ($rows as $r) {
        out(json_encode($r));
    }

} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

out('Done');
