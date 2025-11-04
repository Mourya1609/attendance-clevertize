<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/config.php';

auth_require_login();
$user = auth_user();
if (!role_is_admin($user['role'])) {
	http_response_code(403);
	echo 'Forbidden';
	exit;
}
$pdo = db_get_connection();

$msg = '';
$err = '';
$editUser = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? 'create';
	switch ($action) {
		case 'create':
			$name = trim($_POST['name'] ?? '');
			$email = trim($_POST['email'] ?? '');
			$password = $_POST['password'] ?? '';
			$role = $_POST['role'] ?? ROLE_TEAM_MEMBER;
			$department = $_POST['department'] ?: null;
			$employmentType = $_POST['employment_type'] ?? null; // FULL_TIME | PART_TIME | PROBATION | null
			$balance = (float)($_POST['leave_balance'] ?? 20);
			// Auto-grant benefits based on employment type
			if ($employmentType === 'FULL_TIME') { $balance += 1.5; }
			elseif (in_array($employmentType, ['PART_TIME','PROBATION'], true)) { $balance += 1.0; }
			if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $password && in_array($role, [ROLE_TEAM_MEMBER, ROLE_MANAGER, ROLE_CEO, ROLE_ADMIN], true)) {
				try {
					$hash = password_hash($password, PASSWORD_BCRYPT);
					$ins = $pdo->prepare('INSERT INTO users (name,email,password_hash,role,department,employment_type,leave_balance) VALUES (?,?,?,?,?,?,?)');
					$ins->execute([$name,$email,$hash,$role,$department,$employmentType,$balance]);
					$msg = 'User added.';
				} catch (Throwable $e) {
					$err = 'Failed: ' . $e->getMessage();
				}
			} else {
				$err = 'Invalid input';
			}
			break;
		case 'delete':
			$id = (int)($_POST['id'] ?? 0);
			if ($id) {
				$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
				$msg = 'User deleted.';
			}
			break;
		case 'edit_load':
			$id = (int)($_POST['id'] ?? 0);
			if ($id) {
				$st = $pdo->prepare('SELECT id,name,email,role,department,employment_type,leave_balance FROM users WHERE id=?');
				$st->execute([$id]);
				$editUser = $st->fetch();
				if (!$editUser) { $err = 'User not found'; }
			}
			break;
		case 'update':
			$id = (int)($_POST['id'] ?? 0);
			$name = trim($_POST['name'] ?? '');
			$email = trim($_POST['email'] ?? '');
			$password = $_POST['password'] ?? '';
			$role = $_POST['role'] ?? ROLE_TEAM_MEMBER;
			$department = $_POST['department'] ?: null;
			$employmentType = $_POST['employment_type'] ?? null;
			$balance = (float)($_POST['leave_balance'] ?? 0);
			if ($id && $name && filter_var($email, FILTER_VALIDATE_EMAIL) && in_array($role, [ROLE_TEAM_MEMBER, ROLE_MANAGER, ROLE_CEO, ROLE_ADMIN], true)) {
				try {
					if ($password !== '') {
						$hash = password_hash($password, PASSWORD_BCRYPT);
						$upd = $pdo->prepare('UPDATE users SET name=?, email=?, password_hash=?, role=?, department=?, employment_type=?, leave_balance=? WHERE id=?');
						$upd->execute([$name,$email,$hash,$role,$department,$employmentType,$balance,$id]);
					} else {
						$upd = $pdo->prepare('UPDATE users SET name=?, email=?, role=?, department=?, employment_type=?, leave_balance=? WHERE id=?');
						$upd->execute([$name,$email,$role,$department,$employmentType,$balance,$id]);
					}
					$msg = 'User updated.';
				} catch (Throwable $e) {
					$err = 'Failed: ' . $e->getMessage();
				}
			} else {
				$err = 'Invalid input';
			}
			break;
		default:
			$err = 'Invalid action';
	}
}

render_header('Admin');
?>
<div class="card">
	<h1>Add Member</h1>
	<?php if ($msg): ?><div style="color:#065f46;<?= '' ?>"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
	<?php if ($err): ?><div style="color:#b91c1c;<?= '' ?>"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
	<form method="post">
		<input type="hidden" name="action" value="create">
		<label>Name</label>
		<input name="name" required>
		<label>Email</label>
		<input type="email" name="email" required>
		<label>Password</label>
		<input type="password" name="password" required>
		<label>Role</label>
		<select name="role">
			<option value="<?= ROLE_TEAM_MEMBER ?>">Team Member</option>
			<option value="<?= ROLE_MANAGER ?>">Manager</option>
			<option value="<?= ROLE_CEO ?>">CEO</option>
			<option value="<?= ROLE_ADMIN ?>">Admin</option>
		</select>
		<label>Employment Type</label>
		<select name="employment_type">
			<option value="">None</option>
			<option value="FULL_TIME">Full-time</option>
			<option value="PART_TIME">Part-time</option>
			<option value="PROBATION">Probation</option>
		</select>
		<label>Department (for Manager/Team Member)</label>
		<select name="department">
			<option value="">None</option>
			<?php foreach (all_departments() as $d): ?>
				<option value="<?= $d ?>"><?= $d ?></option>
			<?php endforeach; ?>
		</select>
		<label>Leave Balance</label>
		<input type="number" step="0.5" name="leave_balance" min="0" value="20">
		<div style="margin-top:12px;"><button type="submit">Add User</button></div>
	</form>
