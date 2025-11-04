<?php
require_once __DIR__ . '/config.php';

function db_get_connection(): PDO {
	static $pdo = null;
	global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS, $DB_CHARSET;
	if ($pdo instanceof PDO) {
		return $pdo;
	}

	$options = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	];

	// First try MySQL (existing behavior)
	try {
		$dsnWithDb = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHARSET}";
		$pdo = new PDO($dsnWithDb, $DB_USER, $DB_PASS, $options);
		// success: use MySQL
	} catch (Throwable $e) {
		// If DB missing or connection failed, try to bootstrap DB when possible
		try {
			$dsnNoDb = "mysql:host={$DB_HOST};charset={$DB_CHARSET}";
			$bootstrapPdo = new PDO($dsnNoDb, $DB_USER, $DB_PASS, $options);
			$bootstrapPdo->exec("CREATE DATABASE IF NOT EXISTS `{$DB_NAME}` CHARACTER SET {$DB_CHARSET}");
			$pdo = new PDO($dsnWithDb, $DB_USER, $DB_PASS, $options);
		} catch (Throwable $e2) {
			// MySQL unavailable or not permitted -> fallback to SQLite local file
			$sqlitePath = __DIR__ . '/../data/app.db';
			$sqliteDir = dirname($sqlitePath);
			if (!is_dir($sqliteDir)) {
				@mkdir($sqliteDir, 0755, true);
			}
			$dsnSqlite = 'sqlite:' . $sqlitePath;
			$pdo = new PDO($dsnSqlite, null, null, $options);
		}
	}

	bootstrap_admin_user($pdo);
	apply_monthly_accrual($pdo);
	return $pdo;
}

