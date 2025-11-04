<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';

function out($s) { echo $s . PHP_EOL; }

try {
    $pdo = db_get_connection();
    out('Connected to DB');

    // Find a team member (role = 'team_member')
    $stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'team_member' LIMIT 1");
    $stmt->execute();
    $tm = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$tm) {
        out('No team_member user found. Try role names: team_member, manager, ceo, admin.');
        exit(1);
    }
    out('Found team member: ' . $tm['email'] . ' (id=' . $tm['id'] . ')');

    // Find that user's manager. Some installations don't store manager_id.
    $mgr = null;
    if (!empty($tm['manager_id'])) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$tm['manager_id']]);
        $mgr = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // If manager_id is not set or manager not found, try to locate a manager in the same department
    if (!$mgr) {
        if (!empty($tm['department'])) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(role) = 'manager' AND department = ? LIMIT 1");
            $stmt->execute([$tm['department']]);
            $mgr = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

    // If still not found, pick any manager in the system
    if (!$mgr) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(role) = 'manager' LIMIT 1");
        $stmt->execute();
        $mgr = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // As a last-resort fallback, use an admin or CEO as manager proxy
    if (!$mgr) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(role) IN ('ceo','admin') LIMIT 1");
        $stmt->execute();
        $mgr = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$mgr) {
        out('Manager not found for the team member; no manager/ceo/admin users exist. Aborting.');
        exit(1);
    }
    out('Found manager: ' . $mgr['email'] . ' (id=' . $mgr['id'] . ')');

    // Find CEO
    $stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'ceo' LIMIT 1");
    $stmt->execute();
    $ceo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ceo) {
        out('No CEO user found.');
        exit(1);
    }
    out('Found CEO: ' . $ceo['email'] . ' (id=' . $ceo['id'] . ')');

    // Insert a leave_request for the team member (use PHP dates for cross-DB compatibility)
    $start = date('Y-m-d');
    $end = date('Y-m-d', strtotime('+1 day'));
    $createdAt = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare('INSERT INTO leave_requests (user_id, start_date, end_date, reason, status, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$tm['id'], $start, $end, 'Automated test leave', 'pending', $createdAt]);
    $lrid = $pdo->lastInsertId();
    out('Inserted leave_request id=' . $lrid);

    // Send notification to manager through mailer helper
    $subject = 'New Leave Request';
    $body = "User {$tm['email']} has requested leave (id={$lrid}). Please review.";
    $res = send_notification($mgr['email'], $subject, $body);
    out('Notification to manager result: ' . json_encode($res));

    // Simulate manager approving the request and notify CEO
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
