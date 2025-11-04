<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/mailer.php';

auth_require_login();
$user = auth_user();
$pdo = db_get_connection();

if (!role_can_approve_leave($user['role'])) {
	http_response_code(403);
	echo 'Forbidden';
	exit;
}

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$reqId = (int)($_POST['id'] ?? 0);
	$action = $_POST['action'] ?? '';
	$note = trim((string)($_POST['note'] ?? ''));
	if ($reqId && in_array($action, ['approve','reject'], true)) {
		$stmt = $pdo->prepare('SELECT lr.*, u.email, u.name, u.role AS requester_role, u.department FROM leave_requests lr JOIN users u ON lr.user_id = u.id WHERE lr.id = ? FOR UPDATE');
		try {
			$pdo->beginTransaction();
			$stmt->execute([$reqId]);
			$lr = $stmt->fetch();
			if ($lr && $lr['status'] === LEAVE_PENDING) {
				$canAct = false;
				if ($user['role'] === ROLE_MANAGER && $lr['requester_role'] === ROLE_TEAM_MEMBER && $user['department'] === $lr['department']) { $canAct = true; }
				if ($user['role'] === ROLE_CEO && $lr['requester_role'] === ROLE_MANAGER) { $canAct = true; }
				if (!$canAct) {
					$err = 'You cannot act on this request.';
				} else {
					$newStatus = $action === 'approve' ? LEAVE_APPROVED : LEAVE_REJECTED;
					$upd = $pdo->prepare('UPDATE leave_requests SET status=?, decided_by=?, decided_at=NOW(), comment=? WHERE id=?');
					$upd->execute([$newStatus, $user['id'], $note !== '' ? $note : null, $reqId]);
					if ($newStatus === LEAVE_APPROVED) {
						$deduct = $pdo->prepare('UPDATE users SET leave_balance = GREATEST(leave_balance - ?, 0) WHERE id = ?');
						$deduct->execute([(float)$lr['days'], (int)$lr['user_id']]);
					}
					$subject = $newStatus === LEAVE_APPROVED ? 'Leave Accepted' : 'Leave Rejected';
					$body = 'Your leave request from ' . $lr['start_date'] . ' to ' . $lr['end_date'] . ' has been ' . strtolower($newStatus) . '.';
					if ($note !== '') { $body .= "\n\nNote: " . $note; }
					send_notification($lr['email'], $subject, $body);
					// If a manager approves a team member's request, also notify the CEO
					if ($newStatus === LEAVE_APPROVED && $user['role'] === ROLE_MANAGER && $lr['requester_role'] === ROLE_TEAM_MEMBER) {
						$ceoStmt = $pdo->prepare('SELECT email FROM users WHERE role = ? LIMIT 1');
						$ceoStmt->execute([ROLE_CEO]);
						if ($ceo = $ceoStmt->fetch()) {
							$ceoSubject = 'Team Member Leave Approved - Pending Notification';
							$ceoBody = $lr['name'] . "'s leave from " . $lr['start_date'] . " to " . $lr['end_date'] . " (" . $lr['days'] . " days) has been approved by their manager.";
							send_notification($ceo['email'], $ceoSubject, $ceoBody);
						}
					}
					$msg = 'Request updated.';
				}
			} else {
				$err = 'Invalid request';
			}
			$pdo->commit();
		} catch (Throwable $e) {
			if ($pdo->inTransaction()) { $pdo->rollBack(); }
			$err = 'Update failed: ' . $e->getMessage();
		}
	}
}

render_header('Leave Requests');
?>
<div class="card">
	<h1>Leave Requests</h1>
	<?php if ($msg): ?><div style="color:#065f46;<?= '' ?>"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
	<?php if ($err): ?><div style="color:#b91c1c;<?= '' ?>"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
	<table>
		<tr><th>Employee</th><th>Role</th><th>Dept</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status</th><th>Actions</th></tr>
		<?php
			if ($user['role'] === ROLE_MANAGER) {
				$q = $pdo->prepare("SELECT lr.*, u.name, u.role AS requester_role, u.department FROM leave_requests lr JOIN users u ON lr.user_id = u.id WHERE u.role = ? AND u.department = ? AND lr.status = 'PENDING' ORDER BY lr.created_at DESC");
				$q->execute([ROLE_TEAM_MEMBER, $user['department']]);
				$rows = $q->fetchAll();
			} else { // CEO
				$q = $pdo->prepare("SELECT lr.*, u.name, u.role AS requester_role, u.department FROM leave_requests lr JOIN users u ON lr.user_id = u.id WHERE u.role = ? AND lr.status = 'PENDING' ORDER BY lr.created_at DESC");
				$q->execute([ROLE_MANAGER]);
				$rows = $q->fetchAll();
			}
			foreach ($rows as $r) {
				echo '<tr>';
				echo '<td>'.htmlspecialchars($r['name']).'</td>';
				echo '<td>'.htmlspecialchars($r['requester_role']).'</td>';
				echo '<td>'.htmlspecialchars($r['department']).'</td>';
				echo '<td>'.htmlspecialchars($r['start_date']).' → '.htmlspecialchars($r['end_date']).'</td>';
				echo '<td>'.htmlspecialchars(number_format((float)$r['days'],1)).'</td>';
				echo '<td>'.htmlspecialchars((string)$r['reason']).'</td>';
				echo '<td>'.htmlspecialchars($r['status']).'</td>';
				echo '<td class="actions">';
				if ($r['status'] === LEAVE_PENDING) {
					echo '<form method="post" style="display:inline">';
					echo '<input type="hidden" name="id" value="'.(int)$r['id'].'">';
					echo '<div style="margin-bottom:6px;">';
					echo '<label style="display:block;margin-bottom:4px;">Note (optional)</label>';
					echo '<textarea name="note" rows="2" cols="28" placeholder="Add a reason or note..." style="resize:vertical;"></textarea>';
					echo '</div>';
					echo '<button name="action" value="approve" type="submit">Accept</button> ';
					echo '<button class="secondary" name="action" value="reject" type="submit">Decline</button>';
					echo '</form>';
				}
				echo '</td>';
				echo '</tr>';
			}
		?>
	</table>
</div>
<?php render_footer(); ?>
