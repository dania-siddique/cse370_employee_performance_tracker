<?php
/*
 * Session + login handling. Every page includes this file first.
 */

session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/** The logged-in user's row, or null. */
function current_user(): ?array
{
    static $user = false;              // cache: query at most once per request
    if ($user === false) {
        $user = isset($_SESSION['user_id'])
            ? db_one('SELECT user_id, username, first_name, last_name FROM app_user WHERE user_id = ?',
                     'i', [$_SESSION['user_id']])
            : null;
    }
    return $user;
}

/** Put this at the top of any page that needs a login. */
function require_login(): void
{
    if (current_user() === null) {
        flash('info', 'Please log in first.');
        redirect('login.php');
    }
}

function login_user(int $userId): void
{
    session_regenerate_id(true);       // new session id after login (stops session fixation)
    $_SESSION['user_id'] = $userId;
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}
