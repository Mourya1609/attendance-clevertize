<?php
require_once __DIR__ . '/auth.php';

function render_header(string $title = 'Attendance System'): void {
	$user = auth_user();
	$role = $user ? $user['role'] : null;
	echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
	echo '<title>' . htmlspecialchars($title) . '</title>';
	echo '<link rel="stylesheet" href="/assets/css/styles.css">';
	echo '</head><body>';
	echo '<nav class="topnav">';
	echo '<div class="brand">Leave & Attendance</div>';
	if ($user) {
		echo '<div class="nav-links">';
		echo '<a href="/dashboard.php">Dashboard</a>';
		echo '<a href="/attendance.php">Attendance</a>';
		if (role_can_approve_leave($role)) {
			echo '<a href="/leave_requests.php">Leave Requests</a>';
		}
		if (role_is_admin($role)) {
			echo '<a href="/admin.php">Admin</a>';
		}
		echo '<a href="/logout.php">Logout</a>';
		echo '</div>';
	}
	echo '</nav><main class="container">';
}

function render_footer(): void {
	echo '</main><script src="/assets/js/app.js"></script></body></html>';
}
