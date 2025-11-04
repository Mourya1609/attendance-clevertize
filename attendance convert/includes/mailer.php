<?php
require_once __DIR__ . '/db.php';

// If Composer autoloader exists (PHPMailer installed), load it so classes are available
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
	require_once __DIR__ . '/../vendor/autoload.php';
}

// If SEND_REAL_EMAILS env var is set to '1' or 'true', the system will attempt
// to send a real email using PHP's mail() function in addition to storing the
// notification in the database. Otherwise notifications are only persisted.
function send_notification(string $toEmail, string $subject, string $body, ?string $fromEmail = null): void {
	$pdo = db_get_connection();

	// Store original notification in DB for auditing
	$storeBody = $body;
	if ($fromEmail) {
		$storeBody = "From: {$fromEmail}\n\n" . $storeBody;
	}
	$ins = $pdo->prepare('INSERT INTO notifications (to_email, subject, body) VALUES (?,?,?)');
	$ins->execute([$toEmail, $subject, $storeBody]);

	// Optionally send a real email when environment requests it
	$sendReal = strtolower((string)(getenv('SEND_REAL_EMAILS') ?: '0'));
	if ($sendReal === '1' || $sendReal === 'true') {
		try {
			$sent = send_real_email($toEmail, $subject, $body, $fromEmail);
			if ($sent !== true) {
				// Log send failure in notifications table
				$ins = $pdo->prepare('INSERT INTO notifications (to_email, subject, body) VALUES (?,?,?)');
				$ins->execute([$toEmail, '[FAILED] ' . $subject, (string)$sent]);
			} else {
				// Log successful send
				$ins = $pdo->prepare('INSERT INTO notifications (to_email, subject, body) VALUES (?,?,?)');
				$ins->execute([$toEmail, '[SENT] ' . $subject, 'Sent via PHP mail()']);
			}
		} catch (Throwable $e) {
			$ins = $pdo->prepare('INSERT INTO notifications (to_email, subject, body) VALUES (?,?,?)');
			$ins->execute([$toEmail, '[EXCEPTION] ' . $subject, $e->getMessage()]);
		}
	}
}

/**
 * Attempt to send an email using PHP's mail().
 * Returns true on success, or a string error message on failure.
 */
function send_real_email(string $toEmail, string $subject, string $body, ?string $fromEmail = null)
{
	$from = $fromEmail ?: (getenv('MAIL_FROM') ?: 'no-reply@localhost');

	// Prefer PHPMailer (SMTP) when installed via Composer
	if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
		try {
			$mail = new \PHPMailer\PHPMailer\PHPMailer(true);
			// SMTP configuration
			$useSmtp = strtolower((string)(getenv('USE_SMTP') ?: '1'));
			if ($useSmtp === '1' || $useSmtp === 'true') {
				$mail->isSMTP();
				$mail->Host = getenv('SMTP_HOST') ?: 'localhost';
				$mail->Port = (int)(getenv('SMTP_PORT') ?: 25);
				$smtpSecure = strtolower((string)(getenv('SMTP_SECURE') ?: ''));
				if ($smtpSecure === 'ssl') {
					if (defined('\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS')) {
						$mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
					} else {
						$mail->SMTPSecure = 'ssl';
					}
				} elseif ($smtpSecure === 'tls') {
					if (defined('\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS')) {
						$mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
					} else {
						$mail->SMTPSecure = 'tls';
					}
				}
				$smtpUser = getenv('SMTP_USER');
				if ($smtpUser) {
					$mail->SMTPAuth = true;
					$mail->Username = $smtpUser;
					$mail->Password = getenv('SMTP_PASS') ?: '';
				} else {
					$mail->SMTPAuth = false;
				}
			}

			$mail->setFrom($from);
			$mail->addAddress($toEmail);
			$mail->Subject = $subject;
			$mail->Body = $body;
			$mail->isHTML(false);
			$mail->send();
			return true;
		} catch (\PHPMailer\PHPMailer\Exception $e) {
			return 'PHPMailer exception: ' . $e->getMessage();
		} catch (Throwable $e) {
			return 'PHPMailer failure: ' . $e->getMessage();
		}
	}

	// Fallback to mail()
	$headers = 'From: ' . $from . "\r\n";
	$headers .= 'Reply-To: ' . $from . "\r\n";
	$headers .= 'MIME-Version: 1.0' . "\r\n";
	$headers .= 'Content-Type: text/plain; charset=utf-8' . "\r\n";
	try {
		$ok = mail($toEmail, $subject, $body, $headers);
		return $ok ? true : 'mail() returned false';
	} catch (Throwable $e) {
		return 'mail() exception: ' . $e->getMessage();
	}
}

function notify_roles(array $roles, string $subject, string $body): void {
	$pdo = db_get_connection();
	$in  = str_repeat('?,', count($roles) - 1) . '?';
	$stmt = $pdo->prepare("SELECT email FROM users WHERE role IN ($in)");
	$stmt->execute($roles);
	foreach ($stmt->fetchAll() as $row) {
		send_notification($row['email'], $subject, $body);
	}
}