</div>

<?php if ($editUser): ?>
<div class="card">
	<h2>Edit User</h2>
	<form method="post">
		<input type="hidden" name="action" value="update">
		<input type="hidden" name="id" value="<?= (int)$editUser['id'] ?>">
		<label>Name</label>
		<input name="name" value="<?= htmlspecialchars($editUser['name']) ?>" required>
		<label>Email</label>
		<input type="email" name="email" value="<?= htmlspecialchars($editUser['email']) ?>" required>
		<label>Password (leave blank to keep unchanged)</label>
		<input type="password" name="password" value="">
		<label>Role</label>
		<select name="role">
			<option value="<?= ROLE_TEAM_MEMBER ?>" <?= $editUser['role']===ROLE_TEAM_MEMBER?'selected':'' ?>>Team Member</option>
			<option value="<?= ROLE_MANAGER ?>" <?= $editUser['role']===ROLE_MANAGER?'selected':'' ?>>Manager</option>
			<option value="<?= ROLE_CEO ?>" <?= $editUser['role']===ROLE_CEO?'selected':'' ?>>CEO</option>
			<option value="<?= ROLE_ADMIN ?>" <?= $editUser['role']===ROLE_ADMIN?'selected':'' ?>>Admin</option>
		</select>
	<label>Employment Type</label>
	<select name="employment_type">
		<option value="" <?= empty($editUser['employment_type'])?'selected':'' ?>>None</option>
		<option value="FULL_TIME" <?= ($editUser['employment_type']??'')==='FULL_TIME'?'selected':'' ?>>Full-time</option>
		<option value="PART_TIME" <?= ($editUser['employment_type']??'')==='PART_TIME'?'selected':'' ?>>Part-time</option>
		<option value="PROBATION" <?= ($editUser['employment_type']??'')==='PROBATION'?'selected':'' ?>>Probation</option>
	</select>
		<label>Department</label>
		<select name="department">
			<option value="">None</option>
			<?php foreach (all_departments() as $d): ?>
				<option value="<?= $d ?>" <?= $editUser['department']===$d?'selected':'' ?>><?= $d ?></option>
			<?php endforeach; ?>
		</select>
		<label>Leave Balance</label>
		<input type="number" step="0.5" name="leave_balance" min="0" value="<?= htmlspecialchars(number_format((float)$editUser['leave_balance'],1,'.','')) ?>">
		<div style="margin-top:12px;" class="actions">
			<button type="submit">Update</button>
		</div>
	</form>
</div>
<?php endif; ?>

<div class="card">
	<h2>Users</h2>
	<table>
		<tr><th>Name</th><th>Email</th><th>Role</th><th>Dept</th><th>Employment Type</th><th>Leave Balance</th><th></th></tr>
		<?php
			$rows = $pdo->query('SELECT id,name,email,role,department,employment_type,leave_balance FROM users ORDER BY role, department, name')->fetchAll();
			foreach ($rows as $r) {
				echo '<tr><td>'.htmlspecialchars($r['name']).'</td><td>'.htmlspecialchars($r['email']).'</td><td>'.htmlspecialchars($r['role']).'</td><td>'.htmlspecialchars((string)$r['department']).'</td><td>'.htmlspecialchars((string)($r['employment_type'] ?? '')).'</td><td>'.htmlspecialchars(number_format((float)$r['leave_balance'],1)).'</td><td>';
				echo '<div class="actions">';
				echo '<form method="post" style="display:inline">';
				echo '<input type="hidden" name="action" value="edit_load">';
				echo '<input type="hidden" name="id" value="'.(int)$r['id'].'">';
				echo '<button type="submit">Edit</button>';
				echo '</form> ';
				echo '<form method="post" onsubmit="return confirm(\'Delete user?\')" style="display:inline">';
				echo '<input type="hidden" name="action" value="delete">';
				echo '<input type="hidden" name="id" value="'.(int)$r['id'].'">';
				echo '<button class="secondary" type="submit">Delete</button>';
				echo '</form>';
				echo '</div>';
				echo '</td></tr>';
			}
		?>
	</table>
</div>
<?php render_footer(); ?>
