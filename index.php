<?php
// Entry point: send logged-in users to the dashboard, everyone else to login.
require_once __DIR__ . '/includes/auth.php';

redirect(current_user() ? 'dashboard.php' : 'login.php');
