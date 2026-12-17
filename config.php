<?php
/*
 * Application settings.
 * The defaults match a fresh XAMPP install (user "root", empty password).
 * Environment variables override them, which is handy for Docker or a server.
 */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'employee_tracker');

define('APP_NAME', 'Employee Performance Tracker');

// A check-in after this time counts as "late" (keep in sync with the SQL view).
define('LATE_AFTER', '09:00:00');

date_default_timezone_set('Asia/Dhaka');
