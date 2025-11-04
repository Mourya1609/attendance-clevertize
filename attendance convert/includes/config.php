<?php
// Database configuration
$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('DB_NAME') ?: 'attendance_system';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';
$DB_CHARSET = 'utf8mb4';

// App settings
$APP_BASE_URL = rtrim((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
$APP_BASE_URL = $APP_BASE_URL === '' ? '/' : $APP_BASE_URL;

// Roles
const ROLE_TEAM_MEMBER = 'TEAM_MEMBER';
const ROLE_MANAGER = 'MANAGER';
const ROLE_CEO = 'CEO';
const ROLE_ADMIN = 'ADMIN';

// Departments
const DEPT_ART = 'ART';
const DEPT_COPY = 'COPY';
const DEPT_VIDEO = 'VIDEO';
const DEPT_STUDIO = 'STUDIO';

function all_departments(): array { return [DEPT_ART, DEPT_COPY, DEPT_VIDEO, DEPT_STUDIO]; }

// Leave statuses
const LEAVE_PENDING = 'PENDING';
const LEAVE_APPROVED = 'APPROVED';
const LEAVE_REJECTED = 'REJECTED';

// Timezone
date_default_timezone_set(getenv('APP_TZ') ?: 'UTC');
