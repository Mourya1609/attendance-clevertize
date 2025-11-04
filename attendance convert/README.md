# Leave Management & Attendance System (PHP)

Tech stack: HTML, CSS, PHP, JavaScript, MySQL.

## Features
- Role-based access: Team Member, Manager, HR, Co-founder, CEO, Admin
- Leave Bank view
- Leave request with email-style notifications (stored in DB)
- Manager/HR/Co-founder approvals (Accept/Reject) with notifications
- CEO can view all Leave Banks (cannot request leave)
- Admin can add users and assign roles
- Attendance: mark Present, view records

## Setup
1. Create MySQL database `attendance_system` (or choose your own name).
2. Import SQL:
   - File: `sql/init.sql`
3. Configure DB in `includes/config.php` if needed.
4. Serve via PHP built-in server or place under your web server's document root:
   - Built-in server (from repo root):
     ```bash
     php -S localhost:8000 -t public
     ```
5. Login with seeded Admin:
   - Email: `admin@example.com`
   - Password: `admin123`

## Structure
- `public/` public endpoints (login, dashboard, actions)
- `includes/` shared PHP (config, db, auth, layout, mailer)
- `assets/` static CSS/JS
- `sql/` database schema and seeds

## Notes
- Email notifications are recorded in the `notifications` table to avoid SMTP setup. Replace `send_notification` implementation to integrate a real mailer if desired.

## Real email (optional)

You can enable sending real emails in addition to storing notifications in the DB by setting environment variables before starting the server:

- `SEND_REAL_EMAILS=1` or `SEND_REAL_EMAILS=true` — enable sending via PHP's mail().
- `MAIL_FROM=you@yourdomain.com` — optional default From address used when a requester email isn't available.

Example (PowerShell):

```powershell
$env:SEND_REAL_EMAILS = '1'; $env:MAIL_FROM = 'no-reply@example.com'; php -S 127.0.0.1:8000 -t public
```

If you prefer a reliable SMTP-based sender (recommended for production), install PHPMailer via Composer and set SMTP env vars:

Install dependencies (requires Composer):

```powershell
composer install
```

Environment variables for SMTP (recommended):

- `USE_SMTP=1` (enable SMTP usage)
- `SMTP_HOST=smtp.example.com`
- `SMTP_PORT=587`
- `SMTP_USER=your-smtp-user`
- `SMTP_PASS=your-smtp-password`
- `SMTP_SECURE=tls` (or `ssl`)

Example (PowerShell) using Mailtrap test account:

```powershell
$env:SEND_REAL_EMAILS='1'; $env:USE_SMTP='1'; $env:SMTP_HOST='smtp.mailtrap.io'; $env:SMTP_PORT='587'; $env:SMTP_USER='your_user'; $env:SMTP_PASS='your_pass'; $env:MAIL_FROM='no-reply@example.com'; php -S 127.0.0.1:8000 -t public
```

