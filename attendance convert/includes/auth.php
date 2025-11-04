<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

function auth_login(string $email, string $password): bool {
	$pdo = db_get_connection();
	$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
	$stmt->execute([$email]);
	$user = $stmt->fetch();
	if ($user && password_verify($password, $user['password_hash'])) {
		$_SESSION['user_id'] = (int)$user['id'];
		$_SESSION['user_role'] = $user['role'];
		$_SESSION['user_department'] = $user['department'] ?? null;
		return true;
	}
	return false;
}

function auth_logout(): void {
	$_SESSION = [];
	if (ini_get('session.use_cookies')) {
		$params = session_get_cookie_params();
		setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
	}
	session_destroy();
}

function auth_require_login(): void {
	if (!isset($_SESSION['user_id'])) {
		header('Location: /index.php');
		exit;
	}
}

function auth_user(): ?array {
	if (!isset($_SESSION['user_id'])) return null;
	$pdo = db_get_connection();
	$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
	$stmt->execute([$_SESSION['user_id']]);
	return $stmt->fetch() ?: null;
}

function auth_require_roles(array $roles): void {
	if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], $roles, true)) {
		http_response_code(403);
		echo 'Forbidden';
		exit;
	}
}

function role_can_request_leave(string $role): bool {
	return in_array($role, [ROLE_TEAM_MEMBER, ROLE_MANAGER], true);
}

function role_can_approve_leave(string $role): bool {
	return in_array($role, [ROLE_MANAGER, ROLE_CEO], true);
}

function role_is_ceo(string $role): bool {
	return $role === ROLE_CEO;
}

function role_is_admin(string $role): bool {
	return $role === ROLE_ADMIN;
}
