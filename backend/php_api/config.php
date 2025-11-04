<?php
// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'attendance_system');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// MongoDB connection string
define('MONGO_URL', getenv('MONGO_URL') ?: 'mongodb://localhost:27017');
define('MONGO_DB', getenv('DB_NAME') ?: 'attendance_system');

// JWT Secret
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'your-secret-key-change-this');

// Roles
define('ROLE_TEAM_MEMBER', 'TEAM_MEMBER');
define('ROLE_MANAGER', 'MANAGER');
define('ROLE_CEO', 'CEO');
define('ROLE_ADMIN', 'ADMIN');

// Departments
define('DEPT_ART', 'ART');
define('DEPT_COPY', 'COPY');
define('DEPT_VIDEO', 'VIDEO');
define('DEPT_STUDIO', 'STUDIO');

// Leave statuses
define('LEAVE_PENDING', 'PENDING');
define('LEAVE_APPROVED', 'APPROVED');
define('LEAVE_REJECTED', 'REJECTED');

date_default_timezone_set('UTC');
