<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = post('username');
    $password = $_POST['password'] ?? '';      // not trimmed: spaces can be part of a password

    // Prepared statement: the username is sent separately from the SQL,
    // so input like  ' OR '1'='1  cannot change the query.
    $user = db_one('SELECT user_id, password_hash FROM app_user WHERE username = ?', 's', [$username]);

    if ($user && password_verify($password, $user['password_hash'])) {
        login_user((int) $user['user_id']);
        redirect('dashboard.php');
    }
    // Same message for "no such user" and "wrong password": don't reveal which.
    $error = 'Wrong username or password.';
}

$pageTitle = 'Log in';
$hideNav = true;
require __DIR__ . '/includes/header.php';
?>
<div class="card login-card">
    <h1 class="brand-big">EMP<span>Tracker</span></h1>
    <p class="muted">Employee Management &amp; Performance Tracker</p>

    <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Username
            <input type="text" name="username" value="<?= h($username) ?>" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn btn-primary btn-block">Log in</button>
    </form>
    <p class="hint">Demo login: <code>admin</code> / <code>admin123</code></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
