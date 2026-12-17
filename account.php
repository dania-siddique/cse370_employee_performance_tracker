<?php
/*
 * The logged-in user's own account: name, password, and the two
 * multivalued attributes (e-mails and phone numbers), each in its own table.
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$uid  = (int) $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    switch (post('action')) {
        case 'profile':
            $first = post('first_name');
            $last  = post('last_name');
            if ($first === '' || $last === '') {
                flash('error', 'First and last name are required.');
            } else {
                db_exec('UPDATE app_user SET first_name = ?, last_name = ? WHERE user_id = ?', 'ssi', [$first, $last, $uid]);
                flash('success', 'Name updated.');
            }
            break;

        case 'password':
            $row = db_one('SELECT password_hash FROM app_user WHERE user_id = ?', 'i', [$uid]);
            $new = $_POST['new_password'] ?? '';
            if (!password_verify($_POST['current_password'] ?? '', $row['password_hash'])) {
                flash('error', 'Current password is wrong.');
            } elseif (strlen($new) < 8) {
                flash('error', 'New password must be at least 8 characters.');
            } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
                flash('error', 'The two new passwords do not match.');
            } else {
                db_exec('UPDATE app_user SET password_hash = ? WHERE user_id = ?', 'si',
                        [password_hash($new, PASSWORD_DEFAULT), $uid]);
                flash('success', 'Password changed.');
            }
            break;

        case 'add_email':
            $email = post('email');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'That is not a valid e-mail address.');
            } else {
                // INSERT IGNORE: adding the same e-mail twice is silently skipped (composite primary key).
                db_exec('INSERT IGNORE INTO user_email (user_id, email) VALUES (?, ?)', 'is', [$uid, $email]);
                flash('success', 'E-mail added.');
            }
            break;

        case 'delete_email':
            db_exec('DELETE FROM user_email WHERE user_id = ? AND email = ?', 'is', [$uid, post('email')]);
            flash('success', 'E-mail removed.');
            break;

        case 'add_phone':
            $phone = post('phone_no');
            if (!preg_match('/^\+?[0-9 \-]{6,20}$/', $phone)) {
                flash('error', 'Phone number may contain digits, spaces, dashes and a leading +.');
            } else {
                db_exec('INSERT IGNORE INTO user_phone (user_id, phone_no) VALUES (?, ?)', 'is', [$uid, $phone]);
                flash('success', 'Phone number added.');
            }
            break;

        case 'delete_phone':
            db_exec('DELETE FROM user_phone WHERE user_id = ? AND phone_no = ?', 'is', [$uid, post('phone_no')]);
            flash('success', 'Phone number removed.');
            break;
    }
    redirect('account.php');
}

$emails = db_all('SELECT email FROM user_email WHERE user_id = ? ORDER BY email', 'i', [$uid]);
$phones = db_all('SELECT phone_no FROM user_phone WHERE user_id = ? ORDER BY phone_no', 'i', [$uid]);

$pageTitle = 'My account';
require __DIR__ . '/includes/header.php';
?>
<h1>My account <span class="id-tag">@<?= h($user['username']) ?></span></h1>

<div class="grid-2">
    <section class="card">
        <h2>Name</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <label>First name <input type="text" name="first_name" value="<?= h($user['first_name']) ?>" maxlength="50" required></label>
            <label>Last name <input type="text" name="last_name" value="<?= h($user['last_name']) ?>" maxlength="50" required></label>
            <button class="btn btn-primary">Save name</button>
        </form>
    </section>

    <section class="card">
        <h2>Change password</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label>Current password <input type="password" name="current_password" required></label>
            <label>New password <input type="password" name="new_password" minlength="8" required></label>
            <label>Repeat new password <input type="password" name="confirm_password" minlength="8" required></label>
            <button class="btn btn-primary">Change password</button>
        </form>
    </section>

    <section class="card">
        <h2>E-mail addresses</h2>
        <ul class="chip-list">
            <?php foreach ($emails as $e): ?>
            <li>
                <?= h($e['email']) ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_email">
                    <input type="hidden" name="email" value="<?= h($e['email']) ?>">
                    <button class="chip-x" title="Remove">×</button>
                </form>
            </li>
            <?php endforeach; ?>
        </ul>
        <form method="post" class="searchbar">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_email">
            <input type="email" name="email" placeholder="new@example.com" required>
            <button class="btn">Add</button>
        </form>
    </section>

    <section class="card">
        <h2>Phone numbers</h2>
        <ul class="chip-list">
            <?php foreach ($phones as $p): ?>
            <li>
                <?= h($p['phone_no']) ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_phone">
                    <input type="hidden" name="phone_no" value="<?= h($p['phone_no']) ?>">
                    <button class="chip-x" title="Remove">×</button>
                </form>
            </li>
            <?php endforeach; ?>
        </ul>
        <form method="post" class="searchbar">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_phone">
            <input type="text" name="phone_no" placeholder="+8801XXXXXXXXX" required>
            <button class="btn">Add</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