function bootstrap_admin_user(PDO $pdo): void {
	$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
	if ($driver === 'sqlite') {
		// SQLite-friendly schema
		$pdo->exec("CREATE TABLE IF NOT EXISTS users (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			name TEXT NOT NULL,
			email TEXT NOT NULL UNIQUE,
			password_hash TEXT NOT NULL,
			role TEXT NOT NULL,
			department TEXT NULL,
			employment_type TEXT NULL,
			leave_balance REAL NOT NULL DEFAULT 20.0,
			last_accrual_date DATE NULL,
			created_at DATETIME DEFAULT (datetime('now'))
		);");

		$stmt = $pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='" . ROLE_ADMIN . "'");
		$row = $stmt->fetch();
		if ((int)$row['c'] === 0) {
			$hash = password_hash('admin123', PASSWORD_BCRYPT);
			$insert = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, department, leave_balance) VALUES (?,?,?,?,?,?)");
			$insert->execute(['Administrator', 'admin@example.com', $hash, ROLE_ADMIN, null, 0]);
		}

		$pdo->exec("CREATE TABLE IF NOT EXISTS leave_requests (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			user_id INTEGER NOT NULL,
			start_date DATE NOT NULL,
			end_date DATE NOT NULL,
			days REAL NOT NULL,
			reason TEXT NULL,
			status TEXT NOT NULL DEFAULT 'PENDING',
			created_at DATETIME DEFAULT (datetime('now')),
			decided_by INTEGER NULL,
			decided_at DATETIME NULL,
			comment TEXT NULL
		);");

		$pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			user_id INTEGER NOT NULL,
			att_date DATE NOT NULL,
			status TEXT NOT NULL DEFAULT 'PRESENT',
			created_at DATETIME DEFAULT (datetime('now')),
			UNIQUE(user_id, att_date)
		);");

		$pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			to_email TEXT NOT NULL,
			subject TEXT NOT NULL,
			body TEXT NOT NULL,
			created_at DATETIME DEFAULT (datetime('now'))
		);");

		return;
	}

	// Default MySQL-compatible schema (existing behavior)
	$pdo->exec("CREATE TABLE IF NOT EXISTS users (
		id INT AUTO_INCREMENT PRIMARY KEY,
		name VARCHAR(100) NOT NULL,
		email VARCHAR(190) NOT NULL UNIQUE,
		password_hash VARCHAR(255) NOT NULL,
		role ENUM('TEAM_MEMBER','MANAGER','CEO','ADMIN') NOT NULL,
		department ENUM('ART','COPY','VIDEO','STUDIO') NULL,
		employment_type ENUM('FULL_TIME','PART_TIME','PROBATION') NULL,
		leave_balance DECIMAL(5,2) NOT NULL DEFAULT 20.00,
		last_accrual_date DATE NULL,
		created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
	try { $pdo->exec("ALTER TABLE users ADD COLUMN department ENUM('ART','COPY','VIDEO','STUDIO') NULL"); } catch (Throwable $e) {}
	try { $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('TEAM_MEMBER','MANAGER','CEO','ADMIN') NOT NULL"); } catch (Throwable $e) {}
	try { $pdo->exec("ALTER TABLE users ADD COLUMN employment_type ENUM('FULL_TIME','PART_TIME','PROBATION') NULL"); } catch (Throwable $e) {}
	try { $pdo->exec("ALTER TABLE users MODIFY COLUMN leave_balance DECIMAL(5,2) NOT NULL DEFAULT 20.00"); } catch (Throwable $e) {}
	try { $pdo->exec("ALTER TABLE users ADD COLUMN last_accrual_date DATE NULL"); } catch (Throwable $e) {}

	$stmt = $pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='ADMIN'");
	$row = $stmt->fetch();
	if ((int)$row['c'] === 0) {
		$hash = password_hash('admin123', PASSWORD_BCRYPT);
		$insert = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, department, leave_balance) VALUES (?,?,?,?,?,?)");
		$insert->execute(['Administrator', 'admin@example.com', $hash, ROLE_ADMIN, null, 0]);
	}

	$pdo->exec("CREATE TABLE IF NOT EXISTS leave_requests (
		id INT AUTO_INCREMENT PRIMARY KEY,
		user_id INT NOT NULL,
		start_date DATE NOT NULL,
		end_date DATE NOT NULL,
		days DECIMAL(4,1) NOT NULL,
		reason VARCHAR(255) NULL,
		status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
		created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
		decided_by INT NULL,
		decided_at TIMESTAMP NULL DEFAULT NULL,
		comment VARCHAR(255) NULL,
		FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
		FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
	try { $pdo->exec("ALTER TABLE leave_requests ADD COLUMN reason VARCHAR(255) NULL"); } catch (Throwable $e) {}
	try { $pdo->exec("ALTER TABLE leave_requests MODIFY COLUMN days DECIMAL(4,1) NOT NULL"); } catch (Throwable $e) {}

	$pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
		id INT AUTO_INCREMENT PRIMARY KEY,
		user_id INT NOT NULL,
		att_date DATE NOT NULL,
		status ENUM('PRESENT','ABSENT','ON_LEAVE') NOT NULL DEFAULT 'PRESENT',
		created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
		UNIQUE KEY uniq_user_date (user_id, att_date),
		FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

	// Best-effort migrations if table already exists
	try { $pdo->exec("ALTER TABLE attendance MODIFY COLUMN status ENUM('PRESENT','ABSENT','ON_LEAVE') NOT NULL DEFAULT 'PRESENT'"); } catch (Throwable $e) {}
	try { $pdo->exec("ALTER TABLE attendance ADD UNIQUE KEY uniq_user_date (user_id, att_date)"); } catch (Throwable $e) {}

	$pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
		id INT AUTO_INCREMENT PRIMARY KEY,
		to_email VARCHAR(190) NOT NULL,
		subject VARCHAR(190) NOT NULL,
		body TEXT NOT NULL,
		created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

function apply_monthly_accrual(PDO $pdo): void {
	$today = new DateTime('today');
	// accrue if last_accrual_date is null or earlier month than today
	$users = $pdo->query("SELECT id, leave_balance, last_accrual_date FROM users")->fetchAll();
	$upd = $pdo->prepare('UPDATE users SET leave_balance = leave_balance + 1.5, last_accrual_date = ? WHERE id = ?');
	foreach ($users as $u) {
		$last = $u['last_accrual_date'] ? new DateTime($u['last_accrual_date']) : null;
		if ($last === null || $last->format('Y-m') < $today->format('Y-m')) {
			$upd->execute([$today->format('Y-m-d'), (int)$u['id']]);
		}
	}
}
