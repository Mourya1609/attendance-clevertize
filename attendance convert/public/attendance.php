<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

auth_require_login();
$user = auth_user();
$pdo = db_get_connection();

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'present') {
	$today = date('Y-m-d');
	// Do not allow marking present if on approved leave today
	$leaveStmt = $pdo->prepare("SELECT 1 FROM leave_requests WHERE user_id = ? AND status = 'APPROVED' AND start_date <= ? AND end_date >= ? LIMIT 1");
	$leaveStmt->execute([$user['id'], $today, $today]);
	$onLeave = (bool)$leaveStmt->fetchColumn();
	if ($onLeave) {
		$err = 'Cannot mark present while on approved leave today.';
	} else {
		$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
		try {
			if ($driver === 'mysql') {
				$ins = $pdo->prepare("INSERT INTO attendance (user_id, att_date, status) VALUES (?, ?, 'PRESENT') ON DUPLICATE KEY UPDATE status = VALUES(status)");
				$ins->execute([$user['id'], $today]);
			} else {
				$ins = $pdo->prepare("INSERT INTO attendance (user_id, att_date, status) VALUES (?, ?, 'PRESENT') ON CONFLICT(user_id, att_date) DO UPDATE SET status=excluded.status");
				$ins->execute([$user['id'], $today]);
			}
			$msg = 'Marked present for ' . $today;
		} catch (Throwable $e) {
			$err = 'Unable to mark present';
		}
	}
}

render_header('Attendance');
?>
<div class="card">
	<h1>Attendance</h1>
	<?php if ($msg): ?><div style="color:#065f46;"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
	<?php if ($err): ?><div style="color:#b91c1c;"><?= htmlspecialchars($err) ?></div><?php endif; ?>
	<form method="post">
		<input type="hidden" name="action" value="present">
		<button type="submit">Mark Present Today</button>
	</form>
</div>
<div class="card">
	<h2>Attendance Records</h2>

	<?php
	// Determine selected date (GET param). Default to today.
	$selectedDate = $_GET['date'] ?? '';
	try {
		if ($selectedDate) {
			// validate date
			$d = new DateTime($selectedDate);
			$selectedDate = $d->format('Y-m-d');
		} else {
			$selectedDate = date('Y-m-d');
		}
	} catch (Throwable $e) {
		$selectedDate = date('Y-m-d');
	}

	// Auto-apply attendance rules for the selected date
	(function(PDO $pdo, string $date) {
		$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
		$today = (new DateTime('today'))->format('Y-m-d');
		$now = new DateTime();
		$shouldMarkAbsences = false;
		if ($date < $today) {
			$shouldMarkAbsences = true;
		} elseif ($date === $today) {
			$cutoff = new DateTime(date('Y-m-d') . ' 11:00:00');
			$shouldMarkAbsences = $now >= $cutoff;
		}

		// Upsert ON_LEAVE for users with approved leave covering the date
		if ($driver === 'mysql') {
			$pdo->prepare(
				"INSERT INTO attendance (user_id, att_date, status)
				 SELECT lr.user_id, ?, 'ON_LEAVE'
				 FROM leave_requests lr
				 WHERE lr.status='APPROVED' AND lr.start_date <= ? AND lr.end_date >= ?
				 ON DUPLICATE KEY UPDATE status=VALUES(status)"
			)->execute([$date, $date, $date]);
		} else {
			$pdo->prepare(
				"INSERT INTO attendance (user_id, att_date, status)
				 SELECT lr.user_id, ?, 'ON_LEAVE'
				 FROM leave_requests lr
				 WHERE lr.status='APPROVED' AND lr.start_date <= ? AND lr.end_date >= ?
				 ON CONFLICT(user_id, att_date) DO UPDATE SET status=excluded.status"
			)->execute([$date, $date, $date]);
		}

		// Insert ABSENT for users without attendance and not on leave when applicable
		if ($shouldMarkAbsences) {
			if ($driver === 'mysql') {
				$pdo->prepare(
					"INSERT INTO attendance (user_id, att_date, status)
					 SELECT u.id, ?, 'ABSENT'
					 FROM users u
					 LEFT JOIN attendance a ON a.user_id = u.id AND a.att_date = ?
					 LEFT JOIN leave_requests lr ON lr.user_id = u.id AND lr.status='APPROVED' AND lr.start_date <= ? AND lr.end_date >= ?
					 WHERE a.id IS NULL AND lr.id IS NULL"
				)->execute([$date, $date, $date, $date]);
			} else {
				$pdo->prepare(
					"INSERT INTO attendance (user_id, att_date, status)
					 SELECT u.id, ?, 'ABSENT'
					 FROM users u
					 LEFT JOIN attendance a ON a.user_id = u.id AND a.att_date = ?
					 LEFT JOIN leave_requests lr ON lr.user_id = u.id AND lr.status='APPROVED' AND lr.start_date <= ? AND lr.end_date >= ?
					 WHERE a.id IS NULL AND lr.id IS NULL"
				)->execute([$date, $date, $date, $date]);
			}
		}
	})($pdo, $selectedDate);
	?>

	<form method="get" style="margin-bottom:12px; display:flex; gap:8px; align-items:center;">
		<label for="date">Select date:</label>
		<input type="date" id="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
		<button type="submit">View</button>
		<a href="/attendance.php" style="margin-left:8px;">Today</a>
	</form>

	<?php
		$st = $pdo->prepare('SELECT a.att_date, a.status, u.name FROM attendance a JOIN users u ON a.user_id = u.id WHERE a.att_date = ? ORDER BY u.name');
		$st->execute([$selectedDate]);
		$rows = $st->fetchAll();
	?>

	<?php if (count($rows) === 0): ?>
		<p style="color:#6b7280;">No attendance records for <?= htmlspecialchars($selectedDate) ?>.</p>
	<?php else: ?>
	<table>
		<tr><th>Name</th><th>Date</th><th>Status</th></tr>
		<?php
			foreach ($rows as $r) {
				echo '<tr><td>'.htmlspecialchars($r['name']).'</td><td>'.htmlspecialchars($r['att_date']).'</td><td>'.htmlspecialchars($r['status']).'</td></tr>';
			}
		?>
	</table>
	<?php endif; ?>
</div>
<?php render_footer(); ?>
