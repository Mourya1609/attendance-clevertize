<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/mailer.php';

auth_require_login();
$user = auth_user();
$pdo = db_get_connection();

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_leave') {
	if (!role_can_request_leave($user['role'])) {
		$err = 'You are not allowed to request leave';
	} else {
		$name = trim($_POST['name'] ?? '');
		$days = (float)($_POST['days'] ?? 0);
		$start = $_POST['start_date'] ?? '';
		$end = $_POST['end_date'] ?? '';
		$reason = trim($_POST['reason'] ?? '');
		if ($name === '' || $days <= 0 || !$start || !$end) {
			$err = 'Please fill all fields correctly';
		} else {
			$ins = $pdo->prepare('INSERT INTO leave_requests (user_id, start_date, end_date, days, reason) VALUES (?,?,?,?,?)');
			$ins->execute([$user['id'], $start, $end, $days, $reason]);
			// Routing & notifications
			$subject = 'New Leave Request';
			$body = $user['name'] . " requested leave from $start to $end ($days days). Reason: " . ($reason ?: 'N/A');
			if ($user['role'] === ROLE_TEAM_MEMBER) {
				// Notify dept manager + CEO (from requester email)
				$mgrStmt = $pdo->prepare('SELECT email FROM users WHERE role = ? AND department = ? LIMIT 1');
				$mgrStmt->execute([ROLE_MANAGER, $user['department']]);
				$mgr = $mgrStmt->fetch();
				if ($mgr) { send_notification($mgr['email'], $subject, $body, $user['email']); }
				$ceoStmt = $pdo->prepare('SELECT email FROM users WHERE role = ? LIMIT 1');
				$ceoStmt->execute([ROLE_CEO]);
				if ($ceo = $ceoStmt->fetch()) { send_notification($ceo['email'], $subject, $body, $user['email']); }
			} else if ($user['role'] === ROLE_MANAGER) {
				$ceoStmt = $pdo->prepare('SELECT email FROM users WHERE role = ? LIMIT 1');
				$ceoStmt->execute([ROLE_CEO]);
				if ($ceo = $ceoStmt->fetch()) { send_notification($ceo['email'], $subject, $body, $user['email']); }
			}
			$msg = 'Leave request submitted.';
		}
	}
}

render_header('Dashboard');
?>
<div class="card">
	<h1>Welcome, <?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['role']) ?><?= $user['department'] ? ' - '.htmlspecialchars($user['department']) : '' ?>)</h1>
</div>

<?php if ($user['role'] !== ROLE_CEO): ?>
<div class="card">
	<h2>Leave Bank</h2>
	<p>Available leave balance: <strong><?= htmlspecialchars(number_format((float)$user['leave_balance'], 1)) ?></strong> days</p>
</div>
<?php endif; ?>

<?php if (role_can_request_leave($user['role'])): ?>
<div class="card">
	<h2>Leave Request Form</h2>
	<p style="color:#6b7280; font-size:14px;">Team Members → Manager (same department) + CEO notified. Managers → CEO notified.</p>
	<?php if ($msg): ?><div style="color:#065f46;<?= '' ?>"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
	<?php if ($err): ?><div style="color:#b91c1c;<?= '' ?>"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
	<form method="post">
		<input type="hidden" name="action" value="request_leave">
		<label>Name</label>
		<input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
		<label>Number of leave days</label>
		<input type="number" step="0.5" name="days" min="0.5" required>
		<label>Date range</label>
		<div style="display:flex;gap:8px;">
			<input type="date" name="start_date" required>
			<input type="date" name="end_date" required>
		</div>
		<label>Reason</label>
		<input type="text" name="reason" placeholder="Reason for leave">
		<div style="margin-top:12px;" class="actions">
			<button type="submit">Submit</button>
		</div>
	</form>
</div>
<?php endif; ?>

<?php if ($user['role'] === ROLE_CEO): ?>
<div class="card">
	<h2>Leave Bank - All Employees</h2>
	<table>
		<tr><th>Name</th><th>Email</th><th>Role</th><th>Dept</th><th>Leave Balance</th></tr>
		<?php
			$rows = $pdo->query('SELECT name,email,role,department,leave_balance FROM users ORDER BY role, department, name')->fetchAll();
			foreach ($rows as $r) {
				echo '<tr><td>'.htmlspecialchars($r['name']).'</td><td>'.htmlspecialchars($r['email']).'</td><td>'.htmlspecialchars($r['role']).'</td><td>'.htmlspecialchars((string)$r['department']).'</td><td>'.htmlspecialchars(number_format((float)$r['leave_balance'],1)).'</td></tr>';
			}
		?>
	</table>
</div>
<?php endif; ?>

<?php // Self leave requests listing ?>
<div class="card">
    <h2>My Leave Requests</h2>
    <table>
        <tr><th>Dates</th><th>Days</th><th>Reason</th><th>Status</th><th>Approver Note</th><th>Updated</th></tr>
		<?php
			$st = $pdo->prepare('SELECT start_date,end_date,days,reason,status,comment,COALESCE(decided_at, created_at) AS updated_at FROM leave_requests WHERE user_id = ? ORDER BY created_at DESC');
			$st->execute([$user['id']]);
			foreach ($st->fetchAll() as $r) {
				echo '<tr>';
				echo '<td>'.htmlspecialchars($r['start_date']).' → '.htmlspecialchars($r['end_date']).'</td>';
				echo '<td>'.htmlspecialchars(number_format((float)$r['days'],1)).'</td>';
				echo '<td>'.htmlspecialchars((string)$r['reason']).'</td>';
				echo '<td>'.htmlspecialchars($r['status']).'</td>';
				echo '<td>'.htmlspecialchars((string)($r['comment'] ?? '')).'</td>';
				echo '<td>'.htmlspecialchars($r['updated_at']).'</td>';
				echo '</tr>';
			}
		?>
	</table>
</div>

<?php render_footer(); ?>
