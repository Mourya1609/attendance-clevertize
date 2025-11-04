<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';
	if (auth_login($email, $password)) {
		header('Location: /dashboard.php');
		exit;
	} else {
		$error = 'Invalid credentials';
	}
}

render_header('Login');
?>
<div class="card">
	<h1>Login</h1>
	<?php if ($error): ?><div style="color:#b91c1c; margin:8px 0;"><?= htmlspecialchars($error) ?></div><?php endif; ?>
	<form method="post">
		<label>Email</label>
		<input type="email" name="email" required>
		<label>Password</label>
		<input type="password" name="password" required>
		<div style="margin-top:12px;"><button type="submit">Login</button></div>
	</form>
	<p style="margin-top:8px;color:#6b7280;">Default admin: admin@example.com / admin123</p>
</div>
<?php render_footer(); ?>
