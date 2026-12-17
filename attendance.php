<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

// Which day are we looking at? (?date=YYYY-MM-DD, default today)
$date = $_GET['date'] ?? date('Y-m-d');
if (!valid_date($date)) {
    $date = date('Y-m-d');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');

    if ($action === 'add') {
        $employeeId = (int) post('employee_id');
        $attDate    = post('att_date');
        $checkIn    = post('check_in');

        if (!valid_date($attDate) || !preg_match('/^\d{2}:\d{2}$/', $checkIn) || $employeeId <= 0) {
            flash('error', 'Please choose an employee, a date and a check-in time.');
        } else {
            try {
                db_exec('INSERT INTO attendance (employee_id, att_date, check_in) VALUES (?, ?, ?)',
                        'iss', [$employeeId, $attDate, $checkIn]);
                flash('success', 'Check-in recorded.');
            } catch (mysqli_sql_exception $e) {
                // 1062 = duplicate key: the UNIQUE(employee_id, att_date) rule was broken.
                if ($e->getCode() === 1062) {
                    flash('error', 'This employee already has a check-in for that day.');
                } else {
                    throw $e;
                }
            }
        }
        redirect('attendance.php?date=' . urlencode($attDate ?: $date));
    }

    if ($action === 'delete') {
        db_exec('DELETE FROM attendance WHERE attendance_id = ?', 'i', [(int) post('attendance_id')]);
        flash('success', 'Record deleted.');
        redirect('attendance.php?date=' . urlencode($date));
    }
}

$employees = db_all('SELECT employee_id, name FROM employee ORDER BY name');

$records = db_all(
    'SELECT a.attendance_id, a.check_in, e.employee_id, e.name
     FROM attendance a JOIN employee e ON e.employee_id = a.employee_id
     WHERE a.att_date = ?
     ORDER BY a.check_in',
    's', [$date]
);

// Employees with NO row for this date. NOT EXISTS = "there is no matching attendance row".
$absent = db_all(
    'SELECT e.employee_id, e.name FROM employee e
     WHERE NOT EXISTS (SELECT 1 FROM attendance a WHERE a.employee_id = e.employee_id AND a.att_date = ?)
     ORDER BY e.name',
    's', [$date]
);

$pageTitle = 'Attendance';
require __DIR__ . '/includes/header.php';
?>
<h1>Attendance</h1>
<p class="muted">Check-ins after <?= substr(LATE_AFTER, 0, 5) ?> count as late.</p>

<div class="grid-2">
    <section class="card">
        <h2>Record a check-in</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <label>Employee
                <select name="employee_id" required>
                    <option value="">— choose —</option>
                    <?php foreach ($employees as $e): ?>
                        <option value="<?= $e['employee_id'] ?>"><?= h($e['name']) ?> (#<?= $e['employee_id'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Date <input type="date" name="att_date" value="<?= h($date) ?>" required></label>
            <label>Check-in time <input type="time" name="check_in" value="<?= date('H:i') ?>" required></label>
            <button class="btn btn-primary">Save check-in</button>
        </form>
    </section>

    <section class="card">
        <h2>Not checked in on <?= h($date) ?></h2>
        <?php if (!$absent): ?>
            <p class="muted">Everyone is in. 🎉</p>
        <?php else: ?>
            <ul class="plain-list">
                <?php foreach ($absent as $e): ?><li><?= h($e['name']) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="page-head">
        <h2>Check-ins on <?= h($date) ?></h2>
        <form method="get" class="searchbar inline">
            <input type="date" name="date" value="<?= h($date) ?>">
            <button class="btn">Show</button>
        </form>
    </div>
    <?php if (!$records): ?>
        <p class="muted">No check-ins for this day.</p>
    <?php else: ?>
    <table class="table">
        <tr><th>Employee</th><th>Check-in</th><th>Status</th><th class="right">Actions</th></tr>
        <?php foreach ($records as $r): ?>
        <tr>
            <td><a href="employee_view.php?id=<?= $r['employee_id'] ?>"><?= h($r['name']) ?></a></td>
            <td><?= h(substr($r['check_in'], 0, 5)) ?></td>
            <td><?= is_late($r['check_in'])
                    ? '<span class="badge badge-amber">Late</span>'
                    : '<span class="badge badge-green">On time</span>' ?></td>
            <td class="right">
                <form method="post" onsubmit="return confirm('Delete this check-in?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="attendance_id" value="<?= $r['attendance_id'] ?>">
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
